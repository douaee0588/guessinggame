-- =====================================================================
-- Module 12 — Codes promo
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 09-payments
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS promo_codes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NULL COMMENT 'NULL = code de la plateforme SYNKRA',
  code             VARCHAR(40) NOT NULL COMMENT 'Stocké en MAJUSCULES',
  description      VARCHAR(190) NULL,
  discount_type    ENUM('percent','fixed_amount') NOT NULL,
  discount_value   DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NULL,
  min_order_amount DECIMAL(10,2) NULL,
  applies_to       ENUM('all','resources','services','classes','subscription') NOT NULL DEFAULT 'all',
  max_redemptions  INT UNSIGNED NULL,
  max_per_customer SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  first_booking_only TINYINT(1) NOT NULL DEFAULT 0,
  starts_at        DATETIME NULL,
  ends_at          DATETIME NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_promo_codes_code (business_id, code),
  CONSTRAINT fk_promo_codes_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_promo_codes_value CHECK (discount_value > 0 AND (discount_type <> 'percent' OR discount_value <= 100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promo_code_redemptions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  promo_code_id    INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  payment_id       INT UNSIGNED NULL,
  discount_amount  DECIMAL(10,2) NOT NULL,
  redeemed_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_promo_redemptions_code_user (promo_code_id, user_id),
  CONSTRAINT fk_promo_redemptions_code FOREIGN KEY (promo_code_id) REFERENCES promo_codes(id),
  CONSTRAINT fk_promo_redemptions_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_promo_redemptions_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_promo_redemptions_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reservations
  ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS promo_code_id INT UNSIGNED NULL;
ALTER TABLE reservations
  ADD CONSTRAINT fk_reservations_promo FOREIGN KEY IF NOT EXISTS (promo_code_id) REFERENCES promo_codes(id);
