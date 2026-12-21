-- =====================================================================
-- SYNKRA — Démonstration des services (DÉVELOPPEMENT LOCAL UNIQUEMENT)
-- =====================================================================
-- NE JAMAIS charger ce fichier sur un serveur en ligne : les comptes ci-dessous ont
-- un mot de passe connu de tous (SynkraDemo2026).
--
-- À importer APRÈS install.sql, services_extension.sql et demo_data.sql, dans une base
-- de démonstration (phpMyAdmin → Importer, ou : mysql -u root -p synkra < database/demo_services.sql).
-- Ré-exécutable : INSERT IGNORE (ce qui existe déjà n'est pas modifié).
-- Les identifiants 5 à 53 (entreprises et comptes) doivent être libres : base de démonstration seulement.
--
-- Une entreprise approuvée par service, avec ses articles, ses prestations et ses prix de démonstration :
--   voitures, motos, quads et véhicules enfants (Atlas Cars, Casa Prestige Cars), cuisine marocaine,
--   chef à domicile, traiteur, pâtisserie, caftans et tenues, vélos et scooters, cours de cuisine,
--   excursions, hammam et spa, studio photo, chauffeur.
-- Comptes des professionnels : pro<N>@synkra.test (N = numéro de l'entreprise), mot de passe SynkraDemo2026.
-- =====================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';

INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (5, '55555555-5555-4555-8555-555555555555', 'Karim', 'Tazi', 'pro5@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (6, '66666666-6666-4666-8666-666666666666', 'Lalla', 'Fatima', 'pro6@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (7, '77777777-7777-4777-8777-777777777777', 'Chef', 'Amine', 'pro7@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (8, '00000008-0000-4000-8000-000000000008', 'Pro8', 'Test', 'pro8@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (9, '00000009-0000-4000-8000-000000000009', 'Pro9', 'Test', 'pro9@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (10, '00000010-0000-4000-8000-000000000010', 'Pro10', 'Test', 'pro10@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (11, '00000011-0000-4000-8000-000000000011', 'Pro11', 'Test', 'pro11@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (12, '00000012-0000-4000-8000-000000000012', 'Pro12', 'Test', 'pro12@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (13, '00000013-0000-4000-8000-000000000013', 'Pro13', 'Test', 'pro13@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (14, '00000014-0000-4000-8000-000000000014', 'Pro14', 'Test', 'pro14@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (15, '00000015-0000-4000-8000-000000000015', 'Pro15', 'Test', 'pro15@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (16, '00000016-0000-4000-8000-000000000016', 'Pro16', 'Test', 'pro16@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (20, '00000020-0000-4000-8000-000000000020', 'Nadia', 'Benali', 'pro20@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP())
;

INSERT IGNORE INTO user_roles (user_id, role_code) VALUES
(5, 'business_owner'), (6, 'business_owner'), (7, 'business_owner'), (8, 'business_owner'), (9, 'business_owner'), (10, 'business_owner'), (11, 'business_owner'), (12, 'business_owner'), (13, 'business_owner'), (14, 'business_owner'), (15, 'business_owner'), (16, 'business_owner'), (20, 'business_owner')
;
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES
(5, 'enrolled'), (6, 'enrolled'), (7, 'enrolled'), (8, 'enrolled'), (9, 'enrolled'), (10, 'enrolled'), (11, 'enrolled'), (12, 'enrolled'), (13, 'enrolled'), (14, 'enrolled'), (15, 'enrolled'), (16, 'enrolled'), (20, 'enrolled')
;

-- Entreprises : le type est retrouvé par sa clé (type_key), quel que soit son numéro dans votre base.
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 5, 'dddddddd-0005-4ddd-8ddd-dddddddddddd', 5, bt.id, 'Atlas Cars', 'Atlas Cars', 'sarl', 'RC-DEMO-000005',
    NULL, 'MA', 'Marrakech', '', NULL, 'pro5@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 6, 'dddddddd-0006-4ddd-8ddd-dddddddddddd', 6, bt.id, 'Dar Lalla Fatima', 'Dar Lalla Fatima', 'sarl', 'RC-DEMO-000006',
    NULL, 'MA', 'Fès', '', NULL, 'pro6@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='moroccan_kitchen';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 7, 'dddddddd-0007-4ddd-8ddd-dddddddddddd', 7, bt.id, 'Chef Amine — Table d\'hôte', 'Chef Amine — Table d\'hôte', 'sarl', 'RC-DEMO-000007',
    NULL, 'MA', 'Casablanca', '', NULL, 'pro7@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='private_chef';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 8, 'eeeeeeee-0008-4eee-8eee-eeeeeeeeeeee', 8, bt.id, 'Dar Caftan Lalla Salma', 'Dar Caftan Lalla Salma', 'sarl', 'RC-DEMO-000008',
    NULL, 'MA', 'Rabat', '', NULL, 'pro8@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='outfit_rental';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 9, 'eeeeeeee-0009-4eee-8eee-eeeeeeeeeeee', 9, bt.id, 'Médina Bikes', 'Médina Bikes', 'sarl', 'RC-DEMO-000009',
    'Vélos de ville, vélos électriques et scooters pour la corniche, la plage de Quemado et la baie d’Al Hoceima.', 'MA', 'Al Hoceima', '', NULL, 'pro9@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='bike_scooter';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 10, 'eeeeeeee-0010-4eee-8eee-eeeeeeeeeeee', 10, bt.id, 'Atelier Tajine & Épices', 'Atelier Tajine & Épices', 'sarl', 'RC-DEMO-000010',
    NULL, 'MA', 'Marrakech', '', NULL, 'pro10@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='cooking_class';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 11, 'eeeeeeee-0011-4eee-8eee-eeeeeeeeeeee', 11, bt.id, 'Sahara Nomad Tours', 'Sahara Nomad Tours', 'sarl', 'RC-DEMO-000011',
    NULL, 'MA', 'Merzouga', '', NULL, 'pro11@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='desert_tours';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 12, 'eeeeeeee-0012-4eee-8eee-eeeeeeeeeeee', 12, bt.id, 'Hammam Al Andalous', 'Hammam Al Andalous', 'sarl', 'RC-DEMO-000012',
    NULL, 'MA', 'Fès', '', NULL, 'pro12@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='hammam_spa';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 13, 'eeeeeeee-0013-4eee-8eee-eeeeeeeeeeee', 13, bt.id, 'Studio Lumière Casa', 'Studio Lumière Casa', 'sarl', 'RC-DEMO-000013',
    NULL, 'MA', 'Casablanca', '', NULL, 'pro13@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='photo_studio';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 14, 'eeeeeeee-0014-4eee-8eee-eeeeeeeeeeee', 14, bt.id, 'Atlas Chauffeur', 'Atlas Chauffeur', 'sarl', 'RC-DEMO-000014',
    NULL, 'MA', 'Casablanca', '', NULL, 'pro14@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='driver_service';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 15, 'eeeeeeee-0015-4eee-8eee-eeeeeeeeeeee', 15, bt.id, 'Traiteur Al Farah', 'Traiteur Al Farah', 'sarl', 'RC-DEMO-000015',
    NULL, 'MA', 'Casablanca', '', NULL, 'pro15@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='wedding_caterer';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 16, 'eeeeeeee-0016-4eee-8eee-eeeeeeeeeeee', 16, bt.id, 'Pâtisserie Bab Sebta', 'Pâtisserie Bab Sebta', 'sarl', 'RC-DEMO-000016',
    NULL, 'MA', 'Tétouan', '', NULL, 'pro16@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='pastry_orders';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 20, 'dddddddd-0020-4ddd-8ddd-dddddddddddd', 20, bt.id, 'Casa Prestige Cars', 'Casa Prestige Cars', 'sarl', 'RC-DEMO-000020',
    NULL, 'MA', 'Casablanca', '', NULL, 'pro20@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';


-- food_kitchen_settings
INSERT IGNORE INTO food_kitchen_settings (`business_id`, `is_open`, `accepts_delivery`, `accepts_pickup`, `accepts_events`, `currency`, `delivery_fee`, `free_delivery_from`, `min_order_amount`, `prep_minutes`, `event_min_notice_hours`, `event_min_guests`, `delivery_area`, `updated_at`) VALUES (6,1,1,1,1,'MAD',20.00,250.00,80.00,45,48,10,'Fès médina, Ville nouvelle','2026-12-18 16:26:53');
INSERT IGNORE INTO food_kitchen_settings (`business_id`, `is_open`, `accepts_delivery`, `accepts_pickup`, `accepts_events`, `currency`, `delivery_fee`, `free_delivery_from`, `min_order_amount`, `prep_minutes`, `event_min_notice_hours`, `event_min_guests`, `delivery_area`, `updated_at`) VALUES (15,1,1,1,1,'MAD',0.00,NULL,500.00,45,48,10,'Casablanca','2026-12-18 16:26:53');
INSERT IGNORE INTO food_kitchen_settings (`business_id`, `is_open`, `accepts_delivery`, `accepts_pickup`, `accepts_events`, `currency`, `delivery_fee`, `free_delivery_from`, `min_order_amount`, `prep_minutes`, `event_min_notice_hours`, `event_min_guests`, `delivery_area`, `updated_at`) VALUES (16,1,1,1,1,'MAD',25.00,300.00,100.00,45,48,10,'Tétouan','2026-12-18 16:26:53');

-- food_dishes
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (1,'d5fdaf7c-faff-11f1-aaa3-02fc00000001',6,'Harira','Soupe de tomates, lentilles et pois chiches, coriandre et céleri, servie avec dattes et chebakia.','soup',NULL,25.00,1,0,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (2,'d5fdb1a0-faff-11f1-aaa3-02fc00000001',6,'Bissara','Velouté de fèves sèches à l\'huile d\'olive, cumin et paprika.','soup','Nord',20.00,1,0,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (3,'d5fdb2ba-faff-11f1-aaa3-02fc00000001',6,'Salade marocaine','Tomates, concombre, oignon et persil, citron et huile d\'olive.','salad',NULL,25.00,1,0,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (4,'d5fdb334-faff-11f1-aaa3-02fc00000001',6,'Zaalouk','Caviar d\'aubergines fumées à la tomate, à l\'ail et au cumin.','salad',NULL,30.00,2,0,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (5,'d5fdb383-faff-11f1-aaa3-02fc00000001',6,'Taktouka','Poivrons grillés et tomates mijotés aux épices.','salad',NULL,30.00,2,0,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (6,'d5fdb3c6-faff-11f1-aaa3-02fc00000001',6,'Briouates (6 pièces)','Feuilles de brick croustillantes : viande hachée, poulet ou fromage.','starter',NULL,45.00,2,0,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (7,'d5fdb40f-faff-11f1-aaa3-02fc00000001',6,'Tajine de poulet au citron confit','Poulet fermier, citron confit, olives violettes et oignons fondants.','tajine','Fès',95.00,2,0,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (8,'d5fdb453-faff-11f1-aaa3-02fc00000001',6,'Tajine de kefta aux œufs','Boulettes de viande hachée épicée dans une sauce tomate, œufs cassés en fin de cuisson.','tajine',NULL,85.00,2,0,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (9,'d5fdb49c-faff-11f1-aaa3-02fc00000001',6,'Tajine d\'agneau aux pruneaux','Agneau fondant, pruneaux caramélisés, amandes grillées et sésame.','tajine',NULL,140.00,2,0,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (10,'d5fdb4db-faff-11f1-aaa3-02fc00000001',6,'Couscous aux sept légumes','Le couscous du vendredi : semoule roulée à la main, bœuf ou poulet, sept légumes et bouillon parfumé.','couscous',NULL,110.00,2,0,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (11,'d5fdb51c-faff-11f1-aaa3-02fc00000001',6,'Couscous tfaya','Couscous au poulet, oignons caramélisés aux raisins secs et à la cannelle, amandes frites.','couscous',NULL,120.00,2,0,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (12,'d5fdb55a-faff-11f1-aaa3-02fc00000001',6,'Rfissa','Msemen effiloché, poulet beldi, lentilles et bouillon au ras el-hanout et fenugrec.','couscous','Marrakech',130.00,2,12,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (13,'d5fdb598-faff-11f1-aaa3-02fc00000001',6,'Tanjia marrakchia','Jarret de bœuf cuit lentement dans une jarre au cumin, safran et citron confit.','grill','Marrakech',160.00,2,24,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (14,'d5fdb5d6-faff-11f1-aaa3-02fc00000001',6,'Méchoui d\'épaule d\'agneau','Épaule rôtie des heures au four, servie avec cumin et sel. Pour les grandes tablées.','grill',NULL,650.00,6,24,0,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (16,'d5fddb03-faff-11f1-aaa3-02fc00000001',16,'Chebakia (500 g)','Fleurs de pâte au sésame, frites puis enrobées de miel parfumé à la fleur d\'oranger.','pastry',NULL,70.00,4,24,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (17,'d5fddcbe-faff-11f1-aaa3-02fc00000001',16,'Cornes de gazelle (12 pièces)','Pâte fine farcie de pâte d\'amande à la fleur d\'oranger.','pastry',NULL,90.00,6,24,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (18,'d5fddd21-faff-11f1-aaa3-02fc00000001',16,'Sellou (500 g)','Farine grillée, amandes, sésame, anis et miel : le classique de Ramadan.','pastry',NULL,80.00,6,24,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (19,'d5fddd7b-faff-11f1-aaa3-02fc00000001',16,'Ghriba aux amandes (1 kg)','Biscuits craquelés aux amandes, citron et fleur d\'oranger.','pastry',NULL,180.00,10,24,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (20,'d5fdddbc-faff-11f1-aaa3-02fc00000001',16,'Fekkas aux amandes et raisins (1 kg)','Biscuits secs croquants à l\'anis, parfaits avec le thé.','pastry',NULL,120.00,10,24,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (21,'d5fdddf8-faff-11f1-aaa3-02fc00000001',16,'M\'hencha (serpent aux amandes)','Grande spirale de pâte feuilletée farcie d\'amandes, miel et cannelle.','pastry',NULL,220.00,10,48,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (22,'d5fdde37-faff-11f1-aaa3-02fc00000001',16,'Briouates au miel et amandes (24 pièces)','Triangles croustillants à la pâte d\'amande, trempés dans le miel.','pastry',NULL,160.00,8,24,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (23,'d5fdde73-faff-11f1-aaa3-02fc00000001',16,'Plateau de pâtisseries marocaines (1 kg)','Assortiment : cornes de gazelle, ghriba, briouates, fekkas et makrout.','pastry',NULL,250.00,12,48,1,0,1,100,'2026-12-18 16:26:53',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (24,'feeb8077-fb35-11f1-9f71-02fc00000001',6,'Chebakia (500 g)','Gâteau au miel et au sésame.','pastry',NULL,60.00,4,0,1,0,1,90,'2026-12-18 22:54:35',NULL,NULL,NULL);
INSERT IGNORE INTO food_dishes (`id`, `public_id`, `business_id`, `name`, `description`, `category`, `region`, `price`, `serves`, `min_notice_hours`, `is_vegetarian`, `spice_level`, `is_available`, `sort_order`, `created_at`, `ingredients`, `allergens`, `health_flags`) VALUES (25,'feeb8477-fb35-11f1-9f71-02fc00000001',6,'Bakoula','Mauve sautée, olives et citron confit.','salad',NULL,30.00,2,0,1,1,1,5,'2026-12-18 22:54:35',NULL,NULL,NULL);

-- chef_profiles
INSERT IGNORE INTO chef_profiles (`business_id`, `headline`, `bio`, `specialties`, `cities_served`, `min_guests`, `max_guests`, `travel_fee`, `currency`, `min_notice_days`, `max_events_per_day`, `is_accepting`, `updated_at`) VALUES (7,'Cuisine fassie revisitée, 15 ans en palace','Chef formé à Fès et à Paris.','Tajines, pastilla, pâtisserie','Casablanca, Rabat',2,40,200.00,'MAD',3,1,1,'2026-12-18 16:26:53');

-- chef_menus
INSERT IGNORE INTO chef_menus (`id`, `public_id`, `business_id`, `title`, `cuisine`, `description`, `courses`, `price_per_guest`, `min_guests`, `includes_groceries`, `includes_service`, `is_active`, `created_at`) VALUES (1,'d5fe01e7-faff-11f1-aaa3-02fc00000001',7,'Dîner fassi','moroccan','Le grand classique de Fès.','Salades marocaines\nPastilla au pigeon\nTajine d\'agneau aux pruneaux\nOrange à la cannelle',450.00,4,1,1,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO chef_menus (`id`, `public_id`, `business_id`, `title`, `cuisine`, `description`, `courses`, `price_per_guest`, `min_guests`, `includes_groceries`, `includes_service`, `is_active`, `created_at`) VALUES (2,'d5fe03a3-faff-11f1-aaa3-02fc00000001',7,'Ftour royal','moroccan','Pour rompre le jeûne en famille.','Harira, dattes, chebakia\nMsemen et baghrir\nTajine de poulet au citron',320.00,6,1,0,1,'2026-12-18 16:26:53');

-- experiences
INSERT IGNORE INTO experiences (`id`, `public_id`, `business_id`, `title`, `kind`, `description`, `duration_minutes`, `meeting_point`, `includes`, `languages`, `price_per_person`, `currency`, `max_group`, `is_active`, `created_at`) VALUES (1,'d5fe3777-faff-11f1-aaa3-02fc00000001',10,'Tajine et souk aux épices','cooking_class','Courses au souk puis cuisine d\'un tajine.',240,'Place Jemaa el-Fna','Repas\nTablier\nRecettes','Français, Anglais',550.00,'MAD',8,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO experiences (`id`, `public_id`, `business_id`, `title`, `kind`, `description`, `duration_minutes`, `meeting_point`, `includes`, `languages`, `price_per_person`, `currency`, `max_group`, `is_active`, `created_at`) VALUES (2,'d5fe3921-faff-11f1-aaa3-02fc00000001',11,'Nuit au désert de Merzouga','tour','Balade à dromadaire et bivouac sous les étoiles.',1440,'Auberge Kasbah, Merzouga','Dîner\nPetit-déjeuner\nBivouac','Français, Arabe, Anglais',900.00,'MAD',12,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO experiences (`id`, `public_id`, `business_id`, `title`, `kind`, `description`, `duration_minutes`, `meeting_point`, `includes`, `languages`, `price_per_person`, `currency`, `max_group`, `is_active`, `created_at`) VALUES (3,'09d0d74a-fb43-11f1-9f71-02fc00000001',11,'Balade en quad dans les dunes','tour','Une heure de quad dans l’erg Chebbi avec un guide, casque fourni.',60,'Camp Sahara, Merzouga','Quad\nCasque\nGuide','Français, Arabe, Anglais',450.00,'MAD',6,1,'2026-12-19 00:27:57');
INSERT IGNORE INTO experiences (`id`, `public_id`, `business_id`, `title`, `kind`, `description`, `duration_minutes`, `meeting_point`, `includes`, `languages`, `price_per_person`, `currency`, `max_group`, `is_active`, `created_at`) VALUES (4,'09d0dac5-fb43-11f1-9f71-02fc00000001',11,'Dîner romantique sur les dunes','other','Table pour deux entourée de bougies au coucher du soleil, menu marocain.',150,'Camp Sahara, Merzouga','Dîner\nThé','Français, Arabe',700.00,'MAD',2,1,'2026-12-19 00:27:57');
INSERT IGNORE INTO experiences (`id`, `public_id`, `business_id`, `title`, `kind`, `description`, `duration_minutes`, `meeting_point`, `includes`, `languages`, `price_per_person`, `currency`, `max_group`, `is_active`, `created_at`) VALUES (5,'09d0dba4-fb43-11f1-9f71-02fc00000001',11,'Caravane à dromadaire au coucher du soleil','tour','Balade à dromadaire de deux heures jusqu’aux grandes dunes.',120,'Auberge Kasbah, Merzouga','Dromadaire\nThé','Français, Arabe, Anglais',300.00,'MAD',10,1,'2026-12-19 00:27:57');

-- experience_sessions
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (1,'d5fe4e07-faff-11f1-aaa3-02fc00000001',1,10,'2026-12-21 09:00:00',8,'open','2026-12-18 16:26:53');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (2,'d5fe4f8f-faff-11f1-aaa3-02fc00000001',2,11,'2026-12-21 09:00:00',12,'open','2026-12-18 16:26:53');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (3,'d5fe5096-faff-11f1-aaa3-02fc00000001',1,10,'2026-12-23 09:00:00',8,'open','2026-12-18 16:26:53');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (4,'d5fe50f6-faff-11f1-aaa3-02fc00000001',2,11,'2026-12-23 09:00:00',12,'open','2026-12-18 16:26:53');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (5,'d5fe5139-faff-11f1-aaa3-02fc00000001',1,10,'2026-12-26 09:00:00',8,'open','2026-12-18 16:26:53');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (6,'d5fe5172-faff-11f1-aaa3-02fc00000001',2,11,'2026-12-26 09:00:00',12,'open','2026-12-18 16:26:53');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (7,'1a9d5563-fb43-11f1-9f71-02fc00000001',3,11,'2026-12-22 16:00:00',6,'open','2026-12-19 00:28:25');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (8,'1a9d592e-fb43-11f1-9f71-02fc00000001',3,11,'2026-12-24 16:00:00',6,'open','2026-12-19 00:28:25');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (9,'1a9d5a8d-fb43-11f1-9f71-02fc00000001',4,11,'2026-12-23 18:30:00',2,'open','2026-12-19 00:28:25');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (10,'1a9d5afd-fb43-11f1-9f71-02fc00000001',5,11,'2026-12-22 17:00:00',10,'open','2026-12-19 00:28:25');
INSERT IGNORE INTO experience_sessions (`id`, `public_id`, `experience_id`, `business_id`, `starts_at`, `capacity`, `status`, `created_at`) VALUES (11,'1a9d5b43-fb43-11f1-9f71-02fc00000001',5,11,'2026-12-25 17:00:00',10,'open','2026-12-19 00:28:25');

-- appointment_settings
INSERT IGNORE INTO appointment_settings (`business_id`, `capacity`, `slot_step_minutes`, `opens_at`, `closes_at`, `closed_days`, `min_notice_hours`, `booking_days_ahead`, `auto_confirm`, `updated_at`) VALUES (12,3,30,'10:00:00','21:00:00','',2,30,0,'2026-12-18 16:26:53');
INSERT IGNORE INTO appointment_settings (`business_id`, `capacity`, `slot_step_minutes`, `opens_at`, `closes_at`, `closed_days`, `min_notice_hours`, `booking_days_ahead`, `auto_confirm`, `updated_at`) VALUES (13,1,30,'09:00:00','19:00:00','',2,30,0,'2026-12-18 16:26:53');
INSERT IGNORE INTO appointment_settings (`business_id`, `capacity`, `slot_step_minutes`, `opens_at`, `closes_at`, `closed_days`, `min_notice_hours`, `booking_days_ahead`, `auto_confirm`, `updated_at`) VALUES (14,2,30,'06:00:00','23:00:00','',2,30,0,'2026-12-18 16:26:53');

-- appointment_services
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (1,'d5fe752a-faff-11f1-aaa3-02fc00000001',12,'Hammam et gommage au savon noir','Rituel traditionnel au kessa.',60,250.00,'MAD',0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (2,'d5fe76c4-faff-11f1-aaa3-02fc00000001',12,'Massage à l\'argan','Massage relaxant d\'une heure.',60,400.00,'MAD',0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (3,'d5fe778c-faff-11f1-aaa3-02fc00000001',12,'Rituel de la mariée','Hammam, henné et soins.',180,1500.00,'MAD',0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (4,'d5fe77d6-faff-11f1-aaa3-02fc00000001',13,'Séance photo famille','Une heure en studio, 15 photos retouchées.',60,450.00,'MAD',0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (5,'d5fe780a-faff-11f1-aaa3-02fc00000001',14,'Transfert aéroport','Accueil avec pancarte.',90,450.00,'MAD',1,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (6,'bf4d023d-fb3d-11f1-9f71-02fc00000001',12,'Enveloppement au ghassoul','Masque d’argile de l’Atlas à l’eau de rose, corps et cheveux.',45,180.00,'MAD',0,1,'2026-12-18 23:50:04');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (7,'bf4d05f6-fb3d-11f1-9f71-02fc00000001',12,'Soin éclat au nila','Savon noir mêlé de nila, puis gommage doux.',60,220.00,'MAD',0,1,'2026-12-18 23:50:04');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (8,'c7bca78b-fb3f-11f1-9f71-02fc00000001',13,'Séance enfants','Frères, sœurs ou cousins, sur fond coloré. 15 photos retouchées.',60,220.00,'MAD',0,1,'2026-12-19 00:04:37');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (9,'c7bcaab9-fb3f-11f1-9f71-02fc00000001',13,'Portrait professionnel','Pour un CV, LinkedIn ou le site de votre entreprise. 3 photos retouchées.',30,250.00,'MAD',0,1,'2026-12-19 00:04:37');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (10,'c7bcaba8-fb3f-11f1-9f71-02fc00000001',13,'Portrait studio','Lumière travaillée sur fond noir ou gris. 5 photos retouchées.',45,170.00,'MAD',0,1,'2026-12-19 00:04:37');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (11,'c7bcabe7-fb3f-11f1-9f71-02fc00000001',13,'Séance en tenue traditionnelle','Caftan, takchita ou djellaba, dans un décor marocain. 10 photos retouchées.',90,280.00,'MAD',0,1,'2026-12-19 00:04:37');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (12,'c7bcac14-fb3f-11f1-9f71-02fc00000001',13,'Séance nouveau-né','Bébé de moins d’un mois, dans un panier, au calme. 12 photos retouchées.',120,600.00,'MAD',0,1,'2026-12-19 00:04:37');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (13,'c7bcac42-fb3f-11f1-9f71-02fc00000001',13,'Enregistrement podcast ou voix off','Cabine insonorisée, micro et ingénieur du son. Fichier audio monté.',60,190.00,'MAD',0,1,'2026-12-19 00:04:37');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (14,'c7bcac64-fb3f-11f1-9f71-02fc00000001',13,'Album photo imprimé','Choix des photos avec vous et mise en page d’un album de 30 pages.',45,300.00,'MAD',0,1,'2026-12-19 00:04:37');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (15,'2b55cd81-fb44-11f1-9f71-02fc00000001',14,'Chauffeur à l’heure en ville','Berline avec chauffeur pour vos rendez-vous d’affaires.',60,250.00,'MAD',1,1,'2026-12-19 00:36:02');
INSERT IGNORE INTO appointment_services (`id`, `public_id`, `business_id`, `name`, `description`, `duration_minutes`, `price`, `currency`, `needs_address`, `is_active`, `created_at`) VALUES (16,'2b55d2c5-fb44-11f1-9f71-02fc00000001',14,'Van pour groupe ou famille','Jusqu’à 7 personnes avec les bagages.',120,600.00,'MAD',1,1,'2026-12-19 00:36:02');

-- rental_items
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (1,'d5fe23a3-faff-11f1-aaa3-02fc00000001',8,'Caftan brodé « Fassi »','caftan','Velours bordeaux brodé de fil d’or, ceinture assortie.','40','Bordeaux',2,600.00,3000.00,'MAD',1,0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (2,'d5fe25c7-faff-11f1-aaa3-02fc00000001',8,'Takchita émeraude','takchita','Robe ouverte en brocart, traîne, ceinture dorée.','38','Vert émeraude et or',1,1200.00,6000.00,'MAD',1,0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (3,'d5fe26bf-faff-11f1-aaa3-02fc00000001',8,'Parure dorée','jewelry','Couronne, collier, boucles d’oreilles et ceinture.',NULL,'Or et corail',3,250.00,1600.00,'MAD',1,0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (4,'d5fe2717-faff-11f1-aaa3-02fc00000001',9,'Vélo de ville','bike','Vélo de ville avec panier en osier, selle en cuir.','M','Bleu',6,80.00,500.00,'MAD',1,0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (5,'d5fe274f-faff-11f1-aaa3-02fc00000001',9,'Vélo électrique tout terrain','ebike','Pneus larges, porte-bagages, 7 vitesses.','L','Noir',4,180.00,1500.00,'MAD',1,0,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (6,'d5fe2785-faff-11f1-aaa3-02fc00000001',9,'Scooter électrique','scooter','Deux places, dosseret, 45 km/h.',NULL,'Rouge',2,300.00,3000.00,'MAD',1,1,1,'2026-12-18 16:26:53');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (7,'3f961a31-fb3b-11f1-9f71-02fc00000001',8,'Caftan « Nour »','caftan','Satin léger, boutons tissés et ceinture en tissu.','40','Vert d’eau',2,350.00,1600.00,'MAD',1,0,1,'2026-12-18 23:32:11');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (8,'3f96365e-fb3b-11f1-9f71-02fc00000001',8,'Takchita de velours','takchita','Velours vert sapin brodé d’or, traîne et ceinture.','38','Vert sapin',1,600.00,3000.00,'MAD',1,0,1,'2026-12-18 23:32:11');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (9,'3f9636cc-fb3b-11f1-9f71-02fc00000001',8,'Tenue de mariée fassia','takchita','La lebsa fassia : plastron brodé, couronne et voile.','Unique','Vert et or',1,1500.00,8000.00,'MAD',2,0,1,'2026-12-18 23:32:11');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (10,'3f963702-fb3b-11f1-9f71-02fc00000001',8,'Tenue de mariée amazighe','takchita','Robe blanche en dentelle, ceinture brodée, bijoux berbères en argent.','Unique','Blanc et argent',1,1200.00,6000.00,'MAD',2,0,1,'2026-12-18 23:32:11');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (11,'3f96372f-fb3b-11f1-9f71-02fc00000001',8,'Djellaba brodée','djellaba','Crêpe léger, broderie et boutons à l’encolure.','M','Crème',3,150.00,600.00,'MAD',1,0,1,'2026-12-18 23:32:11');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (12,'3f963756-fb3b-11f1-9f71-02fc00000001',8,'Djellaba d’été','djellaba','Toile fluide, capuche, broderie aux manches.','L','Gris bleu',3,120.00,600.00,'MAD',1,0,1,'2026-12-18 23:32:11');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (13,'3f963779-fb3b-11f1-9f71-02fc00000001',8,'Djellaba homme en laine','djellaba','Laine chinée, galon brun, capuche.','L','Gris (homme)',2,150.00,800.00,'MAD',1,0,1,'2026-12-18 23:32:11');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (14,'3f96379a-fb3b-11f1-9f71-02fc00000001',8,'Djellaba homme et jabador','djellaba','Djellaba en laine portée sur un jabador blanc brodé.','XL','Anthracite (homme)',2,200.00,1000.00,'MAD',1,0,1,'2026-12-18 23:32:11');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (15,'ba477c8f-fb3b-11f1-9f71-02fc00000001',8,'Duo de djellabas','djellaba','Une djellaba homme bleu ciel et une djellaba femme vert sapin, assorties.','M et L','Bleu ciel et vert',1,250.00,1000.00,'MAD',1,0,1,'2026-12-18 23:35:37');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (16,'ba478f66-fb3b-11f1-9f71-02fc00000001',8,'Tenue de mariée en velours vert','takchita','Velours vert brodé d’or, ceinture et diadème.','Unique','Vert et or',1,1300.00,7000.00,'MAD',2,0,1,'2026-12-18 23:35:37');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (17,'ba479069-fb3b-11f1-9f71-02fc00000001',8,'Tenue de mariée au voile doré','takchita','Plastron brodé, couronne et voile doré.','Unique','Or',1,1400.00,7000.00,'MAD',2,0,1,'2026-12-18 23:35:37');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (18,'83fe4f62-fb41-11f1-9f71-02fc00000001',9,'Vélo électrique rétro','ebike','Cadre noir, selle marron, phare rond.','M','Noir et marron',2,200.00,1500.00,'MAD',1,0,1,'2026-12-19 00:17:03');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (19,'83fe51b6-fb41-11f1-9f71-02fc00000001',9,'Vélo électrique à grosses roues','ebike','Style moto, double suspension, grande batterie.','L','Noir',2,250.00,2000.00,'MAD',1,0,1,'2026-12-19 00:17:03');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (20,'83fe5218-fb41-11f1-9f71-02fc00000001',9,'Scooter électrique compact','scooter','Léger, une place, idéal pour la médina.',NULL,'Blanc',3,150.00,1500.00,'MAD',1,1,1,'2026-12-19 00:17:03');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (21,'83fe525b-fb41-11f1-9f71-02fc00000001',9,'Scooter électrique deux places','scooter','Selle rouge, grand coffre sous la selle.',NULL,'Blanc et rouge',2,180.00,2000.00,'MAD',1,1,1,'2026-12-19 00:17:03');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (22,'83fe528a-fb41-11f1-9f71-02fc00000001',9,'Casque avec visière','accessory','Visière aimantée, taille réglable.','M/L','Rouge et noir',6,20.00,200.00,'MAD',1,0,1,'2026-12-19 00:17:03');
INSERT IGNORE INTO rental_items (`id`, `public_id`, `business_id`, `name`, `kind`, `description`, `size`, `color`, `stock`, `daily_price`, `deposit`, `currency`, `min_days`, `needs_license`, `is_active`, `created_at`) VALUES (23,'83fe52b7-fb41-11f1-9f71-02fc00000001',9,'Casque irisé','accessory','Casque léger avec visière teintée.','M/L','Bleu',6,20.00,200.00,'MAD',1,0,1,'2026-12-19 00:17:03');

-- car_rental_vehicles
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (1,'d5fd5f19-faff-11f1-aaa3-02fc00000001',5,'Dacia','Logan',2024,NULL,NULL,NULL,NULL,'city','manual','diesel',5,1,'A-1001',0,300.00,3000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:26:53','2026-12-18 16:26:53');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (2,'d5fd62df-faff-11f1-aaa3-02fc00000001',5,'Renault','Clio 5',2025,NULL,NULL,NULL,NULL,'city','automatic','petrol',5,1,'A-1002',0,380.00,4000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:26:53','2026-12-18 16:26:53');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (3,'d5fd6442-faff-11f1-aaa3-02fc00000001',5,'Toyota','Land Cruiser',2023,NULL,NULL,NULL,NULL,'4x4','automatic','diesel',7,1,'A-1003',0,1400.00,15000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:26:53','2026-12-18 16:26:53');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (4,'d5fd64b9-faff-11f1-aaa3-02fc00000001',5,'Hyundai','Tucson',2024,NULL,NULL,NULL,NULL,'suv','automatic','hybrid',5,1,'A-1004',0,750.00,8000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:26:53','2026-12-18 16:26:53');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (5,'bfb362af-fb01-11f1-aaa3-02fc00000001',5,'Dacia','Duster',2025,'dacia-duster','suv','Gris Schiste','#b4afa3','suv','manual','diesel',5,1,'A-1005',0,420.00,5000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:40:35','2026-12-18 16:40:35');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (6,'bfb364a5-fb01-11f1-aaa3-02fc00000001',5,'Ford','Bronco',2024,'ford-bronco','offroad','Hot Pepper Red','#8f3b26','4x4','automatic','petrol',5,1,'A-1006',0,1600.00,20000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:40:35','2026-12-18 16:40:35');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (7,'bfb365a6-fb01-11f1-aaa3-02fc00000001',5,'Toyota','Land Cruiser Prado',2024,'toyota-land-cruiser-prado','offroad','Sand','#9d978b','4x4','automatic','diesel',7,1,'A-1007',0,1500.00,18000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:40:35','2026-12-18 16:40:35');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (8,'bfb3664d-fb01-11f1-aaa3-02fc00000001',5,'Toyota','Yaris Cross',2025,'toyota-yaris-cross','suv','Bronze, toit Noir','#8a5a3c','suv','automatic','hybrid',5,1,'A-1008',0,520.00,6000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:40:35','2026-12-18 16:40:35');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (9,'bfb366cb-fb01-11f1-aaa3-02fc00000001',20,'Land Rover','Range Rover',2025,'land-rover-range-rover','suv','Batumi Gold','#b39a7a','luxury','automatic','diesel',5,1,'C-2001',0,3500.00,40000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 16:40:35','2026-12-18 16:40:35');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (10,'bfb36738-fb01-11f1-aaa3-02fc00000001',20,'Land Rover','Range Rover Evoque',2024,'land-rover-range-rover-evoque','suv','Fuji White','#eeeeeb','luxury','automatic','diesel',5,1,'C-2002',0,1800.00,20000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 16:40:35','2026-12-18 16:40:35');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (11,'bfb367a8-fb01-11f1-aaa3-02fc00000001',20,'Land Rover','Range Rover Evoque',2025,'land-rover-range-rover-evoque','suv','Firenze Red, toit Fuji White','#a5101b','luxury','automatic','diesel',5,1,'C-2003',0,1900.00,20000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 16:40:35','2026-12-18 16:40:35');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (12,'bfb3681b-fb01-11f1-aaa3-02fc00000001',20,'Ford','Bronco',2025,'ford-bronco','offroad','Hot Pepper Red','#8f3b26','4x4','automatic','petrol',5,1,'C-2004',0,1700.00,20000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 16:40:35','2026-12-18 16:40:35');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (13,'12b301b9-fb04-11f1-87ae-02fc00000001',5,'Renault','4L',1978,'renault-4l','hatch','Jaune','#e8b51f','classic','manual','petrol',4,1,'A-1901',0,600.00,5000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 16:57:13','2026-12-18 17:03:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (14,'12b30490-fb04-11f1-87ae-02fc00000001',20,'Cadillac','Eldorado',1972,'cadillac-eldorado','sedan','Blanc','#eeeeec','classic','automatic','petrol',5,1,'C-2901',0,4500.00,30000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 16:57:13','2026-12-18 16:57:13');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (23,'10bc13f0-fb05-11f1-87ae-02fc00000001',5,'Citroën','2CV',1950,'citroen-2cv','hatch','Gris','#7d8085','classic','manual','petrol',4,0,'A-1902',0,700.00,5000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 17:04:19','2026-12-18 17:04:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (24,'10bc17b5-fb05-11f1-87ae-02fc00000001',5,'Citroën','2CV Charleston',1982,'citroen-2cv','hatch','Bordeaux et noir','#7a1f2b','classic','manual','petrol',4,0,'A-1903',0,750.00,5000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 17:04:19','2026-12-18 17:04:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (25,'10bc18ef-fb05-11f1-87ae-02fc00000001',5,'Peugeot','404',1968,'peugeot-404','sedan','Gris','#7d8085','classic','manual','petrol',5,0,'A-1904',0,900.00,8000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 17:04:19','2026-12-18 17:04:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (26,'10bc19ff-fb05-11f1-87ae-02fc00000001',5,'Volkswagen','Coccinelle',1967,'volkswagen-coccinelle','mini','Crème','#e9dfc4','classic','manual','petrol',4,0,'A-1905',0,800.00,6000.00,'MAD',NULL,21,2,'Marrakech','available','2026-12-18 17:04:19','2026-12-18 17:04:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (27,'10bc1a92-fb05-11f1-87ae-02fc00000001',20,'Mercedes-Benz','300 SL « Papillon »',1955,'mercedes-300sl','fastback','Rouge','#a3121c','classic','manual','petrol',2,0,'C-2902',0,9000.00,150000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 17:04:19','2026-12-18 17:04:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (28,'10bc1b0f-fb05-11f1-87ae-02fc00000001',20,'Mercedes-Benz','300 SL « Papillon »',1956,'mercedes-300sl','fastback','Bleu marine','#1f2f55','classic','manual','petrol',2,0,'C-2903',0,9000.00,150000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 17:04:19','2026-12-18 17:04:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (29,'10bc1b77-fb05-11f1-87ae-02fc00000001',20,'Mercedes-Benz','300 SL « Papillon »',1957,'mercedes-300sl','fastback','Gris argent','#b5b7ba','classic','manual','petrol',2,0,'C-2904',0,9500.00,150000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 17:04:19','2026-12-18 17:04:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (30,'10bc1bde-fb05-11f1-87ae-02fc00000001',20,'Peugeot','404 Coupé',1965,'peugeot-404-coupe','sedan','Bleu ciel','#7fb0d6','classic','manual','petrol',4,0,'C-2905',0,1800.00,15000.00,'MAD',NULL,21,2,'Casablanca','available','2026-12-18 17:04:19','2026-12-18 17:04:19');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (31,'28f2b87b-fb06-11f1-87ae-02fc00000001',5,'Yamaha','NMAX 125',2024,'yamaha-nmax-125','scooter','Noir','#16171a','scooter','automatic','petrol',2,0,'M-1',3000,250.00,2000.00,'MAD',150,18,1,'Marrakech','available','2026-12-18 17:12:10','2026-12-18 17:12:10');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (32,'28f2bd93-fb06-11f1-87ae-02fc00000001',5,'Honda','Africa Twin',2023,'honda-africa-twin','motorcycle','Blanc','#f4f4f2','motorcycle','manual','petrol',2,0,'M-2',9000,900.00,8000.00,'MAD',250,21,3,'Marrakech','available','2026-12-18 17:12:10','2026-12-18 17:12:10');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (33,'28f2be6c-fb06-11f1-87ae-02fc00000001',5,'Yamaha','Grizzly 700',2023,'yamaha-grizzly-700','quad','Bleu marine','#1f2f4d','quad','automatic','petrol',2,0,'Q-1',4000,800.00,5000.00,'MAD',100,18,1,'Marrakech','available','2026-12-18 17:12:10','2026-12-18 17:12:10');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (34,'28f2bf03-fb06-11f1-87ae-02fc00000001',5,'Polaris','Sportsman 570',2022,'polaris-sportsman-570','quad','Rouge','#b3202a','quad','automatic','petrol',2,0,'Q-2',6000,700.00,5000.00,'MAD',100,18,1,'Marrakech','available','2026-12-18 17:12:10','2026-12-18 17:12:10');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (35,'7704db1b-fb06-11f1-87ae-02fc00000001',5,'CFMOTO','CFORCE 1000 Touring',2025,'cfmoto-cforce-1000-touring','quad','Noir','#16171a','quad','automatic','petrol',2,0,'Q-3',1000,1200.00,8000.00,'MAD',100,21,2,'Marrakech','available','2026-12-18 17:14:21','2026-12-18 17:14:21');
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES (36,'7704df41-fb06-11f1-87ae-02fc00000001',5,'Kerox','Mini quad enfant',2024,'kerox-mini-quad','quad','Noir','#16171a','kids','automatic','petrol',1,0,'K-1',100,200.00,1000.00,'MAD',20,6,0,'Marrakech','available','2026-12-18 17:14:21','2026-12-18 17:14:21');

-- Les séances d'excursion et de cours sont datées : si la première est passée, on les décale toutes
-- du même nombre de jours (la première tombe demain), en commençant par la plus tardive pour ne jamais
-- créer deux séances à la même heure. Sans effet si elles sont déjà à venir : on peut relancer le fichier.
SET @demo_shift := (SELECT GREATEST(0, DATEDIFF(UTC_DATE(), DATE(MIN(starts_at))) + 1) FROM experience_sessions
    WHERE business_id IN (10, 11) AND status = 'open');
UPDATE experience_sessions SET starts_at = starts_at + INTERVAL COALESCE(@demo_shift, 0) DAY
WHERE business_id IN (10, 11) AND status = 'open' AND COALESCE(@demo_shift, 0) > 0
ORDER BY starts_at DESC;

-- Véhicules complétés avec leur modèle et leur teinte (vraie photo correspondante).
UPDATE car_rental_vehicles SET catalog_key = 'dacia-logan', body_style = 'sedan', color_name = 'Gris Comète', color_hex = '#6f7375'
WHERE public_id = 'd5fd5f19-faff-11f1-aaa3-02fc00000001' AND catalog_key IS NULL;
UPDATE car_rental_vehicles SET catalog_key = 'renault-clio', body_style = 'hatch', color_name = 'Gris Titanium', color_hex = '#5f6366'
WHERE public_id = 'd5fd62df-faff-11f1-aaa3-02fc00000001' AND catalog_key IS NULL;
UPDATE car_rental_vehicles SET catalog_key = 'toyota-land-cruiser-prado', body_style = 'offroad', color_name = 'Heritage Blue', color_hex = '#6d8aa0'
WHERE public_id = 'd5fd6442-faff-11f1-aaa3-02fc00000001' AND catalog_key IS NULL;
UPDATE car_rental_vehicles SET catalog_key = 'hyundai-tucson', body_style = 'suv', color_name = 'Amazon Grey', color_hex = '#5b6064'
WHERE public_id = 'd5fd64b9-faff-11f1-aaa3-02fc00000001' AND catalog_key IS NULL;

-- Véhicules de collection ajoutés (vraies photos, plaques floutées).
INSERT IGNORE INTO car_rental_vehicles (`id`, `public_id`, `business_id`, `brand`, `model`, `model_year`, `catalog_key`, `body_style`, `color_name`, `color_hex`, `category`, `transmission`, `fuel`, `seats`, `has_air_conditioning`, `plate_number`, `mileage_km`, `daily_price`, `deposit_amount`, `currency`, `included_km_per_day`, `min_driver_age`, `min_license_years`, `city`, `status`, `created_at`, `updated_at`) VALUES
  (101,'c1a55100-0101-4000-8000-000000000101',20,'Mercedes-Benz','280 SL Pagode',1968,'mercedes-280sl','sedan','Rouge','#a3121c','classic','automatic','petrol',2,0,'C-2910',0,3500.00,25000.00,'MAD',NULL,25,3,'Casablanca','available',UTC_TIMESTAMP(),UTC_TIMESTAMP()),
  (102,'c1a55100-0102-4000-8000-000000000102',20,'Land Rover','Series III',1978,'land-rover-series-iii','offroad','Bleu gris','#5f8199','classic','manual','diesel',7,0,'C-2911',0,1600.00,12000.00,'MAD',NULL,25,3,'Casablanca','available',UTC_TIMESTAMP(),UTC_TIMESTAMP()),
  (103,'c1a55100-0103-4000-8000-000000000103',5,'Vespa','150 (années 1960)',1962,'vespa-150-classic','scooter','Bleu gris','#5f8199','classic','manual','petrol',2,0,'A-1910',0,350.00,3000.00,'MAD',NULL,21,2,'Marrakech','available',UTC_TIMESTAMP(),UTC_TIMESTAMP()),
  (104,'c1a55100-0104-4000-8000-000000000104',5,'Honda','CB750 Four',1970,'honda-cb750-four','motorcycle','Rouge','#a3121c','classic','manual','petrol',2,0,'A-1911',0,900.00,8000.00,'MAD',NULL,23,3,'Marrakech','available',UTC_TIMESTAMP(),UTC_TIMESTAMP()),
  (105,'c1a55100-0105-4000-8000-000000000105',5,'BMW','R 75/5',1971,'bmw-r-75-5','motorcycle','Noir','#16171a','classic','manual','petrol',2,0,'A-1912',0,850.00,8000.00,'MAD',NULL,23,3,'Marrakech','available',UTC_TIMESTAMP(),UTC_TIMESTAMP());

-- ---------------------------------------------------------------------
-- Deuxièmes entreprises : vélos et scooters (Tétouan), cours de cuisine (Tanger),
-- studio photo (Rabat). Comptes pro21 à pro23@synkra.test (mot de passe SynkraDemo2026).
-- Les articles et prestations reprennent ceux des premières entreprises du même métier.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (21, '00000021-0000-4000-8000-000000000021', 'Yassine', 'El Idrissi', 'pro21@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (22, '00000022-0000-4000-8000-000000000022', 'Samira', 'Bennani', 'pro22@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (23, '00000023-0000-4000-8000-000000000023', 'Omar', 'Alaoui', 'pro23@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (21, 'business_owner'), (22, 'business_owner'), (23, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (21, 'enrolled'), (22, 'enrolled'), (23, 'enrolled');

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 21, 'eeeeeeee-0021-4eee-8eee-eeeeeeeeeeee', 21, bt.id, 'Tétouan Bike & Scoot', 'Tétouan Bike & Scoot', 'sarl', 'RC-DEMO-000021',
    'Vélos et scooters pour la médina blanche, la corniche de Martil et la route de Chefchaouen.', 'MA', 'Tétouan', '', NULL, 'pro21@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='bike_scooter';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 22, 'eeeeeeee-0022-4eee-8eee-eeeeeeeeeeee', 22, bt.id, 'Dar Tanja — Cuisine du Nord', 'Dar Tanja — Cuisine du Nord', 'sarl', 'RC-DEMO-000022',
    'Cours de cuisine dans une maison de la kasbah de Tanger : poissons, pastilla et pains du Nord.', 'MA', 'Tanger', '', NULL, 'pro22@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='cooking_class';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 23, 'eeeeeeee-0023-4eee-8eee-eeeeeeeeeeee', 23, bt.id, 'Studio Agdal Photo', 'Studio Agdal Photo', 'sarl', 'RC-DEMO-000023',
    'Studio photo à Rabat : portraits, familles et photos professionnelles.', 'MA', 'Rabat', '', NULL, 'pro23@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='photo_studio';

-- Vélos et scooters de Tétouan : mêmes modèles que Médina Bikes (entreprise 9).
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at)
SELECT UUID(), 21, ri.name, ri.kind, ri.description, ri.size, ri.color, ri.stock, ri.daily_price, ri.deposit, ri.currency, ri.min_days, ri.needs_license, ri.is_active, UTC_TIMESTAMP()
FROM rental_items ri WHERE ri.business_id=9 AND NOT EXISTS (SELECT 1 FROM rental_items x WHERE x.business_id=21);

-- Cours de cuisine à Tanger : deux ateliers et leurs dates (à partir de demain).
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 22, 'Tajine de poisson et pastilla du Nord', 'cooking_class', 'Marché au poisson du Grand Socco, puis tajine de poisson et pastilla aux fruits de mer.', 240, 'Grand Socco, Tanger', 'Repas\nTablier\nRecettes', 'Français, Anglais, Espagnol', 520.00, 'MAD', 8, 1, UTC_TIMESTAMP()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM experiences x WHERE x.business_id=22);
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 22, 'Pains, msemen et thé à la menthe', 'cooking_class', 'Pétrir le khobz, plier le msemen et servir le thé comme à la maison.', 150, 'Kasbah de Tanger', 'Dégustation\nRecettes', 'Français, Arabe', 320.00, 'MAD', 10, 1, UTC_TIMESTAMP()
FROM DUAL WHERE (SELECT COUNT(*) FROM experiences x WHERE x.business_id=22) = 1;
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at)
SELECT UUID(), e.id, 22, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), IF(e.duration_minutes > 200, '09:00:00', '15:00:00')), e.max_group, 'open', UTC_TIMESTAMP()
FROM experiences e JOIN (SELECT 2 AS n UNION SELECT 4 UNION SELECT 7 UNION SELECT 10) d
WHERE e.business_id=22 AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.business_id=22);

-- Studio photo de Rabat : mêmes séances que Studio Lumière Casa (entreprise 13).
INSERT IGNORE INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, updated_at)
SELECT 23, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, UTC_TIMESTAMP() FROM appointment_settings WHERE business_id=13;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 23, s.name, s.description, s.duration_minutes, s.price, s.currency, s.needs_address, s.is_active, UTC_TIMESTAMP()
FROM appointment_services s WHERE s.business_id=13 AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=23);

-- ---------------------------------------------------------------------
-- Encore d'autres entreprises (24 à 30) pour que chaque service en ait plusieurs :
-- excursions (Chefchaouen), 2 hammams (Marrakech, Casablanca), studio photo (Marrakech),
-- caftans (Fès), cuisine marocaine (Marrakech), pâtisserie (Casablanca).
-- Comptes pro24 à pro30@synkra.test (mot de passe SynkraDemo2026). Leurs offres reprennent
-- celles de la première entreprise du même métier.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (24, '00000024-0000-4000-8000-000000000024', 'Hamza', 'Riffi', 'pro24@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (25, '00000025-0000-4000-8000-000000000025', 'Nadia', 'Tazi', 'pro25@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (26, '00000026-0000-4000-8000-000000000026', 'Leila', 'Berrada', 'pro26@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (27, '00000027-0000-4000-8000-000000000027', 'Karim', 'Fassi', 'pro27@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (28, '00000028-0000-4000-8000-000000000028', 'Houda', 'Sqalli', 'pro28@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (29, '00000029-0000-4000-8000-000000000029', 'Mina', 'Chraibi', 'pro29@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (30, '00000030-0000-4000-8000-000000000030', 'Rachid', 'Lahlou', 'pro30@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (24, 'business_owner'), (25, 'business_owner'), (26, 'business_owner'), (27, 'business_owner'), (28, 'business_owner'), (29, 'business_owner'), (30, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (24, 'enrolled'), (25, 'enrolled'), (26, 'enrolled'), (27, 'enrolled'), (28, 'enrolled'), (29, 'enrolled'), (30, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 24, 'eeeeeeee-0024-4eee-8eee-eeeeeeeeeeee', 24, bt.id, 'Chaouen Rif Aventures', 'Chaouen Rif Aventures', 'sarl', 'RC-DEMO-000024',
    'Guides de Chefchaouen : la médina bleue, les cascades d''Akchour, le Pont de Dieu et les sentiers du Rif.', 'MA', 'Chefchaouen', '', NULL, 'pro24@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='desert_tours';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 25, 'eeeeeeee-0025-4eee-8eee-eeeeeeeeeeee', 25, bt.id, 'Hammam Dar Zitoun', 'Hammam Dar Zitoun', 'sarl', 'RC-DEMO-000025',
    'Hammam traditionnel près de la médina de Marrakech : gommage, argan et ghassoul.', 'MA', 'Marrakech', '', NULL, 'pro25@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='hammam_spa';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 26, 'eeeeeeee-0026-4eee-8eee-eeeeeeeeeeee', 26, bt.id, 'Spa Bahia Casa', 'Spa Bahia Casa', 'sarl', 'RC-DEMO-000026',
    'Spa et hammam à Casablanca, rituels marocains et massages.', 'MA', 'Casablanca', '', NULL, 'pro26@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='hammam_spa';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 27, 'eeeeeeee-0027-4eee-8eee-eeeeeeeeeeee', 27, bt.id, 'Studio Majorelle Photo', 'Studio Majorelle Photo', 'sarl', 'RC-DEMO-000027',
    'Studio photo à Marrakech : portraits, couples et photos de famille.', 'MA', 'Marrakech', '', NULL, 'pro27@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='photo_studio';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 28, 'eeeeeeee-0028-4eee-8eee-eeeeeeeeeeee', 28, bt.id, 'Dar Caftan Fès', 'Dar Caftan Fès', 'sarl', 'RC-DEMO-000028',
    'Caftans, takchitas et tenues de fête à louer à Fès.', 'MA', 'Fès', '', NULL, 'pro28@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='outfit_rental';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 29, 'eeeeeeee-0029-4eee-8eee-eeeeeeeeeeee', 29, bt.id, 'Dar Bahr — Poissons d''Agadir', 'Dar Bahr — Poissons d''Agadir', 'sarl', 'RC-DEMO-000029',
    'Poissons et fruits de mer du port d''Agadir : tajines, grillades et pastilla de la mer.', 'MA', 'Agadir', '', NULL, 'pro29@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='moroccan_kitchen';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 30, 'eeeeeeee-0030-4eee-8eee-eeeeeeeeeeee', 30, bt.id, 'Halwa Fassia', 'Halwa Fassia', 'sarl', 'RC-DEMO-000030',
    'Pâtisserie fassie traditionnelle : cornes de gazelle, makrout, m''hencha et plateaux de mariage.', 'MA', 'Fès', '', NULL, 'pro30@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='pastry_orders';

-- Excursions de Chefchaouen : quatre activités du Rif (pas de désert).
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 24, a.title, 'tour', a.description, a.duration, a.meeting, a.includes, 'Français, Arabe, Espagnol', a.price, 'MAD', a.grp, 1, UTC_TIMESTAMP()
FROM (
  SELECT 'Visite de la médina bleue' AS title, 'Ruelles bleues, place Outa el Hammam, kasbah et coucher de soleil à la mosquée espagnole.' AS description, 180 AS duration, 'Place Outa el Hammam, Chefchaouen' AS meeting, 'Guide\nThé à la menthe' AS includes, 200.00 AS price, 12 AS grp
  UNION ALL SELECT 'Cascades d''Akchour', 'Marche le long de la rivière jusqu''aux cascades, baignade et déjeuner au bord de l''eau.', 420, 'Place Outa el Hammam, Chefchaouen', 'Transport\nGuide\nDéjeuner', 350.00, 10
  UNION ALL SELECT 'Le Pont de Dieu', 'Randonnée dans les gorges d''Akchour jusqu''à l''arche naturelle du Pont de Dieu.', 360, 'Place Outa el Hammam, Chefchaouen', 'Transport\nGuide\nPique-nique', 320.00, 10
  UNION ALL SELECT 'Randonnée dans le Talassemtane', 'Une journée dans la montagne du Rif, entre cèdres, villages et vue sur Chefchaouen.', 480, 'Place Outa el Hammam, Chefchaouen', 'Transport\nGuide\nDéjeuner', 380.00, 8
) a WHERE NOT EXISTS (SELECT 1 FROM experiences x WHERE x.business_id=24);
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at)
SELECT UUID(), e.id, 24, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), IF(e.duration_minutes >= 300, '08:30:00', '16:00:00')), e.max_group, 'open', UTC_TIMESTAMP()
FROM experiences e JOIN (SELECT 3 AS n UNION SELECT 6 UNION SELECT 9) d
WHERE e.business_id=24 AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.business_id=24);
-- Prestations de l'entreprise 25 : reprises de l'entreprise 12.
INSERT IGNORE INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, updated_at)
SELECT 25, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, UTC_TIMESTAMP() FROM appointment_settings WHERE business_id=12;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 25, s.name, s.description, s.duration_minutes, s.price, s.currency, s.needs_address, s.is_active, UTC_TIMESTAMP()
FROM appointment_services s WHERE s.business_id=12 AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=25);
-- Prestations de l'entreprise 26 : reprises de l'entreprise 12.
INSERT IGNORE INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, updated_at)
SELECT 26, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, UTC_TIMESTAMP() FROM appointment_settings WHERE business_id=12;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 26, s.name, s.description, s.duration_minutes, s.price, s.currency, s.needs_address, s.is_active, UTC_TIMESTAMP()
FROM appointment_services s WHERE s.business_id=12 AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=26);
-- Prestations de l'entreprise 27 : reprises de l'entreprise 13.
INSERT IGNORE INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, updated_at)
SELECT 27, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, UTC_TIMESTAMP() FROM appointment_settings WHERE business_id=13;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 27, s.name, s.description, s.duration_minutes, s.price, s.currency, s.needs_address, s.is_active, UTC_TIMESTAMP()
FROM appointment_services s WHERE s.business_id=13 AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=27);
-- Caftans de Fès : style fassi traditionnel, tenues propres à la boutique.
-- Les copies des tenues de Rabat d'une ancienne version sont retirées (sauf si une réservation les utilise).
DELETE ri FROM rental_items ri WHERE ri.business_id=28
  AND ri.name IN ('Caftan brodé « Fassi »','Caftan « Nour »','Takchita émeraude','Takchita de velours','Tenue de mariée fassia','Tenue de mariée amazighe','Tenue de mariée en velours vert','Tenue de mariée au voile doré','Djellaba brodée','Djellaba d’été','Djellaba homme en laine','Djellaba homme et jabador','Duo de djellabas','Parure dorée')
  AND NOT EXISTS (SELECT 1 FROM rental_item_bookings rb WHERE rb.item_id=ri.id);
CREATE TEMPORARY TABLE demo_new_items LIKE rental_items;
INSERT INTO demo_new_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at) VALUES
  (UUID(), 28, 'Lebsa fassia au izar violet', 'takchita', 'La grande tenue de mariée de Fès : plastron doré, couronne, voile de perles et izar brodé violet et or.', 'Unique', 'Violet et or', 1, 1800.00, 9000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Mariée fassia en rouge', 'takchita', 'Lebsa fassia en velours rouge : plastron de médaillons dorés, haute couronne et franges de perles.', 'Unique', 'Rouge et or', 1, 1700.00, 9000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Mariée fassia en vert émeraude', 'takchita', 'Lebsa fassia au plastron vert émeraude, médaillons dorés, couronne sertie et voile de dentelle.', 'Unique', 'Vert émeraude et or', 1, 1700.00, 9000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Lebsa fassia brodée de perles', 'takchita', 'Plastron ivoire couvert de perles et de médaillons, haute couronne dorée et grand manteau rayé or.', 'Unique', 'Ivoire et or', 1, 1800.00, 9000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Takchita en crêpe blanc', 'takchita', 'Crêpe ivoire brodé à la main, boutons tissés, longue traîne et ceinture assortie.', '38', 'Blanc ivoire', 1, 900.00, 4500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Caftan blanc brodé d’or', 'caftan', 'Broderie fassia au fil d’or sur les manches et le devant, ceinture tressée dorée.', '40', 'Blanc et or', 2, 700.00, 3500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Caftan en satin gris perle', 'caftan', 'Satin fluide, galon tissé sur le devant et large ceinture en tissu assortie.', '38', 'Gris perle', 2, 450.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Caftan doré à paillettes', 'caftan', 'Tulle brodé de paillettes, boutons tissés, ceinture mdama et longue traîne.', '40', 'Doré champagne', 1, 800.00, 4000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Ceinture mdama ancienne', 'jewelry', 'Mdama en métal doré ciselé, boucle en rosace ornée de pierres vertes.', NULL, 'Doré rose et vert', 2, 200.00, 1500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Parure taj et mdama émeraude', 'jewelry', 'Couronne (taj) et ceinture assorties, strass et pierres vert émeraude.', NULL, 'Or et émeraude', 2, 300.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP());
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at)
SELECT n.public_id, n.business_id, n.name, n.kind, n.description, n.size, n.color, n.stock, n.daily_price, n.deposit, n.currency, n.min_days, n.needs_license, n.is_active, n.created_at
FROM demo_new_items n WHERE NOT EXISTS (SELECT 1 FROM rental_items x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_items;
-- Cartes de Dar Bahr (Agadir, poissons) et Halwa Fassia (Fès, pâtisserie) : plats propres, photos propres.
INSERT IGNORE INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area, updated_at) VALUES
  (29, 1, 1, 1, 1, 'MAD', 20.00, 300.00, 100.00, 40, 48, 10, 'Agadir, Taghazout', UTC_TIMESTAMP()),
  (30, 1, 1, 1, 1, 'MAD', 25.00, 300.00, 100.00, 45, 48, 10, 'Fès', UTC_TIMESTAMP());
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at) VALUES
  (UUID(), 29, 'Soupe de poisson', 'Bouillon de poissons de roche, moules et pain grillé.', 'soup', 'Agadir', 45.00, 1, 0, 0, 0, 1, 10, UTC_TIMESTAMP()),
  (UUID(), 29, 'Crevettes pil-pil', 'Crevettes sautées à l''ail, au piment et à la coriandre.', 'starter', 'Agadir', 80.00, 1, 0, 0, 0, 1, 20, UTC_TIMESTAMP()),
  (UUID(), 29, 'Calamars frits', 'Anneaux de calamar dorés, citron et persil.', 'starter', 'Agadir', 70.00, 1, 0, 0, 0, 1, 30, UTC_TIMESTAMP()),
  (UUID(), 29, 'Tajine de poisson au citron', 'Poisson blanc, chermoula, tomates cerises, olives et citron.', 'tajine', 'Agadir', 120.00, 2, 0, 0, 0, 1, 40, UTC_TIMESTAMP()),
  (UUID(), 29, 'Marmite de la mer', 'Poissons, gambas, langoustines et moules mijotés aux légumes.', 'tajine', 'Agadir', 180.00, 2, 0, 0, 0, 1, 50, UTC_TIMESTAMP()),
  (UUID(), 29, 'Sardines grillées', 'Sardines du port d''Agadir marinées à la chermoula, grillées au charbon.', 'grill', 'Agadir', 60.00, 1, 0, 0, 0, 1, 60, UTC_TIMESTAMP()),
  (UUID(), 29, 'Pastilla aux fruits de mer', 'Feuilles de brick, crevettes, calamars et vermicelles, gratinées.', 'pastilla', 'Agadir', 150.00, 2, 6, 0, 0, 1, 70, UTC_TIMESTAMP()),
  (UUID(), 29, 'Plateau de fruits de mer', 'Homard, crabe, huîtres, crevettes et bulots pour deux.', 'platter', 'Agadir', 450.00, 2, 24, 0, 0, 1, 80, UTC_TIMESTAMP()),
  (UUID(), 30, 'Cornes de gazelle fassies', 'Pâte d''amande à la fleur d''oranger dans une pâte très fine, à la façon de Fès.', 'pastry', 'Fès', 95.00, 6, 24, 1, 0, 1, 90, UTC_TIMESTAMP()),
  (UUID(), 30, 'Briouates fassies au miel', 'Triangles aux amandes trempés dans le miel et le sésame.', 'pastry', 'Fès', 160.00, 8, 24, 1, 0, 1, 100, UTC_TIMESTAMP()),
  (UUID(), 30, 'Makrout aux dattes', 'Semoule et pâte de dattes, dorés puis passés au miel.', 'pastry', 'Fès', 80.00, 6, 24, 1, 0, 1, 110, UTC_TIMESTAMP()),
  (UUID(), 30, 'Ghriba au sésame', 'Biscuits craquelés au sésame grillé et au miel.', 'pastry', 'Fès', 90.00, 6, 24, 1, 0, 1, 120, UTC_TIMESTAMP()),
  (UUID(), 30, 'Fekkas fassi', 'Biscuits croquants aux amandes et à l''anis, pour le thé.', 'pastry', 'Fès', 120.00, 10, 24, 1, 0, 1, 130, UTC_TIMESTAMP()),
  (UUID(), 30, 'M''hencha fassie', 'Grande spirale aux amandes, cannelle et miel.', 'pastry', 'Fès', 230.00, 10, 48, 1, 0, 1, 140, UTC_TIMESTAMP()),
  (UUID(), 30, 'Plateau de mariage fassi', 'Assortiment de fête : amandes, pistaches et pâte d''amande, présenté sur plateau.', 'pastry', 'Fès', 300.00, 12, 72, 1, 0, 1, 150, UTC_TIMESTAMP());
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at
FROM demo_new_dishes n WHERE NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;

-- ---------------------------------------------------------------------
-- Lila Traiteur (mariages, Marrakech) et Chef Yassir (cuisine du Nord, Tanger) : offres et photos propres.
-- Comptes pro31 et pro32@synkra.test (mot de passe SynkraDemo2026).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (31, '00000031-0000-4000-8000-000000000031', 'Lila', 'Benjelloun', 'pro31@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (32, '00000032-0000-4000-8000-000000000032', 'Yassir', 'Amrani', 'pro32@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (31, 'business_owner'), (32, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (31, 'enrolled'), (32, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 31, 'eeeeeeee-0031-4eee-8eee-eeeeeeeeeeee', 31, bt.id, 'Lila Traiteur', 'Lila Traiteur', 'sarl', 'RC-DEMO-000031',
    'Traiteur de mariage à Marrakech : salle décorée, buffet, méchoui, gâteau et service du thé.', 'MA', 'Marrakech', '', NULL, 'pro31@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='wedding_caterer';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 32, 'eeeeeeee-0032-4eee-8eee-eeeeeeeeeeee', 32, bt.id, 'Chef Yassir — Saveurs du Nord', 'Chef Yassir — Saveurs du Nord', 'sarl', 'RC-DEMO-000032',
    'Chef à domicile à Tanger : bissara, poisson du jour, tajines et salades du Nord.', 'MA', 'Tanger', '', NULL, 'pro32@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='private_chef';
INSERT IGNORE INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area, updated_at) VALUES
  (31, 1, 1, 0, 1, 'MAD', 0.00, NULL, 1000.00, 60, 72, 30, 'Marrakech et environs', UTC_TIMESTAMP());
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at) VALUES
  (UUID(), 31, 'Buffet de mariage', 'Buffet salé et sucré dressé pour vos invités : feuilletés, mini-pizzas, brochettes et fruits.', 'platter', 'Marrakech', 180.00, 1, 72, 0, 0, 1, 10, UTC_TIMESTAMP()),
  (UUID(), 31, 'Méchoui de mariage', 'Épaule d''agneau rôtie, haricots verts et fèves au cumin, pour la table d''honneur.', 'grill', 'Marrakech', 750.00, 6, 48, 0, 0, 1, 20, UTC_TIMESTAMP()),
  (UUID(), 31, 'Pastilla royale au poulet', 'Grande pastilla au poulet, amandes, cannelle et sucre glace.', 'pastilla', 'Marrakech', 320.00, 8, 48, 0, 0, 1, 30, UTC_TIMESTAMP()),
  (UUID(), 31, 'Plateau de fruits de fête', 'Fruits frais de saison découpés et dressés.', 'platter', 'Marrakech', 250.00, 10, 24, 0, 0, 1, 40, UTC_TIMESTAMP()),
  (UUID(), 31, 'Gâteau de mariage', 'Gâteau à étages décoré de fleurs, parfum au choix.', 'pastry', 'Marrakech', 900.00, 40, 120, 0, 0, 1, 50, UTC_TIMESTAMP()),
  (UUID(), 31, 'Service du thé à la marocaine', 'Thé à la menthe servi par un serveur en tenue, théières et plateaux d''argent.', 'drink', 'Marrakech', 15.00, 1, 48, 0, 0, 1, 60, UTC_TIMESTAMP());
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at
FROM demo_new_dishes n WHERE NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;
INSERT IGNORE INTO chef_profiles (business_id, headline, bio, specialties, cities_served, min_guests, max_guests, travel_fee, currency, min_notice_days, max_events_per_day, is_accepting, updated_at) VALUES
  (32, 'La cuisine du Nord, chez vous', 'Chef né à Tanger, poissons du port et recettes de famille.', 'Bissara, poisson au four, tajine de kefta, salades', 'Tanger, Tétouan, Asilah', 2, 30, 150.00, 'MAD', 2, 1, 1, UTC_TIMESTAMP());
CREATE TEMPORARY TABLE demo_new_menus LIKE chef_menus;
INSERT INTO demo_new_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, is_active, created_at) VALUES
  (UUID(), 32, 'Bissara et pain du matin', 'moroccan', 'Le petit-déjeuner du Nord, servi chez vous.', 'Bissara à l''huile d''olive\nPain chaud\nThé à la menthe', 150.00, 4, 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 32, 'Poisson de Tanger au four', 'moroccan', 'Le poisson du jour au four, pommes de terre et chermoula.', 'Salade marocaine\nPoisson au four et pommes de terre\nOranges à la cannelle', 380.00, 4, 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 32, 'Tajine de kefta en famille', 'moroccan', 'Le tajine de kefta aux œufs, comme à la maison.', 'Salade marocaine\nTajine de kefta aux œufs\nFruits de saison', 260.00, 4, 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 32, 'Déjeuner de salades marocaines', 'moroccan', 'Salades cuites et crues, pain maison.', 'Salade marocaine\nZaalouk\nTaktouka\nPain maison', 200.00, 4, 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 32, 'Dîner du Nord', 'moroccan', 'Une belle table pour vos invités, le chef s''occupe de tout.', 'Bissara\nPoisson au four\nTajine de kefta\nPâtisseries', 480.00, 6, 1, 1, 1, UTC_TIMESTAMP());
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, is_active, created_at)
SELECT n.public_id, n.business_id, n.title, n.cuisine, n.description, n.courses, n.price_per_guest, n.min_guests, n.includes_groceries, n.includes_service, n.is_active, n.created_at
FROM demo_new_menus n WHERE NOT EXISTS (SELECT 1 FROM chef_menus x WHERE x.business_id = n.business_id AND x.title = n.title);
DROP TEMPORARY TABLE demo_new_menus;

-- ---------------------------------------------------------------------
-- Dar Mima Cuisine (Marrakech) et Pâtisserie Les Gazelles (Casablanca), en plus des autres.
-- Comptes pro33 et pro34@synkra.test. Dar Mima a sa propre carte (street food), Les Gazelles
-- la sienne (pâtisserie moderne).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (33, '00000033-0000-4000-8000-000000000033', 'Mina', 'Chraibi', 'pro33@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (34, '00000034-0000-4000-8000-000000000034', 'Rachid', 'Lahlou', 'pro34@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (33, 'business_owner'), (34, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (33, 'enrolled'), (34, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 33, 'eeeeeeee-0033-4eee-8eee-eeeeeeeeeeee', 33, bt.id, 'Dar Mima Cuisine', 'Dar Mima Cuisine', 'sarl', 'RC-DEMO-000033',
    'Street food de Marrakech : les plats de la place Jemaa el-Fna, livrés chez vous.', 'MA', 'Marrakech', '', NULL, 'pro33@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='moroccan_kitchen';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 34, 'eeeeeeee-0034-4eee-8eee-eeeeeeeeeeee', 34, bt.id, 'Pâtisserie Les Gazelles', 'Pâtisserie Les Gazelles', 'sarl', 'RC-DEMO-000034',
    'Pâtisserie moderne à Casablanca : cornes de gazelle au chocolat, macarons, mignardises et gâteaux personnalisés.', 'MA', 'Casablanca', '', NULL, 'pro34@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='pastry_orders';
INSERT IGNORE INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area, updated_at)
SELECT 33, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, 'Marrakech médina, Guéliz', UTC_TIMESTAMP() FROM food_kitchen_settings WHERE business_id=6;
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at) VALUES
  (UUID(), 33, 'Brochettes grillées de Jemaa el-Fna', 'Brochettes de bœuf et de kefta au charbon, oignons et cumin.', 'grill', 'Marrakech', 60.00, 1, 0, 0, 0, 1, 10, UTC_TIMESTAMP()),
  (UUID(), 33, 'Maakouda', 'Beignets de pommes de terre au persil et au cumin.', 'starter', 'Marrakech', 25.00, 1, 0, 0, 0, 1, 20, UTC_TIMESTAMP()),
  (UUID(), 33, 'Harcha', 'Galette de semoule dorée à la poêle, beurre et miel.', 'bread', 'Marrakech', 15.00, 1, 0, 0, 0, 1, 30, UTC_TIMESTAMP()),
  (UUID(), 33, 'Msemen farci', 'Msemen plié, farci à la viande hachée et aux oignons.', 'bread', 'Marrakech', 30.00, 1, 0, 0, 0, 1, 40, UTC_TIMESTAMP()),
  (UUID(), 33, 'Babbouche', 'Escargots dans un bouillon aux quatorze épices.', 'soup', 'Marrakech', 20.00, 1, 0, 0, 0, 1, 50, UTC_TIMESTAMP()),
  (UUID(), 33, 'Tanjia de la place', 'Bœuf cuit toute la nuit dans la jarre, au cumin et au citron confit.', 'grill', 'Marrakech', 140.00, 2, 0, 0, 0, 1, 60, UTC_TIMESTAMP()),
  (UUID(), 33, 'Sandwich kefta', 'Pain rond, kefta grillée, tomates et sauce piquante.', 'starter', 'Marrakech', 35.00, 1, 0, 0, 0, 1, 70, UTC_TIMESTAMP()),
  (UUID(), 33, 'Sfenj', 'Beignets marocains tout chauds, au sucre.', 'pastry', 'Marrakech', 15.00, 1, 0, 0, 0, 1, 80, UTC_TIMESTAMP()),
  (UUID(), 33, 'Jus d''orange de la place', 'Oranges pressées minute.', 'drink', 'Marrakech', 15.00, 1, 0, 0, 0, 1, 90, UTC_TIMESTAMP());
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at
FROM demo_new_dishes n WHERE NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;
INSERT IGNORE INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area, updated_at)
SELECT 34, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, 'Casablanca', UTC_TIMESTAMP() FROM food_kitchen_settings WHERE business_id=16;
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at) VALUES
  (UUID(), 34, 'Cornes de gazelle au chocolat', 'Cornes de gazelle trempées dans le chocolat noir et le sésame.', 'pastry', 'Casablanca', 110.00, 6, 24, 1, 0, 1, 10, UTC_TIMESTAMP()),
  (UUID(), 34, 'Tartelettes aux amandes', 'Pâte sablée, crème d''amande et amandes effilées.', 'pastry', 'Casablanca', 90.00, 4, 24, 1, 0, 1, 20, UTC_TIMESTAMP()),
  (UUID(), 34, 'Macarons', 'Assortiment de macarons : framboise, citron, pistache, chocolat.', 'pastry', 'Casablanca', 120.00, 6, 24, 1, 0, 1, 30, UTC_TIMESTAMP()),
  (UUID(), 34, 'Plateau de mignardises', 'Tiramisu, tartelettes au citron, choux, brownies et verrines.', 'pastry', 'Casablanca', 280.00, 10, 48, 1, 0, 1, 40, UTC_TIMESTAMP()),
  (UUID(), 34, 'Mini-gâteau personnalisé', 'Petit gâteau à la crème avec le message de votre choix, en boîte.', 'pastry', 'Casablanca', 150.00, 2, 48, 1, 0, 1, 50, UTC_TIMESTAMP()),
  (UUID(), 34, 'Boîte cadeau de macarons', 'Deux macarons en boîte transparente avec ruban, pour vos invités.', 'pastry', 'Casablanca', 25.00, 1, 72, 1, 0, 1, 60, UTC_TIMESTAMP()),
  (UUID(), 34, 'Plateau de fiançailles', 'Plateau miroir décoré de roses, couteau, pelle et deux verres, livré avec le gâteau des fiançailles.', 'pastry', 'Casablanca', 450.00, 2, 120, 1, 0, 1, 70, UTC_TIMESTAMP());
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at
FROM demo_new_dishes n WHERE NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;

-- ---------------------------------------------------------------------
-- Dar Bahr (29) : son côté sucré et ses boissons. Traiteur Al Farah (15) : sa carte de fête.
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at) VALUES
  (UUID(), 29, 'Salade d''oranges à la cannelle', 'Oranges en rondelles, cannelle, fleur d''oranger et pistaches.', 'pastry', 'Agadir', 30.00, 1, 0, 1, 0, 1, 100, UTC_TIMESTAMP()),
  (UUID(), 29, 'Pastilla au lait', 'Feuilles croustillantes, crème au lait et pistaches.', 'pastry', 'Agadir', 45.00, 1, 0, 1, 0, 1, 101, UTC_TIMESTAMP()),
  (UUID(), 29, 'Glaces maison', 'Boules de glace vanille et fruits rouges, menthe fraîche.', 'pastry', 'Agadir', 35.00, 1, 0, 1, 0, 1, 102, UTC_TIMESTAMP()),
  (UUID(), 29, 'Jus d''orange pressé', 'Oranges pressées minute.', 'drink', 'Agadir', 20.00, 1, 0, 1, 0, 1, 103, UTC_TIMESTAMP()),
  (UUID(), 29, 'Jus d''avocat', 'Avocat, lait et une touche de miel.', 'drink', 'Agadir', 25.00, 1, 0, 1, 0, 1, 104, UTC_TIMESTAMP()),
  (UUID(), 29, 'Limonade à la menthe', 'Citron pressé, menthe fraîche et glace.', 'drink', 'Agadir', 20.00, 1, 0, 1, 0, 1, 105, UTC_TIMESTAMP()),
  (UUID(), 15, 'Poulet m''hamer aux olives', 'Poulet rôti aux épices, olives vertes et citron confit.', 'tajine', 'Casablanca', 260.00, 4, 48, 0, 0, 1, 106, UTC_TIMESTAMP()),
  (UUID(), 15, 'Couscous royal de fête', 'Couscous aux sept légumes, agneau, poulet et merguez.', 'couscous', 'Casablanca', 420.00, 6, 48, 0, 0, 1, 107, UTC_TIMESTAMP()),
  (UUID(), 15, 'Tajine de veau aux pruneaux et amandes', 'Veau fondant, pruneaux caramélisés, amandes et sésame.', 'tajine', 'Casablanca', 380.00, 4, 48, 0, 0, 1, 108, UTC_TIMESTAMP()),
  (UUID(), 15, 'Plateau de briouates salées', 'Cigares, briouates et feuilletés à la viande, au poulet et au fromage.', 'starter', 'Casablanca', 220.00, 10, 48, 0, 0, 1, 109, UTC_TIMESTAMP()),
  (UUID(), 15, 'Plateau de fruits secs', 'Amandes, noix, pistaches, dattes et nougat, présentés pour la fête.', 'pastry', 'Casablanca', 350.00, 20, 48, 1, 0, 1, 110, UTC_TIMESTAMP()),
  (UUID(), 15, 'Jus de fruits pour la fête', 'Jus frais : orange, fraise, mangue et kiwi, en bouteilles.', 'drink', 'Casablanca', 25.00, 1, 24, 1, 0, 1, 111, UTC_TIMESTAMP());
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at
FROM demo_new_dishes n WHERE NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;

-- ---------------------------------------------------------------------
-- Deux nouvelles agences de location : Agadir Sun Drive (4x4, vans, plage) et Tanger Airport Cars (voitures de ville).
-- Comptes pro35 et pro36@synkra.test. Chaque véhicule a sa vraie photo (plaques floutées).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (35, '00000035-0000-4000-8000-000000000035', 'Brahim', 'Ait Ouarab', 'pro35@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (36, '00000036-0000-4000-8000-000000000036', 'Sanaa', 'Tahiri', 'pro36@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (35, 'business_owner'), (36, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (35, 'enrolled'), (36, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 35, 'eeeeeeee-0035-4eee-8eee-eeeeeeeeeeee', 35, bt.id, 'Agadir Sun Drive', 'Agadir Sun Drive', 'sarl', 'RC-DEMO-000035',
    '4x4, pick-up, vans aménagés, minibus, cabriolet et buggy pour la côte, le Souss et le désert.', 'MA', 'Agadir', '', NULL, 'pro35@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 36, 'eeeeeeee-0036-4eee-8eee-eeeeeeeeeeee', 36, bt.id, 'Tanger Airport Cars', 'Tanger Airport Cars', 'sarl', 'RC-DEMO-000036',
    'Voitures de ville et familiales, remises à l’aéroport Ibn Battouta ou en ville.', 'MA', 'Tanger', '', NULL, 'pro36@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 35, 'Nissan', 'Patrol', 2024, 'nissan-patrol', 'offroad', 'Argent', '#b9bbbd', '4x4', 'automatic', 'petrol', 7, 1, 'G-3501', 0, 1400.00, 15000.00, 'MAD', NULL, 25, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Toyota', 'Hilux', 2023, 'toyota-hilux', 'pickup', 'Super White', '#f2f2f0', '4x4', 'manual', 'diesel', 5, 1, 'G-3502', 0, 900.00, 10000.00, 'MAD', NULL, 25, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Isuzu', 'D-Max', 2024, 'isuzu-d-max', 'pickup', 'Gris Obsidienne', '#4a4d50', '4x4', 'manual', 'diesel', 5, 1, 'G-3503', 0, 850.00, 10000.00, 'MAD', NULL, 25, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Fiat', 'Ducato aménagé', 2023, 'fiat-ducato-amenage', 'campervan', 'Gris anthracite', '#55585b', 'van', 'manual', 'diesel', 4, 1, 'G-3504', 0, 1200.00, 15000.00, 'MAD', NULL, 21, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Toyota', 'Proace Verso', 2024, 'toyota-proace-verso', 'minibus', 'Gris', '#5e5c66', 'van', 'manual', 'diesel', 9, 1, 'G-3505', 0, 1000.00, 10000.00, 'MAD', NULL, 21, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Mazda', 'MX-5', 2023, 'mazda-mx-5', 'cabrio', 'Orange Racing', '#d4611f', 'luxury', 'manual', 'petrol', 2, 1, 'G-3506', 0, 1100.00, 12000.00, 'MAD', NULL, 25, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'CFMOTO', 'ZFORCE 1000 Sport (buggy)', 2024, 'cfmoto-zforce-1000', 'quad', 'Noir', '#16171a', 'quad', 'automatic', 'petrol', 4, 1, 'G-3507', 0, 1500.00, 10000.00, 'MAD', NULL, 25, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Peugeot', '208', 2024, 'peugeot-208', 'hatch', 'Noir Perla Nera', '#17181a', 'city', 'manual', 'petrol', 5, 1, 'T-3501', 0, 350.00, 4000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Kia', 'Picanto', 2024, 'kia-picanto', 'mini', 'Adventurous Green', '#7d9089', 'city', 'manual', 'petrol', 4, 1, 'T-3502', 0, 280.00, 3000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Skoda', 'Octavia', 2024, 'skoda-octavia', 'sedan', 'Vert Mamba', '#b7d42a', 'sedan', 'automatic', 'diesel', 5, 1, 'T-3503', 0, 550.00, 6000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Volkswagen', 'Golf', 2022, 'volkswagen-golf', 'hatch', 'Pure White', '#f2f2f0', 'city', 'manual', 'diesel', 5, 1, 'T-3504', 0, 450.00, 5000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Peugeot', '3008', 2025, 'peugeot-3008', 'suv', 'Bleu turquoise', '#137a85', 'suv', 'automatic', 'hybrid', 5, 1, 'T-3505', 0, 700.00, 8000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Fiat', 'Doblo', 2024, 'fiat-doblo', 'mpv', 'Bleu pétrole', '#2c7a90', 'van', 'manual', 'diesel', 7, 1, 'T-3506', 0, 500.00, 5000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Kia', 'Carnival', 2024, 'kia-carnival', 'mpv', 'Clear White', '#f3f3f1', 'van', 'automatic', 'diesel', 8, 1, 'T-3507', 0, 900.00, 10000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Caftans et tenues : quatre nouvelles boutiques, chacune son style et ses photos.
-- Dar Lebsa Tétouan (Nord, andalou), Tadart Rif (Al Hoceima, rifain), Maison Lina Témara (moderne, fiançailles),
-- Dar Amaria Marrakech (luxe, amaria, homme). Comptes pro37 à pro40@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (37, '00000037-0000-4000-8000-000000000037', 'Khadija', 'Bennani', 'pro37@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (38, '00000038-0000-4000-8000-000000000038', 'Fadma', 'Amrani', 'pro38@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (39, '00000039-0000-4000-8000-000000000039', 'Lina', 'Berrada', 'pro39@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (40, '00000040-0000-4000-8000-000000000040', 'Hicham', 'Ouazzani', 'pro40@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (37, 'business_owner'), (38, 'business_owner'), (39, 'business_owner'), (40, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (37, 'enrolled'), (38, 'enrolled'), (39, 'enrolled'), (40, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 37, 'eeeeeeee-0037-4eee-8eee-eeeeeeeeeeee', 37, bt.id, 'Dar Lebsa Tétouan', 'Dar Lebsa Tétouan', 'sarl', 'RC-DEMO-000037',
    'Keswa el kbira, caftans de velours, tenues andalouses, djellabas et babouches d’homme.', 'MA', 'Tétouan', '', NULL, 'pro37@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='outfit_rental';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 38, 'eeeeeeee-0038-4eee-8eee-eeeeeeeeeeee', 38, bt.id, 'Tadart Rif', 'Tadart Rif', 'sarl', 'RC-DEMO-000038',
    'Tenues de mariée rifaines, robes amazighes, bijoux en argent et djellabas du Rif.', 'MA', 'Al Hoceima', '', NULL, 'pro38@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='outfit_rental';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 39, 'eeeeeeee-0039-4eee-8eee-eeeeeeeeeeee', 39, bt.id, 'Maison Lina Témara', 'Maison Lina Témara', 'sarl', 'RC-DEMO-000039',
    'Caftans modernes, fiançailles, robes de mariée, tenues d’enfant, sacs et chaussures de soirée.', 'MA', 'Témara', '', NULL, 'pro39@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='outfit_rental';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 40, 'eeeeeeee-0040-4eee-8eee-eeeeeeeeeeee', 40, bt.id, 'Dar Amaria Marrakech', 'Dar Amaria Marrakech', 'sarl', 'RC-DEMO-000040',
    'Grands caftans de luxe, takchitas de mariée, amaria, jabadors, gandouras et babouches d’homme.', 'MA', 'Marrakech', '', NULL, 'pro40@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='outfit_rental';
CREATE TEMPORARY TABLE demo_new_items LIKE rental_items;
INSERT INTO demo_new_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at) VALUES
  (UUID(), 37, 'Keswa el kbira', 'takchita', 'La tenue de mariée de Tétouan : haute couronne, voile de perles, plastron brodé et foulard rayé.', 'Unique', 'Ivoire et or', 1, 1800.00, 9000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Keswa el kbira lilas', 'takchita', 'Plastron de perles et de pierres de couleur, caftan lilas brodé d’or, foulard rayé.', 'Unique', 'Lilas et or', 1, 1700.00, 9000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Caftan en velours vert brodé d’or', 'caftan', 'Velours vert bouteille couvert de broderie dorée, ceinture assortie.', '40', 'Vert bouteille et or', 1, 800.00, 4000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Caftan en velours violet', 'caftan', 'Velours prune, galon tissé sur le devant et les manches.', '38', 'Prune', 2, 450.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Caftan andalou au gilet brodé', 'caftan', 'Satin vert canard, gilet brodé de perles et de fils d’or, ceinture tressée.', '38', 'Vert canard et or', 1, 700.00, 3500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Caftan bleu au manteau fleuri', 'caftan', 'Robe bleu paon et manteau ouvert à fleurs, ceinture tressée assortie.', '38', 'Bleu paon', 1, 550.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Djellaba homme blanche', 'djellaba', 'Toile légère blanche, capuche, galon vert foncé.', 'L', 'Blanc et vert (homme)', 3, 180.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Djellaba homme rayée turquoise', 'djellaba', 'Rayures turquoise et vert olive, encolure brodée.', 'L', 'Turquoise et vert (homme)', 2, 180.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Djellaba homme en laine beige', 'djellaba', 'Laine chinée, capuche, boutons tissés.', 'XL', 'Beige chiné (homme)', 2, 200.00, 900.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Babouches homme en cuir brun', 'accessory', 'Cuir lisse, bout pointu, semelle cousue.', '42', 'Brun', 4, 50.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 37, 'Babouches en cuir crème', 'accessory', 'Cuir crème, liseré brun, semelle en cuir.', '41', 'Crème', 4, 50.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Mariée rifaine au bendir', 'takchita', 'Robe de dentelle blanche, ceinture tissée rayée, coiffe de pièces d’argent.', 'Unique', 'Blanc et rouge', 1, 1200.00, 6000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Tenue de mariée rifaine rouge et blanche', 'takchita', 'Caftan rouge aux motifs amazighs, jupe blanche, couronne dorée et voile de dentelle.', 'Unique', 'Rouge et blanc', 1, 1400.00, 7000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Mariée amazighe aux colliers de corail', 'takchita', 'Robe blanche, colliers de corail et d’argent, ceinture et coiffe de pièces.', 'Unique', 'Blanc et corail', 1, 1300.00, 6500.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Robe amazighe blanche et foulard rouge', 'caftan', 'Robe brodée blanche, ceinture rayée rouge, foulard et broches en argent.', '38', 'Blanc et rouge', 2, 400.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Voile de mariée en dentelle', 'accessory', 'Grand voile blanc brodé de fils argentés.', NULL, 'Blanc et argent', 2, 150.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Coiffe et voile rifains', 'accessory', 'Coiffe blanche nouée et voile noir, à porter avec la robe amazighe.', NULL, 'Blanc et noir', 3, 80.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Fibules berbères en argent', 'jewelry', 'Paire de fibules triangulaires ciselées, pièces anciennes.', NULL, 'Argent', 2, 150.00, 1200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Collier amazigh en argent et corail', 'jewelry', 'Plaques d’argent ciselées, perles de corail, d’ambre et de turquoise.', NULL, 'Argent et corail', 2, 200.00, 1500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Collier de pièces en argent', 'jewelry', 'Plastron de pièces et de perles turquoise.', NULL, 'Argent et turquoise', 2, 150.00, 1000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Djellaba rifaine en laine noire', 'djellaba', 'Laine noire brodée, avec la sacoche de cuir à franges.', 'L', 'Noir (homme)', 2, 200.00, 900.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Djellaba homme à pompons', 'djellaba', 'Laine noire, galons blancs et pompons verts et rouges.', 'L', 'Noir et vert (homme)', 2, 180.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 38, 'Djellaba à capuche du Rif', 'djellaba', 'Laine épaisse, capuche bordée de vert, pompons de couleur.', 'M', 'Noir (homme)', 2, 160.00, 700.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Caftan vert sauge brodé', 'caftan', 'Crêpe vert sauge, broderie de perles brunes, ceinture tressée.', '40', 'Vert sauge et brun', 2, 500.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Takchita bordeaux en brocart', 'takchita', 'Brocart bordeaux et argent sur une robe dorée, ceinture de perles.', '38', 'Bordeaux et doré', 1, 600.00, 3000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Caftan de fiançailles en tulle mauve', 'caftan', 'Tulle mauve brodé d’or, manches ajourées.', '38', 'Mauve et or', 1, 600.00, 3000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Caftan à basque en dentelle', 'caftan', 'Haut en dentelle à basque, manches en mousseline, jupe crème.', '38', 'Beige rosé', 2, 450.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Takchita vert d’eau', 'takchita', 'Brocart vert d’eau et or, ceinture dorée.', '40', 'Vert d’eau et or', 1, 500.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Caftan bordeaux en mousseline', 'caftan', 'Mousseline bordeaux brodée d’or, ceinture fine.', '38', 'Bordeaux et or', 1, 450.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Caftan noir à ceinture rouge', 'caftan', 'Crêpe noir perlé, revers et ceinture rouges.', '40', 'Noir et rouge', 2, 400.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Takchita beige en organza brodé', 'takchita', 'Satin champagne et organza brodé, ceinture assortie.', '38', 'Beige champagne', 1, 650.00, 3000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Caftan blanc brodé ton sur ton', 'caftan', 'Crêpe blanc brodé de feuillages, ceinture nouée.', '38', 'Blanc', 2, 500.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Robe de mariée en dentelle', 'other', 'Corsage de dentelle, jupe de tulle et longue traîne.', '38', 'Blanc', 1, 1200.00, 6000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Robe de mariée en satin', 'other', 'Satin, épaules dénudées, coupe sirène et traîne.', '38', 'Blanc', 1, 1100.00, 6000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Robe de mariée à cape', 'other', 'Satin ivoire, longue cape et manches de dentelle.', '40', 'Ivoire', 1, 1000.00, 5000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Robe de mariée voilée', 'other', 'Robe et cape ivoire perlées, avec son voile.', '40', 'Ivoire', 1, 1000.00, 5000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Caftans de fillette assortis', 'caftan', 'Deux caftans verts brodés d’or, pour sœurs ou cousines.', '6 et 8 ans', 'Vert et or', 1, 250.00, 1000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Robe de fillette brodée', 'caftan', 'Jupe vert tilleul, haut brodé de motifs de couleur.', '4 ans', 'Vert tilleul', 2, 150.00, 600.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Caftan de fillette en velours', 'caftan', 'Velours prune, manches fleuries.', '6 ans', 'Prune et blanc', 2, 150.00, 600.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Ceinture mdama argentée', 'jewelry', 'Ceinture ajourée, couleur argent, boucle fleurie.', NULL, 'Argent', 3, 100.00, 600.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Bracelet de perles noires', 'jewelry', 'Perles noires et fleur de pierres prune.', NULL, 'Noir et prune', 3, 40.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Pochette rose brodée', 'accessory', 'Pochette rigide couverte de perles roses.', NULL, 'Rose', 2, 60.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Pochette dorée tressée', 'accessory', 'Pochette enveloppe tressée de fils d’or.', NULL, 'Doré', 2, 60.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Minaudière à paillettes', 'accessory', 'Boîte dorée à paillettes et motifs en relief.', NULL, 'Doré', 2, 70.00, 350.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Escarpins à paillettes', 'accessory', 'Paillettes rosées, bride en T dorée.', '38', 'Rose doré', 2, 60.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Sandales bleues à strass', 'accessory', 'Brides fines vernies, strass sur le devant.', '38', 'Bleu roi', 2, 60.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 39, 'Escarpins blancs à perles', 'accessory', 'Satin blanc, nœud de perles, talon doré.', '39', 'Blanc', 2, 60.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Caftan brodé aux perles vertes', 'caftan', 'Crêpe beige brodé d’or, sautoirs de perles vertes et diadème.', '38', 'Beige, or et vert', 1, 1100.00, 5000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Takchita au manteau de velours', 'takchita', 'Robe vert sapin et manteau de velours bordeaux brodé d’or.', '38', 'Bordeaux et vert', 1, 1000.00, 5000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Caftan bleu nuit brodé de cristaux', 'caftan', 'Crêpe bleu nuit couvert de perles et de cristaux.', '38', 'Bleu nuit', 1, 1200.00, 6000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Caftan en brocart bleu et rouge', 'caftan', 'Brocart bleu ciel et or, plastron rouge, ceinture mdama.', '40', 'Bleu ciel et rouge', 1, 900.00, 4500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Takchita de mariée au voile', 'takchita', 'Brocart argent et vert, plastron brodé, voile de tulle et diadème.', '38', 'Argent et vert', 1, 1500.00, 8000.00, 'MAD', 2, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Amaria dorée', 'other', 'Amaria à coupole dorée, portée par quatre porteurs (service compris).', 'Unique', 'Doré et ivoire', 1, 2500.00, 10000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Amaria blanche et argent', 'other', 'Amaria ciselée blanc et argent, porteurs en tenue (service compris).', 'Unique', 'Blanc et argent', 1, 2200.00, 10000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Jabador blanc brodé', 'jabador', 'Tunique et pantalon blancs, broderie ton sur ton.', 'L', 'Blanc (homme)', 3, 250.00, 1000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Jabador vert et or', 'jabador', 'Manteau vert brodé d’or sur tunique et pantalon blancs.', 'L', 'Vert et or (homme)', 2, 350.00, 1500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Jabador crème', 'jabador', 'Tunique longue crème brodée, pantalon assorti.', 'XL', 'Crème (homme)', 2, 280.00, 1200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Jabador en mousseline verte', 'jabador', 'Manteau de mousseline vert sapin sur tunique blanche.', 'L', 'Vert sapin (homme)', 2, 300.00, 1200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Jabador court taupe', 'jabador', 'Tunique courte taupe, galon assorti, à porter sur un pantalon.', 'M', 'Taupe (homme)', 2, 180.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Gandoura blanche brodée', 'djellaba', 'Gandoura femme légère, manches larges brodées.', 'M', 'Blanc', 2, 200.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Gandoura bleu ciel', 'djellaba', 'Gandoura femme en satin, galon doré.', 'M', 'Bleu ciel', 2, 180.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Gandoura homme bleu ciel', 'djellaba', 'Gandoura homme, encolure brodée.', 'L', 'Bleu ciel (homme)', 2, 180.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Gandoura vert menthe', 'djellaba', 'Gandoura femme en lin, boutons tissés.', 'M', 'Vert menthe', 2, 150.00, 600.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Babouches brodées lilas', 'accessory', 'Cuir beige ajouré, bout lilas, pompons de couleur.', '38', 'Beige et lilas', 3, 50.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Babouches homme chocolat', 'accessory', 'Cuir lisse chocolat, bout pointu.', '43', 'Chocolat', 3, 50.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Babouches homme bleu marine', 'accessory', 'Cuir grainé bleu marine.', '42', 'Bleu marine', 3, 50.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Babouches homme blanches surpiquées', 'accessory', 'Cuir blanc, surpiqûres croisées.', '42', 'Blanc', 3, 50.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 40, 'Babouches homme en daim kaki', 'accessory', 'Daim kaki, bordure tressée.', '43', 'Kaki', 3, 50.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 28, 'Caftan en brocart vert et blanc', 'caftan', 'Brocart blanc à feuillages verts, ceinture tissée blanche.', '38', 'Blanc et vert', 1, 700.00, 3500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP());
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at)
SELECT n.public_id, n.business_id, n.name, n.kind, n.description, n.size, n.color, n.stock, n.daily_price, n.deposit, n.currency, n.min_days, n.needs_license, n.is_active, n.created_at
FROM demo_new_items n WHERE NOT EXISTS (SELECT 1 FROM rental_items x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_items;
UPDATE businesses SET description = 'Voitures de ville et familiales, remises à l’aéroport Ibn Battouta ou en ville.' WHERE id = 36 AND description LIKE '%laéroport%';
-- Médina Bikes s'installe à Al Hoceima (ses photos montrent la plage ; Marrakech n'en a pas).
UPDATE businesses SET city = 'Al Hoceima',
    description = 'Vélos de ville, vélos électriques et scooters pour la corniche, la plage de Quemado et la baie d’Al Hoceima.'
WHERE id = 9 AND city = 'Marrakech';
-- ---------------------------------------------------------------------
-- Vélos et scooters : Palmeraie Vélo Marrakech (médina, jardins, palmeraie). Compte pro41@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (41, '00000041-0000-4000-8000-000000000041', 'Yassine', 'Lahlou', 'pro41@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (41, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (41, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 41, 'eeeeeeee-0041-4eee-8eee-eeeeeeeeeeee', 41, bt.id, 'Palmeraie Vélo Marrakech', 'Palmeraie Vélo Marrakech', 'sarl', 'RC-DEMO-000041',
    'Vélos de ville, fat bikes et scooters électriques pour la médina, les jardins de la Ménara et la palmeraie.', 'MA', 'Marrakech', '', NULL, 'pro41@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='bike_scooter';
CREATE TEMPORARY TABLE demo_new_items LIKE rental_items;
INSERT INTO demo_new_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at) VALUES
  (UUID(), 41, 'Vélo de ville bleu canard', 'bike', 'Cadre bas, panier à l’avant, porte-bagages et selle en cuir.', 'M', 'Bleu canard', 4, 80.00, 500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Vélo de ville homme noir', 'bike', 'Cadre haut, 7 vitesses, garde-boue et porte-bagages.', 'L', 'Noir', 4, 80.00, 500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Vélo vintage à panier en osier', 'bike', 'Cadre gris olive, grand panier en osier : pour les jardins de la Ménara.', 'M', 'Gris olive', 3, 90.00, 500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Vélo rose à panier fleuri', 'bike', 'Cadre rose, selle à ressorts, panier garni de roses pour les photos.', 'M', 'Rose', 2, 100.00, 500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Fat bike pour la palmeraie', 'bike', 'Pneus très larges pour les pistes de la palmeraie et de l’Agafay.', 'L', 'Rouge', 3, 150.00, 1000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Vélo électrique compact blanc', 'ebike', 'Petit vélo électrique à selle basse, facile pour la médina.', 'Unique', 'Blanc et gris', 3, 150.00, 1200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Vélo électrique pliant jaune', 'ebike', 'Se plie pour le coffre, pneus larges, batterie amovible.', 'Unique', 'Jaune', 2, 170.00, 1500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Scooter électrique rétro bleu ciel', 'scooter', 'Style vintage, selle en cuir marron, porte-bagages chromé.', NULL, 'Bleu ciel', 2, 250.00, 2500.00, 'MAD', 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Scooter électrique rétro vert et crème', 'scooter', 'Pare-brise, dosseret passager, plancher en damier.', NULL, 'Vert et crème', 2, 250.00, 2500.00, 'MAD', 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Casque enfant rose', 'accessory', 'Casque léger pour enfant, taille réglable.', 'S', 'Rose', 4, 15.00, 150.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP());
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at)
SELECT n.public_id, n.business_id, n.name, n.kind, n.description, n.size, n.color, n.stock, n.daily_price, n.deposit, n.currency, n.min_days, n.needs_license, n.is_active, n.created_at
FROM demo_new_items n WHERE NOT EXISTS (SELECT 1 FROM rental_items x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_items;
-- ---------------------------------------------------------------------
-- Vélos et scooters : Agadir Surf & Ride (plage, surf, front de mer). Compte pro42@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (42, '00000042-0000-4000-8000-000000000042', 'Rachid', 'Idrissi', 'pro42@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (42, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (42, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 42, 'eeeeeeee-0042-4eee-8eee-eeeeeeeeeeee', 42, bt.id, 'Agadir Surf & Ride', 'Agadir Surf & Ride', 'sarl', 'RC-DEMO-000042',
    'Vélos porte-planche, trottinettes de plage, scooters vintage et vélos d’enfant, sur le front de mer d’Agadir.', 'MA', 'Agadir', '', NULL, 'pro42@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='bike_scooter';
CREATE TEMPORARY TABLE demo_new_items LIKE rental_items;
INSERT INTO demo_new_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at) VALUES
  (UUID(), 42, 'Trottinette électrique de plage', 'scooter', 'Grosses roues pour le sable, plateau large : la baie d’Agadir et la plage de Taghazout.', 'Unique', 'Jaune', 4, 200.00, 1500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Vélo avec porte-planche de surf', 'bike', 'Vélo de ville avec support latéral pour une planche de surf, jusqu’à 8 pieds.', 'M', 'Vert kaki', 4, 100.00, 600.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Vélo de plage et planche de surf', 'bike', 'Vélo à pneus crème, porte-planche et planche shortboard comprise.', 'M', 'Kaki et crème', 2, 180.00, 1500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Vélo de plage orange', 'bike', 'Cadre cruiser, guidon large, porte-planche latéral.', 'L', 'Orange', 3, 90.00, 500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Vélo électrique cargo porte-planche', 'ebike', 'Pneus larges, cadre bas, rack latéral pour longboard.', 'Unique', 'Gris argent', 2, 220.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Vélo électrique compact noir', 'ebike', 'Petites roues, cadre bas, idéal pour la promenade du front de mer.', 'Unique', 'Noir', 3, 150.00, 1200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Scooter vintage vert d’eau', 'scooter', 'Scooter classique 125 cm³, selle en cuir fauve.', NULL, 'Vert d’eau', 2, 300.00, 3000.00, 'MAD', 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Scooter vintage bleu ciel', 'scooter', 'Scooter classique 125 cm³, porte-bagages arrière.', NULL, 'Bleu ciel', 2, 300.00, 3000.00, 'MAD', 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Scooter 125 crème', 'scooter', 'Selle marron, pare-brise, roue de secours.', NULL, 'Crème', 2, 320.00, 3000.00, 'MAD', 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Vélo enfant rouge', 'bike', 'Roues de 16 pouces, carter de chaîne, pour les 5 à 7 ans.', '16 pouces', 'Rouge', 3, 50.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Vélo enfant violet à roulettes', 'bike', 'Roues de 12 pouces, roulettes, panier et porte-gourde.', '12 pouces', 'Violet', 3, 50.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Vélo enfant rose à panier', 'bike', 'Roues de 12 pouces, roulettes, panier blanc et sonnette.', '12 pouces', 'Rose', 3, 50.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Siège enfant', 'accessory', 'Siège avant à harnais, pour les enfants de 2 à 5 ans.', NULL, 'Noir', 4, 20.00, 150.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP());
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at)
SELECT n.public_id, n.business_id, n.name, n.kind, n.description, n.size, n.color, n.stock, n.daily_price, n.deposit, n.currency, n.min_days, n.needs_license, n.is_active, n.created_at
FROM demo_new_items n WHERE NOT EXISTS (SELECT 1 FROM rental_items x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_items;
-- ---------------------------------------------------------------------
-- Tétouan Bike & Scoot (21) : ses propres vélos et photos, à la place des copies de Médina Bikes
-- (les copies d'une ancienne version sont retirées, sauf si une réservation les utilise).
-- ---------------------------------------------------------------------
DELETE ri FROM rental_items ri WHERE ri.business_id=21
  AND ri.name IN ('Vélo de ville','Vélo électrique tout terrain','Vélo électrique rétro','Vélo électrique à grosses roues','Scooter électrique','Scooter électrique compact','Scooter électrique deux places','Casque avec visière','Casque irisé')
  AND NOT EXISTS (SELECT 1 FROM rental_item_bookings rb WHERE rb.item_id=ri.id);
CREATE TEMPORARY TABLE demo_new_items LIKE rental_items;
INSERT INTO demo_new_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at) VALUES
  (UUID(), 21, 'Vélo de ville bleu ciel à panier', 'bike', 'Cadre bas, 6 vitesses, panier avant et porte-bagages : la médina blanche et la corniche de Martil.', 'M', 'Bleu ciel', 4, 80.00, 500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Vélo de ville anthracite à panier', 'bike', 'Cadre bas, pneus crème, selle en cuir et panier en métal.', 'M', 'Gris anthracite', 4, 80.00, 500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'VTT junior vert sauge', 'bike', 'Roues de 24 pouces, fourche suspendue, 7 vitesses, pour les 9 à 12 ans.', '24 pouces', 'Vert sauge', 2, 70.00, 400.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'VTT tout-suspendu noir', 'bike', 'Double suspension pour les pistes du Rif et la route de Chefchaouen.', 'L', 'Noir mat', 2, 180.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Vélo électrique de ville bleu', 'ebike', 'Cadre bas, batterie sous le porte-bagages, selle en cuir fauve.', 'M', 'Bleu nuit', 3, 160.00, 1500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Vélo électrique cadre bas crème', 'ebike', 'Moteur central, batterie intégrée, porte-bagages.', 'M', 'Crème', 2, 180.00, 1800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Vélo électrique vert sauge', 'ebike', 'Moteur central, cadre bas, garde-boue et porte-bagages.', 'M', 'Vert sauge', 2, 180.00, 1800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Fat bike électrique à dosseret', 'ebike', 'Gros pneus, selle passager à dosseret, pour la plage de Martil.', 'Unique', 'Noir et vert', 2, 200.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'VTT électrique orange', 'ebike', 'VTT tout-suspendu à assistance, pour monter les côtes du Rif sans effort.', 'L', 'Orange', 2, 250.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Scooter rétro rouge', 'scooter', 'Scooter classique 125 cm³, selle noire, pour la ville et la corniche.', NULL, 'Rouge', 2, 280.00, 3000.00, 'MAD', 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Scooter 125 bleu métallisé', 'scooter', 'Selle beige, jantes alu, coffre sous la selle.', NULL, 'Bleu métallisé', 2, 300.00, 3000.00, 'MAD', 1, 1, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Trottinette électrique bleue', 'scooter', 'Pliable, 25 km/h, pour se déplacer en ville.', NULL, 'Bleu ciel', 4, 100.00, 800.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Casque jet noir mat', 'accessory', 'Casque de scooter à écran rétractable.', 'M/L', 'Noir mat', 4, 25.00, 250.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Casque vélo à visière rose poudré', 'accessory', 'Casque ventilé à visière transparente.', 'M', 'Rose poudré', 4, 20.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Casque bol marron', 'accessory', 'Casque urbain léger, sangle en cuir.', 'S/M', 'Marron', 3, 20.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Casque urbain kaki à visière', 'accessory', 'Casque à visière relevable et protège-oreilles.', 'M', 'Kaki', 3, 25.00, 250.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Panier arrière en filet', 'accessory', 'Grand panier tressé avec fond en bois, se fixe au porte-bagages.', NULL, 'Noir', 3, 15.00, 100.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Panier avant à plateau en bambou', 'accessory', 'Panier en métal avec plateau en bambou, pour les courses au souk.', NULL, 'Noir et bambou', 3, 15.00, 100.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Panier avant noir', 'accessory', 'Panier en plastique ajouré, avec antivol à câble fourni.', NULL, 'Noir', 4, 10.00, 80.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP());
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at)
SELECT n.public_id, n.business_id, n.name, n.kind, n.description, n.size, n.color, n.stock, n.daily_price, n.deposit, n.currency, n.min_days, n.needs_license, n.is_active, n.created_at
FROM demo_new_items n WHERE NOT EXISTS (SELECT 1 FROM rental_items x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_items;
-- Tétouan Bike & Scoot : deux casques de VTT.
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at)
SELECT UUID(), 21, n.name, 'accessory', n.description, 'M/L', n.color, 4, 20.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()
FROM (SELECT 'Casque VTT noir mat' AS name, 'Casque de VTT à visière, bien ventilé, pour les pistes du Rif.' AS description, 'Noir mat' AS color
      UNION ALL SELECT 'Casque VTT turquoise', 'Casque de VTT à visière, réglage à molette.', 'Turquoise') n
WHERE NOT EXISTS (SELECT 1 FROM rental_items x WHERE x.business_id = 21 AND x.name = n.name);
-- ---------------------------------------------------------------------
-- Excursions : Marrakech Atlas Découvertes (montgolfière, Agafay, palmeraie, Ourika, Ouzoud, Majorelle).
-- Compte pro43@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (43, '00000043-0000-4000-8000-000000000043', 'Omar', 'Benjelloun', 'pro43@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (43, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (43, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 43, 'eeeeeeee-0043-4eee-8eee-eeeeeeeeeeee', 43, bt.id, 'Marrakech Atlas Découvertes', 'Marrakech Atlas Découvertes', 'sarl', 'RC-DEMO-000043',
    'Montgolfière au lever du soleil, désert d''Agafay, quad dans la palmeraie, vallée de l''Ourika, cascades d''Ouzoud et jardin Majorelle.', 'MA', 'Marrakech', '', NULL, 'pro43@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='desert_tours';
CREATE TEMPORARY TABLE demo_new_tours (title VARCHAR(150), description VARCHAR(500), duration INT, meeting VARCHAR(150), includes VARCHAR(255), price DECIMAL(10,2), grp INT, starts TIME) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
INSERT INTO demo_new_tours VALUES
  ('Vol en montgolfière au lever du soleil', 'Une heure dans le ciel au-dessus des villages et de l''Atlas, puis petit-déjeuner berbère sous la tente.', 240, 'Prise en charge à votre hôtel, Marrakech', 'Transport\nVol d''une heure\nPetit-déjeuner\nCertificat de vol', 2200.00, 16, '05:30:00'),
  ('Désert d''Agafay à dos de dromadaire', 'Balade en caravane dans les dunes de pierre d''Agafay jusqu''au coucher du soleil, thé à la menthe au camp.', 240, 'Prise en charge à votre hôtel, Marrakech', 'Transport\nDromadaire et guide\nThé et pâtisseries', 450.00, 12, '15:30:00'),
  ('Quad dans la palmeraie', 'Deux heures de quad sur les pistes de la palmeraie, avec une pause thé chez l''habitant.', 120, 'Palmeraie de Marrakech', 'Quad et casque\nGuide\nThé à la menthe', 550.00, 8, '10:00:00'),
  ('Vallée de l''Ourika', 'Les villages berbères de l''Atlas, la rivière et ses terrasses, et la marche jusqu''aux cascades de Setti Fatma.', 480, 'Prise en charge à votre hôtel, Marrakech', 'Transport\nGuide\nDéjeuner au bord de la rivière', 350.00, 14, '08:30:00'),
  ('Cascades d''Ouzoud', 'Les plus hautes cascades du Maroc, la descente jusqu''au bassin et la traversée en barque.', 600, 'Prise en charge à votre hôtel, Marrakech', 'Transport\nGuide\nTraversée en barque', 400.00, 14, '08:00:00'),
  ('Jardin Majorelle et médina', 'Le jardin bleu de Majorelle, puis les souks, la place Jemaa el-Fna et un thé sur une terrasse.', 180, 'Entrée du jardin Majorelle, Marrakech', 'Guide\nEntrée du jardin\nThé à la menthe', 250.00, 12, '09:30:00');
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 43, t.title, 'tour', t.description, t.duration, t.meeting, t.includes, 'Français, Arabe, Anglais', t.price, 'MAD', t.grp, 1, UTC_TIMESTAMP()
FROM demo_new_tours t WHERE NOT EXISTS (SELECT 1 FROM experiences x WHERE x.business_id = 43 AND x.title = t.title);
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at)
SELECT UUID(), e.id, 43, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), t.starts), e.max_group, 'open', UTC_TIMESTAMP()
FROM experiences e JOIN demo_new_tours t ON t.title = e.title JOIN (SELECT 2 AS n UNION SELECT 4 UNION SELECT 7) d
WHERE e.business_id = 43 AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
DROP TEMPORARY TABLE demo_new_tours;
-- ---------------------------------------------------------------------
-- Excursions : Souss Océan Excursions, Agadir (Paradise Valley, surf, dromadaires, souk, kasbah).
-- Compte pro44@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (44, '00000044-0000-4000-8000-000000000044', 'Said', 'Amzil', 'pro44@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (44, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (44, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 44, 'eeeeeeee-0044-4eee-8eee-eeeeeeeeeeee', 44, bt.id, 'Souss Océan Excursions', 'Souss Océan Excursions', 'sarl', 'RC-DEMO-000044',
    'Paradise Valley, surf à Taghazout, dromadaires sur la plage, souk El Had et kasbah d''Agadir Oufella.', 'MA', 'Agadir', '', NULL, 'pro44@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='desert_tours';
CREATE TEMPORARY TABLE demo_new_tours (title VARCHAR(150), description VARCHAR(500), duration INT, meeting VARCHAR(150), includes VARCHAR(255), price DECIMAL(10,2), grp INT, starts TIME) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
INSERT INTO demo_new_tours VALUES
  ('Paradise Valley', 'Les piscines naturelles turquoise de l''Atlas, baignade et plongeons entre les palmiers et les falaises.', 360, 'Prise en charge à votre hôtel, Agadir', 'Transport\nGuide\nDéjeuner', 300.00, 14, '09:00:00'),
  ('Cours de surf à Taghazout', 'Deux heures de cours avec un moniteur sur les plages de Taghazout, pour débutants ou confirmés.', 180, 'Plage de Taghazout', 'Planche et combinaison\nMoniteur\nTransport depuis Agadir', 400.00, 8, '10:00:00'),
  ('Dromadaires sur la plage', 'Une balade à dos de dromadaire au bord de l''océan, au coucher du soleil.', 90, 'Plage d''Agadir, côté Anza', 'Dromadaire et guide\nThé à la menthe', 200.00, 10, '17:30:00'),
  ('Souk El Had', 'Le plus grand souk d''Agadir : épices, poteries, argan et artisanat berbère, avec un guide.', 150, 'Bab El Had, Agadir', 'Guide\nDégustation d''argan et d''amlou', 150.00, 12, '10:00:00'),
  ('Kasbah d''Agadir Oufella', 'La kasbah sur la colline, ses remparts et la vue sur toute la baie d''Agadir.', 120, 'Prise en charge à votre hôtel, Agadir', 'Transport\nGuide\nEntrée de la kasbah', 180.00, 14, '16:30:00');
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 44, t.title, 'tour', t.description, t.duration, t.meeting, t.includes, 'Français, Arabe, Anglais', t.price, 'MAD', t.grp, 1, UTC_TIMESTAMP()
FROM demo_new_tours t WHERE NOT EXISTS (SELECT 1 FROM experiences x WHERE x.business_id = 44 AND x.title = t.title);
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at)
SELECT UUID(), e.id, 44, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), t.starts), e.max_group, 'open', UTC_TIMESTAMP()
FROM experiences e JOIN demo_new_tours t ON t.title = e.title JOIN (SELECT 2 AS n UNION SELECT 4 UNION SELECT 7) d
WHERE e.business_id = 44 AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
DROP TEMPORARY TABLE demo_new_tours;
-- Hammam Dar Zitoun (Marrakech) : hammam de riad, avec ses propres soins.
-- Les copies des soins de Fès d'une ancienne version sont retirées (sauf si un rendez-vous les utilise).
UPDATE businesses SET description='Hammam dans un riad de la médina de Marrakech : patio et bassin, salle en zellige, argan et henné.' WHERE id=25;
DELETE s FROM appointment_services s WHERE s.business_id=25
  AND s.name IN ('Hammam et gommage au savon noir','Massage à l''argan','Rituel de la mariée','Enveloppement au ghassoul','Soin éclat au nila')
  AND NOT EXISTS (SELECT 1 FROM appointments a WHERE a.service_id=s.id);
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 25, a.name, a.description, a.duration, a.price, 'MAD', 0, 1, UTC_TIMESTAMP() FROM (
  SELECT 'Hammam de riad et gommage au savon noir' AS name, 'Vapeur dans la salle en zellige, savon noir puis gommage au gant kessa.' AS description, 60 AS duration, 280.00 AS price
  UNION ALL SELECT 'Massage à l''huile d''argan', 'Une heure de massage à l''huile d''argan chaude, à la lumière des bougies.', 60, 420.00
  UNION ALL SELECT 'Rituel de la mariée au henné', 'Hammam, gommage, henné dessiné à la main et thé pour la mariée et ses proches.', 240, 1800.00
  UNION ALL SELECT 'Journée au riad', 'Bassin du patio, hammam, déjeuner léger et repos à l''ombre des orangers.', 300, 750.00
  UNION ALL SELECT 'Hammam et thé au salon', 'Hammam traditionnel, puis thé à la menthe et gâteaux marocains au salon.', 90, 320.00
) a WHERE NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=25 AND x.name=a.name);
-- Spa Bahia Casa (Casablanca) : spa moderne, avec ses propres soins.
-- Les copies des soins de Fès d'une ancienne version sont retirées (sauf si un rendez-vous les utilise).
UPDATE businesses SET description='Spa moderne à Casablanca : piscine intérieure, jacuzzi, hammam en marbre, massages, soins du visage et manucure.' WHERE id=26;
DELETE s FROM appointment_services s WHERE s.business_id=26
  AND s.name IN ('Hammam et gommage au savon noir','Massage à l''argan','Rituel de la mariée','Enveloppement au ghassoul','Soin éclat au nila')
  AND NOT EXISTS (SELECT 1 FROM appointments a WHERE a.service_id=s.id);
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 26, a.name, a.description, a.duration, a.price, 'MAD', 0, 1, UTC_TIMESTAMP() FROM (
  SELECT 'Accès piscine et jacuzzi' AS name, 'Deux heures dans la piscine intérieure chauffée, le jacuzzi et les transats.' AS description, 120 AS duration, 200.00 AS price
  UNION ALL SELECT 'Massage relaxant', 'Une heure de massage aux huiles douces, en cabine.', 60, 450.00
  UNION ALL SELECT 'Massage aux pierres chaudes', 'Pierres de basalte chaudes posées sur le dos, puis massage.', 75, 550.00
  UNION ALL SELECT 'Soin du visage éclat', 'Nettoyage, gommage doux, masque et massage du visage.', 60, 380.00
  UNION ALL SELECT 'Massage du visage et du crâne', 'Pour elle ou pour lui : tête, front et nuque, pour relâcher le stress.', 30, 220.00
  UNION ALL SELECT 'Manucure et pédicure', 'Mains et pieds : bain, limage, cuticules et vernis.', 75, 300.00
  UNION ALL SELECT 'Hammam en marbre et gommage', 'Vapeur dans le hammam en marbre, puis gommage au gant.', 60, 260.00
) a WHERE NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=26 AND x.name=a.name);
-- ---------------------------------------------------------------------
-- Hammam et spa : Spa Argan Océan, Agadir (argan du Souss et vue sur la mer).
-- Compte pro45@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (45, '00000045-0000-4000-8000-000000000045', 'Naima', 'Oubaha', 'pro45@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (45, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (45, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 45, 'eeeeeeee-0045-4eee-8eee-eeeeeeeeeeee', 45, bt.id, 'Spa Argan Océan', 'Spa Argan Océan', 'sarl', 'RC-DEMO-000045',
    'Spa face à l''océan à Agadir : massages à l''huile d''argan du Souss, massage en duo, sauna et hammam.', 'MA', 'Agadir', '', NULL, 'pro45@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='hammam_spa';
INSERT IGNORE INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, updated_at)
SELECT 45, capacity, slot_step_minutes, '09:00:00', '20:00:00', closed_days, min_notice_hours, booking_days_ahead, auto_confirm, UTC_TIMESTAMP() FROM appointment_settings WHERE business_id=12;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 45, a.name, a.description, a.duration, a.price, 'MAD', 0, 1, UTC_TIMESTAMP() FROM (
  SELECT 'Massage en duo face à la mer' AS name, 'Pour deux personnes, côte à côte sur la terrasse, à l''huile d''argan.' AS description, 60 AS duration, 850.00 AS price
  UNION ALL SELECT 'Massage à l''huile d''argan', 'Une heure de massage à l''huile d''argan pure du Souss.', 60, 400.00
  UNION ALL SELECT 'Enveloppement argan et miel', 'Masque au miel et à l''argan sur tout le corps, puis douche chaude.', 45, 300.00
  UNION ALL SELECT 'Sauna et hammam', 'Une heure entre le sauna en bois et la vapeur du hammam.', 60, 180.00
  UNION ALL SELECT 'Après-midi détente', 'Sauna, massage de 30 minutes à l''argan et thé sur la terrasse.', 150, 550.00
) a WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id=45)
  AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=45 AND x.name=a.name);
-- Studio Agdal Photo (Rabat) : photos pro et entreprises, avec ses propres séances.
-- Les copies des séances de Casablanca d'une ancienne version sont retirées (sauf si un rendez-vous les utilise).
UPDATE businesses SET description='Studio photo à Rabat pour les pros : portraits CV et LinkedIn, photos d''équipe, diplômes et photos d''identité.' WHERE id=23;
DELETE s FROM appointment_services s WHERE s.business_id=23
  AND s.name IN ('Séance photo famille','Séance enfants','Portrait professionnel','Portrait studio','Séance en tenue traditionnelle','Séance nouveau-né','Enregistrement podcast ou voix off','Album photo imprimé')
  AND NOT EXISTS (SELECT 1 FROM appointments a WHERE a.service_id=s.id);
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 23, a.name, a.description, a.duration, a.price, 'MAD', a.addr, 1, UTC_TIMESTAMP() FROM (
  SELECT 'Portrait CV et LinkedIn' AS name, 'Sur fond gris ou blanc, en costume ou en tenue de travail. 3 photos retouchées.' AS description, 30 AS duration, 150.00 AS price, 0 AS addr
  UNION ALL SELECT 'Portrait de dirigeant', 'Pour le site, la presse ou le rapport annuel. Plusieurs fonds et 5 photos retouchées.', 60, 350.00, 0
  UNION ALL SELECT 'Photo d''équipe en entreprise', 'Nous venons dans vos locaux : photo de groupe et portrait de chaque personne.', 180, 1500.00, 1
  UNION ALL SELECT 'Photo de diplômé', 'Avec toge et chapeau, au studio ou dans un jardin. 8 photos retouchées.', 45, 200.00, 0
  UNION ALL SELECT 'Photo d''identité et passeport', 'Aux normes de la carte nationale, du passeport et des visas. Planche de 8 photos.', 10, 40.00, 0
) a WHERE NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=23 AND x.name=a.name);
-- Prix de Rabat baissés.
UPDATE appointment_services SET price=CASE name WHEN 'Portrait CV et LinkedIn' THEN 150.00 WHEN 'Portrait de dirigeant' THEN 350.00
  WHEN 'Photo d''équipe en entreprise' THEN 1500.00 WHEN 'Photo de diplômé' THEN 200.00 WHEN 'Photo d''identité et passeport' THEN 40.00 ELSE price END
WHERE business_id=23;
-- Studio Majorelle Photo (Marrakech) : couples et mariages, avec ses propres séances.
-- Les copies des séances de Casablanca d'une ancienne version sont retirées (sauf si un rendez-vous les utilise).
UPDATE businesses SET description='Studio photo à Marrakech pour les couples : mariages marocains, fiançailles, séances en riad et albums.' WHERE id=27;
DELETE s FROM appointment_services s WHERE s.business_id=27
  AND s.name IN ('Séance photo famille','Séance enfants','Portrait professionnel','Portrait studio','Séance en tenue traditionnelle','Séance nouveau-né','Enregistrement podcast ou voix off','Album photo imprimé')
  AND NOT EXISTS (SELECT 1 FROM appointments a WHERE a.service_id=s.id);
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 27, a.name, a.description, a.duration, a.price, 'MAD', a.addr, 1, UTC_TIMESTAMP() FROM (
  SELECT 'Reportage de mariage' AS name, 'Le photographe suit la fête : la mariée, les tenues, la famille et la soirée. 300 photos retouchées.' AS description, 480 AS duration, 6000.00 AS price, 1 AS addr
  UNION ALL SELECT 'Séance de la mariée en caftan', 'Portrait au studio en caftan ou takchita, avec bijoux. 10 photos retouchées.', 60, 500.00, 0
  UNION ALL SELECT 'Séance de fiançailles', 'Le couple, les bagues et les mains, au studio ou dehors. 15 photos retouchées.', 60, 450.00, 0
  UNION ALL SELECT 'Séance couple dans un riad', 'Une heure et demie dans le jardin d''un riad de la médina. 20 photos retouchées.', 90, 900.00, 0
  UNION ALL SELECT 'Portrait de couple au studio', 'En noir et blanc ou en couleur, sur fond sombre. 8 photos retouchées.', 45, 350.00, 0
  UNION ALL SELECT 'Album de mariage', 'Choix des photos avec vous et album imprimé de 40 pages, couverture en tissu.', 60, 1200.00, 0
) a WHERE NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=27 AND x.name=a.name);
-- ---------------------------------------------------------------------
-- Studio photo : Tanja Plein Air Photo, Tanger (séances en extérieur).
-- Compte pro46@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (46, '00000046-0000-4000-8000-000000000046', 'Karim', 'Ziani', 'pro46@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (46, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (46, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 46, 'eeeeeeee-0046-4eee-8eee-eeeeeeeeeeee', 46, bt.id, 'Tanja Plein Air Photo', 'Tanja Plein Air Photo', 'sarl', 'RC-DEMO-000046',
    'Photographe en extérieur à Tanger : plage, médina, demande en mariage au cap Spartel, familles et grossesse.', 'MA', 'Tanger', '', NULL, 'pro46@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='photo_studio';
INSERT IGNORE INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, updated_at)
SELECT 46, capacity, slot_step_minutes, '08:00:00', '20:00:00', closed_days, min_notice_hours, booking_days_ahead, auto_confirm, UTC_TIMESTAMP() FROM appointment_settings WHERE business_id=13;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 46, a.name, a.description, a.duration, a.price, 'MAD', 0, 1, UTC_TIMESTAMP() FROM (
  SELECT 'Séance famille à la plage' AS name, 'Une heure sur la plage, en fin de journée, avec les enfants. 25 photos retouchées.' AS description, 60 AS duration, 500.00 AS price
  UNION ALL SELECT 'Séance dans la médina', 'Ruelles, escaliers et portes de la vieille ville, seul ou à deux. 15 photos retouchées.', 60, 400.00
  UNION ALL SELECT 'Demande en mariage au cap Spartel', 'Le photographe se cache et saisit la demande, puis une séance du couple. 30 photos retouchées.', 90, 900.00
  UNION ALL SELECT 'Séance famille en plein air', 'Dans un parc ou un jardin de Tanger, avec toute la famille. 20 photos retouchées.', 60, 450.00
  UNION ALL SELECT 'Séance grossesse', 'Au studio ou dehors, seule, en couple ou avec l''aîné. 15 photos retouchées.', 60, 450.00
) a WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id=46)
  AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=46 AND x.name=a.name);
-- Atelier Tajine & Épices (Marrakech) : cuisine sur la terrasse d'un riad, nouveaux cours.
UPDATE businesses SET description='Cours de cuisine sur la terrasse d''un riad de Marrakech : souk aux épices, tajine, couscous, tanjia et pain au four.' WHERE id=10;
CREATE TEMPORARY TABLE demo_new_tours (title VARCHAR(150), description VARCHAR(500), duration INT, meeting VARCHAR(150), includes VARCHAR(255), price DECIMAL(10,2), grp INT, starts TIME) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
INSERT INTO demo_new_tours VALUES
  ('Tajine de poulet sur la terrasse', 'Poulet, légumes et fruits secs : on prépare le tajine ensemble, puis on déjeune sur la terrasse du riad.', 180, 'Riad de l''atelier, médina de Marrakech', 'Repas\nTablier\nRecettes', 450.00, 8, '10:00:00'),
  ('Couscous roulé à la main', 'Rouler la semoule, la cuire à la vapeur et préparer les sept légumes, comme le vendredi.', 240, 'Riad de l''atelier, médina de Marrakech', 'Repas\nTablier\nRecettes', 500.00, 8, '10:00:00'),
  ('Tanjia marrakchia', 'La viande, le citron confit et le cumin dans la jarre, puis cuite au four du hammam. On goûte celle de la veille.', 150, 'Riad de l''atelier, médina de Marrakech', 'Dégustation\nRecettes', 400.00, 8, '11:00:00'),
  ('Pain au four en terre', 'Pétrir le khobz et le cuire au feu de bois, puis le goûter avec l''huile d''olive et l''amlou.', 120, 'Riad de l''atelier, médina de Marrakech', 'Dégustation\nRecettes', 250.00, 10, '09:00:00');
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 10, t.title, 'cooking_class', t.description, t.duration, t.meeting, t.includes, 'Français, Anglais', t.price, 'MAD', t.grp, 1, UTC_TIMESTAMP()
FROM demo_new_tours t WHERE NOT EXISTS (SELECT 1 FROM experiences x WHERE x.business_id = 10 AND x.title = t.title);
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at)
SELECT UUID(), e.id, 10, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), t.starts), e.max_group, 'open', UTC_TIMESTAMP()
FROM experiences e JOIN demo_new_tours t ON t.title = e.title JOIN (SELECT 2 AS n UNION SELECT 4 UNION SELECT 7) d
WHERE e.business_id = 10 AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
DROP TEMPORARY TABLE demo_new_tours;
-- Dar Tanja (Tanger) : cuisine du Nord dans une maison de la médina, nouveaux cours.
CREATE TEMPORARY TABLE demo_new_tours (title VARCHAR(150), description VARCHAR(500), duration INT, meeting VARCHAR(150), includes VARCHAR(255), price DECIMAL(10,2), grp INT, starts TIME) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
INSERT INTO demo_new_tours VALUES
  ('Crevettes pil-pil du port', 'Ail, piment et persil : on prépare les crevettes comme dans les petits restaurants du port, avec du pain chaud.', 120, 'Maison de l''atelier, médina de Tanger', 'Dégustation\nRecettes', 300.00, 8, '12:00:00'),
  ('Marché au poisson et chermoula', 'On choisit le poisson au marché, on prépare la chermoula, puis on cuit le poisson au four avec les légumes.', 210, 'Grand Socco, Tanger', 'Repas\nTablier\nRecettes', 450.00, 8, '09:30:00');
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 22, t.title, 'cooking_class', t.description, t.duration, t.meeting, t.includes, 'Français, Anglais, Espagnol', t.price, 'MAD', t.grp, 1, UTC_TIMESTAMP()
FROM demo_new_tours t WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 22) AND NOT EXISTS (SELECT 1 FROM experiences x WHERE x.business_id = 22 AND x.title = t.title);
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at)
SELECT UUID(), e.id, 22, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), t.starts), e.max_group, 'open', UTC_TIMESTAMP()
FROM experiences e JOIN demo_new_tours t ON t.title = e.title JOIN (SELECT 2 AS n UNION SELECT 4 UNION SELECT 7) d
WHERE e.business_id = 22 AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
DROP TEMPORARY TABLE demo_new_tours;
-- ---------------------------------------------------------------------
-- Cours de cuisine : Dar Lalla Fassia, Fès (pâtisserie et cuisine fassie).
-- Compte pro47@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (47, '00000047-0000-4000-8000-000000000047', 'Latifa', 'Bennis', 'pro47@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (47, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (47, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 47, 'eeeeeeee-0047-4eee-8eee-eeeeeeeeeeee', 47, bt.id, 'Dar Lalla Fassia', 'Dar Lalla Fassia', 'sarl', 'RC-DEMO-000047',
    'Cours de pâtisserie et de cuisine fassie dans la médina de Fès : pastilla, cornes de gazelle, chebakia et gâteaux de fête.', 'MA', 'Fès', '', NULL, 'pro47@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='cooking_class';
CREATE TEMPORARY TABLE demo_new_tours (title VARCHAR(150), description VARCHAR(500), duration INT, meeting VARCHAR(150), includes VARCHAR(255), price DECIMAL(10,2), grp INT, starts TIME) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
INSERT INTO demo_new_tours VALUES
  ('Pastilla fassie au poulet', 'Plier les feuilles de warka, préparer le poulet aux amandes et à la cannelle, puis déjeuner ensemble.', 240, 'Bab Boujloud, Fès', 'Repas\nTablier\nRecettes', 500.00, 8, '10:00:00'),
  ('Cornes de gazelle', 'La pâte d''amande à la fleur d''oranger, la pâte fine et le façonnage, une par une. Vous repartez avec votre boîte.', 180, 'Maison de l''atelier, médina de Fès', 'Boîte de gâteaux\nRecettes', 380.00, 8, '15:00:00'),
  ('Chebakia au miel', 'Plier la pâte en fleur, la frire et la tremper dans le miel et le sésame, comme pour le ramadan.', 180, 'Maison de l''atelier, médina de Fès', 'Boîte de gâteaux\nRecettes', 350.00, 8, '15:00:00'),
  ('Plateau de gâteaux et thé', 'Ghriba, boules de coco et gâteaux aux amandes : on prépare un plateau pour les invités, puis on goûte avec le thé.', 150, 'Maison de l''atelier, médina de Fès', 'Dégustation\nThé à la menthe\nRecettes', 320.00, 10, '16:00:00'),
  ('Souk de la médina et cuisine du jour', 'Olives, citrons confits et épices au souk, puis un tajine fassi préparé ensemble.', 240, 'Bab Boujloud, Fès', 'Repas\nTablier\nRecettes', 450.00, 8, '09:30:00');
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 47, t.title, 'cooking_class', t.description, t.duration, t.meeting, t.includes, 'Français, Arabe, Anglais', t.price, 'MAD', t.grp, 1, UTC_TIMESTAMP()
FROM demo_new_tours t WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 47) AND NOT EXISTS (SELECT 1 FROM experiences x WHERE x.business_id = 47 AND x.title = t.title);
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at)
SELECT UUID(), e.id, 47, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), t.starts), e.max_group, 'open', UTC_TIMESTAMP()
FROM experiences e JOIN demo_new_tours t ON t.title = e.title JOIN (SELECT 2 AS n UNION SELECT 4 UNION SELECT 7) d
WHERE e.business_id = 47 AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
DROP TEMPORARY TABLE demo_new_tours;
-- ---------------------------------------------------------------------
-- Cours de cuisine : Mogador Cuisine de la Mer, Essaouira (poisson, couscous et argan).
-- Compte pro48@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (48, '00000048-0000-4000-8000-000000000048', 'Hassan', 'Bouchra', 'pro48@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (48, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (48, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 48, 'eeeeeeee-0048-4eee-8eee-eeeeeeeeeeee', 48, bt.id, 'Mogador Cuisine de la Mer', 'Mogador Cuisine de la Mer', 'sarl', 'RC-DEMO-000048',
    'Cours de cuisine à Essaouira : poisson du port, couscous au poisson, amlou à l''argan et repas sur la terrasse.', 'MA', 'Essaouira', '', NULL, 'pro48@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='cooking_class';
CREATE TEMPORARY TABLE demo_new_tours (title VARCHAR(150), description VARCHAR(500), duration INT, meeting VARCHAR(150), includes VARCHAR(255), price DECIMAL(10,2), grp INT, starts TIME) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
INSERT INTO demo_new_tours VALUES
  ('Poisson du port grillé', 'On choisit le poisson au retour des barques, on le marine à la chermoula et on le grille sur la braise.', 180, 'Port d''Essaouira, devant la skala', 'Repas\nTablier\nRecettes', 400.00, 8, '10:00:00'),
  ('Couscous au poisson de Mogador', 'La spécialité de la ville : semoule roulée, poisson, pois chiches et sauce piquante.', 240, 'Maison de l''atelier, médina d''Essaouira', 'Repas\nTablier\nRecettes', 450.00, 8, '10:00:00'),
  ('Amlou et huile d''argan', 'Griller les amandes, les moudre avec l''huile d''argan et le miel, puis goûter avec le pain chaud.', 120, 'Maison de l''atelier, médina d''Essaouira', 'Pot d''amlou\nRecettes', 280.00, 10, '15:00:00'),
  ('Marché au poisson et tajine sur la terrasse', 'Le marché, puis un tajine de poisson préparé et mangé sur la terrasse, face à la médina.', 210, 'Marché au poisson, Essaouira', 'Repas\nTablier\nRecettes', 420.00, 8, '09:30:00');
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, created_at)
SELECT UUID(), 48, t.title, 'cooking_class', t.description, t.duration, t.meeting, t.includes, 'Français, Arabe, Anglais', t.price, 'MAD', t.grp, 1, UTC_TIMESTAMP()
FROM demo_new_tours t WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 48) AND NOT EXISTS (SELECT 1 FROM experiences x WHERE x.business_id = 48 AND x.title = t.title);
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at)
SELECT UUID(), e.id, 48, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), t.starts), e.max_group, 'open', UTC_TIMESTAMP()
FROM experiences e JOIN demo_new_tours t ON t.title = e.title JOIN (SELECT 2 AS n UNION SELECT 4 UNION SELECT 7) d
WHERE e.business_id = 48 AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
DROP TEMPORARY TABLE demo_new_tours;
-- ---------------------------------------------------------------------
-- Chauffeur privé : Atlas Route Privée, Marrakech (berline et 4x4 avec chauffeur).
-- Compte pro49@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (49, '00000049-0000-4000-8000-000000000049', 'Youssef', 'Ait Ali', 'pro49@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (49, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (49, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 49, 'eeeeeeee-0049-4eee-8eee-eeeeeeeeeeee', 49, bt.id, 'Atlas Route Privée', 'Atlas Route Privée', 'sarl', 'RC-DEMO-000049',
    'Chauffeur privé à Marrakech : berline depuis votre riad, 4x4 pour l''Atlas, le col du Tichka et Ouarzazate.', 'MA', 'Marrakech', '', NULL, 'pro49@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='driver_service';
INSERT IGNORE INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, updated_at)
SELECT 49, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, UTC_TIMESTAMP() FROM appointment_settings WHERE business_id=14;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 49, a.name, a.description, a.duration, a.price, 'MAD', 1, 1, UTC_TIMESTAMP() FROM (
  SELECT 'Riad ou hôtel vers l''aéroport' AS name, 'Le chauffeur vient à la porte de votre riad et porte vos bagages jusqu''à la voiture.' AS description, 60 AS duration, 250.00 AS price
  UNION ALL SELECT 'Chauffeur à la journée en ville', 'Berline climatisée avec chauffeur pour visiter Marrakech à votre rythme.', 480, 900.00
  UNION ALL SELECT 'Journée en 4x4 dans l''Atlas', 'Pistes, villages berbères et vallées : 4x4 avec chauffeur qui connaît la montagne.', 540, 1600.00
  UNION ALL SELECT 'Col du Tichka et Ouarzazate', 'La route du Tichka, Aït Ben Haddou et Ouarzazate, avec arrêts photo. Retour le soir.', 720, 1900.00
) a WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id=49)
  AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=49 AND x.name=a.name);
-- ---------------------------------------------------------------------
-- Chauffeur privé : Rabat Prestige Mariage (Rabat) et Tanja Transferts (Tanger).
-- Comptes pro50@synkra.test et pro51@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (50, '00000050-0000-4000-8000-000000000050', 'Mehdi', 'Alaoui', 'pro50@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (51, '00000051-0000-4000-8000-000000000051', 'Rachid', 'El Khamlichi', 'pro51@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (50, 'business_owner'), (51, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (50, 'enrolled'), (51, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 50, 'eeeeeeee-0050-4eee-8eee-eeeeeeeeeeee', 50, bt.id, 'Rabat Prestige Mariage', 'Rabat Prestige Mariage', 'sarl', 'RC-DEMO-000050',
    'Voitures avec chauffeur pour les mariages et les soirées à Rabat : voiture fleurie, limousine et voiture ancienne.', 'MA', 'Rabat', '', NULL, 'pro50@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='driver_service';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 51, 'eeeeeeee-0051-4eee-8eee-eeeeeeeeeeee', 51, bt.id, 'Tanja Transferts', 'Tanja Transferts', 'sarl', 'RC-DEMO-000051',
    'Transferts avec chauffeur à Tanger : aéroport Ibn Battouta, gare Tanger Ville, port Tanger Med et minibus pour les groupes.', 'MA', 'Tanger', '', NULL, 'pro51@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='driver_service';
INSERT IGNORE INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours, booking_days_ahead, auto_confirm, updated_at)
SELECT b.id, s.capacity, s.slot_step_minutes, s.opens_at, s.closes_at, s.closed_days, s.min_notice_hours, s.booking_days_ahead, s.auto_confirm, UTC_TIMESTAMP()
FROM appointment_settings s JOIN businesses b ON b.id IN (50, 51) WHERE s.business_id=14;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), a.biz, a.name, a.description, a.duration, a.price, 'MAD', 1, 1, UTC_TIMESTAMP() FROM (
  SELECT 50 AS biz, 'Voiture de mariage fleurie' AS name, 'Berline blanche ou noire décorée de fleurs, avec chauffeur, de la maison à la salle.' AS description, 300 AS duration, 1500.00 AS price
  UNION ALL SELECT 50, 'Limousine pour le mariage', 'Limousine blanche pour la mariée et ses proches, arrivée devant la salle de fête.', 240, 2800.00
  UNION ALL SELECT 50, 'Voiture ancienne pour les photos', 'Une voiture ancienne avec chauffeur pour la séance photo des mariés.', 120, 1200.00
  UNION ALL SELECT 50, 'Chauffeur pour une soirée ou un gala', 'Berline de luxe avec chauffeur en costume pour un dîner, un gala ou un anniversaire.', 240, 1000.00
  UNION ALL SELECT 51, 'Transfert aéroport Ibn Battouta', 'Accueil à la sortie, aide pour les bagages et trajet jusqu''à votre hôtel.', 45, 250.00
  UNION ALL SELECT 51, 'Transfert gare Tanger Ville', 'On vous attend à la sortie du train Al Boraq, en berline ou en van.', 30, 150.00
  UNION ALL SELECT 51, 'Transfert port Tanger Med', 'Vers le port Tanger Med ou depuis le ferry, avec les bagages.', 75, 500.00
  UNION ALL SELECT 51, 'Minibus pour un groupe', 'Jusqu''à 16 personnes : mariage, séminaire ou visite de la ville.', 240, 1800.00
) a WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id=a.biz)
  AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=a.biz AND x.name=a.name);
-- Tanja Transferts : journée à Chefchaouen.
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, currency, needs_address, is_active, created_at)
SELECT UUID(), 51, 'Journée à Chefchaouen en van', 'Aller-retour depuis Tanger en van avec chauffeur, arrêts photo sur la route.', 600, 1400.00, 'MAD', 1, 1, UTC_TIMESTAMP()
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id=51)
  AND NOT EXISTS (SELECT 1 FROM appointment_services x WHERE x.business_id=51 AND x.name='Journée à Chefchaouen en van');
-- ---------------------------------------------------------------------
-- Salles et coworking : 8 nouveaux espaces chez Atlas Studio Rabat (entreprise 2).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO resources (public_id, business_id, slug, resource_type, name, description, cover_image_path, city, country_code,
    address_line_1, capacity, price, pricing_unit, currency, status)
SELECT r.* FROM (
  SELECT 'c0000000-0000-4000-8000-000000000008' AS public_id, 2 AS business_id, 'agdal-grande-salle-formation' AS slug, 'meeting' AS resource_type, 'Grande salle de formation' AS name,
      'Seize postes avec ordinateur, vidéoprojecteur, grand écran et tableau blanc. Idéale pour une formation ou un atelier.' AS description,
      'assets/images/rabat-formation-grande.webp' AS cover_image_path, 'Rabat' AS city, 'MA' AS country_code, '7 Avenue de France, Agdal' AS address_line_1, 16 AS capacity, 300.00 AS price, 'hour' AS pricing_unit, 'MAD' AS currency, 'active' AS status
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000009', 2, 'agdal-petite-salle-formation', 'meeting', 'Petite salle de formation',
      'Six postes avec ordinateur et un écran de projection, pour un cours en petit groupe.',
      'assets/images/rabat-formation-petite.webp', 'Rabat', 'MA', '7 Avenue de France, Agdal', 6, 150.00, 'hour', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000010', 2, 'agdal-bureau-orange', 'office', 'Bureau privé pour deux',
      'Un bureau fermé et calme pour deux personnes, avec deux postes et des rangements.',
      'assets/images/rabat-bureau-orange.webp', 'Rabat', 'MA', '7 Avenue de France, Agdal', 2, 250.00, 'day', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000011', 2, 'agdal-bureau-vitre', 'office', 'Bureau vitré pour quatre',
      'Un bureau privé lumineux avec une grande table, quatre fauteuils et la climatisation.',
      'assets/images/rabat-bureau-vitre.webp', 'Rabat', 'MA', '7 Avenue de France, Agdal', 4, 400.00, 'day', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000012', 2, 'agdal-ilot-trois-postes', 'desk', 'Îlot de trois postes',
      'Trois postes séparés par des panneaux, avec caissons de rangement. Pour une petite équipe.',
      'assets/images/rabat-ilot-postes.webp', 'Rabat', 'MA', '7 Avenue de France, Agdal', 3, 200.00, 'day', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000013', 2, 'agdal-poste-fenetre', 'desk', 'Poste près de la fenêtre',
      'Un poste avec écran et lampe, face à la fenêtre, dans l''open space.',
      'assets/images/rabat-poste-fenetre.webp', 'Rabat', 'MA', '7 Avenue de France, Agdal', 1, 90.00, 'day', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000014', 2, 'agdal-poste-double-ecran', 'desk', 'Poste double écran avec vue',
      'Deux grands écrans et un bureau assis-debout, avec vue sur la ville. Pour les développeurs et les graphistes.',
      'assets/images/rabat-poste-vue.webp', 'Rabat', 'MA', '7 Avenue de France, Agdal', 1, 120.00, 'day', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000015', 2, 'agdal-poste-verdure', 'desk', 'Poste au calme dans la verdure',
      'Une table en bois face au jardin, au calme, avec un café offert.',
      'assets/images/rabat-poste-verdure.webp', 'Rabat', 'MA', '7 Avenue de France, Agdal', 1, 80.00, 'day', 'MAD', 'active'
) r WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 2);
-- ---------------------------------------------------------------------
-- Salles et coworking : Dar Zellige Coworking, Marrakech (coworking dans un riad).
-- Compte pro52@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (52, '00000052-0000-4000-8000-000000000052', 'Salma', 'Benjelloun', 'pro52@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (52, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (52, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 52, 'eeeeeeee-0052-4eee-8eee-eeeeeeeeeeee', 52, bt.id, 'Dar Zellige Coworking', 'Dar Zellige Coworking', 'sarl', 'RC-DEMO-000052',
    'Coworking dans un riad de la médina de Marrakech : patio, terrasses, salon marocain et bureaux privés au calme.', 'MA', 'Marrakech', 'Derb Dabachi, Médina', NULL, 'pro52@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='coworking';
INSERT IGNORE INTO business_hours (business_id, weekday, is_closed, opens_at, closes_at)
SELECT 52, d.n, d.closed, IF(d.closed, NULL, '08:30:00'), IF(d.closed, NULL, IF(d.n = 6, '15:00:00', '19:30:00'))
FROM (SELECT 1 AS n, 0 AS closed UNION SELECT 2, 0 UNION SELECT 3, 0 UNION SELECT 4, 0 UNION SELECT 5, 0 UNION SELECT 6, 0 UNION SELECT 7, 1) d
WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 52);
INSERT IGNORE INTO resources (public_id, business_id, slug, resource_type, name, description, cover_image_path, city, country_code,
    address_line_1, capacity, price, pricing_unit, currency, status)
SELECT r.* FROM (
  SELECT 'c0000000-0000-4000-8000-000000000016' AS public_id, 52 AS business_id, 'patio-du-riad' AS slug, 'coworking' AS resource_type, 'Le patio du riad' AS name,
      'Une place à la grande table du patio, entre les orangers et le zellige. Wi-Fi rapide et thé à la menthe.' AS description,
      'assets/images/marrakech-patio-riad.webp' AS cover_image_path, 'Marrakech' AS city, 'MA' AS country_code, 'Derb Dabachi, Médina' AS address_line_1, 1 AS capacity, 100.00 AS price, 'day' AS pricing_unit, 'MAD' AS currency, 'active' AS status
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000017', 52, 'salon-aux-lanternes', 'meeting', 'Le salon aux lanternes',
      'Coussins, tapis et lanternes sur le toit : pour un atelier créatif ou une réunion détendue.',
      'assets/images/marrakech-salon-lanternes.webp', 'Marrakech', 'MA', 'Derb Dabachi, Médina', 10, 200.00, 'hour', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000018', 52, 'poste-terrasse', 'desk', 'Poste sur la terrasse',
      'Une table en bois au soleil, face aux arbres, pour travailler dehors.',
      'assets/images/marrakech-poste-terrasse.webp', 'Marrakech', 'MA', 'Derb Dabachi, Médina', 1, 80.00, 'day', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000019', 52, 'table-terrasse', 'meeting', 'Table de réunion en terrasse',
      'Six places autour d''une table en bois, sur la terrasse éclairée le soir.',
      'assets/images/marrakech-table-terrasse.webp', 'Marrakech', 'MA', 'Derb Dabachi, Médina', 6, 150.00, 'hour', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000020', 52, 'bureau-prive', 'office', 'Bureau privé lumineux',
      'Un bureau fermé et calme pour trois personnes, grandes fenêtres et plantes.',
      'assets/images/marrakech-bureau-prive.webp', 'Marrakech', 'MA', 'Derb Dabachi, Médina', 3, 350.00, 'day', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000021', 52, 'pass-cafe', 'coworking', 'Pass journée avec café',
      'Une place dans tout le riad, avec café à volonté au coin café.',
      'assets/images/marrakech-coin-cafe.webp', 'Marrakech', 'MA', 'Derb Dabachi, Médina', 1, 120.00, 'day', 'MAD', 'active'
) r WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 52);
INSERT IGNORE INTO business_site_settings (business_id, settings_json)
SELECT 52, '{"business_name":"Dar Zellige Coworking","tagline":"Travailler dans un riad","logo":"initial","hero":{"headline":"Un riad pour travailler au calme.","description":"Patio, terrasses et bureaux privés dans la médina de Marrakech. Réservez en quelques secondes.","cta":"Voir les espaces","image":"marrakech-patio-riad"},"palette":{"primary":"#8a3b2e","secondary":"#2f6f73","background":"#fbf6ef","text":"#2a211d","accent":"#d9a441"},"theme":"elegant","font_pair":"playfair-dm","layout":{"navigation":"centered","density":"comfortable","card_style":"image","footer":"dark","show_resources":true,"show_about":true,"show_contact":true}}'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 52);
INSERT IGNORE INTO business_published_sites (business_id, published_settings_json, published_by_user_id)
SELECT business_id, settings_json, 52 FROM business_site_settings WHERE business_id = 52;
-- ---------------------------------------------------------------------
-- Salles et coworking : Tanja Business Center, Tanger (salles face au port).
-- Compte pro53@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (53, '00000053-0000-4000-8000-000000000053', 'Omar', 'Tazi', 'pro53@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (53, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (53, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 53, 'eeeeeeee-0053-4eee-8eee-eeeeeeeeeeee', 53, bt.id, 'Tanja Business Center', 'Tanja Business Center', 'sarl', 'RC-DEMO-000053',
    'Salles de réunion et de conférence à Tanger, avec une terrasse face au port et au détroit.', 'MA', 'Tanger', 'Avenue Mohammed VI, Corniche', NULL, 'pro53@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='coworking';
INSERT IGNORE INTO business_hours (business_id, weekday, is_closed, opens_at, closes_at)
SELECT 53, d.n, d.closed, IF(d.closed, NULL, '08:00:00'), IF(d.closed, NULL, IF(d.n = 6, '14:00:00', '21:00:00'))
FROM (SELECT 1 AS n, 0 AS closed UNION SELECT 2, 0 UNION SELECT 3, 0 UNION SELECT 4, 0 UNION SELECT 5, 0 UNION SELECT 6, 0 UNION SELECT 7, 1) d
WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 53);
INSERT IGNORE INTO resources (public_id, business_id, slug, resource_type, name, description, cover_image_path, city, country_code,
    address_line_1, capacity, price, pricing_unit, currency, status)
SELECT r.* FROM (
  SELECT 'c0000000-0000-4000-8000-000000000022' AS public_id, 53 AS business_id, 'salle-reunion-detroit' AS slug, 'meeting' AS resource_type, 'Salle de réunion du Détroit' AS name,
      'Une longue table pour quatorze personnes, prises au centre et grand écran au fond.' AS description,
      'assets/images/tanger-salle-reunion.webp' AS cover_image_path, 'Tanger' AS city, 'MA' AS country_code, 'Avenue Mohammed VI, Corniche' AS address_line_1, 14 AS capacity, 280.00 AS price, 'hour' AS pricing_unit, 'MAD' AS currency, 'active' AS status
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000023', 53, 'salle-evenements', 'meeting', 'Salle d''événements avec scène',
      'Scène, lumières et sonorisation pour un lancement de produit, un spectacle ou une remise de prix. 120 places.',
      'assets/images/tanger-salle-spectacle.webp', 'Tanger', 'MA', 'Avenue Mohammed VI, Corniche', 120, 1500.00, 'hour', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000024', 53, 'salle-conference', 'meeting', 'Grande salle de conférence',
      'Jusqu''à 200 places en rangées, grand écran, projecteurs et micros. Pour un congrès ou un séminaire.',
      'assets/images/tanger-salle-conference.webp', 'Tanger', 'MA', 'Avenue Mohammed VI, Corniche', 200, 5000.00, 'day', 'MAD', 'active'
  UNION ALL SELECT 'c0000000-0000-4000-8000-000000000025', 53, 'terrasse-port', 'coworking', 'Terrasse face au port',
      'Une place sur la terrasse, face au port et au détroit, pour travailler au soleil ou faire une pause.',
      'assets/images/tanger-terrasse-port.webp', 'Tanger', 'MA', 'Avenue Mohammed VI, Corniche', 1, 100.00, 'day', 'MAD', 'active'
) r WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 53);
INSERT IGNORE INTO business_site_settings (business_id, settings_json)
SELECT 53, '{"business_name":"Tanja Business Center","tagline":"Vos réunions face au détroit","logo":"initial","hero":{"headline":"Des salles avec vue sur la mer.","description":"Réunions, conférences et événements à Tanger, avec une terrasse face au port. Réservez en quelques secondes.","cta":"Voir les salles","image":"tanger-terrasse-port"},"palette":{"primary":"#14507a","secondary":"#e0a43a","background":"#f6f9fb","text":"#1d2630","accent":"#2f8f9d"},"theme":"modern","font_pair":"playfair-dm","layout":{"navigation":"split","density":"comfortable","card_style":"image","footer":"dark","show_resources":true,"show_about":true,"show_contact":true}}'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = 53);
INSERT IGNORE INTO business_published_sites (business_id, published_settings_json, published_by_user_id)
SELECT business_id, settings_json, 53 FROM business_site_settings WHERE business_id = 53;

-- ---------------------------------------------------------------------
-- Composition de chaque plat (ingrédients avec quantités, allergènes, repères santé),
-- et nouveaux plats : couscous royal, cigares, briouates, sellou, chebakia, fekkas, tajines, soupes.
-- Ne touche qu'aux plats dont la composition est encore vide.
-- ---------------------------------------------------------------------
UPDATE food_dishes SET ingredients = 'Pour 1 bol (35 cl) : tomates 150 g, lentilles 20 g, pois chiches 20 g, agneau 30 g, céleri 10 g, oignon 20 g, coriandre et persil 10 g, farine de blé 10 g (tadouira), vermicelles 10 g, smen 5 g, gingembre, poivre, curcuma ; servie avec 2 dattes et 1 chebakia', allergens = 'gluten,milk,celery,eggs,sesame', health_flags = 'starch,salt,red_meat,sugar' WHERE business_id = 6 AND name = 'Harira' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 bol (35 cl) : fèves sèches cassées 80 g, ail 1 gousse, huile d''olive 2 c. à soupe (20 ml), cumin, paprika, sel', allergens = NULL, health_flags = 'fava' WHERE business_id = 6 AND name = 'Bissara' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 assiette : tomates 120 g, concombre 60 g, oignon 20 g, persil 5 g, jus de citron 1 c. à soupe, huile d''olive 1 c. à soupe, cumin, sel', allergens = NULL, health_flags = NULL WHERE business_id = 6 AND name = 'Salade marocaine' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 (400 g) : aubergines grillées 300 g, tomates 150 g, ail 2 gousses, huile d''olive 3 c. à soupe, cumin, paprika, coriandre et persil, sel', allergens = NULL, health_flags = NULL WHERE business_id = 6 AND name = 'Zaalouk' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 (400 g) : poivrons verts et rouges grillés 250 g, tomates 200 g, ail 2 gousses, huile d''olive 3 c. à soupe, paprika, cumin, une pointe de piment, sel', allergens = NULL, health_flags = 'spicy' WHERE business_id = 6 AND name = 'Taktouka' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '6 pièces (2 à la viande, 2 au poulet, 2 au fromage) : feuilles de brick 3 (farine de blé), viande hachée 50 g, poulet 50 g, fromage frais 40 g, œuf 1, oignon, persil, coriandre, cumin, huile de friture', allergens = 'gluten,milk,eggs', health_flags = 'starch,salt,fat,red_meat' WHERE business_id = 6 AND name = 'Briouates (6 pièces)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : poulet fermier 800 g, oignons 200 g, citron confit 1, olives violettes 80 g, ail 2 gousses, gingembre, safran, curcuma, coriandre et persil, huile d''olive 3 c. à soupe ; pain maison 1 (farine de blé)', allergens = 'gluten', health_flags = 'salt' WHERE business_id = 6 AND name = 'Tajine de poulet au citron confit' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : viande hachée de bœuf 400 g en boulettes, œufs 3, tomates 400 g, oignon 1, ail 2 gousses, cumin, paprika, piment, persil et coriandre, huile 2 c. à soupe ; pain maison 1 (farine de blé)', allergens = 'eggs,gluten', health_flags = 'spicy,red_meat' WHERE business_id = 6 AND name = 'Tajine de kefta aux œufs' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : épaule d''agneau 700 g, pruneaux 150 g, miel 2 c. à soupe, sucre 1 c. à soupe, cannelle, amandes grillées 40 g, sésame 1 c. à soupe, oignons 200 g, safran, gingembre, smen 1 c. à soupe', allergens = 'milk,nuts,sesame,sulphites', health_flags = 'sugar,fat,red_meat' WHERE business_id = 6 AND name = 'Tajine d''agneau aux pruneaux' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : semoule de blé dur 300 g, bœuf 400 g (ou poulet), carottes 150 g, navets 150 g, courgettes 150 g, citrouille 150 g, chou 100 g, pois chiches 60 g, oignon 1, tomates 2, smen 1 c. à soupe, ras el-hanout, safran', allergens = 'gluten,milk', health_flags = 'starch,red_meat' WHERE business_id = 6 AND name = 'Couscous aux sept légumes' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : semoule de blé dur 300 g, poulet 600 g, oignons caramélisés 300 g, raisins secs 80 g, miel 2 c. à soupe, cannelle, amandes frites 50 g, pois chiches 60 g, smen 1 c. à soupe', allergens = 'gluten,milk,nuts,sulphites', health_flags = 'sugar,starch,fat' WHERE business_id = 6 AND name = 'Couscous tfaya' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : msemen effiloché 4 (farine de blé, semoule), poulet beldi 700 g, lentilles 60 g, oignons 250 g, fenugrec 1 c. à soupe, ras el-hanout, safran, smen 2 c. à soupe', allergens = 'gluten,milk', health_flags = 'starch,salt,fat' WHERE business_id = 6 AND name = 'Rfissa' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : jarret de bœuf 900 g, citron confit 1, ail 1 tête, cumin 1 c. à soupe, safran, smen 1 c. à soupe, huile d''olive 3 c. à soupe, sel', allergens = 'milk', health_flags = 'salt,fat,red_meat' WHERE business_id = 6 AND name = 'Tanjia marrakchia' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 6 : épaule d''agneau 2,5 kg, beurre 80 g, ail 1 tête, cumin et sel servis à part ; pain maison 3 (farine de blé)', allergens = 'milk,gluten', health_flags = 'salt,fat,red_meat' WHERE business_id = 6 AND name = 'Méchoui d''épaule d''agneau' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '500 g (environ 25 fleurs) : farine de blé 250 g, sésame grillé 80 g, amandes 30 g, beurre 30 g, œuf 1, vinaigre, eau de fleur d''oranger, anis, cannelle, safran, miel 200 g, huile de friture', allergens = 'gluten,milk,eggs,nuts,sesame', health_flags = 'sugar,fat' WHERE business_id = 6 AND name = 'Chebakia (500 g)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 (400 g) : mauve (bakoula) 500 g, olives violettes 60 g, citron confit 1/2, ail 3 gousses, persil et coriandre, huile d''olive 3 c. à soupe, cumin, paprika', allergens = NULL, health_flags = 'salt' WHERE business_id = 6 AND name = 'Bakoula' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 4 : 1 poulet fermier entier 1,6 kg, olives vertes 150 g, citrons confits 2, oignons 300 g, ail, beurre 40 g, smen, safran, gingembre, cumin, paprika ; frites maison 400 g', allergens = 'milk', health_flags = 'salt,fat' WHERE business_id = 15 AND name = 'Poulet m''hamer aux olives' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 6 : semoule de blé dur 900 g, agneau 900 g, poulet 1 kg, merguez 6 (bœuf), carottes, navets, courgettes, citrouille et chou 1,8 kg, pois chiches 150 g, tfaya (oignons et raisins secs) 400 g, smen 3 c. à soupe, ras el-hanout', allergens = 'gluten,milk,sulphites', health_flags = 'starch,fat,red_meat,spicy' WHERE business_id = 15 AND name = 'Couscous royal de fête' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 4 : veau 1,4 kg, pruneaux 300 g, amandes émondées frites 100 g, sésame grillé 2 c. à soupe, oignons 400 g, miel 4 c. à soupe, cannelle, safran, gingembre, smen 2 c. à soupe ; 2 œufs durs', allergens = 'milk,nuts,sesame,sulphites,eggs', health_flags = 'sugar,fat,red_meat' WHERE business_id = 15 AND name = 'Tajine de veau aux pruneaux et amandes' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 10 (40 pièces) : 15 cigares à la viande hachée, 15 briouates au poulet, 10 feuilletés au fromage ; feuilles de brick et pâte feuilletée (farine de blé), viande hachée 400 g, poulet 400 g, fromage 250 g, œufs 3, oignon, persil, épices, huile de friture', allergens = 'gluten,milk,eggs', health_flags = 'starch,salt,fat,red_meat' WHERE business_id = 15 AND name = 'Plateau de briouates salées' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 20 (2 kg) : amandes 400 g, noix 300 g, pistaches 300 g, noisettes 200 g, dattes medjool 500 g, nougat aux amandes 300 g', allergens = 'nuts,sulphites', health_flags = 'sugar,fat' WHERE business_id = 15 AND name = 'Plateau de fruits secs' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 bouteille (33 cl), au choix : orange, fraise, mangue ou kiwi pressés, avec un peu de sucre (1 c. à café)', allergens = NULL, health_flags = 'sugar' WHERE business_id = 15 AND name = 'Jus de fruits pour la fête' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '500 g (environ 25 fleurs) : farine de blé 250 g, sésame grillé 80 g, amandes 30 g, beurre 30 g, œuf 1, vinaigre, eau de fleur d''oranger, anis, cannelle, gomme arabique, miel 200 g, huile de friture', allergens = 'gluten,milk,eggs,nuts,sesame', health_flags = 'sugar,fat' WHERE business_id = 16 AND name = 'Chebakia (500 g)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '12 pièces (environ 300 g) : pâte d''amande 180 g (amandes, sucre), farine de blé 80 g, beurre 20 g, œuf 1, eau de fleur d''oranger, cannelle', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar' WHERE business_id = 16 AND name = 'Cornes de gazelle (12 pièces)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '500 g : farine grillée 200 g, amandes grillées 120 g, sésame grillé 80 g, beurre 60 g, miel 40 g, sucre glace, anis, fenouil, cannelle, gomme arabique', allergens = 'gluten,milk,nuts,sesame', health_flags = 'sugar,fat' WHERE business_id = 16 AND name = 'Sellou (500 g)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 kg (environ 45 pièces) : amandes 500 g, sucre 300 g, œufs 3, farine de blé 50 g, zeste de citron, levure, sucre glace, eau de fleur d''oranger', allergens = 'gluten,eggs,nuts', health_flags = 'sugar' WHERE business_id = 16 AND name = 'Ghriba aux amandes (1 kg)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 kg : farine de blé 450 g, sucre 180 g, œufs 3, beurre 80 g, amandes 150 g, raisins secs 100 g, anis, sésame, levure', allergens = 'gluten,milk,eggs,nuts,sesame,sulphites', health_flags = 'sugar' WHERE business_id = 16 AND name = 'Fekkas aux amandes et raisins (1 kg)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 serpent (environ 1 kg, 10 parts) : feuilles de warqa 8 (farine de blé), pâte d''amande 600 g (amandes, sucre), beurre 80 g, cannelle, eau de fleur d''oranger, miel 100 g, œuf 1', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar,fat' WHERE business_id = 16 AND name = 'M''hencha (serpent aux amandes)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '24 pièces (environ 600 g) : feuilles de brick 8 (farine de blé), amandes 300 g, sucre 100 g, beurre 50 g, cannelle, eau de fleur d''oranger, miel 250 g, sésame, huile de friture', allergens = 'gluten,milk,nuts,sesame', health_flags = 'sugar,fat' WHERE business_id = 16 AND name = 'Briouates au miel et amandes (24 pièces)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 kg (environ 40 pièces) : 10 cornes de gazelle, 10 ghriba, 8 briouates au miel, 8 fekkas, 6 makrout (semoule, dattes, miel)', allergens = 'gluten,milk,eggs,nuts,sesame', health_flags = 'sugar,fat' WHERE business_id = 16 AND name = 'Plateau de pâtisseries marocaines (1 kg)' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 bol (40 cl) : poissons de roche 150 g, moules 6, tomates 80 g, oignon, ail, céleri, vermicelles 15 g, chermoula (coriandre, cumin, paprika), safran ; pain grillé 2 tranches (farine de blé)', allergens = 'fish,molluscs,celery,gluten', health_flags = 'seafood,salt' WHERE business_id = 29 AND name = 'Soupe de poisson' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 cassolette : crevettes décortiquées 200 g, ail 3 gousses, piment rouge, huile d''olive 4 c. à soupe, coriandre, paprika, sel ; pain 1 tranche (farine de blé)', allergens = 'crustaceans,gluten', health_flags = 'seafood,spicy,fat' WHERE business_id = 29 AND name = 'Crevettes pil-pil' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 assiette : calamars 220 g, farine de blé 30 g, huile de friture, citron 1/2, persil, sel', allergens = 'molluscs,gluten', health_flags = 'seafood,fat' WHERE business_id = 29 AND name = 'Calamars frits' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : poisson blanc (pageot ou merlan) 700 g, chermoula (coriandre, persil, ail, cumin, paprika, citron), tomates cerises 200 g, pommes de terre 300 g, poivron 1, olives violettes 60 g, citron confit 1/2, huile d''olive 4 c. à soupe', allergens = 'fish', health_flags = 'seafood,salt' WHERE business_id = 29 AND name = 'Tajine de poisson au citron' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : poissons 400 g, gambas 6, langoustines 4, moules 200 g, tomates 300 g, pommes de terre 200 g, carottes 100 g, oignon, ail, céleri, chermoula, safran, huile d''olive', allergens = 'fish,crustaceans,molluscs,celery', health_flags = 'seafood,salt' WHERE business_id = 29 AND name = 'Marmite de la mer' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 : sardines fraîches 6 (environ 350 g), chermoula (coriandre, persil, ail, cumin, paprika, citron), huile d''olive, sel ; salade de tomates 100 g', allergens = 'fish', health_flags = 'seafood' WHERE business_id = 29 AND name = 'Sardines grillées' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 (environ 600 g) : feuilles de brick 6 (farine de blé), crevettes 120 g, calamars 120 g, poisson blanc 120 g, vermicelles de soja 40 g, champignons 60 g, chermoula, fromage râpé 40 g, beurre 20 g', allergens = 'gluten,milk,fish,crustaceans,molluscs,soy', health_flags = 'salt,fat,seafood' WHERE business_id = 29 AND name = 'Pastilla aux fruits de mer' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : demi-homard 1, crabe 1, huîtres de Dakhla 12, crevettes royales 8, bulots 200 g, citrons 2, sauce vinaigrette (moutarde)', allergens = 'crustaceans,molluscs,mustard', health_flags = 'seafood,salt' WHERE business_id = 29 AND name = 'Plateau de fruits de mer' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 : oranges 2 (environ 300 g), cannelle, eau de fleur d''oranger 1 c. à café, sucre glace 1 c. à café, pistaches 10 g', allergens = 'nuts', health_flags = 'sugar' WHERE business_id = 29 AND name = 'Salade d''oranges à la cannelle' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 part : feuilles de brick frites 3 (farine de blé), crème pâtissière 150 g (lait, œufs, sucre, maïzena, fleur d''oranger), pistaches 10 g', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar,fat' WHERE business_id = 29 AND name = 'Pastilla au lait' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '2 boules (120 g) : vanille (lait, crème, sucre, jaunes d''œufs, vanille) et fruits rouges (fraises, framboises, sucre), menthe fraîche', allergens = 'milk,eggs', health_flags = 'sugar' WHERE business_id = 29 AND name = 'Glaces maison' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 verre (30 cl) : 4 oranges pressées, sans sucre ajouté', allergens = NULL, health_flags = 'sugar' WHERE business_id = 29 AND name = 'Jus d''orange pressé' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 verre (35 cl) : avocat 1, lait 20 cl, miel 1 c. à soupe', allergens = 'milk', health_flags = 'sugar,fat' WHERE business_id = 29 AND name = 'Jus d''avocat' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 verre (35 cl) : jus de 2 citrons, menthe fraîche 10 feuilles, sucre 2 c. à café, eau et glace', allergens = NULL, health_flags = 'sugar' WHERE business_id = 29 AND name = 'Limonade à la menthe' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '12 pièces (environ 300 g) : pâte d''amande 190 g (amandes, sucre), farine de blé 70 g, beurre 20 g, œuf 1, eau de fleur d''oranger, gomme arabique', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar' WHERE business_id = 30 AND name = 'Cornes de gazelle fassies' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '24 pièces (environ 600 g) : feuilles de warqa 8 (farine de blé), amandes 300 g, sucre 90 g, beurre 50 g, cannelle, fleur d''oranger, miel 250 g, sésame 30 g, huile de friture', allergens = 'gluten,milk,nuts,sesame', health_flags = 'sugar,fat' WHERE business_id = 30 AND name = 'Briouates fassies au miel' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '12 pièces (environ 500 g) : semoule de blé 250 g, beurre fondu 80 g, pâte de dattes 180 g, cannelle, fleur d''oranger, miel 120 g, sésame, huile de friture', allergens = 'gluten,milk,sesame', health_flags = 'sugar,fat,starch' WHERE business_id = 30 AND name = 'Makrout aux dattes' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '20 pièces (environ 500 g) : sésame grillé 200 g, farine de blé 120 g, sucre 120 g, œufs 2, miel 1 c. à soupe, levure, sucre glace', allergens = 'gluten,eggs,sesame', health_flags = 'sugar' WHERE business_id = 30 AND name = 'Ghriba au sésame' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 kg : farine de blé 450 g, sucre 180 g, œufs 3, beurre 80 g, amandes 200 g, anis, eau de fleur d''oranger, levure', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar' WHERE business_id = 30 AND name = 'Fekkas fassi' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 serpent (environ 1 kg, 10 parts) : feuilles de warqa 8 (farine de blé), pâte d''amande 600 g, beurre 80 g, cannelle, eau de fleur d''oranger, miel 100 g, œuf 1', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar,fat' WHERE business_id = 30 AND name = 'M''hencha fassie' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 12 (1,2 kg, environ 50 pièces) : cornes de gazelle, briouates au miel, ghriba, fekkas, dattes farcies à la pâte d''amande, pistaches', allergens = 'gluten,milk,eggs,nuts,sesame', health_flags = 'sugar,fat' WHERE business_id = 30 AND name = 'Plateau de mariage fassi' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Par invité : 4 feuilletés salés (viande, poulet, fromage), 2 mini-pizzas, 2 brochettes de poulet, 1 verrine de salade, 150 g de fruits frais, 3 petits fours ; farine de blé, œufs, fromage, beurre', allergens = 'gluten,milk,eggs', health_flags = 'starch,fat,salt' WHERE business_id = 31 AND name = 'Buffet de mariage' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 6 : épaule d''agneau 2,5 kg, beurre 80 g, ail, cumin et sel ; haricots verts 500 g, fèves 500 g au cumin ; pain maison 3 (farine de blé)', allergens = 'gluten,milk', health_flags = 'salt,fat,red_meat,fava' WHERE business_id = 31 AND name = 'Méchoui de mariage' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 8 (environ 2 kg) : feuilles de warqa 15 (farine de blé), poulet 1,5 kg, œufs 8, amandes frites 300 g, oignons 600 g, sucre glace 60 g, cannelle, safran, beurre 100 g, eau de fleur d''oranger', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar,starch,fat' WHERE business_id = 31 AND name = 'Pastilla royale au poulet' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 10 (3 kg) : ananas, melon, pastèque, fraises, raisin, kiwi, mangue et oranges de saison, découpés', allergens = NULL, health_flags = 'sugar' WHERE business_id = 31 AND name = 'Plateau de fruits de fête' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 40 (environ 5 kg, 3 étages) : génoise (farine de blé, œufs, sucre), crème au beurre ou chantilly, fourrage au choix (fraise, chocolat ou pistache), fleurs en pâte à sucre', allergens = 'gluten,milk,eggs', health_flags = 'sugar,fat' WHERE business_id = 31 AND name = 'Gâteau de mariage' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Par invité : 2 verres de thé à la menthe (thé vert gunpowder, menthe fraîche, sucre 10 g), service par un serveur en tenue', allergens = NULL, health_flags = 'sugar,caffeine' WHERE business_id = 31 AND name = 'Service du thé à la marocaine' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 1 : 2 brochettes de bœuf (150 g) et 2 de kefta (150 g), oignon, persil, cumin, paprika, sel ; pain 1/2 (farine de blé)', allergens = 'gluten', health_flags = 'salt,red_meat' WHERE business_id = 33 AND name = 'Brochettes grillées de Jemaa el-Fna' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '4 beignets (environ 250 g) : pommes de terre 200 g, œuf 1, persil, ail, cumin, curcuma, farine 1 c. à soupe, huile de friture', allergens = 'eggs,gluten', health_flags = 'starch,fat' WHERE business_id = 33 AND name = 'Maakouda' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 galette (120 g) : semoule fine 80 g, beurre 15 g, lait 5 cl, levure, sucre, sel ; servie avec beurre 10 g et miel 15 g', allergens = 'gluten,milk', health_flags = 'sugar,starch,fat' WHERE business_id = 33 AND name = 'Harcha' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 pièce (200 g) : farine de blé et semoule 100 g, viande hachée de bœuf 60 g, oignon 40 g, persil, cumin, paprika, beurre et huile', allergens = 'gluten,milk', health_flags = 'starch,fat,red_meat' WHERE business_id = 33 AND name = 'Msemen farci' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 bol (25 cl) : escargots 150 g, bouillon aux quatorze épices (anis, réglisse, thym, menthe sauvage, écorce d''orange, piment…), sel', allergens = 'molluscs', health_flags = 'spicy,salt' WHERE business_id = 33 AND name = 'Babbouche' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : jarret de bœuf 900 g, citron confit 1, ail 1 tête, cumin 1 c. à soupe, safran, smen 1 c. à soupe, huile 3 c. à soupe ; pain 2 (farine de blé)', allergens = 'milk,gluten', health_flags = 'salt,fat,red_meat' WHERE business_id = 33 AND name = 'Tanjia de la place' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 sandwich : pain rond 1 (farine de blé), kefta grillée 150 g (bœuf, oignon, persil, cumin), tomates 50 g, oignon, sauce piquante (harissa)', allergens = 'gluten', health_flags = 'spicy,red_meat,starch,salt' WHERE business_id = 33 AND name = 'Sandwich kefta' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '3 beignets (environ 180 g) : farine de blé 100 g, levure, sel, eau, huile de friture, sucre 1 c. à soupe', allergens = 'gluten', health_flags = 'starch,fat,sugar' WHERE business_id = 33 AND name = 'Sfenj' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 verre (30 cl) : 4 oranges pressées minute, sans sucre ajouté', allergens = NULL, health_flags = 'sugar' WHERE business_id = 33 AND name = 'Jus d''orange de la place' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '12 pièces (environ 350 g) : pâte d''amande 170 g, farine de blé 70 g, beurre 20 g, œuf 1, chocolat noir 60 g (contient du soja), sésame grillé 10 g', allergens = 'gluten,milk,eggs,nuts,sesame,soy', health_flags = 'sugar,fat' WHERE business_id = 34 AND name = 'Cornes de gazelle au chocolat' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '4 tartelettes (environ 320 g) : pâte sablée (farine de blé, beurre, sucre, œuf), crème d''amande 120 g (amandes, beurre, sucre, œuf), amandes effilées 20 g', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar,fat' WHERE business_id = 34 AND name = 'Tartelettes aux amandes' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '12 macarons (environ 180 g) : poudre d''amande, sucre, blancs d''œufs ; ganaches framboise, citron, pistache et chocolat (crème, beurre)', allergens = 'nuts,eggs,milk', health_flags = 'sugar' WHERE business_id = 34 AND name = 'Macarons' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 10 (30 pièces) : 6 mini-tiramisus, 6 tartelettes au citron, 6 choux à la crème, 6 brownies aux noix, 6 verrines aux fruits ; farine de blé, œufs, lait, beurre, sucre, mascarpone, café', allergens = 'gluten,milk,eggs,nuts', health_flags = 'sugar,fat,caffeine' WHERE business_id = 34 AND name = 'Plateau de mignardises' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 (environ 350 g) : génoise (farine de blé, œufs, sucre), crème chantilly ou crème au beurre, fruits ou chocolat au choix, message en pâte à sucre', allergens = 'gluten,milk,eggs', health_flags = 'sugar,fat' WHERE business_id = 34 AND name = 'Mini-gâteau personnalisé' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = '1 boîte : 2 macarons (environ 30 g) à la poudre d''amande, sucre, blancs d''œufs et ganache au choix', allergens = 'nuts,eggs,milk', health_flags = 'sugar' WHERE business_id = 34 AND name = 'Boîte cadeau de macarons' AND ingredients IS NULL;
UPDATE food_dishes SET ingredients = 'Pour 2 : plateau miroir décoré de roses fraîches, couteau, pelle et 2 verres ; gâteau des fiançailles à part (génoise, crème, fruits)', allergens = 'gluten,milk,eggs', health_flags = 'sugar' WHERE business_id = 34 AND name = 'Plateau de fiançailles' AND ingredients IS NULL;
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags) VALUES
  (UUID(), 6, 'Pastilla au poulet et amandes', 'Feuilles de warqa, poulet au safran, œufs, amandes et sucre glace à la cannelle.', 'pastilla', 'Fès', 180.00, 4, 24, 0, 0, 1, 120, UTC_TIMESTAMP(), 'Pour 4 (environ 1,2 kg) : feuilles de warqa 10 (farine de blé), poulet 900 g, œufs 5, amandes frites 200 g, oignons 400 g, sucre glace 40 g, cannelle, safran, beurre 60 g, eau de fleur d''oranger', 'gluten,milk,eggs,nuts', 'sugar,starch,fat'),
  (UUID(), 6, 'Couscous royal', 'Semoule fine, agneau, poulet et merguez, sept légumes et tfaya aux raisins secs.', 'couscous', 'Fès', 160.00, 2, 12, 0, 1, 1, 121, UTC_TIMESTAMP(), 'Pour 2 : semoule de blé dur 300 g, agneau 250 g, poulet 300 g, merguez 2 (bœuf), carottes, navets, courgettes et citrouille 500 g, pois chiches 60 g, tfaya (oignons, raisins secs, cannelle) 150 g, smen 1 c. à soupe, ras el-hanout', 'gluten,milk,sulphites', 'starch,fat,red_meat,spicy'),
  (UUID(), 6, 'Tajine d''agneau aux coings', 'Agneau confit et quartiers de coing caramélisés au miel et à la cannelle, à la fassie.', 'tajine', 'Fès', 150.00, 2, 0, 0, 0, 1, 122, UTC_TIMESTAMP(), 'Pour 2 : épaule d''agneau 700 g, coings 2 (environ 400 g), oignons 200 g, miel 2 c. à soupe, sucre 1 c. à soupe, cannelle, safran, gingembre, smen 1 c. à soupe, sésame grillé', 'milk,sesame', 'sugar,fat,red_meat'),
  (UUID(), 6, 'Tajine de bœuf aux petits pois et artichauts', 'Bœuf mijoté au citron confit, petits pois et cœurs d''artichauts, comme à Fès au printemps.', 'tajine', 'Fès', 130.00, 2, 0, 0, 0, 1, 123, UTC_TIMESTAMP(), 'Pour 2 : bœuf 600 g, petits pois 250 g, cœurs d''artichauts 4, citron confit 1/2, olives violettes 50 g, oignon 1, ail, gingembre, safran, curcuma, huile d''olive 3 c. à soupe', NULL, 'salt,red_meat'),
  (UUID(), 6, 'Cigares à la viande (10 pièces)', 'Feuilles de brick roulées en cigares, viande hachée aux épices et persil, frites.', 'starter', 'Fès', 55.00, 2, 0, 0, 1, 1, 124, UTC_TIMESTAMP(), '10 pièces (environ 300 g) : feuilles de brick 5 (farine de blé), viande hachée de bœuf 200 g, oignon 1, œuf 1, persil et coriandre, cumin, paprika, cannelle, huile de friture', 'gluten,eggs', 'starch,fat,red_meat'),
  (UUID(), 6, 'Hssoua belboula', 'Soupe d''orge concassée au lait et à l''anis, la soupe du soir des maisons fassies.', 'soup', 'Fès', 20.00, 1, 0, 1, 0, 1, 125, UTC_TIMESTAMP(), '1 bol (35 cl) : orge concassée (belboula) 50 g, lait 15 cl, eau, beurre 10 g, anis vert, sel', 'gluten,milk', 'starch'),
  (UUID(), 29, 'Tajine de calamars à la tomate', 'Calamars d''Agadir mijotés dans une sauce tomate à la chermoula et aux olives.', 'tajine', 'Agadir', 120.00, 2, 0, 0, 1, 1, 126, UTC_TIMESTAMP(), 'Pour 2 : calamars 600 g, tomates 400 g, poivron 1, oignon 1, ail 3 gousses, chermoula (coriandre, persil, cumin, paprika, citron), olives violettes 60 g, piment, huile d''olive 4 c. à soupe', 'molluscs', 'seafood,salt,spicy'),
  (UUID(), 29, 'Briouates aux crevettes (8 pièces)', 'Triangles de brick croustillants aux crevettes, vermicelles et chermoula.', 'starter', 'Agadir', 60.00, 2, 0, 0, 1, 1, 127, UTC_TIMESTAMP(), '8 pièces (environ 280 g) : feuilles de brick 4 (farine de blé), crevettes 150 g, vermicelles de soja 30 g, chermoula, fromage râpé 20 g, huile de friture', 'gluten,crustaceans,soy,milk', 'seafood,fat,starch'),
  (UUID(), 33, 'Harira de la place', 'La harira des stands de Jemaa el-Fna, servie avec dattes et un morceau de chebakia.', 'soup', 'Marrakech', 15.00, 1, 0, 0, 0, 1, 128, UTC_TIMESTAMP(), '1 bol (30 cl) : tomates 120 g, lentilles 20 g, pois chiches 20 g, bœuf 25 g, céleri, coriandre et persil, oignon, farine de blé 10 g, vermicelles 10 g, smen, épices ; 2 dattes et 1 chebakia', 'gluten,milk,celery,eggs,sesame', 'starch,salt,red_meat,sugar'),
  (UUID(), 33, 'Tajine berbère aux légumes', 'Légumes rangés en pyramide, cuits lentement à l''huile d''olive et aux épices de l''Atlas.', 'tajine', 'Marrakech', 60.00, 1, 0, 1, 0, 1, 129, UTC_TIMESTAMP(), 'Pour 1 : pommes de terre 150 g, carottes 100 g, courgette 100 g, tomate 1, poivron 1/2, oignon 1/2, petits pois 50 g, olives 30 g, huile d''olive 2 c. à soupe, cumin, paprika, curcuma, coriandre', NULL, NULL),
  (UUID(), 33, 'Cigares au poulet (6 pièces)', 'Cigares de brick au poulet et au fromage, à manger chauds sur la place.', 'starter', 'Marrakech', 30.00, 1, 0, 0, 0, 1, 130, UTC_TIMESTAMP(), '6 pièces (environ 180 g) : feuilles de brick 3 (farine de blé), poulet 100 g, fromage fondu 30 g, œuf 1, persil, curcuma, poivre, huile de friture', 'gluten,milk,eggs', 'starch,fat'),
  (UUID(), 16, 'Krichlat au sésame (500 g)', 'Petits biscuits ronds de Tétouan au sésame et à l''anis, pour le thé.', 'pastry', 'Tétouan', 60.00, 6, 24, 1, 0, 1, 131, UTC_TIMESTAMP(), '500 g (environ 60 pièces) : farine de blé 250 g, sésame grillé 70 g, sucre 80 g, huile 6 cl, œuf 1, anis vert, levure, eau de fleur d''oranger', 'gluten,eggs,sesame', 'sugar'),
  (UUID(), 16, 'Ghriba bahla (1 kg)', 'Sablés marocains craquelés qui fondent en bouche, au beurre et à la vanille.', 'pastry', 'Tétouan', 140.00, 10, 24, 1, 0, 1, 132, UTC_TIMESTAMP(), '1 kg (environ 50 pièces) : farine de blé 450 g, beurre 200 g, sucre glace 200 g, huile 10 cl, sésame grillé 30 g, levure, vanille', 'gluten,milk,sesame', 'sugar,fat'),
  (UUID(), 30, 'Sellou fassi (500 g)', 'Le sellou des maisons de Fès, aux amandes et au sésame, servi en dôme.', 'pastry', 'Fès', 85.00, 6, 24, 1, 0, 1, 133, UTC_TIMESTAMP(), '500 g : farine grillée 200 g, amandes grillées 140 g, sésame grillé 70 g, beurre 60 g, miel 30 g, sucre glace, anis, fenouil, cannelle, gomme arabique', 'gluten,milk,nuts,sesame', 'sugar,fat'),
  (UUID(), 30, 'Chebakia fassia (500 g)', 'Fleurs de pâte au sésame, frites et trempées dans le miel à la fleur d''oranger.', 'pastry', 'Fès', 75.00, 4, 24, 1, 0, 1, 134, UTC_TIMESTAMP(), '500 g (environ 25 fleurs) : farine de blé 250 g, sésame grillé 80 g, amandes 30 g, beurre 30 g, œuf 1, vinaigre, fleur d''oranger, anis, safran, miel 200 g, huile de friture', 'gluten,milk,eggs,nuts,sesame', 'sugar,fat'),
  (UUID(), 34, 'Fekkas au chocolat et noisettes (500 g)', 'Fekkas croquants revisités aux pépites de chocolat et aux noisettes.', 'pastry', 'Casablanca', 75.00, 6, 24, 1, 0, 1, 135, UTC_TIMESTAMP(), '500 g : farine de blé 220 g, sucre 90 g, œufs 2, beurre 40 g, noisettes 80 g, pépites de chocolat 60 g (contient du soja), levure, vanille', 'gluten,milk,eggs,nuts,soy', 'sugar,fat'),
  (UUID(), 15, 'Pastilla au poulet de fête (pour 10)', 'Grande pastilla au poulet, amandes et cannelle, dorée pour la table d''honneur.', 'pastilla', 'Casablanca', 450.00, 10, 48, 0, 0, 1, 136, UTC_TIMESTAMP(), 'Pour 10 (environ 2,5 kg) : feuilles de warqa 18 (farine de blé), poulet 2 kg, œufs 10, amandes frites 350 g, oignons 800 g, sucre glace 70 g, cannelle, safran, beurre 120 g, eau de fleur d''oranger', 'gluten,milk,eggs,nuts', 'sugar,starch,fat'),
  (UUID(), 15, 'Harira de fête (pour 10)', 'Grande marmite de harira avec dattes et chebakia, pour les soirées de Ramadan et les fêtes.', 'soup', 'Casablanca', 220.00, 10, 24, 0, 0, 1, 137, UTC_TIMESTAMP(), 'Pour 10 (3,5 litres) : tomates 1,5 kg, lentilles 200 g, pois chiches 200 g, agneau 300 g, céleri, coriandre et persil, oignons, farine de blé 100 g, vermicelles 100 g, smen, épices ; 20 dattes et 10 chebakia', 'gluten,milk,celery,eggs,sesame', 'starch,salt,red_meat,sugar'),
  (UUID(), 31, 'Tajine d''agneau aux artichauts et petits pois (pour 6)', 'Agneau mijoté, cœurs d''artichauts et petits pois au citron confit, en grand plat de service.', 'tajine', 'Marrakech', 520.00, 6, 48, 0, 0, 1, 138, UTC_TIMESTAMP(), 'Pour 6 : épaule d''agneau 1,8 kg, cœurs d''artichauts 10, petits pois 600 g, citrons confits 2, olives violettes 120 g, oignons 400 g, ail, gingembre, safran, huile d''olive 8 c. à soupe', NULL, 'salt,red_meat'),
  (UUID(), 31, 'Cigares et briouates assortis (40 pièces)', 'Plateau salé pour le cocktail : cigares à la viande, briouates au poulet et aux crevettes.', 'starter', 'Marrakech', 240.00, 10, 48, 0, 0, 1, 139, UTC_TIMESTAMP(), '40 pièces : 15 cigares à la viande hachée, 15 briouates au poulet, 10 briouates aux crevettes ; feuilles de brick (farine de blé), viande hachée 300 g, poulet 300 g, crevettes 200 g, œufs 2, oignon, persil, épices, huile de friture', 'gluten,eggs,crustaceans', 'starch,fat,red_meat,seafood');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at, n.ingredients, n.allergens, n.health_flags
FROM demo_new_dishes n WHERE NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;

-- Menus des chefs à domicile : plus de plats, avec la composition de chacun.
UPDATE chef_menus SET courses = 'Assortiment de 7 salades marocaines : zaalouk, taktouka, carottes au cumin, betteraves, courgettes, poivrons grillés, bakoula
Briouates à la viande hachée et au fromage (2 par personne)
Pastilla au pigeon : warqa, pigeon, oignons, œufs, amandes, cannelle, sucre glace
Pastilla aux fruits de mer : crevettes, calamars, poisson blanc, vermicelles, chermoula
Tajine d''agneau aux pruneaux, amandes grillées et sésame
Tajine de poulet au citron confit et olives violettes
Tajine d''agneau aux coings caramélisés
Couscous fassi aux sept légumes et tfaya (oignons, raisins secs, cannelle)
Pain maison et khobz au cumin
Oranges à la cannelle et à la fleur d''oranger
Pastilla au lait et aux amandes
Assiette de pâtisseries fassies : cornes de gazelle, briouates au miel, ghriba
Thé à la menthe servi à la théière' WHERE business_id = 7 AND title = 'Dîner fassi';
UPDATE chef_menus SET courses = 'Harira : tomates, lentilles, pois chiches, agneau, céleri, coriandre, vermicelles
Dattes medjool et lait frais
Chebakia au miel et sésame
Sellou aux amandes et sésame
Œufs durs au cumin et sel
Msemen nature et msemen farci à la viande
Baghrir au beurre et au miel
Harcha et pain maison
Briouates au poulet et cigares à la viande hachée
Batbout farci (thon, œuf, olives)
Tajine de poulet au citron confit et olives
Jben (fromage frais), olives et huile d''olive
Jus d''orange pressé et jus d''avocat aux dattes
Thé à la menthe et café au lait' WHERE business_id = 7 AND title = 'Ftour royal';
UPDATE chef_menus SET courses = 'Bissara : fèves sèches, ail, huile d''olive, cumin, paprika
Pain chaud du four du quartier et pain d''orge
Msemen et beghrir au beurre et au miel
Œufs au khlii (viande séchée)
Jben, olives noires et huile d''olive de Chefchaouen
Amlou : amandes, huile d''argan, miel
Oranges pressées
Thé à la menthe' WHERE business_id = 32 AND title = 'Bissara et pain du matin';
UPDATE chef_menus SET courses = 'Salade marocaine : tomates, concombre, oignon, persil, citron
Zaalouk et taktouka
Soupe de poisson au safran
Calamars frits et citron
Briouates aux crevettes
Poisson au four (dorade ou pageot) à la chermoula, pommes de terre, tomates, poivrons et olives
Tajine de sardines kefta à la sauce tomate
Riz aux fruits de mer
Pain maison
Oranges à la cannelle
Thé à la menthe' WHERE business_id = 32 AND title = 'Poisson de Tanger au four';
UPDATE chef_menus SET courses = 'Salade marocaine
Zaalouk aux aubergines
Maakouda (beignets de pommes de terre)
Tajine de kefta aux œufs : bœuf haché, tomates, oignon, cumin, persil
Tajine de poulet aux olives et frites maison
Brochettes de kefta grillées
Pain maison
Fruits de saison
Thé à la menthe' WHERE business_id = 32 AND title = 'Tajine de kefta en famille';
UPDATE chef_menus SET courses = 'Salade marocaine : tomates, concombre, oignon, persil
Zaalouk : aubergines grillées, tomates, ail, cumin
Taktouka : poivrons grillés et tomates
Carottes au cumin et à la coriandre
Betteraves à la fleur d''oranger
Courgettes chermoula
Bakoula : mauve, olives, citron confit
Salade de lentilles et de pois chiches
Salade d''oranges et olives noires
Pain maison et pain d''orge
Thé à la menthe' WHERE business_id = 32 AND title = 'Déjeuner de salades marocaines';
UPDATE chef_menus SET courses = 'Bissara à l''huile d''olive
Assortiment de salades marocaines
Briouates au fromage et cigares à la viande
Pastilla aux fruits de mer
Poisson au four à la chermoula
Tajine de kefta aux œufs
Tajine d''agneau aux artichauts et petits pois
Couscous aux sept légumes
Pain maison
Pâtisseries du Nord : krichlat, ghriba, cornes de gazelle
Oranges à la cannelle
Thé à la menthe' WHERE business_id = 32 AND title = 'Dîner du Nord';

-- Prix des menus des chefs relevés : les menus ont maintenant beaucoup plus de plats.
UPDATE chef_menus SET price_per_guest = CASE title
  WHEN 'Dîner fassi' THEN 650.00
  WHEN 'Ftour royal' THEN 450.00
  WHEN 'Bissara et pain du matin' THEN 190.00
  WHEN 'Poisson de Tanger au four' THEN 480.00
  WHEN 'Tajine de kefta en famille' THEN 330.00
  WHEN 'Déjeuner de salades marocaines' THEN 250.00
  WHEN 'Dîner du Nord' THEN 620.00
  ELSE price_per_guest END
WHERE business_id IN (7, 32);

-- Prix des grandes tables des chefs relevés une seconde fois (tables très garnies).
UPDATE chef_menus SET price_per_guest = CASE title
  WHEN 'Dîner fassi' THEN 1000.00
  WHEN 'Ftour royal' THEN 1000.00
  WHEN 'Dîner du Nord' THEN 950.00
  WHEN 'Poisson de Tanger au four' THEN 750.00
  WHEN 'Tajine de kefta en famille' THEN 500.00
  WHEN 'Déjeuner de salades marocaines' THEN 450.00
  WHEN 'Bissara et pain du matin' THEN 300.00
  ELSE price_per_guest END
WHERE business_id IN (7, 32);

-- Prix des menus des chefs ramenés à un niveau raisonnable (par invité).
UPDATE chef_menus SET price_per_guest = CASE title
  WHEN 'Dîner fassi' THEN 700.00
  WHEN 'Ftour royal' THEN 600.00
  WHEN 'Dîner du Nord' THEN 650.00
  WHEN 'Poisson de Tanger au four' THEN 550.00
  WHEN 'Tajine de kefta en famille' THEN 380.00
  WHEN 'Déjeuner de salades marocaines' THEN 300.00
  WHEN 'Bissara et pain du matin' THEN 220.00
  ELSE price_per_guest END
WHERE business_id IN (7, 32);

-- Prix des menus des chefs : entre 1000 et 2000 MAD pour toute la table (prix par invité × invités minimum).
UPDATE chef_menus SET price_per_guest = CASE title
  WHEN 'Dîner fassi' THEN 500.00
  WHEN 'Ftour royal' THEN 330.00
  WHEN 'Dîner du Nord' THEN 300.00
  WHEN 'Poisson de Tanger au four' THEN 400.00
  WHEN 'Tajine de kefta en famille' THEN 300.00
  WHEN 'Déjeuner de salades marocaines' THEN 250.00
  WHEN 'Bissara et pain du matin' THEN 250.00
  ELSE price_per_guest END
WHERE business_id IN (7, 32);

-- ---------------------------------------------------------------------
-- Offres spéciales (module 44) : quelques articles seulement, pas tout.
-- Nouvel an 2027 (en cours), puis Ramadan et Aïd el-Fitr 2027 (à venir).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO special_offers (public_id, business_id, item_type, item_id, occasion, percent_off, starts_on, ends_on)
SELECT UUID(), v.business_id, 'vehicle', v.id, 'new_year', 15, '2026-12-20', '2027-01-10' FROM car_rental_vehicles v WHERE v.id IN (26, 12);
INSERT IGNORE INTO special_offers (public_id, business_id, item_type, item_id, occasion, percent_off, starts_on, ends_on)
SELECT UUID(), i.business_id, 'rental_item', i.id, 'new_year', 20, '2026-12-20', '2027-01-10' FROM rental_items i WHERE i.id IN (7, 57, 69, 226);
INSERT IGNORE INTO special_offers (public_id, business_id, item_type, item_id, occasion, percent_off, starts_on, ends_on)
SELECT UUID(), i.business_id, 'rental_item', i.id, 'eid_fitr', 25, '2027-03-05', '2027-03-12' FROM rental_items i WHERE i.id IN (2, 61);
INSERT IGNORE INTO special_offers (public_id, business_id, item_type, item_id, occasion, percent_off, starts_on, ends_on)
SELECT UUID(), s.business_id, 'appointment_service', s.id, 'new_year', 15, '2026-12-20', '2027-01-10'
FROM appointment_services s WHERE s.id IN (SELECT MIN(x.id) FROM appointment_services x WHERE x.business_id IN (25, 26, 45, 27) AND x.is_active = 1 GROUP BY x.business_id);
INSERT IGNORE INTO special_offers (public_id, business_id, item_type, item_id, occasion, percent_off, starts_on, ends_on)
SELECT UUID(), d.business_id, 'food_dish', d.id, 'new_year', 10, '2026-12-20', '2027-01-10' FROM food_dishes d
WHERE (d.business_id = 6 AND d.name = 'Couscous royal') OR (d.business_id = 34 AND d.name = 'Macarons') OR (d.business_id = 15 AND d.name = 'Plateau de briouates salées');
INSERT IGNORE INTO special_offers (public_id, business_id, item_type, item_id, occasion, percent_off, starts_on, ends_on)
SELECT UUID(), d.business_id, 'food_dish', d.id, 'ramadan', 20, '2027-02-08', '2027-03-09' FROM food_dishes d
WHERE (d.business_id = 6 AND d.name = 'Harira') OR (d.business_id = 16 AND d.name = 'Chebakia (500 g)');

-- Plat ajouté à Dar Bahr (Agadir) pour la photo de crevettes à la tomate.
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags)
SELECT UUID(), 29, 'Tajine de crevettes à la tomate', 'Crevettes d''Agadir mijotées en tajine dans une sauce tomate à l''ail, au paprika et au citron.', 'tajine', 'Agadir', 130.00, 2, 0, 0, 2, 1, 128, UTC_TIMESTAMP(), 'Pour 2 : crevettes décortiquées 500 g, tomates 400 g, ail 4 gousses, paprika, cumin, piment, persil, citron 1, huile d''olive 4 c. à soupe ; pain 1 (farine de blé)', 'crustaceans,gluten', 'seafood,spicy,salt'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 29) AND NOT EXISTS (SELECT 1 FROM food_dishes WHERE business_id = 29 AND name = 'Tajine de crevettes à la tomate');

-- Plats les plus commandés : commandes livrées de démonstration (3 par plat, il y a 1 à 3 semaines).
-- L'étiquette « Plat le plus commandé » vient des vraies commandes livrées (environ 5 % de la carte).
CREATE TEMPORARY TABLE demo_popular (business_id INT UNSIGNED, dish_name VARCHAR(120), qty SMALLINT UNSIGNED) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
INSERT INTO demo_popular VALUES
  (6, 'Pastilla au poulet et amandes', 1), (15, 'Poulet m''hamer aux olives', 1), (16, 'Chebakia (500 g)', 2),
  (29, 'Crevettes pil-pil', 1), (30, 'Cornes de gazelle fassies', 1), (31, 'Pastilla royale au poulet', 1),
  (33, 'Brochettes grillées de Jemaa el-Fna', 2), (34, 'Macarons', 1);
CREATE TEMPORARY TABLE demo_popular_orders AS
SELECT x.*, CONCAT_WS('-', SUBSTRING(x.h, 1, 8), SUBSTRING(x.h, 9, 4), SUBSTRING(x.h, 13, 4), SUBSTRING(x.h, 17, 4), SUBSTRING(x.h, 21, 12)) AS public_id
FROM (SELECT d.id AS dish_id, d.business_id, d.name, d.price, p.qty, k.n,
             MD5(CONCAT('synkra-popular-', p.business_id, '-', p.dish_name, '-', k.n)) AS h
      FROM demo_popular p
      JOIN food_dishes d ON d.business_id = p.business_id AND d.name = p.dish_name
      JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3) k) x;
INSERT IGNORE INTO food_orders (public_id, business_id, client_user_id, fulfillment, requested_for, contact_phone, subtotal, delivery_fee, total, currency, status, status_changed_at, created_at)
SELECT o.public_id, o.business_id, u.id, 'pickup', UTC_TIMESTAMP() - INTERVAL (o.n * 7) DAY, '0600000000',
       o.price * o.qty, 0, o.price * o.qty, 'MAD', 'completed', UTC_TIMESTAMP() - INTERVAL (o.n * 7) DAY, UTC_TIMESTAMP() - INTERVAL (o.n * 7 + 1) DAY
FROM demo_popular_orders o JOIN users u ON u.email = 'client@synkra.test';
INSERT INTO food_order_items (order_id, dish_id, dish_name, unit_price, quantity, line_total)
SELECT f.id, o.dish_id, o.name, o.price, o.qty, o.price * o.qty
FROM demo_popular_orders o JOIN food_orders f ON f.public_id = o.public_id COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (SELECT 1 FROM food_order_items i WHERE i.order_id = f.id);
DROP TEMPORARY TABLE demo_popular_orders;
DROP TEMPORARY TABLE demo_popular;

-- « Le plus réservé » : 3 réservations passées et terminées pour un article de chaque entreprise
-- (voitures, caftans, vélos, hammam, studio, chauffeur, excursions). L'étiquette vient des vraies réservations terminées.
CREATE TEMPORARY TABLE demo_k (n TINYINT UNSIGNED);
INSERT INTO demo_k VALUES (1), (2), (3);
SET @demo_client = (SELECT id FROM users WHERE email = 'client@synkra.test');

INSERT IGNORE INTO car_rental_bookings (public_id, business_id, vehicle_id, client_user_id, pickup_at, return_at, rental_days, driver_name, driver_birth_date,
    license_number, license_issued_on, contact_phone, daily_price, rental_amount, total_price, currency, status)
SELECT CONCAT_WS('-', SUBSTRING(x.h, 1, 8), SUBSTRING(x.h, 9, 4), SUBSTRING(x.h, 13, 4), SUBSTRING(x.h, 17, 4), SUBSTRING(x.h, 21, 12)),
       x.business_id, x.id, @demo_client, UTC_TIMESTAMP() - INTERVAL (x.n * 10 + 2) DAY, UTC_TIMESTAMP() - INTERVAL (x.n * 10) DAY, 2,
       'Client de démonstration', '1990-01-01', 'DEMO-0000', '2012-01-01', '0600000000', x.daily_price, x.daily_price * 2, x.daily_price * 2, x.currency, 'returned'
FROM (SELECT v.id, v.business_id, v.daily_price, v.currency, k.n, MD5(CONCAT('synkra-popular-car-', v.id, '-', k.n)) AS h
      FROM car_rental_vehicles v JOIN demo_k k
      WHERE v.id = (SELECT MIN(v2.id) FROM car_rental_vehicles v2 WHERE v2.business_id = v.business_id AND v2.status = 'available')) x
WHERE @demo_client IS NOT NULL;

INSERT IGNORE INTO rental_item_bookings (public_id, business_id, item_id, item_name, client_user_id, start_date, end_date, days, unit_price, total_price, currency, contact_phone, status)
SELECT CONCAT_WS('-', SUBSTRING(x.h, 1, 8), SUBSTRING(x.h, 9, 4), SUBSTRING(x.h, 13, 4), SUBSTRING(x.h, 17, 4), SUBSTRING(x.h, 21, 12)),
       x.business_id, x.id, x.name, @demo_client, CURDATE() - INTERVAL (x.n * 10 + 1) DAY, CURDATE() - INTERVAL (x.n * 10) DAY, 2,
       x.daily_price, x.daily_price * 2, x.currency, '0600000000', 'returned'
FROM (SELECT i.id, i.business_id, i.name, i.daily_price, i.currency, k.n, MD5(CONCAT('synkra-popular-item-', i.id, '-', k.n)) AS h
      FROM rental_items i JOIN demo_k k
      WHERE i.id = (SELECT MIN(i2.id) FROM rental_items i2 WHERE i2.business_id = i.business_id AND i2.is_active = 1)) x
WHERE @demo_client IS NOT NULL;

INSERT IGNORE INTO appointments (public_id, business_id, service_id, client_user_id, starts_at, ends_at, service_name, price, currency, contact_phone, status)
SELECT CONCAT_WS('-', SUBSTRING(x.h, 1, 8), SUBSTRING(x.h, 9, 4), SUBSTRING(x.h, 13, 4), SUBSTRING(x.h, 17, 4), SUBSTRING(x.h, 21, 12)),
       x.business_id, x.id, @demo_client, x.starts_at, x.starts_at + INTERVAL x.duration_minutes MINUTE, x.name, x.price, x.currency, '0600000000', 'completed'
FROM (SELECT s.id, s.business_id, s.name, s.price, s.currency, s.duration_minutes, k.n,
             TIMESTAMP(CURDATE() - INTERVAL (k.n * 9) DAY, '10:00:00') AS starts_at, MD5(CONCAT('synkra-popular-appt-', s.id, '-', k.n)) AS h
      FROM appointment_services s JOIN demo_k k
      WHERE s.id = (SELECT MIN(s2.id) FROM appointment_services s2 WHERE s2.business_id = s.business_id AND s2.is_active = 1)) x
WHERE @demo_client IS NOT NULL;

INSERT IGNORE INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity)
SELECT CONCAT_WS('-', SUBSTRING(x.h, 1, 8), SUBSTRING(x.h, 9, 4), SUBSTRING(x.h, 13, 4), SUBSTRING(x.h, 17, 4), SUBSTRING(x.h, 21, 12)),
       x.id, x.business_id, TIMESTAMP(CURDATE() - INTERVAL (x.n * 8) DAY, '09:00:00'), x.max_group
FROM (SELECT e.id, e.business_id, e.max_group, k.n, MD5(CONCAT('synkra-popular-session-', e.id, '-', k.n)) AS h
      FROM experiences e JOIN demo_k k
      WHERE e.id = (SELECT MIN(e2.id) FROM experiences e2 WHERE e2.business_id = e.business_id AND e2.is_active = 1)) x;
INSERT IGNORE INTO experience_bookings (public_id, business_id, session_id, client_user_id, participants, price_per_person, total_price, currency, contact_phone, status)
SELECT CONCAT_WS('-', SUBSTRING(x.h, 1, 8), SUBSTRING(x.h, 9, 4), SUBSTRING(x.h, 13, 4), SUBSTRING(x.h, 17, 4), SUBSTRING(x.h, 21, 12)),
       x.business_id, x.session_id, @demo_client, 2, x.price_per_person, x.price_per_person * 2, x.currency, '0600000000', 'confirmed'
FROM (SELECT s.id AS session_id, e.business_id, e.price_per_person, e.currency, MD5(CONCAT('synkra-popular-expbooking-', s.id)) AS h
      FROM experience_sessions s JOIN experiences e ON e.id = s.experience_id JOIN demo_k k
      WHERE s.public_id = CONCAT_WS('-', SUBSTRING(MD5(CONCAT('synkra-popular-session-', e.id, '-', k.n)), 1, 8), SUBSTRING(MD5(CONCAT('synkra-popular-session-', e.id, '-', k.n)), 9, 4),
            SUBSTRING(MD5(CONCAT('synkra-popular-session-', e.id, '-', k.n)), 13, 4), SUBSTRING(MD5(CONCAT('synkra-popular-session-', e.id, '-', k.n)), 17, 4),
            SUBSTRING(MD5(CONCAT('synkra-popular-session-', e.id, '-', k.n)), 21, 12)) COLLATE utf8mb4_unicode_ci) x
WHERE @demo_client IS NOT NULL;
DROP TEMPORARY TABLE demo_k;

-- Activités : programme heure par heure, restaurant partenaire pour le repas, guide.
UPDATE experiences SET program = '09:00 — Rendez-vous place Jemaa el-Fna, thé à la menthe
09:20 — Visite du souk aux épices avec la cheffe : ras el-hanout, safran, cumin
10:15 — Achat des légumes et de la viande au marché
10:45 — Arrivée au riad, lavage des mains et tablier
11:00 — Préparation de la marinade et montage du tajine
11:45 — Cuisson lente au charbon, pendant ce temps : salades marocaines
12:45 — Repas tous ensemble sur la terrasse
13:00 — Remise des recettes, fin de l''atelier', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière marrakchie, parle français et anglais' WHERE business_id = 10 AND title = 'Tajine et souk aux épices' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Accueil au riad, thé à la menthe et msemen
10:20 — Découverte des épices et du citron confit
10:40 — Préparation du poulet, des oignons et de la chermoula
11:20 — Cuisson du tajine sur la terrasse
12:00 — Préparation d''une salade marocaine et du pain
12:30 — Repas sur la terrasse, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière marrakchie, parle français et anglais' WHERE business_id = 10 AND title = 'Tajine de poulet sur la terrasse' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Accueil au riad, thé à la menthe
10:15 — Roulage de la semoule à la main dans la gasaâ
11:00 — Préparation du bouillon aux sept légumes
11:30 — Trois cuissons à la vapeur dans le couscoussier
12:45 — Présentation du couscous et de la tfaya
13:15 — Repas tous ensemble, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière marrakchie, parle français et anglais' WHERE business_id = 10 AND title = 'Couscous roulé à la main' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Accueil au riad, histoire de la tanjia des artisans
10:20 — Préparation de la jarre : viande, citron confit, ail, cumin, safran
11:00 — Visite du four du hammam (farnatchi) où cuit la tanjia
11:45 — Retour au riad et dégustation d''une tanjia déjà cuite
12:30 — Recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière marrakchie, parle français et anglais' WHERE business_id = 10 AND title = 'Tanjia marrakchia' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Accueil au riad, thé à la menthe
10:15 — Pétrissage du khobz et de la pâte à msemen
10:45 — Repos de la pâte : préparation du beurre et du miel
11:15 — Cuisson au four en terre
11:45 — Dégustation des pains chauds, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière marrakchie, parle français et anglais' WHERE business_id = 10 AND title = 'Pain au four en terre' AND program IS NULL;
UPDATE experiences SET program = '16:00 — Accueil à l''auberge kasbah, thé à la menthe
16:45 — Départ à dos de dromadaire vers les dunes de l''Erg Chebbi
18:15 — Coucher du soleil depuis le sommet d''une dune
19:00 — Installation au bivouac, tente berbère privée
20:00 — Dîner : harira, tajine et fruits, au restaurant du camp
21:30 — Musique gnaoua autour du feu, observation des étoiles
06:30 — Lever du soleil sur les dunes
07:30 — Petit-déjeuner au camp, retour à l''auberge', partner_restaurant = 'Restaurant du camp berbère partenaire, sous la grande tente', guide_info = 'Guide nomade de Merzouga, parle français, anglais et amazigh' WHERE business_id = 11 AND title = 'Nuit au désert de Merzouga' AND program IS NULL;
UPDATE experiences SET program = '16:00 — Accueil au camp, casque et consignes de sécurité
16:15 — Essai du quad sur piste plate
16:25 — Circuit dans les dunes de l''Erg Chebbi avec le guide
16:55 — Pause photo au sommet d''une dune, retour au camp', partner_restaurant = NULL, guide_info = 'Guide pilote du camp, parle français et anglais' WHERE business_id = 11 AND title = 'Balade en quad dans les dunes' AND program IS NULL;
UPDATE experiences SET program = '18:30 — Accueil au camp, verre de jus frais
19:00 — Montée sur la dune, coucher du soleil
19:30 — Dîner aux bougies : salades, tajine d''agneau, fruits de saison
20:45 — Thé à la menthe et pâtisseries sous les étoiles
21:00 — Retour au camp', partner_restaurant = 'Restaurant du camp berbère partenaire, service sur la dune', guide_info = 'Hôte du camp, parle français et anglais' WHERE business_id = 11 AND title = 'Dîner romantique sur les dunes' AND program IS NULL;
UPDATE experiences SET program = '17:00 — Accueil à l''auberge, chèche offert
17:15 — Départ de la caravane vers les dunes
18:15 — Coucher du soleil, thé à la menthe sur la dune
18:45 — Retour à dos de dromadaire
19:15 — Arrivée à l''auberge', partner_restaurant = NULL, guide_info = 'Chamelier guide de Merzouga, parle français et anglais' WHERE business_id = 11 AND title = 'Caravane à dromadaire au coucher du soleil' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Rendez-vous au Grand Socco, thé à la menthe
10:20 — Marché au poisson avec la cheffe : choix du poisson du jour
11:00 — Arrivée à l''atelier, préparation de la chermoula
11:30 — Montage du tajine de poisson aux légumes
12:00 — Pliage d''une pastilla aux fruits de mer
13:00 — Repas tous ensemble, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière tangéroise, parle français, espagnol et anglais' WHERE business_id = 22 AND title = 'Tajine de poisson et pastilla du Nord' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Accueil à la Kasbah, thé à la menthe
10:15 — Pâte à msemen : pétrissage et pliage
11:00 — Cuisson à la plaque, préparation du beurre au miel
11:45 — Cérémonie du thé : comment servir de haut
12:15 — Dégustation, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière tangéroise, parle français, espagnol et anglais' WHERE business_id = 22 AND title = 'Pains, msemen et thé à la menthe' AND program IS NULL;
UPDATE experiences SET program = '17:00 — Accueil à l''atelier, jus d''orange frais
17:15 — Préparation des crevettes, de l''ail et du piment
17:45 — Cuisson en cassolette de terre
18:15 — Dégustation avec pain chaud, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière tangéroise, parle français, espagnol et anglais' WHERE business_id = 22 AND title = 'Crevettes pil-pil du port' AND program IS NULL;
UPDATE experiences SET program = '09:30 — Rendez-vous au Grand Socco
09:45 — Marché au poisson et aux légumes avec la cheffe
10:45 — Arrivée à l''atelier, préparation de la chermoula
11:15 — Poisson farci au four et salades du Nord
12:45 — Repas tous ensemble, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, cuisinière tangéroise, parle français, espagnol et anglais' WHERE business_id = 22 AND title = 'Marché au poisson et chermoula' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Rendez-vous place Outa el Hammam
10:15 — Kasbah de Chefchaouen et son jardin
11:00 — Ruelles bleues, fontaines et ateliers de tissage
12:00 — Ras el-Ma, la source au pied de la médina
12:45 — Thé à la menthe sur une terrasse avec vue, fin de la visite', partner_restaurant = NULL, guide_info = 'Guide local agréé de Chefchaouen, parle français, espagnol et anglais' WHERE business_id = 24 AND title = 'Visite de la médina bleue' AND program IS NULL;
UPDATE experiences SET program = '08:30 — Départ de la place Outa el Hammam en minibus
09:30 — Arrivée à Akchour, début de la randonnée le long de la rivière
11:00 — Petite cascade et bassins naturels, baignade possible
12:30 — Déjeuner : tajine et salade au bord de la rivière
13:30 — Retour à pied vers le parking
15:30 — Retour à Chefchaouen', partner_restaurant = 'Restaurant partenaire au bord de la rivière d''Akchour, cuisine familiale', guide_info = 'Guide de montagne agréé du Rif, parle français, espagnol et anglais' WHERE business_id = 24 AND title = 'Cascades d''Akchour' AND program IS NULL;
UPDATE experiences SET program = '08:30 — Départ de Chefchaouen en minibus
09:30 — Arrivée à Akchour, marche dans les gorges
11:00 — Arrivée au Pont de Dieu, arche naturelle au-dessus de la rivière
12:00 — Pique-nique à l''ombre : pain, fromage de chèvre, olives, fruits
13:00 — Descente vers la rivière
14:30 — Retour à Chefchaouen', partner_restaurant = 'Pique-nique préparé par une maison d''hôtes partenaire de Chefchaouen', guide_info = 'Guide de montagne agréé du Rif, parle français et espagnol' WHERE business_id = 24 AND title = 'Le Pont de Dieu' AND program IS NULL;
UPDATE experiences SET program = '08:00 — Départ de Chefchaouen en 4x4
09:00 — Début de la randonnée dans la forêt de sapins et de cèdres
11:00 — Village berbère du parc, thé chez l''habitant
12:30 — Déjeuner : tajine et pain du four au village
14:00 — Retour par les crêtes, vue sur le Rif
16:00 — Retour à Chefchaouen', partner_restaurant = 'Maison d''hôtes partenaire dans un village du parc, cuisine du Rif', guide_info = 'Guide de montagne agréé, spécialiste du parc de Talassemtane, parle français et anglais' WHERE business_id = 24 AND title = 'Randonnée dans le Talassemtane' AND program IS NULL;
UPDATE experiences SET program = '05:30 — Prise en charge à votre hôtel
06:15 — Arrivée sur le site d''envol, thé et msemen pendant le gonflage
07:00 — Vol d''une heure au lever du soleil au-dessus des villages berbères
08:00 — Atterrissage et remise du certificat de vol
08:30 — Petit-déjeuner berbère sous une tente
09:30 — Retour à votre hôtel', partner_restaurant = 'Petit-déjeuner berbère servi sous la tente d''un camp partenaire', guide_info = 'Pilote de montgolfière certifié, parle français et anglais' WHERE business_id = 43 AND title = 'Vol en montgolfière au lever du soleil' AND program IS NULL;
UPDATE experiences SET program = '14:30 — Prise en charge à votre hôtel
15:30 — Arrivée dans le désert d''Agafay, chèche offert
15:45 — Balade à dos de dromadaire dans les collines de pierre
17:00 — Thé à la menthe et pâtisseries au camp
17:45 — Coucher du soleil sur l''Atlas
18:30 — Retour à votre hôtel', partner_restaurant = 'Camp partenaire du désert d''Agafay (thé et pâtisseries)', guide_info = 'Chamelier guide d''Agafay, parle français et anglais' WHERE business_id = 43 AND title = 'Désert d''Agafay à dos de dromadaire' AND program IS NULL;
UPDATE experiences SET program = '09:00 — Accueil à la palmeraie, casque et consignes
09:15 — Essai du quad
09:30 — Circuit dans la palmeraie et les villages
10:30 — Pause thé à la menthe chez une famille berbère
11:00 — Retour au point de départ', partner_restaurant = NULL, guide_info = 'Guide pilote de la palmeraie, parle français et anglais' WHERE business_id = 43 AND title = 'Quad dans la palmeraie' AND program IS NULL;
UPDATE experiences SET program = '08:30 — Prise en charge à votre hôtel
09:30 — Arrêt dans une coopérative d''huile d''argan
10:30 — Maison berbère traditionnelle, thé à la menthe
11:30 — Setti Fatma : randonnée vers les cascades
13:30 — Déjeuner au bord de la rivière : tajine et salade
15:00 — Temps libre au village
16:30 — Retour à votre hôtel', partner_restaurant = 'Restaurant berbère partenaire au bord de la rivière, à Setti Fatma', guide_info = 'Guide local agréé de l''Ourika, parle français, anglais et amazigh' WHERE business_id = 43 AND title = 'Vallée de l''Ourika' AND program IS NULL;
UPDATE experiences SET program = '08:00 — Prise en charge à votre hôtel
10:30 — Arrivée à Ouzoud, descente vers le pied des cascades
11:30 — Traversée en barque au pied des chutes
12:30 — Rencontre avec les singes magots sur le sentier
13:00 — Déjeuner avec vue sur les cascades
14:30 — Remontée par les oliviers
15:30 — Départ, retour à votre hôtel vers 18:00', partner_restaurant = 'Restaurant partenaire avec vue sur les cascades d''Ouzoud', guide_info = 'Guide local agréé d''Azilal, parle français et anglais' WHERE business_id = 43 AND title = 'Cascades d''Ouzoud' AND program IS NULL;
UPDATE experiences SET program = '09:00 — Rendez-vous à l''entrée du jardin Majorelle
09:10 — Visite du jardin et de la villa bleue
10:15 — Trajet vers la médina
10:30 — Palais de la Bahia
11:15 — Souks : teinturiers, babouches, épices
12:00 — Thé à la menthe sur une terrasse, fin de la visite', partner_restaurant = NULL, guide_info = 'Guide officiel de Marrakech, parle français, anglais et espagnol' WHERE business_id = 43 AND title = 'Jardin Majorelle et médina' AND program IS NULL;
UPDATE experiences SET program = '09:00 — Prise en charge à votre hôtel
10:15 — Route des palmiers et arrêt dans une coopérative d''argan
11:00 — Marche dans la vallée jusqu''aux bassins
11:30 — Baignade dans les bassins naturels
13:00 — Déjeuner : tajine berbère sous les palmiers
15:00 — Retour à votre hôtel', partner_restaurant = 'Restaurant berbère partenaire dans la vallée', guide_info = 'Guide local agréé d''Agadir, parle français et anglais' WHERE business_id = 44 AND title = 'Paradise Valley' AND program IS NULL;
UPDATE experiences SET program = '09:00 — Départ d''Agadir en minibus
09:30 — Arrivée à Taghazout, combinaison et planche
09:45 — Échauffement et cours sur le sable
10:15 — Pratique dans les vagues avec le moniteur
11:45 — Thé à la menthe sur la plage, retour à Agadir', partner_restaurant = NULL, guide_info = 'Moniteur de surf diplômé, parle français et anglais' WHERE business_id = 44 AND title = 'Cours de surf à Taghazout' AND program IS NULL;
UPDATE experiences SET program = '16:30 — Rendez-vous côté Anza
16:45 — Balade à dos de dromadaire le long de la plage
17:45 — Thé à la menthe face à l''océan
18:00 — Retour au point de départ', partner_restaurant = NULL, guide_info = 'Chamelier guide d''Agadir, parle français et anglais' WHERE business_id = 44 AND title = 'Dromadaires sur la plage' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Rendez-vous à Bab El Had
10:15 — Allée des épices et des olives
10:45 — Fruits, dattes et amandes
11:15 — Dégustation d''huile d''argan et d''amlou
11:45 — Artisanat : poteries et babouches, fin de la visite', partner_restaurant = NULL, guide_info = 'Guide local agréé d''Agadir, parle français et anglais' WHERE business_id = 44 AND title = 'Souk El Had' AND program IS NULL;
UPDATE experiences SET program = '16:00 — Prise en charge à votre hôtel
16:20 — Montée vers la kasbah
16:30 — Visite des remparts et histoire du séisme de 1960
17:30 — Vue sur la baie au coucher du soleil
18:00 — Retour à votre hôtel', partner_restaurant = NULL, guide_info = 'Guide local agréé d''Agadir, parle français et anglais' WHERE business_id = 44 AND title = 'Kasbah d''Agadir Oufella' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Rendez-vous à Bab Boujloud, thé à la menthe
10:20 — Souk : épices, amandes, feuilles de warqa
11:00 — Arrivée à l''atelier, cuisson du poulet aux épices
11:45 — Préparation des œufs, des amandes et du sucre à la cannelle
12:30 — Montage et cuisson de la pastilla
13:45 — Repas tous ensemble, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, pâtissière fassie, parle français et anglais' WHERE business_id = 47 AND title = 'Pastilla fassie au poulet' AND program IS NULL;
UPDATE experiences SET program = '15:00 — Accueil à l''atelier, thé à la menthe
15:15 — Pâte d''amande à la fleur d''oranger
16:00 — Pâte fine, façonnage des cornes
17:00 — Cuisson, puis boîte de gâteaux à emporter
18:00 — Recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, pâtissière fassie, parle français et anglais' WHERE business_id = 47 AND title = 'Cornes de gazelle' AND program IS NULL;
UPDATE experiences SET program = '15:00 — Accueil à l''atelier, thé à la menthe
15:15 — Pâte au sésame et aux épices
16:00 — Découpe et pliage des fleurs
16:45 — Friture et bain de miel, sésame
17:45 — Boîte de chebakia à emporter, recettes', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, pâtissière fassie, parle français et anglais' WHERE business_id = 47 AND title = 'Chebakia au miel' AND program IS NULL;
UPDATE experiences SET program = '16:00 — Accueil à l''atelier
16:15 — Ghriba et fekkas : préparation et cuisson
17:15 — Cérémonie du thé à la menthe
17:45 — Dégustation du plateau, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, pâtissière fassie, parle français et anglais' WHERE business_id = 47 AND title = 'Plateau de gâteaux et thé' AND program IS NULL;
UPDATE experiences SET program = '09:30 — Rendez-vous à Bab Boujloud
09:45 — Souk de la médina : légumes, épices, khlii
10:45 — Arrivée à l''atelier, choix du plat du jour
11:00 — Préparation du tajine et des salades fassies
12:30 — Repas tous ensemble, recettes à emporter', partner_restaurant = NULL, guide_info = 'Cheffe de l''atelier, pâtissière fassie, parle français et anglais' WHERE business_id = 47 AND title = 'Souk de la médina et cuisine du jour' AND program IS NULL;
UPDATE experiences SET program = '11:00 — Rendez-vous au port, devant la skala
11:15 — Choix du poisson au retour des barques
11:45 — Arrivée à l''atelier, chermoula et marinade
12:15 — Grillade au charbon et salade de tomates
13:00 — Repas tous ensemble, recettes à emporter', partner_restaurant = NULL, guide_info = 'Chef de l''atelier, cuisinier souiri, parle français et anglais' WHERE business_id = 48 AND title = 'Poisson du port grillé' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Accueil à l''atelier, thé à la menthe
10:15 — Roulage de la semoule
11:00 — Bouillon de poisson aux légumes et au safran
12:00 — Cuisson à la vapeur et présentation
13:00 — Repas tous ensemble, recettes à emporter', partner_restaurant = NULL, guide_info = 'Chef de l''atelier, cuisinier souiri, parle français et anglais' WHERE business_id = 48 AND title = 'Couscous au poisson de Mogador' AND program IS NULL;
UPDATE experiences SET program = '15:00 — Accueil à l''atelier
15:15 — Histoire de l''arganier et des coopératives de femmes
15:45 — Torréfaction des amandes, mouture de l''amlou
16:30 — Dégustation avec pain et miel, pot d''amlou à emporter', partner_restaurant = NULL, guide_info = 'Chef de l''atelier, cuisinier souiri, parle français et anglais' WHERE business_id = 48 AND title = 'Amlou et huile d''argan' AND program IS NULL;
UPDATE experiences SET program = '10:00 — Rendez-vous au marché au poisson
10:30 — Marché aux légumes et aux épices
11:00 — Arrivée à l''atelier, préparation du tajine de poisson
12:15 — Cuisson sur la terrasse, vue sur les remparts
13:30 — Repas tous ensemble, recettes à emporter', partner_restaurant = NULL, guide_info = 'Chef de l''atelier, cuisinier souiri, parle français et anglais' WHERE business_id = 48 AND title = 'Marché au poisson et tajine sur la terrasse' AND program IS NULL;

-- Spa, hammam et studio : ce que comprend chaque prestation, packs, horaires femmes et hommes, photos retouchées et délai.
UPDATE appointment_services SET includes = 'Vapeur dans la salle chaude (15 min)
Savon noir à l''eucalyptus
Gommage au gant kessa par la kessala
Ghassoul pour les cheveux, rinçage à l''eau tiède
Thé à la menthe au salon de repos' WHERE business_id = 12 AND name = 'Hammam et gommage au savon noir' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Choix de l''huile : argan nature ou à la fleur d''oranger
Massage du dos, des jambes et des bras (50 min)
Massage du crâne
Thé à la menthe' WHERE business_id = 12 AND name = 'Massage à l''argan' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Hammam et gommage au savon noir
Masque au ghassoul et à l''eau de rose
Henné des mains et des pieds par une nqacha
Massage à l''argan
Thé et gâteaux pour la mariée' WHERE business_id = 12 AND name = 'Rituel de la mariée' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Vapeur dans la salle chaude
Savon noir mêlé de nila (indigo)
Gommage doux
Lait corporel à la rose' WHERE business_id = 12 AND name = 'Soin éclat au nila' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Vapeur dans la salle chaude
Ghassoul de l''Atlas à l''eau de rose, corps et cheveux
Pose de 15 min sous une serviette chaude
Rinçage et huile d''argan' WHERE business_id = 12 AND name = 'Enveloppement au ghassoul' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Vapeur dans la salle en zellige
Savon noir à l''olive
Gommage au gant kessa
Rinçage au seau de cuivre
Eau de fleur d''oranger' WHERE business_id = 25 AND name = 'Hammam de riad et gommage au savon noir' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Accueil au patio, jus d''orange frais
Bain au bassin du patio
Hammam et gommage au savon noir
Déjeuner léger marocain
Repos à l''ombre des orangers
Thé à la menthe et gâteaux' WHERE business_id = 25 AND name = 'Journée au riad' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Hammam et gommage au savon noir
Masque au ghassoul
Henné dessiné à la main par une nqacha
Thé à la menthe et gâteaux pour la mariée' WHERE business_id = 25 AND name = 'Rituel de la mariée au henné' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Huile d''argan chauffée
Massage du corps (50 min) à la lumière des bougies
Massage du visage
Thé à la menthe' WHERE business_id = 25 AND name = 'Massage à l''huile d''argan' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Vapeur et savon noir
Gommage au gant kessa
Repos en peignoir au salon
Thé à la menthe et gâteaux marocains' WHERE business_id = 25 AND name = 'Hammam et thé au salon' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Bain des mains et des pieds
Limage et soin des cuticules
Gommage et crème hydratante
Vernis au choix' WHERE business_id = 26 AND name = 'Manucure et pédicure' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Choix de l''huile (amande douce, jasmin ou argan)
Massage du corps (55 min) en cabine
Tisane au salon' WHERE business_id = 26 AND name = 'Massage relaxant' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Massage du crâne
Front, tempes et nuque
Huile légère au jasmin' WHERE business_id = 26 AND name = 'Massage du visage et du crâne' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Peignoir, serviette et chaussons
Piscine intérieure chauffée
Jacuzzi
Tisane et eau citronnée' WHERE business_id = 26 AND name = 'Accès piscine et jacuzzi' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Démaquillage et nettoyage
Gommage doux
Masque selon votre peau
Massage du visage
Crème hydratante' WHERE business_id = 26 AND name = 'Soin du visage éclat' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Vapeur dans le hammam en marbre
Savon noir
Gommage au gant
Douche et crème hydratante' WHERE business_id = 26 AND name = 'Hammam en marbre et gommage' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Pierres de basalte chaudes posées sur le dos
Massage aux huiles (60 min)
Tisane au salon' WHERE business_id = 26 AND name = 'Massage aux pierres chaudes' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Huile d''argan pure du Souss
Massage du corps (55 min)
Thé à la menthe sur la terrasse' WHERE business_id = 45 AND name = 'Massage à l''huile d''argan' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Sauna (30 min)
Massage à l''argan (30 min)
Thé et amlou sur la terrasse face à la mer' WHERE business_id = 45 AND name = 'Après-midi détente' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Deux tables côte à côte sur la terrasse
Massage à l''argan (55 min) pour chacun
Jus frais pour deux' WHERE business_id = 45 AND name = 'Massage en duo face à la mer' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Sauna en bois
Vapeur du hammam
Savon noir
Douche fraîche' WHERE business_id = 45 AND name = 'Sauna et hammam' AND includes IS NULL;
UPDATE appointment_services SET includes = 'Gommage doux
Masque au miel et à l''argan sur tout le corps
Pose sous une couverture chaude
Douche et huile d''argan' WHERE business_id = 45 AND name = 'Enveloppement argan et miel' AND includes IS NULL;
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 12, 'Pack mariée fassie', 'Le grand jour commence au hammam : la mariée et quatre invitées, avec le henné d''une nqacha.', 300, 2200, 'Hammam réservé pour la mariée et 4 invitées
Gommage au savon noir par la kessala
Masque au ghassoul et à l''eau de rose
Henné des mains et des pieds par une nqacha
Massage à l''argan pour la mariée
Thé, jus et gâteaux fassis', 1, NULL, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 12) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 12 AND name = 'Pack mariée fassie');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 12, 'Pack mariée fassie avec photographe', 'Le pack mariée, avec une photographe pour garder les souvenirs du hammam et du henné.', 360, 3200, 'Tout le pack mariée fassie
Une photographe (une femme) pendant le henné et le thé
30 photos retouchées
Photos livrées en 7 jours', 1, 30, 7 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 12) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 12 AND name = 'Pack mariée fassie avec photographe');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 12, 'Pack hammam complet', 'Le hammam traditionnel en entier : vapeur, gommage, ghassoul et massage.', 120, 450, 'Hammam et gommage au savon noir
Enveloppement au ghassoul
Massage à l''argan (30 min)
Thé à la menthe', 1, NULL, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 12) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 12 AND name = 'Pack hammam complet');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 25, 'Pack mariée au riad', 'Le patio du riad pour la mariée et ses amies : hammam, henné et thé autour du bassin.', 360, 2800, 'Patio et hammam réservés pour la mariée et 6 invitées
Hammam et gommage au savon noir
Masque au ghassoul
Henné dessiné à la main par une nqacha
Massage à l''argan pour la mariée
Thé, jus et gâteaux autour du bassin', 1, NULL, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 25) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 25 AND name = 'Pack mariée au riad');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 25, 'Pack mariée au riad avec photographe', 'Le pack mariée au riad, avec une photographe dans le patio et pendant le henné.', 420, 3800, 'Tout le pack mariée au riad
Une photographe (une femme) pendant le henné et le thé
40 photos retouchées
Photos livrées en 7 jours', 1, 40, 7 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 25) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 25 AND name = 'Pack mariée au riad avec photographe');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 25, 'Pack duo au riad', 'Pour deux : hammam côte à côte, massage à l''argan et thé au salon.', 120, 950, 'Hammam pour deux
Gommage au savon noir
Massage à l''argan (45 min) pour chacun
Thé à la menthe et gâteaux au salon', 1, NULL, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 25) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 25 AND name = 'Pack duo au riad');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 26, 'Pack duo détente', 'Pour deux : hammam en marbre, massage en cabine double et piscine.', 150, 1300, 'Hammam en marbre et gommage pour deux
Massage relaxant (60 min) en cabine double
Accès piscine et jacuzzi
Tisane au salon', 1, NULL, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 26) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 26 AND name = 'Pack duo détente');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 26, 'Pack hammam et soin du visage', 'Le hammam en marbre puis un soin du visage éclat.', 120, 600, 'Hammam en marbre et gommage
Soin du visage éclat
Tisane au salon', 1, NULL, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 26) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 26 AND name = 'Pack hammam et soin du visage');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 45, 'Pack mariée face à la mer', 'Hammam, argan et henné sur la terrasse, face à l''océan.', 300, 2500, 'Hammam et gommage pour la mariée et 4 invitées
Enveloppement argan et miel
Henné par une nqacha sur la terrasse
Massage à l''argan pour la mariée
Thé et amlou face à la mer', 1, NULL, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 45) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 45 AND name = 'Pack mariée face à la mer');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 45, 'Pack mariée face à la mer avec photographe', 'Le pack mariée face à la mer, avec une photographe au coucher du soleil.', 360, 3400, 'Tout le pack mariée face à la mer
Une photographe (une femme) pendant le henné et le thé
30 photos retouchées
Photos livrées en 7 jours', 1, 30, 7 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 45) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 45 AND name = 'Pack mariée face à la mer avec photographe');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 45, 'Pack hammam et argan', 'Sauna, hammam, gommage et massage à l''argan.', 120, 520, 'Sauna et hammam
Gommage au savon noir
Massage à l''argan (30 min)
Thé à la menthe sur la terrasse', 1, NULL, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 45) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 45 AND name = 'Pack hammam et argan');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 13, 'Pack shooting en caftan, tenue fournie', 'Venez comme vous êtes : le caftan, la takchita et les bijoux sont fournis.', 120, 650, 'Caftan ou takchita fourni (choix parmi 15 tenues)
Bijoux et ceinture
Maquillage et coiffure légers
Deux décors marocains', 1, 20, 7 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 13) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 13 AND name = 'Pack shooting en caftan, tenue fournie');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 13, 'Pack famille', 'Toute la famille au studio : photos de groupe, des parents et des enfants.', 90, 700, 'Jusqu''à 8 personnes
Photos de groupe, de couple et des enfants
Tirage 30 x 40 cm offert', 1, 25, 7 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 13) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 13 AND name = 'Pack famille');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 27, 'Pack mariée : caftan fourni et album', 'Séance de la mariée en caftan fourni, puis un album imprimé de 20 pages.', 180, 2200, 'Caftan ou takchita fourni
Maquillage et coiffure
Séance au studio et dans le jardin
Album imprimé de 20 pages', 1, 25, 14 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 27) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 27 AND name = 'Pack mariée : caftan fourni et album');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 46, 'Pack famille plage et médina', 'Une séance en deux temps : la médina puis la plage au coucher du soleil.', 150, 900, 'Séance dans la médina (45 min)
Séance sur la plage au coucher du soleil (45 min)
Trajet entre les deux avec le photographe', 1, 35, 7 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 46) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 46 AND name = 'Pack famille plage et médina');
INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, includes, is_pack, photos_count, delivery_days) SELECT UUID(), 23, 'Pack portraits pour l''équipe', 'Nous venons dans vos locaux : portrait de chaque personne, jusqu''à 10 personnes.', 240, 2200, 'Studio mobile installé dans vos locaux
Portrait de 10 personnes
Fond gris ou blanc au choix
Photo de groupe', 1, 30, 5 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 23) AND NOT EXISTS (SELECT 1 FROM appointment_services WHERE business_id = 23 AND name = 'Pack portraits pour l''équipe');
UPDATE appointment_services SET photos_count = 3, delivery_days = 2, includes = 'Fond blanc ou gris
Deux tenues
Retouche légère de la peau' WHERE business_id = 13 AND name = 'Portrait professionnel' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 12, delivery_days = 10, includes = 'Studio chauffé
Panier, couvertures et accessoires fournis
Photos avec les parents' WHERE business_id = 13 AND name = 'Séance nouveau-né' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 15, delivery_days = 7, includes = 'Fonds colorés
Jouets et accessoires
Photos seul et ensemble' WHERE business_id = 13 AND name = 'Séance enfants' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 10, delivery_days = 7, includes = 'Décor marocain
Caftan, takchita ou djellaba (la vôtre)
Portraits et photos en pied' WHERE business_id = 13 AND name = 'Séance en tenue traditionnelle' AND includes IS NULL;
UPDATE appointment_services SET photos_count = NULL, delivery_days = 14, includes = 'Choix des photos avec vous
Mise en page de 30 pages
Couverture rigide' WHERE business_id = 13 AND name = 'Album photo imprimé' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 15, delivery_days = 7, includes = 'Une heure en studio
Photos de groupe et par couple' WHERE business_id = 13 AND name = 'Séance photo famille' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 5, delivery_days = 3, includes = 'Lumière travaillée
Fond noir ou gris' WHERE business_id = 13 AND name = 'Portrait studio' AND includes IS NULL;
UPDATE appointment_services SET photos_count = NULL, delivery_days = NULL, includes = 'Cabine insonorisée
Micro et casques
Ingénieur du son
Fichier audio nettoyé' WHERE business_id = 13 AND name = 'Enregistrement podcast ou voix off' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 5, delivery_days = 3, includes = 'Plusieurs fonds
Deux tenues
Retouche légère' WHERE business_id = 23 AND name = 'Portrait de dirigeant' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 4, delivery_days = 0, includes = 'Aux normes du passeport et des visas
Tirage papier et fichier' WHERE business_id = 23 AND name = 'Photo d''identité et passeport' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 3, delivery_days = 2, includes = 'Fond gris ou blanc
Conseils de pose' WHERE business_id = 23 AND name = 'Portrait CV et LinkedIn' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 8, delivery_days = 5, includes = 'Toge et chapeau fournis
Au studio ou dans un jardin' WHERE business_id = 23 AND name = 'Photo de diplômé' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 30, delivery_days = 7, includes = 'Studio mobile dans vos locaux
Photo de groupe
Portrait de chaque personne' WHERE business_id = 23 AND name = 'Photo d''équipe en entreprise' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 15, delivery_days = 10, includes = 'Le couple, les bagues et les mains
Au studio ou dehors' WHERE business_id = 27 AND name = 'Séance de fiançailles' AND includes IS NULL;
UPDATE appointment_services SET photos_count = NULL, delivery_days = 21, includes = 'Choix des photos avec vous
Album imprimé de 40 pages
Couverture en tissu' WHERE business_id = 27 AND name = 'Album de mariage' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 10, delivery_days = 7, includes = 'Votre caftan ou takchita
Bijoux
Décor marocain' WHERE business_id = 27 AND name = 'Séance de la mariée en caftan' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 8, delivery_days = 7, includes = 'Noir et blanc ou couleur
Fond sombre' WHERE business_id = 27 AND name = 'Portrait de couple au studio' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 300, delivery_days = 30, includes = 'Le photographe suit toute la fête
La mariée, les tenues, la famille
Toutes les photos en ligne' WHERE business_id = 27 AND name = 'Reportage de mariage' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 20, delivery_days = 10, includes = 'Une heure et demie dans un riad
Jardin, patio et terrasse' WHERE business_id = 27 AND name = 'Séance couple dans un riad' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 25, delivery_days = 7, includes = 'Le photographe se cache pendant la demande
Puis séance du couple face à la mer' WHERE business_id = 46 AND name = 'Demande en mariage au cap Spartel' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 15, delivery_days = 7, includes = 'Ruelles, escaliers et portes de la vieille ville
Seul ou à deux' WHERE business_id = 46 AND name = 'Séance dans la médina' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 15, delivery_days = 7, includes = 'Au studio ou dehors
Seule, en couple ou avec l''aîné' WHERE business_id = 46 AND name = 'Séance grossesse' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 20, delivery_days = 7, includes = 'Une heure sur la plage
En fin de journée, avec les enfants' WHERE business_id = 46 AND name = 'Séance famille à la plage' AND includes IS NULL;
UPDATE appointment_services SET photos_count = 20, delivery_days = 7, includes = 'Dans un parc ou un jardin de Tanger
Toute la famille' WHERE business_id = 46 AND name = 'Séance famille en plein air' AND includes IS NULL;
UPDATE appointment_settings SET women_hours = 'Tous les jours, 9 h – 15 h', men_hours = 'Tous les jours, 15 h 30 – 21 h' WHERE business_id = 12 AND women_hours IS NULL AND men_hours IS NULL;
UPDATE appointment_settings SET women_hours = 'Tous les jours, 10 h – 16 h', men_hours = 'Tous les jours, 16 h 30 – 20 h' WHERE business_id = 25 AND women_hours IS NULL AND men_hours IS NULL;
UPDATE appointment_settings SET women_hours = 'Du lundi au samedi, 9 h – 14 h', men_hours = 'Du lundi au samedi, 14 h 30 – 21 h' WHERE business_id = 26 AND women_hours IS NULL AND men_hours IS NULL;
UPDATE appointment_settings SET women_hours = 'Tous les jours, 10 h – 15 h', men_hours = 'Tous les jours, 15 h – 20 h (massage en duo : mixte)' WHERE business_id = 45 AND women_hours IS NULL AND men_hours IS NULL;

-- Chauffeurs : véhicule, ce qui est compris, langues. Cours de cuisine : niveau, recettes, option végétarienne, nouveaux cours.
UPDATE appointment_services SET vehicle = 'Skoda Superb, 3 passagers, climatisée', includes = 'Accueil dans le hall avec une pancarte à votre nom
Aide pour les bagages
Attente gratuite si le vol a du retard
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 14 AND name = 'Transfert aéroport' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes Classe E, climatisée', includes = 'Chauffeur en costume
Arrêts libres pendant l''heure
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 14 AND name = 'Chauffeur à l’heure en ville' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes Classe V, 7 places, grand coffre', includes = 'Chauffeur pour toute la durée
Place pour les valises et les poussettes
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 14 AND name = 'Van pour groupe ou famille' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Skoda Superb ou Hyundai H1 selon le nombre', includes = 'Le chauffeur vient à la porte de votre riad
Porteur jusqu''à la voiture dans la médina
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 49 AND name = 'Riad ou hôtel vers l''aéroport' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes Classe E, climatisée', includes = '8 heures avec le même chauffeur
Arrêts photos et visites à votre rythme
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 49 AND name = 'Chauffeur à la journée en ville' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Toyota Land Cruiser, 6 places', includes = 'Pistes et villages berbères
Thé chez l''habitant
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 49 AND name = 'Journée en 4x4 dans l''Atlas' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Toyota Land Cruiser ou Mercedes Classe V', includes = 'Arrêt photo au col du Tichka
Visite d''Aït Ben Haddou
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 49 AND name = 'Col du Tichka et Ouarzazate' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes Classe S blanche ou noire', includes = 'Décoration de fleurs fraîches
Chauffeur en costume
Tapis pour la mariée
Eau fraîche à bord' WHERE business_id = 50 AND name = 'Voiture de mariage fleurie' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Limousine Lincoln blanche, 8 places', includes = 'Arrivée devant la salle
Boissons fraîches à bord
Musique de votre choix' WHERE business_id = 50 AND name = 'Limousine pour le mariage' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes 280 SL de collection', includes = 'Chauffeur pour la séance photo
Déplacements entre les lieux de la séance' WHERE business_id = 50 AND name = 'Voiture ancienne pour les photos' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes Classe S, climatisée', includes = 'Chauffeur en costume
Attente pendant la soirée
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 50 AND name = 'Chauffeur pour une soirée ou un gala' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Skoda Superb, 3 passagers', includes = 'Accueil à la sortie avec une pancarte à votre nom
Aide pour les bagages
Attente gratuite si le vol a du retard
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 51 AND name = 'Transfert aéroport Ibn Battouta' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Skoda Superb ou Dacia Lodgy', includes = 'Accueil à la sortie du train Al Boraq
Aide pour les bagages
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 51 AND name = 'Transfert gare Tanger Ville' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes Classe V, 7 places', includes = 'Accueil à la sortie du ferry
Place pour les grosses valises
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 51 AND name = 'Transfert port Tanger Med' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes Sprinter, 16 places', includes = 'Chauffeur pour toute la durée
Micro pour le guide du groupe
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 51 AND name = 'Minibus pour un groupe' AND vehicle IS NULL;
UPDATE appointment_services SET vehicle = 'Mercedes Classe V, 7 places', includes = 'Aller-retour depuis Tanger
Arrêts photos sur la route
Eau fraîche à bord
Wi-Fi à bord
Siège bébé ou rehausseur sur demande, sans supplément' WHERE business_id = 51 AND name = 'Journée à Chefchaouen en van' AND vehicle IS NULL;
UPDATE appointment_settings SET languages = 'Arabe, français, anglais' WHERE business_id = 14 AND languages IS NULL;
UPDATE appointment_settings SET languages = 'Arabe, amazigh, français, anglais, espagnol' WHERE business_id = 49 AND languages IS NULL;
UPDATE appointment_settings SET languages = 'Arabe, français, anglais' WHERE business_id = 50 AND languages IS NULL;
UPDATE appointment_settings SET languages = 'Arabe, français, espagnol, anglais' WHERE business_id = 51 AND languages IS NULL;
UPDATE experiences SET level = 'Débutant', recipes = 'Tajine de poulet au citron confit
Salade marocaine
Thé à la menthe', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 10 AND title = 'Tajine et souk aux épices' AND level IS NULL;
UPDATE experiences SET level = 'Débutant', recipes = 'Tajine de poulet aux olives
Msemen
Salade de tomates et poivrons', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 10 AND title = 'Tajine de poulet sur la terrasse' AND level IS NULL;
UPDATE experiences SET level = 'Tous niveaux', recipes = 'Couscous aux sept légumes
Tfaya aux oignons et raisins', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 10 AND title = 'Couscous roulé à la main' AND level IS NULL;
UPDATE experiences SET level = 'Tous niveaux', recipes = 'Tanjia marrakchia
Pain au cumin', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 10 AND title = 'Tanjia marrakchia' AND level IS NULL;
UPDATE experiences SET level = 'Débutant', recipes = 'Khobz
Msemen
Beurre au miel', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 10 AND title = 'Pain au four en terre' AND level IS NULL;
UPDATE experiences SET level = 'Confirmé', recipes = 'Tajine de poisson aux légumes
Pastilla aux fruits de mer
Chermoula', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 22 AND title = 'Tajine de poisson et pastilla du Nord' AND level IS NULL;
UPDATE experiences SET level = 'Débutant', recipes = 'Msemen
Baghrir
Thé à la menthe', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 22 AND title = 'Pains, msemen et thé à la menthe' AND level IS NULL;
UPDATE experiences SET level = 'Débutant', recipes = 'Crevettes pil-pil
Pain chaud', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 22 AND title = 'Crevettes pil-pil du port' AND level IS NULL;
UPDATE experiences SET level = 'Tous niveaux', recipes = 'Poisson farci au four
Chermoula
Salades du Nord', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 22 AND title = 'Marché au poisson et chermoula' AND level IS NULL;
UPDATE experiences SET level = 'Confirmé', recipes = 'Pastilla au poulet et amandes
Sucre à la cannelle', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 47 AND title = 'Pastilla fassie au poulet' AND level IS NULL;
UPDATE experiences SET level = 'Tous niveaux', recipes = 'Cornes de gazelle
Pâte d''amande à la fleur d''oranger', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 47 AND title = 'Cornes de gazelle' AND level IS NULL;
UPDATE experiences SET level = 'Tous niveaux', recipes = 'Chebakia
Sellou', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 47 AND title = 'Chebakia au miel' AND level IS NULL;
UPDATE experiences SET level = 'Débutant', recipes = 'Ghriba
Fekkas
Thé à la menthe', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 47 AND title = 'Plateau de gâteaux et thé' AND level IS NULL;
UPDATE experiences SET level = 'Tous niveaux', recipes = 'Tajine du jour
Salades fassies (zaalouk, taktouka)', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 47 AND title = 'Souk de la médina et cuisine du jour' AND level IS NULL;
UPDATE experiences SET level = 'Débutant', recipes = 'Poisson grillé à la chermoula
Salade de tomates', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 48 AND title = 'Poisson du port grillé' AND level IS NULL;
UPDATE experiences SET level = 'Tous niveaux', recipes = 'Couscous au poisson
Bouillon au safran', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 48 AND title = 'Couscous au poisson de Mogador' AND level IS NULL;
UPDATE experiences SET level = 'Débutant', recipes = 'Amlou
Tartines au miel et à l''argan', vegetarian_option = 1, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 48 AND title = 'Amlou et huile d''argan' AND level IS NULL;
UPDATE experiences SET level = 'Tous niveaux', recipes = 'Tajine de poisson
Salade de carottes au cumin', vegetarian_option = 0, includes = CONCAT(COALESCE(includes, ''), '
Livret de recettes
Certificat de l''atelier') WHERE business_id = 48 AND title = 'Marché au poisson et tajine sur la terrasse' AND level IS NULL;
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, program, guide_info, level, recipes, vegetarian_option) SELECT UUID(), 10, 'Cours en famille avec les enfants', 'cooking_class', 'Parents et enfants cuisinent ensemble : petits gestes faciles et goûter marocain.', 150, 'Riad de l''atelier, médina de Marrakech', 'Repas
Tablier pour chaque enfant
Livret de recettes
Certificat de petit chef', 'Français, Arabe, Anglais', 300, 'MAD', 10, 1, '15:00 — Accueil au riad, jus d''orange
15:15 — Les enfants pétrissent la pâte à msemen
15:45 — Boulettes de kefta et sauce tomate
16:30 — Cuisson du mini-tajine
17:00 — Goûter tous ensemble
17:30 — Remise des certificats de petit chef', 'Cheffe de l''atelier, cuisinière marrakchie, parle français et anglais', 'En famille, dès 6 ans', 'Mini-tajine de kefta
Msemen
Jus d''orange et cannelle', 0 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 10) AND NOT EXISTS (SELECT 1 FROM experiences WHERE business_id = 10 AND title = 'Cours en famille avec les enfants');
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at) SELECT UUID(), e.id, 10, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), '15:00:00'), e.max_group, 'open', UTC_TIMESTAMP() FROM experiences e JOIN (SELECT 2 AS n UNION SELECT 5 UNION SELECT 9 UNION SELECT 13) d WHERE e.business_id = 10 AND e.title = 'Cours en famille avec les enfants' AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, program, guide_info, level, recipes, vegetarian_option) SELECT UUID(), 10, 'Cours privé pour un couple', 'cooking_class', 'Un atelier rien que pour vous deux, sur la terrasse, avec le menu de votre choix.', 180, 'Riad de l''atelier, médina de Marrakech', 'Repas aux chandelles sur la terrasse
Tabliers
Livret de recettes
Certificat de l''atelier', 'Français, Arabe, Anglais', 700, 'MAD', 2, 1, '17:00 — Accueil sur la terrasse, thé à la menthe
17:20 — Choix du menu avec la cheffe
17:40 — Préparation du tajine et des salades
19:00 — Coucher du soleil sur la médina
19:15 — Dîner aux chandelles
20:00 — Fin de l''atelier', 'Cheffe de l''atelier, cuisinière marrakchie, parle français et anglais', 'Tous niveaux', 'Tajine au choix (poulet, agneau ou légumes)
Salades marocaines
Oranges à la cannelle', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 10) AND NOT EXISTS (SELECT 1 FROM experiences WHERE business_id = 10 AND title = 'Cours privé pour un couple');
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at) SELECT UUID(), e.id, 10, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), '17:00:00'), e.max_group, 'open', UTC_TIMESTAMP() FROM experiences e JOIN (SELECT 2 AS n UNION SELECT 5 UNION SELECT 9 UNION SELECT 13) d WHERE e.business_id = 10 AND e.title = 'Cours privé pour un couple' AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, program, guide_info, level, recipes, vegetarian_option) SELECT UUID(), 47, 'Cérémonie du thé à la menthe', 'cooking_class', 'L''art de préparer et de servir le thé à la fassie, avec des gâteaux de la maison.', 60, 'Maison de l''atelier, médina de Fès', 'Dégustation de thé et de gâteaux
Verre à thé offert
Livret de recettes', 'Français, Arabe, Anglais', 150, 'MAD', 10, 1, '17:00 — Accueil au salon
17:10 — Le thé vert, la menthe, l''absinthe en hiver
17:25 — Préparer la théière et servir de haut
17:45 — Dégustation avec ghriba et cornes de gazelle
18:00 — Fin de la cérémonie', 'Cheffe de l''atelier, pâtissière fassie, parle français et anglais', 'Débutant', 'Thé à la menthe à la fassie
Ghriba', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 47) AND NOT EXISTS (SELECT 1 FROM experiences WHERE business_id = 47 AND title = 'Cérémonie du thé à la menthe');
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at) SELECT UUID(), e.id, 47, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), '17:00:00'), e.max_group, 'open', UTC_TIMESTAMP() FROM experiences e JOIN (SELECT 2 AS n UNION SELECT 5 UNION SELECT 9 UNION SELECT 13) d WHERE e.business_id = 47 AND e.title = 'Cérémonie du thé à la menthe' AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, program, guide_info, level, recipes, vegetarian_option) SELECT UUID(), 48, 'Cours végétarien : tajine de légumes et salades', 'cooking_class', 'Un menu sans viande ni poisson, avec les légumes du marché d''Essaouira.', 180, 'Maison de l''atelier, médina d''Essaouira', 'Repas
Tablier
Livret de recettes
Certificat de l''atelier', 'Français, Arabe, Anglais', 400, 'MAD', 8, 1, '10:00 — Marché aux légumes avec le chef
10:45 — Arrivée à l''atelier, thé à la menthe
11:00 — Zaalouk et taktouka
11:45 — Tajine de légumes aux olives
12:45 — Repas tous ensemble, recettes à emporter', 'Chef de l''atelier, cuisinier souiri, parle français et anglais', 'Débutant', 'Tajine de légumes aux olives
Zaalouk
Taktouka
Salade d''oranges à la cannelle', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 48) AND NOT EXISTS (SELECT 1 FROM experiences WHERE business_id = 48 AND title = 'Cours végétarien : tajine de légumes et salades');
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at) SELECT UUID(), e.id, 48, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), '10:00:00'), e.max_group, 'open', UTC_TIMESTAMP() FROM experiences e JOIN (SELECT 2 AS n UNION SELECT 5 UNION SELECT 9 UNION SELECT 13) d WHERE e.business_id = 48 AND e.title = 'Cours végétarien : tajine de légumes et salades' AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);
INSERT INTO experiences (public_id, business_id, title, kind, description, duration_minutes, meeting_point, includes, languages, price_per_person, currency, max_group, is_active, program, guide_info, level, recipes, vegetarian_option) SELECT UUID(), 22, 'Cours en famille : msemen et briouates', 'cooking_class', 'Une après-midi en famille pour plier des msemen et des briouates.', 150, 'Kasbah de Tanger', 'Goûter
Tablier pour chaque enfant
Livret de recettes
Certificat de petit chef', 'Français, Espagnol, Arabe', 280, 'MAD', 10, 1, '15:00 — Accueil à la Kasbah, jus frais
15:15 — Pâte à msemen avec les enfants
16:00 — Pliage des briouates salées et sucrées
16:45 — Cuisson et goûter tous ensemble
17:30 — Remise des certificats', 'Cheffe de l''atelier, cuisinière tangéroise, parle français, espagnol et anglais', 'En famille, dès 6 ans', 'Msemen
Briouates au fromage
Briouates au miel', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 22) AND NOT EXISTS (SELECT 1 FROM experiences WHERE business_id = 22 AND title = 'Cours en famille : msemen et briouates');
INSERT INTO experience_sessions (public_id, experience_id, business_id, starts_at, capacity, status, created_at) SELECT UUID(), e.id, 22, TIMESTAMP(DATE_ADD(UTC_DATE(), INTERVAL d.n DAY), '15:00:00'), e.max_group, 'open', UTC_TIMESTAMP() FROM experiences e JOIN (SELECT 2 AS n UNION SELECT 5 UNION SELECT 9 UNION SELECT 13) d WHERE e.business_id = 22 AND e.title = 'Cours en famille : msemen et briouates' AND NOT EXISTS (SELECT 1 FROM experience_sessions x WHERE x.experience_id = e.id);

-- ---------------------------------------------------------------------
-- Chef à domicile : deux cheffes (pro54 et pro55@synkra.test), options de chaque chef,
-- rangement compris, menus de fiançailles et de l'Aïd.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (54, '00000054-0000-4000-8000-000000000054', 'Nadia', 'Berrada', 'pro54@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (55, '00000055-0000-4000-8000-000000000055', 'Khadija', 'Bennani', 'pro55@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (54, 'business_owner'), (55, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (54, 'enrolled'), (55, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 54, 'eeeeeeee-0054-4eee-8eee-eeeeeeeeeeee', 54, bt.id, 'Cheffe Nadia — Table de Marrakech', 'Cheffe Nadia — Table de Marrakech', 'auto_entrepreneur', 'RC-DEMO-000054',
    'Cheffe à domicile à Marrakech : tajines, tanjia, mrouzia et grandes tables de fête.', 'MA', 'Marrakech', '', NULL, 'pro54@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='private_chef';
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 55, 'eeeeeeee-0055-4eee-8eee-eeeeeeeeeeee', 55, bt.id, 'Cheffe Khadija — Cuisine de Rabat', 'Cheffe Khadija — Cuisine de Rabat', 'auto_entrepreneur', 'RC-DEMO-000055',
    'Cheffe à domicile à Rabat : couscous du vendredi, rfissa, pastilla et tables de l''Aïd.', 'MA', 'Rabat', '', NULL, 'pro55@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='private_chef';
INSERT IGNORE INTO chef_profiles (business_id, headline, bio, specialties, cities_served, min_guests, max_guests, travel_fee, currency, min_notice_days, max_events_per_day, is_accepting, extras, updated_at)
SELECT p.* FROM (
  SELECT 54 AS business_id, 'La cuisine marrakchie de ma mère, chez vous' AS headline,
    'Cheffe née dans la médina de Marrakech. J''ai appris la tanjia et la mrouzia avec ma mère, puis j''ai cuisiné dix ans dans des riads. Je fais les courses au souk le matin même.' AS bio,
    'Tanjia, mrouzia, tajines, pastilla, tables de fiançailles' AS specialties, 'Marrakech, Ourika, Agafay' AS cities_served, 2 AS min_guests, 40 AS max_guests, 150.00 AS travel_fee, 'MAD' AS currency, 3 AS min_notice_days, 1 AS max_events_per_day, 1 AS is_accepting,
    'Serveuse en tenue traditionnelle — 300 MAD\nVaisselle traditionnelle (tajines, plats en argent, théières) — 400 MAD\nDécoration de la table (nappes brodées, fleurs, bougies) — 500 MAD\nPlateau de pâtisseries marocaines — 350 MAD' AS extras, UTC_TIMESTAMP() AS updated_at
  UNION ALL SELECT 55, 'Les recettes de Rabat et de Salé, comme à la maison',
    'Cheffe de Rabat, spécialiste des repas de famille et des fêtes. Couscous du vendredi, rfissa et pastilla : tout est fait maison, même la semoule roulée à la main.',
    'Couscous, rfissa, pastilla, msemen et baghrir, tables de l''Aïd', 'Rabat, Salé, Témara, Kénitra', 2, 30, 120.00, 'MAD', 2, 1, 1,
    'Serveuse pour le service à table — 250 MAD\nVaisselle traditionnelle — 350 MAD\nDécoration de la table — 450 MAD\nThé à la menthe servi à la théière — 200 MAD', UTC_TIMESTAMP()
) p WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = p.business_id);
UPDATE chef_profiles SET extras = 'Serveur en tenue traditionnelle — 300 MAD\nVaisselle traditionnelle — 400 MAD\nDécoration de la table — 500 MAD' WHERE business_id = 7 AND extras IS NULL;
UPDATE chef_profiles SET extras = 'Serveur pour le service à table — 250 MAD\nVaisselle traditionnelle — 300 MAD\nDécoration de la table — 400 MAD' WHERE business_id = 32 AND extras IS NULL;
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Tajine et tanjia marrakchis', 'moroccan', 'Le repas du vendredi à Marrakech, cuit doucement chez vous.', 'Salades marocaines : zaalouk, taktouka, carottes au cumin
Briouates à la viande hachée
Tanjia marrakchia au citron confit
Tajine de poulet aux olives
Pain maison
Oranges à la cannelle
Thé à la menthe', 300, 4, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Tajine et tanjia marrakchis');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Menu des fiançailles', 'moroccan', 'Une grande table pour la famille des deux fiancés.', 'Jus d''orange et jus d''avocat
Assortiment de briouates et cigares
Pastilla au poulet et amandes
Méchoui d''épaule d''agneau
Tajine d''agneau aux pruneaux et amandes
Salade de fruits
Plateau de pâtisseries : cornes de gazelle, ghriba, fekkas
Thé à la menthe', 250, 8, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Menu des fiançailles');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Table de l''Aïd al-Adha', 'moroccan', 'Les plats du jour de l''Aïd : boulfaf, mrouzia et tajine.', 'Boulfaf : brochettes de foie grillées
Tajine de tête et pieds aux pois chiches
Mrouzia aux raisins secs et amandes
Salades marocaines
Pain maison
Fruits de saison
Thé à la menthe', 300, 6, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Table de l''Aïd al-Adha');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Ftour marrakchi', 'moroccan', 'Le ftour de Ramadan, servi à l''heure de l''adhan.', 'Dattes et lait
Harira
Chebakia et sellou
Msemen et baghrir au miel
Œufs durs au cumin
Briouates
Jus frais
Thé à la menthe', 250, 6, 1, 1, 0, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Ftour marrakchi');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 55, 'Couscous du vendredi', 'moroccan', 'La semoule roulée à la main, sept légumes et bouillon parfumé.', 'Salade marocaine
Couscous aux sept légumes et à l''agneau
Tfaya aux oignons et raisins secs
Lben
Fruits de saison
Thé à la menthe', 250, 6, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 55 AND title = 'Couscous du vendredi');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 55, 'Rfissa de fête', 'moroccan', 'Pour une naissance ou une grande occasion.', 'Salades marocaines
Rfissa au poulet beldi, lentilles et fenugrec
Pain maison
Plateau de fruits
Thé à la menthe', 300, 4, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 55 AND title = 'Rfissa de fête');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 55, 'Table de l''Aïd el-Fitr', 'moroccan', 'Le matin de l''Aïd : msemen, baghrir et gâteaux.', 'Msemen et baghrir au beurre et au miel
Harcha
Ghriba, fekkas et cornes de gazelle
Amlou et miel
Jus d''orange
Thé à la menthe et café', 200, 6, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 55 AND title = 'Table de l''Aïd el-Fitr');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 55, 'Menu des fiançailles rbati', 'moroccan', 'La table de la khotba, à la manière de Rabat.', 'Jus frais
Briouates et cigares
Pastilla au poulet et amandes
Tajine de poulet au citron confit
Tajine d''agneau aux pruneaux
Plateau de pâtisseries rbaties
Thé à la menthe', 250, 8, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 55 AND title = 'Menu des fiançailles rbati');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 55, 'Pastilla aux fruits de mer', 'moroccan', 'La pastilla de la côte : crevettes, calamars et poisson.', 'Salades marocaines
Pastilla aux fruits de mer
Poisson au four à la chermoula
Salade d''oranges à la cannelle
Thé à la menthe', 400, 4, 1, 1, 0, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 55 AND title = 'Pastilla aux fruits de mer');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 7, 'Menu des fiançailles', 'moroccan', 'Une grande table pour la famille des deux fiancés.', 'Jus frais
Briouates à la viande et au fromage
Pastilla au pigeon
Méchoui d''épaule d''agneau
Tajine d''agneau aux coings
Plateau de pâtisseries fassies
Thé à la menthe', 250, 8, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 7) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 7 AND title = 'Menu des fiançailles');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 32, 'Table de l''Aïd', 'moroccan', 'Le repas de l''Aïd, à la manière du Nord.', 'Boulfaf : brochettes de foie grillées
Tajine d''agneau aux pruneaux
Salades du Nord
Pain maison
Fruits de saison
Thé à la menthe', 300, 6, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 32 AND title = 'Table de l''Aïd');
UPDATE chef_menus SET includes_cleanup = 1 WHERE business_id IN (7, 32) AND title IN ('Dîner fassi', 'Ftour royal', 'Dîner du Nord');

-- Neggafa pour le jour J : une ou deux formules dans chaque boutique de caftans.
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active) SELECT UUID(), 8, 'Neggafa rbatia : 5 tenues et l''amaria', 'neggafa', 'La neggafa et deux assistantes toute la soirée : 5 changements de tenues (caftans et takchitas rbatis), parures, coiffure et maquillage retouchés à chaque tenue, entrée sur l''amaria portée par quatre porteurs.', NULL, NULL, 1, 12000, 4000, 'MAD', 1, 0, 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 8) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 8 AND name = 'Neggafa rbatia : 5 tenues et l''amaria');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active) SELECT UUID(), 28, 'Neggafa fassia : 7 tenues, bijoux et amaria', 'neggafa', 'La grande soirée fassie : 7 tenues dont la tenue fassia en brocart, la couronne et les bijoux en or, deux assistantes, l''amaria et ses porteurs.', NULL, NULL, 1, 15000, 5000, 'MAD', 1, 0, 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Neggafa fassia : 7 tenues, bijoux et amaria');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active) SELECT UUID(), 28, 'Neggafa pour la soirée du henné', 'neggafa', 'Pour le henné : 2 tenues (vert et takchita), bijoux, coiffure, et l''installation de la mariée sur le siège du henné.', NULL, NULL, 1, 5000, 1500, 'MAD', 1, 0, 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Neggafa pour la soirée du henné');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active) SELECT UUID(), 37, 'Neggafa tétouanaise : 5 tenues et l''amaria', 'neggafa', 'La neggafa du Nord : tenues tétouanaises brodées d''or, coiffe traditionnelle, bijoux, deux assistantes et l''amaria.', NULL, NULL, 1, 12500, 4000, 'MAD', 1, 0, 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Neggafa tétouanaise : 5 tenues et l''amaria');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active) SELECT UUID(), 38, 'Neggafa rifaine : tenues amazighes et bijoux en argent', 'neggafa', 'Tenues amazighes du Rif, bijoux en argent, foulards brodés et coiffure : la neggafa habille la mariée toute la soirée.', NULL, NULL, 1, 10000, 3000, 'MAD', 1, 0, 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 38) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 38 AND name = 'Neggafa rifaine : tenues amazighes et bijoux en argent');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active) SELECT UUID(), 39, 'Neggafa : 4 tenues pour le henné et la soirée', 'neggafa', 'Une formule simple : 4 tenues (henné et soirée), bijoux, coiffure et maquillage retouchés, une assistante.', NULL, NULL, 1, 10000, 3000, 'MAD', 1, 0, 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 39) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 39 AND name = 'Neggafa : 4 tenues pour le henné et la soirée');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active) SELECT UUID(), 40, 'Neggafa marrakchia : 6 tenues, amaria et mise en beauté', 'neggafa', '6 tenues, parures, coiffure et maquillage, deux assistantes, l''amaria et ses porteurs, et les lanternes pour l''entrée de la mariée.', NULL, NULL, 1, 14000, 4500, 'MAD', 1, 0, 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Neggafa marrakchia : 6 tenues, amaria et mise en beauté');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active) SELECT UUID(), 40, 'Neggafa pour la soirée du henné', 'neggafa', 'Pour le henné : 2 tenues, bijoux, coiffure et le siège du henné décoré.', NULL, NULL, 1, 4500, 1500, 'MAD', 1, 0, 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Neggafa pour la soirée du henné');

-- ---------------------------------------------------------------------
-- Coworking : équipements de chaque espace et abonnement au mois
-- ---------------------------------------------------------------------
INSERT IGNORE INTO resource_amenities (resource_id, amenity_id)
SELECT r.id, a.id FROM resources r INNER JOIN amenities a
WHERE (a.amenity_key IN ('wifi','wifi_fast','air_conditioning','coffee','tea'))
   OR (r.resource_type IN ('coworking','desk','office') AND a.amenity_key IN ('printer','lockers','phone_booth','kitchen'))
   OR (r.resource_type = 'desk' AND a.amenity_key = 'quiet_zone')
   OR (r.resource_type = 'office' AND a.amenity_key IN ('domiciliation','whiteboard','access_24_7'))
   OR (r.resource_type = 'meeting' AND a.amenity_key IN ('projector','screen','whiteboard','wheelchair'))
   OR (r.name LIKE '%terrasse%' AND a.amenity_key = 'terrace')
   OR (r.name LIKE '%patio%' AND a.amenity_key = 'terrace');

UPDATE resources SET month_price = ROUND(price * 18 / 50) * 50
WHERE month_price IS NULL AND pricing_unit = 'day' AND resource_type IN ('coworking','desk');
UPDATE resources SET month_price = ROUND(price * 20 / 100) * 100
WHERE month_price IS NULL AND pricing_unit = 'day' AND resource_type = 'office';

-- ---------------------------------------------------------------------
-- Vélos et scooters : inclus, services, circuits, autonomie, heure et semaine
-- ---------------------------------------------------------------------
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 9, 'Casque\nCadenas\nKit de réparation et pompe\nCarte des balades de la baie', 'Livraison à l’hôtel — 50 MAD\nSiège enfant — 20 MAD / jour\nAssurance casse et vol — 30 MAD / jour\nBalade guidée jusqu’à Sfiha — 150 MAD par personne', 'La corniche de Sabadia jusqu’à la plage de Quemado — 8 km, plat, 1 h\nLa route de Sfiha et l’île Nekor — 25 km, 2 h 30\nLe parc national d’Al Hoceima en VTT électrique — 40 km, demi-journée'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 9);
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 21, 'Casque\nCadenas en U\nGilet réfléchissant\nBouteille d’eau', 'Livraison à l’hôtel ou au riad — 40 MAD\nSiège enfant — 20 MAD / jour\nAssurance casse et vol — 25 MAD / jour\nBalade guidée dans la médina et le Mellah — 120 MAD par personne', 'La corniche de Martil — 12 km aller, plat, 1 h\nLa route de Cabo Negro — 25 km, 2 h, quelques côtes\nLe barrage de Smir en VTT électrique — 35 km, demi-journée'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 21);
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 41, 'Casque\nCadenas\nPanier ou sacoche\nBouteille d’eau fraîche', 'Livraison au riad ou à l’hôtel — 50 MAD\nSiège enfant — 20 MAD / jour\nAssurance casse et vol — 30 MAD / jour\nBalade guidée dans la palmeraie avec thé chez l’habitant — 200 MAD par personne', 'Le tour de la palmeraie — 25 km, plat, 2 h\nLes jardins de la Menara et l’Agdal — 15 km, 1 h 30\nLe lac de Lalla Takerkoust en vélo électrique — 40 km, journée'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 41);
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 42, 'Casque\nCadenas\nPorte-planche sur les vélos de plage\nCrème solaire en libre-service', 'Livraison à l’hôtel — 40 MAD\nSiège enfant — 20 MAD / jour\nAssurance casse et vol — 30 MAD / jour\nSortie guidée surf et vélo à Taghazout — 250 MAD par personne', 'La corniche d’Agadir jusqu’à la marina — 6 km, plat, 45 min\nLa route des plages jusqu’à Taghazout — 20 km, 2 h\nLa vallée du Paradis en scooter — 60 km, journée'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 42);

UPDATE rental_items SET range_km = CASE
    WHEN name LIKE '%Trottinette%' THEN 25
    WHEN name LIKE '%Fat bike%' OR name LIKE '%grosses roues%' THEN 70
    WHEN name LIKE '%cargo%' THEN 50
    WHEN kind = 'scooter' THEN 60
    ELSE 65 END
WHERE range_km IS NULL AND (kind = 'ebike' OR (kind = 'scooter' AND (name LIKE '%électrique%' OR name LIKE '%Trottinette%')))
  AND business_id IN (SELECT b.id FROM businesses b JOIN business_types t ON t.id = b.business_type_id WHERE t.type_key = 'bike_scooter');
UPDATE rental_items SET weekly_price = daily_price * 6
WHERE weekly_price IS NULL AND kind IN ('bike','ebike','scooter')
  AND business_id IN (SELECT b.id FROM businesses b JOIN business_types t ON t.id = b.business_type_id WHERE t.type_key = 'bike_scooter');
UPDATE rental_items SET hourly_price = GREATEST(20, ROUND(daily_price / 4 / 5) * 5)
WHERE hourly_price IS NULL AND kind IN ('bike','ebike')
  AND business_id IN (SELECT b.id FROM businesses b JOIN business_types t ON t.id = b.business_type_id WHERE t.type_key = 'bike_scooter');

-- ---------------------------------------------------------------------
-- Caftans : essayage, retouches, nettoyage, tissu et broderie, hommes et enfants
-- ---------------------------------------------------------------------
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 8, 'Nettoyage au retour\nHousse de transport\nCeinture assortie au caftan', 'Essayage en boutique sur rendez-vous — offert\nRetouches de longueur et de taille — 100 MAD\nLivraison et retrait à domicile à Rabat — 80 MAD\nRéservation en ligne de la neggafa et des tenues', 'Réservez 2 à 3 semaines avant la fête\nVenez essayer avec vos chaussures de soirée\nTenues pour hommes et enfants disponibles'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 8);
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 28, 'Nettoyage au retour\nHousse et cintre\nMdama assortie sur les lebsas fassias', 'Essayage dans notre maison de la médina — offert\nRetouches faites par notre maâlma — 120 MAD\nMise en beauté la veille de la fête — 400 MAD\nLivraison à domicile à Fès — 60 MAD', 'Réservez au moins 3 semaines avant un mariage\nLes lebsas fassias se portent avec leurs bijoux : demandez la parure\nJabadors pour hommes et garçons disponibles'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28);
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 37, 'Nettoyage au retour\nHousse de transport', 'Essayage en boutique — offert\nRetouches — 100 MAD\nCoiffe tétouanaise posée le jour J — 250 MAD', 'Réservez 2 semaines avant la fête\nDjellabas et babouches pour hommes et garçons'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37);
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 38, 'Nettoyage au retour\nFoulard assorti aux tenues amazighes', 'Essayage en boutique — offert\nRetouches — 80 MAD\nPose des bijoux en argent par notre artisane — 150 MAD', 'Les bijoux en argent sont lourds : essayez-les avec la tenue\nTenues du Rif pour hommes et enfants'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 38);
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 39, 'Nettoyage au retour\nHousse de transport\nJupon pour les robes de mariée', 'Essayage sur rendez-vous, même le samedi — offert\nRetouches en 48 h — 100 MAD\nLivraison à Témara et Rabat — 60 MAD', 'Réservez 2 à 3 semaines avant la fête\nCaftans assortis mère et fille\nJabadors pour garçons disponibles'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 39);
INSERT IGNORE INTO rental_shop_info (business_id, included, services, routes)
SELECT 40, 'Nettoyage au retour\nHousse de transport\nBabouches assorties aux jabadors', 'Essayage dans notre showroom de Guéliz — offert\nRetouches — 120 MAD\nLivraison au riad ou à la salle de fête — 80 MAD\nAmaria avec porteurs et lanternes', 'Réservez au moins 3 semaines avant un mariage\nTenues pour toute la famille : mariée, hommes et enfants'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40);

UPDATE rental_items SET fabric = CASE
    WHEN name LIKE '%velours%' THEN 'Velours de soie, broderie sfifa et aakad faite main'
    WHEN name LIKE '%brocart%' THEN 'Brocart tissé, galons dorés et boutons aakad'
    WHEN name LIKE '%satin%' THEN 'Satin duchesse, broderie ton sur ton'
    WHEN name LIKE '%mousseline%' THEN 'Mousseline doublée, broderie perlée'
    WHEN name LIKE '%dentelle%' THEN 'Dentelle et tulle, perles cousues main'
    WHEN name LIKE '%crêpe%' THEN 'Crêpe fluide, broderie au fil d’or'
    WHEN name LIKE '%organza%' THEN 'Organza brodé, doublure en satin'
    WHEN name LIKE '%tulle%' THEN 'Tulle brodé de strass sur fond satin'
    WHEN name LIKE '%perle%' OR name LIKE '%crista%' THEN 'Soie sauvage, broderie de perles et cristaux'
    WHEN kind = 'jabador' THEN 'Mlifa légère, sfifa et boutons faits main'
    WHEN kind = 'djellaba' THEN 'Laine fine ou coton, finitions sfifa'
    WHEN name LIKE '% d’or%' OR name LIKE '% et or%' OR name LIKE '%doré%' THEN 'Soie et fil d’or, broderie mâalem'
    WHEN kind = 'takchita' THEN 'Deux pièces : dfina brodée sur un caftan de soie'
    ELSE 'Tissu de soirée, broderie traditionnelle faite main' END
WHERE fabric IS NULL AND kind IN ('caftan','takchita','djellaba','jabador')
  AND business_id IN (SELECT b.id FROM businesses b JOIN business_types t ON t.id = b.business_type_id WHERE t.type_key = 'outfit_rental');

INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 8, 'Jabador de garçon blanc et or', 'jabador', 'Jabador trois pièces pour garçon : tunique, pantalon et gilet brodé, avec babouches et tarbouche.', 'Enfant 4-10 ans', 'Blanc et or', 4, 150, 400, 'MAD', 1, 0, 1, 'Mlifa légère, sfifa dorée' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 8) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 8 AND name = 'Jabador de garçon blanc et or');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 8, 'Caftan de fillette rose poudré', 'caftan', 'Petit caftan avec ceinture assortie, pour les fiançailles et les mariages.', 'Enfant 3-8 ans', 'Rose poudré', 3, 150, 400, 'MAD', 1, 0, 1, 'Satin, broderie perlée' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 8) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 8 AND name = 'Caftan de fillette rose poudré');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Jabador fassi pour homme', 'jabador', 'Jabador trois pièces brodé à Fès, pour le marié ou les invités.', 'M à XXL', 'Bleu nuit', 3, 300, 800, 'MAD', 1, 0, 1, 'Drap de laine fine, sfifa et aakad' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Jabador fassi pour homme');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Jabador de garçon vert émeraude', 'jabador', 'Le même jabador en petite taille, pour accompagner les mariés.', 'Enfant 4-10 ans', 'Vert émeraude', 3, 150, 400, 'MAD', 1, 0, 1, 'Mlifa, sfifa dorée' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Jabador de garçon vert émeraude');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Caftan de fillette fassi', 'caftan', 'Petit caftan blanc et or, comme celui de maman.', 'Enfant 3-8 ans', 'Blanc et or', 3, 160, 400, 'MAD', 1, 0, 1, 'Brocart léger, galons dorés' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Caftan de fillette fassi');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 37, 'Djellaba de garçon blanche', 'djellaba', 'Djellaba à capuche pour garçon, avec babouches, pour l’Aïd et les fêtes.', 'Enfant 4-12 ans', 'Blanc', 4, 100, 300, 'MAD', 1, 0, 1, 'Coton fin, finitions sfifa' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Djellaba de garçon blanche');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 38, 'Tenue rifaine de fillette', 'caftan', 'Robe blanche, foulard à pompons et petite ceinture, comme les tenues des mariées du Rif.', 'Enfant 3-10 ans', 'Blanc et multicolore', 3, 120, 300, 'MAD', 1, 0, 1, 'Coton brodé, pompons de laine' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 38) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 38 AND name = 'Tenue rifaine de fillette');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 39, 'Jabador homme beige brodé', 'jabador', 'Jabador trois pièces pour le marié, les pères et les frères.', 'M à XXL', 'Beige', 4, 280, 700, 'MAD', 1, 0, 1, 'Mlifa, broderie ton sur ton' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 39) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 39 AND name = 'Jabador homme beige brodé');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 39, 'Jabador de garçon beige', 'jabador', 'Assorti au jabador homme : père et fils habillés pareil.', 'Enfant 4-10 ans', 'Beige', 4, 140, 400, 'MAD', 1, 0, 1, 'Mlifa, broderie ton sur ton' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 39) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 39 AND name = 'Jabador de garçon beige');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Jabador de garçon vert et or', 'jabador', 'Le petit frère du jabador vert et or, avec babouches.', 'Enfant 4-10 ans', 'Vert et or', 3, 150, 400, 'MAD', 1, 0, 1, 'Mlifa, sfifa dorée' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Jabador de garçon vert et or');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Caftan de fillette bleu nuit', 'caftan', 'Petit caftan brodé de cristaux, assorti au caftan bleu nuit.', 'Enfant 3-8 ans', 'Bleu nuit', 3, 160, 400, 'MAD', 1, 0, 1, 'Velours, broderie de cristaux' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Caftan de fillette bleu nuit');

-- ---------------------------------------------------------------------
-- Chef à domicile : régimes, dégustation, menus de l’aqiqa et d’anniversaire
-- ---------------------------------------------------------------------
UPDATE chef_profiles SET diets = 'Végétarien, sans gluten, spécial diabétique, sans lactose' WHERE business_id = 7 AND diets IS NULL;
UPDATE chef_profiles SET tasting = 'Avant un mariage ou des fiançailles : dégustation pour 2 personnes — 500 MAD, déduits du prix' WHERE business_id = 7 AND tasting IS NULL;
UPDATE chef_profiles SET diets = 'Végétarien, pescétarien, sans gluten' WHERE business_id = 32 AND diets IS NULL;
UPDATE chef_profiles SET tasting = 'Avant un grand événement : dégustation pour 2 — 400 MAD, déduits du prix' WHERE business_id = 32 AND tasting IS NULL;
UPDATE chef_profiles SET diets = 'Végétarien, sans gluten, spécial diabétique, sans sel ajouté' WHERE business_id = 54 AND diets IS NULL;
UPDATE chef_profiles SET tasting = 'Avant un mariage, des fiançailles ou une aqiqa : dégustation chez vous pour 2 — 350 MAD, déduits' WHERE business_id = 54 AND tasting IS NULL;
UPDATE chef_profiles SET diets = 'Végétarien, spécial diabétique, sans gluten, menu enfants' WHERE business_id = 55 AND diets IS NULL;
UPDATE chef_profiles SET tasting = 'Dégustation pour 2 avant un grand événement — 300 MAD, offerte si vous réservez' WHERE business_id = 55 AND tasting IS NULL;
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Menu de l’aqiqa (sbou’)', 'moroccan', 'Pour le septième jour du bébé : le repas des invités, le matin et le soir.', 'Harcha, msemen et baghrir du matin
Thé à la menthe et café
Mrouzia d’agneau aux amandes et raisins secs
Tajine de viande aux pruneaux
Salade de fruits de saison
Plateau de cornes de gazelle et ghriba', 280, 10, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Menu de l’aqiqa (sbou’)');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 55, 'Menu de l’aqiqa rbati', 'moroccan', 'La fête du nouveau-né à la manière de Rabat, avec le sellou pour la maman.', 'Salades marocaines variées
Pastilla au poulet
Tajine d’agneau aux coings
Sellou pour la maman et les invités
Fruits et pâtisseries
Thé à la menthe', 260, 10, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 55 AND title = 'Menu de l’aqiqa rbati');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 7, 'Menu de l’aqiqa fassi', 'moroccan', 'Le repas du sbou’ à la fassie, pour la famille et les voisins.', 'Harira et chebakia
Pastilla au pigeon
Méchoui d’agneau et cumin
Couscous aux sept légumes
Pâtisseries fassies
Thé à la menthe', 320, 12, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 7) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 7 AND title = 'Menu de l’aqiqa fassi');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Menu d’anniversaire marocain', 'moroccan', 'Un anniversaire à la maison : entrées à partager, plat de fête et gâteau.', 'Briouates et salades à partager
Tajine de poulet au citron confit et olives
Brochettes de kefta
Gâteau d’anniversaire aux amandes et à la fleur d’oranger
Jus frais et thé à la menthe', 220, 6, 1, 0, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Menu d’anniversaire marocain');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 55, 'Menu d’anniversaire des enfants', 'moroccan', 'Pour les petits : des plats qu’ils aiment, sans épices, et un gâteau maison.', 'Mini pastillas au poulet
Brochettes de poulet et frites maison
Mini msemen au fromage
Gâteau d’anniversaire au chocolat
Jus d’orange pressé', 150, 8, 1, 0, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 55 AND title = 'Menu d’anniversaire des enfants');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 32, 'Menu d’anniversaire du Nord', 'moroccan', 'Un anniversaire autour des saveurs de Tétouan et de la mer.', 'Salade de poulpe et salade tétouanaise
Pastilla aux fruits de mer
Poisson au four à la chermoula
Gâteau d’anniversaire aux fruits
Thé à la menthe et pâtisseries', 260, 6, 1, 0, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 32 AND title = 'Menu d’anniversaire du Nord');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Menu végétarien du marché', 'vegetarian', 'Sans viande ni poisson, avec les légumes du marché : idéal aussi pour un régime léger.', 'Zaalouk et taktouka
Briouates aux légumes et fromage frais
Tajine berbère aux légumes
Couscous aux sept légumes et pois chiches
Salade d’oranges à la cannelle', 200, 4, 1, 0, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Menu végétarien du marché');

-- ---------------------------------------------------------------------
-- Cuisine marocaine : temps de livraison, plat du jour et formules complètes
-- ---------------------------------------------------------------------
UPDATE food_kitchen_settings SET delivery_minutes = 35 WHERE business_id = 6 AND delivery_minutes IS NULL;
UPDATE food_kitchen_settings SET delivery_minutes = 40 WHERE business_id = 15 AND delivery_minutes IS NULL;
UPDATE food_kitchen_settings SET delivery_minutes = 25 WHERE business_id = 16 AND delivery_minutes IS NULL;
UPDATE food_kitchen_settings SET delivery_minutes = 30 WHERE business_id = 29 AND delivery_minutes IS NULL;
UPDATE food_kitchen_settings SET delivery_minutes = 30 WHERE business_id = 30 AND delivery_minutes IS NULL;
UPDATE food_kitchen_settings SET delivery_minutes = 45 WHERE business_id = 31 AND delivery_minutes IS NULL;
UPDATE food_kitchen_settings SET delivery_minutes = 35 WHERE business_id = 33 AND delivery_minutes IS NULL;
UPDATE food_kitchen_settings SET delivery_minutes = 30 WHERE business_id = 34 AND delivery_minutes IS NULL;
UPDATE food_dishes SET day_of_week = 5 WHERE business_id = 6 AND name = 'Couscous aux sept légumes' AND day_of_week IS NULL;
UPDATE food_dishes SET day_of_week = 7 WHERE business_id = 6 AND name = 'Rfissa' AND day_of_week IS NULL;
UPDATE food_dishes SET day_of_week = 5 WHERE business_id = 15 AND name = 'Couscous royal de fête' AND day_of_week IS NULL;
UPDATE food_dishes SET day_of_week = 6 WHERE business_id = 29 AND name = 'Marmite de la mer' AND day_of_week IS NULL;
UPDATE food_dishes SET day_of_week = 5 WHERE business_id = 29 AND name = 'Tajine de poisson au citron' AND day_of_week IS NULL;
UPDATE food_dishes SET day_of_week = 7 WHERE business_id = 33 AND name = 'Harira de la place' AND day_of_week IS NULL;
UPDATE food_dishes SET day_of_week = 3 WHERE business_id = 33 AND name = 'Tajine berbère aux légumes' AND day_of_week IS NULL;
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags, is_formula) SELECT UUID(), 6, 'Formule fassia : harira, tajine, dessert et thé', 'Une harira, un tajine de poulet au citron confit, une salade d’oranges à la cannelle, puis le thé à la menthe et deux cornes de gazelle.', 'platter', 'Fès', 150, 1, 0, 0, 0, 1, 0, UTC_TIMESTAMP(), 'Pour 1 : harira 1 bol (tomates, lentilles, pois chiches, agneau, céleri, farine, œuf) ; tajine de poulet au citron confit 1 part (poulet 300 g, oignons, citron confit, olives) ; salade d’oranges à la cannelle ; thé à la menthe ; 2 cornes de gazelle (amandes, farine, fleur d’oranger) ; pain 1 (farine de blé)', 'gluten,milk,eggs,sesame,celery,nuts', 'starch,salt,sugar', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 6) AND NOT EXISTS (SELECT 1 FROM food_dishes WHERE business_id = 6 AND name = 'Formule fassia : harira, tajine, dessert et thé');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags, is_formula) SELECT UUID(), 15, 'Formule famille pour 4 : salades, pastilla, couscous royal, fruits et thé', 'Pour un repas de famille complet : salades marocaines, pastilla au poulet, couscous royal, fruits de saison et thé à la menthe avec pâtisseries.', 'platter', 'Casablanca', 650, 4, 0, 0, 0, 1, 0, UTC_TIMESTAMP(), 'Pour 4 : salades marocaines 6 sortes ; pastilla au poulet 1 (feuilles de brick, poulet, œufs, amandes, cannelle) ; couscous royal (semoule de blé dur, agneau, poulet, merguez, légumes, pois chiches) ; fruits de saison 1 kg ; thé à la menthe ; pâtisseries 12', 'gluten,milk,eggs,nuts,sulphites', 'starch,fat,red_meat,sugar', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 15) AND NOT EXISTS (SELECT 1 FROM food_dishes WHERE business_id = 15 AND name = 'Formule famille pour 4 : salades, pastilla, couscous royal, fruits et thé');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags, is_formula) SELECT UUID(), 29, 'Formule de la mer : soupe, tajine de poisson, dessert et thé', 'La soupe de poisson du jour, un tajine de poisson au citron, une salade de fruits et le thé à la menthe.', 'platter', 'Agadir', 170, 1, 0, 0, 0, 1, 0, UTC_TIMESTAMP(), 'Pour 1 : soupe de poisson 1 bol (poissons de roche, moules, tomates, céleri) ; tajine de poisson au citron 1 part (poisson blanc 300 g, chermoula, pommes de terre, tomates, citron) ; salade de fruits de saison ; thé à la menthe ; pain 1 (farine de blé)', 'gluten,fish,molluscs,celery', 'salt,seafood', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 29) AND NOT EXISTS (SELECT 1 FROM food_dishes WHERE business_id = 29 AND name = 'Formule de la mer : soupe, tajine de poisson, dessert et thé');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags, is_formula) SELECT UUID(), 31, 'Formule déjeuner : salades, tajine, pâtisseries et thé', 'Pour un déjeuner au bureau ou en famille : salades marocaines, tajine du jour, pâtisseries fines et thé à la menthe.', 'platter', 'Marrakech', 160, 1, 0, 0, 0, 1, 0, UTC_TIMESTAMP(), 'Pour 1 : salades marocaines 3 sortes (zaalouk, taktouka, carottes au cumin) ; tajine du jour 1 part (poulet ou bœuf, légumes) ; 3 pâtisseries fines (amandes, farine, miel) ; thé à la menthe ; pain 1 (farine de blé)', 'gluten,nuts,eggs,sesame', 'salt,sugar', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 31) AND NOT EXISTS (SELECT 1 FROM food_dishes WHERE business_id = 31 AND name = 'Formule déjeuner : salades, tajine, pâtisseries et thé');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags, is_formula) SELECT UUID(), 33, 'Formule de la place : harira, tanjia, dessert et thé', 'Comme sur la place Jemaa el-Fna : une harira, la tanjia marrakchia, une orange à la cannelle et le thé à la menthe.', 'platter', 'Marrakech', 120, 1, 0, 0, 0, 1, 0, UTC_TIMESTAMP(), 'Pour 1 : harira 1 bol (tomates, lentilles, pois chiches, bœuf, céleri, farine, œuf) ; tanjia 1 part (jarret de bœuf 300 g, citron confit, cumin, safran, smen) ; oranges à la cannelle ; thé à la menthe ; pain 1 (farine de blé)', 'gluten,milk,eggs,sesame,celery', 'salt,red_meat,fat', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 33) AND NOT EXISTS (SELECT 1 FROM food_dishes WHERE business_id = 33 AND name = 'Formule de la place : harira, tanjia, dessert et thé');

-- ---------------------------------------------------------------------
-- Chefs : chacun sa cuisine. Chef Yassir passe à la cuisine gastronomique
-- moderne ; ses menus marocains sont repris par Chef Amine. Plats avec photo
-- et composition, et tables complètes pour chaque chef.
-- ---------------------------------------------------------------------
UPDATE chef_menus SET business_id = 7 WHERE business_id = 32 AND cuisine = 'moroccan' AND EXISTS (SELECT 1 FROM businesses WHERE id = 7) AND title IN ('Bissara et pain du matin','Poisson de Tanger au four','Tajine de kefta en famille','Déjeuner de salades marocaines','Dîner du Nord','Table de l''Aïd','Menu d’anniversaire du Nord');
UPDATE businesses SET display_name = 'Chef Yassir — Gastronomie moderne', legal_name = 'Chef Yassir — Gastronomie moderne', description = 'Chef à domicile à Tanger : cuisine gastronomique moderne, plats dressés à l’assiette et tables à partager.' WHERE id = 32 AND display_name = 'Chef Yassir — Saveurs du Nord';
UPDATE chef_profiles SET headline = 'Cuisine gastronomique moderne, chez vous', bio = 'Chef né à Tanger, formé en cuisine gastronomique. Je dresse chaque assiette comme au restaurant, avec des produits frais du marché.', specialties = 'Filet de bœuf, bœuf Wellington, magret à l’orange, risotto, plats modernes à partager' WHERE business_id = 32 AND headline = 'La cuisine du Nord, chez vous';
UPDATE chef_profiles SET specialties = 'Cuisine marocaine traditionnelle : couscous, rfissa, seffa, pastilla, tajines, bissara et poissons du Nord' WHERE business_id = 7 AND specialties = 'Tajines, pastilla, pâtisserie';
UPDATE chef_profiles SET specialties = 'Tanjia, mrouzia, tajines, tables de fiançailles et cuisine gastronomique créative' WHERE business_id = 54 AND specialties = 'Tanjia, mrouzia, tajines, pastilla, tables de fiançailles';
UPDATE chef_profiles SET specialties = 'Cuisine marocaine raffinée : mrouzia, pastilla, tanjia, couscous, rfissa, tables de l''Aïd' WHERE business_id = 55 AND specialties = 'Couscous, rfissa, pastilla, msemen et baghrir, tables de l''Aïd';
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Filet de bœuf sauce aux champignons', 'Viande tendre, purée de pommes de terre et sauce crémeuse aux champignons', 'assets/chef/dishes/filet-boeuf-champignons.webp', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Pavé de saumon sauce citronnée', 'Saumon grillé, asperges et légumes de saison, sauce au beurre citronné', 'assets/chef/dishes/pave-saumon-citron.webp', 2 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Raviolis farcis à la viande', 'Pâtes fraîches, farce de bœuf aux herbes, sauce au parmesan', 'assets/chef/dishes/raviolis-viande.webp', 3 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Magret de canard à l’orange', 'Magret rosé, sauce à l’orange, purée de carottes et carottes rôties', 'assets/chef/dishes/magret-orange.webp', 4 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Risotto aux crevettes', 'Riz crémeux, crevettes sautées, tuile de parmesan', 'assets/chef/dishes/risotto-crevettes.webp', 5 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Bœuf Wellington', 'Filet de bœuf, champignons et crêpe aux herbes en pâte feuilletée, purée maison (sans porc)', 'assets/chef/dishes/boeuf-wellington.webp', 6 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Poulet rôti aux épices douces', 'Poulet rôti façon « Sunday roast » marocain : épices douces, pommes de terre rôties, citron et jus de cuisson', 'assets/chef/dishes/poulet-roti-epices-douces.webp', 7 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Cuisse de poulet, frites maison et sauce au citron', 'Cuisse de poulet dorée, frites maison, salade et sauce crémeuse au citron', 'assets/chef/dishes/poulet-roti-frites.webp', 8 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Brochettes de kefta et 3 sauces', 'Kefta grillée, sauce yaourt-citron, tomate confite et herbes à la coriandre', 'assets/chef/dishes/brochettes-kefta-trois-sauces.webp', 9 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Brochettes de kefta et de légumes', 'Kefta grillée, brochettes de courgettes, poivrons et tomates, sauce au yaourt', 'assets/chef/dishes/brochettes-kefta-legumes.webp', 10 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Kefta de poulet, yaourt au miel et carottes à la chermoula', 'Brochettes de poulet haché, yaourt, filet de miel, carottes au cumin et à la coriandre', 'assets/chef/dishes/kefta-poulet-yaourt-carottes.webp', 11 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Mini tacos marocains', 'Galette, poulet épicé, pommes de terre, fromage et sauce maison', 'assets/chef/dishes/mini-tacos-marocains.webp', 12 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Quesadillas au poulet et fromage fondu', 'Galette dorée, poulet effiloché aux épices et fromage gratiné', 'assets/chef/dishes/quesadillas-poulet.webp', 13 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Bowl poulet, légumes rôtis et chermoula douce', 'Poulet, brocoli et patate douce rôtis, crudités, sauce chermoula douce', 'assets/chef/dishes/bowl-poulet-chermoula.webp', 14 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Bowl quinoa, poulet grillé et pois chiches', 'Quinoa, poulet grillé, pois chiches, avocat, betterave et chou rouge', 'assets/chef/dishes/bowl-quinoa-poulet.webp', 15 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 32, 'Oranges à la cannelle façon restaurant', 'Oranges en rondelles, cannelle, menthe et fleur d’oranger', 'assets/chef/dishes/oranges-cannelle.webp', 16 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 54, 'Suprême de volaille sauce forestière', 'Volaille tendre, sauce aux champignons et purée maison', 'assets/chef/dishes/supreme-volaille-forestiere.webp', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 54, 'Linguine aux fruits de mer', 'Pâtes fraîches, crevettes, moules, calamars et sauce crémeuse', 'assets/chef/dishes/linguine-fruits-de-mer.webp', 2 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 54, 'Aubergines farcies façon gastronomique', 'Aubergines garnies de viande hachée, légumes et herbes, coulis de tomate', 'assets/chef/dishes/aubergines-farcies.webp', 3 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 54, 'Lasagnes maison revisitées', 'Pâtes fraîches, viande mijotée, béchamel et fromage gratiné', 'assets/chef/dishes/lasagnes-maison.webp', 4 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 54, 'Noix de Saint-Jacques poêlées', 'Saint-Jacques dorées, purée onctueuse et sauce au beurre citronné', 'assets/chef/dishes/saint-jacques.webp', 5 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 54, 'Vol-au-vent aux champignons', 'Pâte feuilletée croustillante, garniture crémeuse et herbes fraîches', 'assets/chef/dishes/vol-au-vent.webp', 6 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 7, 'Couscous marocain aux sept légumes', 'Semoule fine, légumes de saison, pois chiches et viande tendre', 'assets/chef/dishes/couscous-sept-legumes.webp', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 7);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 7, 'Rfissa traditionnelle', 'Msemen découpé, poulet, lentilles et sauce parfumée au fenugrec', 'assets/chef/dishes/rfissa.webp', 2 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 7);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 7, 'Tajine d’agneau aux petits pois et artichauts', 'Agneau mijoté avec petits pois, artichauts, carottes et épices marocaines', 'assets/chef/dishes/tajine-agneau-petits-pois.webp', 3 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 7);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 7, 'Seffa medfouna', 'Vermicelles à la vapeur, poulet caché à l’intérieur, amandes, cannelle et sucre glace', 'assets/chef/dishes/seffa-medfouna.webp', 4 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 7);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 7, 'Pastilla aux fruits de mer', 'Feuilles croustillantes, fruits de mer, vermicelles et épices', 'assets/chef/dishes/pastilla-fruits-de-mer.webp', 5 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 7);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 55, 'Mrouzia d’agneau', 'Agneau mijoté au miel, raisins secs, amandes et épices marocaines', 'assets/chef/dishes/mrouzia.webp', 1 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 55, 'Pastilla au poulet et aux amandes', 'Pastilla croustillante, parfumée à la cannelle et joliment dressée', 'assets/chef/dishes/pastilla-poulet-amandes.webp', 2 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 55, 'Tanjia marrakchia', 'Bœuf ou agneau longuement mijoté avec citron confit, cumin et safran', 'assets/chef/dishes/tanjia.webp', 3 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 55, 'Briouates aux fruits de mer', 'Petites feuilles croustillantes garnies de crevettes et de poisson', 'assets/chef/dishes/briouates-fruits-de-mer.webp', 4 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55);
INSERT IGNORE INTO chef_dishes (business_id, name, composition, photo_path, sort_order) SELECT 55, 'Kefta mkaouara', 'Boulettes de viande dans une sauce tomate aux épices, avec des œufs', 'assets/chef/dishes/kefta-mkaouara.webp', 5 FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55);
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 32, 'Dîner gastronomique moderne', 'french', 'Un dîner à l’assiette en quatre temps, dressé comme au restaurant.', 'Raviolis farcis à la viande
Pavé de saumon sauce citronnée
Filet de bœuf sauce aux champignons
Oranges à la cannelle façon restaurant', 450, 2, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 32 AND title = 'Dîner gastronomique moderne');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 32, 'Grande table gastronomique', 'french', 'Pour une soirée d’exception : risotto, magret et bœuf Wellington.', 'Risotto aux crevettes
Magret de canard à l’orange
Bœuf Wellington
Oranges à la cannelle façon restaurant', 550, 4, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 32 AND title = 'Grande table gastronomique');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 32, 'Table moderne à partager', 'fusion', 'Des plats modernes aux saveurs marocaines, posés au centre de la table.', 'Poulet rôti aux épices douces
Cuisse de poulet, frites maison et sauce au citron
Brochettes de kefta et 3 sauces
Brochettes de kefta et de légumes
Kefta de poulet, yaourt au miel et carottes à la chermoula
Mini tacos marocains
Quesadillas au poulet et fromage fondu
Bowl poulet, légumes rôtis et chermoula douce
Bowl quinoa, poulet grillé et pois chiches
Oranges à la cannelle façon restaurant', 220, 6, 1, 0, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 32) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 32 AND title = 'Table moderne à partager');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Dîner créatif de Nadia', 'fusion', 'La cuisine gastronomique créative de Nadia, servie à l’assiette.', 'Noix de Saint-Jacques poêlées
Aubergines farcies façon gastronomique
Suprême de volaille sauce forestière
Vol-au-vent aux champignons', 420, 4, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Dîner créatif de Nadia');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 54, 'Table créative à partager', 'fusion', 'Des plats généreux à partager en famille ou entre amis.', 'Linguine aux fruits de mer
Lasagnes maison revisitées
Vol-au-vent aux champignons
Aubergines farcies façon gastronomique', 280, 6, 1, 0, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 54) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 54 AND title = 'Table créative à partager');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 7, 'Table traditionnelle d’Amine', 'moroccan', 'Les grands plats marocains de fête, servis sur la table.', 'Pastilla aux fruits de mer
Couscous marocain aux sept légumes
Rfissa traditionnelle
Tajine d’agneau aux petits pois et artichauts
Seffa medfouna', 320, 6, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 7) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 7 AND title = 'Table traditionnelle d’Amine');
INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests, includes_groceries, includes_service, includes_cleanup, is_active, created_at) SELECT UUID(), 55, 'Table raffinée de Khadija', 'moroccan', 'Une table marocaine raffinée, de l’entrée au plat de fête.', 'Briouates aux fruits de mer
Pastilla au poulet et aux amandes
Kefta mkaouara
Tanjia marrakchia
Mrouzia d’agneau', 350, 6, 1, 1, 1, 1, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 55) AND NOT EXISTS (SELECT 1 FROM chef_menus WHERE business_id = 55 AND title = 'Table raffinée de Khadija');

-- Neggafa : prix de la soirée revus (10 000 à 15 000 MAD).
UPDATE rental_items SET daily_price = 12000, deposit = 4000 WHERE business_id = 8 AND kind = 'neggafa' AND name = 'Neggafa rbatia : 5 tenues et l''amaria' AND daily_price = 7000;
UPDATE rental_items SET daily_price = 15000, deposit = 5000 WHERE business_id = 28 AND kind = 'neggafa' AND name = 'Neggafa fassia : 7 tenues, bijoux et amaria' AND daily_price = 9000;
UPDATE rental_items SET daily_price = 5000, deposit = 1500 WHERE business_id = 28 AND kind = 'neggafa' AND name = 'Neggafa pour la soirée du henné' AND daily_price = 3000;
UPDATE rental_items SET daily_price = 12500, deposit = 4000 WHERE business_id = 37 AND kind = 'neggafa' AND name = 'Neggafa tétouanaise : 5 tenues et l''amaria' AND daily_price = 7500;
UPDATE rental_items SET daily_price = 10000, deposit = 3000 WHERE business_id = 38 AND kind = 'neggafa' AND name = 'Neggafa rifaine : tenues amazighes et bijoux en argent' AND daily_price = 6000;
UPDATE rental_items SET daily_price = 10000, deposit = 3000 WHERE business_id = 39 AND kind = 'neggafa' AND name = 'Neggafa : 4 tenues pour le henné et la soirée' AND daily_price = 5500;
UPDATE rental_items SET daily_price = 14000, deposit = 4500 WHERE business_id = 40 AND kind = 'neggafa' AND name = 'Neggafa marrakchia : 6 tenues, amaria et mise en beauté' AND daily_price = 8500;
UPDATE rental_items SET daily_price = 4500, deposit = 1500 WHERE business_id = 40 AND kind = 'neggafa' AND name = 'Neggafa pour la soirée du henné' AND daily_price = 2800;

-- Caftans : nouvelles tenues avec photo (Marrakech, Al Hoceima, Témara, Tétouan, Fès).
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Caftan lamé bronze à ceinture orange', 'caftan', 'Caftan en lamé bronze, galons et ceinture orange, porté sur une robe de satin rouille.', '38', 'Bronze et orange', 1, 650, 3000, 'MAD', 1, 0, 1, 'Lamé tissé, galons de soie orange' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Caftan lamé bronze à ceinture orange');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 38, 'Caftan noir brodé d’or et corail', 'caftan', 'Caftan noir aux épaules brodées d’or, liseré corail et ceinture dorée.', '40', 'Noir, or et corail', 2, 600, 3000, 'MAD', 1, 0, 1, 'Crêpe, broderie au fil d’or' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 38) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 38 AND name = 'Caftan noir brodé d’or et corail');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Caftan en velours prune brodé d’or', 'caftan', 'Caftan de velours aux manches larges, broderie dorée sur tout le bord et ceinture assortie.', '38', 'Prune et or', 1, 900, 4500, 'MAD', 1, 0, 1, 'Velours de soie, broderie au fil d’or' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Caftan en velours prune brodé d’or');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 39, 'Caftan en satin orange à manches dentelle', 'caftan', 'Caftan de satin orange brûlé, manches en dentelle ajourée et ceinture tressée.', '38', 'Orange brûlé', 1, 500, 2500, 'MAD', 1, 0, 1, 'Satin, dentelle ajourée' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 39) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 39 AND name = 'Caftan en satin orange à manches dentelle');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 37, 'Caftan vert sapin à sfifa bordeaux', 'caftan', 'Caftan vert sapin sur robe vert sauge, sfifa bordeaux et ceinture dorée brodée.', '40', 'Vert sapin et bordeaux', 1, 600, 3000, 'MAD', 1, 0, 1, 'Crêpe, sfifa et aakad faits main' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Caftan vert sapin à sfifa bordeaux');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Caftan rouge lamé or', 'caftan', 'Caftan rouge tissé de losanges dorés, ceinture et broche en argent.', '38', 'Rouge et or', 1, 750, 3500, 'MAD', 1, 0, 1, 'Lamé de soie, galons dorés' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Caftan rouge lamé or');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Caftan en velours moutarde brodé', 'caftan', 'Caftan de velours moutarde, broderie dorée et ivoire sur le devant et les manches, ceinture assortie.', '38', 'Moutarde et or', 1, 800, 4000, 'MAD', 1, 0, 1, 'Velours de soie, broderie au fil d’or' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Caftan en velours moutarde brodé');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 38, 'Caftan blanc en satin brodé', 'caftan', 'Caftan blanc tout simple, broderie ton sur ton et ceinture de satin : pour les fiançailles ou la sortie du hammam.', '40', 'Blanc', 2, 400, 2000, 'MAD', 1, 0, 1, 'Satin, broderie ton sur ton' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 38) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 38 AND name = 'Caftan blanc en satin brodé');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Caftan en tulle brodé violet et argent', 'caftan', 'Caftan de tulle brodé de fleurs violettes et argentées, sur une robe violette, ceinture en velours.', '38', 'Violet et argent', 1, 850, 4000, 'MAD', 1, 0, 1, 'Tulle brodé sur robe de crêpe' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Caftan en tulle brodé violet et argent');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 37, 'Caftan en velours aubergine et satin blanc', 'caftan', 'Caftan de velours aubergine, plastron brodé d’or, ouvert sur une robe de satin blanc.', '38', 'Aubergine et blanc', 1, 700, 3500, 'MAD', 1, 0, 1, 'Velours de soie, broderie au fil d’or' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Caftan en velours aubergine et satin blanc');

-- Caftans : sacs, bijoux et caftans de fillette avec photo.
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Minaudière dorée à sequins', 'accessory', 'Petit sac du soir à sequins dorés, anse et fermoir sertis de strass.', 'Unique', 'Doré champagne', 1, 70, 350, 'MAD', 1, 0, 1, 'Sequins, fermoir serti' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Minaudière dorée à sequins');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Sac de soirée doré scintillant', 'accessory', 'Sac du soir pailleté doré, anse rigide et chaîne pour l’épaule.', 'Unique', 'Doré', 2, 60, 300, 'MAD', 1, 0, 1, 'Tissu pailleté, chaîne dorée' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Sac de soirée doré scintillant');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 37, 'Sac de soirée rose scintillant', 'accessory', 'Sac du soir pailleté rose, anse rigide dorée et chaîne pour l’épaule.', 'Unique', 'Rose et doré', 2, 60, 300, 'MAD', 1, 0, 1, 'Tissu pailleté, chaîne dorée' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Sac de soirée rose scintillant');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Parure mdama aux pierres rouges et vertes', 'jewelry', 'Ceinture mdama ajourée, broche et boucles d’oreilles assorties aux pierres rouges et vertes.', 'Unique', 'Doré, rouge et vert', 1, 300, 1800, 'MAD', 1, 0, 1, 'Métal doré, pierres de couleur' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Parure mdama aux pierres rouges et vertes');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 37, 'Broche et mdama émeraude et rubis', 'jewelry', 'Grande broche à pampilles et ceinture mdama ciselée, pierres vertes et rouges.', 'Unique', 'Doré, vert et rouge', 1, 280, 1500, 'MAD', 1, 0, 1, 'Métal doré ciselé, pierres de couleur' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Broche et mdama émeraude et rubis');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Parure complète fassia aux pierres vertes', 'jewelry', 'La parure entière de la mariée : mdama, lebba, bracelets, broches, boucles d’oreilles et collier de perles vertes.', 'Unique', 'Doré et vert', 1, 450, 3000, 'MAD', 1, 0, 1, 'Métal doré filigrané, pierres vertes' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Parure complète fassia aux pierres vertes');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Boucles d’oreilles anciennes émail et émeraude', 'jewelry', 'Paire de boucles de style ancien : émail bleu, pierres vertes et rouges, perle et goutte verte.', 'Unique', 'Doré, vert et bleu', 1, 120, 800, 'MAD', 1, 0, 1, 'Or émaillé, pierres de couleur' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Boucles d’oreilles anciennes émail et émeraude');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Boucles d’oreilles pendantes vertes', 'jewelry', 'Longues boucles serties de strass, croissant et goutte verte.', 'Unique', 'Doré et vert d’eau', 2, 80, 400, 'MAD', 1, 0, 1, 'Métal doré, strass et pierre verte' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Boucles d’oreilles pendantes vertes');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 37, 'Caftan de fillette en organza rose', 'caftan', 'Robe de fillette en organza rose, plastron brodé et ceinture assortie.', 'Enfant 3-6 ans', 'Rose', 2, 150, 500, 'MAD', 1, 0, 1, 'Organza, plastron brodé' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Caftan de fillette en organza rose');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 38, 'Caftan de fillette rose et argent', 'caftan', 'Caftan de fillette en organza rose, plastron brodé argent, galon et ceinture argentés.', 'Enfant 4-8 ans', 'Rose et argent', 2, 150, 500, 'MAD', 1, 0, 1, 'Organza, broderie argentée' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 38) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 38 AND name = 'Caftan de fillette rose et argent');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Caftan de fillette bleu ciel et pêche', 'caftan', 'Caftan de fillette au haut pêche brodé d’or et à la jupe bleu ciel, ceinture dorée.', 'Enfant 6-10 ans', 'Bleu ciel et pêche', 1, 180, 600, 'MAD', 1, 0, 1, 'Crêpe, broderie au fil d’or' FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Caftan de fillette bleu ciel et pêche');

-- Caftans : chaussures de soirée avec photo.
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Escarpins blancs au talon feuilles d’or', 'accessory', 'Escarpins blancs pailletés, talon doré orné de feuilles et de fleurs.', '36 à 40', 'Blanc et or', 2, 70, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Escarpins blancs au talon feuilles d’or');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 8, 'Escarpins de cristal', 'accessory', 'Escarpins entièrement sertis de strass, papillon de cristal sur le bout.', '36 à 40', 'Argent cristal', 2, 80, 400, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 8) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 8 AND name = 'Escarpins de cristal');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Escarpins dorés au talon fleuri', 'accessory', 'Escarpins dorés pailletés, talon en feuilles d’or et fleurs blanches.', '36 à 40', 'Doré et blanc', 2, 70, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Escarpins dorés au talon fleuri');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 40, 'Sandales à nœud de strass et perles', 'accessory', 'Sandales à bout pointu, grand nœud de strass et bride de perles à la cheville.', '36 à 40', 'Rose poudré et argent', 2, 70, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 40) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 40 AND name = 'Sandales à nœud de strass et perles');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 37, 'Escarpins ivoire à nœud de perles', 'accessory', 'Escarpins en satin ivoire, nœud d’organza et deux perles, petit talon.', '36 à 40', 'Ivoire', 2, 60, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Escarpins ivoire à nœud de perles');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 8, 'Escarpins pailletés à nœud de strass', 'accessory', 'Escarpins dorés pailletés, nœud brodé de strass, talon fin.', '36 à 40', 'Doré champagne', 2, 70, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 8) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 8 AND name = 'Escarpins pailletés à nœud de strass');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 38, 'Sandales blanches en dentelle fleurie', 'accessory', 'Sandales à talon, fleurs de dentelle et perles sur la bride et la cheville.', '36 à 40', 'Blanc', 2, 60, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 38) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 38 AND name = 'Sandales blanches en dentelle fleurie');

-- Caftans : sacs et chaussures pour Rabat, Al Hoceima, Tétouan et Fès.
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 8, 'Pochette dorée à anse de strass', 'accessory', 'Pochette du soir entièrement sertie de strass, anse ronde dorée.', 'Unique', 'Doré', 2, 70, 350, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 8) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 8 AND name = 'Pochette dorée à anse de strass');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 8, 'Sac noir à chaînes dorées', 'accessory', 'Sac du soir noir plissé, fermoir à boules et deux chaînes dorées.', 'Unique', 'Noir et doré', 2, 60, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 8) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 8 AND name = 'Sac noir à chaînes dorées');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 38, 'Pochette noire pailletée à chaîne de strass', 'accessory', 'Petite pochette noire pailletée, fermoir doré et chaîne ornée de strass.', 'Unique', 'Noir et doré', 2, 60, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 38) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 38 AND name = 'Pochette noire pailletée à chaîne de strass');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 37, 'Escarpins argentés à talon carré', 'accessory', 'Escarpins argentés pailletés, broche de fleurs dorées, talon carré confortable.', '36 à 40', 'Argent', 2, 60, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 37) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 37 AND name = 'Escarpins argentés à talon carré');
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, fabric) SELECT UUID(), 28, 'Escarpins champagne brodés d’or', 'accessory', 'Escarpins champagne, broderie de strass dorés sur le bout, talon carré doré.', '36 à 40', 'Champagne et or', 2, 70, 300, 'MAD', 1, 0, 1, NULL FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 28) AND NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 28 AND name = 'Escarpins champagne brodés d’or');

-- Chefs : la rfissa se mange sans salades ni pain, avec du lben.
UPDATE chef_menus SET courses = 'Rfissa au poulet beldi, lentilles et fenugrec
Lben bien frais
Plateau de fruits
Thé à la menthe' WHERE business_id = 55 AND title = 'Rfissa de fête' AND courses LIKE 'Salades marocaines%';
UPDATE chef_menus SET courses = REPLACE(courses, 'Briouates à la viande et au fromage', 'Briouates variées : viande, fromage, poulet, thon et fruits de mer') WHERE business_id = 7 AND title = 'Menu des fiançailles' AND courses LIKE '%Briouates à la viande et au fromage%';
UPDATE chef_menus SET courses = REPLACE(courses, 'Rfissa au poulet beldi, lentilles et fenugrec\n', 'Rfissa au poulet beldi, lentilles et fenugrec\nMini plat de kefta\n') WHERE business_id = 55 AND title = 'Rfissa de fête' AND courses NOT LIKE '%kefta%';
UPDATE chef_menus SET courses = REPLACE(courses, 'Mini plat de kefta\n', 'Mini plat de kefta\nMini plat de chouaïa (viande grillée)\n') WHERE business_id = 55 AND title = 'Rfissa de fête' AND courses NOT LIKE '%chouaïa%';
UPDATE rental_items SET name = 'Caftan de fillette pêche et or', color = 'Pêche, blanc et or', description = 'Petit caftan pêche et blanc brodé d''or, avec ceinture dorée, pour les fiançailles et les mariages.' WHERE business_id = 8 AND name = 'Caftan de fillette rose poudré';
UPDATE rental_items SET description = 'Djellaba blanche pour garçon, avec babouches, pour l’Aïd et les fêtes.' WHERE business_id = 37 AND name = 'Djellaba de garçon blanche' AND description LIKE 'Djellaba à capuche%';
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at) SELECT UUID(), 39, 'Caftan bleu nuit à ceinture bleu ciel', 'caftan', 'Crêpe bleu nuit brodé de perles, ceinture en satin bleu ciel à boucle dorée.', '38', 'Bleu nuit et bleu ciel', 1, 450.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM rental_items WHERE business_id = 39 AND name = 'Caftan bleu nuit à ceinture bleu ciel');
UPDATE rental_items SET fabric = 'Crêpe, broderie perlée' WHERE business_id = 39 AND name = 'Caftan bleu nuit à ceinture bleu ciel' AND fabric IS NULL;
UPDATE rental_items SET color = 'Fleuri vert et or', description = 'Petit caftan en satin fleuri, plastron brodé d''or et col de perles vertes, comme celui de maman.', fabric = 'Satin imprimé, broderie dorée' WHERE business_id = 28 AND name = 'Caftan de fillette fassi' AND color = 'Blanc et or';
UPDATE rental_items SET description = 'Petit caftan bleu nuit brodé d''or, avec ceinture assortie, comme le caftan bleu nuit de maman.', fabric = 'Crêpe, broderie dorée' WHERE business_id = 40 AND name = 'Caftan de fillette bleu nuit' AND description LIKE 'Petit caftan brodé de cristaux%';
-- ---------------------------------------------------------------------
-- Nouvelle agence de location à Rabat : Rabat Agdal Cars (citadines, électrique, hybride, SUV, van, 4×4). Compte pro56@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (56, '00000056-0000-4000-8000-000000000056', 'Youssef', 'El Idrissi', 'pro56@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (56, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (56, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 56, 'eeeeeeee-0056-4eee-8eee-eeeeeeeeeeee', 56, bt.id, 'Rabat Agdal Cars', 'Rabat Agdal Cars', 'sarl', 'RC-DEMO-000056',
    'Citadines, voiture électrique, break hybride, SUV familiaux, van 8 places et berline de prestige, remis à Agdal, à la gare Rabat-Agdal ou à l’aéroport Rabat-Salé.', 'MA', 'Rabat', '', NULL, 'pro56@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 56, 'Hyundai', 'i10', 2024, 'hyundai-i10', 'mini', 'Dragon Red', '#a3141c', 'city', 'manual', 'petrol', 4, 1, 'R-5601', 0, 280.00, 3000.00, 'MAD', NULL, 21, 2, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 56, 'Peugeot', 'e-208', 2024, 'peugeot-e-208', 'hatch', 'Vert Agueda', '#b5c51e', 'city', 'automatic', 'electric', 5, 1, 'R-5602', 0, 450.00, 5000.00, 'MAD', NULL, 21, 2, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 56, 'Toyota', 'Corolla Touring Sports', 2024, 'toyota-corolla-touring-sports', 'hatch', 'Rouge Carmin, toit Noir', '#7d0f1d', 'sedan', 'automatic', 'hybrid', 5, 1, 'R-5603', 0, 550.00, 6000.00, 'MAD', NULL, 21, 2, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 56, 'Mercedes-Benz', 'Classe C', 2024, 'mercedes-classe-c', 'sedan', 'Blanc Polaire', '#f2f2f1', 'luxury', 'automatic', 'diesel', 5, 1, 'R-5604', 0, 1200.00, 15000.00, 'MAD', NULL, 25, 3, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 56, 'Hyundai', 'Tucson', 2021, 'hyundai-tucson', 'suv', 'Shimmering Silver', '#b3b5b7', 'suv', 'automatic', 'diesel', 5, 1, 'R-5605', 0, 650.00, 7000.00, 'MAD', NULL, 21, 2, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 56, 'Hyundai', 'Tucson', 2025, 'hyundai-tucson', 'suv', 'Ecotronic Grey', '#5c6a60', 'suv', 'automatic', 'hybrid', 5, 1, 'R-5606', 0, 750.00, 8000.00, 'MAD', NULL, 21, 2, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 56, 'Hyundai', 'Santa Fe', 2025, 'hyundai-santa-fe', 'suv', 'Creamy White', '#efeee9', 'suv', 'automatic', 'hybrid', 7, 1, 'R-5607', 0, 1100.00, 12000.00, 'MAD', NULL, 23, 2, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 56, 'Citroën', 'SpaceTourer', 2024, 'citroen-spacetourer', 'minibus', 'Gris Platinium', '#9b9da0', 'van', 'automatic', 'diesel', 8, 1, 'R-5608', 0, 1000.00, 10000.00, 'MAD', NULL, 23, 2, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 56, 'Ram', '1500 TRX Mammoth', 2024, 'ram-1500-trx-mammoth', 'offroad', 'Hydro Blue', '#1f7fc4', '4x4', 'automatic', 'petrol', 5, 1, 'R-5609', 0, 2500.00, 30000.00, 'MAD', NULL, 25, 3, 'Rabat', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Nouvelle agence de location à Fès : Fès Saïss Cars (citadines, électrique, berlines, SUV 7 places, minibus, voitures de mariage). Compte pro57@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (57, '00000057-0000-4000-8000-000000000057', 'Mehdi', 'Tazi', 'pro57@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (57, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (57, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 57, 'eeeeeeee-0057-4eee-8eee-eeeeeeeeeeee', 57, bt.id, 'Fès Saïss Cars', 'Fès Saïss Cars', 'sarl', 'RC-DEMO-000057',
    'Citadines, voiture électrique, berlines, SUV 7 places, minibus 9 places et voitures de mariage, remis en ville ou à l’aéroport Fès-Saïss.', 'MA', 'Fès', '', NULL, 'pro57@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 57, 'Renault', 'Clio', 2024, 'renault-clio', 'hatch', 'Bleu Iron', '#2b4a6a', 'city', 'manual', 'petrol', 5, 1, 'F-5701', 0, 320.00, 3500.00, 'MAD', NULL, 21, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Renault', 'Clio Full Hybrid', 2026, 'renault-clio', 'hatch', 'Rouge Flamme', '#a3121c', 'city', 'automatic', 'hybrid', 5, 1, 'F-5702', 0, 400.00, 4000.00, 'MAD', NULL, 21, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Renault', 'Twingo E-Tech électrique', 2026, 'renault-twingo-e-tech', 'mini', 'Vert Émeraude', '#1d7a3f', 'city', 'automatic', 'electric', 4, 1, 'F-5703', 0, 350.00, 3500.00, 'MAD', NULL, 21, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Abarth', '595', 2023, 'abarth-595', 'mini', 'Gris Campovolo', '#a9adb0', 'city', 'manual', 'petrol', 4, 1, 'F-5704', 0, 600.00, 7000.00, 'MAD', NULL, 25, 3, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Peugeot', '308', 2024, 'peugeot-308', 'hatch', 'Vert Avatar', '#0e6f6c', 'sedan', 'automatic', 'hybrid', 5, 1, 'F-5705', 0, 550.00, 6000.00, 'MAD', NULL, 21, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Renault', 'Talisman', 2022, 'renault-talisman', 'sedan', 'Gris Titanium', '#5f6366', 'sedan', 'automatic', 'diesel', 5, 1, 'F-5706', 0, 600.00, 6000.00, 'MAD', NULL, 21, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Toyota', 'Crown Signia', 2025, 'toyota-crown-signia', 'suv', 'Heavy Metal', '#4b5663', 'suv', 'automatic', 'hybrid', 5, 1, 'F-5707', 0, 900.00, 10000.00, 'MAD', NULL, 23, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Toyota', 'Highlander', 2024, 'toyota-highlander', 'suv', 'Cypress Green', '#2f4a3c', 'suv', 'automatic', 'hybrid', 7, 1, 'F-5708', 0, 1000.00, 12000.00, 'MAD', NULL, 23, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Renault', 'Trafic', 2023, 'renault-trafic', 'minibus', 'Noir Étoilé', '#16171a', 'van', 'manual', 'diesel', 9, 1, 'F-5709', 0, 900.00, 10000.00, 'MAD', NULL, 23, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Renault', 'Trafic', 2024, 'renault-trafic', 'minibus', 'Blanc Glacier', '#e9eaeb', 'van', 'manual', 'diesel', 9, 1, 'F-5710', 0, 900.00, 10000.00, 'MAD', NULL, 23, 2, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'BMW', 'Série 7', 2022, 'bmw-serie-7', 'sedan', 'Gris Bernina', '#8a8c8e', 'luxury', 'automatic', 'petrol', 5, 1, 'F-5711', 0, 2200.00, 25000.00, 'MAD', NULL, 25, 3, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Mercedes-Benz', 'AMG GT Roadster', 2021, 'mercedes-amg-gt-roadster', 'cabrio', 'Blanc Diamant', '#f1f0ec', 'luxury', 'automatic', 'petrol', 2, 1, 'F-5712', 0, 3500.00, 40000.00, 'MAD', NULL, 25, 5, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 57, 'Ford', 'Vedette cabriolet', 1952, 'ford-vedette-cabriolet', 'cabrio', 'Crème', '#e9dfc4', 'classic', 'manual', 'petrol', 4, 0, 'F-5713', 0, 2500.00, 20000.00, 'MAD', NULL, 25, 3, 'Fès', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Nouvelle agence de location à Tétouan : Tétouan Rif Cars (citadines, électriques, SUV 7 places, 4×4, monospace). Compte pro58@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (58, '00000058-0000-4000-8000-000000000058', 'Anas', 'Bennani', 'pro58@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (58, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (58, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 58, 'eeeeeeee-0058-4eee-8eee-eeeeeeeeeeee', 58, bt.id, 'Tétouan Rif Cars', 'Tétouan Rif Cars', 'sarl', 'RC-DEMO-000058',
    'Citadines, voitures électriques, SUV 7 places, 4×4 pour les pistes du Rif et monospace, remis en ville, à Martil ou à l’aéroport Saniat R’mel.', 'MA', 'Tétouan', '', NULL, 'pro58@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 58, 'Renault', 'Twingo', 2021, 'renault-twingo', 'mini', 'Orange Valencia', '#e08a1e', 'city', 'manual', 'petrol', 4, 1, 'T-5801', 0, 250.00, 3000.00, 'MAD', NULL, 21, 2, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 58, 'Renault', 'Clio', 2019, 'renault-clio', 'hatch', 'Gris Cassiopée', '#a59f97', 'city', 'manual', 'diesel', 5, 1, 'T-5802', 0, 280.00, 3000.00, 'MAD', NULL, 21, 2, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 58, 'Renault', 'Clio', 2023, 'renault-clio', 'hatch', 'Bleu Céladon', '#5fb3c6', 'city', 'manual', 'petrol', 5, 1, 'T-5803', 0, 320.00, 3500.00, 'MAD', NULL, 21, 2, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 58, 'Renault', '5 E-Tech électrique', 2025, 'renault-5-e-tech', 'hatch', 'Jaune Pop', '#f2c418', 'city', 'automatic', 'electric', 5, 1, 'T-5804', 0, 450.00, 5000.00, 'MAD', NULL, 21, 2, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 58, 'Citroën', 'ë-C3 électrique', 2025, 'citroen-e-c3', 'suv', 'Bleu Calvi, toit Blanc', '#8fb3cf', 'city', 'automatic', 'electric', 5, 1, 'T-5805', 0, 400.00, 4500.00, 'MAD', NULL, 21, 2, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 58, 'Renault', 'Espace', 2024, 'renault-espace', 'suv', 'Bleu Nocturne', '#1e2a5e', 'suv', 'automatic', 'hybrid', 7, 1, 'T-5806', 0, 950.00, 10000.00, 'MAD', NULL, 23, 2, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 58, 'Kia', 'EV9', 2025, 'kia-ev9', 'suv', 'Pebble Gray', '#b9b8b2', 'suv', 'automatic', 'electric', 7, 1, 'T-5807', 0, 1400.00, 15000.00, 'MAD', NULL, 23, 3, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 58, 'Jeep', 'Wrangler Rubicon', 2022, 'jeep-wrangler-rubicon', 'offroad', 'Sting-Gray', '#5d6062', '4x4', 'automatic', 'petrol', 5, 1, 'T-5808', 0, 1300.00, 15000.00, 'MAD', NULL, 25, 3, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 58, 'Citroën', 'SpaceTourer', 2021, 'citroen-spacetourer', 'minibus', 'Gris Acier', '#8a8985', 'van', 'automatic', 'diesel', 8, 1, 'T-5809', 0, 950.00, 10000.00, 'MAD', NULL, 23, 2, 'Tétouan', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Nouvelle agence de location à Ouarzazate : Ouarzazate Desert Cars (4×4, pick-up, Jeep avec tente de toit, quads adultes et enfants). Compte pro59@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (59, '00000059-0000-4000-8000-000000000059', 'Brahim', 'Ait Ouahmane', 'pro59@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (59, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (59, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 59, 'eeeeeeee-0059-4eee-8eee-eeeeeeeeeeee', 59, bt.id, 'Ouarzazate Desert Cars', 'Ouarzazate Desert Cars', 'sarl', 'RC-DEMO-000059',
    '4×4 et pick-up pour les pistes du Sud, Jeep avec tente de toit pour dormir dans le désert, quads pour adultes et pour enfants, remis en ville ou à l’aéroport de Ouarzazate.', 'MA', 'Ouarzazate', '', NULL, 'pro59@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 59, 'Toyota', 'Land Cruiser 250', 2025, 'toyota-land-cruiser-250', 'offroad', 'Ice Cap', '#eeeeea', '4x4', 'automatic', 'diesel', 7, 1, 'O-5901', 0, 1300.00, 15000.00, 'MAD', NULL, 25, 3, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Toyota', 'Land Cruiser 250', 2025, 'toyota-land-cruiser-250', 'offroad', 'Meteor Shower', '#8d8f8f', '4x4', 'automatic', 'diesel', 7, 1, 'O-5902', 0, 1300.00, 15000.00, 'MAD', NULL, 25, 3, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Toyota', 'Land Cruiser 250', 2025, 'toyota-land-cruiser-250', 'offroad', 'Underground', '#3a3c3f', '4x4', 'automatic', 'diesel', 7, 1, 'O-5903', 0, 1350.00, 15000.00, 'MAD', NULL, 25, 3, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Mitsubishi', 'Destinator', 2025, 'mitsubishi-destinator', 'suv', 'Bronze Cuivré', '#7a4a33', 'suv', 'automatic', 'petrol', 7, 1, 'O-5904', 0, 900.00, 10000.00, 'MAD', NULL, 23, 2, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Mitsubishi', 'Pajero Sport', 2022, 'mitsubishi-pajero-sport', 'offroad', 'Sterling Silver', '#a9abad', '4x4', 'automatic', 'diesel', 7, 1, 'O-5905', 0, 850.00, 10000.00, 'MAD', NULL, 23, 2, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Mitsubishi', 'Pajero Sport', 2025, 'mitsubishi-pajero-sport', 'offroad', 'Red Diamond', '#a3141c', '4x4', 'automatic', 'diesel', 7, 1, 'O-5906', 0, 950.00, 10000.00, 'MAD', NULL, 23, 2, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Peugeot', 'Landtrek', 2024, 'peugeot-landtrek', 'pickup', 'Vert Olive', '#5e6a1f', '4x4', 'manual', 'diesel', 5, 1, 'O-5907', 0, 800.00, 8000.00, 'MAD', NULL, 23, 2, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Foton', 'Tunland', 2025, 'foton-tunland', 'pickup', 'Bleu Électrique', '#1f5fd0', '4x4', 'automatic', 'diesel', 5, 1, 'O-5908', 0, 750.00, 8000.00, 'MAD', NULL, 23, 2, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Changan', 'Kaicene F70', 2023, 'changan-kaicene-f70', 'pickup', 'Bleu Acier', '#5a6f8c', '4x4', 'manual', 'diesel', 5, 1, 'O-5909', 0, 700.00, 8000.00, 'MAD', NULL, 23, 2, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Jeep', 'Wrangler avec tente de toit', 2023, 'jeep-wrangler-tente', 'offroad', 'Bright White', '#f1f1ef', '4x4', 'automatic', 'petrol', 4, 1, 'O-5910', 0, 1600.00, 15000.00, 'MAD', NULL, 25, 3, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Polaris', 'Sportsman 570', 2024, 'polaris-sportsman-570', 'quad', 'Vert anglais', '#28392f', 'quad', 'automatic', 'petrol', 2, 0, 'O-5911', 0, 700.00, 5000.00, 'MAD', 100, 18, 1, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Yamaha', 'Grizzly 700', 2024, 'yamaha-grizzly-700', 'quad', 'Gris', '#7d8085', 'quad', 'automatic', 'petrol', 2, 0, 'O-5912', 0, 800.00, 5000.00, 'MAD', 100, 18, 1, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'GOES', 'Terrox', 2023, 'goes-terrox', 'quad', 'Gris', '#7d8085', 'quad', 'automatic', 'petrol', 2, 0, 'O-5913', 0, 650.00, 5000.00, 'MAD', 100, 18, 1, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Hisun', 'Tactic 550 (2 places)', 2024, 'hisun-tactic-550', 'quad', 'Bleu', '#1f5aa8', 'quad', 'automatic', 'petrol', 2, 0, 'O-5914', 0, 800.00, 5000.00, 'MAD', 100, 18, 1, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Kawasaki', 'KFX 90', 2024, 'kawasaki-kfx-90', 'quad', 'Rose', '#e0569a', 'kids', 'automatic', 'petrol', 1, 0, 'O-5915', 0, 300.00, 1500.00, 'MAD', 20, 10, 0, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Kawasaki', 'KFX 90', 2024, 'kawasaki-kfx-90', 'quad', 'Noir et vert', '#1d1f1f', 'kids', 'automatic', 'petrol', 1, 0, 'O-5916', 0, 300.00, 1500.00, 'MAD', 20, 10, 0, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Nouvelle agence de location à Dakhla : Dakhla Lagune Cars (4×4 et pick-up pour la plage, vans aménagés pour les séjours kitesurf). Compte pro60@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (60, '00000060-0000-4000-8000-000000000060', 'Salma', 'Ould Ahmed', 'pro60@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (60, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (60, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 60, 'eeeeeeee-0060-4eee-8eee-eeeeeeeeeeee', 60, bt.id, 'Dakhla Lagune Cars', 'Dakhla Lagune Cars', 'sarl', 'RC-DEMO-000060',
    '4×4 et pick-up pour la plage et les pistes, vans aménagés pour dormir au bord de la lagune pendant un séjour kitesurf, remis en ville ou à l’aéroport de Dakhla.', 'MA', 'Dakhla', '', NULL, 'pro60@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='car_rental';
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 60, 'Dacia', 'Duster 4×4', 2025, 'dacia-duster-4x4', 'suv', 'Gris Schiste', '#b4afa3', 'suv', 'manual', 'diesel', 5, 1, 'D-6001', 0, 450.00, 5000.00, 'MAD', NULL, 21, 2, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 60, 'Peugeot', 'Landtrek', 2024, 'peugeot-landtrek', 'pickup', 'Vert Kaki', '#5b5d22', '4x4', 'manual', 'diesel', 5, 1, 'D-6002', 0, 800.00, 8000.00, 'MAD', NULL, 23, 2, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 60, 'Jeep', 'Wrangler Sahara', 2024, 'jeep-wrangler', 'offroad', 'Sarge Green', '#4b5a3c', '4x4', 'automatic', 'hybrid', 5, 1, 'D-6003', 0, 1400.00, 15000.00, 'MAD', NULL, 25, 3, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 60, 'Ford', 'Ranger Raptor', 2024, 'ford-ranger-raptor', 'pickup', 'Shadow Black', '#16171a', '4x4', 'automatic', 'petrol', 5, 1, 'D-6004', 0, 1500.00, 15000.00, 'MAD', NULL, 25, 3, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 60, 'Toyota', 'Hilux préparé raid', 2023, 'toyota-hilux-raid', 'pickup', 'Attitude Black', '#1a1a1b', '4x4', 'automatic', 'diesel', 5, 1, 'D-6005', 0, 1300.00, 15000.00, 'MAD', NULL, 25, 3, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 60, 'Renault', 'Trafic SpaceNomad', 2023, 'renault-trafic-spacenomad', 'campervan', 'Gris Platine', '#a8aaab', 'van', 'manual', 'diesel', 4, 1, 'D-6006', 0, 1100.00, 10000.00, 'MAD', NULL, 23, 2, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 60, 'Mercedes-Benz', 'Sprinter aménagé', 2022, 'mercedes-sprinter-amenage', 'campervan', 'Gris Sélénite', '#6e7880', 'van', 'automatic', 'diesel', 4, 1, 'D-6007', 0, 1400.00, 12000.00, 'MAD', NULL, 25, 3, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 60, 'Fiat', 'Ducato aménagé', 2024, 'fiat-ducato-amenage', 'campervan', 'Gris Artense', '#b9bcbc', 'van', 'manual', 'diesel', 4, 1, 'D-6008', 0, 1100.00, 10000.00, 'MAD', NULL, 23, 2, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Tanger Airport Cars : 9 véhicules de plus (citadines électriques, SUV, berlines de luxe, vans aménagés). Rien n'est retiré.
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 36, 'Hyundai', 'Inster électrique', 2025, 'hyundai-inster', 'suv', 'Tomboy Khaki', '#9aa48a', 'city', 'automatic', 'electric', 4, 1, 'T-3508', 0, 380.00, 4000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Honda', 'e', 2022, 'honda-e', 'hatch', 'Crystal Blue', '#1f5bbf', 'city', 'automatic', 'electric', 4, 1, 'T-3509', 0, 400.00, 4000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Renault', '4 E-Tech électrique', 2025, 'renault-4-e-tech', 'suv', 'Bleu Pastel', '#a9c3d9', 'city', 'automatic', 'electric', 5, 1, 'T-3510', 0, 450.00, 5000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Toyota', 'Urban Cruiser électrique', 2025, 'toyota-urban-cruiser-ev', 'suv', 'Platinum White', '#eeeeec', 'suv', 'automatic', 'electric', 5, 1, 'T-3511', 0, 600.00, 6000.00, 'MAD', NULL, 21, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Cupra', 'Ateca', 2023, 'cupra-ateca', 'suv', 'Midnight Black', '#121314', 'suv', 'automatic', 'petrol', 5, 1, 'T-3512', 0, 900.00, 10000.00, 'MAD', NULL, 25, 3, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'BMW', 'Série 3', 2024, 'bmw-serie-3', 'sedan', 'Gris Dravit', '#5b5e60', 'luxury', 'automatic', 'petrol', 5, 1, 'T-3513', 0, 1300.00, 15000.00, 'MAD', NULL, 25, 3, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Mercedes-Benz', 'Classe C électrique', 2026, 'mercedes-classe-c-electrique', 'sedan', 'Blanc Polaire', '#f1f1ef', 'luxury', 'automatic', 'electric', 5, 1, 'T-3514', 0, 1500.00, 15000.00, 'MAD', NULL, 25, 3, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Hymer', 'Sydney GT60 (Fiat Ducato)', 2021, 'hymer-sydney-gt60', 'campervan', 'Argent', '#c3c5c6', 'van', 'manual', 'diesel', 4, 1, 'T-3515', 0, 1200.00, 10000.00, 'MAD', NULL, 23, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Fiat', 'Ducato aménagé à toit relevable', 2023, 'fiat-ducato-toit-relevable', 'campervan', 'Gris Alu', '#c8cbcd', 'van', 'manual', 'diesel', 4, 1, 'T-3516', 0, 1100.00, 10000.00, 'MAD', NULL, 23, 2, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Agadir Sun Drive : 9 véhicules de plus (citadines, SUV, Jeep et Thar pour la plage, berlines de luxe). Rien n'est retiré.
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 35, 'Citroën', 'C3', 2022, 'citroen-c3', 'hatch', 'Gris Platinium', '#9b9da0', 'city', 'manual', 'petrol', 5, 1, 'G-3508', 0, 300.00, 3500.00, 'MAD', NULL, 21, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Audi', 'A1 Sportback', 2023, 'audi-a1-sportback', 'hatch', 'Gris Chronos', '#6e6c68', 'city', 'automatic', 'petrol', 5, 1, 'G-3509', 0, 550.00, 6000.00, 'MAD', NULL, 23, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Mercedes-Benz', 'Classe A berline', 2023, 'mercedes-classe-a-berline', 'sedan', 'Argent Iridium', '#b8babc', 'sedan', 'automatic', 'petrol', 5, 1, 'G-3510', 0, 700.00, 8000.00, 'MAD', NULL, 23, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Geely', 'Coolray', 2024, 'geely-coolray', 'suv', 'Gris Galaxie', '#c4c6c7', 'suv', 'automatic', 'petrol', 5, 1, 'G-3511', 0, 550.00, 6000.00, 'MAD', NULL, 21, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Ford', 'Bronco Sport', 2023, 'ford-bronco-sport', 'suv', 'Oxford White', '#f1f1ef', '4x4', 'automatic', 'petrol', 5, 1, 'G-3512', 0, 900.00, 10000.00, 'MAD', NULL, 23, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Mahindra', 'Thar', 2024, 'mahindra-thar', 'offroad', 'Red Rage', '#8d1520', '4x4', 'manual', 'diesel', 4, 1, 'G-3513', 0, 650.00, 7000.00, 'MAD', NULL, 23, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Jeep', 'Wrangler Unlimited', 2017, 'jeep-wrangler-unlimited', 'offroad', 'Bright White', '#f1f1ef', '4x4', 'automatic', 'diesel', 5, 1, 'G-3514', 0, 1000.00, 12000.00, 'MAD', NULL, 25, 3, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Jeep', 'Wrangler TJ', 1998, 'jeep-wrangler-tj', 'offroad', 'Noir', '#16171a', 'classic', 'manual', 'petrol', 4, 1, 'G-3515', 0, 900.00, 10000.00, 'MAD', NULL, 25, 3, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'BMW', 'i7', 2024, 'bmw-i7', 'sedan', 'Oxide Grey', '#7d7f78', 'luxury', 'automatic', 'electric', 5, 1, 'G-3516', 0, 2500.00, 30000.00, 'MAD', NULL, 25, 5, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Motos et scooters : 12 de plus, répartis entre Agadir Sun Drive, Tanger Airport Cars et Atlas Cars. Rien n'est retiré.
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 35, 'Peugeot', 'Speedfight 125', 2024, 'peugeot-speedfight-125', 'scooter', 'Noir', '#16171a', 'scooter', 'automatic', 'petrol', 2, 0, 'G-3517', 0, 200.00, 2000.00, 'MAD', 150, 18, 1, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Peugeot', 'Speedfight 125', 2024, 'peugeot-speedfight-125', 'scooter', 'Gris', '#7d8085', 'scooter', 'automatic', 'petrol', 2, 0, 'G-3518', 0, 200.00, 2000.00, 'MAD', 150, 18, 1, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Vespa', 'Primavera 125', 2024, 'vespa-primavera', 'scooter', 'Bleu Énergie', '#1f3a8a', 'scooter', 'automatic', 'petrol', 2, 0, 'G-3519', 0, 300.00, 2500.00, 'MAD', 150, 18, 1, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Kawasaki', 'KLX 300', 2024, 'kawasaki-klx-300', 'motorcycle', 'Noir et vert', '#1d1f1f', 'motorcycle', 'manual', 'petrol', 1, 0, 'G-3520', 0, 600.00, 5000.00, 'MAD', 100, 21, 3, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Yamaha', 'YZ450F', 2022, 'yamaha-yz450f', 'motorcycle', 'Bleu Yamaha', '#1f3fa3', 'motorcycle', 'manual', 'petrol', 1, 0, 'G-3521', 0, 800.00, 8000.00, 'MAD', 100, 21, 3, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'SYM', 'Jet X 125', 2024, 'sym-jet-x-125', 'scooter', 'Gris argent', '#b5b7ba', 'scooter', 'automatic', 'petrol', 2, 0, 'T-3517', 0, 250.00, 2000.00, 'MAD', 150, 18, 1, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Yamaha', 'TMAX 560', 2024, 'yamaha-tmax', 'scooter', 'Gris', '#7d8085', 'scooter', 'automatic', 'petrol', 2, 0, 'T-3518', 0, 600.00, 6000.00, 'MAD', 250, 21, 3, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 36, 'Yamaha', 'TMAX 560', 2023, 'yamaha-tmax', 'scooter', 'Noir', '#16171a', 'scooter', 'automatic', 'petrol', 2, 0, 'T-3519', 0, 600.00, 6000.00, 'MAD', 250, 21, 3, 'Tanger', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Honda', 'Monkey 125', 2024, 'honda-monkey-125', 'motorcycle', 'Noir', '#16171a', 'motorcycle', 'manual', 'petrol', 2, 0, 'M-0517', 0, 250.00, 2000.00, 'MAD', 150, 18, 1, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Benelli', 'TNT 125', 2024, 'benelli-tnt-125', 'motorcycle', 'Blanc et rouge', '#eeeeec', 'motorcycle', 'manual', 'petrol', 2, 0, 'M-0518', 0, 250.00, 2000.00, 'MAD', 150, 18, 1, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Honda', 'Gold Wing Tour', 2023, 'honda-gold-wing', 'motorcycle', 'Or Champagne', '#c9b27c', 'motorcycle', 'automatic', 'petrol', 2, 0, 'M-0519', 0, 1500.00, 15000.00, 'MAD', 300, 25, 5, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Yamaha', 'Tracer 9 GT', 2024, 'yamaha-tracer-9-gt', 'motorcycle', 'Gris', '#7d8085', 'motorcycle', 'manual', 'petrol', 2, 0, 'M-0520', 0, 1000.00, 10000.00, 'MAD', 300, 21, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Quads, buggys et motos pour enfants et adultes : 22 de plus (Atlas Cars, Agadir Sun Drive, Ouarzazate Desert Cars, Dakhla Lagune Cars). Rien n'est retiré.
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 5, 'Yamaha', 'YFZ50', 2024, 'yamaha-yfz50', 'quad', 'Bleu et turquoise', '#1f3fa3', 'kids', 'automatic', 'petrol', 1, 0, 'M-0521', 0, 200.00, 1000.00, 'MAD', 20, 6, 0, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Polaris', 'Sportsman 110', 2024, 'polaris-sportsman-110', 'quad', 'Noir et bleu ciel', '#1d1f1f', 'kids', 'automatic', 'petrol', 1, 0, 'M-0522', 0, 300.00, 1500.00, 'MAD', 20, 10, 0, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Polaris', 'RZR 170 (buggy enfant)', 2024, 'polaris-rzr-170', 'quad', 'Bleu', '#1f4fa3', 'kids', 'automatic', 'petrol', 2, 0, 'M-0523', 0, 400.00, 2000.00, 'MAD', 20, 10, 0, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Honda', 'CRF50F', 2024, 'honda-crf50f', 'motorcycle', 'Rose', '#e0569a', 'kids', 'automatic', 'petrol', 1, 0, 'M-0524', 0, 200.00, 1000.00, 'MAD', 20, 7, 0, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Yamaha', 'Raptor 700R', 2024, 'yamaha-raptor-700r', 'quad', 'Bleu Yamaha', '#1f3fa3', 'quad', 'manual', 'petrol', 1, 0, 'M-0525', 0, 900.00, 6000.00, 'MAD', 100, 21, 2, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Can-Am', 'Maverick X3 X rc (buggy)', 2024, 'can-am-maverick-x3', 'quad', 'Blanc et orange', '#eeeeec', 'quad', 'automatic', 'petrol', 2, 0, 'M-0526', 0, 2500.00, 15000.00, 'MAD', 100, 21, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Can-Am', 'Defender (3 places)', 2024, 'can-am-defender', 'quad', 'Vert Tundra', '#33473a', 'quad', 'automatic', 'petrol', 3, 0, 'M-0527', 0, 1500.00, 10000.00, 'MAD', 100, 18, 1, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Polaris', 'Sportsman 110', 2024, 'polaris-sportsman-110', 'quad', 'Noir et bleu', '#1d1f1f', 'kids', 'automatic', 'petrol', 1, 0, 'G-3522', 0, 300.00, 1500.00, 'MAD', 20, 10, 0, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Suzuki', 'QuadSport LT-Z50', 2024, 'suzuki-lt-z50', 'quad', 'Jaune et noir', '#f2c81c', 'kids', 'automatic', 'petrol', 1, 0, 'G-3523', 0, 200.00, 1000.00, 'MAD', 20, 6, 0, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Kawasaki', 'KLX110R', 2024, 'kawasaki-klx110r', 'motorcycle', 'Vert Kawasaki', '#4fb32c', 'kids', 'manual', 'petrol', 1, 0, 'G-3524', 0, 250.00, 1500.00, 'MAD', 20, 8, 0, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Polaris', 'RZR 170 (buggy enfant)', 2024, 'polaris-rzr-170', 'quad', 'Jaune', '#e8b51c', 'kids', 'automatic', 'petrol', 2, 0, 'G-3525', 0, 400.00, 2000.00, 'MAD', 20, 10, 0, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Suzuki', 'KingQuad 400', 2024, 'suzuki-kingquad-400', 'quad', 'Rouge', '#c8202a', 'quad', 'automatic', 'petrol', 2, 0, 'G-3526', 0, 700.00, 5000.00, 'MAD', 100, 18, 1, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'Kawasaki', 'KFX 450R', 2024, 'kawasaki-kfx-450r', 'quad', 'Gris et turquoise', '#b9bcbc', 'quad', 'manual', 'petrol', 1, 0, 'G-3527', 0, 800.00, 6000.00, 'MAD', 100, 21, 2, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 35, 'CFMOTO', 'CFORCE 450 Touring', 2024, 'cfmoto-cforce-450-touring', 'quad', 'Rouge Lave', '#c8202a', 'quad', 'automatic', 'petrol', 2, 0, 'G-3528', 0, 800.00, 5000.00, 'MAD', 100, 18, 1, 'Agadir', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Honda', 'TRX90X', 2024, 'honda-trx90x', 'quad', 'Orange', '#e8711f', 'kids', 'automatic', 'petrol', 1, 0, 'O-5917', 0, 300.00, 1500.00, 'MAD', 20, 10, 0, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Yamaha', 'Raptor 110', 2024, 'yamaha-raptor-110', 'quad', 'Rouge et noir', '#c8202a', 'kids', 'automatic', 'petrol', 1, 0, 'O-5918', 0, 350.00, 1500.00, 'MAD', 20, 12, 0, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Yamaha', 'YFZ50', 2024, 'yamaha-yfz50', 'quad', 'Rose', '#e0569a', 'kids', 'automatic', 'petrol', 1, 0, 'O-5919', 0, 200.00, 1000.00, 'MAD', 20, 6, 0, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Honda', 'CRF50F', 2024, 'honda-crf50f', 'motorcycle', 'Violet', '#7a3fb0', 'kids', 'automatic', 'petrol', 1, 0, 'O-5920', 0, 200.00, 1000.00, 'MAD', 20, 7, 0, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'Polaris', 'RZR 170 (buggy enfant)', 2024, 'polaris-rzr-170', 'quad', 'Rouge', '#c8202a', 'kids', 'automatic', 'petrol', 2, 0, 'O-5921', 0, 400.00, 2000.00, 'MAD', 20, 10, 0, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'GOES', 'Terrox', 2024, 'goes-terrox', 'quad', 'Noir et orange', '#1d1f1f', 'quad', 'automatic', 'petrol', 2, 0, 'O-5922', 0, 700.00, 5000.00, 'MAD', 100, 18, 1, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 59, 'CFMOTO', 'CFORCE 1000', 2024, 'cfmoto-cforce-1000', 'quad', 'Gris Zéphyr', '#8ea3b5', 'quad', 'automatic', 'petrol', 2, 0, 'O-5923', 0, 1100.00, 8000.00, 'MAD', 100, 21, 2, 'Ouarzazate', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 60, 'Polaris', 'Ranger EV', 2024, 'polaris-ranger-ev', 'quad', 'Noir', '#16171a', 'quad', 'automatic', 'electric', 2, 0, 'D-6009', 0, 900.00, 6000.00, 'MAD', 100, 18, 1, 'Dakhla', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;

-- ---------------------------------------------------------------------
-- Traiteur Nour Saïss (Fès) : nouveau traiteur de fêtes, 13 plats avec leur photo. Compte pro61@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (61, '00000061-0000-4000-8000-000000000061', 'Hind', 'Tazi', 'pro61@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (61, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (61, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 61, 'eeeeeeee-0061-4eee-8eee-eeeeeeeeeeee', 61, bt.id, 'Traiteur Nour Saïss', 'Traiteur Nour Saïss', 'sarl', 'RC-DEMO-000061',
    'Traiteur de fêtes à Fès : buffets en plein air, méchoui, tajines, grandes salades, plateaux de fruits et service du thé.', 'MA', 'Fès', '', NULL, 'pro61@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='wedding_caterer';
INSERT IGNORE INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area, delivery_minutes, updated_at)
SELECT 61, 1, 1, 0, 1, 'MAD', 0.00, NULL, 1000.00, 60, 72, 20, 'Fès, Meknès et environs', 45, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 61);
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags) VALUES
  (UUID(), 61, 'Buffet de fête en plein air', 'Grande table dressée dans votre jardin : salades, plats chauds, fruits et pâtisseries, avec guirlandes et lanternes.', 'platter', 'Fès', 220.00, 1, 72, 0, 0, 1, 10, UTC_TIMESTAMP(), 'Par invité : 3 salades, 1 part de plat chaud, 2 feuilletés, 150 g de fruits, 3 petits fours ; farine de blé, œufs, beurre', 'gluten,milk,eggs', 'starch,fat,salt'),
  (UUID(), 61, 'Pastilla de fête aux feuilles d’or', 'Pastilla au poulet et aux amandes, feuilles croustillantes décorées de feuilles d’or comestibles.', 'pastilla', 'Fès', 420.00, 8, 48, 0, 0, 1, 20, UTC_TIMESTAMP(), 'Pour 8 : feuilles de warqa 15 (farine de blé), poulet 1,5 kg, œufs 8, amandes 300 g, oignons, cannelle, sucre glace, feuille d’or', 'gluten,eggs,nuts', 'sugar,fat'),
  (UUID(), 61, 'Épaule d’agneau rôtie au paprika', 'Épaule d’agneau cuite lentement, tranchée et parsemée de paprika et de cumin.', 'grill', 'Fès', 720.00, 6, 48, 0, 1, 1, 30, UTC_TIMESTAMP(), 'Pour 6 : épaule d’agneau 2,5 kg, beurre 80 g, paprika, cumin, ail et sel ; pain maison 3 (farine de blé)', 'gluten,milk', 'salt,fat,red_meat'),
  (UUID(), 61, 'Gigot d’agneau rôti au romarin', 'Gigot doré au four avec ail, romarin et jus de cuisson.', 'grill', 'Fès', 780.00, 6, 48, 0, 0, 1, 40, UTC_TIMESTAMP(), 'Pour 6 : gigot d’agneau 2,5 kg, ail, romarin, huile d’olive, sel et poivre', NULL, 'salt,fat,red_meat'),
  (UUID(), 61, 'Poulet aux pruneaux et amandes', 'Cuisses de poulet fondantes, pruneaux caramélisés et amandes émondées.', 'tajine', 'Fès', 300.00, 4, 48, 0, 0, 1, 50, UTC_TIMESTAMP(), 'Pour 4 : cuisses de poulet 1,2 kg, pruneaux 250 g, amandes 100 g, oignons, miel, cannelle, safran', 'nuts', 'sugar,fat'),
  (UUID(), 61, 'Tajine d’agneau aux pruneaux et sésame', 'Agneau mijoté au miel et à la cannelle, pruneaux, amandes grillées et sésame.', 'tajine', 'Fès', 380.00, 4, 48, 0, 0, 1, 60, UTC_TIMESTAMP(), 'Pour 4 : agneau 1,2 kg, pruneaux 250 g, amandes 100 g, sésame, miel, cannelle, oignons', 'nuts,sesame', 'sugar,fat,red_meat'),
  (UUID(), 61, 'Poulet au citron confit et olives', 'Poulet doré aux épices, citron confit, olives vertes et persil.', 'tajine', 'Fès', 280.00, 4, 48, 0, 0, 1, 70, UTC_TIMESTAMP(), 'Pour 4 : poulet 1,4 kg, citron confit 1, olives vertes 150 g, oignons, ail, gingembre, safran, persil', NULL, 'salt,fat'),
  (UUID(), 61, 'Grande salade composée aux crevettes', 'Plat de fête : riz, carottes, betterave, maïs, œufs mimosa, tomates cerises et crevettes.', 'salad', 'Fès', 320.00, 10, 24, 0, 0, 1, 80, UTC_TIMESTAMP(), 'Pour 10 : riz 500 g, carottes 1 kg, betteraves 500 g, maïs 300 g, œufs 10, mayonnaise, thon 200 g, tomates cerises, crevettes 500 g', 'eggs,fish,crustaceans,mustard', 'starch'),
  (UUID(), 61, 'Salade de fête au riz, crevettes et surimi', 'Riz en dôme, pommes de terre, haricots verts, betterave, surimi, jambon de dinde, œufs et crevettes.', 'salad', 'Fès', 300.00, 10, 24, 0, 0, 1, 90, UTC_TIMESTAMP(), 'Pour 10 : riz 500 g, pommes de terre 1 kg, haricots verts 500 g, betteraves 500 g, surimi 300 g, jambon de dinde 200 g, œufs 8, crevettes 400 g, mayonnaise', 'eggs,fish,crustaceans,mustard', 'starch,salt'),
  (UUID(), 61, 'Plateau de fruits exotiques', 'Ananas, mangue, fruit du dragon, fruits de la passion, fraises, kiwi et grenade.', 'platter', 'Fès', 360.00, 10, 24, 1, 0, 1, 100, UTC_TIMESTAMP(), 'Pour 10 (3 kg) : ananas, mangue, fruit du dragon, fruits de la passion, fraises, kiwi, myrtilles, grenade', NULL, 'sugar'),
  (UUID(), 61, 'Plateau de fruits fleuri', 'Grand plateau de fruits frais décoré de fleurs comestibles et de piques dorées.', 'platter', 'Fès', 420.00, 12, 24, 1, 0, 1, 110, UTC_TIMESTAMP(), 'Pour 12 (3,5 kg) : raisin, fraises, melon, pastèque, ananas, kiwi, mûres, myrtilles, fruits de la passion, fleurs comestibles', NULL, 'sugar'),
  (UUID(), 61, 'Boîte de petits fours au chocolat', 'Florentins, rochers, choux au praliné et pécan, beignets au chocolat blanc et pistache.', 'pastry', 'Fès', 280.00, 10, 48, 1, 0, 1, 120, UTC_TIMESTAMP(), 'Environ 40 pièces : farine de blé, beurre, œufs, sucre, chocolat noir et blanc, amandes, noix de pécan, pistaches, noisettes', 'gluten,milk,eggs,nuts', 'sugar,fat'),
  (UUID(), 61, 'Service du thé en théière de cuivre', 'Thé à la menthe servi dans une théière et des verres ciselés de cuivre, par un serveur.', 'drink', 'Fès', 15.00, 1, 48, 1, 0, 1, 130, UTC_TIMESTAMP(), 'Par invité : 2 verres de thé à la menthe (thé vert gunpowder, menthe fraîche, sucre 10 g), service', NULL, 'sugar,caffeine');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at, n.ingredients, n.allergens, n.health_flags
FROM demo_new_dishes n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;

-- Traiteur Nour Saïss (61) : quatre smoothies.
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags) VALUES
  (UUID(), 61, 'Smoothie carotte, orange et gingembre', 'Carotte, orange pressée, gingembre frais et une pointe de cannelle, avec menthe.', 'drink', 'Fès', 30.00, 1, 24, 1, 0, 1, 140, UTC_TIMESTAMP(), 'Par verre (35 cl) : carottes 150 g, jus d’orange 150 ml, gingembre 5 g, cannelle, menthe', NULL, 'sugar'),
  (UUID(), 61, 'Smoothie orange et mangue', 'Mangue mixée avec du jus d’orange pressé, servi bien frais.', 'drink', 'Fès', 30.00, 1, 24, 1, 0, 1, 150, UTC_TIMESTAMP(), 'Par verre (35 cl) : mangue 150 g, jus d’orange 150 ml, banane 50 g', NULL, 'sugar'),
  (UUID(), 61, 'Smoothie mangue et myrtille', 'Deux couches : myrtilles mixées en bas, mangue et melon en haut.', 'drink', 'Fès', 30.00, 1, 24, 1, 0, 1, 160, UTC_TIMESTAMP(), 'Par verre (35 cl) : myrtilles 100 g, mangue 100 g, melon 80 g, ananas 50 g', NULL, 'sugar');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at, n.ingredients, n.allergens, n.health_flags
FROM demo_new_dishes n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags)
SELECT UUID(), 61, 'Smoothie avocat et mangue', 'Deux couches : avocat au lait et au miel en bas, mangue mixée en haut.', 'drink', 'Fès', 35.00, 1, 24, 1, 0, 1, 170, UTC_TIMESTAMP(), 'Par verre (35 cl) : avocat 100 g, lait 100 ml, miel 10 g, mangue 150 g', 'milk', 'sugar,fat'
FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 61) AND NOT EXISTS (SELECT 1 FROM food_dishes WHERE business_id = 61 AND name = 'Smoothie avocat et mangue');
-- ---------------------------------------------------------------------
-- Voitures de ville, berlines, SUV, vans de luxe et voitures de mariage : 18 de plus (Atlas Cars à Marrakech, Casa Prestige Cars à Casablanca). Rien n'est retiré.
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE demo_new_cars LIKE car_rental_vehicles;
INSERT INTO demo_new_cars (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at) VALUES
  (UUID(), 5, 'Toyota', 'Yaris', 2024, 'toyota-yaris', 'hatch', 'Bleu Électrique', '#1f5fc4', 'city', 'automatic', 'hybrid', 5, 1, 'A-1009', 0, 350.00, 3000.00, 'MAD', 250, 21, 2, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Toyota', 'Yaris', 2024, 'toyota-yaris', 'hatch', 'Vert Jade, toit Noir', '#34443f', 'city', 'automatic', 'hybrid', 5, 1, 'A-1010', 0, 350.00, 3000.00, 'MAD', 250, 21, 2, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Land Rover', 'Range Rover Evoque', 2024, 'land-rover-range-rover-evoque', 'suv', 'Bleu Byron', '#6d8296', 'luxury', 'automatic', 'diesel', 5, 1, 'A-1011', 0, 1800.00, 15000.00, 'MAD', 250, 25, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Land Rover', 'Range Rover Evoque', 2024, 'land-rover-range-rover-evoque', 'suv', 'Firenze Red, toit Noir', '#b3121e', 'luxury', 'automatic', 'diesel', 5, 1, 'A-1012', 0, 1900.00, 15000.00, 'MAD', 250, 25, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Peugeot', 'Traveller', 2024, 'peugeot-traveller', 'minibus', 'Marron Moka', '#5e4130', 'van', 'automatic', 'diesel', 9, 1, 'A-1013', 0, 1100.00, 8000.00, 'MAD', 250, 23, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Toyota', 'Proace Verso', 2024, 'toyota-proace-verso', 'minibus', 'Noir', '#16171a', 'van', 'manual', 'diesel', 9, 1, 'A-1014', 0, 1000.00, 8000.00, 'MAD', 250, 23, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Mercedes-Benz', 'Classe V', 2024, 'mercedes-classe-v', 'mpv', 'Noir Obsidienne', '#141517', 'van', 'automatic', 'diesel', 7, 1, 'A-1015', 0, 2200.00, 15000.00, 'MAD', 250, 25, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Tesla', 'Model 3', 2024, 'tesla-model-3', 'fastback', 'Blanc Nacré Multicouche', '#eceeec', 'luxury', 'automatic', 'electric', 5, 1, 'A-1016', 0, 1500.00, 12000.00, 'MAD', 300, 25, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 5, 'Mercedes-Benz', 'GLE', 2024, 'mercedes-gle', 'suv', 'Gris Sélénite', '#5c5f62', 'luxury', 'automatic', 'diesel', 7, 1, 'A-1017', 0, 2800.00, 20000.00, 'MAD', 250, 25, 3, 'Marrakech', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'Land Rover', 'Range Rover Evoque', 2024, 'land-rover-range-rover-evoque', 'suv', 'Bleu Tribeca', '#3f5d72', 'luxury', 'automatic', 'diesel', 5, 1, 'C-2005', 0, 1800.00, 15000.00, 'MAD', 250, 25, 3, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'Land Rover', 'Range Rover Evoque', 2024, 'land-rover-range-rover-evoque', 'suv', 'Carpathian Grey', '#4e5256', 'luxury', 'automatic', 'diesel', 5, 1, 'C-2006', 0, 1900.00, 15000.00, 'MAD', 250, 25, 3, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'Mercedes-Benz', 'Classe S (voiture de mariage)', 2024, 'mercedes-classe-s', 'sedan', 'Blanc Diamant', '#f1f1ee', 'luxury', 'automatic', 'diesel', 5, 1, 'C-2007', 0, 4500.00, 30000.00, 'MAD', 150, 25, 5, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'Mercedes-Benz', 'AMG S 63 (voiture de mariage)', 2024, 'mercedes-amg-s-63', 'sedan', 'Blanc Diamant', '#f1f1ee', 'luxury', 'automatic', 'petrol', 5, 1, 'C-2008', 0, 6000.00, 40000.00, 'MAD', 150, 25, 5, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'BMW', 'Série 5 (530e)', 2024, 'bmw-serie-5', 'sedan', 'Gris Bernina', '#9a9896', 'luxury', 'automatic', 'hybrid', 5, 1, 'C-2009', 0, 1800.00, 15000.00, 'MAD', 250, 25, 3, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'Audi', 'A6', 2024, 'audi-a6', 'sedan', 'Bleu Firmament', '#1d2a44', 'luxury', 'automatic', 'diesel', 5, 1, 'C-2010', 0, 1800.00, 15000.00, 'MAD', 250, 25, 3, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'Tesla', 'Model 3', 2024, 'tesla-model-3', 'fastback', 'Rouge Ultra Red', '#a3101c', 'luxury', 'automatic', 'electric', 5, 1, 'C-2011', 0, 1500.00, 12000.00, 'MAD', 300, 25, 3, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'Mercedes-Benz', 'GLE Coupé AMG 53', 2024, 'mercedes-gle-coupe', 'suv', 'Noir Obsidienne', '#141517', 'luxury', 'automatic', 'petrol', 5, 1, 'C-2012', 0, 3800.00, 30000.00, 'MAD', 200, 25, 5, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (UUID(), 20, 'Mercedes-Benz', 'Classe V Exclusive', 2024, 'mercedes-classe-v-exclusive', 'mpv', 'Noir Obsidienne', '#141517', 'van', 'automatic', 'diesel', 7, 1, 'C-2013', 0, 2800.00, 20000.00, 'MAD', 250, 25, 3, 'Casablanca', 'available', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style, color_name, color_hex, category, transmission, fuel, seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day, min_driver_age, min_license_years, city, status, created_at, updated_at)
SELECT n.public_id, n.business_id, n.brand, n.model, n.model_year, n.catalog_key, n.body_style, n.color_name, n.color_hex, n.category, n.transmission, n.fuel, n.seats, n.has_air_conditioning, n.plate_number, n.mileage_km, n.daily_price, n.deposit_amount, n.currency, n.included_km_per_day, n.min_driver_age, n.min_license_years, n.city, n.status, n.created_at, n.updated_at
FROM demo_new_cars n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM car_rental_vehicles x WHERE x.business_id = n.business_id AND x.plate_number = n.plate_number);
DROP TEMPORARY TABLE demo_new_cars;
-- ---------------------------------------------------------------------
-- Tandems, VTT et casques : 18 articles de plus (Palmeraie Vélo Marrakech, Agadir Surf & Ride, Tétouan Bike & Scoot). Rien n'est retiré.
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE demo_new_items LIKE rental_items;
INSERT INTO demo_new_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at) VALUES
  (UUID(), 41, 'Tandem noir à selles en cuir', 'bike', 'Vélo à deux places, selles et guidons en cuir, porte-bagages : la balade à deux dans la palmeraie.', 'Unique', 'Noir mat', 2, 200.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Tandem gravel orange', 'bike', 'Tandem pour les pistes, pneus larges et freins à disque : la palmeraie et la route de l’Agafay à deux.', 'Unique', 'Orange', 1, 250.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Tandem gravel violet', 'bike', 'Tandem pour les pistes, pneus à flancs beiges, freins à disque et porte-gourdes.', 'Unique', 'Violet', 1, 250.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'VTT enduro argent', 'bike', 'Double suspension, grande fourche, pour les sentiers de l’Atlas et de la vallée de l’Ourika.', 'M', 'Argent', 2, 220.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'VTT tout-suspendu bronze', 'bike', 'Cadre en aluminium, pneus à crampons, tige de selle télescopique, pour les descentes de l’Atlas.', 'L', 'Bronze', 2, 220.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'VTT électrique gris', 'ebike', 'VTT électrique tout-suspendu haut de gamme, moteur central puissant, pour monter à Imlil sans effort.', 'L', 'Gris', 1, 350.00, 4000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Casque intégral noir mat', 'accessory', 'Casque de descente avec mentonnière, pour le VTT enduro.', 'M/L', 'Noir mat', 3, 40.00, 400.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Casque intégral blanc avec masque', 'accessory', 'Casque intégral ventilé, livré avec son masque, pour les descentes.', 'M/L', 'Blanc', 2, 40.00, 400.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 41, 'Casque modulable noir mat', 'accessory', 'Casque de scooter à mentonnière relevable et pare-soleil intégré.', 'M/L', 'Noir mat', 3, 30.00, 300.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Tandem de route bleu', 'bike', 'Tandem léger à roues hautes, pour la corniche d’Agadir et la route de Taghazout.', 'Unique', 'Bleu', 1, 220.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Tandem gravel noir', 'bike', 'Tandem à freins à disque et pneus larges, pour la côte et les pistes de l’arrière-pays.', 'Unique', 'Noir', 1, 220.00, 2500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'VTT électrique rouge', 'ebike', 'VTT électrique tout-suspendu, batterie dans le cadre, pour les pistes de Paradise Valley.', 'L', 'Rouge', 2, 300.00, 3000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Casque VTT blanc', 'accessory', 'Casque ventilé avec protection MIPS, réglage à molette.', 'M/L', 'Blanc', 4, 20.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 42, 'Casque VTT camouflage', 'accessory', 'Casque léger à visière, motif camouflage gris.', 'M', 'Camouflage gris', 3, 20.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'VTT tout-suspendu rouge', 'bike', 'Double suspension, pneus à crampons, pour les pistes du Rif et de Talassemtane.', 'L', 'Rouge', 2, 200.00, 2000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'VTT électrique bronze', 'ebike', 'VTT électrique en carbone, tout-suspendu, pour monter vers Chefchaouen sans effort.', 'L', 'Bronze', 1, 320.00, 3500.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'VTT carbone turquoise', 'bike', 'VTT tout-suspendu en carbone, très léger, suspensions haut de gamme.', 'M', 'Turquoise', 1, 250.00, 3000.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP()),
  (UUID(), 21, 'Casque VTT kaki', 'accessory', 'Casque de VTT à grande visière, protection MIPS.', 'M/L', 'Kaki', 3, 20.00, 200.00, 'MAD', 1, 0, 1, UTC_TIMESTAMP());
INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit, currency, min_days, needs_license, is_active, created_at)
SELECT n.public_id, n.business_id, n.name, n.kind, n.description, n.size, n.color, n.stock, n.daily_price, n.deposit, n.currency, n.min_days, n.needs_license, n.is_active, n.created_at
FROM demo_new_items n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM rental_items x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_items;
-- ---------------------------------------------------------------------
-- Trois nouvelles maisons, avec la photo de chaque plat : Traiteur Zahra Agdal (Rabat, traiteur),
-- Table du Boughaz (Tanger, restaurant), Pâtisserie Dar Lhlou (Marrakech). Comptes pro62 à pro64@synkra.test.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (62, '00000062-0000-4000-8000-000000000062', 'Zahra', 'Bennani', 'pro62@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (62, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (62, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 62, 'eeeeeeee-0062-4eee-8eee-eeeeeeeeeeee', 62, bt.id, 'Traiteur Zahra Agdal', 'Traiteur Zahra Agdal', 'sarl', 'RC-DEMO-000062',
    'Traiteur de réceptions à Rabat : buffets, pastilla aux fruits de mer, couscous de fête, pièces montées et wedding cakes, boissons fraîches.', 'MA', 'Rabat', '', NULL, 'pro62@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='wedding_caterer';
INSERT IGNORE INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area, delivery_minutes, updated_at)
SELECT 62, 1, 1, 0, 1, 'MAD', 0.00, NULL, 1000.00, 60, 72, 20, 'Rabat, Salé, Témara', 45, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 62);
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags) VALUES
  (UUID(), 62, 'Buffet de réception sur caisses en bois', 'Buffet dressé sur des caisses en bois : salades, charcuterie de dinde, fromages, crudités et boissons fraîches.', 'platter', 'Rabat', 200.00, 1, 72, 0, 0, 1, 10, UTC_TIMESTAMP(), 'Par invité : 3 salades, 80 g de charcuterie de dinde et de bœuf, 60 g de fromages, crudités, pain ; farine de blé, lait', 'gluten,milk', 'salt,fat'),
  (UUID(), 62, 'Pastilla aux fruits de mer de réception', 'Grande pastilla aux crevettes, calamars et vermicelles, décorée de crevettes, de moules et de citron.', 'pastilla', 'Rabat', 520.00, 8, 48, 0, 0, 1, 20, UTC_TIMESTAMP(), 'Pour 8 : feuilles de warqa 15 (farine de blé), crevettes 600 g, calamars 400 g, poisson blanc 400 g, vermicelles de riz 150 g, champignons, œufs 2, citron, chermoula', 'gluten,eggs,fish,crustaceans,molluscs', 'salt,fat,seafood'),
  (UUID(), 62, 'Couscous de fête à la tfaya', 'Couscous au poulet, tfaya d’oignons caramélisés aux raisins secs, amandes frites, pois chiches et œufs durs.', 'couscous', 'Rabat', 650.00, 10, 48, 0, 0, 1, 30, UTC_TIMESTAMP(), 'Pour 10 : semoule de blé 1,5 kg, poulets 2, oignons 2 kg, raisins secs 300 g, amandes 250 g, pois chiches 300 g, œufs 10, cannelle, miel, beurre', 'gluten,eggs,nuts,milk', 'starch,sugar,fat'),
  (UUID(), 62, 'Poulet entier rôti aux olives', 'Poulet fermier rôti, olives vertes et violettes, citron confit et sauce aux épices.', 'grill', 'Rabat', 190.00, 4, 24, 0, 0, 1, 40, UTC_TIMESTAMP(), 'Pour 4 : poulet fermier 1,8 kg, olives 200 g, citron confit 1, ail, gingembre, curcuma, paprika, huile d’olive', NULL, 'salt,fat'),
  (UUID(), 62, 'Assortiment de briouates et cigares', 'Briouates triangulaires et cigares à la viande hachée et au poulet aux olives, servis avec du citron.', 'starter', 'Rabat', 260.00, 10, 48, 0, 0, 1, 50, UTC_TIMESTAMP(), 'Environ 40 pièces : feuilles de warqa (farine de blé), viande hachée 500 g, poulet 500 g, olives, oignons, persil, œufs, épices', 'gluten,eggs', 'fat,salt'),
  (UUID(), 62, 'Samoussas croustillants à la viande', 'Samoussas dorés farcis de viande hachée aux oignons et à la coriandre.', 'starter', 'Rabat', 190.00, 10, 48, 0, 0, 1, 60, UTC_TIMESTAMP(), 'Environ 30 pièces : feuilles de brick (farine de blé), viande hachée de bœuf 600 g, oignons, coriandre, cumin, paprika', 'gluten', 'fat,salt,red_meat'),
  (UUID(), 62, 'Rouleaux croustillants aux légumes', 'Rouleaux dorés farcis de pommes de terre, carottes, épinards et herbes.', 'starter', 'Rabat', 170.00, 8, 48, 1, 0, 1, 70, UTC_TIMESTAMP(), 'Environ 24 pièces : feuilles de brick (farine de blé), pommes de terre, carottes, épinards, petits pois, persil, épices', 'gluten', 'fat,starch'),
  (UUID(), 62, 'Tajine de poisson entier aux légumes', 'Poisson entier à la chermoula, poivrons, tomates, olives et citron, cuit au four dans un plat en terre.', 'tajine', 'Rabat', 420.00, 6, 48, 0, 0, 1, 80, UTC_TIMESTAMP(), 'Pour 6 : poissons entiers 2 kg, poivrons, tomates, pommes de terre, olives, citron, ail, coriandre, cumin, paprika', 'fish', 'salt,seafood'),
  (UUID(), 62, 'Box apéritive charcuterie et fromages', 'Grande boîte à partager : charcuterie de dinde et de bœuf, fromages, raisin, crackers, olives et tapenades.', 'platter', 'Rabat', 480.00, 10, 48, 0, 0, 1, 90, UTC_TIMESTAMP(), 'Pour 10 : charcuterie de dinde et de bœuf 500 g, fromages 500 g, crackers (farine de blé), raisin, tomates cerises, olives, fruits secs', 'gluten,milk,nuts', 'salt,fat'),
  (UUID(), 62, 'Table de grignotage pour réception', 'Table en bois garnie de charcuterie, fromages, raisins, petits pains et gressins, pour accueillir vos invités.', 'platter', 'Rabat', 130.00, 1, 72, 0, 0, 1, 100, UTC_TIMESTAMP(), 'Par invité : charcuterie de dinde et de bœuf 60 g, fromages 50 g, petits pains et gressins (farine de blé), raisin, figues', 'gluten,milk', 'salt,fat,starch'),
  (UUID(), 62, 'Wedding cake blanc à cinq étages', 'Gâteau de mariage à cinq étages, pâte à sucre blanche et fleurs en sucre, parfum au choix.', 'pastry', 'Rabat', 2600.00, 80, 168, 1, 0, 1, 110, UTC_TIMESTAMP(), 'Pour 80 : génoise (farine de blé, œufs, sucre), crème au beurre, pâte à sucre, fleurs en sucre ; parfum vanille, chocolat ou pistache', 'gluten,milk,eggs', 'sugar,fat'),
  (UUID(), 62, 'Pièce montée de choux', 'Choux à la crème vanille, caramel, dragées et fleurs, avec une plaque en chocolat à vos prénoms.', 'pastry', 'Rabat', 1900.00, 50, 120, 1, 0, 1, 120, UTC_TIMESTAMP(), 'Environ 120 choux : pâte à choux (farine de blé, œufs, beurre), crème pâtissière vanille, caramel, dragées aux amandes, chocolat blanc', 'gluten,milk,eggs,nuts', 'sugar,fat'),
  (UUID(), 62, 'Cocktail de fruits frais', 'Jus d’orange et de mangue, brochette de fraise, kiwi et physalis.', 'drink', 'Rabat', 28.00, 1, 24, 1, 0, 1, 130, UTC_TIMESTAMP(), 'Par verre (30 cl) : jus d’orange 150 ml, mangue 80 g, fraise, kiwi, physalis', NULL, 'sugar'),
  (UUID(), 62, 'Jus de carotte et orange pressée', 'Carottes et oranges pressées minute, une touche de citron.', 'drink', 'Rabat', 22.00, 1, 24, 1, 0, 1, 140, UTC_TIMESTAMP(), 'Par verre (30 cl) : carottes 200 g, jus d’orange 100 ml, citron', NULL, 'sugar'),
  (UUID(), 62, 'Smoothie vert ananas et épinards', 'Ananas, pomme, épinards frais et citron vert, mixés bien frais.', 'drink', 'Rabat', 32.00, 1, 24, 1, 0, 1, 150, UTC_TIMESTAMP(), 'Par verre (35 cl) : ananas 150 g, pomme 80 g, épinards 40 g, citron vert', NULL, 'sugar'),
  (UUID(), 62, 'Smoothie fraise et menthe', 'Fraises mixées, pointe de miel et feuilles de menthe fraîche.', 'drink', 'Rabat', 32.00, 1, 24, 1, 0, 1, 160, UTC_TIMESTAMP(), 'Par verre (35 cl) : fraises 200 g, miel 10 g, menthe, glace', NULL, 'sugar');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at, n.ingredients, n.allergens, n.health_flags
FROM demo_new_dishes n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (63, '00000063-0000-4000-8000-000000000063', 'Karim', 'El Idrissi', 'pro63@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (63, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (63, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 63, 'eeeeeeee-0063-4eee-8eee-eeeeeeeeeeee', 63, bt.id, 'Table du Boughaz', 'Table du Boughaz', 'sarl', 'RC-DEMO-000063',
    'Restaurant de Tanger face au détroit : petit-déjeuner tangérois, paella, fruits de mer grillés, cuisine de brasserie et jus frais.', 'MA', 'Tanger', '', NULL, 'pro63@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='moroccan_kitchen';
INSERT IGNORE INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area, delivery_minutes, updated_at)
SELECT 63, 1, 1, 1, 0, 'MAD', 15.00, 200.00, 80.00, 30, 48, 10, 'Tanger centre, Malabata, Marshan', 40, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 63);
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags) VALUES
  (UUID(), 63, 'Petit-déjeuner tangérois', 'Jben frais à l’huile d’olive, œufs, olives, fromages, charcuterie de dinde et pain.', 'platter', 'Tanger', 75.00, 1, 0, 0, 0, 1, 10, UTC_TIMESTAMP(), 'Jben 80 g, œufs 2, olives, fromage 40 g, charcuterie de dinde 40 g, huile d’olive, pain (farine de blé)', 'gluten,milk,eggs', 'salt,fat'),
  (UUID(), 63, 'Paella aux fruits de mer', 'Riz au safran, crevettes royales, moules, petits pois et poivrons, servie dans sa poêle.', 'platter', 'Tanger', 160.00, 1, 0, 0, 0, 1, 20, UTC_TIMESTAMP(), 'Riz 120 g, crevettes 150 g, moules 150 g, calamars 50 g, petits pois, poivrons, safran, huile d’olive', 'crustaceans,molluscs', 'starch,seafood,salt'),
  (UUID(), 63, 'Spaghetti aux champignons et parmesan', 'Spaghetti à la crème, champignons de saison, persil et copeaux de parmesan.', 'platter', 'Tanger', 95.00, 1, 0, 1, 0, 1, 30, UTC_TIMESTAMP(), 'Spaghetti 120 g (farine de blé), champignons 150 g, crème 80 ml, parmesan 30 g, ail, persil', 'gluten,milk', 'starch,fat'),
  (UUID(), 63, 'Escargots au beurre persillé', 'Douze escargots au four, beurre à l’ail et au persil.', 'starter', 'Tanger', 95.00, 1, 0, 0, 0, 1, 40, UTC_TIMESTAMP(), 'Escargots 12, beurre 60 g, ail, persil, échalote', 'milk,molluscs', 'fat,salt'),
  (UUID(), 63, 'Croque-madame', 'Pain de mie grillé, jambon de dinde, fromage fondu et œuf au plat.', 'starter', 'Tanger', 70.00, 1, 0, 0, 0, 1, 50, UTC_TIMESTAMP(), 'Pain de mie 2 tranches (farine de blé), jambon de dinde 60 g, fromage 50 g, béchamel, œuf 1', 'gluten,milk,eggs', 'fat,salt,starch'),
  (UUID(), 63, 'Blanquette de veau', 'Veau mijoté à la crème avec carottes, champignons et laurier.', 'platter', 'Tanger', 130.00, 1, 0, 0, 0, 1, 60, UTC_TIMESTAMP(), 'Veau 250 g, carottes, champignons, crème 60 ml, farine de blé, beurre, laurier', 'gluten,milk', 'fat,red_meat'),
  (UUID(), 63, 'Grillade de fruits de mer du détroit', 'Langouste, gambas, calamars, poulpe et Saint-Jacques grillés, sauce au beurre citronné.', 'grill', 'Tanger', 290.00, 2, 0, 0, 0, 1, 70, UTC_TIMESTAMP(), 'Pour 2 : demi-langouste, gambas 6, calamars 200 g, poulpe 200 g, Saint-Jacques 4, beurre, citron, asperges', 'crustaceans,molluscs,milk', 'seafood,salt,fat'),
  (UUID(), 63, 'Entrecôte grillée et frites maison', 'Entrecôte de bœuf de 300 g, frites maison, sauce piquante et sauce blanche.', 'grill', 'Tanger', 165.00, 1, 0, 0, 0, 1, 80, UTC_TIMESTAMP(), 'Entrecôte de bœuf 300 g, pommes de terre 250 g, huile, sauce tomate pimentée, sauce au yaourt', 'milk', 'red_meat,fat,salt,starch'),
  (UUID(), 63, 'Saucisses de bœuf et purée', 'Saucisses de bœuf grillées, purée maison au beurre et sauce brune.', 'grill', 'Tanger', 85.00, 1, 0, 0, 0, 1, 90, UTC_TIMESTAMP(), 'Saucisses de bœuf 2, pommes de terre 250 g, beurre, lait, sauce brune', 'milk', 'red_meat,fat,salt,starch'),
  (UUID(), 63, 'Bœuf mijoté et purée maison', 'Bœuf braisé longuement en sauce, purée de pommes de terre au beurre.', 'platter', 'Tanger', 115.00, 1, 0, 0, 0, 1, 100, UTC_TIMESTAMP(), 'Bœuf 250 g, oignons, carottes, sauce, pommes de terre 250 g, beurre, lait', 'milk', 'red_meat,fat,starch'),
  (UUID(), 63, 'Poulet en sauce tomate et semoule', 'Cuisse de poulet mijotée aux tomates et aux aubergines, semoule fine au beurre.', 'couscous', 'Tanger', 95.00, 1, 0, 0, 0, 1, 110, UTC_TIMESTAMP(), 'Cuisse de poulet 250 g, tomates, aubergine, oignons, ail, semoule de blé 120 g, beurre', 'gluten,milk', 'starch,fat'),
  (UUID(), 63, 'Poulet rôti à l’orange et aux poivrons', 'Cuisse de poulet rôtie aux épices, oranges et poivrons grillés.', 'grill', 'Tanger', 105.00, 1, 0, 0, 0, 1, 120, UTC_TIMESTAMP(), 'Cuisse de poulet 300 g, orange, poivrons, oignon rouge, curcuma, paprika, huile d’olive', NULL, 'fat,salt'),
  (UUID(), 63, 'Jus carotte, orange et curcuma', 'Carottes et oranges pressées, curcuma frais et gingembre.', 'drink', 'Tanger', 25.00, 1, 0, 1, 0, 1, 130, UTC_TIMESTAMP(), 'Par verre (30 cl) : carottes 200 g, jus d’orange 100 ml, curcuma, gingembre', NULL, 'sugar'),
  (UUID(), 63, 'Jus vert épinards, concombre et citron vert', 'Épinards, concombre, pomme verte et citron vert, pressés minute.', 'drink', 'Tanger', 28.00, 1, 0, 1, 0, 1, 140, UTC_TIMESTAMP(), 'Par verre (30 cl) : épinards 50 g, concombre 100 g, pomme verte 100 g, citron vert', NULL, 'sugar'),
  (UUID(), 63, 'Jus kiwi et pomme verte', 'Kiwis et pommes vertes pressés, bien frais.', 'drink', 'Tanger', 25.00, 1, 0, 1, 0, 1, 150, UTC_TIMESTAMP(), 'Par verre (30 cl) : kiwis 2, pomme verte 150 g', NULL, 'sugar'),
  (UUID(), 63, 'Jus de fraises fraîches', 'Fraises mixées avec un peu d’eau et de sucre, servi glacé.', 'drink', 'Tanger', 22.00, 1, 0, 1, 0, 1, 160, UTC_TIMESTAMP(), 'Par verre (30 cl) : fraises 200 g, sucre 10 g, eau, glace', NULL, 'sugar');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at, n.ingredients, n.allergens, n.health_flags
FROM demo_new_dishes n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;
INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (64, '00000064-0000-4000-8000-000000000064', 'Salma', 'Chraibi', 'pro64@synkra.test', NULL, '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (64, 'business_owner');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (64, 'enrolled');
INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 64, 'eeeeeeee-0064-4eee-8eee-eeeeeeeeeeee', 64, bt.id, 'Pâtisserie Dar Lhlou', 'Pâtisserie Dar Lhlou', 'sarl', 'RC-DEMO-000064',
    'Pâtisserie marocaine à Marrakech : cornes de gazelle, ghriba, chebakia, sellou, plateaux de fête et boîtes cadeaux.', 'MA', 'Marrakech', '', NULL, 'pro64@synkra.test', NULL, 'Africa/Casablanca', 'reservation',
    'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='pastry_orders';
INSERT IGNORE INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events, currency, delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area, delivery_minutes, updated_at)
SELECT 64, 1, 1, 1, 1, 'MAD', 20.00, 300.00, 150.00, 120, 48, 10, 'Marrakech, Guéliz, Hivernage, Palmeraie', 40, UTC_TIMESTAMP() FROM DUAL WHERE EXISTS (SELECT 1 FROM businesses WHERE id = 64);
CREATE TEMPORARY TABLE demo_new_dishes LIKE food_dishes;
INSERT INTO demo_new_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags) VALUES
  (UUID(), 64, 'Ghriba moelleuse aux amandes effilées', 'Ghriba fondante parsemée d’amandes effilées grillées. Boîte de 1 kg.', 'pastry', 'Marrakech', 220.00, 10, 24, 1, 0, 1, 10, UTC_TIMESTAMP(), 'Amandes, sucre, œufs, zeste de citron, levure ; amandes effilées', 'eggs,nuts', 'sugar,fat'),
  (UUID(), 64, 'Doigts croquants au sésame', 'Biscuits roulés dans le sésame doré, croquants et peu sucrés. Boîte de 1 kg.', 'pastry', 'Marrakech', 160.00, 10, 24, 1, 0, 1, 20, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, sésame grillé, anis', 'gluten,milk,eggs,sesame', 'sugar,fat'),
  (UUID(), 64, 'Grandes cornes de gazelle au sucre glace', 'Cornes de gazelle tendres à la pâte d’amande et à l’eau de fleur d’oranger. Boîte de 1 kg.', 'pastry', 'Marrakech', 320.00, 10, 24, 1, 0, 1, 30, UTC_TIMESTAMP(), 'Amandes 60 %, sucre, eau de fleur d’oranger, beurre ; pâte : farine de blé, beurre, sucre', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Cornes de gazelle striées à la pince', 'Cornes décorées à la pince à nekkache, servies avec le thé. Boîte de 1 kg.', 'pastry', 'Marrakech', 340.00, 10, 24, 1, 0, 1, 40, UTC_TIMESTAMP(), 'Amandes 60 %, sucre, eau de fleur d’oranger, gomme arabique ; pâte : farine de blé, beurre, sucre', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Cornes enrobées de chocolat noir', 'Cornes de gazelle trempées dans le chocolat noir. Boîte de 1 kg.', 'pastry', 'Marrakech', 360.00, 10, 24, 1, 0, 1, 50, UTC_TIMESTAMP(), 'Amandes, sucre, chocolat noir 55 %, beurre ; pâte : farine de blé, beurre, sucre', 'gluten,milk,nuts,soy', 'sugar,fat'),
  (UUID(), 64, 'Carrés cacahuètes et chocolat', 'Sablés à étages, crème de cacahuètes et nappage au caramel. Boîte de 1 kg.', 'pastry', 'Marrakech', 200.00, 10, 24, 1, 0, 1, 60, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, cacahuètes, chocolat, caramel', 'gluten,milk,peanuts', 'sugar,fat'),
  (UUID(), 64, 'Ghriba craquelée à la semoule', 'Ghriba bahla à la semoule fine, craquelée et parfumée au beurre. Boîte de 1 kg.', 'pastry', 'Marrakech', 150.00, 10, 24, 1, 0, 1, 70, UTC_TIMESTAMP(), 'Semoule fine de blé, sucre, beurre, œufs, noix de coco, levure', 'gluten,milk,eggs', 'sugar,fat'),
  (UUID(), 64, 'Boules noix de coco et amande', 'Boules à la noix de coco et à la pâte d’amande, couronnées d’une amande. Boîte de 1 kg.', 'pastry', 'Marrakech', 260.00, 10, 24, 1, 0, 1, 80, UTC_TIMESTAMP(), 'Noix de coco, amandes, sucre, lait concentré', 'milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Roulés au miel, rose et pistache', 'Spirales feuilletées au miel, pistaches et pétales de rose séchés. Boîte de 1 kg.', 'pastry', 'Marrakech', 300.00, 10, 24, 1, 0, 1, 90, UTC_TIMESTAMP(), 'Pâte filo (farine de blé), beurre, miel, pistaches, pétales de rose', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Baklava aux amandes', 'Feuilles fines et croustillantes, amandes concassées et sirop au miel. Boîte de 1 kg.', 'pastry', 'Marrakech', 280.00, 10, 24, 1, 0, 1, 100, UTC_TIMESTAMP(), 'Pâte filo (farine de blé), beurre, amandes, miel, sirop', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Briouates au miel et sésame', 'Petits losanges fourrés aux amandes, frits et trempés dans le miel. Boîte de 1 kg.', 'pastry', 'Marrakech', 300.00, 10, 24, 1, 0, 1, 110, UTC_TIMESTAMP(), 'Feuilles de warqa (farine de blé), amandes, sucre, cannelle, miel, sésame', 'gluten,nuts,sesame', 'sugar,fat'),
  (UUID(), 64, 'Croquants aux amandes et raisins secs', 'Fekkas aux amandes entières et raisins secs, coupés en tranches fines. Boîte de 1 kg.', 'pastry', 'Marrakech', 180.00, 10, 24, 1, 0, 1, 120, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, amandes entières, raisins secs, anis', 'gluten,milk,eggs,nuts', 'sugar,fat'),
  (UUID(), 64, 'Cigares au sésame et amandes', 'Cigares croustillants fourrés aux amandes, roulés dans le sésame. Boîte de 1 kg.', 'pastry', 'Marrakech', 300.00, 10, 24, 1, 0, 1, 130, UTC_TIMESTAMP(), 'Feuilles de warqa (farine de blé), amandes, sucre, sésame, miel', 'gluten,nuts,sesame', 'sugar,fat'),
  (UUID(), 64, 'Sablés à la pistache et chocolat blanc', 'Sablés verts fourrés, décorés de chocolat blanc et de pistache. Boîte de 1 kg.', 'pastry', 'Marrakech', 260.00, 10, 24, 1, 0, 1, 140, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, pistaches, chocolat blanc', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Pyramide de ghriba aux noix', 'Ghriba craquelée aux noix montée en pyramide, pour les fêtes. Plateau de 2 kg.', 'pastry', 'Marrakech', 450.00, 20, 24, 1, 0, 1, 150, UTC_TIMESTAMP(), 'Noix, amandes, sucre glace, œufs, beurre', 'eggs,nuts,milk', 'sugar,fat'),
  (UUID(), 64, 'Barres au chocolat blanc et framboise', 'Moelleux enrobés de chocolat blanc et de framboise séchée. Boîte de 1 kg.', 'pastry', 'Marrakech', 280.00, 10, 24, 1, 0, 1, 160, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, chocolat blanc, framboises séchées', 'gluten,milk,eggs', 'sugar,fat'),
  (UUID(), 64, 'Cornes enrobées de chocolat blanc', 'Cornes de gazelle trempées dans le chocolat blanc, framboise séchée. Boîte de 1 kg.', 'pastry', 'Marrakech', 360.00, 10, 24, 1, 0, 1, 170, UTC_TIMESTAMP(), 'Amandes, sucre, chocolat blanc, framboises séchées ; pâte : farine de blé, beurre, sucre', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Dattes fourrées enrobées de chocolat blanc', 'Dattes fourrées à la pâte d’amande, enrobées de chocolat blanc. Boîte de 1 kg.', 'pastry', 'Marrakech', 320.00, 10, 24, 1, 0, 1, 180, UTC_TIMESTAMP(), 'Dattes, pâte d’amande, chocolat blanc, framboises séchées', 'milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Pyramide de tartelettes aux noix', 'Tartelettes sablées aux noix et au caramel, montées en pyramide. Plateau de 2 kg.', 'pastry', 'Marrakech', 480.00, 20, 24, 1, 0, 1, 190, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, noix, caramel', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Plateau de gâteaux marocains assortis', 'Assortiment de la maison : ghriba, cornes, briouates, sablés et fekkas. Plateau de 1 kg.', 'pastry', 'Marrakech', 260.00, 10, 24, 1, 0, 1, 200, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, amandes, noix, sésame, miel, œufs', 'gluten,milk,eggs,nuts,sesame', 'sugar,fat'),
  (UUID(), 64, 'Cigares au miel et amandes concassées', 'Cigares dorés au four, bouts roulés dans les amandes concassées. Boîte de 1 kg.', 'pastry', 'Marrakech', 300.00, 10, 24, 1, 0, 1, 210, UTC_TIMESTAMP(), 'Feuilles de warqa (farine de blé), amandes, sucre, miel, beurre', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Cornets fourrés aux amandes', 'Cornets de pâte fine fourrés à la crème d’amande, bouts aux amandes grillées. Boîte de 1 kg.', 'pastry', 'Marrakech', 300.00, 10, 24, 1, 0, 1, 220, UTC_TIMESTAMP(), 'Pâte (farine de blé, beurre), amandes, sucre, eau de fleur d’oranger', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Kaak en couronnes', 'Sablés en couronne, striés à la poche, parfumés à l’anis. Boîte de 1 kg.', 'pastry', 'Marrakech', 150.00, 10, 24, 1, 0, 1, 230, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, anis, levure', 'gluten,milk,eggs', 'sugar,fat'),
  (UUID(), 64, 'Fleurs sablées à l’abricot et coco', 'Sablés en fleur, confiture d’abricot et noix de coco. Boîte de 1 kg.', 'pastry', 'Marrakech', 180.00, 10, 24, 1, 0, 1, 240, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, confiture d’abricot, noix de coco', 'gluten,milk,eggs', 'sugar,fat'),
  (UUID(), 64, 'Sablés fourrés à la confiture', 'Sablés à la vanille fourrés à la confiture de fraise et d’abricot. Boîte de 1 kg.', 'pastry', 'Marrakech', 170.00, 10, 24, 1, 0, 1, 250, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, confitures, sucre glace', 'gluten,milk,eggs', 'sugar,fat'),
  (UUID(), 64, 'Caramels mous au lait', 'Caramels emballés un à un, à offrir ou à servir avec le thé. Boîte de 500 g.', 'pastry', 'Marrakech', 120.00, 8, 24, 1, 0, 1, 260, UTC_TIMESTAMP(), 'Lait, sucre, beurre, vanille', 'milk', 'sugar,fat'),
  (UUID(), 64, 'Basbousa aux amandes et au miel', 'Gâteau de semoule imbibé de sirop, amandes et pistaches. Plateau de 12 parts.', 'pastry', 'Marrakech', 180.00, 12, 24, 1, 0, 1, 270, UTC_TIMESTAMP(), 'Semoule de blé, yaourt, sucre, beurre, amandes, pistaches, miel', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Chebakia au miel et sésame', 'Chebakia de Ramadan, frite et trempée dans le miel, sésame grillé. Boîte de 1 kg.', 'pastry', 'Marrakech', 160.00, 10, 24, 1, 0, 1, 280, UTC_TIMESTAMP(), 'Farine de blé, sésame, anis, safran, eau de fleur d’oranger, miel, huile', 'gluten,sesame', 'sugar,fat'),
  (UUID(), 64, 'Sellou aux amandes', 'Sellou de farine grillée, amandes, sésame et miel, décoré d’amandes. Boîte de 1 kg.', 'pastry', 'Marrakech', 220.00, 10, 24, 1, 0, 1, 290, UTC_TIMESTAMP(), 'Farine grillée de blé, amandes, sésame, beurre, miel, anis, cannelle', 'gluten,milk,nuts,sesame', 'sugar,fat'),
  (UUID(), 64, 'Boules de neige aux noix', 'Biscuits roulés dans le sucre glace, cerneaux de noix. Plateau doré et couvercle en velours.', 'pastry', 'Marrakech', 240.00, 10, 24, 1, 0, 1, 300, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, noix, sucre glace', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Cigares aux amandes caramélisées', 'Cigares croustillants nappés de caramel et d’amandes effilées. Boîte de 1 kg.', 'pastry', 'Marrakech', 300.00, 10, 24, 1, 0, 1, 310, UTC_TIMESTAMP(), 'Feuilles de warqa (farine de blé), amandes, sucre, caramel, beurre', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Tartelettes amandes et chocolat', 'Fond au chocolat, garniture aux amandes effilées. Plateau doré et couvercle en velours rouge.', 'pastry', 'Marrakech', 260.00, 10, 24, 1, 0, 1, 320, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, chocolat, amandes effilées', 'gluten,milk,eggs,nuts', 'sugar,fat'),
  (UUID(), 64, 'Florentins aux amandes', 'Disques d’amandes caramélisées sur fond de chocolat. Plateau doré et couvercle en velours.', 'pastry', 'Marrakech', 280.00, 10, 24, 1, 0, 1, 330, UTC_TIMESTAMP(), 'Amandes, sucre, miel, beurre, crème, chocolat noir', 'milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Carrés croustillants au chocolat blanc', 'Carrés au praliné croustillant et chocolat blanc, décor de perles dorées. Plateau doré et couvercle en velours.', 'pastry', 'Marrakech', 280.00, 10, 24, 1, 0, 1, 340, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, chocolat blanc, noisettes, crêpes dentelle', 'gluten,milk,nuts', 'sugar,fat'),
  (UUID(), 64, 'Petits choux au caramel', 'Choux garnis de crème caramel, décor de feuilles d’or. Plateau doré et couvercle en velours.', 'pastry', 'Marrakech', 260.00, 10, 24, 1, 0, 1, 350, UTC_TIMESTAMP(), 'Pâte à choux (farine de blé, œufs, beurre), crème caramel', 'gluten,milk,eggs', 'sugar,fat'),
  (UUID(), 64, 'Sablés aux amandes effilées dorées', 'Sablés ronds couverts d’amandes effilées dorées au four. Plateau doré et couvercle en velours.', 'pastry', 'Marrakech', 240.00, 10, 24, 1, 0, 1, 360, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, amandes effilées, miel', 'gluten,milk,eggs,nuts', 'sugar,fat'),
  (UUID(), 64, 'Sablés noir et blanc', 'Sablés au cacao, bords en chocolat blanc. Plateau doré et couvercle en velours rouge.', 'pastry', 'Marrakech', 240.00, 10, 24, 1, 0, 1, 370, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, cacao, chocolat blanc', 'gluten,milk', 'sugar,fat'),
  (UUID(), 64, 'Rochers au chocolat et feuille d’or', 'Rochers au praliné enrobés de chocolat noir, feuille d’or. Plateau doré et couvercle en velours.', 'pastry', 'Marrakech', 320.00, 10, 24, 1, 0, 1, 380, UTC_TIMESTAMP(), 'Chocolat noir, noisettes, amandes, praliné, feuille d’or', 'milk,nuts,soy', 'sugar,fat'),
  (UUID(), 64, 'Mini-tartelettes aux vermicelles colorés', 'Petites tartelettes au chocolat blanc et vermicelles de couleur, pour les enfants. Plateau doré et couvercle en velours.', 'pastry', 'Marrakech', 220.00, 10, 24, 1, 0, 1, 390, UTC_TIMESTAMP(), 'farine de blé, beurre, sucre, œufs, chocolat blanc, vermicelles de sucre', 'gluten,milk,eggs', 'sugar,fat');
INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves, min_notice_hours, is_vegetarian, spice_level, is_available, sort_order, created_at, ingredients, allergens, health_flags)
SELECT n.public_id, n.business_id, n.name, n.description, n.category, n.region, n.price, n.serves, n.min_notice_hours, n.is_vegetarian, n.spice_level, n.is_available, n.sort_order, n.created_at, n.ingredients, n.allergens, n.health_flags
FROM demo_new_dishes n WHERE EXISTS (SELECT 1 FROM businesses b WHERE b.id = n.business_id) AND NOT EXISTS (SELECT 1 FROM food_dishes x WHERE x.business_id = n.business_id AND x.name = n.name);
DROP TEMPORARY TABLE demo_new_dishes;
