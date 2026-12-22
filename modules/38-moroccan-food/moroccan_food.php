<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/business_media.php';

/**
 * Module 38 — Cuisine marocaine : fonctions métier.
 *
 *  - La cuisine compose sa carte (ou importe les classiques : harira, tajines,
 *    couscous, pastilla, tanjia, méchoui, pâtisseries…) et règle ses frais.
 *  - Le client commande en livraison, à emporter, ou pour un événement
 *    (fête, mariage, ftour…) avec le délai de préparation demandé par chaque plat.
 *  - La cuisine suit les commandes sur un tableau : nouvelles → en cuisine → prêtes → terminées.
 *
 * Les prix et les noms des plats sont recopiés dans la commande : changer la carte
 * ne modifie jamais une commande déjà passée.
 *
 * Composition, allergènes et conseils de santé de chaque plat : food_health.php.
 */

require_once __DIR__ . '/food_health.php';
require_once __DIR__ . '/dish_photos.php';
require_once __DIR__ . '/../44-special-offers/special_offers.php';

const FOOD_CATEGORIES = [
    'soup' => 'Soupes', 'salad' => 'Salades marocaines', 'starter' => 'Entrées', 'tajine' => 'Tajines',
    'couscous' => 'Couscous et rfissa', 'grill' => 'Grillades, tanjia et méchoui', 'pastilla' => 'Pastillas',
    'bread' => 'Msemen, baghrir et pains', 'pastry' => 'Pâtisseries et desserts', 'drink' => 'Boissons', 'platter' => 'Plateaux et réceptions',
];
const FOOD_FULFILLMENT = [
    'delivery' => ['Livraison', 'truck'],
    'pickup' => ['À emporter', 'cart'],
    'event' => ['Pour un événement', 'sparkle'],
];
const FOOD_OCCASIONS = ['Ftour de Ramadan', 'Mariage', 'Fiançailles', 'Henné', 'Aqiqa (naissance)', 'Anniversaire', 'Repas d’entreprise', 'Fête de l’Aïd', 'Autre'];
const FOOD_STATUS = [
    'pending' => ['Nouvelle', 'warn'], 'accepted' => ['Acceptée', 'info'], 'preparing' => ['En cuisine', 'info'],
    'ready' => ['Prête', 'ok'], 'on_the_way' => ['En livraison', 'info'], 'completed' => ['Terminée', 'ok'],
    'refused' => ['Refusée', 'off'], 'cancelled' => ['Annulée', 'off'],
];
const FOOD_SPICE = ['Doux', 'Légèrement relevé', 'Relevé', 'Très relevé'];
const FOOD_MAX_ITEMS = 500;

/* ---------------------------------------------------------------------
 * Réglages et carte (côté cuisine)
 * ------------------------------------------------------------------- */

