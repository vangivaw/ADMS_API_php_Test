<?php
declare(strict_types=1);
function startAuthSession(): void {
 if (session_status() === PHP_SESSION_ACTIVE) return;
 $config = require __DIR__.'/../config/app.php';
 ini_set('session.use_strict_mode','1');
 session_set_cookie_params(['httponly'=>true,'secure'=>$config['secure_cookie'],'samesite'=>'Lax','path'=>'/']);
 session_start();
}
function csrfToken(): string {
 startAuthSession();
 return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function verifyCsrf(): void {
 if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrfToken(),$_POST['csrf'])) {
  http_response_code(403); exit('Invalid CSRF token');
 }
}
function loginUser(mysqli $conn,string $username,string $password): bool {
 startAuthSession();
 $stmt=$conn->prepare('SELECT id,password_hash FROM users WHERE username=?');
 $stmt->bind_param('s',$username); $stmt->execute();
 $user=$stmt->get_result()->fetch_assoc();
 if (!$user || !password_verify($password,$user['password_hash'])) return false;
 session_regenerate_id(true);
 $_SESSION=['user_id'=>(int)$user['id']];
 return true;
}
function currentUser(mysqli $conn): ?array {
 startAuthSession();
 if (!isset($_SESSION['user_id'])) return null;
 $stmt=$conn->prepare('SELECT id,pin,username,role FROM users WHERE id=?');
 $stmt->bind_param('i',$_SESSION['user_id']); $stmt->execute();
 return $stmt->get_result()->fetch_assoc() ?: null;
}
function logoutUser(): void {
 startAuthSession(); $_SESSION=[];
 $p=session_get_cookie_params();
 setcookie(session_name(),'',time()-3600,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
 session_destroy();
}
