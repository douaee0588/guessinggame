-- =====================================================================
-- Module 05 — Multi-sites : une entreprise avec plusieurs adresses
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS business_locations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(150) NOT NULL COMMENT 'Ex. Agence Maârif',
  address_line_1   VARCHAR(190) NOT NULL,
  address_line_2   VARCHAR(190) NULL,
  postal_code      VARCHAR(20) NULL,
  city             VARCHAR(100) NOT NULL,
  country_code     CHAR(2) NOT NULL,
  latitude         DECIMAL(9,6) NULL,
  longitude        DECIMAL(9,6) NULL,
  phone            VARCHAR(30) NULL,
  is_primary       TINYINT(1) NOT NULL DEFAULT 0,
  status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_locations_public (public_id),
  KEY idx_business_locations_business (business_id, status),
  KEY idx_business_locations_geo (city, latitude, longitude),
  CONSTRAINT fk_business_locations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE resources ADD COLUMN IF NOT EXISTS location_id INT UNSIGNED NULL;
ALTER TABLE resources
  ADD CONSTRAINT fk_resources_location FOREIGN KEY IF NOT EXISTS (location_id) REFERENCES business_locations(id) ON DELETE SET NULL;
