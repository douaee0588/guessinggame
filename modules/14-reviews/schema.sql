-- =====================================================================
-- Module 14 — Avis et notes
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources, users
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- Un avis n'est possible qu'après une réservation terminée (1 avis par réservation).
CREATE TABLE IF NOT EXISTS reviews (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL,
  staff_id         INT UNSIGNED NULL,
  reservation_id   INT UNSIGNED NOT NULL,
  author_user_id   INT UNSIGNED NOT NULL,
  rating           TINYINT UNSIGNED NOT NULL,
  rating_cleanliness TINYINT UNSIGNED NULL,
  rating_comfort   TINYINT UNSIGNED NULL,
  rating_value     TINYINT UNSIGNED NULL,
  title            VARCHAR(150) NULL,
  body             TEXT NULL,
  owner_reply      TEXT NULL,
  owner_replied_at DATETIME NULL,
  status           ENUM('pending','published','hidden','removed') NOT NULL DEFAULT 'published',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reviews_public (public_id),
  UNIQUE KEY uq_reviews_reservation (reservation_id),
  KEY idx_reviews_business (business_id, status, created_at),
  KEY idx_reviews_resource (resource_id, status),
  CONSTRAINT fk_reviews_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE SET NULL,
  CONSTRAINT fk_reviews_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE SET NULL,
  CONSTRAINT fk_reviews_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_reviews_author FOREIGN KEY (author_user_id) REFERENCES users(id),
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5
      AND (rating_cleanliness IS NULL OR rating_cleanliness BETWEEN 1 AND 5)
      AND (rating_comfort IS NULL OR rating_comfort BETWEEN 1 AND 5)
      AND (rating_value IS NULL OR rating_value BETWEEN 1 AND 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
