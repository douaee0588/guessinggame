-- Tables minimales du cœur SYNKRA, reconstituées à partir des requêtes PHP. Sert UNIQUEMENT aux tests
-- (installer database/services_extension.sql sur une base vide). Ne remplace pas database/install.sql.
SET NAMES utf8mb4;
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL UNIQUE,
  first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE, phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'pending',
  email_verified_at DATETIME NULL, password_changed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, deleted_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE user_roles (
  user_id INT UNSIGNED NOT NULL, role_code VARCHAR(40) NOT NULL, revoked_at DATETIME NULL,
  PRIMARY KEY (user_id, role_code), FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE business_types (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, type_key VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO business_types (type_key, name) VALUES ('coworking', 'Coworking');
CREATE TABLE businesses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, public_id CHAR(36) NOT NULL UNIQUE,
  owner_user_id INT UNSIGNED NOT NULL, business_type_id INT UNSIGNED NOT NULL,
  display_name VARCHAR(150) NOT NULL, city VARCHAR(100) NULL, country_code CHAR(2) NULL,
  time_zone VARCHAR(64) NOT NULL DEFAULT 'UTC', template_key VARCHAR(50) NOT NULL DEFAULT 'reservation',
  verification_status VARCHAR(20) NOT NULL DEFAULT 'draft', operational_status VARCHAR(20) NOT NULL DEFAULT 'active',
  FOREIGN KEY (owner_user_id) REFERENCES users(id), FOREIGN KEY (business_type_id) REFERENCES business_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE resources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, public_id CHAR(36) NOT NULL UNIQUE,
  business_id INT UNSIGNED NOT NULL, slug VARCHAR(120) NOT NULL, resource_type VARCHAR(40) NOT NULL,
  name VARCHAR(150) NOT NULL, description TEXT NULL, city VARCHAR(100) NULL, capacity INT UNSIGNED NULL,
  price DECIMAL(10,2) NOT NULL, pricing_unit VARCHAR(20) NOT NULL, currency CHAR(3) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active', FOREIGN KEY (business_id) REFERENCES businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE reservations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, public_id CHAR(36) NOT NULL UNIQUE,
  business_id INT UNSIGNED NOT NULL, resource_id INT UNSIGNED NOT NULL, client_user_id INT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL, guest_count INT UNSIGNED NOT NULL DEFAULT 1,
  status VARCHAR(20) NOT NULL DEFAULT 'pending', total_price DECIMAL(10,2) NOT NULL, currency CHAR(3) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (business_id) REFERENCES businesses(id), FOREIGN KEY (resource_id) REFERENCES resources(id),
  FOREIGN KEY (client_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE business_customers (
  business_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, registered_at DATETIME NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active', PRIMARY KEY (business_id, user_id),
  FOREIGN KEY (business_id) REFERENCES businesses(id), FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
