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
