-- =====================================================================
-- Module 40 — Location d'articles : caftans et tenues, vélos et scooters
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Un article peut exister en plusieurs exemplaires identiques (stock) :
-- on peut louer tant qu'il reste des exemplaires libres sur toute la période.
-- La location se compte en jours (du jour de retrait au jour de retour inclus).
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS rental_items (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id     CHAR(36) NOT NULL,
  business_id   INT UNSIGNED NOT NULL,
  name          VARCHAR(120) NOT NULL COMMENT 'Ex. : Caftan brodé « Fassi », Vélo de ville, Scooter 125 cm³',
  kind          ENUM('caftan','takchita','djellaba','jabador','jewelry','bike','ebike','scooter','accessory','neggafa','other') NOT NULL,
  description   VARCHAR(500) NULL,
  size          VARCHAR(20) NULL COMMENT 'Taille (38, M…) ou cadre du vélo',
  color         VARCHAR(40) NULL,
  stock         SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Exemplaires identiques',
  daily_price   DECIMAL(10,2) NOT NULL,
  deposit       DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Caution par exemplaire',
  currency      CHAR(3) NOT NULL DEFAULT 'MAD',
  min_days      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  needs_license TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Scooter : permis demandé',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rental_items_public (public_id),
  KEY idx_rental_items_business (business_id, is_active, kind),
  CONSTRAINT fk_rental_items_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_rental_items_values CHECK (daily_price > 0 AND deposit >= 0 AND stock BETWEEN 1 AND 500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Neggafa : la femme qui habille et pare la mariée le jour J (changements de tenues, bijoux, amaria).
ALTER TABLE rental_items
  MODIFY kind ENUM('caftan','takchita','djellaba','jabador','jewelry','bike','ebike','scooter','accessory','neggafa','other') NOT NULL;

-- Tissu et broderie (tenues), autonomie (vélos et scooters électriques),
-- prix à l'heure (sur place) et prix pour 7 jours (appliqué à la réservation).
ALTER TABLE rental_items
  ADD COLUMN IF NOT EXISTS fabric       VARCHAR(150) NULL COMMENT 'Tissu et broderie',
  ADD COLUMN IF NOT EXISTS range_km     SMALLINT UNSIGNED NULL COMMENT 'Autonomie de la batterie (km)',
  ADD COLUMN IF NOT EXISTS hourly_price DECIMAL(10,2) NULL COMMENT 'À l’heure, sur place sans réservation',
  ADD COLUMN IF NOT EXISTS weekly_price DECIMAL(10,2) NULL COMMENT 'Prix pour 7 jours';

-- Ce que la boutique inclut et propose : casque et cadenas, livraison à
-- l'hôtel, essayage, retouches, nettoyage… et les circuits conseillés.
CREATE TABLE IF NOT EXISTS rental_shop_info (
  business_id   INT UNSIGNED NOT NULL PRIMARY KEY,
  included      TEXT NULL COMMENT 'Une ligne par élément inclus',
  services      TEXT NULL COMMENT 'Une ligne par service, « Nom — prix »',
  routes        TEXT NULL COMMENT 'Circuits conseillés, une ligne chacun',
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rental_shop_info_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rental_item_bookings (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id       CHAR(36) NOT NULL,
  business_id     INT UNSIGNED NOT NULL,
  item_id         INT UNSIGNED NOT NULL,
  item_name       VARCHAR(120) NOT NULL COMMENT 'Figé au moment de la réservation',
  client_user_id  INT UNSIGNED NOT NULL,
  quantity        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  start_date      DATE NOT NULL COMMENT 'Jour de retrait (date locale)',
  end_date        DATE NOT NULL COMMENT 'Jour de retour (inclus)',
  days            SMALLINT UNSIGNED NOT NULL,
  unit_price      DECIMAL(10,2) NOT NULL COMMENT 'Prix par jour et par exemplaire',
  total_price     DECIMAL(10,2) NOT NULL,
  deposit_total   DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency        CHAR(3) NOT NULL,
  contact_phone   VARCHAR(30) NOT NULL,
  license_number  VARCHAR(40) NULL,
  notes           VARCHAR(500) NULL COMMENT 'Retouches, occasion, hauteur du cycliste…',
  status          ENUM('pending','confirmed','picked_up','returned','cancelled','refused') NOT NULL DEFAULT 'pending',
  shop_note       VARCHAR(500) NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rental_bookings_public (public_id),
  KEY idx_rental_bookings_item (item_id, status, start_date, end_date),
  KEY idx_rental_bookings_business (business_id, status, start_date),
  KEY idx_rental_bookings_client (client_user_id, start_date),
  CONSTRAINT fk_rental_bookings_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_rental_bookings_item FOREIGN KEY (item_id) REFERENCES rental_items(id),
  CONSTRAINT fk_rental_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_rental_bookings_period CHECK (end_date >= start_date AND quantity >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
