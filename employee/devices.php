<?php
require_once __DIR__.'/../koneksi.php';
require_once __DIR__.'/../services/AuthService.php';
$user=currentUser($conn);
if (!$user) { header('Location: ../auth/login.php'); exit; }
$stmt=$conn->prepare('SELECT id,device_name,created_at,last_used_at FROM webauthn_credentials WHERE user_id=? AND credential_record IS NOT NULL');
$stmt->bind_param('i',$user['id']); $stmt->execute(); $rows=$stmt->get_result();
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="csrf-token" content="<?= htmlspecialchars(csrfToken()) ?>"><title>Passkey Saya</title>
<h1>Passkey Saya</h1><a href="index.php">Kembali</a>
<p>Masukkan password akun untuk menambah atau mencabut passkey.</p>
<label>Password <input id="passkey-password" type="password" autocomplete="current-password"></label>
<label>Nama passkey <input id="passkey-name" maxlength="100" placeholder="Laptop / HP"></label>
<button id="passkey-register">Daftarkan passkey</button>
<ul><?php while($row=$rows->fetch_assoc()): ?><li><?= htmlspecialchars($row['device_name']??'Passkey') ?> — <?= htmlspecialchars($row['created_at']) ?> <button data-revoke="<?= (int)$row['id'] ?>">Cabut</button></li><?php endwhile; ?></ul>
<script src="../assets/js/webauthn.js" defer></script></html>
