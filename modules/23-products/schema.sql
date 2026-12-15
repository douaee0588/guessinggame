-- =====================================================================
-- Module 23 — Produits, stock et options ajoutées à une réservation
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS products (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  sku              VARCHAR(60) NULL,
  name             VARCHAR(150) NOT NULL COMMENT 'Ex. Café, Projecteur, Shampoing',
  description      TEXT NULL,
  kind             ENUM('consumable','addon_service','equipment','retail') NOT NULL DEFAULT 'addon_service',
  price            DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  track_stock      TINYINT(1) NOT NULL DEFAULT 0,
  stock_quantity   INT NOT NULL DEFAULT 0,
  low_stock_threshold INT UNSIGNED NULL,
  bookable_as_addon TINYINT(1) NOT NULL DEFAULT 1,
  status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_products_public (public_id),
  UNIQUE KEY uq_products_sku (business_id, sku),
  KEY idx_products_business (business_id, status),
  CONSTRAINT fk_products_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movements (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id       INT UNSIGNED NOT NULL,
  quantity_change  INT NOT NULL,
  reason           ENUM('purchase','sale','reservation_addon','adjustment','loss','return') NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  note             VARCHAR(255) NULL,
  created_by_user_id INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_stock_movements_product (product_id, created_at),
  CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_stock_movements_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL,
  CONSTRAINT fk_stock_movements_user FOREIGN KEY (created_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservation_addons (
  reservation_id   INT UNSIGNED NOT NULL,
  product_id       INT UNSIGNED NOT NULL,
  quantity         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  unit_price_snapshot DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (reservation_id, product_id),
  CONSTRAINT fk_reservation_addons_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  CONSTRAINT fk_reservation_addons_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT chk_reservation_addons_qty CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
