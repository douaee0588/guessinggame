-- =====================================================================
-- Module 02 — Équipe de l'entreprise (plusieurs membres par entreprise)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS business_members (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NULL COMMENT 'NULL tant que l''invitation n''est pas acceptée',
  invited_email    VARCHAR(190) NOT NULL,
  member_role      ENUM('manager','receptionist','staff','accountant') NOT NULL DEFAULT 'staff',
  invite_token_hash CHAR(64) NULL COMMENT 'SHA-256 du jeton d''invitation, jamais le jeton en clair',
  invite_expires_at DATETIME NULL,
  status           ENUM('invited','active','suspended','removed') NOT NULL DEFAULT 'invited',
  invited_by_user_id INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  accepted_at      DATETIME NULL,
  removed_at       DATETIME NULL,
  UNIQUE KEY uq_business_members_email (business_id, invited_email),
  UNIQUE KEY uq_business_members_user (business_id, user_id),
  KEY idx_business_members_user (user_id, status),
  CONSTRAINT fk_business_members_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_members_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_business_members_inviter FOREIGN KEY (invited_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
