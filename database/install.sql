-- =====================================================================
-- SYNKRA — Base de données du cœur de la plateforme
-- =====================================================================
-- À exécuter EN PREMIER sur une base vide (MariaDB 10.4+ ou MySQL 8+) :
--   mysql -u root -p -e "CREATE DATABASE plateforme_saas_v3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--   mysql -u root -p plateforme_saas_v3 < database/install.sql
--   mysql -u root -p plateforme_saas_v3 < database/services_extension.sql   (services, facultatif)
--   mysql -u root -p plateforme_saas_v3 < database/demo_data.sql            (démo locale, facultatif)
--
-- Toutes les dates sont en UTC (le backend ouvre chaque connexion avec time_zone='+00:00').
-- Les identifiants publics (public_id) sont des UUID v4 en minuscules ; l'id numérique
-- ne sort jamais de la base.
-- Le script est relançable : chaque table utilise CREATE TABLE IF NOT EXISTS.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ---------------------------------------------------------------------
-- 1. Comptes, rôles, sessions
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('pending','active','suspended','deleted') NOT NULL DEFAULT 'pending',
  email_verified_at DATETIME NULL,
  password_changed_at DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  UNIQUE KEY uq_users_public_id (public_id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rôles globaux : client, business_owner, synkra_admin.
CREATE TABLE IF NOT EXISTS user_roles (
  user_id INT UNSIGNED NOT NULL,
  role_code VARCHAR(40) NOT NULL,
  granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_at DATETIME NULL,
  PRIMARY KEY (user_id, role_code),
  KEY idx_user_roles_role (role_code, revoked_at),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une ligne par connexion (navigateur). Le jeton n'est stocké que haché (SHA-256).
-- remember_* : cookie « rester connecté » (sélecteur + secret haché), valable 30 jours.
CREATE TABLE IF NOT EXISTS user_sessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  session_token_hash CHAR(64) NOT NULL,
  remember_selector CHAR(24) NULL,
  remember_hash CHAR(64) NULL,
  remember_expires_at DATETIME NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  UNIQUE KEY uq_user_sessions_token (session_token_hash),
  UNIQUE KEY uq_user_sessions_remember (remember_selector),
  KEY idx_user_sessions_user (user_id, revoked_at),
  CONSTRAINT fk_user_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_verification_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  email VARCHAR(190) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_verification_token (token_hash),
  KEY idx_email_verification_user (user_id, used_at),
  CONSTRAINT fk_email_verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  requested_ip VARCHAR(45) NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_password_reset_token (token_hash),
  KEY idx_password_reset_user (user_id, used_at),
  CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Limitation des tentatives (connexion, inscription, réinitialisation…).
-- La clé (adresse IP, e-mail…) est hachée : aucune donnée personnelle en clair.
CREATE TABLE IF NOT EXISTS auth_rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(60) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_rate_limits_lookup (scope, key_hash, created_at),
  KEY idx_rate_limits_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS professional_enrollments (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  status ENUM('enrolled','withdrawn','suspended') NOT NULL DEFAULT 'enrolled',
  enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_professional_enrollments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Entreprises
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS business_types (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type_key VARCHAR(50) NOT NULL,
  name VARCHAR(100) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_types_key (type_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO business_types (type_key, name, is_active) VALUES ('coworking', 'Coworking', 1);

-- verification_status : draft → pending (dossier envoyé) → approved / rejected ; suspended par un administrateur.
-- operational_status  : inactive (hors ligne) / active (site en ligne) / archived.
CREATE TABLE IF NOT EXISTS businesses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL,
  owner_user_id INT UNSIGNED NOT NULL,
  business_type_id INT UNSIGNED NOT NULL,
  display_name VARCHAR(150) NOT NULL,
  legal_name VARCHAR(190) NULL,
  legal_structure VARCHAR(40) NULL,
  legal_structure_other VARCHAR(120) NULL,
  registration_number VARCHAR(80) NULL,
  ice_identifier VARCHAR(30) NULL,
  description TEXT NULL,
  country_code CHAR(2) NOT NULL DEFAULT 'MA',
  city VARCHAR(100) NULL,
  address_line_1 VARCHAR(190) NULL,
  address_line_2 VARCHAR(190) NULL,
  postal_code VARCHAR(20) NULL,
  contact_email VARCHAR(190) NULL,
  contact_phone VARCHAR(30) NULL,
  time_zone VARCHAR(64) NOT NULL DEFAULT 'Africa/Casablanca',
  template_key VARCHAR(50) NOT NULL DEFAULT 'reservation',
  verification_status ENUM('draft','pending','approved','rejected','suspended') NOT NULL DEFAULT 'draft',
  operational_status ENUM('inactive','active','archived') NOT NULL DEFAULT 'inactive',
  review_notes TEXT NULL,
  submitted_at DATETIME NULL,
  approved_at DATETIME NULL,
  creation_request_key CHAR(36) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_businesses_public_id (public_id),
  UNIQUE KEY uq_businesses_creation_request (owner_user_id, creation_request_key),
  KEY idx_businesses_owner (owner_user_id, updated_at),
  KEY idx_businesses_status (verification_status, operational_status),
  CONSTRAINT fk_businesses_owner FOREIGN KEY (owner_user_id) REFERENCES users(id),
  CONSTRAINT fk_businesses_type FOREIGN KEY (business_type_id) REFERENCES business_types(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Horaires hebdomadaires (1 = lundi … 7 = dimanche), heure locale de l'entreprise.
CREATE TABLE IF NOT EXISTS business_hours (
  business_id INT UNSIGNED NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL,
  is_closed TINYINT(1) NOT NULL DEFAULT 0,
  opens_at TIME NULL,
  closes_at TIME NULL,
  PRIMARY KEY (business_id, weekday),
  CONSTRAINT chk_business_hours_weekday CHECK (weekday BETWEEN 1 AND 7),
  CONSTRAINT fk_business_hours_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Clients inscrits auprès d'une entreprise.
CREATE TABLE IF NOT EXISTS business_customers (
  business_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('active','suspended','left') NOT NULL DEFAULT 'active',
  registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (business_id, user_id),
  KEY idx_business_customers_user (user_id),
  CONSTRAINT fk_business_customers_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_customers_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Design modifiable (brouillon privé) et design publié du site de l'entreprise.
CREATE TABLE IF NOT EXISTS business_site_settings (
  business_id INT UNSIGNED NOT NULL PRIMARY KEY,
  settings_json LONGTEXT NOT NULL CHECK (JSON_VALID(settings_json)),
  schema_version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_business_site_settings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS business_published_sites (
  business_id INT UNSIGNED NOT NULL PRIMARY KEY,
  published_settings_json LONGTEXT NOT NULL CHECK (JSON_VALID(published_settings_json)),
  schema_version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  published_by_user_id INT UNSIGNED NULL,
  first_published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_business_published_sites_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_published_sites_user FOREIGN KEY (published_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pièces justificatives : le fichier est rangé HORS du dossier web (PRIVATE_DOCUMENTS_PATH),
-- sous un nom aléatoire. Seul le propriétaire (ou un administrateur) peut le télécharger.
CREATE TABLE IF NOT EXISTS business_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL,
  business_id INT UNSIGNED NOT NULL,
  uploaded_by_user_id INT UNSIGNED NOT NULL,
  document_type ENUM('commercial_registration','professional_certificate','supporting_document','identity_card','tax_certificate') NOT NULL,
  storage_filename CHAR(68) NOT NULL,
  original_filename VARCHAR(190) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  status ENUM('uploaded','accepted','rejected') NOT NULL DEFAULT 'uploaded',
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_documents_public_id (public_id),
  UNIQUE KEY uq_business_documents_storage (storage_filename),
  KEY idx_business_documents_business (business_id, uploaded_at),
  CONSTRAINT fk_business_documents_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_documents_user FOREIGN KEY (uploaded_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Base installée avec une version plus ancienne : ajoute les nouveaux types de documents.
ALTER TABLE business_documents MODIFY document_type
  ENUM('commercial_registration','professional_certificate','supporting_document','identity_card','tax_certificate') NOT NULL;

CREATE TABLE IF NOT EXISTS business_document_checks (
  document_id INT UNSIGNED PRIMARY KEY,
  reader ENUM('pdf','photo') NOT NULL,
  keywords VARCHAR(500) NOT NULL,
  notes VARCHAR(1000) NOT NULL DEFAULT '',
  checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_business_document_checks_document FOREIGN KEY (document_id) REFERENCES business_documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historique des décisions de l'équipe SYNKRA sur les dossiers.
CREATE TABLE IF NOT EXISTS business_application_reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id INT UNSIGNED NOT NULL,
  reviewer_user_id INT UNSIGNED NULL,
  decision ENUM('submitted','approved','rejected','suspended','reinstated') NOT NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_business_reviews_business (business_id, created_at),
  CONSTRAINT fk_business_reviews_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_reviews_reviewer FOREIGN KEY (reviewer_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal des actions sur le cycle de vie (dépublier, archiver, restaurer…).
CREATE TABLE IF NOT EXISTS business_lifecycle_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id INT UNSIGNED NOT NULL,
  actor_user_id INT UNSIGNED NULL,
  action VARCHAR(30) NOT NULL,
  from_status VARCHAR(30) NOT NULL,
  to_status VARCHAR(30) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_business_lifecycle_business (business_id, created_at),
  CONSTRAINT fk_business_lifecycle_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_lifecycle_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Espaces et réservations
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS resources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL,
  business_id INT UNSIGNED NOT NULL,
  slug VARCHAR(120) NOT NULL,
  resource_type VARCHAR(40) NOT NULL DEFAULT 'coworking',
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  cover_image_path VARCHAR(255) NULL,
  panorama_image_path VARCHAR(255) NULL COMMENT 'Photo 360° équirectangulaire (assets/panoramas)',
  city VARCHAR(100) NULL,
  country_code CHAR(2) NOT NULL DEFAULT 'MA',
  address_line_1 VARCHAR(190) NULL,
  address_line_2 VARCHAR(190) NULL,
  capacity INT UNSIGNED NULL,
  price DECIMAL(10,2) NOT NULL,
  pricing_unit ENUM('hour','day') NOT NULL DEFAULT 'hour',
  currency CHAR(3) NOT NULL DEFAULT 'MAD',
  status ENUM('draft','active','inactive','archived') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_resources_public_id (public_id),
  UNIQUE KEY uq_resources_business_slug (business_id, slug),
  KEY idx_resources_business_status (business_id, status),
  CONSTRAINT chk_resources_price CHECK (price >= 0),
  CONSTRAINT fk_resources_business FOREIGN KEY (business_id) REFERENCES businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bases installées avant la visite 360° des salles
ALTER TABLE resources ADD COLUMN IF NOT EXISTS panorama_image_path VARCHAR(255) NULL
  COMMENT 'Photo 360° équirectangulaire (assets/panoramas)' AFTER cover_image_path;

-- Une demande « pending » bloque le créneau jusqu'à hold_expires_at (24 h max, et jamais
-- après le début). Les prix sont copiés au moment de la demande (unit_price_snapshot).
-- starts_at / ends_at en UTC ; local_start_date / local_end_date pour les locations à la journée
-- (date de fin exclue).
CREATE TABLE IF NOT EXISTS reservations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(36) NOT NULL,
  business_id INT UNSIGNED NOT NULL,
  resource_id INT UNSIGNED NOT NULL,
  client_user_id INT UNSIGNED NOT NULL,
  status ENUM('pending','confirmed','refused','cancelled') NOT NULL DEFAULT 'pending',
  cancellation_reason VARCHAR(40) NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  local_start_date DATE NULL,
  local_end_date DATE NULL,
  time_zone_snapshot VARCHAR(64) NOT NULL DEFAULT 'UTC',
  duration_units SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  pricing_unit ENUM('hour','day') NOT NULL DEFAULT 'hour',
  guest_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  unit_price_snapshot DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'MAD',
  customer_note VARCHAR(500) NULL,
  hold_expires_at DATETIME NULL,
  idempotency_key CHAR(64) NULL,
  decided_at DATETIME NULL,
  decided_by_user_id INT UNSIGNED NULL,
  cancelled_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservations_public_id (public_id),
  UNIQUE KEY uq_reservations_idempotency (client_user_id, idempotency_key),
  KEY idx_reservations_resource_time (resource_id, status, starts_at, ends_at),
  KEY idx_reservations_business (business_id, status, starts_at),
  KEY idx_reservations_client (client_user_id, starts_at),
  CONSTRAINT chk_reservations_period CHECK (ends_at > starts_at),
  CONSTRAINT fk_reservations_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_reservations_resource FOREIGN KEY (resource_id) REFERENCES resources(id),
  CONSTRAINT fk_reservations_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT fk_reservations_decider FOREIGN KEY (decided_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. E-mails transactionnels (journal d'envoi, sans le contenu)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_delivery_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  message_key VARCHAR(60) NOT NULL,
  recipient_hash CHAR(64) NULL,
  user_id INT UNSIGNED NULL,
  status ENUM('sent','failed','skipped') NOT NULL,
  error_message VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_email_delivery_created (created_at),
  KEY idx_email_delivery_user (user_id),
  CONSTRAINT fk_email_delivery_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Photos envoyées par les entreprises (couverture, galerie, prestations)
CREATE TABLE IF NOT EXISTS business_photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id INT UNSIGNED NOT NULL,
  kind VARCHAR(20) NOT NULL COMMENT 'cover, gallery, ou type de prestation : car, dish, menu, chef_dish, item, experience, service, room',
  offer_id INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Identifiant de la prestation (0 pour cover et gallery)',
  path VARCHAR(190) NOT NULL,
  caption VARCHAR(120) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_photos_path (path),
  KEY idx_business_photos_offer (kind, offer_id),
  KEY idx_business_photos_business (business_id, kind),
  CONSTRAINT fk_business_photos_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
