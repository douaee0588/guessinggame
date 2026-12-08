-- =====================================================================
-- Module 16 — Liste d'attente
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources, users
-- Modules requis avant celui-ci   : 03-services-staff, 04-classes
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS waitlist_entries (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL,
  service_id       INT UNSIGNED NULL,
  class_session_id INT UNSIGNED NULL,
  user_id          INT UNSIGNED NOT NULL,
  desired_start    DATETIME NOT NULL,
  desired_end      DATETIME NOT NULL,
  guest_count      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  status           ENUM('waiting','notified','booked','expired','cancelled') NOT NULL DEFAULT 'waiting',
  notified_at      DATETIME NULL,
  offer_expires_at DATETIME NULL COMMENT 'Le client a X minutes pour confirmer la place libérée',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_waitlist_entries_public (public_id),
  KEY idx_waitlist_lookup (resource_id, status, desired_start),
  KEY idx_waitlist_class (class_session_id, status, created_at),
  KEY idx_waitlist_user (user_id, status),
  CONSTRAINT fk_waitlist_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_waitlist_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_waitlist_service FOREIGN KEY (service_id) REFERENCES business_services(id) ON DELETE CASCADE,
  CONSTRAINT fk_waitlist_class FOREIGN KEY (class_session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_waitlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_waitlist_range CHECK (desired_end > desired_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
