<?php
require_once 'koneksi.php';

// Token berasal dari environment atau config.php privat (diabaikan Git).
if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
$api_token = getenv('ADMS_API_TOKEN');
if ($api_token === false || $api_token === '') {
    $api_token = defined('API_TOKEN') ? API_TOKEN : '';
}

// 1. Validasi Token Otentikasi (fail closed jika belum dikonfigurasi)
if (!is_string($api_token) || $api_token === '' || $api_token === 'GANTI_DENGAN_TOKEN_RAHASIA_ANDA') {
    http_response_code(503);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'API token belum dikonfigurasi']);
    exit;
}
$token_masuk = $_GET['token'] ?? $_SERVER['HTTP_X_API_TOKEN'] ?? '';
if (!is_string($token_masuk) || !hash_equals($api_token, $token_masuk)) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Token tidak valid']);
    exit;
}

// 2. Handshake awal mesin ADMS (Metode GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: text/plain');
    echo "OK";
    exit;
}

// 3. Penerimaan Log Kehadiran (Metode POST)
function tolak_payload($message, $http = 422) {
    http_response_code($http);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit;
}

function kode_valid($value) {
    return (is_int($value) && $value >= 0) || (is_string($value) && preg_match('/^\d+$/D', $value));
}

function normalisasi_record($pin, $waktu, $kode_status, $kode_verif) {
    if (!is_string($pin) && !is_int($pin)) {
        return null;
    }
    $pin = trim((string)$pin);
    if (!preg_match('/^[^\x00-\x1F\x7F]{1,20}$/uD', $pin) || !is_string($waktu)) {
        return null;
    }
    $waktu = trim($waktu);
    // Jangan mengubah tanggal invalid menjadi 1970-01-01 atau tanggal lain.
    if (!preg_match('/^[1-9]\d{3}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $waktu)) {
        return null;
    }
    $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $waktu);
    if ($tanggal === false || $tanggal->format('Y-m-d H:i:s') !== $waktu) {
        return null;
    }

    if (($kode_status !== null && !kode_valid($kode_status)) || !kode_valid($kode_verif)) {
        return null;
    }
    return [
        'pin' => $pin,
        'waktu_scan' => $waktu,
        'kode_status' => $kode_status === null ? null : (int)$kode_status,
        'kode_verif' => (int)$kode_verif
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_data = file_get_contents('php://input');
    if ($raw_data === false) {
        tolak_payload('Gagal membaca payload.', 400);
    }
    $payload_awal = ltrim($raw_data);
    $records = [];
    $content_type = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    $is_json = strpos($content_type, 'application/json') !== false
        || substr($payload_awal, 0, 1) === '{' || substr($payload_awal, 0, 1) === '[';

    if ($is_json) {
        $json = json_decode($raw_data, true);
        if (!is_array($json) || !isset($json['pin'], $json['waktu_scan'])) {
            tolak_payload('JSON tidak valid atau PIN/waktu_scan belum lengkap.');
        }
        $record = normalisasi_record(
            $json['pin'], $json['waktu_scan'],
            $json['status_code'] ?? null, $json['verify_code'] ?? 1
        );
        if ($record === null) {
            tolak_payload('Data absensi JSON tidak valid.');
        }
        $records[] = $record;
    } else {
        // ATTLOG: PIN TAB YYYY-MM-DD HH:MM:SS TAB Status TAB Verify.
        // Status dan metode tetap opsional untuk kompatibilitas dengan pengirim lama.
        foreach (preg_split('/\r\n|\r|\n/', $raw_data) as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = explode("\t", $line);
            if (count($cols) < 2) {
                tolak_payload('ATTLOG tidak lengkap pada baris ' . ($i + 1) . '.');
            }
            $record = normalisasi_record(
                $cols[0], $cols[1],
                isset($cols[2]) && trim($cols[2]) !== '' ? trim($cols[2]) : null,
                isset($cols[3]) && trim($cols[3]) !== '' ? trim($cols[3]) : 1
            );
            if ($record === null) {
                tolak_payload('ATTLOG tidak valid pada baris ' . ($i + 1) . '.');
            }
            $records[] = $record;
        }
    }

    if (!$records) {
        tolak_payload('Tidak ada data absensi yang valid.');
    }

    // Seluruh batch divalidasi sebelum INSERT. UNIQUE(pin, waktu_scan) wajib tersedia.
    // Pengiriman ulang dianggap berhasil, tanpa mengubah log asli.
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $transaction_started = false;
    try {
        mysqli_begin_transaction($conn);
        $transaction_started = true;
        $stmt = mysqli_prepare($conn, "
            INSERT INTO log_absensi (pin, waktu_scan, status, metode)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE id = id
        ");

        foreach ($records as $row) {
            $pin = $row['pin'];
            $waktu = $row['waktu_scan'];
            $jam = substr($waktu, 11, 8);

            // Aturan jam masuk yang sudah digunakan aplikasi.
            if ($row['kode_status'] === 1 || $jam >= '15:00:00') {
                $status = 'PULANG';
            } elseif ($jam > '08:00:00') {
                $status = 'TERLAMBAT';
            } else {
                $status = 'MASUK';
            }

            $metode = $row['kode_verif'] === 15 ? 'Wajah'
                : ($row['kode_verif'] === 4 ? 'Kartu RFID' : 'Sidik Jari');

            mysqli_stmt_bind_param($stmt, "ssss", $pin, $waktu, $status, $metode);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
        mysqli_commit($conn);
        $transaction_started = false;
    } catch (mysqli_sql_exception $e) {
        if ($transaction_started) {
            try {
                mysqli_rollback($conn);
            } catch (mysqli_sql_exception $rollback_error) {
                error_log('ADMS rollback gagal: ' . $rollback_error->getMessage());
            }
        }
        error_log('ADMS gagal menyimpan batch: ' . $e->getMessage());
        tolak_payload('Gagal menyimpan data absensi.', 500);
    }

    // ACK hanya diberikan jika data valid dan transaksi berhasil (termasuk duplikat).
    header('Content-Type: text/plain');
    echo "OK";
    exit;
}

header('Allow: GET, POST');
tolak_payload('Metode HTTP tidak didukung.', 405);
