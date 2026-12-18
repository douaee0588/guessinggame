-- =====================================================================
-- Module 37 — Location de voitures
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Toutes les dates sont en UTC ; les montants en DECIMAL (jamais FLOAT).
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Flotte de l'agence
CREATE TABLE IF NOT EXISTS car_rental_vehicles (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id           CHAR(36) NOT NULL,
  business_id         INT UNSIGNED NOT NULL,
  brand               VARCHAR(60) NOT NULL COMMENT 'Dacia, Renault, Toyota…',
  model               VARCHAR(60) NOT NULL,
  model_year          SMALLINT UNSIGNED NULL,
  category            ENUM('city','sedan','suv','4x4','van','luxury','utility','classic','scooter','motorcycle','quad','kids') NOT NULL DEFAULT 'city',
  transmission        ENUM('manual','automatic') NOT NULL DEFAULT 'manual',
  fuel                ENUM('petrol','diesel','hybrid','electric') NOT NULL DEFAULT 'diesel',
  seats               TINYINT UNSIGNED NOT NULL DEFAULT 5,
  has_air_conditioning TINYINT(1) NOT NULL DEFAULT 1,
  plate_number        VARCHAR(20) NOT NULL COMMENT 'Visible par l''agence seulement',
  mileage_km          INT UNSIGNED NOT NULL DEFAULT 0,
  daily_price         DECIMAL(10,2) NOT NULL,
  deposit_amount      DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Caution bloquée à la prise du véhicule',
  currency            CHAR(3) NOT NULL DEFAULT 'MAD',
  included_km_per_day SMALLINT UNSIGNED NULL COMMENT 'NULL = kilométrage illimité',
  min_driver_age      TINYINT UNSIGNED NOT NULL DEFAULT 21,
  min_license_years   TINYINT UNSIGNED NOT NULL DEFAULT 2,
  city                VARCHAR(100) NULL,
  status              ENUM('available','maintenance','retired') NOT NULL DEFAULT 'available',
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_car_vehicles_public (public_id),
  UNIQUE KEY uq_car_vehicles_plate (business_id, plate_number),
  KEY idx_car_vehicles_search (status, city, category),
  CONSTRAINT fk_car_vehicles_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_car_vehicles_price CHECK (daily_price > 0 AND deposit_amount >= 0),
  CONSTRAINT chk_car_vehicles_seats CHECK (seats BETWEEN 1 AND 30)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Modèle exact et teinte d'usine (voir car_catalog.php) : le client voit la voiture en 3D dans cette couleur
ALTER TABLE car_rental_vehicles
  ADD COLUMN IF NOT EXISTS catalog_key VARCHAR(40) NULL COMMENT 'Clé de CAR_CATALOG ; NULL = modèle hors catalogue' AFTER model_year,
  ADD COLUMN IF NOT EXISTS body_style VARCHAR(20) NULL COMMENT 'Silhouette 3D : hatch, sedan, suv, pickup…' AFTER catalog_key,
  ADD COLUMN IF NOT EXISTS color_name VARCHAR(60) NULL COMMENT 'Nom commercial de la teinte d''usine' AFTER body_style,
  ADD COLUMN IF NOT EXISTS color_hex CHAR(7) NULL COMMENT 'Couleur affichée en 3D (#rrggbb)' AFTER color_name;

-- Voitures anciennes de collection, motos, scooters et quads (installations existantes)
ALTER TABLE car_rental_vehicles
  MODIFY category ENUM('city','sedan','suv','4x4','van','luxury','utility','classic','scooter','motorcycle','quad','kids') NOT NULL DEFAULT 'city';

-- Options et frais de l'agence (une ligne par entreprise ; NULL = option non proposée)
CREATE TABLE IF NOT EXISTS car_rental_settings (
  business_id            INT UNSIGNED PRIMARY KEY,
  currency               CHAR(3) NOT NULL DEFAULT 'MAD',
  gps_per_day            DECIMAL(10,2) NULL,
  child_seat_per_day     DECIMAL(10,2) NULL,
  extra_driver_per_day   DECIMAL(10,2) NULL,
  full_insurance_per_day DECIMAL(10,2) NULL COMMENT 'Assurance tous risques sans franchise',
  airport_fee            DECIMAL(10,2) NULL COMMENT 'Remise du véhicule à l''aéroport',
  hotel_delivery_fee     DECIMAL(10,2) NULL COMMENT 'Livraison à l''hôtel ou à domicile',
  min_rental_days        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  min_notice_hours       SMALLINT UNSIGNED NOT NULL DEFAULT 4 COMMENT 'Délai minimum avant la prise',
  updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_car_settings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réservations de véhicules
CREATE TABLE IF NOT EXISTS car_rental_bookings (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  vehicle_id        INT UNSIGNED NOT NULL,
  client_user_id    INT UNSIGNED NOT NULL,
  pickup_at         DATETIME NOT NULL,
  return_at         DATETIME NOT NULL,
  rental_days       SMALLINT UNSIGNED NOT NULL,
  pickup_place      ENUM('agency','airport','hotel') NOT NULL DEFAULT 'agency',
  delivery_address  VARCHAR(255) NULL COMMENT 'Hôtel, adresse ou numéro de vol',
  driver_name       VARCHAR(150) NOT NULL,
  driver_birth_date DATE NOT NULL,
  license_number    VARCHAR(40) NOT NULL,
  license_issued_on DATE NOT NULL,
  contact_phone     VARCHAR(30) NOT NULL,
  extras_json       TEXT NULL COMMENT 'Options choisies avec leur prix au moment de la réservation',
  daily_price       DECIMAL(10,2) NOT NULL COMMENT 'Prix figé au moment de la réservation',
  rental_amount     DECIMAL(10,2) NOT NULL,
  extras_amount     DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_price       DECIMAL(10,2) NOT NULL,
  deposit_amount    DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency          CHAR(3) NOT NULL,
  status            ENUM('pending','confirmed','picked_up','returned','cancelled','refused') NOT NULL DEFAULT 'pending',
  mileage_out       INT UNSIGNED NULL,
  mileage_in        INT UNSIGNED NULL,
  agency_note       VARCHAR(500) NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_car_bookings_public (public_id),
  KEY idx_car_bookings_vehicle_period (vehicle_id, status, pickup_at, return_at),
  KEY idx_car_bookings_business (business_id, status, pickup_at),
  KEY idx_car_bookings_client (client_user_id, pickup_at),
  CONSTRAINT fk_car_bookings_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_car_bookings_vehicle FOREIGN KEY (vehicle_id) REFERENCES car_rental_vehicles(id),
  CONSTRAINT fk_car_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_car_bookings_period CHECK (return_at > pickup_at),
  CONSTRAINT chk_car_bookings_mileage CHECK (mileage_in IS NULL OR mileage_out IS NULL OR mileage_in >= mileage_out)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
