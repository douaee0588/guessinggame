-- =====================================================================
-- Module 13 — Fidélité, packs de séances et cartes cadeaux
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 04-classes, 09-payments
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS loyalty_programs (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(100) NOT NULL,
  points_per_currency_unit DECIMAL(6,2) NOT NULL DEFAULT 1 COMMENT 'Ex. 1 point par MAD dépensé',
  points_for_reward INT UNSIGNED NOT NULL DEFAULT 1000,
  reward_description VARCHAR(190) NOT NULL COMMENT 'Ex. 1 heure offerte',
  reward_value     DECIMAL(10,2) NOT NULL,
  points_expire_days SMALLINT UNSIGNED NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_loyalty_programs_business (business_id),
  CONSTRAINT fk_loyalty_programs_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS loyalty_transactions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  loyalty_program_id INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  points           INT NOT NULL COMMENT 'Positif = gagné, négatif = utilisé ou expiré',
  reason           ENUM('reservation','reward','bonus','expiration','adjustment','referral') NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at       DATETIME NULL,
  KEY idx_loyalty_transactions_user (loyalty_program_id, user_id, created_at),
  CONSTRAINT fk_loyalty_transactions_program FOREIGN KEY (loyalty_program_id) REFERENCES loyalty_programs(id) ON DELETE CASCADE,
  CONSTRAINT fk_loyalty_transactions_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_loyalty_transactions_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Packs prépayés : « carte de 10 séances », « 20 heures de coworking »…
CREATE TABLE IF NOT EXISTS prepaid_packs (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(150) NOT NULL,
  credits          SMALLINT UNSIGNED NOT NULL COMMENT 'Nombre de séances ou d''heures',
  credit_unit      ENUM('session','hour','day') NOT NULL DEFAULT 'session',
  price            DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  validity_days    SMALLINT UNSIGNED NOT NULL DEFAULT 365,
  status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  UNIQUE KEY uq_prepaid_packs_public (public_id),
  KEY idx_prepaid_packs_business (business_id, status),
  CONSTRAINT fk_prepaid_packs_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_packs (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  prepaid_pack_id  INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  credits_total    SMALLINT UNSIGNED NOT NULL,
  credits_used     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  payment_id       INT UNSIGNED NULL,
  purchased_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at       DATETIME NOT NULL,
  UNIQUE KEY uq_customer_packs_public (public_id),
  KEY idx_customer_packs_user (user_id, expires_at),
  CONSTRAINT fk_customer_packs_pack FOREIGN KEY (prepaid_pack_id) REFERENCES prepaid_packs(id),
  CONSTRAINT fk_customer_packs_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_customer_packs_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT chk_customer_packs_credits CHECK (credits_used <= credits_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE class_bookings
  ADD CONSTRAINT fk_class_bookings_pack FOREIGN KEY IF NOT EXISTS (customer_pack_id) REFERENCES customer_packs(id);

CREATE TABLE IF NOT EXISTS gift_cards (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  code_hash        CHAR(64) NOT NULL COMMENT 'SHA-256 du code : le code en clair n''est envoyé qu''une fois au bénéficiaire',
  code_last4       CHAR(4) NOT NULL,
  initial_amount   DECIMAL(10,2) NOT NULL,
  balance          DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  purchaser_user_id INT UNSIGNED NULL,
  recipient_name   VARCHAR(150) NULL,
  recipient_email  VARCHAR(190) NULL,
  personal_message VARCHAR(500) NULL,
  payment_id       INT UNSIGNED NULL,
  status           ENUM('active','used','expired','cancelled') NOT NULL DEFAULT 'active',
  expires_at       DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_gift_cards_public (public_id),
  UNIQUE KEY uq_gift_cards_code (code_hash),
  KEY idx_gift_cards_business (business_id, status),
  CONSTRAINT fk_gift_cards_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_gift_cards_purchaser FOREIGN KEY (purchaser_user_id) REFERENCES users(id),
  CONSTRAINT fk_gift_cards_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT chk_gift_cards_balance CHECK (balance >= 0 AND balance <= initial_amount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gift_card_transactions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gift_card_id     INT UNSIGNED NOT NULL,
  amount           DECIMAL(10,2) NOT NULL COMMENT 'Négatif = utilisation, positif = recharge/remboursement',
  reservation_id   INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_gift_card_transactions_card (gift_card_id),
  CONSTRAINT fk_gift_card_transactions_card FOREIGN KEY (gift_card_id) REFERENCES gift_cards(id),
  CONSTRAINT fk_gift_card_transactions_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
