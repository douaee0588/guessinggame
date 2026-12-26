-- Avis et codes promo pour tous les services, cadeaux de fidélité, trajets du chauffeur, portions par jour.
-- Ajouts seulement : aucune donnée existante n'est changée. Peut être exécuté plusieurs fois.
ALTER TABLE reviews MODIFY reservation_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS order_kind VARCHAR(30) NULL,
  ADD COLUMN IF NOT EXISTS order_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS order_title VARCHAR(200) NULL,
  ADD UNIQUE KEY IF NOT EXISTS uq_reviews_order (order_kind, order_id);
ALTER TABLE promo_code_redemptions
  ADD COLUMN IF NOT EXISTS order_kind VARCHAR(30) NULL,
  ADD COLUMN IF NOT EXISTS order_id INT UNSIGNED NULL;
ALTER TABLE food_dishes ADD COLUMN IF NOT EXISTS daily_stock SMALLINT UNSIGNED NULL COMMENT 'Portions par jour, vide = sans limite';
CREATE TABLE IF NOT EXISTS loyalty_rewards (
  promo_code_id INT UNSIGNED NOT NULL PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  business_id INT UNSIGNED NOT NULL,
  points INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_loyalty_rewards_user (user_id, business_id),
  CONSTRAINT fk_loyalty_rewards_promo FOREIGN KEY (promo_code_id) REFERENCES promo_codes (id) ON DELETE CASCADE,
  CONSTRAINT fk_loyalty_rewards_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_loyalty_rewards_business FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS appointment_routes (
  appointment_id INT UNSIGNED NOT NULL PRIMARY KEY,
  from_lat DECIMAL(9,6) NOT NULL, from_lng DECIMAL(9,6) NOT NULL,
  to_lat DECIMAL(9,6) NOT NULL, to_lng DECIMAL(9,6) NOT NULL,
  CONSTRAINT fk_appointment_routes FOREIGN KEY (appointment_id) REFERENCES appointments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS waiting_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  business_id INT UNSIGNED NOT NULL,
  kind VARCHAR(12) NOT NULL COMMENT 'room, car, item, chef, slot, session',
  target_id INT UNSIGNED NOT NULL,
  label VARCHAR(190) NOT NULL,
  starts_local DATETIME NOT NULL,
  ends_local DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notified_at DATETIME NULL,
  UNIQUE KEY uq_waiting_requests (user_id, kind, target_id, starts_local, ends_local),
  KEY idx_waiting_requests_todo (notified_at, starts_local),
  CONSTRAINT fk_waiting_requests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_waiting_requests_business FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
