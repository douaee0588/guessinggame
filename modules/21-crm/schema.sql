-- =====================================================================
-- Module 21 — CRM : notes et étiquettes sur les clients
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS customer_notes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  customer_user_id INT UNSIGNED NOT NULL,
  author_user_id   INT UNSIGNED NOT NULL,
  body             TEXT NOT NULL COMMENT 'Visible uniquement par l''équipe de l''entreprise',
  is_pinned        TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at       DATETIME NULL,
  KEY idx_customer_notes (business_id, customer_user_id, created_at),
  CONSTRAINT fk_customer_notes_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_customer_notes_customer FOREIGN KEY (customer_user_id) REFERENCES users(id),
  CONSTRAINT fk_customer_notes_author FOREIGN KEY (author_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_tags (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(60) NOT NULL COMMENT 'Ex. VIP, Entreprise, Étudiant',
  color            CHAR(7) NOT NULL DEFAULT '#ad91f4',
  UNIQUE KEY uq_customer_tags (business_id, name),
  CONSTRAINT fk_customer_tags_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_tag_assignments (
  tag_id           INT UNSIGNED NOT NULL,
  customer_user_id INT UNSIGNED NOT NULL,
  assigned_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tag_id, customer_user_id),
  KEY idx_customer_tag_assignments_user (customer_user_id),
  CONSTRAINT fk_customer_tag_assignments_tag FOREIGN KEY (tag_id) REFERENCES customer_tags(id) ON DELETE CASCADE,
  CONSTRAINT fk_customer_tag_assignments_user FOREIGN KEY (customer_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
