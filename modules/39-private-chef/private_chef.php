<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/business_media.php';

/**
 * Module 39 — Chef à domicile : fonctions métier.
 *
 *  - Le chef décrit son profil, ses menus (prix par invité) et bloque ses jours de repos.
 *  - Le client choisit un menu, une date, le nombre d'invités et l'occasion
 *    (dîner, anniversaire, ftour, henné, aqiqa…).
 *  - Le chef confirme ou refuse ; après le repas, il marque la prestation terminée.
 *
 * Un chef ne peut pas avoir plus de prestations par jour que sa limite
 * (max_events_per_day) : vérifié dans une transaction, profil verrouillé.
 */

const CHEF_CUISINES = ['moroccan' => 'Marocaine', 'mediterranean' => 'Méditerranéenne', 'french' => 'Française', 'fusion' => 'Fusion', 'vegetarian' => 'Végétarienne', 'pastry' => 'Pâtisserie', 'other' => 'Autre'];
const CHEF_OCCASIONS = ['dinner' => 'Dîner entre amis', 'birthday' => 'Anniversaire', 'ftour' => 'Ftour de Ramadan', 'wedding' => 'Mariage', 'henna' => 'Henné', 'aqiqa' => 'Aqiqa (naissance)', 'corporate' => 'Repas d’entreprise', 'other' => 'Autre'];
const CHEF_STATUS = ['pending' => ['En attente', 'warn'], 'confirmed' => ['Confirmée', 'ok'], 'refused' => ['Refusée', 'off'], 'cancelled' => ['Annulée', 'off'], 'completed' => ['Terminée', 'ok']];

/* ---------------------------------------------------------------------
 * Profil, menus et jours bloqués (côté chef)
 * ------------------------------------------------------------------- */

