-- =====================================================================
-- SYNKRA — Extension de la base de données pour les nouveaux services
-- =====================================================================
-- FICHIER GÉNÉRÉ par modules/tools/build-schema.php : ne pas le modifier
-- à la main. La source de chaque service est modules/NN-nom/schema.sql.
--
-- À exécuter APRÈS database/install.sql, sur la même base :
--   mysql -u root -p plateforme_saas_v3 < database/services_extension.sql
-- ou, module par module :
--   php modules/tools/install.php 14-reviews 15-favorites
--
-- Avant de l'exécuter sur une base qui contient des données :
--   1. Faites une sauvegarde (mysqldump) et vérifiez-la.
--   2. Vérifiez le type des clés primaires existantes :
--        SHOW CREATE TABLE users;  SHOW CREATE TABLE businesses;
--      Ce script suppose des INT UNSIGNED. Si ce sont des BIGINT UNSIGNED,
--      remplacez « INT UNSIGNED » par « BIGINT UNSIGNED » dans les colonnes
--      qui y font référence.
--
-- Modules inclus :
--   01-business-types
--   02-team
--   03-services-staff
--   04-classes
--   05-locations
--   06-media
--   07-cancellation-policies
--   08-dynamic-pricing
--   09-payments
--   10-invoices
--   11-subscriptions
--   12-promo-codes
--   13-loyalty
--   14-reviews
--   15-favorites
--   16-waitlist
--   17-recurring-group
--   18-access-codes
--   19-messaging
--   20-notifications
--   21-crm
--   22-marketing
--   23-products
--   24-contracts
--   25-domains
--   26-calendars
--   27-marketplace
--   28-translations
--   29-two-factor
--   30-referrals
--   31-reports
--   32-support
--   33-api-webhooks
--   34-ai-assistant
--   35-audit-log
--   36-analytics
--   37-car-rental
--   38-moroccan-food
--   39-private-chef
--   40-item-rental
--   41-experiences
--   42-appointments
--   43-rooms
--   44-special-offers
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- =====================================================================
-- Module 01 — Nouveaux types d'entreprises (modèles)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : business_types
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

-- La table business_types existe déjà (coworking). Le site public filtre
-- aujourd'hui sur type_key='coworking' : il faudra adapter site.php
-- et créer un template par type avant d'activer ces lignes (is_active=1).
-- Les colonnes ajoutées ici décrivent le comportement de chaque type.

ALTER TABLE business_types
  ADD COLUMN IF NOT EXISTS booking_mode ENUM('time_slot','service_appointment','class_session','nightly_stay','rental','table')
      NOT NULL DEFAULT 'time_slot' COMMENT 'Comment ce type de commerce réserve',
  ADD COLUMN IF NOT EXISTS default_template_key VARCHAR(50) NULL,
  ADD COLUMN IF NOT EXISTS icon VARCHAR(40) NULL,
  ADD COLUMN IF NOT EXISTS sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100;

-- Modes ajoutés pour les services 37 à 39 (location de voitures, commande de
-- repas, chef à domicile). MODIFY est sans effet si la colonne est déjà à jour.
ALTER TABLE business_types
  MODIFY COLUMN booking_mode ENUM('time_slot','service_appointment','class_session','nightly_stay','rental','table',
      'vehicle_rental','food_order','chef_booking') NOT NULL DEFAULT 'time_slot' COMMENT 'Comment ce type de commerce réserve';

-- Si votre table business_types a d'autres colonnes NOT NULL sans valeur par
-- défaut (label, description…), ajoutez-les à cet INSERT.
INSERT IGNORE INTO business_types (type_key, name, is_active, booking_mode, default_template_key, icon, sort_order) VALUES
  ('beauty_salon',  'Salon de beauté / coiffure', 0, 'service_appointment', 'appointment', 'scissors',  20),
  ('medical',       'Cabinet médical',            0, 'service_appointment', 'appointment', 'stethoscope', 30),
  ('fitness',       'Salle de sport / yoga',      0, 'class_session',       'classes',     'dumbbell',  40),
  ('rental',        'Location de matériel',       0, 'rental',              'rental',      'key',       50),
  ('event_venue',   'Salle de fêtes / événements',0, 'time_slot',           'reservation', 'party',     60),
  ('guest_house',   'Hôtel / maison d''hôtes',    0, 'nightly_stay',        'stay',        'bed',       70),
  ('training',      'Cours et formations',        0, 'service_appointment', 'appointment', 'book',      80),
  ('sports_court',  'Terrain de sport',           0, 'time_slot',           'reservation', 'ball',      90),
  ('restaurant',    'Restaurant',                 0, 'table',               'food',        'utensils', 100);
UPDATE business_types SET booking_mode='time_slot', default_template_key='reservation', sort_order=10
 WHERE type_key='coworking';

-- Nouveaux services avec leurs pages (modules 37, 38 et 39) : actifs.
INSERT IGNORE INTO business_types (type_key, name, is_active, booking_mode, default_template_key, icon, sort_order) VALUES
  ('car_rental',       'Location de voitures',               1, 'vehicle_rental', 'car_rental', 'car',      110),
  ('moroccan_kitchen', 'Cuisine marocaine (plats à commander)', 1, 'food_order',  'food',       'tajine',   120),
  ('private_chef',     'Chef à domicile',                    1, 'chef_booking',   'chef',       'chef',     130);

