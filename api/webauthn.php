<?php
declare(strict_types=1);
require_once __DIR__.'/../koneksi.php';
require_once __DIR__.'/../services/AuthService.php';
require_once __DIR__.'/../services/RateLimit.php';
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\CredentialRecord;
header('Content-Type: application/json');
header('Cache-Control: no-store');
startAuthSession();
function reply(array $body,int $status=200): never { http_response_code($status); echo json_encode($body,JSON_THROW_ON_ERROR); exit; }
if ($_SERVER['REQUEST_METHOD']!=='POST') reply(['error'=>'Method not allowed'],405);
if (!hash_equals(csrfToken(),$_SERVER['HTTP_X_CSRF_TOKEN']??'')) reply(['error'=>'Invalid CSRF'],403);
try {
 require_once __DIR__.'/../services/WebAuthnService.php';
 $wa=new WebAuthnService();
 if (($_SERVER['HTTP_ORIGIN']??'') !== $wa->config['origin']) reply(['error'=>'Invalid origin'],403);
 $raw=file_get_contents('php://input',false,null,0,131073);
 if (strlen($raw)>131072) reply(['error'=>'Payload too large'],413);
 $body=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
 $action=$body['action']??'';
 $user=currentUser($conn);
 if (!allowAuthAttempt($conn,'passkey',40)) reply(['error'=>'Too many requests'],429);
 if ($action==='register-options' || $action==='register-verify' || $action==='revoke') {
  if (!$user) reply(['error'=>'Login required'],401);
  $uid=(int)$user['id'];
 }
 if ($action==='register-options' || $action==='revoke') {
  // Re-enter password for credential changes.
  $stmt=$conn->prepare('SELECT password_hash FROM users WHERE id=?');
  $stmt->bind_param('i',$uid); $stmt->execute();
  if (!is_string($body['password']??null) || !password_verify($body['password'],$stmt->get_result()->fetch_assoc()['password_hash'])) reply(['error'=>'Password incorrect'],403);
 }
 if ($action==='revoke') {
  $id=(int)($body['id']??0);
  $stmt=$conn->prepare('DELETE FROM webauthn_credentials WHERE id=? AND user_id=?');
  $stmt->bind_param('ii',$id,$uid); $stmt->execute();
  unset($_SESSION['wa']);
  reply(['ok'=>true]);
 }
 if ($action==='register-options' || $action==='auth-options') {
  unset($_SESSION['wa']);
  if ($action==='auth-options') {
   if ($user) reply(['error'=>'Logout first'],409);
   $name=trim((string)($body['username']??''));
   $stmt=$conn->prepare('SELECT id FROM users WHERE username=?');
   $stmt->bind_param('s',$name); $stmt->execute();
   $uid=(int)($stmt->get_result()->fetch_assoc()['id']??0);
  }
  $stmt=$conn->prepare('SELECT credential_id FROM webauthn_credentials WHERE user_id=? AND credential_record IS NOT NULL');
  $stmt->bind_param('i',$uid); $stmt->execute();
  $ids=array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'credential_id');
  // Unknown username gets a dummy allow-list instead of an empty discoverable request.
  $options=$action==='register-options'?$wa->registration($user,$ids):$wa->authentication($ids?:[random_bytes(32)]);
  $json=$wa->encode($options);
  $_SESSION['wa']=['action'=>$action,'uid'=>$uid,'options'=>$json,'expires'=>time()+$wa->config['ttl']];
  reply(['options'=>json_decode($json,true,32,JSON_THROW_ON_ERROR)]);
 }
 if ($action!=='register-verify' && $action!=='auth-verify') reply(['error'=>'Unknown action'],400);
 $pending=$_SESSION['wa']??null; unset($_SESSION['wa']);
 if (!$pending || $pending['expires']<time() || $pending['action']!==str_replace('-verify','-options',$action)) reply(['error'=>'Challenge expired or invalid'],400);
 $uid=(int)$pending['uid'];
 $credential=$wa->decode(json_encode($body['credential']??null,JSON_THROW_ON_ERROR),PublicKeyCredential::class);
 if ($action==='register-verify') {
  if ((int)$user['id']!==$uid) reply(['error'=>'Account changed'],403);
  $record=$wa->verifyRegistration($credential,$wa->decode($pending['options'],PublicKeyCredentialCreationOptions::class));
  $id=$record->publicKeyCredentialId; $key=$record->credentialPublicKey; $count=$record->counter; $json=$wa->encode($record);
  $label=trim((string)($body['name']??'Passkey')); if ($label==='' || strlen($label)>100) $label='Passkey';
  $stmt=$conn->prepare('INSERT INTO webauthn_credentials(user_id,credential_id,public_key,sign_count,device_name,credential_record) VALUES (?,?,?,?,?,?)');
  $stmt->bind_param('ississ',$uid,$id,$key,$count,$label,$json); $stmt->execute();
  reply(['ok'=>true]);
 }
 if ($user || !$uid) reply(['error'=>'Authentication failed'],401);
 $conn->begin_transaction();
 try {
  $id=$credential->rawId;
  $stmt=$conn->prepare('SELECT id,credential_record FROM webauthn_credentials WHERE user_id=? AND credential_id=? FOR UPDATE');
  $stmt->bind_param('is',$uid,$id); $stmt->execute();
  $row=$stmt->get_result()->fetch_assoc();
  if (!$row || !$row['credential_record']) throw new RuntimeException('Unknown credential');
  $record=$wa->decode($row['credential_record'],CredentialRecord::class);
  $record=$wa->verifyAuthentication($credential,$record,$wa->decode($pending['options'],PublicKeyCredentialRequestOptions::class),(string)$uid);
  $json=$wa->encode($record); $count=$record->counter;
  $stmt=$conn->prepare('UPDATE webauthn_credentials SET credential_record=?,sign_count=?,last_used_at=NOW() WHERE id=?');
  $stmt->bind_param('sii',$json,$count,$row['id']); $stmt->execute();
  $conn->commit();
 } catch(Throwable $e) { $conn->rollback(); throw $e; }
 session_regenerate_id(true); $_SESSION=['user_id'=>$uid];
 reply(['ok'=>true]);
} catch(Throwable $e) { error_log('WebAuthn failure: '.get_class($e)); reply(['error'=>'Passkey operation failed. Check server configuration or try again.'],400); }
