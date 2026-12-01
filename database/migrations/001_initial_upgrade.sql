-- Back up database before running once, after database.sql.
CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 pin VARCHAR(20) UNIQUE NULL,
 username VARCHAR(100) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','employee') NOT NULL DEFAULT 'employee',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (pin) REFERENCES karyawan(pin)
) ENGINE=InnoDB;
CREATE TABLE webauthn_credentials (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 credential_id VARBINARY(1024) NOT NULL UNIQUE,
 public_key BLOB NOT NULL,
 sign_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
 device_name VARCHAR(100),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE log_absensi ADD source ENUM('ADMS','WEB') NOT NULL DEFAULT 'ADMS',
 ADD attendance_type ENUM('CHECK_IN','CHECK_OUT') NULL;
UPDATE log_absensi SET attendance_type=IF(status='PULANG','CHECK_OUT','CHECK_IN');
CREATE INDEX idx_attendance_lookup ON log_absensi(pin,waktu_scan,attendance_type);
