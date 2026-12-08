-- =====================================================================
-- Module 04 — Cours collectifs / sessions à places limitées (yoga, ateliers…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources, users
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS class_sessions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NULL,
  resource_id      INT UNSIGNED NULL COMMENT 'Salle utilisée',
  staff_id         INT UNSIGNED NULL COMMENT 'Professeur / animateur',
  title            VARCHAR(150) NOT NULL,
  starts_at        DATETIME NOT NULL,
  ends_at          DATETIME NOT NULL,
  capacity         SMALLINT UNSIGNED NOT NULL,
  price            DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  status           ENUM('scheduled','cancelled','completed') NOT NULL DEFAULT 'scheduled',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_class_sessions_public (public_id),
  KEY idx_class_sessions_business_time (business_id, starts_at),
  CONSTRAINT fk_class_sessions_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_class_sessions_service FOREIGN KEY (service_id) REFERENCES business_services(id) ON DELETE SET NULL,
  CONSTRAINT fk_class_sessions_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE SET NULL,
  CONSTRAINT fk_class_sessions_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE SET NULL,
  CONSTRAINT chk_class_sessions_range CHECK (ends_at > starts_at),
  CONSTRAINT chk_class_sessions_capacity CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS class_bookings (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  class_session_id INT UNSIGNED NOT NULL,
  client_user_id   INT UNSIGNED NOT NULL,
  seats            TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status           ENUM('booked','cancelled','attended','no_show') NOT NULL DEFAULT 'booked',
  customer_pack_id INT UNSIGNED NULL COMMENT 'Payé avec un pack de séances (module 13)',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at     DATETIME NULL,
  UNIQUE KEY uq_class_bookings_public (public_id),
  UNIQUE KEY uq_class_bookings_client (class_session_id, client_user_id),
  KEY idx_class_bookings_client (client_user_id, status),
  CONSTRAINT fk_class_bookings_session FOREIGN KEY (class_session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_class_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
