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

SET NAMES utf8mb4;
SET time_zone = '+00:00';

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
