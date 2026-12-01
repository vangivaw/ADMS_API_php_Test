<?php
require_once __DIR__.'/../koneksi.php';
require_once __DIR__.'/../services/AuthService.php';
$user=currentUser($conn);
if (!$user) { header('Location: ../auth/login.php'); exit; }
?>
<!doctype html><html lang="id"><meta charset="utf-8"><title>Absensi</title>
<h1>Halo, <?= htmlspecialchars($user['username']) ?></h1>
<p>Registrasi passkey dan absensi web belum diaktifkan.</p>
<form action="../auth/logout.php" method="post"><input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>"><button>Logout</button></form></html>
