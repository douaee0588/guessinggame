-- =====================================================================
-- Module 24 — Contrats et signature électronique (location de bureau au mois…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 17-recurring-group
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS contract_templates (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(150) NOT NULL,
  body_html        MEDIUMTEXT NOT NULL COMMENT 'Avec variables {{client_name}}, {{start_date}}…',
  version          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_contract_templates_business (business_id),
  CONSTRAINT fk_contract_templates_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contracts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  template_id      INT UNSIGNED NULL,
  customer_user_id INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  series_id        INT UNSIGNED NULL,
  rendered_body_sha256 CHAR(64) NOT NULL COMMENT 'Empreinte du texte exact signé',
  pdf_storage_key  VARCHAR(190) NULL,
  status           ENUM('draft','sent','signed','declined','expired','terminated') NOT NULL DEFAULT 'draft',
  starts_on        DATE NULL,
  ends_on          DATE NULL,
  sent_at          DATETIME NULL,
  signed_at        DATETIME NULL,
  signer_name      VARCHAR(190) NULL,
  signer_ip        VARBINARY(16) NULL,
  signer_user_agent VARCHAR(255) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_contracts_public (public_id),
  KEY idx_contracts_business (business_id, status),
  KEY idx_contracts_customer (customer_user_id),
  CONSTRAINT fk_contracts_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_contracts_template FOREIGN KEY (template_id) REFERENCES contract_templates(id) ON DELETE SET NULL,
  CONSTRAINT fk_contracts_customer FOREIGN KEY (customer_user_id) REFERENCES users(id),
  CONSTRAINT fk_contracts_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_contracts_series FOREIGN KEY (series_id) REFERENCES reservation_series(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
