-- =====================================================================
-- Module 35 — Journal d'audit (qui a fait quoi, quand)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : aucune
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS audit_logs (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id    INT UNSIGNED NULL,
  business_id      INT UNSIGNED NULL,
  action           VARCHAR(80) NOT NULL COMMENT 'Ex. reservation.confirmed, member.invited, price.changed',
  entity_type      VARCHAR(40) NOT NULL,
  entity_id        INT UNSIGNED NULL,
  changes_json     LONGTEXT NULL COMMENT 'Avant / après, sans données sensibles' CHECK (changes_json IS NULL OR JSON_VALID(changes_json)),
  ip_address       VARBINARY(16) NULL COMMENT 'INET6_ATON()',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_logs_business (business_id, created_at),
  KEY idx_audit_logs_actor (actor_user_id, created_at),
  KEY idx_audit_logs_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Pas de clé étrangère volontairement : le journal doit survivre
-- à la suppression d'un compte ou d'une entreprise.
