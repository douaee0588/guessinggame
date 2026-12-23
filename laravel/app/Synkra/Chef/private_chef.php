<?php
declare(strict_types=1);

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
