-- =====================================================================
-- Module 32 — Centre d'aide et tickets de support
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS help_articles (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(120) NOT NULL,
  locale           VARCHAR(10) NOT NULL DEFAULT 'fr',
  audience         ENUM('customer','professional','all') NOT NULL DEFAULT 'all',
  category         VARCHAR(80) NOT NULL,
  title            VARCHAR(190) NOT NULL,
  body_markdown    MEDIUMTEXT NOT NULL,
  video_url        VARCHAR(500) NULL,
  is_published     TINYINT(1) NOT NULL DEFAULT 0,
  helpful_yes      INT UNSIGNED NOT NULL DEFAULT 0,
  helpful_no       INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_help_articles (slug, locale),
  FULLTEXT KEY ft_help_articles (title, body_markdown)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_tickets (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  business_id      INT UNSIGNED NULL,
  category         ENUM('account','billing','booking','technical','verification','other') NOT NULL,
  subject          VARCHAR(190) NOT NULL,
  priority         ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  status           ENUM('open','waiting_customer','waiting_support','resolved','closed') NOT NULL DEFAULT 'open',
  assigned_to_user_id INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at      DATETIME NULL,
  UNIQUE KEY uq_support_tickets_public (public_id),
  KEY idx_support_tickets_status (status, priority, created_at),
  KEY idx_support_tickets_user (user_id),
  CONSTRAINT fk_support_tickets_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_support_tickets_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE SET NULL,
  CONSTRAINT fk_support_tickets_assignee FOREIGN KEY (assigned_to_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_ticket_messages (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id        INT UNSIGNED NOT NULL,
  author_user_id   INT UNSIGNED NOT NULL,
  is_internal_note TINYINT(1) NOT NULL DEFAULT 0,
  body             TEXT NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_support_ticket_messages_ticket (ticket_id, created_at),
  CONSTRAINT fk_support_ticket_messages_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
  CONSTRAINT fk_support_ticket_messages_author FOREIGN KEY (author_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