function chef_profile(PDO $db, int $businessId, bool $lock = false): array
{
    $query = $db->prepare('SELECT * FROM chef_profiles WHERE business_id = ?' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$businessId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: [
        'business_id' => $businessId, 'headline' => null, 'bio' => null, 'specialties' => null, 'cities_served' => null, 'extras' => null, 'diets' => null, 'tasting' => null,
        'min_guests' => 2, 'max_guests' => 30, 'travel_fee' => '0.00', 'currency' => 'MAD',
        'min_notice_days' => 3, 'max_events_per_day' => 1, 'is_accepting' => 1,
    ];
}

function chef_save_profile(PDO $db, int $businessId, array $input): void
{
    $errors = [];
    $headline = module_text($input, 'headline', 'Accroche', 160, false, $errors);
    $bio = module_text($input, 'bio', 'Présentation', 2000, false, $errors);
    $specialties = module_text($input, 'specialties', 'Spécialités', 255, false, $errors);
    $cities = module_text($input, 'cities_served', 'Villes', 255, false, $errors);
    $extras = module_text($input, 'extras', 'Options', 1500, false, $errors);
    if (count(chef_extras($extras)) > 12) $errors[] = 'Indiquez 12 options au maximum.';
    $min = module_int($input, 'min_guests', 'Invités minimum', 1, 1000, true, $errors);
    $max = module_int($input, 'max_guests', 'Invités maximum', 1, 1000, true, $errors);
    if ($min !== null && $max !== null && $max < $min) $errors[] = 'Le maximum d’invités doit être supérieur ou égal au minimum.';
    $fee = module_money($input, 'travel_fee', 'Frais de déplacement', false, $errors) ?? '0.00';
    $notice = module_int($input, 'min_notice_days', 'Délai de réservation', 0, 60, true, $errors);
    $perDay = module_int($input, 'max_events_per_day', 'Prestations par jour', 1, 5, true, $errors);
    $accepting = ($input['is_accepting'] ?? '') === '1' ? 1 : 0;
    $diets = module_text($input, 'diets', 'Régimes', 255, false, $errors);
    $tasting = module_text($input, 'tasting', 'Dégustation', 255, false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    $db->prepare('INSERT INTO chef_profiles (business_id, headline, bio, specialties, cities_served, min_guests, max_guests,
            travel_fee, min_notice_days, max_events_per_day, is_accepting, extras) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), specialties = VALUES(specialties),
            cities_served = VALUES(cities_served), min_guests = VALUES(min_guests), max_guests = VALUES(max_guests),
            travel_fee = VALUES(travel_fee), min_notice_days = VALUES(min_notice_days),
            max_events_per_day = VALUES(max_events_per_day), is_accepting = VALUES(is_accepting), extras = VALUES(extras)')
        ->execute([$businessId, $headline ?: null, $bio ?: null, $specialties ?: null, $cities ?: null, $min, $max, $fee,
            $notice, $perDay, $accepting, $extras ?: null]);
    try {
        $db->prepare('UPDATE chef_profiles SET diets = ?, tasting = ? WHERE business_id = ?')->execute([$diets ?: null, $tasting ?: null, $businessId]);
    } catch (PDOException) {
        // Base sans ces colonnes : le profil est enregistré sans elles.
    }
}

/** Options du chef : [[nom, prix ou ''], …]. « Serveur — 300 MAD » donne ['Serveur', '300 MAD']. */
function chef_extras(?string $extras): array
{
    $out = [];
    foreach (preg_split('/\R/u', (string)$extras) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $out[] = preg_match('/^(.+?)\s*[—–-]\s*([0-9][0-9 .,]*\s*(?:MAD|DH|dirhams?)?.*)$/u', $line, $m) ? [$m[1], $m[2]] : [$line, ''];
    }
    return $out;
}

function chef_add_menu(PDO $db, int $businessId, array $input, ?int $editId = null): int
{
    $errors = [];
    $title = module_text($input, 'title', 'Nom du menu', 120, true, $errors);
    $cuisine = module_choice($input, 'cuisine', array_keys(CHEF_CUISINES), 'moroccan');
    $description = module_text($input, 'description', 'Description', 500, false, $errors);
    $courses = module_text($input, 'courses', 'Plats', 3000, true, $errors);
    $courseLines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $courses) ?: [])));
    if ($courses !== '' && count($courseLines) > 15) $errors[] = 'Un menu peut contenir 15 plats au maximum.';
    $price = module_money($input, 'price_per_guest', 'Prix par invité', true, $errors);
    if ($price !== null && module_cents($price) <= 0) $errors[] = 'Le prix doit être supérieur à zéro.';
    $min = module_int($input, 'min_guests', 'Invités minimum', 1, 1000, false, $errors) ?? 2;
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    if ($editId !== null) return module_update_row($db, 'chef_menus', $businessId, $editId, ['title' => $title, 'cuisine' => $cuisine, 'description' => $description ?: null,
        'courses' => implode("\n", $courseLines), 'price_per_guest' => $price, 'min_guests' => $min, 'includes_groceries' => ($input['includes_groceries'] ?? '') === '1' ? 1 : 0,
        'includes_service' => ($input['includes_service'] ?? '') === '1' ? 1 : 0, 'includes_cleanup' => ($input['includes_cleanup'] ?? '') === '1' ? 1 : 0]);
    $db->prepare('INSERT INTO chef_menus (public_id, business_id, title, cuisine, description, courses, price_per_guest, min_guests,
            includes_groceries, includes_service, includes_cleanup) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([module_uuid(), $businessId, $title, $cuisine, $description ?: null, implode("\n", $courseLines), $price, $min,
            ($input['includes_groceries'] ?? '') === '1' ? 1 : 0, ($input['includes_service'] ?? '') === '1' ? 1 : 0,
            ($input['includes_cleanup'] ?? '') === '1' ? 1 : 0]);
    return (int)$db->lastInsertId();
}

function chef_toggle_menu(PDO $db, int $businessId, int $menuId): bool
{
    $query = $db->prepare('UPDATE chef_menus SET is_active = 1 - is_active WHERE id = ? AND business_id = ?');
    $query->execute([$menuId, $businessId]);
    if ($query->rowCount() === 0) throw new ModuleException('Menu introuvable.', 404);
    $state = $db->prepare('SELECT is_active FROM chef_menus WHERE id = ?');
    $state->execute([$menuId]);
    return (int)$state->fetchColumn() === 1;
}

