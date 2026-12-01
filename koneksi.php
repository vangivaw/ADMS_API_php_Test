<?php
$config = require __DIR__.'/config/app.php';
date_default_timezone_set($config['timezone']);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
 $conn = new mysqli($config['host'],$config['user'],$config['password'],$config['database']);
 $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
 error_log('Database connection failed: '.$e->getCode());
 http_response_code(500); exit('Koneksi database gagal.');
}
