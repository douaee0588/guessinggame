-- =====================================================================
-- Module 01 — Nouveaux types d'entreprises (modèles)
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : business_types
-- Modules requis avant celui-ci   : aucun
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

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

