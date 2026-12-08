-- =====================================================================
-- Module 27 — Marketplace publique et géolocalisation
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS marketplace_listings (
  business_id      INT UNSIGNED NOT NULL PRIMARY KEY,
  is_listed        TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'L''entreprise choisit d''apparaître ou non',
  headline         VARCHAR(190) NULL,
  latitude         DECIMAL(9,6) NULL,
  longitude        DECIMAL(9,6) NULL,
  min_price        DECIMAL(10,2) NULL COMMENT 'Calculé : « à partir de … »',
  currency         CHAR(3) NULL,
  rating_average   DECIMAL(3,2) NULL COMMENT 'Calculé depuis reviews',
  rating_count     INT UNSIGNED NOT NULL DEFAULT 0,
  is_featured      TINYINT(1) NOT NULL DEFAULT 0,
  featured_until   DATETIME NULL,
  search_keywords  VARCHAR(500) NULL,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_marketplace_geo (is_listed, latitude, longitude),
  KEY idx_marketplace_rating (is_listed, rating_average),
  FULLTEXT KEY ft_marketplace_search (headline, search_keywords),
  CONSTRAINT fk_marketplace_listings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Équipements filtrables (Wi-Fi, parking, climatisation, accès PMR…)
CREATE TABLE IF NOT EXISTS amenities (
  id               SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  amenity_key      VARCHAR(50) NOT NULL,
  label_fr         VARCHAR(100) NOT NULL,
  label_en         VARCHAR(100) NOT NULL,
  label_ar         VARCHAR(100) NULL,
  icon             VARCHAR(40) NULL,
  UNIQUE KEY uq_amenities_key (amenity_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO amenities (amenity_key, label_fr, label_en, label_ar, icon) VALUES
  ('wifi',          'Wi-Fi',               'Wi-Fi',               'واي فاي',        'wifi'),
  ('parking',       'Parking',             'Parking',             'موقف سيارات',    'car'),
  ('air_conditioning','Climatisation',     'Air conditioning',    'تكييف',          'snowflake'),
  ('wheelchair',    'Accès PMR',           'Wheelchair access',   'ولوج ذوي الإعاقة','accessible'),
  ('projector',     'Projecteur',          'Projector',           'جهاز عرض',       'projector'),
  ('coffee',        'Café / boissons',     'Coffee & drinks',     'قهوة ومشروبات',  'coffee'),
  ('printer',       'Imprimante',          'Printer',             'طابعة',          'printer'),
  ('quiet_zone',    'Zone calme',          'Quiet zone',          'منطقة هادئة',    'volume-off'),
  ('access_24_7',   'Accès 24h/24',        '24/7 access',         'دخول 24/24',     'clock');

CREATE TABLE IF NOT EXISTS resource_amenities (
  resource_id      INT UNSIGNED NOT NULL,
  amenity_id       SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (resource_id, amenity_id),
  KEY idx_resource_amenities_amenity (amenity_id),
  CONSTRAINT fk_resource_amenities_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_resource_amenities_amenity FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
