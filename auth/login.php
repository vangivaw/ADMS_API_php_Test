<?php
require_once __DIR__.'/../koneksi.php';
require_once __DIR__.'/../services/AuthService.php';
startAuthSession();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verifyCsrf();
 if (loginUser($conn,(string)($_POST['username']??''),(string)($_POST['password']??''))) {
  header('Location: ../employee/index.php'); exit;
 }
 $error='Username atau password salah.';
}
?>
<!doctype html><html lang="id"><meta charset="utf-8"><title>Login Absensi</title>
<h1>Login Absensi</h1><p><?= htmlspecialchars($error) ?></p>
<form method="post"><input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
<label>Username <input name="username" autocomplete="username" required></label>
<label>Password <input type="password" name="password" autocomplete="current-password" required></label>
<button>Login</button></form></html>
