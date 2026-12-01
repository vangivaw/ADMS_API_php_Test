-- Run once after 001. Existing phase-1 rows are not usable until registered again.
ALTER TABLE webauthn_credentials ADD credential_record MEDIUMTEXT NULL,
 ADD last_used_at DATETIME NULL;
CREATE TABLE auth_rate_limits (
 bucket CHAR(64) CHARACTER SET ascii PRIMARY KEY,
 window_start BIGINT UNSIGNED NOT NULL,
 attempts INT UNSIGNED NOT NULL
) ENGINE=InnoDB;
