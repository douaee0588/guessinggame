-- =====================================================================
-- Module 41 — Expériences : cours de cuisine marocaine, excursions et guides
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS). MariaDB 10.4+.
-- Une expérience (« Tajine et pain maison », « Nuit au désert ») a des séances
-- datées, chacune avec un nombre de places. La réservation est immédiate tant
-- qu'il reste des places : pas de validation manuelle.
-- Les dates sont stockées en UTC.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS experiences (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  title             VARCHAR(120) NOT NULL,
  kind              ENUM('cooking_class','tour','workshop','other') NOT NULL,
  description       VARCHAR(1000) NULL,
  duration_minutes  SMALLINT UNSIGNED NOT NULL COMMENT 'Durée d''une séance (jusqu''à 3 jours pour un circuit)',
  meeting_point     VARCHAR(200) NULL,
  includes          VARCHAR(500) NULL COMMENT 'Une ligne par élément inclus : repas, transport, tablier…',
  languages         VARCHAR(80) NULL COMMENT 'Ex. : Français, Arabe, Anglais',
  price_per_person  DECIMAL(10,2) NOT NULL,
  currency          CHAR(3) NOT NULL DEFAULT 'MAD',
  max_group         SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_experiences_public (public_id),
  KEY idx_experiences_business (business_id, is_active),
  CONSTRAINT fk_experiences_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_experiences_values CHECK (price_per_person > 0 AND max_group BETWEEN 1 AND 200 AND duration_minutes BETWEEN 15 AND 4320)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Programme heure par heure, restaurant partenaire pour le repas, et guide.
ALTER TABLE experiences
  ADD COLUMN IF NOT EXISTS program TEXT NULL COMMENT 'Une étape par ligne : « 09:00 — Départ de l''hôtel »',
  ADD COLUMN IF NOT EXISTS partner_restaurant VARCHAR(200) NULL COMMENT 'Où le repas est servi (restaurant partenaire)',
  ADD COLUMN IF NOT EXISTS guide_info VARCHAR(200) NULL COMMENT 'Le guide : langue, spécialité…',
  ADD COLUMN IF NOT EXISTS level VARCHAR(40) NULL COMMENT 'Cours : Débutant, Tous niveaux, Confirmé…',
  ADD COLUMN IF NOT EXISTS recipes TEXT NULL COMMENT 'Cours : une recette apprise par ligne',
  ADD COLUMN IF NOT EXISTS vegetarian_option TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 : une version végétarienne est possible';

CREATE TABLE IF NOT EXISTS experience_sessions (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id      CHAR(36) NOT NULL,
  experience_id  INT UNSIGNED NOT NULL,
  business_id    INT UNSIGNED NOT NULL,
  starts_at      DATETIME NOT NULL COMMENT 'UTC',
  capacity       SMALLINT UNSIGNED NOT NULL,
  status         ENUM('open','cancelled') NOT NULL DEFAULT 'open',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_experience_sessions_public (public_id),
  UNIQUE KEY uq_experience_sessions_slot (experience_id, starts_at),
  KEY idx_experience_sessions_business (business_id, status, starts_at),
  CONSTRAINT fk_experience_sessions_experience FOREIGN KEY (experience_id) REFERENCES experiences(id) ON DELETE CASCADE,
  CONSTRAINT fk_experience_sessions_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_experience_sessions_capacity CHECK (capacity BETWEEN 1 AND 200)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS experience_bookings (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  session_id        INT UNSIGNED NOT NULL,
  client_user_id    INT UNSIGNED NOT NULL,
  participants      SMALLINT UNSIGNED NOT NULL,
  price_per_person  DECIMAL(10,2) NOT NULL COMMENT 'Figé au moment de la réservation',
  total_price       DECIMAL(10,2) NOT NULL,
  currency          CHAR(3) NOT NULL,
  contact_phone     VARCHAR(30) NOT NULL,
  notes             VARCHAR(500) NULL COMMENT 'Allergies, âge des enfants, hôtel de prise en charge…',
  status            ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  cancelled_by      ENUM('client','business') NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_experience_bookings_public (public_id),
  KEY idx_experience_bookings_session (session_id, status),
  KEY idx_experience_bookings_client (client_user_id, created_at),
  CONSTRAINT fk_experience_bookings_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_experience_bookings_session FOREIGN KEY (session_id) REFERENCES experience_sessions(id),
  CONSTRAINT fk_experience_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_experience_bookings_values CHECK (participants >= 1 AND total_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
