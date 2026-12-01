<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../koneksi.php';
if ($argc !== 4 || !in_array($argv[3],['admin','employee'],true) || ($argv[3]==='employee' && $argv[2]==='-')) {
 exit("Usage: php scripts/create-user.php USERNAME PIN_OR_DASH admin|employee\n");
}
$username=$argv[1]; $pin=$argv[2]==='-'?null:$argv[2]; $role=$argv[3];
fwrite(STDERR,"Password (input may be visible): ");
$password=rtrim(fgets(STDIN) ?: '',"\r\n");
if (strlen($password)<12) exit("Minimum 12 characters\n");
$hash=password_hash($password,PASSWORD_DEFAULT);
$stmt=$conn->prepare('INSERT INTO users(username,pin,role,password_hash) VALUES (?,?,?,?)');
$stmt->bind_param('ssss',$username,$pin,$role,$hash); $stmt->execute();
echo "User created\n";
