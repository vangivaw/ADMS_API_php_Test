# Sistem Monitoring Absensi Sidik Jari Berbasis Cloud (ADMS)

Aplikasi web berbasis **PHP Native** dan **MySQL** untuk menerima, menyimpan, dan memantau log kehadiran karyawan secara *real-time* dari mesin absensi biometrik yang mendukung protokol **ADMS (*Automatic Data Master Server* / Push Protocol)**.

Sistem ini dirancang untuk menggantikan proses penarikan data absensi manual menggunakan *flashdisk* dengan integrasi otomatis langsung ke *web hosting*.

## Fitur Utama

- **ADMS Push API Receiver (`api_adms.php`):** Menerima data *push* HTTP langsung dari mesin absensi (mendukung format standar ADMS `ATTLOG` tab-delimited maupun JSON untuk pengujian).
- **Autentikasi Keamanan API:** Validasi token rahasia (`token` parameter atau *header* `X-API-TOKEN`) untuk menolak permintaan tidak sah (`401 Unauthorized`).
- **Auto-Status Kehadiran:** Klasifikasi otomatis status scan (`MASUK`, `TERLAMBAT`, `PULANG`) serta identifikasi metode verifikasi (Sidik Jari, Wajah, Kartu RFID).
- **Dashboard Monitoring Real-Time (`index.php`):**
  - Filter rentang tanggal kustom (*Dari Tanggal* – *Sampai Tanggal*).
  - Tombol pintas periode (**Hari Ini**, **7 Hari Terakhir**, **1 Bulan Penuh**).
  - Ringkasan statistik kehadiran dan *auto-refresh* setiap 15 detik untuk pemantauan harian.
- **Ekspor Laporan Excel (`export_excel.php`):** Mengunduh rekapitulasi absensi format `.xls` sesuai rentang tanggal yang dipilih tanpa pustaka eksternal.

## Teknologi yang Digunakan

- **Backend:** PHP 8.x (MySQLi Prepared Statements)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Protokol Perangkat:** ADMS / iClock HTTP Push Protocol

## Panduan Instalasi

1. **Clone Repositori**
   ```bash
   git clone https://github.com/vangivaw/ADMS_API_php_Test.git
   cd ADMS_API_php_Test
   ```

2. **Konfigurasi Database**
   - Buat database baru di MySQL/phpMyAdmin bernama `db_absensi_percetakan`.
   - Impor file `database.sql` untuk membuat tabel `karyawan` dan `log_absensi`.

3. **Atur Kredensial Koneksi & Token**
   - Sesuaikan kredensial database pada `koneksi.php`.
   - Salin `config.example.php` ke `config.php`, lalu isi `API_TOKEN` dengan token baru yang kuat dan samakan dengan simulator. Jangan commit file privat ini. Alternatif: set environment variable `ADMS_API_TOKEN` (diprioritaskan jika tidak kosong).

4. **Konfigurasi Mesin Fingerprint (ADMS)**
   - Masuk ke menu **Comm / Cloud Server Setting** pada mesin absensi.
   - Arahkan alamat server ke domain/IP hosting Anda dengan menyertakan parameter token (atau gunakan aturan `.htaccess` untuk jalur `/iclock/cdata`).

## Upgrade database lama (MVP v2.1 / 1.2.0)

Untuk instalasi baru, impor `database.sql` seperti biasa. Untuk database yang sudah berisi data:

1. Hentikan server/pengiriman log sementara dan backup database.
2. Jika belum ada, salin `config.example.php` ke `config.php` dan isi token baru. Token lama yang pernah dipublikasikan tidak lagi disimpan di source code; jangan gunakan kembali untuk deployment.
3. Pilih database yang digunakan aplikasi (`db_absensi_percetakan` pada konfigurasi bawaan).
4. Impor `migration_deduplication.sql` satu kali melalui phpMyAdmin atau MySQL CLI.
5. Migrasi mempertahankan ID terkecil untuk log identik, mengarsipkan sisanya ke `log_absensi_duplikat_v21`, dan menambahkan unique constraint `(pin, waktu_scan)`. Jika status/metode berbeda untuk PIN dan waktu yang sama, data konflik dipertahankan; tinjau konflik sebelum menambahkan indeks.
6. Pastikan indeks `unique_scan` terlihat melalui `SHOW INDEX FROM log_absensi;`, lalu jalankan kembali server.

Jangan mengimpor ulang `database.sql` pada database aktif. Migrasi tidak dijalankan otomatis saat pull kode. Asumsi MVP: satu PIN hanya memiliki satu log per detik.

### Perilaku API v2.1

- `200 OK`: log valid tersimpan, atau log identik sudah ada (pengiriman ulang).
- `401`: token tidak valid atau kosong.
- `422`: payload JSON/ATTLOG tidak lengkap atau tidak valid; seluruh batch ditolak sebelum INSERT.
- `500`: penyimpanan gagal, tanpa ACK sukses.
- `503`: API token belum dikonfigurasi.
- `405`: metode selain GET dan POST ditolak.

ACK teks `OK` tetap digunakan untuk pengiriman valid. Kompatibilitas respons kesalahan dengan perangkat ADMS fisik belum diverifikasi. Simulator sebelumnya yang mengharapkan HTTP 400/422 untuk payload tidak lengkap dapat digunakan kembali.

## Pengujian API (Postman / cURL)

Sebelum menghubungkan mesin fisik, uji *endpoint* API menggunakan cURL atau Postman (`POST` dengan *Body* `raw` -> `Text`, dipisahkan karakter `Tab`):

```bash
curl -X POST "http://localhost/adms_api_php_test/api_adms.php?token=TOKEN_ANDA" \
     -H "Content-Type: text/plain" \
     -d "K-001	2026-11-27 07:45:12	0	1"
```

Respons berhasil akan mengembalikan teks polos `OK` dengan kode status `200`.

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
