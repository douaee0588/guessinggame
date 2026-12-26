-- Paiement d'une commande : sur place, ou en ligne (démonstration, sans argent réel). Peut être relancé sans danger.
CREATE TABLE IF NOT EXISTS order_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_kind VARCHAR(40) NOT NULL,
  order_id INT UNSIGNED NOT NULL,
  business_id INT UNSIGNED NOT NULL,
  client_user_id INT UNSIGNED NOT NULL,
  method ENUM('on_site','online_demo') NOT NULL,
  status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL,
  reference VARCHAR(40) NULL,
  recorded_by INT UNSIGNED NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_order_payments_order (order_kind, order_id),
  KEY idx_order_payments_business (business_id, status),
  CONSTRAINT fk_order_payments_business FOREIGN KEY (business_id) REFERENCES businesses (id) ON DELETE CASCADE,
  CONSTRAINT fk_order_payments_client FOREIGN KEY (client_user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_order_payments_recorder FOREIGN KEY (recorded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
