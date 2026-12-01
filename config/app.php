<?php
declare(strict_types=1);
$local = is_file(__DIR__.'/../config.php') ? require __DIR__.'/../config.php' : [];
if (!is_array($local)) { throw new RuntimeException('config.php must return an array'); }
return [
 'host' => getenv('DB_HOST') ?: ($local['host'] ?? 'localhost'),
 'user' => getenv('DB_USER') ?: ($local['user'] ?? ''),
 'password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : ($local['password'] ?? ''),
 'database' => getenv('DB_NAME') ?: ($local['database'] ?? 'db_absensi_percetakan'),
 'api_token' => getenv('ADMS_API_TOKEN') ?: ($local['api_token'] ?? ''),
 'timezone' => getenv('APP_TIMEZONE') ?: ($local['timezone'] ?? 'Asia/Makassar'),
 'secure_cookie' => $local['secure_cookie'] ?? true,
];
