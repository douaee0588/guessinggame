-- =====================================================================
-- Module 06 — Photos et médias envoyés par les entreprises
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources, users
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Les fichiers restent hors du dossier web (comme les documents de
-- vérification). Seul storage_key est enregistré, jamais un chemin libre.
CREATE TABLE IF NOT EXISTS media_files (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  uploaded_by_user_id INT UNSIGNED NOT NULL,
  storage_key      VARCHAR(190) NOT NULL COMMENT 'Nom de fichier aléatoire généré par le serveur',
  original_filename VARCHAR(255) NOT NULL,
  mime_type        ENUM('image/jpeg','image/png','image/webp') NOT NULL,
  file_size        INT UNSIGNED NOT NULL,
  width_px         SMALLINT UNSIGNED NULL,
  height_px        SMALLINT UNSIGNED NULL,
  alt_text         VARCHAR(255) NULL COMMENT 'Texte alternatif (accessibilité)',
  sha256           CHAR(64) NOT NULL,
  moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at       DATETIME NULL,
  UNIQUE KEY uq_media_files_public (public_id),
  UNIQUE KEY uq_media_files_storage (storage_key),
  KEY idx_media_files_business (business_id, deleted_at),
  CONSTRAINT fk_media_files_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_media_files_uploader FOREIGN KEY (uploaded_by_user_id) REFERENCES users(id),
  CONSTRAINT chk_media_files_size CHECK (file_size BETWEEN 1 AND 10485760)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resource_media (
  resource_id      INT UNSIGNED NOT NULL,
  media_id         INT UNSIGNED NOT NULL,
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  is_cover         TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (resource_id, media_id),
  KEY idx_resource_media_media (media_id),
  CONSTRAINT fk_resource_media_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_resource_media_media FOREIGN KEY (media_id) REFERENCES media_files(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE staff_members
  ADD CONSTRAINT fk_staff_members_photo FOREIGN KEY IF NOT EXISTS (photo_media_id) REFERENCES media_files(id) ON DELETE SET NULL;
