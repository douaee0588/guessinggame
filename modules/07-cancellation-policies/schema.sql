-- =====================================================================
-- Module 07 — Politiques d'annulation et acomptes
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS cancellation_policies (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(100) NOT NULL COMMENT 'Ex. Flexible, Modérée, Stricte',
  free_cancel_hours SMALLINT UNSIGNED NOT NULL DEFAULT 24 COMMENT 'Annulation gratuite jusqu''à X heures avant',
  late_refund_percent TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Remboursement après ce délai (0-100)',
  no_show_fee_percent TINYINT UNSIGNED NOT NULL DEFAULT 100,
  deposit_percent  TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Acompte demandé à la réservation',
  description      TEXT NULL,
  is_default       TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cancellation_policies_business (business_id),
  CONSTRAINT fk_cancellation_policies_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_cancellation_policies_pct CHECK (late_refund_percent <= 100 AND no_show_fee_percent <= 100 AND deposit_percent <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE resources ADD COLUMN IF NOT EXISTS cancellation_policy_id INT UNSIGNED NULL;
ALTER TABLE resources
  ADD CONSTRAINT fk_resources_cancellation_policy FOREIGN KEY IF NOT EXISTS (cancellation_policy_id) REFERENCES cancellation_policies(id) ON DELETE SET NULL;
ALTER TABLE business_services ADD COLUMN IF NOT EXISTS cancellation_policy_id INT UNSIGNED NULL;
ALTER TABLE business_services
  ADD CONSTRAINT fk_business_services_cancellation_policy FOREIGN KEY IF NOT EXISTS (cancellation_policy_id) REFERENCES cancellation_policies(id) ON DELETE SET NULL;

-- Copie de la politique au moment de la réservation (elle peut changer ensuite)
ALTER TABLE reservations
  ADD COLUMN IF NOT EXISTS cancellation_policy_snapshot LONGTEXT NULL CHECK (cancellation_policy_snapshot IS NULL OR JSON_VALID(cancellation_policy_snapshot)),
  ADD COLUMN IF NOT EXISTS deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS payment_status ENUM('not_required','unpaid','deposit_paid','paid','partially_refunded','refunded')
      NOT NULL DEFAULT 'not_required';
