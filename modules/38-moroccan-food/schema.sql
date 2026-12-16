-- =====================================================================
-- Module 38 — Cuisine marocaine : plats traditionnels à commander
-- =====================================================================
-- Tables du cœur SYNKRA utilisées : businesses, users
-- Modules requis avant celui-ci   : 01-business-types
-- Ré-exécutable (IF NOT EXISTS / INSERT IGNORE). MariaDB 10.4+.
-- Trois façons de commander : livraison, à emporter, ou pour un événement
-- (fête, mariage, ftour de Ramadan…) avec un délai de préparation.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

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
