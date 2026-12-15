-- =====================================================================
-- Module 25 — Domaines personnalisés (www.monentreprise.ma)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS business_domains (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  hostname         VARCHAR(253) NOT NULL COMMENT 'En minuscules, sans http://',
  verification_token CHAR(32) NOT NULL COMMENT 'À placer dans un enregistrement DNS TXT',
  dns_verified_at  DATETIME NULL,
  ssl_status       ENUM('pending','active','failed','expired') NOT NULL DEFAULT 'pending',
  ssl_expires_at   DATETIME NULL,
  is_primary       TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_domains_hostname (hostname),
  KEY idx_business_domains_business (business_id),
  CONSTRAINT fk_business_domains_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adresse courte lisible : synkra.ma/atelier-nord au lieu de site.php?business=<uuid>
ALTER TABLE businesses ADD COLUMN IF NOT EXISTS public_slug VARCHAR(80) NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_businesses_public_slug ON businesses (public_slug);
