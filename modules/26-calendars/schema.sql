-- =====================================================================
-- Module 26 — Synchronisation de calendriers (Google, Outlook, flux iCal)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources, users
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Les jetons OAuth doivent être chiffrés par l'application (clé dans .env)
-- avant d'être enregistrés ici.
CREATE TABLE IF NOT EXISTS calendar_connections (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  business_id      INT UNSIGNED NULL,
  staff_id         INT UNSIGNED NULL,
  provider         ENUM('google','microsoft','ical_feed') NOT NULL,
  external_calendar_id VARCHAR(255) NULL,
  access_token_encrypted  VARBINARY(2048) NULL,
  refresh_token_encrypted VARBINARY(2048) NULL,
  token_expires_at DATETIME NULL,
  ical_feed_token_hash CHAR(64) NULL COMMENT 'Pour l''URL secrète d''abonnement .ics',
  sync_direction   ENUM('push','pull','both') NOT NULL DEFAULT 'push',
  last_synced_at   DATETIME NULL,
  status           ENUM('active','error','revoked') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_calendar_connections_feed (ical_feed_token_hash),
  KEY idx_calendar_connections_user (user_id, status),
  CONSTRAINT fk_calendar_connections_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_calendar_connections_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_calendar_connections_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS calendar_event_links (
  calendar_connection_id INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NOT NULL,
  external_event_id VARCHAR(255) NOT NULL,
  synced_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (calendar_connection_id, reservation_id),
  CONSTRAINT fk_calendar_event_links_connection FOREIGN KEY (calendar_connection_id) REFERENCES calendar_connections(id) ON DELETE CASCADE,
  CONSTRAINT fk_calendar_event_links_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Créneaux occupés importés d'un calendrier externe (bloquent la disponibilité)
CREATE TABLE IF NOT EXISTS external_busy_slots (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  calendar_connection_id INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL,
  staff_id         INT UNSIGNED NULL,
  starts_at        DATETIME NOT NULL,
  ends_at          DATETIME NOT NULL,
  external_event_id VARCHAR(255) NOT NULL,
  KEY idx_external_busy_resource (resource_id, starts_at, ends_at),
  KEY idx_external_busy_staff (staff_id, starts_at, ends_at),
  CONSTRAINT fk_external_busy_connection FOREIGN KEY (calendar_connection_id) REFERENCES calendar_connections(id) ON DELETE CASCADE,
  CONSTRAINT fk_external_busy_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_external_busy_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lien de visio pour les rendez-vous en ligne
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS meeting_url VARCHAR(500) NULL;
