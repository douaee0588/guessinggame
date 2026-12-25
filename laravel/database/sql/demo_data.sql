-- =====================================================================
-- SYNKRA — Données de démonstration (DÉVELOPPEMENT LOCAL UNIQUEMENT)
-- =====================================================================
-- NE JAMAIS charger ce fichier sur un serveur en ligne : les comptes ci-dessous ont
-- un mot de passe connu de tous.
--
--   mysql -u root -p plateforme_saas_v3 < database/demo_data.sql
--
-- Comptes (mot de passe commun : SynkraDemo2026)
--   douae@synkra.test   administrateur SYNKRA (valide les dossiers : admin-applications.php)
--   owner@synkra.test   propriétaire de « SYNKRA Workspaces » et « Atlas Studio Rabat »
--   client@synkra.test  client
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

INSERT IGNORE INTO users (id, public_id, first_name, last_name, email, phone, password_hash, status, email_verified_at, password_changed_at) VALUES
  (1, '6f1c2a10-1111-4a1a-9a01-000000000001', 'Douae', 'SYNKRA', 'douae@synkra.test', NULL,
      '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (2, '6f1c2a10-2222-4a1a-9a01-000000000002', 'Youssef', 'Benali', 'owner@synkra.test', '+212600000002',
      '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  (3, '6f1c2a10-3333-4a1a-9a01-000000000003', 'Lina', 'Haddad', 'client@synkra.test', '+212600000003',
      '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());

INSERT IGNORE INTO user_roles (user_id, role_code) VALUES (1, 'synkra_admin'), (2, 'business_owner'), (3, 'client');
INSERT IGNORE INTO professional_enrollments (user_id, status) VALUES (1, 'enrolled'), (2, 'enrolled');

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 1, 'b0000000-0000-4000-8000-000000000001', 2, bt.id, 'SYNKRA Workspaces', 'SYNKRA Workspaces SARL', 'sarl', 'RC-CASA-000001',
    'Inspiring coworking spaces and meeting rooms across Morocco, from the Casablanca corniche to the Marrakech medina.',
    'MA', 'Casablanca', '12 Boulevard de la Corniche', '20180', 'hello@synkra.test', '+212522000001', 'Africa/Casablanca',
    'reservation_original', 'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='coworking';

INSERT IGNORE INTO businesses (id, public_id, owner_user_id, business_type_id, display_name, legal_name, legal_structure, registration_number,
    description, country_code, city, address_line_1, postal_code, contact_email, contact_phone, time_zone, template_key,
    verification_status, operational_status, submitted_at, approved_at)
SELECT 2, 'b0000000-0000-4000-8000-000000000002', 2, bt.id, 'Atlas Studio Rabat', 'Atlas Studio SARL AU', 'sarl_au', 'RC-RABAT-000002',
    'A calm creative studio in the heart of Agdal: bright desks, a podcast room and a boardroom with a view.',
    'MA', 'Rabat', '7 Avenue de France, Agdal', '10090', 'studio@synkra.test', '+212537000002', 'Africa/Casablanca',
    'reservation', 'approved', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP()
FROM business_types bt WHERE bt.type_key='coworking';

-- Horaires : du lundi au vendredi 08:00–20:00, samedi 09:00–14:00, dimanche fermé.
INSERT IGNORE INTO business_hours (business_id, weekday, is_closed, opens_at, closes_at) VALUES
  (1,1,0,'08:00:00','20:00:00'),(1,2,0,'08:00:00','20:00:00'),(1,3,0,'08:00:00','20:00:00'),(1,4,0,'08:00:00','20:00:00'),
  (1,5,0,'08:00:00','20:00:00'),(1,6,0,'09:00:00','14:00:00'),(1,7,1,NULL,NULL),
  (2,1,0,'09:00:00','19:00:00'),(2,2,0,'09:00:00','19:00:00'),(2,3,0,'09:00:00','19:00:00'),(2,4,0,'09:00:00','19:00:00'),
  (2,5,0,'09:00:00','19:00:00'),(2,6,0,'10:00:00','16:00:00'),(2,7,1,NULL,NULL);

INSERT IGNORE INTO resources (public_id, business_id, slug, resource_type, name, description, cover_image_path, city, country_code,
    address_line_1, capacity, price, pricing_unit, currency, status) VALUES
  ('c0000000-0000-4000-8000-000000000001', 1, 'corniche-open-desk', 'coworking', 'Corniche Open Desk',
      'A bright open workspace with long shared tables, fibre internet, specialty coffee and a quiet phone booth nearby.',
      'assets/images/open-work.jpg', 'Casablanca', 'MA', '12 Boulevard de la Corniche', 1, 90.00, 'day', 'MAD', 'active'),
  ('c0000000-0000-4000-8000-000000000002', 1, 'medina-library', 'coworking', 'Medina Quiet Room',
      'A calm, light-filled room for deep focus, with a large screen for the occasional call. Silence is the house rule.',
      'assets/images/library.jpg', 'Marrakech', 'MA', 'Derb Sidi Bouloukat, Medina', 1, 70.00, 'day', 'MAD', 'active'),
  ('c0000000-0000-4000-8000-000000000003', 1, 'atlas-boardroom', 'meeting', 'Atlas Boardroom',
      'Twelve seats, a 4K screen and a whiteboard wall for decisive meetings.',
      'assets/images/salle-ecran-conference.jpg', 'Casablanca', 'MA', '12 Boulevard de la Corniche', 12, 250.00, 'hour', 'MAD', 'active'),
  ('c0000000-0000-4000-8000-000000000004', 1, 'zellige-executive-room', 'meeting', 'Zellige Executive Room',
      'An elegant room for six, framed by hand-cut zellige, ideal for client meetings.',
      'assets/images/salle-direction-vue.jpg', 'Casablanca', 'MA', '12 Boulevard de la Corniche', 6, 180.00, 'hour', 'MAD', 'active'),
  ('c0000000-0000-4000-8000-000000000005', 1, 'riad-huddle-room', 'meeting', 'Riad Huddle Room',
      'A cosy room for four around a fountain courtyard — perfect for quick syncs.',
      'assets/images/salle-reunion-lumineuse.jpg', 'Marrakech', 'MA', 'Derb Sidi Bouloukat, Medina', 4, 120.00, 'hour', 'MAD', 'active'),
  ('c0000000-0000-4000-8000-000000000006', 2, 'agdal-creative-studio', 'coworking', 'Agdal Creative Studio',
      'Large tables, natural light and a moodboard wall for designers and makers.',
      'assets/images/salle-formation-informatique.jpg', 'Rabat', 'MA', '7 Avenue de France, Agdal', 1, 80.00, 'day', 'MAD', 'active'),
  ('c0000000-0000-4000-8000-000000000007', 2, 'agdal-boardroom', 'meeting', 'Agdal Boardroom',
      'A boardroom for eight with a view over the Agdal avenues.',
      'assets/images/salle-conseil-bois.jpg', 'Rabat', 'MA', '7 Avenue de France, Agdal', 8, 200.00, 'hour', 'MAD', 'active');

-- Photos des salles (pour une base de démonstration déjà installée avec les anciennes images).
-- Textes alignés sur les vraies photos (bases déjà importées).
UPDATE resources SET description='A bright open workspace with long shared tables, fibre internet, specialty coffee and a quiet phone booth nearby.'
  WHERE public_id='c0000000-0000-4000-8000-000000000001' AND description LIKE 'A sunlit desk facing the Atlantic%';
UPDATE resources SET name='Medina Quiet Room', description='A calm, light-filled room for deep focus, with a large screen for the occasional call. Silence is the house rule.'
  WHERE public_id='c0000000-0000-4000-8000-000000000002' AND name='Medina Library';
UPDATE resources SET cover_image_path='assets/images/salle-ecran-conference.jpg' WHERE public_id='c0000000-0000-4000-8000-000000000003' AND cover_image_path='assets/images/boardroom.jpg';
UPDATE resources SET cover_image_path='assets/images/salle-direction-vue.jpg' WHERE public_id='c0000000-0000-4000-8000-000000000004' AND cover_image_path='assets/images/executive-room.jpg';
UPDATE resources SET cover_image_path='assets/images/salle-reunion-lumineuse.jpg' WHERE public_id='c0000000-0000-4000-8000-000000000005' AND cover_image_path='assets/images/huddle-room.jpg';
UPDATE resources SET cover_image_path='assets/images/salle-formation-informatique.jpg' WHERE public_id='c0000000-0000-4000-8000-000000000006' AND cover_image_path='assets/images/creative.jpg';
UPDATE resources SET cover_image_path='assets/images/salle-conseil-bois.jpg' WHERE public_id='c0000000-0000-4000-8000-000000000007' AND cover_image_path='assets/images/boardroom.jpg';

INSERT IGNORE INTO business_site_settings (business_id, settings_json) VALUES
  (1, '{"business_name":"SYNKRA Workspaces","tagline":"Workspaces with Moroccan soul","logo":"ribbon","hero":{"headline":"Work beautifully, anywhere in Morocco.","description":"Coworking desks and meeting rooms in Casablanca and Marrakech — book by the hour or by the day, confirmed by our hosts within 24 hours.","cta":"Explore spaces","image":"hero-morocco"},"palette":{"primary":"#1f3a5f","secondary":"#d9a441","background":"#f8f5ef","text":"#29231f","accent":"#8c72c6"},"theme":"modern","font_pair":"playfair-dm","layout":{"navigation":"split","density":"comfortable","card_style":"image","footer":"dark","show_resources":true,"show_about":true,"show_contact":true}}'),
  (2, '{"business_name":"Atlas Studio Rabat","tagline":"Create in the light of Agdal","logo":"initial","hero":{"headline":"A studio that makes ideas happen.","description":"Bright desks, a boardroom and a calm atmosphere in Agdal. Reserve in seconds, our team confirms within the day.","cta":"Book a space","image":"creative"},"palette":{"primary":"#0f4c45","secondary":"#e07a5f","background":"#fbf7f2","text":"#1d2624","accent":"#e07a5f"},"theme":"elegant","font_pair":"georgia-system","layout":{"navigation":"centered","density":"comfortable","card_style":"editorial","footer":"light","show_resources":true,"show_about":true,"show_contact":true}}');

INSERT IGNORE INTO business_published_sites (business_id, published_settings_json, published_by_user_id)
SELECT business_id, settings_json, 2 FROM business_site_settings WHERE business_id IN (1, 2);

INSERT IGNORE INTO business_customers (business_id, user_id, status) VALUES (1, 3, 'active'), (2, 3, 'active');
