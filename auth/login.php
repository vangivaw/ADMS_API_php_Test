<?php
require_once __DIR__.'/../koneksi.php';
require_once __DIR__.'/../services/AuthService.php';
require_once __DIR__.'/../services/RateLimit.php';
startAuthSession();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verifyCsrf();
 if (!allowAuthAttempt($conn,'password',10)) { http_response_code(429); exit('Terlalu banyak percobaan. Coba lagi dalam lima menit.'); }
 if (loginUser($conn,(string)($_POST['username']??''),(string)($_POST['password']??''))) {
  header('Location: ../employee/index.php'); exit;
 }
 $error='Username atau password salah.';
}
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="csrf-token" content="<?= htmlspecialchars(csrfToken()) ?>"><title>Login Absensi</title>
<h1>Login Absensi</h1><p><?= htmlspecialchars($error) ?></p>
<form method="post"><input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
<label>Username <input name="username" autocomplete="username" required></label>
<label>Password <input type="password" name="password" autocomplete="current-password" required></label>
<button>Login</button></form><button type="button" id="passkey-login">Login dengan passkey</button><script src="../assets/js/webauthn.js" defer></script></html>
