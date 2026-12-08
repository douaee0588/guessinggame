-- =====================================================================
-- Module 31 — Signalements (faux établissement, avis abusif, message…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS content_reports (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  reporter_user_id INT UNSIGNED NULL,
  target_type      ENUM('business','resource','review','message','user','media') NOT NULL,
  target_id        INT UNSIGNED NOT NULL,
  reason           ENUM('fraud','fake_listing','inappropriate','spam','safety','copyright','other') NOT NULL,
  details          TEXT NULL,
  status           ENUM('open','investigating','action_taken','dismissed') NOT NULL DEFAULT 'open',
  handled_by_user_id INT UNSIGNED NULL,
  resolution_note  TEXT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at      DATETIME NULL,
  UNIQUE KEY uq_content_reports_public (public_id),
  KEY idx_content_reports_status (status, created_at),
  KEY idx_content_reports_target (target_type, target_id),
  CONSTRAINT fk_content_reports_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_content_reports_handler FOREIGN KEY (handled_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
