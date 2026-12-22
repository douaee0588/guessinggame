-- =====================================================================
-- Module 20 — Notifications (e-mail, SMS, WhatsApp, in-app) et rappels
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS notification_preferences (
  user_id          INT UNSIGNED NOT NULL,
  event_key        VARCHAR(60) NOT NULL COMMENT 'Ex. reservation_reminder, new_message, marketing',
  channel          ENUM('email','sms','whatsapp','in_app','push') NOT NULL,
  enabled          TINYINT(1) NOT NULL DEFAULT 1,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, event_key, channel),
  CONSTRAINT fk_notification_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS phone_verified_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS whatsapp_opt_in_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS preferred_locale VARCHAR(10) NOT NULL DEFAULT 'fr';

-- File d'attente : un script cron envoie les lignes 'queued' dont send_after est passé
CREATE TABLE IF NOT EXISTS notification_queue (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NULL,
  business_id      INT UNSIGNED NULL,
  channel          ENUM('email','sms','whatsapp','in_app','push') NOT NULL,
  event_key        VARCHAR(60) NOT NULL,
  recipient        VARCHAR(190) NOT NULL COMMENT 'E-mail ou numéro E.164',
  template_key     VARCHAR(80) NOT NULL,
  payload_json     LONGTEXT NOT NULL CHECK (JSON_VALID(payload_json)),
  dedupe_key       VARCHAR(190) NULL COMMENT 'Ex. reminder-24h:<reservation_public_id> pour ne pas envoyer deux fois',
  send_after       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status           ENUM('queued','sending','sent','failed','cancelled') NOT NULL DEFAULT 'queued',
  attempts         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  provider_message_id VARCHAR(190) NULL,
  last_error       VARCHAR(500) NULL,
  sent_at          DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_notification_queue_dedupe (dedupe_key),
  KEY idx_notification_queue_due (status, send_after),
  KEY idx_notification_queue_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications affichées dans l'application (cloche)
CREATE TABLE IF NOT EXISTS in_app_notifications (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  business_id      INT UNSIGNED NULL,
  title            VARCHAR(150) NOT NULL,
  body             VARCHAR(500) NULL,
  link_url         VARCHAR(255) NULL COMMENT 'Chemin relatif interne uniquement',
  read_at          DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_in_app_notifications_unread (user_id, read_at, created_at),
  CONSTRAINT fk_in_app_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_in_app_notifications_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rappels de la veille déjà envoyés (un seul par commande et par date)
CREATE TABLE IF NOT EXISTS booking_reminders_sent (
  kind             VARCHAR(20) NOT NULL,
  booking_id       INT UNSIGNED NOT NULL,
  event_day        DATE NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kind, booking_id, event_day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réglages des rappels par entreprise
CREATE TABLE IF NOT EXISTS business_reminder_settings (
  business_id      INT UNSIGNED NOT NULL,
  channel          ENUM('email','sms','whatsapp') NOT NULL,
  hours_before     SMALLINT UNSIGNED NOT NULL,
  is_enabled       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (business_id, channel, hours_before),
  CONSTRAINT fk_business_reminder_settings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
