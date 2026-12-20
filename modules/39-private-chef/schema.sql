-- =====================================================================
-- Module 39 — Chef à domicile
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Un chef (entreprise de type private_chef) propose des menus au prix par
-- invité ; le client réserve une date, le chef confirme ou refuse.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Profil du chef (une ligne par entreprise)
CREATE TABLE IF NOT EXISTS chef_profiles (
  business_id        INT UNSIGNED PRIMARY KEY,
  headline           VARCHAR(160) NULL COMMENT 'Ex. : Cuisine fassie revisitée, 15 ans en palace',
  bio                TEXT NULL,
  specialties        VARCHAR(255) NULL COMMENT 'Séparées par des virgules',
  cities_served      VARCHAR(255) NULL,
  min_guests         SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  max_guests         SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  travel_fee         DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Frais de déplacement par prestation',
  currency           CHAR(3) NOT NULL DEFAULT 'MAD',
  min_notice_days    TINYINT UNSIGNED NOT NULL DEFAULT 3,
  max_events_per_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_accepting       TINYINT(1) NOT NULL DEFAULT 1,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_chef_profiles_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_chef_profiles_guests CHECK (min_guests >= 1 AND max_guests >= min_guests)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menus proposés
CREATE TABLE IF NOT EXISTS chef_menus (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id          CHAR(36) NOT NULL,
  business_id        INT UNSIGNED NOT NULL,
  title              VARCHAR(120) NOT NULL,
  cuisine            ENUM('moroccan','mediterranean','french','fusion','vegetarian','pastry','other') NOT NULL DEFAULT 'moroccan',
  description        VARCHAR(500) NULL,
  courses            TEXT NOT NULL COMMENT 'Un plat par ligne',
  price_per_guest    DECIMAL(10,2) NOT NULL,
  min_guests         SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  includes_groceries TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Courses comprises',
  includes_service   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Service à table et vaisselle',
  is_active          TINYINT(1) NOT NULL DEFAULT 1,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_chef_menus_public (public_id),
  KEY idx_chef_menus_business (business_id, is_active),
  CONSTRAINT fk_chef_menus_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_chef_menus_price CHECK (price_per_guest > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jours où le chef n'est pas disponible (congés, autre engagement)
-- Options du chef (serveurs, vaisselle, décoration…) et rangement compris dans un menu.
ALTER TABLE chef_profiles
  ADD COLUMN IF NOT EXISTS extras TEXT NULL COMMENT 'Une option par ligne : « Serveur en tenue traditionnelle — 300 MAD »';
-- Régimes acceptés (végétarien, sans gluten, diabétique…) et dégustation avant un grand événement.
ALTER TABLE chef_profiles
  ADD COLUMN IF NOT EXISTS diets   VARCHAR(255) NULL COMMENT 'Régimes acceptés, séparés par des virgules',
  ADD COLUMN IF NOT EXISTS tasting VARCHAR(255) NULL COMMENT 'Dégustation avant un mariage, des fiançailles…';
ALTER TABLE chef_menus
  ADD COLUMN IF NOT EXISTS includes_cleanup TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Rangement et vaisselle après le repas';

CREATE TABLE IF NOT EXISTS chef_unavailable_days (
  business_id INT UNSIGNED NOT NULL,
  day         DATE NOT NULL COMMENT 'Date locale du chef',
  reason      VARCHAR(120) NULL,
  PRIMARY KEY (business_id, day),
  CONSTRAINT fk_chef_days_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réservations
CREATE TABLE IF NOT EXISTS chef_bookings (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  menu_id          INT UNSIGNED NULL,
  menu_title       VARCHAR(120) NOT NULL COMMENT 'Figé au moment de la réservation',
  client_user_id   INT UNSIGNED NOT NULL,
  event_at         DATETIME NOT NULL COMMENT 'Heure du repas (UTC)',
  event_day        DATE NOT NULL COMMENT 'Date locale du chef, pour la limite par jour',
  guests           SMALLINT UNSIGNED NOT NULL,
  occasion         ENUM('dinner','birthday','ftour','wedding','henna','aqiqa','corporate','other') NOT NULL DEFAULT 'dinner',
  address          VARCHAR(255) NOT NULL,
  city             VARCHAR(100) NOT NULL,
  dietary_notes    VARCHAR(500) NULL COMMENT 'Allergies, halal, sans gluten…',
  contact_phone    VARCHAR(30) NOT NULL,
  price_per_guest  DECIMAL(10,2) NOT NULL,
  travel_fee       DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_price      DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  status           ENUM('pending','confirmed','refused','cancelled','completed') NOT NULL DEFAULT 'pending',
  chef_message     VARCHAR(500) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_chef_bookings_public (public_id),
  KEY idx_chef_bookings_day (business_id, event_day, status),
  KEY idx_chef_bookings_client (client_user_id, event_at),
  CONSTRAINT fk_chef_bookings_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_chef_bookings_menu FOREIGN KEY (menu_id) REFERENCES chef_menus(id) ON DELETE SET NULL,
  CONSTRAINT fk_chef_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_chef_bookings_guests CHECK (guests BETWEEN 1 AND 1000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les plats du chef, avec leur photo et leur composition. Les menus (tables)
-- citent ces plats dans leur liste : la photo s'affiche à côté.
CREATE TABLE IF NOT EXISTS chef_dishes (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id   INT UNSIGNED NOT NULL,
  name          VARCHAR(120) NOT NULL,
  composition   VARCHAR(500) NULL,
  photo_path    VARCHAR(255) NULL COMMENT 'Fichier de assets/chef/dishes',
  sort_order    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_chef_dishes_name (business_id, name),
  CONSTRAINT fk_chef_dishes_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
