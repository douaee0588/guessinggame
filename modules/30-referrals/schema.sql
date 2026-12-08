-- =====================================================================
-- Module 30 — Parrainage
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS referral_codes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  code             VARCHAR(20) NOT NULL,
  program          ENUM('customer','business') NOT NULL COMMENT 'Client qui invite un client, ou pro qui invite un pro',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_referral_codes_code (code),
  UNIQUE KEY uq_referral_codes_user (user_id, program),
  CONSTRAINT fk_referral_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS referrals (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  referral_code_id INT UNSIGNED NOT NULL,
  referred_user_id INT UNSIGNED NOT NULL,
  referred_business_id INT UNSIGNED NULL,
  status           ENUM('signed_up','qualified','rewarded','rejected') NOT NULL DEFAULT 'signed_up',
  reward_description VARCHAR(190) NULL COMMENT 'Ex. 1 mois Pro offert',
  qualified_at     DATETIME NULL,
  rewarded_at      DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_referrals_referred (referred_user_id, referral_code_id),
  CONSTRAINT fk_referrals_code FOREIGN KEY (referral_code_id) REFERENCES referral_codes(id),
  CONSTRAINT fk_referrals_user FOREIGN KEY (referred_user_id) REFERENCES users(id),
  CONSTRAINT fk_referrals_business FOREIGN KEY (referred_business_id) REFERENCES businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
