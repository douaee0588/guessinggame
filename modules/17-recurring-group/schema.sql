-- =====================================================================
-- Module 17 — Réservations récurrentes et réservations de groupe
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources, users
-- Modules requis avant celui-ci   : 09-payments
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Une série génère des lignes normales dans reservations (series_id),
-- ce qui garde la vérification de disponibilité existante.
CREATE TABLE IF NOT EXISTS reservation_series (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NOT NULL,
  client_user_id   INT UNSIGNED NOT NULL,
  frequency        ENUM('daily','weekly','biweekly','monthly') NOT NULL,
  weekday_mask     TINYINT UNSIGNED NULL COMMENT 'Pour weekly : 1=lundi … 64=dimanche',
  local_start_time TIME NOT NULL,
  local_end_time   TIME NOT NULL,
  first_date       DATE NOT NULL,
  until_date       DATE NULL,
  occurrence_count SMALLINT UNSIGNED NULL,
  status           ENUM('active','paused','ended','cancelled') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservation_series_public (public_id),
  KEY idx_reservation_series_client (client_user_id, status),
  CONSTRAINT fk_reservation_series_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_reservation_series_resource FOREIGN KEY (resource_id) REFERENCES resources(id),
  CONSTRAINT fk_reservation_series_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_reservation_series_end CHECK (until_date IS NOT NULL OR occurrence_count IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reservations ADD COLUMN IF NOT EXISTS series_id INT UNSIGNED NULL;
ALTER TABLE reservations
  ADD CONSTRAINT fk_reservations_series FOREIGN KEY IF NOT EXISTS (series_id) REFERENCES reservation_series(id);

-- Participants invités à une réservation (partage d'une salle, paiement divisé)
CREATE TABLE IF NOT EXISTS reservation_participants (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id   INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NULL,
  invited_email    VARCHAR(190) NOT NULL,
  share_amount     DECIMAL(10,2) NOT NULL DEFAULT 0,
  payment_id       INT UNSIGNED NULL,
  status           ENUM('invited','accepted','declined','paid') NOT NULL DEFAULT 'invited',
  invite_token_hash CHAR(64) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservation_participants (reservation_id, invited_email),
  KEY idx_reservation_participants_user (user_id),
  CONSTRAINT fk_reservation_participants_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  CONSTRAINT fk_reservation_participants_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_reservation_participants_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
