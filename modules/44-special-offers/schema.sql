-- =====================================================================
-- Module 44 — Offres spéciales : réductions sur quelques articles choisis
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses
-- Modules requis avant celui-ci   : 37-car-rental, 38-moroccan-food, 40-item-rental, 42-appointments
-- Ré-exécutable (IF NOT EXISTS). MariaDB 10.4+.
-- Chaque entreprise choisit elle-même quelques articles (une voiture, un
-- caftan, une prestation, un plat) et leur donne une réduction en % pour
-- une occasion (Nouvel an, Ramadan, Aïd…) entre deux dates.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS special_offers (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id    CHAR(36) NOT NULL,
  business_id  INT UNSIGNED NOT NULL,
  item_type    ENUM('vehicle','rental_item','appointment_service','food_dish') NOT NULL,
  item_id      INT UNSIGNED NOT NULL,
  occasion     ENUM('new_year','ramadan','eid_fitr','eid_adha','summer','other') NOT NULL,
  percent_off  TINYINT UNSIGNED NOT NULL,
  starts_on    DATE NOT NULL,
  ends_on      DATE NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_special_offers_public_id (public_id),
  UNIQUE KEY uq_special_offers_item_start (item_type, item_id, starts_on),
  KEY idx_special_offers_business (business_id, ends_on),
  CONSTRAINT fk_special_offers_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_special_offers_percent CHECK (percent_off BETWEEN 5 AND 50),
  CONSTRAINT chk_special_offers_dates CHECK (ends_on >= starts_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