function food_settings(PDO $db, int $businessId): array
{
    $query = $db->prepare('SELECT * FROM food_kitchen_settings WHERE business_id = ?');
    $query->execute([$businessId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: [
        'business_id' => $businessId, 'is_open' => 1, 'accepts_delivery' => 1, 'accepts_pickup' => 1, 'accepts_events' => 1,
        'currency' => 'MAD', 'delivery_fee' => '0.00', 'free_delivery_from' => null, 'min_order_amount' => '0.00',
        'prep_minutes' => 45, 'delivery_minutes' => null, 'event_min_notice_hours' => 48, 'event_min_guests' => 10, 'delivery_area' => null,
    ];
}

function food_save_settings(PDO $db, int $businessId, array $input): void
{
    $errors = [];
    $fee = module_money($input, 'delivery_fee', 'Frais de livraison', false, $errors) ?? '0.00';
    $free = module_money($input, 'free_delivery_from', 'Livraison offerte dès', false, $errors);
    $min = module_money($input, 'min_order_amount', 'Commande minimum', false, $errors) ?? '0.00';
    $prep = module_int($input, 'prep_minutes', 'Délai de préparation', 10, 600, true, $errors);
    $notice = module_int($input, 'event_min_notice_hours', 'Délai pour un événement', 0, 720, true, $errors);
    $guests = module_int($input, 'event_min_guests', 'Invités minimum', 1, 2000, true, $errors);
    $area = module_text($input, 'delivery_area', 'Zone de livraison', 255, false, $errors);
    $deliveryMinutes = module_int($input, 'delivery_minutes', 'Temps de livraison', 5, 240, false, $errors);
    $flags = [];
    foreach (['is_open', 'accepts_delivery', 'accepts_pickup', 'accepts_events'] as $flag) $flags[$flag] = ($input[$flag] ?? '') === '1' ? 1 : 0;
    if ($flags['accepts_delivery'] + $flags['accepts_pickup'] + $flags['accepts_events'] === 0) $errors[] = 'Gardez au moins une façon de commander.';
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    $db->prepare('INSERT INTO food_kitchen_settings (business_id, is_open, accepts_delivery, accepts_pickup, accepts_events,
            delivery_fee, free_delivery_from, min_order_amount, prep_minutes, event_min_notice_hours, event_min_guests, delivery_area)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE is_open = VALUES(is_open), accepts_delivery = VALUES(accepts_delivery),
            accepts_pickup = VALUES(accepts_pickup), accepts_events = VALUES(accepts_events), delivery_fee = VALUES(delivery_fee),
            free_delivery_from = VALUES(free_delivery_from), min_order_amount = VALUES(min_order_amount),
            prep_minutes = VALUES(prep_minutes), event_min_notice_hours = VALUES(event_min_notice_hours),
            event_min_guests = VALUES(event_min_guests), delivery_area = VALUES(delivery_area)')
        ->execute([$businessId, $flags['is_open'], $flags['accepts_delivery'], $flags['accepts_pickup'], $flags['accepts_events'],
            $fee, $free, $min, $prep, $notice, $guests, $area === '' ? null : $area]);
    try {
        $db->prepare('UPDATE food_kitchen_settings SET delivery_minutes = ? WHERE business_id = ?')->execute([$deliveryMinutes, $businessId]);
    } catch (PDOException) {
        // Base sans cette colonne : les réglages sont enregistrés sans elle.
    }
}

function food_add_dish(PDO $db, int $businessId, array $input, ?int $editId = null): int
{
    $errors = [];
    $name = module_text($input, 'name', 'Nom du plat', 120, true, $errors);
    $description = module_text($input, 'description', 'Description', 500, false, $errors);
    $category = module_choice($input, 'category', array_keys(FOOD_CATEGORIES), '');
    if ($category === '') $errors[] = 'Choisissez une catégorie.';
    $region = module_text($input, 'region', 'Région', 60, false, $errors);
    $price = module_money($input, 'price', 'Prix', true, $errors);
    if ($price !== null && module_cents($price) <= 0) $errors[] = 'Le prix doit être supérieur à zéro.';
    $serves = module_int($input, 'serves', 'Personnes', 1, 100, false, $errors) ?? 1;
    $notice = module_int($input, 'min_notice_hours', 'Délai de commande', 0, 168, false, $errors) ?? 0;
    $spice = module_int($input, 'spice_level', 'Épices', 0, 3, false, $errors) ?? 0;
    $vegetarian = ($input['is_vegetarian'] ?? '') === '1' ? 1 : 0;
    $composition = food_read_composition($input, $errors);
    $day = module_int($input, 'day_of_week', 'Plat du jour', 1, 7, false, $errors);
    $formula = ($input['is_formula'] ?? '') === '1' ? 1 : 0;
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    $exists = $db->prepare('SELECT 1 FROM food_dishes WHERE business_id = ? AND name = ? AND id <> ?');
    $exists->execute([$businessId, $name, $editId ?? 0]);
    if ($exists->fetchColumn()) throw new ModuleException("« {$name} » est déjà sur votre carte.");

    if ($editId !== null) return module_update_row($db, 'food_dishes', $businessId, $editId, ['name' => $name, 'description' => $description ?: null, 'category' => $category,
        'region' => $region ?: null, 'price' => $price, 'serves' => $serves, 'min_notice_hours' => $notice, 'is_vegetarian' => $vegetarian, 'spice_level' => $spice,
        'day_of_week' => $day, 'is_formula' => $formula] + $composition);
    $db->prepare('INSERT INTO food_dishes (public_id, business_id, name, description, category, region, price, serves,
            min_notice_hours, is_vegetarian, spice_level, ingredients, allergens, health_flags) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([module_uuid(), $businessId, $name, $description === '' ? null : $description, $category,
            $region === '' ? null : $region, $price, $serves, $notice, $vegetarian, $spice,
            $composition['ingredients'], $composition['allergens'], $composition['health_flags']]);
    $id = (int)$db->lastInsertId();
    if ($day !== null || $formula === 1) {
        try {
            $db->prepare('UPDATE food_dishes SET day_of_week = ?, is_formula = ? WHERE id = ?')->execute([$day, $formula, $id]);
        } catch (PDOException) {
            // Base sans ces colonnes : le plat est enregistré sans elles.
        }
    }
    return $id;
}

/** Importe des classiques du catalogue partagé. Renvoie le nombre de plats ajoutés. */
function food_import_catalog(PDO $db, int $businessId, array $slugs): int
{
    $slugs = array_values(array_unique(array_filter($slugs, static fn($s) => is_string($s) && preg_match('/\A[a-z0-9-]{1,60}\z/D', $s) === 1)));
    if ($slugs === []) throw new ModuleException('Cochez au moins un plat à ajouter.');
    $placeholders = implode(',', array_fill(0, count($slugs), '?'));
    $catalog = $db->prepare("SELECT * FROM food_dish_catalog WHERE slug IN ({$placeholders})");
    $catalog->execute($slugs);
    $insert = $db->prepare('INSERT IGNORE INTO food_dishes (public_id, business_id, name, description, category, region, price, serves,
            min_notice_hours, is_vegetarian, spice_level, ingredients, allergens, health_flags, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $added = 0;
    foreach ($catalog->fetchAll(PDO::FETCH_ASSOC) as $dish) {
        $insert->execute([module_uuid(), $businessId, $dish['name'], $dish['description'], $dish['category'], $dish['region'],
            $dish['suggested_price'], $dish['serves'], $dish['min_notice_hours'], $dish['is_vegetarian'], $dish['spice_level'],
            $dish['ingredients'], $dish['allergens'], $dish['health_flags'], (int)$dish['id']]);
        $added += $insert->rowCount();
    }
    return $added;
}

function food_update_dish(PDO $db, int $businessId, int $dishId, array $input): string
{
    $check = $db->prepare('SELECT is_available FROM food_dishes WHERE id = ? AND business_id = ?');
    $check->execute([$dishId, $businessId]);
    $current = $check->fetchColumn();
    if ($current === false) throw new ModuleException('Plat introuvable.', 404);
    if (isset($input['price'])) {
        $errors = [];
        $price = module_money($input, 'price', 'Prix', true, $errors);
        if ($price !== null && module_cents($price) <= 0) $errors[] = 'Le prix doit être supérieur à zéro.';
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));
        $db->prepare('UPDATE food_dishes SET price = ? WHERE id = ?')->execute([$price, $dishId]);
        return 'Prix mis à jour.';
    }
    $db->prepare('UPDATE food_dishes SET is_available = 1 - is_available WHERE id = ?')->execute([$dishId]);
    return (int)$current === 1 ? 'Plat marqué « épuisé » : les clients ne peuvent plus le commander.' : 'Plat de nouveau disponible.';
}

/** La cuisine corrige les ingrédients, les allergènes et les repères santé d'un plat. */
function food_update_composition(PDO $db, int $businessId, int $dishId, array $input): void
{
    $check = $db->prepare('SELECT 1 FROM food_dishes WHERE id = ? AND business_id = ?');
    $check->execute([$dishId, $businessId]);
    if (!$check->fetchColumn()) throw new ModuleException('Plat introuvable.', 404);
    $errors = [];
    $c = food_read_composition($input, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $db->prepare('UPDATE food_dishes SET ingredients = ?, allergens = ?, health_flags = ? WHERE id = ? AND business_id = ?')
        ->execute([$c['ingredients'], $c['allergens'], $c['health_flags'], $dishId, $businessId]);
}

/** Carte groupée par catégorie, dans l'ordre de FOOD_CATEGORIES. */
function food_menu(PDO $db, int $businessId, bool $onlyAvailable): array
{
    $query = $db->prepare('SELECT * FROM food_dishes WHERE business_id = ?' . ($onlyAvailable ? ' AND is_available = 1' : '')
        . ' ORDER BY sort_order, name');
    $query->execute([$businessId]);
    $menu = array_fill_keys(array_keys(FOOD_CATEGORIES), []);
    $dishes = $query->fetchAll(PDO::FETCH_ASSOC);
    if ($onlyAvailable) $dishes = offers_apply($db, 'food_dish', $dishes, 'price');
    if ($onlyAvailable) $dishes = module_popular_mark($db, $dishes, "SELECT i.dish_id FROM food_order_items i JOIN food_orders o ON o.id = i.order_id
        WHERE o.business_id = ? AND o.status = 'completed' AND i.dish_id IS NOT NULL GROUP BY i.dish_id", $businessId);
    foreach ($dishes as $dish) $menu[$dish['category']][] = $dish;
    return array_filter($menu);
}

/** La carte est présentée en trois côtés : plats salés, plats sucrés, boissons. */
const FOOD_TASTES = ['savory' => 'Plats salés', 'sweet' => 'Plats sucrés', 'drink' => 'Boissons'];

/** savory | sweet | drink : les pâtisseries et les plateaux de pâtisseries ou de thé sont sucrés. */
function food_taste(array $dish): string
{
    $category = (string)($dish['category'] ?? '');
    if ($category === 'drink') return 'drink';
    if ($category === 'pastry') return 'sweet';
    if ($category === 'platter' && preg_match('/p[âa]tisser|buffet th[ée]|\bth[ée]\b|fruits de f[êe]te/iu', (string)($dish['name'] ?? ''))) return 'sweet';
    return 'savory';
}

/** La carte rangée par côté, puis par catégorie : [côté => [catégorie => plats]]. */
function food_menu_by_taste(array $menu): array
{
    $sides = array_fill_keys(array_keys(FOOD_TASTES), []);
    $formulas = [];
    foreach ($menu as $category => $dishes) foreach ($dishes as $dish) {
        if ((int)($dish['is_formula'] ?? 0) === 1) { $formulas[] = $dish; continue; }
        $sides[food_taste($dish)][$category][] = $dish;
    }
    if ($formulas !== []) $sides['savory'] = ['formula' => $formulas] + $sides['savory'];
    return array_filter($sides);
}

/** Jours du plat du jour (1 = lundi … 7 = dimanche). */
const FOOD_DAYS = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];

/** Badge « Plat du jour » si le plat est celui d'aujourd'hui, sinon le jour où il est servi. */
function food_day_badge(array $dish, string $timeZone = 'Africa/Casablanca'): string
{
    $day = (int)($dish['day_of_week'] ?? 0);
    if (!isset(FOOD_DAYS[$day])) return '';
    $today = (int)(new DateTimeImmutable('now', new DateTimeZone($timeZone ?: 'Africa/Casablanca')))->format('N');
    return $day === $today
        ? '<span class="module-day-badge is-today">' . module_icon('star') . 'Plat du jour</span>'
        : '<span class="module-day-badge">' . module_icon('calendar') . 'Plat du ' . FOOD_DAYS[$day] . '</span>';
}

/** Classiques du catalogue qui ne sont pas encore sur la carte. */
function food_catalog_missing(PDO $db, int $businessId): array
{
    $query = $db->prepare('SELECT c.* FROM food_dish_catalog c
        WHERE NOT EXISTS (SELECT 1 FROM food_dishes d WHERE d.business_id = ? AND d.name = c.name) ORDER BY c.id');
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------------------------------------------------------------------
 * Côté client
 * ------------------------------------------------------------------- */

/** Cuisines ouvertes et approuvées, avec quelques plats phares. */
/**
 * Listes de la page de commande : ?type=traiteur ne montre que les traiteurs (fêtes, mariages,
 * réceptions), ?type=patisserie que les pâtisseries ; sans type, les cuisines et les pâtisseries.
 * [types d'entreprises, titre, sous-titre, icône]
 */
const FOOD_LISTS = [
    '' => [['moroccan_kitchen', 'pastry_orders'], 'Cuisine marocaine',
        'Tajines, couscous du vendredi, pastilla, pâtisseries… préparés près de chez vous.', 'tajine'],
    'traiteur' => [['wedding_caterer'], 'Traiteur et réceptions',
        'Mariages, fiançailles, aqiqa, anniversaires : buffets, méchoui, pastilla et service pour tous vos invités.', 'utensils'],
    'patisserie' => [['pastry_orders'], 'Pâtisserie marocaine',
        'Cornes de gazelle, ghriba, fekkas, chebakia et plateaux sur commande.', 'sparkle'],
];

/** Liste à laquelle appartient un type d'entreprise (pour le lien « retour »). */
function food_list_of(string $typeKey): string
{
    return $typeKey === 'wedding_caterer' ? 'traiteur' : '';
}

function food_kitchens(PDO $db, string $city = '', array $types = []): array
{
    $sql = "SELECT b.id, b.public_id, b.display_name, b.city, t.name AS type_name, COUNT(d.id) AS dishes, MIN(d.price) AS from_price,
            SUBSTRING_INDEX(GROUP_CONCAT(d.name ORDER BY d.sort_order SEPARATOR '|'), '|', 3) AS highlights,
            COALESCE(s.is_open, 1) AS is_open, COALESCE(s.currency, 'MAD') AS currency
        FROM businesses b
        INNER JOIN business_types t ON t.id = b.business_type_id
        INNER JOIN food_dishes d ON d.business_id = b.id AND d.is_available = 1
        LEFT JOIN food_kitchen_settings s ON s.business_id = b.id
        WHERE b.verification_status = 'approved' AND b.operational_status = 'active'";
    $params = [];
    if ($city !== '') { $sql .= ' AND b.city LIKE ?'; $params[] = '%' . addcslashes($city, '%_\\') . '%'; }
    if ($types !== []) { $sql .= ' AND t.type_key IN (' . implode(',', array_fill(0, count($types), '?')) . ')'; array_push($params, ...array_values($types)); }
    $sql .= ' GROUP BY b.id ORDER BY is_open DESC, b.display_name LIMIT 100';
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Photo de couverture d'une cuisine : la photo du premier plat de sa carte qui en a une. */
function food_kitchen_photo(string $highlights, ?string $businessId = null): ?string
{
    if (($sent = business_media_cover($businessId)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $cover = $businessId !== null ? (FOOD_KITCHEN_COVERS[$businessId] ?? null) : null;
    if ($cover !== null && is_file(__DIR__ . '/../../assets/food/photos/' . $cover . '.webp')) return 'assets/food/photos/' . $cover . '.webp';
    foreach (explode('|', $highlights) as $name) if (($photo = food_dish_photo($name)) !== null) return $photo;
    return null;
}

/** Façons de commander proposées par la cuisine. */
function food_modes(array $settings): array
{
    return array_filter(FOOD_FULFILLMENT, static fn($k) => (int)$settings['accepts_' . ($k === 'event' ? 'events' : $k)] === 1, ARRAY_FILTER_USE_KEY);
}

/**
 * Passe une commande. $input['qty'] = [public_id du plat => quantité].
 * Renvoie le public_id de la commande.
 */
function food_place_order(PDO $db, int $userId, array $business, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($userId, $business, $input): string {
        $settings = food_settings($db, $business['id']);
        if ((int)$settings['is_open'] !== 1) throw new ModuleException('Cette cuisine ne prend pas de commandes pour le moment.');

        $errors = [];
        $modes = food_modes($settings);
        $mode = module_choice($input, 'fulfillment', array_keys($modes), '');
        if ($mode === '') $errors[] = 'Choisissez livraison, à emporter ou événement.';
        $when = module_datetime($input, 'requested_for', 'Date et heure', true, $errors);
        $phone = module_text($input, 'contact_phone', 'Téléphone', 30, true, $errors);
        if ($phone !== '' && preg_match('/\A\+?[0-9 ().-]{6,30}\z/D', $phone) !== 1) $errors[] = 'Numéro de téléphone invalide.';
        $address = module_text($input, 'delivery_address', 'Adresse', 255, in_array($mode, ['delivery', 'event'], true), $errors);
        $notes = module_text($input, 'notes', 'Remarques', 500, false, $errors);
        $guests = null;
        $occasion = null;
        if ($mode === 'event') {
            $guests = module_int($input, 'guests', 'Nombre d’invités', 1, 5000, true, $errors);
            if ($guests !== null && $guests < (int)$settings['event_min_guests']) $errors[] = 'Pour un événement, la cuisine demande au moins ' . (int)$settings['event_min_guests'] . ' invités.';
            $occasion = module_choice($input, 'occasion', FOOD_OCCASIONS, 'Autre');
        }

        // Quantités : uniquement des plats de cette cuisine, verrouillés le temps de la commande
        $wanted = [];
        foreach ((array)($input['qty'] ?? []) as $dishPublicId => $qty) {
            if (!is_string($dishPublicId) || !module_is_uuid($dishPublicId) || (!is_string($qty) && !is_int($qty))) continue;
            $qty = filter_var($qty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => FOOD_MAX_ITEMS]]);
            if ($qty === false) { $errors[] = 'Quantité invalide.'; continue; }
            if ($qty > 0) $wanted[strtolower($dishPublicId)] = $qty;
        }
        if ($wanted === []) $errors[] = 'Votre panier est vide : choisissez au moins un plat.';
        if (array_sum($wanted) > FOOD_MAX_ITEMS) $errors[] = 'Commande trop grande : contactez directement la cuisine.';
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));

        $placeholders = implode(',', array_fill(0, count($wanted), '?'));
        $query = $db->prepare("SELECT * FROM food_dishes WHERE business_id = ? AND public_id IN ({$placeholders}) FOR UPDATE");
        $query->execute(array_merge([$business['id']], array_keys($wanted)));
        $dishes = offers_apply($db, 'food_dish', $query->fetchAll(PDO::FETCH_ASSOC), 'price');
        if (count($dishes) !== count($wanted)) throw new ModuleException('Un plat de votre panier n’existe plus. Rechargez la carte.', 409);

        // Délai : le plus long entre la préparation normale, l'événement et chaque plat
        $noticeMinutes = $mode === 'event' ? max((int)$settings['prep_minutes'], 60 * (int)$settings['event_min_notice_hours']) : (int)$settings['prep_minutes'];
        $subtotal = 0;
        $lines = [];
        foreach ($dishes as $dish) {
            if ((int)$dish['is_available'] !== 1) throw new ModuleException('« ' . $dish['name'] . ' » est épuisé. Retirez-le de votre panier.', 409);
            $noticeMinutes = max($noticeMinutes, 60 * (int)$dish['min_notice_hours']);
            $qty = $wanted[$dish['public_id']];
            $line = $qty * module_cents($dish['price']);
            $subtotal += $line;
            $lines[] = [$dish['id'], $dish['name'], $dish['price'], $qty, module_from_cents($line)];
        }
        $whenUtc = module_local_to_utc($when, (string)$business['time_zone']);
        $earliest = gmdate('Y-m-d H:i:s', time() + 60 * $noticeMinutes);
        if ($whenUtc < $earliest) {
            throw new ModuleException('Trop tôt pour cette commande : au plus tôt le '
                . module_format_datetime($earliest, (string)$business['time_zone']) . ' (certains plats demandent du temps).');
        }
        if ($subtotal < module_cents($settings['min_order_amount'])) {
            throw new ModuleException('Commande minimum : ' . module_format_money((string)$settings['min_order_amount'], (string)$settings['currency']) . '.');
        }
        $fee = $mode === 'delivery' ? module_cents($settings['delivery_fee']) : 0;
        if ($settings['free_delivery_from'] !== null && $subtotal >= module_cents($settings['free_delivery_from'])) $fee = 0;

        $publicId = module_uuid();
        $db->prepare('INSERT INTO food_orders (public_id, business_id, client_user_id, fulfillment, requested_for, guests, occasion,
                delivery_address, contact_phone, notes, subtotal, delivery_fee, total, currency)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$publicId, $business['id'], $userId, $mode, $whenUtc, $guests, $occasion, $address === '' ? null : $address,
                $phone, $notes === '' ? null : $notes, module_from_cents($subtotal), module_from_cents($fee),
                module_from_cents($subtotal + $fee), $settings['currency']]);
        $orderId = (int)$db->lastInsertId();
        $item = $db->prepare('INSERT INTO food_order_items (order_id, dish_id, dish_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($lines as $line) $item->execute(array_merge([$orderId], $line));

        module_notify($db, $business['owner_user_id'], $business['id'], 'new_reservation_request', 'Nouvelle commande',
            array_sum($wanted) . ' plat(s) · ' . FOOD_FULFILLMENT[$mode][0], 'modules/38-moroccan-food/orders.php?business=' . $business['public_id']);
        return $publicId;
    });
}

/** Lignes des commandes données, groupées par commande. */
function food_items_for(PDO $db, array $orderIds): array
{
    if ($orderIds === []) return [];
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $query = $db->prepare("SELECT order_id, dish_name, quantity, line_total FROM food_order_items WHERE order_id IN ({$placeholders}) ORDER BY id");
    $query->execute(array_values($orderIds));
    $items = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $items[(int)$row['order_id']][] = $row;
    return $items;
}

function food_client_orders(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT o.*, b.display_name, b.time_zone FROM food_orders o INNER JOIN businesses b ON b.id = o.business_id
        WHERE o.client_user_id = ? ORDER BY o.created_at DESC LIMIT 100');
    $query->execute([$userId]);
    $orders = $query->fetchAll(PDO::FETCH_ASSOC);
    $items = food_items_for($db, array_map(static fn($o) => (int)$o['id'], $orders));
    foreach ($orders as &$order) $order['items'] = $items[(int)$order['id']] ?? [];
    return $orders;
}

/** Le client peut annuler tant que la cuisine n'a pas accepté. */
function food_client_cancel(PDO $db, int $userId, string $orderPublicId): void
{
    $query = $db->prepare("UPDATE food_orders SET status = 'cancelled', status_changed_at = UTC_TIMESTAMP()
        WHERE public_id = ? AND client_user_id = ? AND status = 'pending'");
    $query->execute([strtolower($orderPublicId), $userId]);
    if ($query->rowCount() === 0) throw new ModuleException('Cette commande est déjà en préparation : appelez la cuisine pour la modifier.');
}

/* ---------------------------------------------------------------------
 * Tableau de suivi (côté cuisine)
 * ------------------------------------------------------------------- */

const FOOD_BOARD = [
    'new' => ['Nouvelles', ['pending'], 1],
    'kitchen' => ['En cuisine', ['accepted', 'preparing'], 0],
    'out' => ['Prêtes et en route', ['ready', 'on_the_way'], 2],
    'done' => ['Terminées aujourd’hui', ['completed'], 3],
];

function food_board(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT o.*, u.first_name, u.last_name FROM food_orders o INNER JOIN users u ON u.id = o.client_user_id
        WHERE o.business_id = ? AND (o.status IN ('pending','accepted','preparing','ready','on_the_way')
            OR (o.status = 'completed' AND o.status_changed_at >= UTC_TIMESTAMP() - INTERVAL 1 DAY))
        ORDER BY o.requested_for");
    $query->execute([$businessId]);
    $orders = $query->fetchAll(PDO::FETCH_ASSOC);
    $items = food_items_for($db, array_map(static fn($o) => (int)$o['id'], $orders));
    $board = array_fill_keys(array_keys(FOOD_BOARD), []);
    foreach ($orders as $order) {
        $order['items'] = $items[(int)$order['id']] ?? [];
        foreach (FOOD_BOARD as $key => [, $statuses]) if (in_array($order['status'], $statuses, true)) $board[$key][] = $order;
    }
    return $board;
}

/** Étape suivante d'une commande, selon son mode. */
function food_next_status(string $status, string $mode): ?string
{
    return match ($status) {
        'accepted' => 'preparing',
        'preparing' => 'ready',
        'ready' => $mode === 'pickup' ? 'completed' : 'on_the_way',
        'on_the_way' => 'completed',
        default => null,
    };
}

function food_next_label(string $status, string $mode): string
{
    return match (food_next_status($status, $mode)) {
        'preparing' => 'Lancer la préparation',
        'ready' => 'Marquer prête',
        'on_the_way' => $mode === 'event' ? 'Partie vers l’événement' : 'Partie en livraison',
        'completed' => $mode === 'pickup' ? 'Récupérée par le client' : 'Livrée',
        default => '',
    };
}

function food_kitchen_update(PDO $db, int $businessId, int $orderId, string $action, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($businessId, $orderId, $action, $input): string {
        $query = $db->prepare('SELECT * FROM food_orders WHERE id = ? AND business_id = ? FOR UPDATE');
        $query->execute([$orderId, $businessId]);
        $order = $query->fetch(PDO::FETCH_ASSOC);
        if (!$order) throw new ModuleException('Commande introuvable.', 404);
        $errors = [];
        $note = module_text($input, 'kitchen_note', 'Message', 500, false, $errors);
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));

        if ($action === 'accept' || $action === 'refuse') {
            if ($order['status'] !== 'pending') throw new ModuleException('Cette commande a déjà été traitée.', 409);
            $status = $action === 'accept' ? 'accepted' : 'refused';
        } elseif ($action === 'next') {
            $status = food_next_status((string)$order['status'], (string)$order['fulfillment']);
            if ($status === null) throw new ModuleException('Cette commande ne peut plus avancer.', 409);
        } else {
            throw new ModuleException('Action inconnue.');
        }
        $db->prepare('UPDATE food_orders SET status = ?, kitchen_note = COALESCE(?, kitchen_note), status_changed_at = UTC_TIMESTAMP() WHERE id = ?')
            ->execute([$status, $note === '' ? null : $note, $orderId]);

        $client = (int)$order['client_user_id'];
        if ($status === 'accepted') module_notify($db, $client, $businessId, 'reservation_confirmed', 'Commande acceptée', $note ?: 'La cuisine prépare votre commande.', 'modules/38-moroccan-food/mine.php');
        if ($status === 'refused') module_notify($db, $client, $businessId, 'reservation_refused', 'Commande refusée', $note ?: 'La cuisine ne peut pas honorer cette commande.', 'modules/38-moroccan-food/mine.php');
        if ($status === 'on_the_way') module_notify($db, $client, $businessId, 'reservation_confirmed', 'Votre commande est en route', 'Préparez la table !', 'modules/38-moroccan-food/mine.php');
        return FOOD_STATUS[$status][0] . ' : c’est noté.';
    });
}