function chef_menus(PDO $db, int $businessId, bool $onlyActive): array
{
    $query = $db->prepare('SELECT * FROM chef_menus WHERE business_id = ?' . ($onlyActive ? ' AND is_active = 1' : '') . ' ORDER BY is_active DESC, price_per_guest');
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function chef_block_day(PDO $db, int $businessId, array $input): void
{
    $errors = [];
    $day = module_datetime($input, 'day', 'Date', true, $errors);
    $reason = module_text($input, 'reason', 'Motif', 120, false, $errors);
    if ($day !== null && substr($day, 0, 10) < gmdate('Y-m-d')) $errors[] = 'Choisissez une date à venir.';
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $db->prepare('INSERT INTO chef_unavailable_days (business_id, day, reason) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE reason = VALUES(reason)')
        ->execute([$businessId, substr($day, 0, 10), $reason ?: null]);
}

function chef_unblock_day(PDO $db, int $businessId, string $day): void
{
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $day) !== 1) throw new ModuleException('Date invalide.');
    $db->prepare('DELETE FROM chef_unavailable_days WHERE business_id = ? AND day = ?')->execute([$businessId, $day]);
}

function chef_blocked_days(PDO $db, int $businessId): array
{
    $query = $db->prepare('SELECT day, reason FROM chef_unavailable_days WHERE business_id = ? AND day >= CURRENT_DATE() ORDER BY day LIMIT 60');
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------------------------------------------------------------------
 * Côté client
 * ------------------------------------------------------------------- */

function chef_directory(PDO $db, string $city = ''): array
{
    $sql = "SELECT b.id, b.public_id, b.display_name, b.city, p.headline, p.specialties, p.cities_served,
            COALESCE(p.is_accepting, 1) AS is_accepting, COALESCE(p.currency, 'MAD') AS currency,
            COUNT(m.id) AS menus, MIN(m.price_per_guest) AS from_price, SUBSTRING_INDEX(GROUP_CONCAT(m.title ORDER BY m.price_per_guest SEPARATOR '|'), '|', 1) AS first_menu
        FROM businesses b
        INNER JOIN chef_menus m ON m.business_id = b.id AND m.is_active = 1
        LEFT JOIN chef_profiles p ON p.business_id = b.id
        WHERE b.verification_status = 'approved' AND b.operational_status = 'active'";
    $params = [];
    if ($city !== '') {
        $sql .= ' AND (b.city LIKE ? OR p.cities_served LIKE ?)';
        $like = '%' . addcslashes($city, '%_\\') . '%';
        array_push($params, $like, $like);
    }
    $sql .= ' GROUP BY b.id ORDER BY is_accepting DESC, b.display_name LIMIT 100';
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Vraies photos du chef à domicile (assets/chef/photos), choisies d'après le nom du menu :
 * ftour, fête (mariage, henné, aqiqa) ou dîner. Sans mot reconnu : la photo du service à table.
 */
const CHEF_PHOTOS = [
    'ftour' => ['assets/chef/photos/ftour-2.webp', '/ftour|ramadan|shour|s[ée]hour/iu'],
    'fete' => ['assets/chef/photos/fete.webp', '/mariage|henn[ée]|aqiqa|f[êe]te|r[ée]ception|buffet|fian[çc]ailles/iu'],
    'diner' => ['assets/chef/photos/diner.webp', '/d[îi]ner|d[ée]jeuner|anniversaire|entreprise|amis/iu'],
];
const CHEF_PHOTO_DEFAULT = 'assets/chef/photos/service.webp';

/** Photos propres à un chef (clé : public_id) : sa photo de carte et celle de chaque menu, d'après son nom. */
const CHEF_BUSINESS_PHOTOS = [
    'eeeeeeee-0032-4eee-8eee-eeeeeeeeeeee' => [ // Chef Yassir, Tanger : cuisine gastronomique moderne
        'cover' => 'assets/chef/photos/tanger-chef.webp',
        'menus' => [
            ['assets/chef/dishes/boeuf-wellington.webp', '/grande table/iu'],
            ['assets/chef/dishes/filet-boeuf-champignons.webp', '/gastronomique/iu'],
            ['assets/chef/dishes/brochettes-kefta-trois-sauces.webp', '/partager/iu'],
        ],
    ],
    'dddddddd-0007-4ddd-8ddd-dddddddddddd' => [ // Chef Amine, Casablanca : cuisine marocaine traditionnelle
        'cover' => 'assets/chef/photos/chef-amine.webp',
        'menus' => [
            ['assets/chef/photos/amine-diner-fassi.webp', '/d[îi]ner fassi/iu'],
            ['assets/chef/photos/amine-aqiqa.webp', '/aqiqa/iu'],
            ['assets/chef/photos/tanger-bissara.webp', '/bissara/iu'],
            ['assets/chef/photos/tanger-poisson.webp', '/poisson/iu'],
            ['assets/chef/photos/tanger-kefta.webp', '/kefta/iu'],
            ['assets/chef/photos/tanger-salade.webp', '/salade/iu'],
            ['assets/chef/photos/tanger-table.webp', '/^d[îi]ner du nord/iu'],
            ['assets/chef/photos/table-aid.webp', '/a[ïi]d/iu'],
            ['assets/chef/dishes/couscous-sept-legumes.webp', '/traditionnelle/iu'],
        ],
    ],
    'eeeeeeee-0054-4eee-8eee-eeeeeeeeeeee' => [ // Cheffe Nadia, Marrakech
        'cover' => 'assets/chef/photos/cheffe-nadia.webp',
        'menus' => [
            ['assets/chef/dishes/linguine-fruits-de-mer.webp', '/partager/iu'],
            ['assets/chef/photos/table-creative.webp', '/cr[ée]ati/iu'],
            ['assets/chef/photos/nadia-ftour.webp', '/ftour/iu'],
            ['assets/chef/photos/nadia-tajine.webp', '/tajine et tanjia/iu'],
            ['assets/chef/photos/nadia-aqiqa.webp', '/aqiqa/iu'],
            ['assets/chef/photos/nadia-aid-adha.webp', '/a[ïi]d al-adha/iu'],
            ['assets/chef/photos/nadia-fiancailles.webp', '/fian[çc]ailles/iu'],
            ['assets/chef/photos/nadia-anniversaire.webp', '/anniversaire/iu'],
            ['assets/chef/photos/nadia-vegetarien.webp', '/v[ée]g[ée]tarien/iu'],
        ],
    ],
    'eeeeeeee-0055-4eee-8eee-eeeeeeeeeeee' => [ // Cheffe Khadija, Rabat
        'cover' => 'assets/chef/photos/cheffe-khadija.webp',
        'menus' => [
            ['assets/chef/photos/table-raffinee.webp', '/raffin/iu'],
            ['assets/chef/photos/khadija-aid-fitr.webp', '/a[ïi]d el-fitr/iu'],
            ['assets/chef/photos/khadija-fiancailles.webp', '/fian[çc]ailles/iu'],
            ['assets/chef/photos/khadija-aqiqa.webp', '/aqiqa/iu'],
            ['assets/chef/photos/khadija-anniversaire-enfants.webp', '/anniversaire/iu'],
            ['assets/chef/photos/khadija-couscous.webp', '/couscous/iu'],
            ['assets/chef/photos/khadija-rfissa.webp', '/rfissa/iu'],
            ['assets/chef/dishes/pastilla-fruits-de-mer.webp', '/pastilla aux fruits de mer/iu'],
        ],
    ],
];

/** Les occasions présentées en photos sur la page des chefs. */
const CHEF_OCCASION_PHOTOS = [
    ['assets/chef/photos/diner-2.webp', 'Dîner à la maison', 'Une belle table pour vos invités, le chef s’occupe de tout.'],
    ['assets/chef/photos/ftour.webp', 'Ftour de Ramadan', 'Harira, msemen, dattes et chebakia, servis à l’heure.'],
    ['assets/chef/photos/fete.webp', 'Mariage, henné, aqiqa', 'Plateaux de pâtisseries et buffet pour vos fêtes.'],
    ['assets/chef/photos/ftour-3.webp', 'Réception', 'Soupes, briouates et feuilletés pour un grand nombre d’invités.'],
];

/* ---------------------------------------------------------------------
 * Plats du chef (photo et composition)
 * ------------------------------------------------------------------- */

/** Photos de plats proposées au chef : fichiers de assets/chef/dishes. @return list<string> */
function chef_dish_photo_options(): array
{
    $files = glob(__DIR__ . '/../../assets/chef/dishes/*.webp') ?: [];
    sort($files);
    return array_map(static fn(string $f): string => 'assets/chef/dishes/' . basename($f), $files);
}

/** @return list<array{id:int,name:string,composition:?string,photo_path:?string,is_active:int}> */
function chef_dishes(PDO $db, int $businessId, bool $onlyActive = true): array
{
    try {
        $q = $db->prepare('SELECT id, name, composition, photo_path, is_active FROM chef_dishes WHERE business_id = ?'
            . ($onlyActive ? ' AND is_active = 1' : '') . ' ORDER BY sort_order, id');
        $q->execute([$businessId]);
        return array_map(static fn(array $dish): array => ['photo_path' => business_media_offer('chef_dish', $dish['id']) ?? $dish['photo_path']] + $dish, $q->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException) {
        return [];
    }
}

function chef_add_dish(PDO $db, int $businessId, array $input, ?int $editId = null): int
{
    $errors = [];
    $name = module_text($input, 'dish_name', 'Nom du plat', 120, true, $errors);
    $composition = module_text($input, 'composition', 'Composition', 500, false, $errors);
    $photo = module_input($input, 'photo_path') ?? '';
    if ($photo !== '' && !in_array($photo, chef_dish_photo_options(), true)) $errors[] = 'Choisissez une photo de la liste.';
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $exists = $db->prepare('SELECT 1 FROM chef_dishes WHERE business_id = ? AND name = ? AND id <> ?');
    $exists->execute([$businessId, $name, $editId ?? 0]);
    if ($exists->fetchColumn()) throw new ModuleException("« {$name} » est déjà dans vos plats.");
    if ($editId !== null) return module_update_row($db, 'chef_dishes', $businessId, $editId, ['name' => $name, 'composition' => $composition ?: null, 'photo_path' => $photo ?: null]);
    $db->prepare('INSERT INTO chef_dishes (business_id, name, composition, photo_path, sort_order)
        SELECT ?, ?, ?, ?, COALESCE(MAX(sort_order), 0) + 1 FROM chef_dishes WHERE business_id = ?')
        ->execute([$businessId, $name, $composition ?: null, $photo ?: null, $businessId]);
    return (int)$db->lastInsertId();
}

function chef_toggle_dish(PDO $db, int $businessId, int $dishId): void
{
    $q = $db->prepare('UPDATE chef_dishes SET is_active = 1 - is_active WHERE id = ? AND business_id = ?');
    $q->execute([$dishId, $businessId]);
    if ($q->rowCount() === 0) throw new ModuleException('Plat introuvable.', 404);
}

/** Le plat du chef cité par une ligne de menu (« Bœuf Wellington » ou « Bœuf Wellington et purée »), ou null. */
function chef_course_dish(string $course, array $dishes): ?array
{
    $line = mb_strtolower(trim($course));
    foreach ($dishes as $dish) {
        $name = mb_strtolower((string)$dish['name']);
        if ($name !== '' && str_starts_with($line, $name)) return $dish;
    }
    return null;
}

/** Photo d'un menu d'après son nom et sa description. */
function chef_menu_photo(string $title, string $description = '', ?string $businessId = null): string
{
    $own = $businessId !== null ? (CHEF_BUSINESS_PHOTOS[$businessId] ?? null) : null;
    if ($own !== null) {
        foreach ($own['menus'] as [$photo, $pattern]) if (preg_match($pattern, $title) && is_file(__DIR__ . '/../../' . $photo)) return $photo;
    }
    foreach (CHEF_PHOTOS as [$photo, $pattern]) if (preg_match($pattern, $title . ' ' . $description)) return $photo;
    return $own['cover'] ?? CHEF_PHOTO_DEFAULT;
}

/**
 * Photo de chaque menu actif de tous les chefs (public_id du menu => chemin, ou null) :
 * une photo ne sert qu'une fois sur tout le site. Les photos propres à un chef passent d'abord,
 * les photos d'occasion vont au premier menu qui les demande, les autres menus restent sans photo.
 */
function chef_menu_photo_map(PDO $db): array
{
    static $map = null;
    if ($map !== null) return $map;
    $rows = $db->query('SELECT m.id, m.public_id, m.title, m.description, b.public_id AS business
        FROM chef_menus m JOIN businesses b ON b.id = m.business_id WHERE m.is_active = 1 ORDER BY m.business_id, m.price_per_guest, m.id')->fetchAll(PDO::FETCH_ASSOC);
    $used = array_values(array_filter(array_map(static fn(array $c): ?string => $c['cover'] ?? null, CHEF_BUSINESS_PHOTOS)));
    $wanted = [];
    $map = [];
    foreach ($rows as $row) {
        if (($sent = business_media_offer('menu', $row['id'])) !== null) { $map[$row['public_id']] = $sent; continue; }
        if (!business_media_uses_library((string)$row['business'])) { $map[$row['public_id']] = null; continue; }
        $photo = chef_menu_photo((string)$row['title'], (string)$row['description'], (string)$row['business']);
        $own = in_array($photo, array_column(CHEF_BUSINESS_PHOTOS[(string)$row['business']]['menus'] ?? [], 0), true);
        $wanted[$row['public_id']] = [$photo, $own];
        $map[$row['public_id']] = null;
    }
    foreach ([true, false] as $pass) {
        foreach ($wanted as $id => [$photo, $own]) {
            if ($own !== $pass || $map[$id] !== null || in_array($photo, $used, true)) continue;
            $map[$id] = $photo;
            $used[] = $photo;
        }
    }
    return $map;
}

/** Réserve un chef. Renvoie le public_id de la réservation. */
function chef_book(PDO $db, int $userId, array $business, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($userId, $business, $input): string {
        // Verrouille le profil : deux clients ne peuvent pas prendre la dernière place du même jour
        $db->prepare('INSERT IGNORE INTO chef_profiles (business_id) VALUES (?)')->execute([$business['id']]);
        $profile = chef_profile($db, $business['id'], true);
        if ((int)$profile['is_accepting'] !== 1) throw new ModuleException('Ce chef ne prend pas de nouvelles réservations pour le moment.');

        $errors = [];
        $menuId = module_input($input, 'menu') ?? '';
        $menu = null;
        if (module_is_uuid($menuId)) {
            $query = $db->prepare('SELECT * FROM chef_menus WHERE public_id = ? AND business_id = ? AND is_active = 1');
            $query->execute([strtolower($menuId), $business['id']]);
            $menu = $query->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$menu) $errors[] = 'Choisissez un menu.';
        $when = module_datetime($input, 'event_at', 'Date et heure du repas', true, $errors);
        $guests = module_int($input, 'guests', 'Nombre d’invités', 1, 1000, true, $errors);
        $occasion = module_choice($input, 'occasion', array_keys(CHEF_OCCASIONS), 'dinner');
        $address = module_text($input, 'address', 'Adresse', 255, true, $errors);
        $city = module_text($input, 'city', 'Ville', 100, true, $errors);
        $dietary = module_text($input, 'dietary_notes', 'Régimes et allergies', 500, false, $errors);
        $phone = module_text($input, 'contact_phone', 'Téléphone', 30, true, $errors);
        if ($phone !== '' && preg_match('/\A\+?[0-9 ().-]{6,30}\z/D', $phone) !== 1) $errors[] = 'Numéro de téléphone invalide.';
        if ($guests !== null) {
            $min = max((int)$profile['min_guests'], $menu ? (int)$menu['min_guests'] : 1);
            if ($guests < $min) $errors[] = "Ce menu demande au moins {$min} invités.";
            if ($guests > (int)$profile['max_guests']) $errors[] = 'Ce chef cuisine pour ' . (int)$profile['max_guests'] . ' invités au maximum.';
        }
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));

        $tz = (string)$business['time_zone'];
        $eventUtc = module_local_to_utc($when, $tz);
        $eventDay = substr($when, 0, 10);
        $earliestDay = (new DateTimeImmutable('today', new DateTimeZone($tz)))->modify('+' . (int)$profile['min_notice_days'] . ' days')->format('Y-m-d');
        if ($eventDay < $earliestDay || $eventUtc <= gmdate('Y-m-d H:i:s')) {
            throw new ModuleException('Ce chef se réserve au moins ' . (int)$profile['min_notice_days'] . ' jour(s) à l’avance : choisissez le '
                . (new DateTimeImmutable($earliestDay))->format('d/m/Y') . ' ou plus tard.');
        }
        $blocked = $db->prepare('SELECT 1 FROM chef_unavailable_days WHERE business_id = ? AND day = ?');
        $blocked->execute([$business['id'], $eventDay]);
        $taken = $db->prepare("SELECT COUNT(*) FROM chef_bookings WHERE business_id = ? AND event_day = ? AND status IN ('pending','confirmed')");
        $taken->execute([$business['id'], $eventDay]);
        if ($blocked->fetchColumn() || (int)$taken->fetchColumn() >= (int)$profile['max_events_per_day']) {
            throw new ModuleException('Le chef n’est plus disponible ce jour-là. Essayez une autre date.', 409);
        }

        $total = $guests * module_cents($menu['price_per_guest']) + module_cents($profile['travel_fee']);
        $publicId = module_uuid();
        $db->prepare('INSERT INTO chef_bookings (public_id, business_id, menu_id, menu_title, client_user_id, event_at, event_day, guests,
                occasion, address, city, dietary_notes, contact_phone, price_per_guest, travel_fee, total_price, currency)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$publicId, $business['id'], $menu['id'], $menu['title'], $userId, $eventUtc, $eventDay, $guests, $occasion,
                $address, $city, $dietary ?: null, $phone, $menu['price_per_guest'], $profile['travel_fee'], module_from_cents($total),
                $profile['currency']]);
        module_notify($db, $business['owner_user_id'], $business['id'], 'new_reservation_request', 'Nouvelle demande de prestation',
            $menu['title'] . ' · ' . $guests . ' invités · ' . CHEF_OCCASIONS[$occasion], 'modules/39-private-chef/bookings.php?business=' . $business['public_id']);
        return $publicId;
    });
}

