-- =====================================================================
-- Module 09 — Paiements, remboursements et commissions
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 04-classes
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Ne JAMAIS stocker de numéro de carte : seulement les identifiants
-- renvoyés par le prestataire (Stripe, CMI, PayPal…).
CREATE TABLE IF NOT EXISTS business_payment_accounts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  provider         ENUM('stripe','cmi','paypal','bank_transfer','cash') NOT NULL,
  provider_account_id VARCHAR(190) NULL COMMENT 'Ex. compte Stripe Connect acct_…',
  status           ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
  accepts_cash_on_site TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_payment_accounts (business_id, provider),
  CONSTRAINT fk_business_payment_accounts_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  payer_user_id    INT UNSIGNED NULL,
  reservation_id   INT UNSIGNED NULL,
  class_booking_id INT UNSIGNED NULL,
  purpose          ENUM('reservation','deposit','class','pack','gift_card','subscription','product','no_show_fee') NOT NULL,
  provider         ENUM('stripe','cmi','paypal','bank_transfer','cash','gift_card') NOT NULL,
  provider_payment_id VARCHAR(190) NULL,
  idempotency_key  CHAR(64) NOT NULL COMMENT 'Empêche un double paiement en cas de double clic',
  amount           DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  platform_fee     DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Commission SYNKRA',
  provider_fee     DECIMAL(10,2) NOT NULL DEFAULT 0,
  status           ENUM('pending','requires_action','succeeded','failed','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'pending',
  failure_reason   VARCHAR(255) NULL,
  paid_at          DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payments_public (public_id),
  UNIQUE KEY uq_payments_idempotency (idempotency_key),
  UNIQUE KEY uq_payments_provider (provider, provider_payment_id),
  KEY idx_payments_business (business_id, status, created_at),
  KEY idx_payments_reservation (reservation_id),
  KEY idx_payments_payer (payer_user_id),
  CONSTRAINT fk_payments_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_payments_payer FOREIGN KEY (payer_user_id) REFERENCES users(id),
  CONSTRAINT fk_payments_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_payments_class_booking FOREIGN KEY (class_booking_id) REFERENCES class_bookings(id),
  CONSTRAINT chk_payments_amount CHECK (amount > 0 AND platform_fee >= 0 AND provider_fee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS refunds (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  payment_id       INT UNSIGNED NOT NULL,
  amount           DECIMAL(10,2) NOT NULL,
  reason           ENUM('customer_cancel','business_cancel','duplicate','dispute','other') NOT NULL,
  note             VARCHAR(255) NULL,
  provider_refund_id VARCHAR(190) NULL,
  status           ENUM('pending','succeeded','failed') NOT NULL DEFAULT 'pending',
  requested_by_user_id INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_refunds_public (public_id),
  KEY idx_refunds_payment (payment_id),
  CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT fk_refunds_user FOREIGN KEY (requested_by_user_id) REFERENCES users(id),
  CONSTRAINT chk_refunds_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reversements de l'argent encaissé vers l'entreprise
CREATE TABLE IF NOT EXISTS payouts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  period_start     DATE NOT NULL,
  period_end       DATE NOT NULL,
  gross_amount     DECIMAL(12,2) NOT NULL,
  platform_fees    DECIMAL(12,2) NOT NULL,
  refunds_amount   DECIMAL(12,2) NOT NULL DEFAULT 0,
  net_amount       DECIMAL(12,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  status           ENUM('scheduled','paid','failed') NOT NULL DEFAULT 'scheduled',
  paid_at          DATETIME NULL,
  UNIQUE KEY uq_payouts_public (public_id),
  UNIQUE KEY uq_payouts_period (business_id, period_start, period_end, currency),
  CONSTRAINT fk_payouts_business FOREIGN KEY (business_id) REFERENCES businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
