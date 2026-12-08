-- =====================================================================
-- Module 08 — Tarification dynamique (heures creuses, week-end, saison…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS pricing_rules (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL COMMENT 'NULL = toutes les ressources',
  service_id       INT UNSIGNED NULL,
  name             VARCHAR(100) NOT NULL COMMENT 'Ex. Heures creuses',
  weekday_mask     TINYINT UNSIGNED NOT NULL DEFAULT 127 COMMENT 'Bits : 1=lundi, 2=mardi, 4=mercredi … 64=dimanche',
  time_from        TIME NULL,
  time_to          TIME NULL,
  valid_from       DATE NULL,
  valid_to         DATE NULL,
  adjustment_type  ENUM('percent','fixed_amount','fixed_price') NOT NULL,
  adjustment_value DECIMAL(10,2) NOT NULL COMMENT 'Ex. -20 = -20 % ; +50 = +50 MAD',
  min_duration_units SMALLINT UNSIGNED NULL COMMENT 'Ex. réduction à partir de 5 heures',
  priority         SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pricing_rules_lookup (business_id, is_active, resource_id, priority),
  CONSTRAINT fk_pricing_rules_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_pricing_rules_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_pricing_rules_service FOREIGN KEY (service_id) REFERENCES business_services(id) ON DELETE CASCADE,
  CONSTRAINT chk_pricing_rules_mask CHECK (weekday_mask BETWEEN 1 AND 127)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