function chef_client_bookings(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT c.*, b.display_name, b.time_zone FROM chef_bookings c INNER JOIN businesses b ON b.id = c.business_id
        WHERE c.client_user_id = ? ORDER BY c.event_at DESC LIMIT 100');
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Annulation par le client : demande en attente, ou réservation confirmée plus de 48 h avant. */
function chef_client_cancel(PDO $db, int $userId, string $bookingPublicId): void
{
    $query = $db->prepare("UPDATE chef_bookings SET status = 'cancelled' WHERE public_id = ? AND client_user_id = ?
        AND (status = 'pending' OR (status = 'confirmed' AND event_at > UTC_TIMESTAMP() + INTERVAL 48 HOUR))");
    $query->execute([strtolower($bookingPublicId), $userId]);
    if ($query->rowCount() === 0) throw new ModuleException('Cette réservation ne peut plus être annulée en ligne (moins de 48 h). Contactez le chef.');
}

/* ---------------------------------------------------------------------
 * Demandes (côté chef)
 * ------------------------------------------------------------------- */

const CHEF_FILTERS = ['todo' => 'À traiter', 'upcoming' => 'À venir', 'past' => 'Passées', 'all' => 'Toutes'];

function chef_bookings(PDO $db, int $businessId, string $filter): array
{
    $where = match ($filter) {
        'todo' => "c.status = 'pending'",
        'upcoming' => "c.status = 'confirmed'",
        'past' => "c.status IN ('completed','refused','cancelled')",
        default => '1 = 1',
    };
    $query = $db->prepare("SELECT c.*, u.first_name, u.last_name FROM chef_bookings c INNER JOIN users u ON u.id = c.client_user_id
        WHERE c.business_id = ? AND {$where} ORDER BY c.event_at " . ($filter === 'past' || $filter === 'all' ? 'DESC' : 'ASC') . ' LIMIT 200');
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function chef_update_booking(PDO $db, int $businessId, int $bookingId, string $action, array $input): string
{
    $errors = [];
    $message = module_text($input, 'chef_message', 'Message', 500, false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    [$from, $to] = match ($action) {
        'confirm' => ['pending', 'confirmed'],
        'refuse' => ['pending', 'refused'],
        'complete' => ['confirmed', 'completed'],
        default => throw new ModuleException('Action inconnue.'),
    };
    $find = $db->prepare('SELECT client_user_id, menu_title, event_at FROM chef_bookings WHERE id = ? AND business_id = ?');
    $find->execute([$bookingId, $businessId]);
    $booking = $find->fetch(PDO::FETCH_ASSOC);
    if (!$booking) throw new ModuleException('Réservation introuvable.', 404);
    if ($action === 'complete' && $booking['event_at'] > gmdate('Y-m-d H:i:s')) throw new ModuleException('Le repas n’a pas encore eu lieu.');

    $query = $db->prepare('UPDATE chef_bookings SET status = ?, chef_message = COALESCE(?, chef_message) WHERE id = ? AND business_id = ? AND status = ?');
    $query->execute([$to, $message ?: null, $bookingId, $businessId, $from]);
    if ($query->rowCount() === 0) throw new ModuleException('Cette réservation a déjà changé d’état. Rechargez la page.', 409);

    if ($to === 'confirmed') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_confirmed', 'Votre chef a confirmé', $booking['menu_title'] . ($message ? ' · ' . $message : ''), 'modules/39-private-chef/mine.php');
    if ($to === 'refused') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_refused', 'Demande refusée par le chef', $message ?: $booking['menu_title'], 'modules/39-private-chef/mine.php');
    return ['confirmed' => 'Réservation confirmée : le client est prévenu.', 'refused' => 'Demande refusée.', 'completed' => 'Prestation terminée. Bravo !'][$to];
}
