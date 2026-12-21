-- =====================================================================
-- Module 42 — Rendez-vous : hammam et spa, studio photo, chauffeur privé
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS). MariaDB 10.4+.
-- L'entreprise décrit ses prestations (gommage au savon noir, séance photo
-- famille, transfert aéroport…) et ses horaires. Les créneaux sont calculés :
-- un créneau est libre tant que les rendez-vous qui le chevauchent restent
-- moins nombreux que la capacité (cabines, plateaux ou véhicules).
-- Les dates sont stockées en UTC.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS appointment_settings (
  business_id        INT UNSIGNED NOT NULL PRIMARY KEY,
  capacity           SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Rendez-vous en parallèle : cabines, plateaux, véhicules',
  slot_step_minutes  SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  opens_at           TIME NOT NULL DEFAULT '09:00:00' COMMENT 'Heure locale',
  closes_at          TIME NOT NULL DEFAULT '20:00:00' COMMENT 'Heure locale ; un rendez-vous doit finir avant',
  closed_days        VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'Jours fermés, 0 = dimanche … 6 = samedi, ex. « 0,5 »',
  min_notice_hours   SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  booking_days_ahead SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  auto_confirm       TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 : le rendez-vous est confirmé sans validation',
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_appointment_settings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_appointment_settings_values CHECK (capacity BETWEEN 1 AND 50 AND slot_step_minutes BETWEEN 10 AND 240 AND closes_at > opens_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_services (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  name              VARCHAR(120) NOT NULL,
  description       VARCHAR(500) NULL,
  duration_minutes  SMALLINT UNSIGNED NOT NULL,
  price             DECIMAL(10,2) NOT NULL,
  currency          CHAR(3) NOT NULL DEFAULT 'MAD',
  needs_address     TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Chauffeur : adresse de départ et destination demandées',
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_appointment_services_public (public_id),
  KEY idx_appointment_services_business (business_id, is_active),
  CONSTRAINT fk_appointment_services_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_appointment_services_values CHECK (price >= 0 AND duration_minutes BETWEEN 10 AND 720)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ce que comprend chaque prestation, les packs, et pour un studio : photos retouchées et délai.
ALTER TABLE appointment_services
  ADD COLUMN IF NOT EXISTS includes TEXT NULL COMMENT 'Une étape ou un élément par ligne : vapeur, savon noir, gommage…',
  ADD COLUMN IF NOT EXISTS is_pack TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 : forfait (pack mariée, duo, hammam…)',
  ADD COLUMN IF NOT EXISTS photos_count SMALLINT UNSIGNED NULL COMMENT 'Studio : nombre de photos retouchées',
  ADD COLUMN IF NOT EXISTS delivery_days SMALLINT UNSIGNED NULL COMMENT 'Studio : délai de livraison en jours',
  ADD COLUMN IF NOT EXISTS vehicle VARCHAR(150) NULL COMMENT 'Chauffeur : véhicule utilisé pour ce trajet';
-- Hammam : horaires pour les femmes et pour les hommes (texte libre).
ALTER TABLE appointment_settings
  ADD COLUMN IF NOT EXISTS women_hours VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS men_hours VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS languages VARCHAR(120) NULL COMMENT 'Chauffeur : langues parlées par les chauffeurs';

CREATE TABLE IF NOT EXISTS appointments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NOT NULL,
  client_user_id   INT UNSIGNED NOT NULL,
  starts_at        DATETIME NOT NULL COMMENT 'UTC',
  ends_at          DATETIME NOT NULL COMMENT 'UTC',
  service_name     VARCHAR(120) NOT NULL COMMENT 'Figé au moment de la réservation',
  price            DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  people           TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Personnes ou passagers',
  pickup_address   VARCHAR(200) NULL,
  destination      VARCHAR(200) NULL,
  contact_phone    VARCHAR(30) NOT NULL,
  notes            VARCHAR(500) NULL COMMENT 'Numéro de vol, préférences, bagages…',
  status           ENUM('pending','confirmed','completed','cancelled','refused','no_show') NOT NULL DEFAULT 'pending',
  business_note    VARCHAR(500) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_appointments_public (public_id),
  KEY idx_appointments_business (business_id, status, starts_at),
  KEY idx_appointments_client (client_user_id, starts_at),
  CONSTRAINT fk_appointments_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_appointments_service FOREIGN KEY (service_id) REFERENCES appointment_services(id),
  CONSTRAINT fk_appointments_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_appointments_period CHECK (ends_at > starts_at AND people BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
