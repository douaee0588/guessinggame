-- =====================================================================
-- Module 34 — Assistant IA (chatbot, génération du site, réponses aux avis)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS ai_conversations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  user_id          INT UNSIGNED NULL COMMENT 'NULL = visiteur non connecté',
  business_id      INT UNSIGNED NULL,
  context          ENUM('platform','business_site','workspace') NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_activity_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_conversations_public (public_id),
  KEY idx_ai_conversations_user (user_id, last_activity_at),
  CONSTRAINT fk_ai_conversations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_ai_conversations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_messages (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id  INT UNSIGNED NOT NULL,
  role             ENUM('user','assistant','tool') NOT NULL,
  content          MEDIUMTEXT NOT NULL,
  input_tokens     INT UNSIGNED NULL,
  output_tokens    INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ai_messages_conversation (conversation_id, created_at),
  CONSTRAINT fk_ai_messages_conversation FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contenus proposés par l'IA : l'entreprise les relit et les accepte avant publication
CREATE TABLE IF NOT EXISTS ai_generations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  requested_by_user_id INT UNSIGNED NOT NULL,
  generation_type  ENUM('site_copy','resource_description','review_reply','translation','campaign_text','price_suggestion') NOT NULL,
  target_entity_type VARCHAR(40) NULL,
  target_entity_id INT UNSIGNED NULL,
  prompt_summary   VARCHAR(500) NULL,
  output_json      LONGTEXT NOT NULL CHECK (JSON_VALID(output_json)),
  status           ENUM('proposed','accepted','edited','rejected') NOT NULL DEFAULT 'proposed',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at       DATETIME NULL,
  KEY idx_ai_generations_business (business_id, generation_type, created_at),
  CONSTRAINT fk_ai_generations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_ai_generations_user FOREIGN KEY (requested_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quota mensuel d'utilisation de l'IA par entreprise (lié au plan)
CREATE TABLE IF NOT EXISTS ai_usage_monthly (
  business_id      INT UNSIGNED NOT NULL,
  month            CHAR(7) NOT NULL COMMENT 'Format AAAA-MM',
  requests         INT UNSIGNED NOT NULL DEFAULT 0,
  input_tokens     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens    BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (business_id, month),
  CONSTRAINT fk_ai_usage_monthly_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
