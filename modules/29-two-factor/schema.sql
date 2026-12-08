-- =====================================================================
-- Module 29 — Double authentification (2FA)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS user_two_factor (
  user_id          INT UNSIGNED NOT NULL PRIMARY KEY,
  method           ENUM('totp','email_code','sms_code') NOT NULL DEFAULT 'totp',
  totp_secret_encrypted VARBINARY(255) NULL COMMENT 'Chiffré par l''application, jamais en clair',
  enabled_at       DATETIME NULL,
  last_used_at     DATETIME NULL,
  CONSTRAINT fk_user_two_factor_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_recovery_codes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  code_hash        VARCHAR(255) NOT NULL COMMENT 'password_hash() du code de secours',
  used_at          DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user_recovery_codes_user (user_id, used_at),
  CONSTRAINT fk_user_recovery_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appareils de confiance (« ne plus demander sur cet ordinateur pendant 30 jours »)
CREATE TABLE IF NOT EXISTS user_trusted_devices (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  token_hash       CHAR(64) NOT NULL,
  label            VARCHAR(150) NULL COMMENT 'Ex. Chrome sur Windows',
  expires_at       DATETIME NOT NULL,
  last_seen_at     DATETIME NULL,
  revoked_at       DATETIME NULL,
  UNIQUE KEY uq_user_trusted_devices_token (token_hash),
  KEY idx_user_trusted_devices_user (user_id),
  CONSTRAINT fk_user_trusted_devices_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
