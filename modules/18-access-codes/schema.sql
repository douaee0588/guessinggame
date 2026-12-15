-- =====================================================================
-- Module 18 — Accès sans clé (QR code / code de porte)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 04-classes
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS reservation_access_codes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id   INT UNSIGNED NOT NULL,
  code_hash        CHAR(64) NOT NULL COMMENT 'SHA-256 du contenu du QR code',
  pin_last2        CHAR(2) NULL,
  valid_from       DATETIME NOT NULL COMMENT 'Ex. 15 minutes avant le début',
  valid_until      DATETIME NOT NULL,
  revoked_at       DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservation_access_codes_hash (code_hash),
  KEY idx_reservation_access_codes_reservation (reservation_id),
  CONSTRAINT fk_reservation_access_codes_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chaque passage (scan à l'entrée) = enregistrement de présence
CREATE TABLE IF NOT EXISTS check_ins (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  class_booking_id INT UNSIGNED NULL,
  user_id          INT UNSIGNED NULL,
  method           ENUM('qr_code','pin','manual') NOT NULL,
  result           ENUM('granted','denied') NOT NULL,
  denied_reason    VARCHAR(100) NULL,
  checked_in_by_user_id INT UNSIGNED NULL COMMENT 'Réceptionniste si manuel',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_check_ins_business (business_id, created_at),
  KEY idx_check_ins_reservation (reservation_id),
  CONSTRAINT fk_check_ins_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_check_ins_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL,
  CONSTRAINT fk_check_ins_class_booking FOREIGN KEY (class_booking_id) REFERENCES class_bookings(id) ON DELETE SET NULL,
  CONSTRAINT fk_check_ins_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_check_ins_staff FOREIGN KEY (checked_in_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