function food_steps_html(string $status, string $mode): string
{
    if (in_array($status, ['refused', 'cancelled'], true)) return '';
    $steps = ['pending' => 'Envoyée', 'accepted' => 'Acceptée', 'preparing' => 'En cuisine', 'ready' => 'Prête'];
    if ($mode !== 'pickup') $steps['on_the_way'] = 'En route';
    $steps['completed'] = $mode === 'pickup' ? 'Récupérée' : 'Livrée';
    $keys = array_keys($steps);
    $position = array_search($status, $keys, true);
    $html = '<ol class="module-steps" aria-label="Avancement">';
    foreach ($keys as $index => $key) {
        $state = $status === 'completed' || $index < $position ? 'is-done' : ($index === $position ? 'is-current' : '');
        $html .= '<li class="' . $state . '"' . ($state === 'is-current' ? ' aria-current="step"' : '') . '><span>' . module_h($steps[$key]) . '</span></li>';
    }
    return $html . '</ol>';
}

function food_badges(array $dish): string
{
    $html = '';
    if ((int)$dish['is_vegetarian'] === 1) $html .= '<li>' . module_icon('leaf') . 'Végétarien</li>';
    if ((int)$dish['spice_level'] > 0) $html .= '<li>' . module_icon('flame') . module_h(FOOD_SPICE[(int)$dish['spice_level']]) . '</li>';
    if ((int)$dish['serves'] > 1) $html .= '<li>' . module_icon('users') . (int)$dish['serves'] . ' pers.</li>';
    if ((int)$dish['min_notice_hours'] > 0) $html .= '<li>' . module_icon('clock') . 'À commander ' . (int)$dish['min_notice_hours'] . ' h avant</li>';
    if (!empty($dish['region'])) $html .= '<li>' . module_icon('location') . module_h($dish['region']) . '</li>';
    return $html === '' ? '' : '<ul class="module-specs">' . $html . '</ul>';
}