-- Neuf activités de plus, servies par les modules 38 (commande de plats),
-- 40 (location d'articles), 41 (séances à places limitées) et 42 (rendez-vous).
INSERT IGNORE INTO business_types (type_key, name, is_active, booking_mode, default_template_key, icon, sort_order) VALUES
  ('wedding_caterer',  'Traiteur de fêtes et mariages',      0, 'food_order',          'food',        'utensils', 140),
  ('pastry_orders',    'Pâtisserie marocaine sur commande',  0, 'food_order',          'food',        'cake',     150),
  ('cooking_class',    'Cours de cuisine marocaine',         0, 'class_session',       'classes',     'chef',     160),
  ('hammam_spa',       'Hammam et spa',                      0, 'service_appointment', 'appointment', 'spa',      170),
  ('outfit_rental',    'Location de caftans et tenues',      0, 'rental',              'rental',      'dress',    180),
  ('desert_tours',     'Excursions et guides',               0, 'class_session',       'classes',     'map',      190),
  ('bike_scooter',     'Location de vélos et scooters',      0, 'vehicle_rental',      'car_rental',  'bike',     200),
  ('photo_studio',     'Studio photo et d''enregistrement',  0, 'service_appointment',           'reservation', 'camera',   210),
  ('driver_service',   'Chauffeur privé et transferts aéroport', 0, 'service_appointment', 'appointment', 'car',  220);

-- Ces neuf types ont maintenant leurs pages : on les active (aussi sur une base
-- où ils avaient été installés inactifs) et on fixe leur mode de réservation.
UPDATE business_types SET is_active = 1, booking_mode = 'food_order', default_template_key = 'food'
 WHERE type_key IN ('wedding_caterer', 'pastry_orders');
UPDATE business_types SET is_active = 1, booking_mode = 'rental', default_template_key = 'item_rental'
 WHERE type_key IN ('outfit_rental', 'bike_scooter');
UPDATE business_types SET is_active = 1, booking_mode = 'class_session', default_template_key = 'experiences'
 WHERE type_key IN ('cooking_class', 'desert_tours');
UPDATE business_types SET is_active = 1, booking_mode = 'service_appointment', default_template_key = 'appointments'
 WHERE type_key IN ('hammam_spa', 'photo_studio', 'driver_service');

-- =====================================================================
-- Module 02 — Équipe de l'entreprise (plusieurs membres par entreprise)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS business_members (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NULL COMMENT 'NULL tant que l''invitation n''est pas acceptée',
  invited_email    VARCHAR(190) NOT NULL,
  member_role      ENUM('manager','receptionist','staff','accountant') NOT NULL DEFAULT 'staff',
  invite_token_hash CHAR(64) NULL COMMENT 'SHA-256 du jeton d''invitation, jamais le jeton en clair',
  invite_expires_at DATETIME NULL,
  status           ENUM('invited','active','suspended','removed') NOT NULL DEFAULT 'invited',
  invited_by_user_id INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  accepted_at      DATETIME NULL,
  removed_at       DATETIME NULL,
  UNIQUE KEY uq_business_members_email (business_id, invited_email),
  UNIQUE KEY uq_business_members_user (business_id, user_id),
  KEY idx_business_members_user (user_id, status),
  CONSTRAINT fk_business_members_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_members_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_business_members_inviter FOREIGN KEY (invited_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 03 — Prestations et employés (salon, clinique, auto-école…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources
-- Modules requis avant celui-ci   : 02-team
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS business_services (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  category         VARCHAR(100) NULL COMMENT 'Ex. Coupe, Soins, Consultation',
  name             VARCHAR(150) NOT NULL,
  description      TEXT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  buffer_minutes   SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Temps de préparation après la prestation',
  price            DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  is_online        TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Rendez-vous en visio',
  status           ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_services_public (public_id),
  KEY idx_business_services_business (business_id, status, sort_order),
  CONSTRAINT fk_business_services_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_business_services_duration CHECK (duration_minutes BETWEEN 5 AND 1440),
  CONSTRAINT chk_business_services_price CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_members (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  business_member_id INT UNSIGNED NULL COMMENT 'Lien optionnel vers un compte de l''équipe',
  display_name     VARCHAR(150) NOT NULL,
  job_title        VARCHAR(100) NULL,
  bio              TEXT NULL,
  photo_media_id   INT UNSIGNED NULL,
  accepts_online_booking TINYINT(1) NOT NULL DEFAULT 1,
  status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_staff_members_public (public_id),
  KEY idx_staff_members_business (business_id, status),
  CONSTRAINT fk_staff_members_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_staff_members_member FOREIGN KEY (business_member_id) REFERENCES business_members(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quels employés peuvent faire quelles prestations (prix spécifique possible)
CREATE TABLE IF NOT EXISTS staff_services (
  staff_id         INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NOT NULL,
  price_override   DECIMAL(10,2) NULL,
  PRIMARY KEY (staff_id, service_id),
  KEY idx_staff_services_service (service_id),
  CONSTRAINT fk_staff_services_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE,
  CONSTRAINT fk_staff_services_service FOREIGN KEY (service_id) REFERENCES business_services(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Horaires de travail hebdomadaires de chaque employé (1 = lundi … 7 = dimanche)
CREATE TABLE IF NOT EXISTS staff_working_hours (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id         INT UNSIGNED NOT NULL,
  weekday          TINYINT UNSIGNED NOT NULL,
  starts_at        TIME NOT NULL,
  ends_at          TIME NOT NULL,
  KEY idx_staff_working_hours (staff_id, weekday),
  CONSTRAINT fk_staff_working_hours_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE,
  CONSTRAINT chk_staff_working_hours_weekday CHECK (weekday BETWEEN 1 AND 7),
  CONSTRAINT chk_staff_working_hours_range CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Congés, absences, pauses exceptionnelles
CREATE TABLE IF NOT EXISTS staff_time_off (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id         INT UNSIGNED NOT NULL,
  starts_at        DATETIME NOT NULL,
  ends_at          DATETIME NOT NULL,
  reason           VARCHAR(190) NULL,
  KEY idx_staff_time_off (staff_id, starts_at, ends_at),
  CONSTRAINT fk_staff_time_off_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE,
  CONSTRAINT chk_staff_time_off_range CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fermetures exceptionnelles de l'entreprise (jours fériés, travaux…)
CREATE TABLE IF NOT EXISTS business_closures (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL COMMENT 'NULL = toute l''entreprise est fermée',
  starts_at        DATETIME NOT NULL,
  ends_at          DATETIME NOT NULL,
  reason           VARCHAR(190) NULL,
  KEY idx_business_closures (business_id, starts_at, ends_at),
  CONSTRAINT fk_business_closures_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_business_closures_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT chk_business_closures_range CHECK (ends_at > starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une réservation peut maintenant porter sur une prestation et un employé
ALTER TABLE reservations
  ADD COLUMN IF NOT EXISTS service_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS staff_id INT UNSIGNED NULL;
ALTER TABLE reservations
  ADD CONSTRAINT fk_reservations_service FOREIGN KEY IF NOT EXISTS (service_id) REFERENCES business_services(id),
  ADD CONSTRAINT fk_reservations_staff FOREIGN KEY IF NOT EXISTS (staff_id) REFERENCES staff_members(id);
CREATE INDEX IF NOT EXISTS idx_reservations_staff_time ON reservations (staff_id, starts_at, ends_at);

-- =====================================================================
-- Module 04 — Cours collectifs / sessions à places limitées (yoga, ateliers…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources, users
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS class_sessions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NULL,
  resource_id      INT UNSIGNED NULL COMMENT 'Salle utilisée',
  staff_id         INT UNSIGNED NULL COMMENT 'Professeur / animateur',
  title            VARCHAR(150) NOT NULL,
  starts_at        DATETIME NOT NULL,
  ends_at          DATETIME NOT NULL,
  capacity         SMALLINT UNSIGNED NOT NULL,
  price            DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  status           ENUM('scheduled','cancelled','completed') NOT NULL DEFAULT 'scheduled',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_class_sessions_public (public_id),
  KEY idx_class_sessions_business_time (business_id, starts_at),
  CONSTRAINT fk_class_sessions_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_class_sessions_service FOREIGN KEY (service_id) REFERENCES business_services(id) ON DELETE SET NULL,
  CONSTRAINT fk_class_sessions_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE SET NULL,
  CONSTRAINT fk_class_sessions_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE SET NULL,
  CONSTRAINT chk_class_sessions_range CHECK (ends_at > starts_at),
  CONSTRAINT chk_class_sessions_capacity CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS class_bookings (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  class_session_id INT UNSIGNED NOT NULL,
  client_user_id   INT UNSIGNED NOT NULL,
  seats            TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status           ENUM('booked','cancelled','attended','no_show') NOT NULL DEFAULT 'booked',
  customer_pack_id INT UNSIGNED NULL COMMENT 'Payé avec un pack de séances (module 13)',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at     DATETIME NULL,
  UNIQUE KEY uq_class_bookings_public (public_id),
  UNIQUE KEY uq_class_bookings_client (class_session_id, client_user_id),
  KEY idx_class_bookings_client (client_user_id, status),
  CONSTRAINT fk_class_bookings_session FOREIGN KEY (class_session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_class_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 05 — Multi-sites : une entreprise avec plusieurs adresses
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS business_locations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(150) NOT NULL COMMENT 'Ex. Agence Maârif',
  address_line_1   VARCHAR(190) NOT NULL,
  address_line_2   VARCHAR(190) NULL,
  postal_code      VARCHAR(20) NULL,
  city             VARCHAR(100) NOT NULL,
  country_code     CHAR(2) NOT NULL,
  latitude         DECIMAL(9,6) NULL,
  longitude        DECIMAL(9,6) NULL,
  phone            VARCHAR(30) NULL,
  is_primary       TINYINT(1) NOT NULL DEFAULT 0,
  status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_locations_public (public_id),
  KEY idx_business_locations_business (business_id, status),
  KEY idx_business_locations_geo (city, latitude, longitude),
  CONSTRAINT fk_business_locations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE resources ADD COLUMN IF NOT EXISTS location_id INT UNSIGNED NULL;
ALTER TABLE resources
  ADD CONSTRAINT fk_resources_location FOREIGN KEY IF NOT EXISTS (location_id) REFERENCES business_locations(id) ON DELETE SET NULL;

-- =====================================================================
-- Module 06 — Photos et médias envoyés par les entreprises
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources, users
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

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

-- =====================================================================
-- Module 07 — Politiques d'annulation et acomptes
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS cancellation_policies (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(100) NOT NULL COMMENT 'Ex. Flexible, Modérée, Stricte',
  free_cancel_hours SMALLINT UNSIGNED NOT NULL DEFAULT 24 COMMENT 'Annulation gratuite jusqu''à X heures avant',
  late_refund_percent TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Remboursement après ce délai (0-100)',
  no_show_fee_percent TINYINT UNSIGNED NOT NULL DEFAULT 100,
  deposit_percent  TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Acompte demandé à la réservation',
  description      TEXT NULL,
  is_default       TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cancellation_policies_business (business_id),
  CONSTRAINT fk_cancellation_policies_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_cancellation_policies_pct CHECK (late_refund_percent <= 100 AND no_show_fee_percent <= 100 AND deposit_percent <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE resources ADD COLUMN IF NOT EXISTS cancellation_policy_id INT UNSIGNED NULL;
ALTER TABLE resources
  ADD CONSTRAINT fk_resources_cancellation_policy FOREIGN KEY IF NOT EXISTS (cancellation_policy_id) REFERENCES cancellation_policies(id) ON DELETE SET NULL;
ALTER TABLE business_services ADD COLUMN IF NOT EXISTS cancellation_policy_id INT UNSIGNED NULL;
ALTER TABLE business_services
  ADD CONSTRAINT fk_business_services_cancellation_policy FOREIGN KEY IF NOT EXISTS (cancellation_policy_id) REFERENCES cancellation_policies(id) ON DELETE SET NULL;

-- Copie de la politique au moment de la réservation (elle peut changer ensuite)
ALTER TABLE reservations
  ADD COLUMN IF NOT EXISTS cancellation_policy_snapshot LONGTEXT NULL CHECK (cancellation_policy_snapshot IS NULL OR JSON_VALID(cancellation_policy_snapshot)),
  ADD COLUMN IF NOT EXISTS deposit_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS payment_status ENUM('not_required','unpaid','deposit_paid','paid','partially_refunded','refunded')
      NOT NULL DEFAULT 'not_required';

-- =====================================================================
-- Module 08 — Tarification dynamique (heures creuses, week-end, saison…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS pricing_rules (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL COMMENT 'NULL = toutes les ressources',
  service_id       INT UNSIGNED NULL,
  name             VARCHAR(100) NOT NULL COMMENT 'Ex. Heures creuses',
  weekday_mask     TINYINT UNSIGNED NOT NULL DEFAULT 127 COMMENT 'Bits : 1=lundi, 2=mardi, 4=mercredi … 64=dimanche',
  time_from        TIME NULL,
  time_to          TIME NULL,
  valid_from       DATE NULL,
  valid_to         DATE NULL,
  adjustment_type  ENUM('percent','fixed_amount','fixed_price') NOT NULL,
  adjustment_value DECIMAL(10,2) NOT NULL COMMENT 'Ex. -20 = -20 % ; +50 = +50 MAD',
  min_duration_units SMALLINT UNSIGNED NULL COMMENT 'Ex. réduction à partir de 5 heures',
  priority         SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pricing_rules_lookup (business_id, is_active, resource_id, priority),
  CONSTRAINT fk_pricing_rules_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_pricing_rules_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_pricing_rules_service FOREIGN KEY (service_id) REFERENCES business_services(id) ON DELETE CASCADE,
  CONSTRAINT chk_pricing_rules_mask CHECK (weekday_mask BETWEEN 1 AND 127)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 09 — Paiements, remboursements et commissions
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 04-classes
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

-- Ne JAMAIS stocker de numéro de carte : seulement les identifiants
-- renvoyés par le prestataire (Stripe, CMI, PayPal…).
CREATE TABLE IF NOT EXISTS business_payment_accounts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  provider         ENUM('stripe','cmi','paypal','bank_transfer','cash') NOT NULL,
  provider_account_id VARCHAR(190) NULL COMMENT 'Ex. compte Stripe Connect acct_…',
  status           ENUM('pending','active','disabled') NOT NULL DEFAULT 'pending',
  accepts_cash_on_site TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_payment_accounts (business_id, provider),
  CONSTRAINT fk_business_payment_accounts_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  payer_user_id    INT UNSIGNED NULL,
  reservation_id   INT UNSIGNED NULL,
  class_booking_id INT UNSIGNED NULL,
  purpose          ENUM('reservation','deposit','class','pack','gift_card','subscription','product','no_show_fee') NOT NULL,
  provider         ENUM('stripe','cmi','paypal','bank_transfer','cash','gift_card') NOT NULL,
  provider_payment_id VARCHAR(190) NULL,
  idempotency_key  CHAR(64) NOT NULL COMMENT 'Empêche un double paiement en cas de double clic',
  amount           DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  platform_fee     DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Commission SYNKRA',
  provider_fee     DECIMAL(10,2) NOT NULL DEFAULT 0,
  status           ENUM('pending','requires_action','succeeded','failed','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'pending',
  failure_reason   VARCHAR(255) NULL,
  paid_at          DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payments_public (public_id),
  UNIQUE KEY uq_payments_idempotency (idempotency_key),
  UNIQUE KEY uq_payments_provider (provider, provider_payment_id),
  KEY idx_payments_business (business_id, status, created_at),
  KEY idx_payments_reservation (reservation_id),
  KEY idx_payments_payer (payer_user_id),
  CONSTRAINT fk_payments_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_payments_payer FOREIGN KEY (payer_user_id) REFERENCES users(id),
  CONSTRAINT fk_payments_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_payments_class_booking FOREIGN KEY (class_booking_id) REFERENCES class_bookings(id),
  CONSTRAINT chk_payments_amount CHECK (amount > 0 AND platform_fee >= 0 AND provider_fee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS refunds (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  payment_id       INT UNSIGNED NOT NULL,
  amount           DECIMAL(10,2) NOT NULL,
  reason           ENUM('customer_cancel','business_cancel','duplicate','dispute','other') NOT NULL,
  note             VARCHAR(255) NULL,
  provider_refund_id VARCHAR(190) NULL,
  status           ENUM('pending','succeeded','failed') NOT NULL DEFAULT 'pending',
  requested_by_user_id INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_refunds_public (public_id),
  KEY idx_refunds_payment (payment_id),
  CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT fk_refunds_user FOREIGN KEY (requested_by_user_id) REFERENCES users(id),
  CONSTRAINT chk_refunds_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reversements de l'argent encaissé vers l'entreprise
CREATE TABLE IF NOT EXISTS payouts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  period_start     DATE NOT NULL,
  period_end       DATE NOT NULL,
  gross_amount     DECIMAL(12,2) NOT NULL,
  platform_fees    DECIMAL(12,2) NOT NULL,
  refunds_amount   DECIMAL(12,2) NOT NULL DEFAULT 0,
  net_amount       DECIMAL(12,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  status           ENUM('scheduled','paid','failed') NOT NULL DEFAULT 'scheduled',
  paid_at          DATETIME NULL,
  UNIQUE KEY uq_payouts_public (public_id),
  UNIQUE KEY uq_payouts_period (business_id, period_start, period_end, currency),
  CONSTRAINT fk_payouts_business FOREIGN KEY (business_id) REFERENCES businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 10 — Factures et devis
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

-- Numérotation continue par entreprise et par année (obligation légale).
CREATE TABLE IF NOT EXISTS invoice_sequences (
  business_id      INT UNSIGNED NOT NULL,
  doc_type         ENUM('invoice','quote','credit_note') NOT NULL,
  year             SMALLINT UNSIGNED NOT NULL,
  last_number      INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (business_id, doc_type, year),
  CONSTRAINT fk_invoice_sequences_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  customer_user_id INT UNSIGNED NULL,
  reservation_id   INT UNSIGNED NULL,
  doc_type         ENUM('invoice','quote','credit_note') NOT NULL DEFAULT 'invoice',
  number           VARCHAR(40) NOT NULL COMMENT 'Ex. FAC-2026-00042',
  related_invoice_id INT UNSIGNED NULL COMMENT 'Facture d''origine d''un avoir',
  customer_name    VARCHAR(190) NOT NULL,
  customer_email   VARCHAR(190) NULL,
  customer_tax_id  VARCHAR(60) NULL COMMENT 'ICE / numéro de TVA du client',
  billing_address  VARCHAR(500) NULL,
  issue_date       DATE NOT NULL,
  due_date         DATE NULL,
  valid_until      DATE NULL COMMENT 'Pour les devis',
  subtotal         DECIMAL(12,2) NOT NULL,
  discount_total   DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_total        DECIMAL(12,2) NOT NULL DEFAULT 0,
  total            DECIMAL(12,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  status           ENUM('draft','issued','paid','partially_paid','overdue','cancelled','accepted','declined') NOT NULL DEFAULT 'draft',
  pdf_storage_key  VARCHAR(190) NULL,
  notes            TEXT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_invoices_public (public_id),
  UNIQUE KEY uq_invoices_number (business_id, doc_type, number),
  KEY idx_invoices_customer (customer_user_id),
  KEY idx_invoices_status (business_id, status, issue_date),
  CONSTRAINT fk_invoices_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_invoices_customer FOREIGN KEY (customer_user_id) REFERENCES users(id),
  CONSTRAINT fk_invoices_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_invoices_related FOREIGN KEY (related_invoice_id) REFERENCES invoices(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_lines (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id       INT UNSIGNED NOT NULL,
  description      VARCHAR(255) NOT NULL,
  quantity         DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price       DECIMAL(10,2) NOT NULL,
  tax_rate         DECIMAL(5,2) NOT NULL DEFAULT 20.00 COMMENT 'TVA en %',
  line_total       DECIMAL(12,2) NOT NULL,
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  KEY idx_invoice_lines_invoice (invoice_id),
  CONSTRAINT fk_invoice_lines_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Informations de facturation de l'entreprise
ALTER TABLE businesses
  ADD COLUMN IF NOT EXISTS tax_id VARCHAR(60) NULL COMMENT 'ICE / IF / numéro de TVA',
  ADD COLUMN IF NOT EXISTS default_tax_rate DECIMAL(5,2) NOT NULL DEFAULT 20.00,
  ADD COLUMN IF NOT EXISTS invoice_footer VARCHAR(500) NULL;

-- =====================================================================
-- Module 11 — Abonnements des entreprises (modèle économique SYNKRA)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS platform_plans (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plan_key         VARCHAR(40) NOT NULL,
  name             VARCHAR(100) NOT NULL,
  monthly_price    DECIMAL(10,2) NOT NULL,
  yearly_price     DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  commission_percent DECIMAL(5,2) NOT NULL DEFAULT 0 COMMENT 'Commission prélevée sur les paiements en ligne',
  max_resources    SMALLINT UNSIGNED NULL COMMENT 'NULL = illimité',
  max_staff        SMALLINT UNSIGNED NULL,
  max_locations    SMALLINT UNSIGNED NULL,
  features_json    LONGTEXT NOT NULL CHECK (JSON_VALID(features_json)),
  trial_days       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_public        TINYINT(1) NOT NULL DEFAULT 1,
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  UNIQUE KEY uq_platform_plans_key (plan_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO platform_plans
  (plan_key, name, monthly_price, yearly_price, commission_percent, max_resources, max_staff, max_locations, features_json, trial_days, sort_order) VALUES
  ('free',    'Gratuit', 0,   0,    5.00, 3,    1,    1,    '{"custom_domain":false,"online_payments":true,"sms":false,"whatsapp":false,"analytics":"basic","ai_assistant":false,"api":false}', 0, 10),
  ('pro',     'Pro',     199, 1990, 2.00, 20,   5,    2,    '{"custom_domain":true,"online_payments":true,"sms":true,"whatsapp":true,"analytics":"full","ai_assistant":true,"api":false}', 14, 20),
  ('premium', 'Premium', 499, 4990, 1.00, NULL, NULL, NULL, '{"custom_domain":true,"online_payments":true,"sms":true,"whatsapp":true,"analytics":"full","ai_assistant":true,"api":true}', 14, 30);

CREATE TABLE IF NOT EXISTS business_subscriptions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  plan_id          INT UNSIGNED NOT NULL,
  billing_cycle    ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  status           ENUM('trialing','active','past_due','cancelled','expired') NOT NULL DEFAULT 'trialing',
  trial_ends_at    DATETIME NULL,
  current_period_start DATETIME NOT NULL,
  current_period_end   DATETIME NOT NULL,
  cancel_at_period_end TINYINT(1) NOT NULL DEFAULT 0,
  provider_subscription_id VARCHAR(190) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at     DATETIME NULL,
  UNIQUE KEY uq_business_subscriptions_public (public_id),
  KEY idx_business_subscriptions_business (business_id, status),
  KEY idx_business_subscriptions_renewal (status, current_period_end),
  CONSTRAINT fk_business_subscriptions_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_business_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES platform_plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 12 — Codes promo
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 09-payments
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS promo_codes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NULL COMMENT 'NULL = code de la plateforme SYNKRA',
  code             VARCHAR(40) NOT NULL COMMENT 'Stocké en MAJUSCULES',
  description      VARCHAR(190) NULL,
  discount_type    ENUM('percent','fixed_amount') NOT NULL,
  discount_value   DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NULL,
  min_order_amount DECIMAL(10,2) NULL,
  applies_to       ENUM('all','resources','services','classes','subscription') NOT NULL DEFAULT 'all',
  max_redemptions  INT UNSIGNED NULL,
  max_per_customer SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  first_booking_only TINYINT(1) NOT NULL DEFAULT 0,
  starts_at        DATETIME NULL,
  ends_at          DATETIME NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_promo_codes_code (business_id, code),
  CONSTRAINT fk_promo_codes_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_promo_codes_value CHECK (discount_value > 0 AND (discount_type <> 'percent' OR discount_value <= 100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promo_code_redemptions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  promo_code_id    INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  payment_id       INT UNSIGNED NULL,
  discount_amount  DECIMAL(10,2) NOT NULL,
  redeemed_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_promo_redemptions_code_user (promo_code_id, user_id),
  CONSTRAINT fk_promo_redemptions_code FOREIGN KEY (promo_code_id) REFERENCES promo_codes(id),
  CONSTRAINT fk_promo_redemptions_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_promo_redemptions_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_promo_redemptions_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reservations
  ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS promo_code_id INT UNSIGNED NULL;
ALTER TABLE reservations
  ADD CONSTRAINT fk_reservations_promo FOREIGN KEY IF NOT EXISTS (promo_code_id) REFERENCES promo_codes(id);

-- =====================================================================
-- Module 13 — Fidélité, packs de séances et cartes cadeaux
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 04-classes, 09-payments
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS loyalty_programs (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(100) NOT NULL,
  points_per_currency_unit DECIMAL(6,2) NOT NULL DEFAULT 1 COMMENT 'Ex. 1 point par MAD dépensé',
  points_for_reward INT UNSIGNED NOT NULL DEFAULT 1000,
  reward_description VARCHAR(190) NOT NULL COMMENT 'Ex. 1 heure offerte',
  reward_value     DECIMAL(10,2) NOT NULL,
  points_expire_days SMALLINT UNSIGNED NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_loyalty_programs_business (business_id),
  CONSTRAINT fk_loyalty_programs_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS loyalty_transactions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  loyalty_program_id INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  points           INT NOT NULL COMMENT 'Positif = gagné, négatif = utilisé ou expiré',
  reason           ENUM('reservation','reward','bonus','expiration','adjustment','referral') NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at       DATETIME NULL,
  KEY idx_loyalty_transactions_user (loyalty_program_id, user_id, created_at),
  CONSTRAINT fk_loyalty_transactions_program FOREIGN KEY (loyalty_program_id) REFERENCES loyalty_programs(id) ON DELETE CASCADE,
  CONSTRAINT fk_loyalty_transactions_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_loyalty_transactions_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Packs prépayés : « carte de 10 séances », « 20 heures de coworking »…
CREATE TABLE IF NOT EXISTS prepaid_packs (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(150) NOT NULL,
  credits          SMALLINT UNSIGNED NOT NULL COMMENT 'Nombre de séances ou d''heures',
  credit_unit      ENUM('session','hour','day') NOT NULL DEFAULT 'session',
  price            DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL DEFAULT 'MAD',
  validity_days    SMALLINT UNSIGNED NOT NULL DEFAULT 365,
  status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
  UNIQUE KEY uq_prepaid_packs_public (public_id),
  KEY idx_prepaid_packs_business (business_id, status),
  CONSTRAINT fk_prepaid_packs_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_packs (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  prepaid_pack_id  INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  credits_total    SMALLINT UNSIGNED NOT NULL,
  credits_used     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  payment_id       INT UNSIGNED NULL,
  purchased_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at       DATETIME NOT NULL,
  UNIQUE KEY uq_customer_packs_public (public_id),
  KEY idx_customer_packs_user (user_id, expires_at),
  CONSTRAINT fk_customer_packs_pack FOREIGN KEY (prepaid_pack_id) REFERENCES prepaid_packs(id),
  CONSTRAINT fk_customer_packs_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_customer_packs_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT chk_customer_packs_credits CHECK (credits_used <= credits_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE class_bookings
  ADD CONSTRAINT fk_class_bookings_pack FOREIGN KEY IF NOT EXISTS (customer_pack_id) REFERENCES customer_packs(id);

CREATE TABLE IF NOT EXISTS gift_cards (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  code_hash        CHAR(64) NOT NULL COMMENT 'SHA-256 du code : le code en clair n''est envoyé qu''une fois au bénéficiaire',
  code_last4       CHAR(4) NOT NULL,
  initial_amount   DECIMAL(10,2) NOT NULL,
  balance          DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  purchaser_user_id INT UNSIGNED NULL,
  recipient_name   VARCHAR(150) NULL,
  recipient_email  VARCHAR(190) NULL,
  personal_message VARCHAR(500) NULL,
  payment_id       INT UNSIGNED NULL,
  status           ENUM('active','used','expired','cancelled') NOT NULL DEFAULT 'active',
  expires_at       DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_gift_cards_public (public_id),
  UNIQUE KEY uq_gift_cards_code (code_hash),
  KEY idx_gift_cards_business (business_id, status),
  CONSTRAINT fk_gift_cards_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_gift_cards_purchaser FOREIGN KEY (purchaser_user_id) REFERENCES users(id),
  CONSTRAINT fk_gift_cards_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
  CONSTRAINT chk_gift_cards_balance CHECK (balance >= 0 AND balance <= initial_amount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gift_card_transactions (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gift_card_id     INT UNSIGNED NOT NULL,
  amount           DECIMAL(10,2) NOT NULL COMMENT 'Négatif = utilisation, positif = recharge/remboursement',
  reservation_id   INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_gift_card_transactions_card (gift_card_id),
  CONSTRAINT fk_gift_card_transactions_card FOREIGN KEY (gift_card_id) REFERENCES gift_cards(id),
  CONSTRAINT fk_gift_card_transactions_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 14 — Avis et notes
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources, users
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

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

-- =====================================================================
-- Module 15 — Favoris
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS user_favorites (
  user_id          INT UNSIGNED NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = l''entreprise entière',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, business_id, resource_id),
  KEY idx_user_favorites_business (business_id),
  CONSTRAINT fk_user_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_favorites_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 16 — Liste d'attente
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources, users
-- Modules requis avant celui-ci   : 03-services-staff, 04-classes
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS waitlist_entries (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL,
  service_id       INT UNSIGNED NULL,
  class_session_id INT UNSIGNED NULL,
  user_id          INT UNSIGNED NOT NULL,
  desired_start    DATETIME NOT NULL,
  desired_end      DATETIME NOT NULL,
  guest_count      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  status           ENUM('waiting','notified','booked','expired','cancelled') NOT NULL DEFAULT 'waiting',
  notified_at      DATETIME NULL,
  offer_expires_at DATETIME NULL COMMENT 'Le client a X minutes pour confirmer la place libérée',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_waitlist_entries_public (public_id),
  KEY idx_waitlist_lookup (resource_id, status, desired_start),
  KEY idx_waitlist_class (class_session_id, status, created_at),
  KEY idx_waitlist_user (user_id, status),
  CONSTRAINT fk_waitlist_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_waitlist_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_waitlist_service FOREIGN KEY (service_id) REFERENCES business_services(id) ON DELETE CASCADE,
  CONSTRAINT fk_waitlist_class FOREIGN KEY (class_session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_waitlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT chk_waitlist_range CHECK (desired_end > desired_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 17 — Réservations récurrentes et réservations de groupe
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources, users
-- Modules requis avant celui-ci   : 09-payments
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

-- Une série génère des lignes normales dans reservations (series_id),
-- ce qui garde la vérification de disponibilité existante.
CREATE TABLE IF NOT EXISTS reservation_series (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NOT NULL,
  client_user_id   INT UNSIGNED NOT NULL,
  frequency        ENUM('daily','weekly','biweekly','monthly') NOT NULL,
  weekday_mask     TINYINT UNSIGNED NULL COMMENT 'Pour weekly : 1=lundi … 64=dimanche',
  local_start_time TIME NOT NULL,
  local_end_time   TIME NOT NULL,
  first_date       DATE NOT NULL,
  until_date       DATE NULL,
  occurrence_count SMALLINT UNSIGNED NULL,
  status           ENUM('active','paused','ended','cancelled') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservation_series_public (public_id),
  KEY idx_reservation_series_client (client_user_id, status),
  CONSTRAINT fk_reservation_series_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_reservation_series_resource FOREIGN KEY (resource_id) REFERENCES resources(id),
  CONSTRAINT fk_reservation_series_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_reservation_series_end CHECK (until_date IS NOT NULL OR occurrence_count IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE reservations ADD COLUMN IF NOT EXISTS series_id INT UNSIGNED NULL;
ALTER TABLE reservations
  ADD CONSTRAINT fk_reservations_series FOREIGN KEY IF NOT EXISTS (series_id) REFERENCES reservation_series(id);

-- Participants invités à une réservation (partage d'une salle, paiement divisé)
CREATE TABLE IF NOT EXISTS reservation_participants (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id   INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NULL,
  invited_email    VARCHAR(190) NOT NULL,
  share_amount     DECIMAL(10,2) NOT NULL DEFAULT 0,
  payment_id       INT UNSIGNED NULL,
  status           ENUM('invited','accepted','declined','paid') NOT NULL DEFAULT 'invited',
  invite_token_hash CHAR(64) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservation_participants (reservation_id, invited_email),
  KEY idx_reservation_participants_user (user_id),
  CONSTRAINT fk_reservation_participants_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  CONSTRAINT fk_reservation_participants_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_reservation_participants_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 18 — Accès sans clé (QR code / code de porte)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 04-classes
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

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

-- =====================================================================
-- Module 19 — Messagerie client ↔ entreprise
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 06-media
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS conversations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  customer_user_id INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  subject          VARCHAR(190) NULL,
  status           ENUM('open','closed','archived') NOT NULL DEFAULT 'open',
  last_message_at  DATETIME NULL,
  customer_last_read_at DATETIME NULL,
  business_last_read_at DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_conversations_public (public_id),
  KEY idx_conversations_business (business_id, status, last_message_at),
  KEY idx_conversations_customer (customer_user_id, last_message_at),
  CONSTRAINT fk_conversations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_conversations_customer FOREIGN KEY (customer_user_id) REFERENCES users(id),
  CONSTRAINT fk_conversations_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id  INT UNSIGNED NOT NULL,
  sender_user_id   INT UNSIGNED NULL COMMENT 'NULL = message automatique du système',
  sender_side      ENUM('customer','business','system','assistant') NOT NULL,
  body             TEXT NOT NULL,
  attachment_media_id INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  edited_at        DATETIME NULL,
  deleted_at       DATETIME NULL,
  KEY idx_messages_conversation (conversation_id, created_at),
  CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_user_id) REFERENCES users(id),
  CONSTRAINT fk_messages_attachment FOREIGN KEY (attachment_media_id) REFERENCES media_files(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 20 — Notifications (e-mail, SMS, WhatsApp, in-app) et rappels
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS notification_preferences (
  user_id          INT UNSIGNED NOT NULL,
  event_key        VARCHAR(60) NOT NULL COMMENT 'Ex. reservation_reminder, new_message, marketing',
  channel          ENUM('email','sms','whatsapp','in_app','push') NOT NULL,
  enabled          TINYINT(1) NOT NULL DEFAULT 1,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, event_key, channel),
  CONSTRAINT fk_notification_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS phone_verified_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS whatsapp_opt_in_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS preferred_locale VARCHAR(10) NOT NULL DEFAULT 'fr';

-- File d'attente : un script cron envoie les lignes 'queued' dont send_after est passé
CREATE TABLE IF NOT EXISTS notification_queue (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NULL,
  business_id      INT UNSIGNED NULL,
  channel          ENUM('email','sms','whatsapp','in_app','push') NOT NULL,
  event_key        VARCHAR(60) NOT NULL,
  recipient        VARCHAR(190) NOT NULL COMMENT 'E-mail ou numéro E.164',
  template_key     VARCHAR(80) NOT NULL,
  payload_json     LONGTEXT NOT NULL CHECK (JSON_VALID(payload_json)),
  dedupe_key       VARCHAR(190) NULL COMMENT 'Ex. reminder-24h:<reservation_public_id> pour ne pas envoyer deux fois',
  send_after       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status           ENUM('queued','sending','sent','failed','cancelled') NOT NULL DEFAULT 'queued',
  attempts         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  provider_message_id VARCHAR(190) NULL,
  last_error       VARCHAR(500) NULL,
  sent_at          DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_notification_queue_dedupe (dedupe_key),
  KEY idx_notification_queue_due (status, send_after),
  KEY idx_notification_queue_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications affichées dans l'application (cloche)
CREATE TABLE IF NOT EXISTS in_app_notifications (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  business_id      INT UNSIGNED NULL,
  title            VARCHAR(150) NOT NULL,
  body             VARCHAR(500) NULL,
  link_url         VARCHAR(255) NULL COMMENT 'Chemin relatif interne uniquement',
  read_at          DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_in_app_notifications_unread (user_id, read_at, created_at),
  CONSTRAINT fk_in_app_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_in_app_notifications_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rappels de la veille déjà envoyés (un seul par commande et par date)
CREATE TABLE IF NOT EXISTS booking_reminders_sent (
  kind             VARCHAR(20) NOT NULL,
  booking_id       INT UNSIGNED NOT NULL,
  event_day        DATE NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kind, booking_id, event_day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réglages des rappels par entreprise
CREATE TABLE IF NOT EXISTS business_reminder_settings (
  business_id      INT UNSIGNED NOT NULL,
  channel          ENUM('email','sms','whatsapp') NOT NULL,
  hours_before     SMALLINT UNSIGNED NOT NULL,
  is_enabled       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (business_id, channel, hours_before),
  CONSTRAINT fk_business_reminder_settings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 21 — CRM : notes et étiquettes sur les clients
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS customer_notes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  customer_user_id INT UNSIGNED NOT NULL,
  author_user_id   INT UNSIGNED NOT NULL,
  body             TEXT NOT NULL COMMENT 'Visible uniquement par l''équipe de l''entreprise',
  is_pinned        TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at       DATETIME NULL,
  KEY idx_customer_notes (business_id, customer_user_id, created_at),
  CONSTRAINT fk_customer_notes_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_customer_notes_customer FOREIGN KEY (customer_user_id) REFERENCES users(id),
  CONSTRAINT fk_customer_notes_author FOREIGN KEY (author_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_tags (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(60) NOT NULL COMMENT 'Ex. VIP, Entreprise, Étudiant',
  color            CHAR(7) NOT NULL DEFAULT '#ad91f4',
  UNIQUE KEY uq_customer_tags (business_id, name),
  CONSTRAINT fk_customer_tags_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_tag_assignments (
  tag_id           INT UNSIGNED NOT NULL,
  customer_user_id INT UNSIGNED NOT NULL,
  assigned_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tag_id, customer_user_id),
  KEY idx_customer_tag_assignments_user (customer_user_id),
  CONSTRAINT fk_customer_tag_assignments_tag FOREIGN KEY (tag_id) REFERENCES customer_tags(id) ON DELETE CASCADE,
  CONSTRAINT fk_customer_tag_assignments_user FOREIGN KEY (customer_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 22 — Campagnes marketing (e-mail / SMS / WhatsApp)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 12-promo-codes, 20-notifications
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

-- Consentement explicite et révocable, par entreprise (loi 09-08 / RGPD).
CREATE TABLE IF NOT EXISTS marketing_consents (
  business_id      INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  channel          ENUM('email','sms','whatsapp') NOT NULL,
  granted_at       DATETIME NULL,
  revoked_at       DATETIME NULL,
  source           VARCHAR(60) NOT NULL COMMENT 'Ex. booking_form, account_settings',
  PRIMARY KEY (business_id, user_id, channel),
  CONSTRAINT fk_marketing_consents_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_marketing_consents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS marketing_campaigns (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(150) NOT NULL,
  channel          ENUM('email','sms','whatsapp') NOT NULL,
  subject          VARCHAR(190) NULL,
  body             TEXT NOT NULL,
  audience_filter_json LONGTEXT NULL COMMENT 'Ex. {"tags":["VIP"],"inactive_days":60}' CHECK (audience_filter_json IS NULL OR JSON_VALID(audience_filter_json)),
  promo_code_id    INT UNSIGNED NULL,
  status           ENUM('draft','scheduled','sending','sent','cancelled') NOT NULL DEFAULT 'draft',
  scheduled_at     DATETIME NULL,
  sent_at          DATETIME NULL,
  created_by_user_id INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_marketing_campaigns_public (public_id),
  KEY idx_marketing_campaigns_business (business_id, status),
  CONSTRAINT fk_marketing_campaigns_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_marketing_campaigns_promo FOREIGN KEY (promo_code_id) REFERENCES promo_codes(id) ON DELETE SET NULL,
  CONSTRAINT fk_marketing_campaigns_creator FOREIGN KEY (created_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campaign_recipients (
  campaign_id      INT UNSIGNED NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  notification_id  BIGINT UNSIGNED NULL,
  status           ENUM('queued','sent','failed','opened','clicked','unsubscribed') NOT NULL DEFAULT 'queued',
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (campaign_id, user_id),
  CONSTRAINT fk_campaign_recipients_campaign FOREIGN KEY (campaign_id) REFERENCES marketing_campaigns(id) ON DELETE CASCADE,
  CONSTRAINT fk_campaign_recipients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_campaign_recipients_notification FOREIGN KEY (notification_id) REFERENCES notification_queue(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 23 — Produits, stock et options ajoutées à une réservation
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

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

-- =====================================================================
-- Module 24 — Contrats et signature électronique (location de bureau au mois…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, users
-- Modules requis avant celui-ci   : 17-recurring-group
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS contract_templates (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(150) NOT NULL,
  body_html        MEDIUMTEXT NOT NULL COMMENT 'Avec variables {{client_name}}, {{start_date}}…',
  version          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_contract_templates_business (business_id),
  CONSTRAINT fk_contract_templates_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contracts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  template_id      INT UNSIGNED NULL,
  customer_user_id INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NULL,
  series_id        INT UNSIGNED NULL,
  rendered_body_sha256 CHAR(64) NOT NULL COMMENT 'Empreinte du texte exact signé',
  pdf_storage_key  VARCHAR(190) NULL,
  status           ENUM('draft','sent','signed','declined','expired','terminated') NOT NULL DEFAULT 'draft',
  starts_on        DATE NULL,
  ends_on          DATE NULL,
  sent_at          DATETIME NULL,
  signed_at        DATETIME NULL,
  signer_name      VARCHAR(190) NULL,
  signer_ip        VARBINARY(16) NULL,
  signer_user_agent VARCHAR(255) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_contracts_public (public_id),
  KEY idx_contracts_business (business_id, status),
  KEY idx_contracts_customer (customer_user_id),
  CONSTRAINT fk_contracts_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_contracts_template FOREIGN KEY (template_id) REFERENCES contract_templates(id) ON DELETE SET NULL,
  CONSTRAINT fk_contracts_customer FOREIGN KEY (customer_user_id) REFERENCES users(id),
  CONSTRAINT fk_contracts_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id),
  CONSTRAINT fk_contracts_series FOREIGN KEY (series_id) REFERENCES reservation_series(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 25 — Domaines personnalisés (www.monentreprise.ma)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS business_domains (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  hostname         VARCHAR(253) NOT NULL COMMENT 'En minuscules, sans http://',
  verification_token CHAR(32) NOT NULL COMMENT 'À placer dans un enregistrement DNS TXT',
  dns_verified_at  DATETIME NULL,
  ssl_status       ENUM('pending','active','failed','expired') NOT NULL DEFAULT 'pending',
  ssl_expires_at   DATETIME NULL,
  is_primary       TINYINT(1) NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_business_domains_hostname (hostname),
  KEY idx_business_domains_business (business_id),
  CONSTRAINT fk_business_domains_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Adresse courte lisible : synkra.ma/atelier-nord au lieu de site.php?business=<uuid>
ALTER TABLE businesses ADD COLUMN IF NOT EXISTS public_slug VARCHAR(80) NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_businesses_public_slug ON businesses (public_slug);

-- =====================================================================
-- Module 26 — Synchronisation de calendriers (Google, Outlook, flux iCal)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources, users
-- Modules requis avant celui-ci   : 03-services-staff
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

-- Les jetons OAuth doivent être chiffrés par l'application (clé dans .env)
-- avant d'être enregistrés ici.
CREATE TABLE IF NOT EXISTS calendar_connections (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  business_id      INT UNSIGNED NULL,
  staff_id         INT UNSIGNED NULL,
  provider         ENUM('google','microsoft','ical_feed') NOT NULL,
  external_calendar_id VARCHAR(255) NULL,
  access_token_encrypted  VARBINARY(2048) NULL,
  refresh_token_encrypted VARBINARY(2048) NULL,
  token_expires_at DATETIME NULL,
  ical_feed_token_hash CHAR(64) NULL COMMENT 'Pour l''URL secrète d''abonnement .ics',
  sync_direction   ENUM('push','pull','both') NOT NULL DEFAULT 'push',
  last_synced_at   DATETIME NULL,
  status           ENUM('active','error','revoked') NOT NULL DEFAULT 'active',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_calendar_connections_feed (ical_feed_token_hash),
  KEY idx_calendar_connections_user (user_id, status),
  CONSTRAINT fk_calendar_connections_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_calendar_connections_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_calendar_connections_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS calendar_event_links (
  calendar_connection_id INT UNSIGNED NOT NULL,
  reservation_id   INT UNSIGNED NOT NULL,
  external_event_id VARCHAR(255) NOT NULL,
  synced_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (calendar_connection_id, reservation_id),
  CONSTRAINT fk_calendar_event_links_connection FOREIGN KEY (calendar_connection_id) REFERENCES calendar_connections(id) ON DELETE CASCADE,
  CONSTRAINT fk_calendar_event_links_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Créneaux occupés importés d'un calendrier externe (bloquent la disponibilité)
CREATE TABLE IF NOT EXISTS external_busy_slots (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  calendar_connection_id INT UNSIGNED NOT NULL,
  resource_id      INT UNSIGNED NULL,
  staff_id         INT UNSIGNED NULL,
  starts_at        DATETIME NOT NULL,
  ends_at          DATETIME NOT NULL,
  external_event_id VARCHAR(255) NOT NULL,
  KEY idx_external_busy_resource (resource_id, starts_at, ends_at),
  KEY idx_external_busy_staff (staff_id, starts_at, ends_at),
  CONSTRAINT fk_external_busy_connection FOREIGN KEY (calendar_connection_id) REFERENCES calendar_connections(id) ON DELETE CASCADE,
  CONSTRAINT fk_external_busy_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_external_busy_staff FOREIGN KEY (staff_id) REFERENCES staff_members(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lien de visio pour les rendez-vous en ligne
ALTER TABLE reservations ADD COLUMN IF NOT EXISTS meeting_url VARCHAR(500) NULL;

-- =====================================================================
-- Module 27 — Marketplace publique et géolocalisation
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, resources
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS marketplace_listings (
  business_id      INT UNSIGNED NOT NULL PRIMARY KEY,
  is_listed        TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'L''entreprise choisit d''apparaître ou non',
  headline         VARCHAR(190) NULL,
  latitude         DECIMAL(9,6) NULL,
  longitude        DECIMAL(9,6) NULL,
  min_price        DECIMAL(10,2) NULL COMMENT 'Calculé : « à partir de … »',
  currency         CHAR(3) NULL,
  rating_average   DECIMAL(3,2) NULL COMMENT 'Calculé depuis reviews',
  rating_count     INT UNSIGNED NOT NULL DEFAULT 0,
  is_featured      TINYINT(1) NOT NULL DEFAULT 0,
  featured_until   DATETIME NULL,
  search_keywords  VARCHAR(500) NULL,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_marketplace_geo (is_listed, latitude, longitude),
  KEY idx_marketplace_rating (is_listed, rating_average),
  FULLTEXT KEY ft_marketplace_search (headline, search_keywords),
  CONSTRAINT fk_marketplace_listings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Équipements filtrables (Wi-Fi, parking, climatisation, accès PMR…)
CREATE TABLE IF NOT EXISTS amenities (
  id               SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  amenity_key      VARCHAR(50) NOT NULL,
  label_fr         VARCHAR(100) NOT NULL,
  label_en         VARCHAR(100) NOT NULL,
  label_ar         VARCHAR(100) NULL,
  icon             VARCHAR(40) NULL,
  UNIQUE KEY uq_amenities_key (amenity_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO amenities (amenity_key, label_fr, label_en, label_ar, icon) VALUES
  ('wifi',          'Wi-Fi',               'Wi-Fi',               'واي فاي',        'wifi'),
  ('parking',       'Parking',             'Parking',             'موقف سيارات',    'car'),
  ('air_conditioning','Climatisation',     'Air conditioning',    'تكييف',          'snowflake'),
  ('wheelchair',    'Accès PMR',           'Wheelchair access',   'ولوج ذوي الإعاقة','accessible'),
  ('projector',     'Projecteur',          'Projector',           'جهاز عرض',       'projector'),
  ('coffee',        'Café / boissons',     'Coffee & drinks',     'قهوة ومشروبات',  'coffee'),
  ('printer',       'Imprimante',          'Printer',             'طابعة',          'printer'),
  ('quiet_zone',    'Zone calme',          'Quiet zone',          'منطقة هادئة',    'volume-off'),
  ('access_24_7',   'Accès 24h/24',        '24/7 access',         'دخول 24/24',     'clock');

CREATE TABLE IF NOT EXISTS resource_amenities (
  resource_id      INT UNSIGNED NOT NULL,
  amenity_id       SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (resource_id, amenity_id),
  KEY idx_resource_amenities_amenity (amenity_id),
  CONSTRAINT fk_resource_amenities_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_resource_amenities_amenity FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 28 — Traductions du site (français, arabe, anglais…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

ALTER TABLE businesses
  ADD COLUMN IF NOT EXISTS default_locale VARCHAR(10) NOT NULL DEFAULT 'fr',
  ADD COLUMN IF NOT EXISTS enabled_locales VARCHAR(60) NOT NULL DEFAULT 'fr' COMMENT 'Ex. fr,ar,en';

CREATE TABLE IF NOT EXISTS content_translations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  entity_type      ENUM('business','resource','service','class','product','amenity') NOT NULL,
  entity_id        INT UNSIGNED NOT NULL,
  field_name       VARCHAR(50) NOT NULL COMMENT 'Ex. name, description',
  locale           VARCHAR(10) NOT NULL,
  value            TEXT NOT NULL,
  source           ENUM('manual','machine') NOT NULL DEFAULT 'manual',
  reviewed_at      DATETIME NULL,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_content_translations (entity_type, entity_id, field_name, locale),
  KEY idx_content_translations_business (business_id, locale),
  CONSTRAINT fk_content_translations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 29 — Double authentification (2FA)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS user_two_factor (
  user_id          INT UNSIGNED NOT NULL PRIMARY KEY,
  method           ENUM('totp','email_code','sms_code') NOT NULL DEFAULT 'totp',
  totp_secret_encrypted VARBINARY(255) NULL COMMENT 'Chiffré par l''application, jamais en clair',
  enabled_at       DATETIME NULL,
  last_used_at     DATETIME NULL,
  CONSTRAINT fk_user_two_factor_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_recovery_codes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  code_hash        VARCHAR(255) NOT NULL COMMENT 'password_hash() du code de secours',
  used_at          DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user_recovery_codes_user (user_id, used_at),
  CONSTRAINT fk_user_recovery_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Appareils de confiance (« ne plus demander sur cet ordinateur pendant 30 jours »)
CREATE TABLE IF NOT EXISTS user_trusted_devices (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  token_hash       CHAR(64) NOT NULL,
  label            VARCHAR(150) NULL COMMENT 'Ex. Chrome sur Windows',
  expires_at       DATETIME NOT NULL,
  last_seen_at     DATETIME NULL,
  revoked_at       DATETIME NULL,
  UNIQUE KEY uq_user_trusted_devices_token (token_hash),
  KEY idx_user_trusted_devices_user (user_id),
  CONSTRAINT fk_user_trusted_devices_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 30 — Parrainage
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS referral_codes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  code             VARCHAR(20) NOT NULL,
  program          ENUM('customer','business') NOT NULL COMMENT 'Client qui invite un client, ou pro qui invite un pro',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_referral_codes_code (code),
  UNIQUE KEY uq_referral_codes_user (user_id, program),
  CONSTRAINT fk_referral_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS referrals (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  referral_code_id INT UNSIGNED NOT NULL,
  referred_user_id INT UNSIGNED NOT NULL,
  referred_business_id INT UNSIGNED NULL,
  status           ENUM('signed_up','qualified','rewarded','rejected') NOT NULL DEFAULT 'signed_up',
  reward_description VARCHAR(190) NULL COMMENT 'Ex. 1 mois Pro offert',
  qualified_at     DATETIME NULL,
  rewarded_at      DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_referrals_referred (referred_user_id, referral_code_id),
  CONSTRAINT fk_referrals_code FOREIGN KEY (referral_code_id) REFERENCES referral_codes(id),
  CONSTRAINT fk_referrals_user FOREIGN KEY (referred_user_id) REFERENCES users(id),
  CONSTRAINT fk_referrals_business FOREIGN KEY (referred_business_id) REFERENCES businesses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 31 — Signalements (faux établissement, avis abusif, message…)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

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

-- =====================================================================
-- Module 32 — Centre d'aide et tickets de support
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS help_articles (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(120) NOT NULL,
  locale           VARCHAR(10) NOT NULL DEFAULT 'fr',
  audience         ENUM('customer','professional','all') NOT NULL DEFAULT 'all',
  category         VARCHAR(80) NOT NULL,
  title            VARCHAR(190) NOT NULL,
  body_markdown    MEDIUMTEXT NOT NULL,
  video_url        VARCHAR(500) NULL,
  is_published     TINYINT(1) NOT NULL DEFAULT 0,
  helpful_yes      INT UNSIGNED NOT NULL DEFAULT 0,
  helpful_no       INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_help_articles (slug, locale),
  FULLTEXT KEY ft_help_articles (title, body_markdown)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_tickets (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  user_id          INT UNSIGNED NOT NULL,
  business_id      INT UNSIGNED NULL,
  category         ENUM('account','billing','booking','technical','verification','other') NOT NULL,
  subject          VARCHAR(190) NOT NULL,
  priority         ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  status           ENUM('open','waiting_customer','waiting_support','resolved','closed') NOT NULL DEFAULT 'open',
  assigned_to_user_id INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at      DATETIME NULL,
  UNIQUE KEY uq_support_tickets_public (public_id),
  KEY idx_support_tickets_status (status, priority, created_at),
  KEY idx_support_tickets_user (user_id),
  CONSTRAINT fk_support_tickets_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_support_tickets_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE SET NULL,
  CONSTRAINT fk_support_tickets_assignee FOREIGN KEY (assigned_to_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_ticket_messages (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id        INT UNSIGNED NOT NULL,
  author_user_id   INT UNSIGNED NOT NULL,
  is_internal_note TINYINT(1) NOT NULL DEFAULT 0,
  body             TEXT NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_support_ticket_messages_ticket (ticket_id, created_at),
  CONSTRAINT fk_support_ticket_messages_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
  CONSTRAINT fk_support_ticket_messages_author FOREIGN KEY (author_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 33 — API publique et webhooks
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS api_keys (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(100) NOT NULL,
  key_prefix       CHAR(8) NOT NULL COMMENT 'Affiché pour reconnaître la clé (sk_live_…)',
  key_hash         CHAR(64) NOT NULL COMMENT 'SHA-256 : la clé complète n''est montrée qu''une seule fois',
  scopes           VARCHAR(500) NOT NULL DEFAULT 'resources:read' COMMENT 'Ex. resources:read,reservations:write',
  last_used_at     DATETIME NULL,
  expires_at       DATETIME NULL,
  revoked_at       DATETIME NULL,
  created_by_user_id INT UNSIGNED NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_api_keys_public (public_id),
  UNIQUE KEY uq_api_keys_hash (key_hash),
  KEY idx_api_keys_business (business_id, revoked_at),
  CONSTRAINT fk_api_keys_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_api_keys_creator FOREIGN KEY (created_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_endpoints (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  url              VARCHAR(500) NOT NULL COMMENT 'HTTPS uniquement',
  events           VARCHAR(500) NOT NULL COMMENT 'Ex. reservation.created,reservation.cancelled',
  signing_secret_encrypted VARBINARY(255) NOT NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  failure_count    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_webhook_endpoints_public (public_id),
  KEY idx_webhook_endpoints_business (business_id, is_active),
  CONSTRAINT fk_webhook_endpoints_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_deliveries (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  webhook_endpoint_id INT UNSIGNED NOT NULL,
  event_type       VARCHAR(60) NOT NULL,
  event_id         CHAR(36) NOT NULL,
  payload_json     LONGTEXT NOT NULL CHECK (JSON_VALID(payload_json)),
  response_status  SMALLINT UNSIGNED NULL,
  attempts         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at  DATETIME NULL,
  delivered_at     DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_webhook_deliveries_event (webhook_endpoint_id, event_id),
  KEY idx_webhook_deliveries_retry (delivered_at, next_attempt_at),
  CONSTRAINT fk_webhook_deliveries_endpoint FOREIGN KEY (webhook_endpoint_id) REFERENCES webhook_endpoints(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 34 — Assistant IA (chatbot, génération du site, réponses aux avis)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS ai_conversations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  user_id          INT UNSIGNED NULL COMMENT 'NULL = visiteur non connecté',
  business_id      INT UNSIGNED NULL,
  context          ENUM('platform','business_site','workspace') NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_activity_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ai_conversations_public (public_id),
  KEY idx_ai_conversations_user (user_id, last_activity_at),
  CONSTRAINT fk_ai_conversations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_ai_conversations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_messages (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id  INT UNSIGNED NOT NULL,
  role             ENUM('user','assistant','tool') NOT NULL,
  content          MEDIUMTEXT NOT NULL,
  input_tokens     INT UNSIGNED NULL,
  output_tokens    INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ai_messages_conversation (conversation_id, created_at),
  CONSTRAINT fk_ai_messages_conversation FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contenus proposés par l'IA : l'entreprise les relit et les accepte avant publication
CREATE TABLE IF NOT EXISTS ai_generations (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  requested_by_user_id INT UNSIGNED NOT NULL,
  generation_type  ENUM('site_copy','resource_description','review_reply','translation','campaign_text','price_suggestion') NOT NULL,
  target_entity_type VARCHAR(40) NULL,
  target_entity_id INT UNSIGNED NULL,
  prompt_summary   VARCHAR(500) NULL,
  output_json      LONGTEXT NOT NULL CHECK (JSON_VALID(output_json)),
  status           ENUM('proposed','accepted','edited','rejected') NOT NULL DEFAULT 'proposed',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at       DATETIME NULL,
  KEY idx_ai_generations_business (business_id, generation_type, created_at),
  CONSTRAINT fk_ai_generations_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT fk_ai_generations_user FOREIGN KEY (requested_by_user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quota mensuel d'utilisation de l'IA par entreprise (lié au plan)
CREATE TABLE IF NOT EXISTS ai_usage_monthly (
  business_id      INT UNSIGNED NOT NULL,
  month            CHAR(7) NOT NULL COMMENT 'Format AAAA-MM',
  requests         INT UNSIGNED NOT NULL DEFAULT 0,
  input_tokens     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens    BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (business_id, month),
  CONSTRAINT fk_ai_usage_monthly_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 35 — Journal d'audit (qui a fait quoi, quand)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : aucune
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

CREATE TABLE IF NOT EXISTS audit_logs (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id    INT UNSIGNED NULL,
  business_id      INT UNSIGNED NULL,
  action           VARCHAR(80) NOT NULL COMMENT 'Ex. reservation.confirmed, member.invited, price.changed',
  entity_type      VARCHAR(40) NOT NULL,
  entity_id        INT UNSIGNED NULL,
  changes_json     LONGTEXT NULL COMMENT 'Avant / après, sans données sensibles' CHECK (changes_json IS NULL OR JSON_VALID(changes_json)),
  ip_address       VARBINARY(16) NULL COMMENT 'INET6_ATON()',
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_logs_business (business_id, created_at),
  KEY idx_audit_logs_actor (actor_user_id, created_at),
  KEY idx_audit_logs_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Pas de clé étrangère volontairement : le journal doit survivre
-- à la suppression d'un compte ou d'une entreprise.

-- =====================================================================
-- Module 36 — Statistiques : table journalière + vues prêtes à l'emploi
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, reservations, resources
-- Modules requis avant celui-ci   : 14-reviews
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

-- Remplie chaque nuit par un script cron (plus rapide que recalculer à chaque visite).
CREATE TABLE IF NOT EXISTS business_daily_stats (
  business_id      INT UNSIGNED NOT NULL,
  stat_date        DATE NOT NULL,
  resource_id      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = total de l''entreprise',
  reservations_created   INT UNSIGNED NOT NULL DEFAULT 0,
  reservations_confirmed INT UNSIGNED NOT NULL DEFAULT 0,
  reservations_cancelled INT UNSIGNED NOT NULL DEFAULT 0,
  no_shows         INT UNSIGNED NOT NULL DEFAULT 0,
  booked_minutes   INT UNSIGNED NOT NULL DEFAULT 0,
  open_minutes     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Pour le taux d''occupation',
  revenue          DECIMAL(12,2) NOT NULL DEFAULT 0,
  new_customers    INT UNSIGNED NOT NULL DEFAULT 0,
  site_visits      INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (business_id, stat_date, resource_id),
  CONSTRAINT fk_business_daily_stats_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Visites du site public (anonymisées : pas d'IP stockée)
CREATE TABLE IF NOT EXISTS site_visits (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id      INT UNSIGNED NOT NULL,
  visited_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  page             VARCHAR(60) NOT NULL,
  referrer_host    VARCHAR(190) NULL,
  device           ENUM('desktop','mobile','tablet','other') NOT NULL DEFAULT 'other',
  visitor_hash     CHAR(64) NULL COMMENT 'Hash journalier non réversible, pour compter les visiteurs uniques',
  KEY idx_site_visits_business (business_id, visited_at),
  CONSTRAINT fk_site_visits_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chiffre d'affaires et réservations par entreprise et par mois
CREATE OR REPLACE VIEW v_business_monthly_revenue AS
SELECT r.business_id,
       DATE_FORMAT(r.starts_at, '%Y-%m') AS month,
       r.currency,
       COUNT(*)                                       AS reservations,
       SUM(r.status = 'confirmed')                    AS confirmed,
       SUM(r.status = 'cancelled')                    AS cancelled,
       SUM(CASE WHEN r.status = 'confirmed' THEN r.total_price ELSE 0 END) AS confirmed_revenue
FROM reservations r
GROUP BY r.business_id, DATE_FORMAT(r.starts_at, '%Y-%m'), r.currency;

-- Ressources les plus réservées
CREATE OR REPLACE VIEW v_resource_popularity AS
SELECT res.business_id,
       res.id   AS resource_id,
       res.name AS resource_name,
       COUNT(r.id) AS total_reservations,
       COALESCE(SUM(CASE WHEN r.status = 'confirmed'
                         THEN TIMESTAMPDIFF(MINUTE, r.starts_at, r.ends_at) END), 0) AS confirmed_minutes,
       COALESCE(SUM(CASE WHEN r.status = 'confirmed' THEN r.total_price END), 0)     AS confirmed_revenue
FROM resources res
LEFT JOIN reservations r ON r.resource_id = res.id
GROUP BY res.business_id, res.id, res.name;

-- Heures de pointe (jour de la semaine × heure)
CREATE OR REPLACE VIEW v_business_peak_hours AS
SELECT r.business_id,
       WEEKDAY(r.starts_at) + 1 AS weekday,
       HOUR(r.starts_at)        AS hour_utc,
       COUNT(*)                 AS reservations
FROM reservations r
WHERE r.status IN ('pending', 'confirmed')
GROUP BY r.business_id, WEEKDAY(r.starts_at) + 1, HOUR(r.starts_at);

-- Clients d'une entreprise : nombre de visites, total dépensé, dernière venue
CREATE OR REPLACE VIEW v_business_customer_summary AS
SELECT r.business_id,
       r.client_user_id,
       COUNT(*)                                     AS reservations,
       SUM(r.status = 'confirmed')                  AS confirmed_reservations,
       SUM(CASE WHEN r.status = 'confirmed' THEN r.total_price ELSE 0 END) AS total_spent,
       MIN(r.starts_at)                             AS first_visit,
       MAX(r.starts_at)                             AS last_visit
FROM reservations r
GROUP BY r.business_id, r.client_user_id;

-- Note moyenne publique (à copier dans marketplace_listings par le cron)
CREATE OR REPLACE VIEW v_business_rating AS
SELECT business_id,
       ROUND(AVG(rating), 2) AS rating_average,
       COUNT(*)              AS rating_count
FROM reviews
WHERE status = 'published'
GROUP BY business_id;

-- =====================================================================
-- Module 37 — Location de voitures
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Toutes les dates sont en UTC ; les montants en DECIMAL (jamais FLOAT).
-- =====================================================================

-- Flotte de l'agence
CREATE TABLE IF NOT EXISTS car_rental_vehicles (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id           CHAR(36) NOT NULL,
  business_id         INT UNSIGNED NOT NULL,
  brand               VARCHAR(60) NOT NULL COMMENT 'Dacia, Renault, Toyota…',
  model               VARCHAR(60) NOT NULL,
  model_year          SMALLINT UNSIGNED NULL,
  category            ENUM('city','sedan','suv','4x4','van','luxury','utility','classic','scooter','motorcycle','quad','kids') NOT NULL DEFAULT 'city',
  transmission        ENUM('manual','automatic') NOT NULL DEFAULT 'manual',
  fuel                ENUM('petrol','diesel','hybrid','electric') NOT NULL DEFAULT 'diesel',
  seats               TINYINT UNSIGNED NOT NULL DEFAULT 5,
  has_air_conditioning TINYINT(1) NOT NULL DEFAULT 1,
  plate_number        VARCHAR(20) NOT NULL COMMENT 'Visible par l''agence seulement',
  mileage_km          INT UNSIGNED NOT NULL DEFAULT 0,
  daily_price         DECIMAL(10,2) NOT NULL,
  deposit_amount      DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Caution bloquée à la prise du véhicule',
  currency            CHAR(3) NOT NULL DEFAULT 'MAD',
  included_km_per_day SMALLINT UNSIGNED NULL COMMENT 'NULL = kilométrage illimité',
  min_driver_age      TINYINT UNSIGNED NOT NULL DEFAULT 21,
  min_license_years   TINYINT UNSIGNED NOT NULL DEFAULT 2,
  city                VARCHAR(100) NULL,
  status              ENUM('available','maintenance','retired') NOT NULL DEFAULT 'available',
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_car_vehicles_public (public_id),
  UNIQUE KEY uq_car_vehicles_plate (business_id, plate_number),
  KEY idx_car_vehicles_search (status, city, category),
  CONSTRAINT fk_car_vehicles_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_car_vehicles_price CHECK (daily_price > 0 AND deposit_amount >= 0),
  CONSTRAINT chk_car_vehicles_seats CHECK (seats BETWEEN 1 AND 30)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Modèle exact et teinte d'usine (voir car_catalog.php) : le client voit la voiture en 3D dans cette couleur
ALTER TABLE car_rental_vehicles
  ADD COLUMN IF NOT EXISTS catalog_key VARCHAR(40) NULL COMMENT 'Clé de CAR_CATALOG ; NULL = modèle hors catalogue' AFTER model_year,
  ADD COLUMN IF NOT EXISTS body_style VARCHAR(20) NULL COMMENT 'Silhouette 3D : hatch, sedan, suv, pickup…' AFTER catalog_key,
  ADD COLUMN IF NOT EXISTS color_name VARCHAR(60) NULL COMMENT 'Nom commercial de la teinte d''usine' AFTER body_style,
  ADD COLUMN IF NOT EXISTS color_hex CHAR(7) NULL COMMENT 'Couleur affichée en 3D (#rrggbb)' AFTER color_name;

-- Voitures anciennes de collection, motos, scooters et quads (installations existantes)
ALTER TABLE car_rental_vehicles
  MODIFY category ENUM('city','sedan','suv','4x4','van','luxury','utility','classic','scooter','motorcycle','quad','kids') NOT NULL DEFAULT 'city';

-- Options et frais de l'agence (une ligne par entreprise ; NULL = option non proposée)
CREATE TABLE IF NOT EXISTS car_rental_settings (
  business_id            INT UNSIGNED PRIMARY KEY,
  currency               CHAR(3) NOT NULL DEFAULT 'MAD',
  gps_per_day            DECIMAL(10,2) NULL,
  child_seat_per_day     DECIMAL(10,2) NULL,
  extra_driver_per_day   DECIMAL(10,2) NULL,
  full_insurance_per_day DECIMAL(10,2) NULL COMMENT 'Assurance tous risques sans franchise',
  airport_fee            DECIMAL(10,2) NULL COMMENT 'Remise du véhicule à l''aéroport',
  hotel_delivery_fee     DECIMAL(10,2) NULL COMMENT 'Livraison à l''hôtel ou à domicile',
  min_rental_days        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  min_notice_hours       SMALLINT UNSIGNED NOT NULL DEFAULT 4 COMMENT 'Délai minimum avant la prise',
  updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_car_settings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réservations de véhicules
CREATE TABLE IF NOT EXISTS car_rental_bookings (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  vehicle_id        INT UNSIGNED NOT NULL,
  client_user_id    INT UNSIGNED NOT NULL,
  pickup_at         DATETIME NOT NULL,
  return_at         DATETIME NOT NULL,
  rental_days       SMALLINT UNSIGNED NOT NULL,
  pickup_place      ENUM('agency','airport','hotel') NOT NULL DEFAULT 'agency',
  delivery_address  VARCHAR(255) NULL COMMENT 'Hôtel, adresse ou numéro de vol',
  driver_name       VARCHAR(150) NOT NULL,
  driver_birth_date DATE NOT NULL,
  license_number    VARCHAR(40) NOT NULL,
  license_issued_on DATE NOT NULL,
  contact_phone     VARCHAR(30) NOT NULL,
  extras_json       TEXT NULL COMMENT 'Options choisies avec leur prix au moment de la réservation',
  daily_price       DECIMAL(10,2) NOT NULL COMMENT 'Prix figé au moment de la réservation',
  rental_amount     DECIMAL(10,2) NOT NULL,
  extras_amount     DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_price       DECIMAL(10,2) NOT NULL,
  deposit_amount    DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency          CHAR(3) NOT NULL,
  status            ENUM('pending','confirmed','picked_up','returned','cancelled','refused') NOT NULL DEFAULT 'pending',
  mileage_out       INT UNSIGNED NULL,
  mileage_in        INT UNSIGNED NULL,
  agency_note       VARCHAR(500) NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_car_bookings_public (public_id),
  KEY idx_car_bookings_vehicle_period (vehicle_id, status, pickup_at, return_at),
  KEY idx_car_bookings_business (business_id, status, pickup_at),
  KEY idx_car_bookings_client (client_user_id, pickup_at),
  CONSTRAINT fk_car_bookings_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_car_bookings_vehicle FOREIGN KEY (vehicle_id) REFERENCES car_rental_vehicles(id),
  CONSTRAINT fk_car_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_car_bookings_period CHECK (return_at > pickup_at),
  CONSTRAINT chk_car_bookings_mileage CHECK (mileage_in IS NULL OR mileage_out IS NULL OR mileage_in >= mileage_out)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 38 — Cuisine marocaine : plats traditionnels à commander
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Trois façons de commander : livraison, à emporter, ou pour un événement
-- (fête, mariage, ftour de Ramadan…) avec un délai de préparation.
-- =====================================================================

-- Réglages de la cuisine (une ligne par entreprise)
CREATE TABLE IF NOT EXISTS food_kitchen_settings (
  business_id           INT UNSIGNED PRIMARY KEY,
  is_open               TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = commandes suspendues',
  accepts_delivery      TINYINT(1) NOT NULL DEFAULT 1,
  accepts_pickup        TINYINT(1) NOT NULL DEFAULT 1,
  accepts_events        TINYINT(1) NOT NULL DEFAULT 1,
  currency              CHAR(3) NOT NULL DEFAULT 'MAD',
  delivery_fee          DECIMAL(10,2) NOT NULL DEFAULT 0,
  free_delivery_from    DECIMAL(10,2) NULL COMMENT 'Livraison offerte à partir de ce montant',
  min_order_amount      DECIMAL(10,2) NOT NULL DEFAULT 0,
  prep_minutes          SMALLINT UNSIGNED NOT NULL DEFAULT 45 COMMENT 'Délai minimum d''une commande normale',
  event_min_notice_hours SMALLINT UNSIGNED NOT NULL DEFAULT 48,
  event_min_guests      SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  delivery_area         VARCHAR(255) NULL COMMENT 'Quartiers ou villes livrés (texte libre)',
  updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_food_settings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Temps de livraison moyen, affiché avec le temps de préparation.
ALTER TABLE food_kitchen_settings
  ADD COLUMN IF NOT EXISTS delivery_minutes SMALLINT UNSIGNED NULL COMMENT 'Temps moyen de livraison';

-- Carte : les plats de chaque cuisine
CREATE TABLE IF NOT EXISTS food_dishes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  name             VARCHAR(120) NOT NULL,
  description      VARCHAR(500) NULL,
  category         ENUM('soup','salad','starter','tajine','couscous','grill','pastilla','bread','pastry','drink','platter') NOT NULL,
  region           VARCHAR(60) NULL COMMENT 'Fès, Marrakech, Rif, Souss…',
  price            DECIMAL(10,2) NOT NULL,
  serves           TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Nombre de personnes pour une portion',
  min_notice_hours SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Ex. 24 h pour un méchoui ou une tanjia',
  is_vegetarian    TINYINT(1) NOT NULL DEFAULT 0,
  spice_level      TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 doux à 3 très relevé',
  is_available     TINYINT(1) NOT NULL DEFAULT 1,
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_food_dishes_public (public_id),
  UNIQUE KEY uq_food_dishes_name (business_id, name),
  KEY idx_food_dishes_menu (business_id, is_available, category, sort_order),
  CONSTRAINT fk_food_dishes_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_food_dishes_price CHECK (price > 0),
  CONSTRAINT chk_food_dishes_spice CHECK (spice_level <= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catalogue partagé des classiques marocains : une cuisine peut les importer en un clic
-- puis ajuster le prix. Les prix sont des suggestions en MAD.
CREATE TABLE IF NOT EXISTS food_dish_catalog (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug             VARCHAR(60) NOT NULL,
  name             VARCHAR(120) NOT NULL,
  description      VARCHAR(500) NOT NULL,
  category         ENUM('soup','salad','starter','tajine','couscous','grill','pastilla','bread','pastry','drink','platter') NOT NULL,
  region           VARCHAR(60) NULL,
  suggested_price  DECIMAL(10,2) NOT NULL,
  serves           TINYINT UNSIGNED NOT NULL DEFAULT 1,
  min_notice_hours SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_vegetarian    TINYINT(1) NOT NULL DEFAULT 0,
  spice_level      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_food_catalog_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO food_dish_catalog (slug, name, description, category, region, suggested_price, serves, min_notice_hours, is_vegetarian, spice_level) VALUES
  ('harira',            'Harira',                         'Soupe de tomates, lentilles et pois chiches, coriandre et céleri, servie avec dattes et chebakia.', 'soup', NULL, 25, 1, 0, 0, 1),
  ('bissara',           'Bissara',                        'Velouté de fèves sèches à l''huile d''olive, cumin et paprika.', 'soup', 'Nord', 20, 1, 0, 1, 1),
  ('salade-marocaine',  'Salade marocaine',               'Tomates, concombre, oignon et persil, citron et huile d''olive.', 'salad', NULL, 25, 1, 0, 1, 0),
  ('bakoula',           'Bakoula',                        'Mauve sautée à l''ail, à la coriandre et au cumin, olives et citron confit.', 'salad', NULL, 30, 2, 0, 1, 1),
  ('zaalouk',           'Zaalouk',                        'Caviar d''aubergines fumées à la tomate, à l''ail et au cumin.', 'salad', NULL, 30, 2, 0, 1, 1),
  ('taktouka',          'Taktouka',                       'Poivrons grillés et tomates mijotés aux épices.', 'salad', NULL, 30, 2, 0, 1, 1),
  ('briouates',         'Briouates (6 pièces)',           'Feuilles de brick croustillantes : viande hachée, poulet ou fromage.', 'starter', NULL, 45, 2, 0, 0, 1),
  ('tajine-poulet',     'Tajine de poulet au citron confit', 'Poulet fermier, citron confit, olives violettes et oignons fondants.', 'tajine', 'Fès', 95, 2, 0, 0, 1),
  ('tajine-kefta',      'Tajine de kefta aux œufs',       'Boulettes de viande hachée épicée dans une sauce tomate, œufs cassés en fin de cuisson.', 'tajine', NULL, 85, 2, 0, 0, 2),
  ('tajine-pruneaux',   'Tajine d''agneau aux pruneaux',  'Agneau fondant, pruneaux caramélisés, amandes grillées et sésame.', 'tajine', NULL, 140, 2, 0, 0, 0),
  ('couscous-7',        'Couscous aux sept légumes',      'Le couscous du vendredi : semoule roulée à la main, bœuf ou poulet, sept légumes et bouillon parfumé.', 'couscous', NULL, 110, 2, 0, 0, 1),
  ('couscous-tfaya',    'Couscous tfaya',                 'Couscous au poulet, oignons caramélisés aux raisins secs et à la cannelle, amandes frites.', 'couscous', NULL, 120, 2, 0, 0, 0),
  ('rfissa',            'Rfissa',                         'Msemen effiloché, poulet beldi, lentilles et bouillon au ras el-hanout et fenugrec.', 'couscous', 'Marrakech', 130, 2, 12, 0, 1),
  ('tanjia',            'Tanjia marrakchia',              'Jarret de bœuf cuit lentement dans une jarre au cumin, safran et citron confit.', 'grill', 'Marrakech', 160, 2, 24, 0, 1),
  ('mechoui',           'Méchoui d''épaule d''agneau',    'Épaule rôtie des heures au four, servie avec cumin et sel. Pour les grandes tablées.', 'grill', NULL, 650, 6, 24, 0, 0),
  ('brochettes',        'Brochettes mixtes',              'Kefta, bœuf mariné et poulet, cuits au charbon de bois.', 'grill', NULL, 90, 1, 0, 0, 1),
  ('pastilla-poulet',   'Pastilla au poulet et amandes',  'Feuilles de warqa croustillantes, poulet, œufs, amandes, cannelle et sucre glace.', 'pastilla', 'Fès', 180, 4, 24, 0, 0),
  ('pastilla-fruits-mer','Pastilla aux fruits de mer',    'Crevettes, calamars, vermicelles chinois et charmoula.', 'pastilla', 'Tétouan', 220, 4, 24, 0, 1),
  ('msemen',            'Msemen (4 pièces)',              'Crêpes feuilletées dorées à la poêle, nature ou farcies.', 'bread', NULL, 20, 2, 0, 1, 0),
  ('baghrir',           'Baghrir (6 pièces)',             'Crêpes mille trous servies avec beurre et miel.', 'bread', NULL, 25, 2, 0, 1, 0),
  ('chebakia',          'Chebakia (500 g)',               'Fleurs de pâte au sésame, frites puis enrobées de miel parfumé à la fleur d''oranger.', 'pastry', NULL, 70, 4, 24, 1, 0),
  ('cornes-gazelle',    'Cornes de gazelle (12 pièces)',  'Pâte fine farcie de pâte d''amande à la fleur d''oranger.', 'pastry', NULL, 90, 6, 24, 1, 0),
  ('sellou',            'Sellou (500 g)',                 'Farine grillée, amandes, sésame, anis et miel : le classique de Ramadan.', 'pastry', NULL, 80, 6, 24, 1, 0),
  ('the-menthe',        'Thé à la menthe (théière)',      'Thé vert gunpowder, menthe fraîche et sucre, servi à la marocaine.', 'drink', NULL, 25, 3, 0, 1, 0),
  ('jus-avocat',        'Jus d''avocat aux dattes',       'Avocat, lait, dattes et une touche de fleur d''oranger.', 'drink', NULL, 30, 1, 0, 1, 0),
  ('plateau-ftour',     'Plateau ftour pour 4',           'Harira, dattes, œufs, msemen, baghrir, chebakia et jus frais pour rompre le jeûne.', 'platter', NULL, 220, 4, 6, 0, 0),
  ('plateau-fete',      'Plateau de fête (20 pers.)',     'Pastilla, briouates, salades marocaines et pâtisseries pour une réception.', 'platter', NULL, 2400, 20, 48, 0, 0);

-- Classiques des traiteurs de fêtes et des pâtisseries marocaines (types
-- wedding_caterer et pastry_orders, qui utilisent aussi ce module).
INSERT IGNORE INTO food_dish_catalog (slug, name, description, category, region, suggested_price, serves, min_notice_hours, is_vegetarian, spice_level) VALUES
  ('ghriba-amandes',    'Ghriba aux amandes (1 kg)',      'Biscuits craquelés aux amandes, citron et fleur d''oranger.', 'pastry', NULL, 180, 10, 24, 1, 0),
  ('fekkas',            'Fekkas aux amandes et raisins (1 kg)', 'Biscuits secs croquants à l''anis, parfaits avec le thé.', 'pastry', NULL, 120, 10, 24, 1, 0),
  ('mhencha',           'M''hencha (serpent aux amandes)', 'Grande spirale de pâte feuilletée farcie d''amandes, miel et cannelle.', 'pastry', NULL, 220, 10, 48, 1, 0),
  ('briouates-miel',    'Briouates au miel et amandes (24 pièces)', 'Triangles croustillants à la pâte d''amande, trempés dans le miel.', 'pastry', NULL, 160, 8, 24, 1, 0),
  ('plateau-patisseries','Plateau de pâtisseries marocaines (1 kg)', 'Assortiment : cornes de gazelle, ghriba, briouates, fekkas et makrout.', 'pastry', NULL, 250, 12, 48, 1, 0),
  ('mechoui-entier',    'Méchoui d''agneau entier (30 pers.)', 'Agneau entier rôti au four traditionnel, servi avec cumin et pain maison.', 'platter', NULL, 4500, 30, 72, 0, 0),
  ('couscous-fete-20',  'Couscous de fête (20 pers.)',    'Grand plat de couscous aux sept légumes et viande, en présentation de fête.', 'platter', NULL, 1800, 20, 48, 0, 1),
  ('tajine-fete-20',    'Tajine de fête aux pruneaux (20 pers.)', 'Agneau aux pruneaux, amandes et œufs, servi en grands plats.', 'platter', NULL, 2600, 20, 48, 0, 0),
  ('pastilla-geante',   'Pastilla géante au poulet (12 pers.)', 'La pastilla des grandes occasions, décorée à la cannelle.', 'pastilla', 'Fès', 550, 12, 48, 0, 0),
  ('buffet-the',        'Buffet thé et douceurs (50 pers.)', 'Thé à la menthe servi à la théière, pâtisseries, msemen et baghrir, avec service.', 'platter', NULL, 3500, 50, 72, 1, 0);

-- =====================================================================
-- Composition des plats et conseils de santé (voir food_health.php)
-- Le client voit les ingrédients, les allergènes, ce que le plat ne contient pas,
-- et pour quelles maladies il est déconseillé (diabète, hypertension, cœliaque…).
-- =====================================================================
ALTER TABLE food_dish_catalog
  ADD COLUMN IF NOT EXISTS ingredients VARCHAR(600) NULL COMMENT 'Ingrédients, du plus présent au moins présent',
  ADD COLUMN IF NOT EXISTS allergens SET('gluten','milk','eggs','nuts','peanuts','sesame','fish','crustaceans','molluscs','celery','mustard','soy','sulphites','lupin') NULL COMMENT 'Allergènes à déclarer',
  ADD COLUMN IF NOT EXISTS health_flags SET('sugar','starch','salt','fat','spicy','fava','red_meat','seafood','caffeine') NULL COMMENT 'Repères santé (voir food_health.php)';

ALTER TABLE food_dishes
  ADD COLUMN IF NOT EXISTS ingredients VARCHAR(600) NULL COMMENT 'Ingrédients, du plus présent au moins présent',
  ADD COLUMN IF NOT EXISTS allergens SET('gluten','milk','eggs','nuts','peanuts','sesame','fish','crustaceans','molluscs','celery','mustard','soy','sulphites','lupin') NULL COMMENT 'Allergènes à déclarer',
  ADD COLUMN IF NOT EXISTS health_flags SET('sugar','starch','salt','fat','spicy','fava','red_meat','seafood','caffeine') NULL COMMENT 'Repères santé (voir food_health.php)';

UPDATE food_dish_catalog SET ingredients = 'Tomates, lentilles, pois chiches, viande d''agneau ou de bœuf, céleri, coriandre, persil, oignon, vermicelles ou farine de blé (tadouira), smen, gingembre, poivre, curcuma', allergens = 'gluten,milk,celery', health_flags = 'salt,red_meat,starch' WHERE slug = 'harira';
UPDATE food_dish_catalog SET ingredients = 'Fèves sèches cassées, ail, huile d''olive, cumin, paprika, sel', allergens = NULL, health_flags = 'fava' WHERE slug = 'bissara';
UPDATE food_dish_catalog SET ingredients = 'Tomates, concombre, oignon, persil, jus de citron, huile d''olive, cumin, sel', allergens = NULL, health_flags = NULL WHERE slug = 'salade-marocaine';
UPDATE food_dish_catalog SET ingredients = 'Aubergines grillées, tomates, ail, huile d''olive, cumin, paprika, coriandre, persil, sel', allergens = NULL, health_flags = NULL WHERE slug = 'zaalouk';
UPDATE food_dish_catalog SET ingredients = 'Poivrons grillés, tomates, ail, huile d''olive, paprika, cumin, piment, sel', allergens = NULL, health_flags = 'spicy' WHERE slug = 'taktouka';
UPDATE food_dish_catalog SET ingredients = 'Feuilles de brick (farine de blé), viande hachée ou poulet ou fromage, œufs, oignon, persil, coriandre, épices, huile de friture', allergens = 'gluten,eggs,milk', health_flags = 'fat,salt,starch' WHERE slug = 'briouates';
UPDATE food_dish_catalog SET ingredients = 'Poulet, citron confit, olives violettes, oignons, ail, gingembre, safran, curcuma, coriandre, persil, huile d''olive', allergens = NULL, health_flags = 'salt' WHERE slug = 'tajine-poulet';
UPDATE food_dish_catalog SET ingredients = 'Viande hachée de bœuf, œufs, tomates, oignon, ail, cumin, paprika, piment, persil, coriandre, huile', allergens = 'eggs', health_flags = 'red_meat,spicy' WHERE slug = 'tajine-kefta';
UPDATE food_dish_catalog SET ingredients = 'Agneau, pruneaux, miel, sucre, cannelle, amandes grillées, graines de sésame, oignon, safran, gingembre, smen', allergens = 'nuts,sesame,milk,sulphites', health_flags = 'sugar,red_meat,fat' WHERE slug = 'tajine-pruneaux';
UPDATE food_dish_catalog SET ingredients = 'Semoule de blé dur, bœuf ou poulet, carottes, navets, courgettes, citrouille, chou, pois chiches, oignon, tomates, smen, épices', allergens = 'gluten,milk', health_flags = 'starch,red_meat' WHERE slug = 'couscous-7';
UPDATE food_dish_catalog SET ingredients = 'Semoule de blé dur, poulet, oignons caramélisés, raisins secs, miel ou sucre, cannelle, amandes frites, pois chiches, smen', allergens = 'gluten,nuts,milk,sulphites', health_flags = 'sugar,starch,fat' WHERE slug = 'couscous-tfaya';
UPDATE food_dish_catalog SET ingredients = 'Msemen effiloché (farine de blé, semoule), poulet beldi, lentilles, oignons, fenugrec, ras el-hanout, smen', allergens = 'gluten,milk', health_flags = 'starch,fat,salt' WHERE slug = 'rfissa';
UPDATE food_dish_catalog SET ingredients = 'Jarret de bœuf, citron confit, ail, cumin, safran, smen, huile d''olive, sel', allergens = 'milk', health_flags = 'red_meat,fat,salt' WHERE slug = 'tanjia';
UPDATE food_dish_catalog SET ingredients = 'Épaule d''agneau, beurre, ail, cumin, sel', allergens = 'milk', health_flags = 'red_meat,fat,salt' WHERE slug = 'mechoui';
UPDATE food_dish_catalog SET ingredients = 'Kefta (bœuf haché), bœuf mariné, poulet, oignon, persil, cumin, paprika, sel', allergens = NULL, health_flags = 'red_meat,salt' WHERE slug = 'brochettes';
UPDATE food_dish_catalog SET ingredients = 'Feuilles de warqa (farine de blé), poulet, œufs, amandes, sucre glace, cannelle, oignons, safran, beurre, eau de fleur d''oranger', allergens = 'gluten,eggs,nuts,milk', health_flags = 'sugar,fat,starch' WHERE slug = 'pastilla-poulet';
UPDATE food_dish_catalog SET ingredients = 'Feuilles de brick (farine de blé), crevettes, calamars, poisson blanc, vermicelles de soja, champignons, charmoula (ail, coriandre, cumin, paprika, citron), fromage râpé', allergens = 'gluten,crustaceans,molluscs,fish,soy,milk', health_flags = 'seafood,salt,fat' WHERE slug = 'pastilla-fruits-mer';
UPDATE food_dish_catalog SET ingredients = 'Farine de blé, semoule fine, beurre, huile, sel', allergens = 'gluten,milk', health_flags = 'starch,fat' WHERE slug = 'msemen';
UPDATE food_dish_catalog SET ingredients = 'Semoule fine, farine de blé, levure, sel ; servi avec beurre et miel', allergens = 'gluten,milk', health_flags = 'sugar,starch' WHERE slug = 'baghrir';
UPDATE food_dish_catalog SET ingredients = 'Farine de blé, graines de sésame, amandes, beurre, œuf, vinaigre, eau de fleur d''oranger, anis, cannelle, safran, miel, huile de friture', allergens = 'gluten,sesame,nuts,eggs,milk', health_flags = 'sugar,fat' WHERE slug = 'chebakia';
UPDATE food_dish_catalog SET ingredients = 'Farine de blé, beurre, œuf, amandes, sucre, eau de fleur d''oranger, cannelle', allergens = 'gluten,nuts,eggs,milk', health_flags = 'sugar' WHERE slug = 'cornes-gazelle';
UPDATE food_dish_catalog SET ingredients = 'Farine grillée, amandes, graines de sésame, beurre, miel, sucre glace, anis, fenouil, cannelle, gomme arabique', allergens = 'gluten,nuts,sesame,milk', health_flags = 'sugar,fat' WHERE slug = 'sellou';
UPDATE food_dish_catalog SET ingredients = 'Thé vert gunpowder, menthe fraîche, sucre', allergens = NULL, health_flags = 'sugar,caffeine' WHERE slug = 'the-menthe';
UPDATE food_dish_catalog SET ingredients = 'Avocat, lait, dattes, sucre, eau de fleur d''oranger', allergens = 'milk', health_flags = 'sugar' WHERE slug = 'jus-avocat';
UPDATE food_dish_catalog SET ingredients = 'Harira, dattes, œufs durs, msemen, baghrir, chebakia, miel, beurre, jus de fruits frais', allergens = 'gluten,eggs,milk,sesame,nuts,celery', health_flags = 'sugar,starch,fat,salt' WHERE slug = 'plateau-ftour';
UPDATE food_dish_catalog SET ingredients = 'Pastilla au poulet, briouates, salades marocaines, pâtisseries aux amandes et au miel', allergens = 'gluten,eggs,milk,nuts,sesame', health_flags = 'sugar,fat,salt,starch' WHERE slug = 'plateau-fete';
UPDATE food_dish_catalog SET ingredients = 'Amandes, sucre, œufs, un peu de farine de blé, zeste de citron, levure, sucre glace, eau de fleur d''oranger', allergens = 'nuts,eggs,gluten', health_flags = 'sugar' WHERE slug = 'ghriba-amandes';
UPDATE food_dish_catalog SET ingredients = 'Farine de blé, sucre, œufs, beurre, amandes, raisins secs, anis, graines de sésame, levure', allergens = 'gluten,eggs,nuts,sesame,milk,sulphites', health_flags = 'sugar' WHERE slug = 'fekkas';
UPDATE food_dish_catalog SET ingredients = 'Feuilles de warqa (farine de blé), pâte d''amande, sucre, beurre, cannelle, eau de fleur d''oranger, miel, œuf', allergens = 'gluten,nuts,milk,eggs', health_flags = 'sugar,fat' WHERE slug = 'mhencha';
UPDATE food_dish_catalog SET ingredients = 'Feuilles de brick (farine de blé), amandes, sucre, beurre, cannelle, eau de fleur d''oranger, miel, graines de sésame, huile de friture', allergens = 'gluten,nuts,milk,sesame', health_flags = 'sugar,fat' WHERE slug = 'briouates-miel';
UPDATE food_dish_catalog SET ingredients = 'Cornes de gazelle, ghriba, briouates au miel, fekkas, makrout (semoule, dattes, miel)', allergens = 'gluten,nuts,eggs,milk,sesame', health_flags = 'sugar,fat' WHERE slug = 'plateau-patisseries';
UPDATE food_dish_catalog SET ingredients = 'Agneau entier, beurre, ail, cumin, sel ; servi avec pain maison (farine de blé)', allergens = 'milk,gluten', health_flags = 'red_meat,fat,salt' WHERE slug = 'mechoui-entier';
UPDATE food_dish_catalog SET ingredients = 'Semoule de blé dur, viande, carottes, navets, courgettes, citrouille, chou, pois chiches, oignon, tomates, smen, épices', allergens = 'gluten,milk', health_flags = 'starch,red_meat' WHERE slug = 'couscous-fete-20';
UPDATE food_dish_catalog SET ingredients = 'Agneau, pruneaux, miel, sucre, cannelle, amandes, graines de sésame, œufs durs, oignon, safran, smen', allergens = 'nuts,sesame,milk,eggs,sulphites', health_flags = 'sugar,red_meat,fat' WHERE slug = 'tajine-fete-20';
UPDATE food_dish_catalog SET ingredients = 'Feuilles de warqa (farine de blé), poulet, œufs, amandes, sucre glace, cannelle, oignons, safran, beurre, eau de fleur d''oranger', allergens = 'gluten,eggs,nuts,milk', health_flags = 'sugar,fat,starch' WHERE slug = 'pastilla-geante';
UPDATE food_dish_catalog SET ingredients = 'Thé à la menthe, sucre, pâtisseries aux amandes et au miel, msemen, baghrir, beurre, miel', allergens = 'gluten,nuts,eggs,milk,sesame', health_flags = 'sugar,caffeine,starch,fat' WHERE slug = 'buffet-the';

-- Plats déjà importés avant cette mise à jour : on recopie la composition du classique du même nom,
-- sans toucher à ce qu'une cuisine a déjà renseigné elle-même.
UPDATE food_dishes d INNER JOIN food_dish_catalog c ON c.name = d.name
SET d.ingredients = c.ingredients, d.allergens = c.allergens, d.health_flags = c.health_flags
WHERE d.ingredients IS NULL AND c.ingredients IS NOT NULL;

-- Commandes
CREATE TABLE IF NOT EXISTS food_orders (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  client_user_id    INT UNSIGNED NOT NULL,
  fulfillment       ENUM('delivery','pickup','event') NOT NULL,
  requested_for     DATETIME NOT NULL COMMENT 'Heure souhaitée (UTC)',
  guests            SMALLINT UNSIGNED NULL COMMENT 'Événement : nombre d''invités',
  occasion          VARCHAR(60) NULL COMMENT 'Mariage, ftour, anniversaire, aqiqa…',
  delivery_address  VARCHAR(255) NULL,
  contact_phone     VARCHAR(30) NOT NULL,
  notes             VARCHAR(500) NULL COMMENT 'Allergies, étage, code d''entrée…',
  subtotal          DECIMAL(10,2) NOT NULL,
  delivery_fee      DECIMAL(10,2) NOT NULL DEFAULT 0,
  total             DECIMAL(10,2) NOT NULL,
  currency          CHAR(3) NOT NULL,
  status            ENUM('pending','accepted','preparing','ready','on_the_way','completed','refused','cancelled') NOT NULL DEFAULT 'pending',
  kitchen_note      VARCHAR(500) NULL,
  status_changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_food_orders_public (public_id),
  KEY idx_food_orders_board (business_id, status, requested_for),
  KEY idx_food_orders_client (client_user_id, created_at),
  CONSTRAINT fk_food_orders_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_food_orders_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_food_orders_total CHECK (total = subtotal + delivery_fee)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lignes de commande : nom et prix figés au moment de la commande
CREATE TABLE IF NOT EXISTS food_order_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    INT UNSIGNED NOT NULL,
  dish_id     INT UNSIGNED NULL,
  dish_name   VARCHAR(120) NOT NULL,
  unit_price  DECIMAL(10,2) NOT NULL,
  quantity    SMALLINT UNSIGNED NOT NULL,
  line_total  DECIMAL(10,2) NOT NULL,
  KEY idx_food_items_order (order_id),
  CONSTRAINT fk_food_items_order FOREIGN KEY (order_id) REFERENCES food_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_food_items_dish FOREIGN KEY (dish_id) REFERENCES food_dishes(id) ON DELETE SET NULL,
  CONSTRAINT chk_food_items_qty CHECK (quantity BETWEEN 1 AND 500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Plat du jour (couscous du vendredi…) et formules complètes (entrée, plat, dessert et thé).
ALTER TABLE food_dishes
  ADD COLUMN IF NOT EXISTS day_of_week TINYINT UNSIGNED NULL COMMENT '1 = lundi … 7 = dimanche : plat du jour',
  ADD COLUMN IF NOT EXISTS is_formula  TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Formule complète';

-- =====================================================================
-- Module 39 — Chef à domicile
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Un chef (entreprise de type private_chef) propose des menus au prix par
-- invité ; le client réserve une date, le chef confirme ou refuse.
-- =====================================================================

-- Profil du chef (une ligne par entreprise)
CREATE TABLE IF NOT EXISTS chef_profiles (
  business_id        INT UNSIGNED PRIMARY KEY,
  headline           VARCHAR(160) NULL COMMENT 'Ex. : Cuisine fassie revisitée, 15 ans en palace',
  bio                TEXT NULL,
  specialties        VARCHAR(255) NULL COMMENT 'Séparées par des virgules',
  cities_served      VARCHAR(255) NULL,
  min_guests         SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  max_guests         SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  travel_fee         DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Frais de déplacement par prestation',
  currency           CHAR(3) NOT NULL DEFAULT 'MAD',
  min_notice_days    TINYINT UNSIGNED NOT NULL DEFAULT 3,
  max_events_per_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_accepting       TINYINT(1) NOT NULL DEFAULT 1,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_chef_profiles_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_chef_profiles_guests CHECK (min_guests >= 1 AND max_guests >= min_guests)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menus proposés
CREATE TABLE IF NOT EXISTS chef_menus (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id          CHAR(36) NOT NULL,
  business_id        INT UNSIGNED NOT NULL,
  title              VARCHAR(120) NOT NULL,
  cuisine            ENUM('moroccan','mediterranean','french','fusion','vegetarian','pastry','other') NOT NULL DEFAULT 'moroccan',
  description        VARCHAR(500) NULL,
  courses            TEXT NOT NULL COMMENT 'Un plat par ligne',
  price_per_guest    DECIMAL(10,2) NOT NULL,
  min_guests         SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  includes_groceries TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Courses comprises',
  includes_service   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Service à table et vaisselle',
  is_active          TINYINT(1) NOT NULL DEFAULT 1,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_chef_menus_public (public_id),
  KEY idx_chef_menus_business (business_id, is_active),
  CONSTRAINT fk_chef_menus_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_chef_menus_price CHECK (price_per_guest > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jours où le chef n'est pas disponible (congés, autre engagement)
-- Options du chef (serveurs, vaisselle, décoration…) et rangement compris dans un menu.
ALTER TABLE chef_profiles
  ADD COLUMN IF NOT EXISTS extras TEXT NULL COMMENT 'Une option par ligne : « Serveur en tenue traditionnelle — 300 MAD »';
-- Régimes acceptés (végétarien, sans gluten, diabétique…) et dégustation avant un grand événement.
ALTER TABLE chef_profiles
  ADD COLUMN IF NOT EXISTS diets   VARCHAR(255) NULL COMMENT 'Régimes acceptés, séparés par des virgules',
  ADD COLUMN IF NOT EXISTS tasting VARCHAR(255) NULL COMMENT 'Dégustation avant un mariage, des fiançailles…';
ALTER TABLE chef_menus
  ADD COLUMN IF NOT EXISTS includes_cleanup TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Rangement et vaisselle après le repas';

CREATE TABLE IF NOT EXISTS chef_unavailable_days (
  business_id INT UNSIGNED NOT NULL,
  day         DATE NOT NULL COMMENT 'Date locale du chef',
  reason      VARCHAR(120) NULL,
  PRIMARY KEY (business_id, day),
  CONSTRAINT fk_chef_days_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réservations
CREATE TABLE IF NOT EXISTS chef_bookings (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  menu_id          INT UNSIGNED NULL,
  menu_title       VARCHAR(120) NOT NULL COMMENT 'Figé au moment de la réservation',
  client_user_id   INT UNSIGNED NOT NULL,
  event_at         DATETIME NOT NULL COMMENT 'Heure du repas (UTC)',
  event_day        DATE NOT NULL COMMENT 'Date locale du chef, pour la limite par jour',
  guests           SMALLINT UNSIGNED NOT NULL,
  occasion         ENUM('dinner','birthday','ftour','wedding','henna','aqiqa','corporate','other') NOT NULL DEFAULT 'dinner',
  address          VARCHAR(255) NOT NULL,
  city             VARCHAR(100) NOT NULL,
  dietary_notes    VARCHAR(500) NULL COMMENT 'Allergies, halal, sans gluten…',
  contact_phone    VARCHAR(30) NOT NULL,
  price_per_guest  DECIMAL(10,2) NOT NULL,
  travel_fee       DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_price      DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  status           ENUM('pending','confirmed','refused','cancelled','completed') NOT NULL DEFAULT 'pending',
  chef_message     VARCHAR(500) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_chef_bookings_public (public_id),
  KEY idx_chef_bookings_day (business_id, event_day, status),
  KEY idx_chef_bookings_client (client_user_id, event_at),
  CONSTRAINT fk_chef_bookings_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_chef_bookings_menu FOREIGN KEY (menu_id) REFERENCES chef_menus(id) ON DELETE SET NULL,
  CONSTRAINT fk_chef_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_chef_bookings_guests CHECK (guests BETWEEN 1 AND 1000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les plats du chef, avec leur photo et leur composition. Les menus (tables)
-- citent ces plats dans leur liste : la photo s'affiche à côté.
CREATE TABLE IF NOT EXISTS chef_dishes (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  business_id   INT UNSIGNED NOT NULL,
  name          VARCHAR(120) NOT NULL,
  composition   VARCHAR(500) NULL,
  photo_path    VARCHAR(255) NULL COMMENT 'Fichier de assets/chef/dishes',
  sort_order    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_chef_dishes_name (business_id, name),
  CONSTRAINT fk_chef_dishes_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 40 — Location d'articles : caftans et tenues, vélos et scooters
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Un article peut exister en plusieurs exemplaires identiques (stock) :
-- on peut louer tant qu'il reste des exemplaires libres sur toute la période.
-- La location se compte en jours (du jour de retrait au jour de retour inclus).
-- =====================================================================

CREATE TABLE IF NOT EXISTS rental_items (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id     CHAR(36) NOT NULL,
  business_id   INT UNSIGNED NOT NULL,
  name          VARCHAR(120) NOT NULL COMMENT 'Ex. : Caftan brodé « Fassi », Vélo de ville, Scooter 125 cm³',
  kind          ENUM('caftan','takchita','djellaba','jabador','jewelry','bike','ebike','scooter','accessory','neggafa','other') NOT NULL,
  description   VARCHAR(500) NULL,
  size          VARCHAR(20) NULL COMMENT 'Taille (38, M…) ou cadre du vélo',
  color         VARCHAR(40) NULL,
  stock         SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Exemplaires identiques',
  daily_price   DECIMAL(10,2) NOT NULL,
  deposit       DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Caution par exemplaire',
  currency      CHAR(3) NOT NULL DEFAULT 'MAD',
  min_days      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  needs_license TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Scooter : permis demandé',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rental_items_public (public_id),
  KEY idx_rental_items_business (business_id, is_active, kind),
  CONSTRAINT fk_rental_items_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_rental_items_values CHECK (daily_price > 0 AND deposit >= 0 AND stock BETWEEN 1 AND 500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Neggafa : la femme qui habille et pare la mariée le jour J (changements de tenues, bijoux, amaria).
ALTER TABLE rental_items
  MODIFY kind ENUM('caftan','takchita','djellaba','jabador','jewelry','bike','ebike','scooter','accessory','neggafa','other') NOT NULL;

-- Tissu et broderie (tenues), autonomie (vélos et scooters électriques),
-- prix à l'heure (sur place) et prix pour 7 jours (appliqué à la réservation).
ALTER TABLE rental_items
  ADD COLUMN IF NOT EXISTS fabric       VARCHAR(150) NULL COMMENT 'Tissu et broderie',
  ADD COLUMN IF NOT EXISTS range_km     SMALLINT UNSIGNED NULL COMMENT 'Autonomie de la batterie (km)',
  ADD COLUMN IF NOT EXISTS hourly_price DECIMAL(10,2) NULL COMMENT 'À l’heure, sur place sans réservation',
  ADD COLUMN IF NOT EXISTS weekly_price DECIMAL(10,2) NULL COMMENT 'Prix pour 7 jours';

-- Ce que la boutique inclut et propose : casque et cadenas, livraison à
-- l'hôtel, essayage, retouches, nettoyage… et les circuits conseillés.
CREATE TABLE IF NOT EXISTS rental_shop_info (
  business_id   INT UNSIGNED NOT NULL PRIMARY KEY,
  included      TEXT NULL COMMENT 'Une ligne par élément inclus',
  services      TEXT NULL COMMENT 'Une ligne par service, « Nom — prix »',
  routes        TEXT NULL COMMENT 'Circuits conseillés, une ligne chacun',
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rental_shop_info_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rental_item_bookings (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id       CHAR(36) NOT NULL,
  business_id     INT UNSIGNED NOT NULL,
  item_id         INT UNSIGNED NOT NULL,
  item_name       VARCHAR(120) NOT NULL COMMENT 'Figé au moment de la réservation',
  client_user_id  INT UNSIGNED NOT NULL,
  quantity        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  start_date      DATE NOT NULL COMMENT 'Jour de retrait (date locale)',
  end_date        DATE NOT NULL COMMENT 'Jour de retour (inclus)',
  days            SMALLINT UNSIGNED NOT NULL,
  unit_price      DECIMAL(10,2) NOT NULL COMMENT 'Prix par jour et par exemplaire',
  total_price     DECIMAL(10,2) NOT NULL,
  deposit_total   DECIMAL(10,2) NOT NULL DEFAULT 0,
  currency        CHAR(3) NOT NULL,
  contact_phone   VARCHAR(30) NOT NULL,
  license_number  VARCHAR(40) NULL,
  notes           VARCHAR(500) NULL COMMENT 'Retouches, occasion, hauteur du cycliste…',
  status          ENUM('pending','confirmed','picked_up','returned','cancelled','refused') NOT NULL DEFAULT 'pending',
  shop_note       VARCHAR(500) NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rental_bookings_public (public_id),
  KEY idx_rental_bookings_item (item_id, status, start_date, end_date),
  KEY idx_rental_bookings_business (business_id, status, start_date),
  KEY idx_rental_bookings_client (client_user_id, start_date),
  CONSTRAINT fk_rental_bookings_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_rental_bookings_item FOREIGN KEY (item_id) REFERENCES rental_items(id),
  CONSTRAINT fk_rental_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_rental_bookings_period CHECK (end_date >= start_date AND quantity >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 41 — Expériences : cours de cuisine marocaine, excursions et guides
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS). MariaDB 10.4+.
-- Une expérience (« Tajine et pain maison », « Nuit au désert ») a des séances
-- datées, chacune avec un nombre de places. La réservation est immédiate tant
-- qu'il reste des places : pas de validation manuelle.
-- Les dates sont stockées en UTC.
-- =====================================================================

CREATE TABLE IF NOT EXISTS experiences (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  title             VARCHAR(120) NOT NULL,
  kind              ENUM('cooking_class','tour','workshop','other') NOT NULL,
  description       VARCHAR(1000) NULL,
  duration_minutes  SMALLINT UNSIGNED NOT NULL COMMENT 'Durée d''une séance (jusqu''à 3 jours pour un circuit)',
  meeting_point     VARCHAR(200) NULL,
  includes          VARCHAR(500) NULL COMMENT 'Une ligne par élément inclus : repas, transport, tablier…',
  languages         VARCHAR(80) NULL COMMENT 'Ex. : Français, Arabe, Anglais',
  price_per_person  DECIMAL(10,2) NOT NULL,
  currency          CHAR(3) NOT NULL DEFAULT 'MAD',
  max_group         SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_experiences_public (public_id),
  KEY idx_experiences_business (business_id, is_active),
  CONSTRAINT fk_experiences_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_experiences_values CHECK (price_per_person > 0 AND max_group BETWEEN 1 AND 200 AND duration_minutes BETWEEN 15 AND 4320)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Programme heure par heure, restaurant partenaire pour le repas, et guide.
ALTER TABLE experiences
  ADD COLUMN IF NOT EXISTS program TEXT NULL COMMENT 'Une étape par ligne : « 09:00 — Départ de l''hôtel »',
  ADD COLUMN IF NOT EXISTS partner_restaurant VARCHAR(200) NULL COMMENT 'Où le repas est servi (restaurant partenaire)',
  ADD COLUMN IF NOT EXISTS guide_info VARCHAR(200) NULL COMMENT 'Le guide : langue, spécialité…',
  ADD COLUMN IF NOT EXISTS level VARCHAR(40) NULL COMMENT 'Cours : Débutant, Tous niveaux, Confirmé…',
  ADD COLUMN IF NOT EXISTS recipes TEXT NULL COMMENT 'Cours : une recette apprise par ligne',
  ADD COLUMN IF NOT EXISTS vegetarian_option TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 : une version végétarienne est possible';

CREATE TABLE IF NOT EXISTS experience_sessions (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id      CHAR(36) NOT NULL,
  experience_id  INT UNSIGNED NOT NULL,
  business_id    INT UNSIGNED NOT NULL,
  starts_at      DATETIME NOT NULL COMMENT 'UTC',
  capacity       SMALLINT UNSIGNED NOT NULL,
  status         ENUM('open','cancelled') NOT NULL DEFAULT 'open',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_experience_sessions_public (public_id),
  UNIQUE KEY uq_experience_sessions_slot (experience_id, starts_at),
  KEY idx_experience_sessions_business (business_id, status, starts_at),
  CONSTRAINT fk_experience_sessions_experience FOREIGN KEY (experience_id) REFERENCES experiences(id) ON DELETE CASCADE,
  CONSTRAINT fk_experience_sessions_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_experience_sessions_capacity CHECK (capacity BETWEEN 1 AND 200)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS experience_bookings (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  session_id        INT UNSIGNED NOT NULL,
  client_user_id    INT UNSIGNED NOT NULL,
  participants      SMALLINT UNSIGNED NOT NULL,
  price_per_person  DECIMAL(10,2) NOT NULL COMMENT 'Figé au moment de la réservation',
  total_price       DECIMAL(10,2) NOT NULL,
  currency          CHAR(3) NOT NULL,
  contact_phone     VARCHAR(30) NOT NULL,
  notes             VARCHAR(500) NULL COMMENT 'Allergies, âge des enfants, hôtel de prise en charge…',
  status            ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  cancelled_by      ENUM('client','business') NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_experience_bookings_public (public_id),
  KEY idx_experience_bookings_session (session_id, status),
  KEY idx_experience_bookings_client (client_user_id, created_at),
  CONSTRAINT fk_experience_bookings_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_experience_bookings_session FOREIGN KEY (session_id) REFERENCES experience_sessions(id),
  CONSTRAINT fk_experience_bookings_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_experience_bookings_values CHECK (participants >= 1 AND total_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 42 — Rendez-vous : hammam et spa, studio photo, chauffeur privé
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS). MariaDB 10.4+.
-- L'entreprise décrit ses prestations (gommage au savon noir, séance photo
-- famille, transfert aéroport…) et ses horaires. Les créneaux sont calculés :
-- un créneau est libre tant que les rendez-vous qui le chevauchent restent
-- moins nombreux que la capacité (cabines, plateaux ou véhicules).
-- Les dates sont stockées en UTC.
-- =====================================================================

CREATE TABLE IF NOT EXISTS appointment_settings (
  business_id        INT UNSIGNED NOT NULL PRIMARY KEY,
  capacity           SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Rendez-vous en parallèle : cabines, plateaux, véhicules',
  slot_step_minutes  SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  opens_at           TIME NOT NULL DEFAULT '09:00:00' COMMENT 'Heure locale',
  closes_at          TIME NOT NULL DEFAULT '20:00:00' COMMENT 'Heure locale ; un rendez-vous doit finir avant',
  closed_days        VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'Jours fermés, 0 = dimanche … 6 = samedi, ex. « 0,5 »',
  min_notice_hours   SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  booking_days_ahead SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  auto_confirm       TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 : le rendez-vous est confirmé sans validation',
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_appointment_settings_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_appointment_settings_values CHECK (capacity BETWEEN 1 AND 50 AND slot_step_minutes BETWEEN 10 AND 240 AND closes_at > opens_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_services (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(36) NOT NULL,
  business_id       INT UNSIGNED NOT NULL,
  name              VARCHAR(120) NOT NULL,
  description       VARCHAR(500) NULL,
  duration_minutes  SMALLINT UNSIGNED NOT NULL,
  price             DECIMAL(10,2) NOT NULL,
  currency          CHAR(3) NOT NULL DEFAULT 'MAD',
  needs_address     TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Chauffeur : adresse de départ et destination demandées',
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_appointment_services_public (public_id),
  KEY idx_appointment_services_business (business_id, is_active),
  CONSTRAINT fk_appointment_services_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
  CONSTRAINT chk_appointment_services_values CHECK (price >= 0 AND duration_minutes BETWEEN 10 AND 720)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ce que comprend chaque prestation, les packs, et pour un studio : photos retouchées et délai.
ALTER TABLE appointment_services
  ADD COLUMN IF NOT EXISTS includes TEXT NULL COMMENT 'Une étape ou un élément par ligne : vapeur, savon noir, gommage…',
  ADD COLUMN IF NOT EXISTS is_pack TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 : forfait (pack mariée, duo, hammam…)',
  ADD COLUMN IF NOT EXISTS photos_count SMALLINT UNSIGNED NULL COMMENT 'Studio : nombre de photos retouchées',
  ADD COLUMN IF NOT EXISTS delivery_days SMALLINT UNSIGNED NULL COMMENT 'Studio : délai de livraison en jours',
  ADD COLUMN IF NOT EXISTS vehicle VARCHAR(150) NULL COMMENT 'Chauffeur : véhicule utilisé pour ce trajet';
-- Hammam : horaires pour les femmes et pour les hommes (texte libre).
ALTER TABLE appointment_settings
  ADD COLUMN IF NOT EXISTS women_hours VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS men_hours VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS languages VARCHAR(120) NULL COMMENT 'Chauffeur : langues parlées par les chauffeurs';

CREATE TABLE IF NOT EXISTS appointments (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id        CHAR(36) NOT NULL,
  business_id      INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NOT NULL,
  client_user_id   INT UNSIGNED NOT NULL,
  starts_at        DATETIME NOT NULL COMMENT 'UTC',
  ends_at          DATETIME NOT NULL COMMENT 'UTC',
  service_name     VARCHAR(120) NOT NULL COMMENT 'Figé au moment de la réservation',
  price            DECIMAL(10,2) NOT NULL,
  currency         CHAR(3) NOT NULL,
  people           TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Personnes ou passagers',
  pickup_address   VARCHAR(200) NULL,
  destination      VARCHAR(200) NULL,
  contact_phone    VARCHAR(30) NOT NULL,
  notes            VARCHAR(500) NULL COMMENT 'Numéro de vol, préférences, bagages…',
  status           ENUM('pending','confirmed','completed','cancelled','refused','no_show') NOT NULL DEFAULT 'pending',
  business_note    VARCHAR(500) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_appointments_public (public_id),
  KEY idx_appointments_business (business_id, status, starts_at),
  KEY idx_appointments_client (client_user_id, starts_at),
  CONSTRAINT fk_appointments_business FOREIGN KEY (business_id) REFERENCES businesses(id),
  CONSTRAINT fk_appointments_service FOREIGN KEY (service_id) REFERENCES appointment_services(id),
  CONSTRAINT fk_appointments_client FOREIGN KEY (client_user_id) REFERENCES users(id),
  CONSTRAINT chk_appointments_period CHECK (ends_at > starts_at AND people BETWEEN 1 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Module 43 — Salles et coworking : formules et équipements
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : resources
-- Modules requis avant celui-ci   : 27-marketplace
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Un espace se réserve à l'heure ou à la journée (resources.pricing_unit).
-- month_price affiche en plus un abonnement au mois, demandé à l'espace.
-- Les équipements (Wi-Fi rapide, imprimante, café et thé…) sont dans
-- amenities / resource_amenities (module 27).
-- =====================================================================

ALTER TABLE resources
  ADD COLUMN IF NOT EXISTS month_price DECIMAL(10,2) NULL COMMENT 'Abonnement au mois, sur demande';

INSERT IGNORE INTO amenities (amenity_key, label_fr, label_en, label_ar, icon) VALUES
  ('wifi_fast',     'Wi-Fi rapide (fibre)',      'Fast Wi-Fi (fiber)',     'واي فاي سريع',     'wifi'),
  ('tea',           'Thé à la menthe offert',    'Free mint tea',          'أتاي بالنعناع',    'coffee'),
  ('lockers',       'Casiers fermés à clé',      'Lockers',                'خزائن',            'key'),
  ('phone_booth',   'Cabine pour les appels',    'Phone booth',            'كابينة للمكالمات', 'phone'),
  ('screen',        'Écran pour présenter',      'Presentation screen',    'شاشة عرض',         'screen'),
  ('whiteboard',    'Tableau blanc',             'Whiteboard',             'سبورة بيضاء',      'board'),
  ('kitchen',       'Coin cuisine',              'Kitchenette',            'مطبخ صغير',        'coffee'),
  ('terrace',       'Terrasse',                  'Terrace',                'تراس',             'sun'),
  ('domiciliation', 'Domiciliation d’entreprise','Business address',       'توطين الشركة',     'building');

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
