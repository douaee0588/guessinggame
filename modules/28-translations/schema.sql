-- =====================================================================
-- Module 28 — Traductions du site (français, arabe, anglais…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

ALTER TABLE businesses
  ADD COLUMN IF NOT EXISTS default_locale VARCHAR(10) NOT NULL DEFAULT 'fr',
  ADD COLUMN IF NOT EXISTS enabled_locales VARCHAR(60) NOT NULL DEFAULT 'fr' COMMENT 'Ex. fr,ar,en';

CREATE TABLE IF NOT EXISTS content_translations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  entity_type      ENUM('business','resource','service','class','product','amenity') NOT NULL,
  entity_id        INT UNSIGNED NOT NULL,
  field_name       VARCHAR(50) NOT NULL COMMENT 'Ex. name, description',
  locale           VARCHAR(10) NOT NULL,
  value            TEXT NOT NULL,
  source           ENUM('manual','machine') NOT NULL DEFAULT 'manual',
  reviewed_at      DATETIME NULL,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_content_translations (entity_type, entity_id, field_name, locale),
  KEY idx_content_translations_business (business_id, locale),
  CONSTRAINT fk_content_translations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
