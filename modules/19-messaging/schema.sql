-- =====================================================================
-- Module 19 — Messagerie client ↔ entreprise
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 06-media
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS conversations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  customer_user_id INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  subject          VARCHAR(190) NULL,
  status           ENUM('open','closed','archived') NOT NULL DEFAULT 'open',
  last_message_at  DATETIME NULL,
  customer_last_read_at DATETIME NULL,
  business_last_read_at DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conversations_public (public_id),
  KEY idx_conversations_business (business_id, status, last_message_at),
  KEY idx_conversations_customer (customer_user_id, last_message_at),
  CONSTRAINT fk_conversations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_conversations_customer FOREIGN KEY (customer_user_id) REFERENCES users(id),
  CONSTRAINT fk_conversations_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id  INT UNSIGNED NOT NULL,
  sender_user_id   INT UNSIGNED NULL COMMENT 'NULL = message automatique du système',
  sender_side      ENUM('customer','business','system','assistant') NOT NULL,
  body             TEXT NOT NULL,
  attachment_media_id INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  edited_at        DATETIME NULL,
  deleted_at       DATETIME NULL,
  KEY idx_messages_conversation (conversation_id, created_at),
  CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_user_id) REFERENCES users(id),
  CONSTRAINT fk_messages_attachment FOREIGN KEY (attachment_media_id) REFERENCES media_files(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
