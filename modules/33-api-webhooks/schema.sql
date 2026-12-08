-- =====================================================================
-- Module 33 — API publique et webhooks
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS api_keys (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(100) NOT NULL,
  key_prefix       CHAR(8) NOT NULL COMMENT 'Affiché pour reconnaître la clé (sk_live_…)',
  key_hash         CHAR(64) NOT NULL COMMENT 'SHA-256 : la clé complète n''est montrée qu''une seule fois',
  scopes           VARCHAR(500) NOT NULL DEFAULT 'resources:read' COMMENT 'Ex. resources:read,reservations:write',
  last_used_at     DATETIME NULL,
  expires_at       DATETIME NULL,
  revoked_at       DATETIME NULL,
  created_by_user_id INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_api_keys_public (public_id),
  UNIQUE KEY uq_api_keys_hash (key_hash),
  KEY idx_api_keys_business (business_id, revoked_at),
  CONSTRAINT fk_api_keys_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_api_keys_creator FOREIGN KEY (created_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_endpoints (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  url              VARCHAR(500) NOT NULL COMMENT 'HTTPS uniquement',
  events           VARCHAR(500) NOT NULL COMMENT 'Ex. reservation.created,reservation.cancelled',
  signing_secret_encrypted VARBINARY(255) NOT NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  failure_count    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_webhook_endpoints_public (public_id),
  KEY idx_webhook_endpoints_business (business_id, is_active),
  CONSTRAINT fk_webhook_endpoints_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_deliveries (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  webhook_endpoint_id INT UNSIGNED NOT NULL,
  event_type       VARCHAR(60) NOT NULL,
  event_id         CHAR(36) NOT NULL,
  payload_json     LONGTEXT NOT NULL CHECK (JSON_VALID(payload_json)),
  response_status  SMALLINT UNSIGNED NULL,
  attempts         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at  DATETIME NULL,
  delivered_at     DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_webhook_deliveries_event (webhook_endpoint_id, event_id),
  KEY idx_webhook_deliveries_retry (delivered_at, next_attempt_at),
  CONSTRAINT fk_webhook_deliveries_endpoint FOREIGN KEY (webhook_endpoint_id) REFERENCES webhook_endpoints(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
