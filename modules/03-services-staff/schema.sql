-- =====================================================================
-- Module 03 — Prestations et employés (salon, clinique, auto-école…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources
-- Modules requis avant celui-ci   : 02-team
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS business_services (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  category         VARCHAR(100) NULL COMMENT 'Ex. Coupe, Soins, Consultation',
  name             VARCHAR(150) NOT NULL,
  description      TEXT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  buffer_minutes   SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Temps de préparation après la prestation',
  price            DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  is_online        TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Rendez-vous en visio',
  status           ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_services_public (public_id),
  KEY idx_business_services_business (business_id, status, sort_order),
  CONSTRAINT fk_business_services_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_business_services_duration CHECK (duration_minutes BETWEEN 5 AND 1440),
  CONSTRAINT chk_business_services_price CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_members (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  business_member_id INT UNSIGNED NULL COMMENT 'Lien optionnel vers un compte de l''équipe',
  display_name     VARCHAR(150) NOT NULL,
  job_title        VARCHAR(100) NULL,
  bio              TEXT NULL,
  photo_media_id   INT UNSIGNED NULL,
  accepts_online_booking TINYINT(1) NOT NULL DEFAULT 1,
  status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_staff_members_public (public_id),
  KEY idx_staff_members_business (business_id, status),
  CONSTRAINT fk_staff_members_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_staff_members_member FOREIGN KEY (business_member_id) REFERENCES business_members(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quels employés peuvent faire quelles prestations (prix spécifique possible)
CREATE TABLE IF NOT EXISTS staff_services (
  staff_id         INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NOT NULL,
  price_override   DECIMAL(10,2) NULL,
  PRIMARY KEY (staff_id, service_id),
  KEY idx_staff_services_service (service_id),
  CONSTRAINT fk_staff_services_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE,
  CONSTRAINT fk_staff_services_service FOREIGN KEY (service_id) REFERENCES business_services(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Horaires de travail hebdomadaires de chaque employé (1 = lundi … 7 = dimanche)
CREATE TABLE IF NOT EXISTS staff_working_hours (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id         INT UNSIGNED NOT NULL,
  weekday          TINYINT UNSIGNED NOT NULL,
  starts_at        TIME NOT NULL,
  ends_at          TIME NOT NULL,
  KEY idx_staff_working_hours (staff_id, weekday),
  CONSTRAINT fk_staff_working_hours_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE,
  CONSTRAINT chk_staff_working_hours_weekday CHECK (weekday BETWEEN 1 AND 7),
  CONSTRAINT chk_staff_working_hours_range CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Congés, absences, pauses exceptionnelles
CREATE TABLE IF NOT EXISTS staff_time_off (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id         INT UNSIGNED NOT NULL,
  starts_at        DATETIME NOT NULL,
  ends_at          DATETIME NOT NULL,
  reason           VARCHAR(190) NULL,
  KEY idx_staff_time_off (staff_id, starts_at, ends_at),
  CONSTRAINT fk_staff_time_off_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE,
  CONSTRAINT chk_staff_time_off_range CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fermetures exceptionnelles de l'entreprise (jours fériés, travaux…)
CREATE TABLE IF NOT EXISTS business_closures (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL COMMENT 'NULL = toute l''entreprise est fermée',
  starts_at        DATETIME NOT NULL,
  ends_at          DATETIME NOT NULL,
  reason           VARCHAR(190) NULL,
  KEY idx_business_closures (business_id, starts_at, ends_at),
  CONSTRAINT fk_business_closures_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_closures_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT chk_business_closures_range CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une réservation peut maintenant porter sur une prestation et un employé
ALTER TABLE reservations
  ADD COLUMN IF NOT EXISTS service_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS staff_id INT UNSIGNED NULL;
ALTER TABLE reservations
  ADD CONSTRAINT fk_reservations_service FOREIGN KEY IF NOT EXISTS (service_id) REFERENCES business_services(id),
  ADD CONSTRAINT fk_reservations_staff FOREIGN KEY IF NOT EXISTS (staff_id) REFERENCES staff_members(id);
CREATE INDEX IF NOT EXISTS idx_reservations_staff_time ON reservations (staff_id, starts_at, ends_at);
