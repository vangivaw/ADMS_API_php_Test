-- MVP v2.1 / release 1.2.0: migrasi database lama.
-- Backup database terlebih dahulu; hentikan penerimaan data selama migrasi.
-- Pilih database yang benar pada phpMyAdmin. Jangan impor ulang database.sql.
-- Jalankan sekali. Duplikat identik diarsipkan, ID terkecil tetap aktif.
-- Konflik status/metode untuk PIN dan waktu sama tidak dihapus otomatis;
-- jika masih ada konflik, ALTER TABLE akan gagal dan perlu ditinjau manual.

CREATE TABLE IF NOT EXISTS log_absensi_duplikat_v21 LIKE log_absensi;
ALTER TABLE log_absensi_duplikat_v21 ENGINE=InnoDB;

-- Gunakan InnoDB agar arsip dan penghapusan dapat diproses dalam transaksi.
ALTER TABLE log_absensi ENGINE=InnoDB;

START TRANSACTION;

INSERT INTO log_absensi_duplikat_v21 (id, pin, waktu_scan, status, metode, created_at)
SELECT l.id, l.pin, l.waktu_scan, l.status, l.metode, l.created_at
FROM log_absensi AS l
WHERE EXISTS (
    SELECT 1 FROM log_absensi AS awal
    WHERE awal.id < l.id
      AND awal.pin = l.pin AND awal.waktu_scan = l.waktu_scan
      AND awal.status = l.status AND awal.metode <=> l.metode
)
ON DUPLICATE KEY UPDATE id = log_absensi_duplikat_v21.id;

-- Hapus hanya jika baris asli cocok dengan arsip dan ada log identik ber-ID lebih kecil.
DELETE l FROM log_absensi AS l
JOIN log_absensi_duplikat_v21 AS a
    ON a.id = l.id AND a.pin = l.pin AND a.waktu_scan = l.waktu_scan
    AND a.status = l.status AND a.metode <=> l.metode
    AND a.created_at <=> l.created_at
JOIN log_absensi AS awal
    ON awal.id < l.id AND awal.pin = l.pin AND awal.waktu_scan = l.waktu_scan
    AND awal.status = l.status AND awal.metode <=> l.metode;

COMMIT;

-- Jika hasil ini tidak kosong, tinjau konflik sebelum menambah indeks unik.
SELECT pin, waktu_scan, COUNT(*) AS jumlah
FROM log_absensi
GROUP BY pin, waktu_scan
HAVING COUNT(*) > 1;

ALTER TABLE log_absensi ADD UNIQUE KEY unique_scan (pin, waktu_scan);
