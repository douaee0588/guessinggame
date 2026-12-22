<?php
declare(strict_types=1);

/**
 * Module 40 — Location d'articles : fonctions métier.
 *
 * Sert deux activités : la location de caftans, takchitas et tenues traditionnelles
 * (pour un mariage, des fiançailles, un henné…) et la location de vélos et scooters.
 *
 * Disponibilité : pour chaque jour de la période, exemplaires déjà réservés
 * + quantité demandée ≤ stock. Le contrôle se fait dans une transaction,
 * l'article verrouillé (FOR UPDATE).
 */

require_once __DIR__ . '/../44-special-offers/special_offers.php';

const RENTAL_KINDS = [
    'caftan' => ['Caftan', 'dress'], 'takchita' => ['Takchita', 'dress'], 'djellaba' => ['Djellaba', 'dress'],
    'jabador' => ['Jabador (homme et garçon)', 'dress'], 'jewelry' => ['Parure et bijoux', 'sparkle'],
    'bike' => ['Vélo', 'bike'], 'ebike' => ['Vélo électrique', 'bike'], 'scooter' => ['Scooter', 'gauge'],
    'accessory' => ['Accessoire', 'tag'], 'neggafa' => ['Neggafa pour le jour J', 'sparkle'], 'other' => ['Autre', 'tag'],
];
const RENTAL_STATUS = [
    'pending' => ['En attente', 'warn'], 'confirmed' => ['Confirmée', 'ok'], 'picked_up' => ['Retiré', 'info'],
    'returned' => ['Rendu', 'ok'], 'cancelled' => ['Annulée', 'off'], 'refused' => ['Refusée', 'off'],
];
const RENTAL_STEPS = ['pending' => 'Demande', 'confirmed' => 'Confirmée', 'picked_up' => 'Retiré', 'returned' => 'Rendu'];
const RENTAL_FILTERS = ['todo' => 'À traiter', 'upcoming' => 'À venir', 'out' => 'Chez les clients', 'done' => 'Terminées', 'all' => 'Toutes'];
const RENTAL_MAX_DAYS = 60;

/** Les deux services de location, chacun sur sa propre page (browse.php?type=…). */
const RENTAL_CATEGORIES = [
    'outfit_rental' => ['title' => 'Caftans et tenues', 'icon' => 'dress', 'unit' => 'tenue(s)',
        'subtitle' => 'Un caftan pour les fiançailles, une takchita pour le mariage, une djellaba pour l’Aïd : louez pour un jour ou une semaine.',
        'empty' => 'Aucune boutique de caftans trouvée'],
    'bike_scooter' => ['title' => 'Vélos et scooters', 'icon' => 'bike', 'unit' => 'article(s)',
        'subtitle' => 'Vélo de ville, vélo électrique ou scooter, à la journée, pour explorer la ville.',
        'empty' => 'Aucun loueur de vélos trouvé'],
];

/** Service demandé dans l'adresse (caftans par défaut). */
function rental_category(?string $type): string
{
    return isset(RENTAL_CATEGORIES[$type]) ? (string)$type : 'outfit_rental';
}

/** Vocabulaire selon l'activité de la boutique. */
function rental_is_outfit_shop(string $typeKey): bool
{
    return $typeKey === 'outfit_rental';
}

/** Noms des types d'articles dans une boutique de tenues : chaussures, sacs et amaria plutôt que casques. */
const RENTAL_OUTFIT_KINDS = [
    'accessory' => ['Chaussures et accessoires', 'tag'], 'other' => ['Robes de mariée et amaria', 'dress'],
];

/** Types d'articles avec leur nom selon la boutique (tenues ou vélos). */
function rental_kinds(bool $outfit): array
{
    return $outfit ? array_replace(RENTAL_KINDS, RENTAL_OUTFIT_KINDS) : RENTAL_KINDS;
}

/* ---------------------------------------------------------------------
 * Articles (côté boutique)
 * ------------------------------------------------------------------- */

function rental_add_item(PDO $db, int $businessId, array $input, ?int $editId = null): int
{
    $errors = [];
    $name = module_text($input, 'name', 'Nom', 120, true, $errors);
    $kind = module_choice($input, 'kind', array_keys(RENTAL_KINDS), '');
    if ($kind === '') $errors[] = 'Choisissez le type d’article.';
    $description = module_text($input, 'description', 'Description', 500, false, $errors);
    $size = module_text($input, 'size', 'Taille', 20, false, $errors);
    $color = module_text($input, 'color', 'Couleur', 40, false, $errors);
    $stock = module_int($input, 'stock', 'Exemplaires', 1, 500, true, $errors);
    $price = module_money($input, 'daily_price', 'Prix par jour', true, $errors);
    if ($price !== null && module_cents($price) <= 0) $errors[] = 'Le prix doit être supérieur à zéro.';
    $deposit = module_money($input, 'deposit', 'Caution', false, $errors) ?? '0.00';
    $minDays = module_int($input, 'min_days', 'Durée minimum', 1, 30, false, $errors) ?? 1;
    $license = ($input['needs_license'] ?? '') === '1' || $kind === 'scooter' ? 1 : 0;
    $fabric = module_text($input, 'fabric', 'Tissu et broderie', 150, false, $errors);
    $range = module_int($input, 'range_km', 'Autonomie', 1, 500, false, $errors);
    $hourly = module_money($input, 'hourly_price', 'Prix à l’heure', false, $errors);
    $weekly = module_money($input, 'weekly_price', 'Prix pour 7 jours', false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    if ($editId !== null) return module_update_row($db, 'rental_items', $businessId, $editId, ['name' => $name, 'kind' => $kind, 'description' => $description ?: null, 'size' => $size ?: null,
        'color' => $color ?: null, 'stock' => $stock, 'daily_price' => $price, 'deposit' => $deposit, 'min_days' => $minDays, 'needs_license' => $license,
        'fabric' => $fabric ?: null, 'range_km' => $range, 'hourly_price' => $hourly, 'weekly_price' => $weekly]);
    $db->prepare('INSERT INTO rental_items (public_id, business_id, name, kind, description, size, color, stock, daily_price, deposit,
            min_days, needs_license) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([module_uuid(), $businessId, $name, $kind, $description ?: null, $size ?: null, $color ?: null, $stock, $price,
            $deposit, $minDays, $license]);
    $id = (int)$db->lastInsertId();
    if ($fabric !== '' || $range !== null || $hourly !== null || $weekly !== null) {
        try {
            $db->prepare('UPDATE rental_items SET fabric = ?, range_km = ?, hourly_price = ?, weekly_price = ? WHERE id = ?')
                ->execute([$fabric ?: null, $range, $hourly, $weekly, $id]);
        } catch (PDOException) {
            // Base sans ces colonnes : l'article est enregistré sans elles.
        }
    }
    return $id;
}

/** Prix d'un exemplaire pour $days jours : les semaines complètes au prix semaine s'il est plus avantageux. */
function rental_total_cents(array $item, int $days): int
{
    $daily = module_cents($item['daily_price']);
    $days = max(1, $days);
    $plain = $days * $daily;
    if (empty($item['weekly_price']) || $days < 7) return $plain;
    $weekly = module_cents($item['weekly_price']);
    return min($plain, intdiv($days, 7) * min($weekly, 7 * $daily) + ($days % 7) * $daily);
}

/** Ce que la boutique inclut, ses services et ses circuits conseillés. @return array{included:list<string>,services:list<string>,routes:list<string>} */
function rental_shop_info(PDO $db, int $businessId): array
{
    $info = ['included' => [], 'services' => [], 'routes' => []];
    try {
        $q = $db->prepare('SELECT included, services, routes FROM rental_shop_info WHERE business_id = ?');
        $q->execute([$businessId]);
        $row = $q->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException) {
        return $info;
    }
    foreach ($info as $key => $_) {
        $info[$key] = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)($row[$key] ?? '')) ?: []), 'strlen'));
    }
    return $info;
}

function rental_save_shop_info(PDO $db, int $businessId, array $input): void
{
    $errors = [];
    $included = module_text($input, 'included', 'Inclus', 1000, false, $errors);
    $services = module_text($input, 'services', 'Services', 1500, false, $errors);
    $routes = module_text($input, 'routes', 'Circuits', 1500, false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $db->prepare('INSERT INTO rental_shop_info (business_id, included, services, routes) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE included = VALUES(included), services = VALUES(services), routes = VALUES(routes)')
        ->execute([$businessId, $included ?: null, $services ?: null, $routes ?: null]);
}

function rental_update_item(PDO $db, int $businessId, int $itemId, string $action, array $input): string
{
    $check = $db->prepare('SELECT is_active FROM rental_items WHERE id = ? AND business_id = ?');
    $check->execute([$itemId, $businessId]);
    $active = $check->fetchColumn();
    if ($active === false) throw new ModuleException('Article introuvable.', 404);
    if ($action === 'stock') {
        $errors = [];
        $stock = module_int($input, 'stock', 'Exemplaires', 1, 500, true, $errors);
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));
        $db->prepare('UPDATE rental_items SET stock = ? WHERE id = ?')->execute([$stock, $itemId]);
        return 'Stock mis à jour.';
    }
    $db->prepare('UPDATE rental_items SET is_active = 1 - is_active WHERE id = ?')->execute([$itemId]);
    return (int)$active === 1 ? 'Article retiré de la location.' : 'Article de nouveau proposé.';
}

/** Articles de la boutique avec le nombre d'exemplaires sortis aujourd'hui. */
function rental_items(PDO $db, int $businessId, bool $onlyActive): array
{
    $query = $db->prepare("SELECT i.*,
            (SELECT COALESCE(SUM(b.quantity), 0) FROM rental_item_bookings b WHERE b.item_id = i.id AND b.status = 'picked_up') AS out_now,
            (SELECT COUNT(*) FROM rental_item_bookings b WHERE b.item_id = i.id AND b.status = 'pending') AS pending
        FROM rental_items i WHERE i.business_id = ?" . ($onlyActive ? ' AND i.is_active = 1' : '') . '
        ORDER BY i.is_active DESC, i.kind, i.name');
    $query->execute([$businessId]);
    $items = $query->fetchAll(PDO::FETCH_ASSOC);
    if (!$onlyActive) return $items;
    $items = module_popular_mark($db, $items, "SELECT item_id FROM rental_item_bookings WHERE business_id = ? AND status = 'returned' GROUP BY item_id", $businessId);
    return offers_apply($db, 'rental_item', $items, 'daily_price');
}

/* ---------------------------------------------------------------------
 * Période et disponibilité
 * ------------------------------------------------------------------- */

/** @return array{0:?string,1:?string,2:int} [début, fin, jours] */
function rental_read_period(array $input, string $timeZone, array &$errors): array
{
    $start = module_datetime($input, 'start_date', 'Jour de retrait', true, $errors);
    $end = module_datetime($input, 'end_date', 'Jour de retour', true, $errors);
    if ($start === null || $end === null) return [null, null, 0];
    $start = substr($start, 0, 10);
    $end = substr($end, 0, 10);
    $today = (new DateTimeImmutable('today', new DateTimeZone($timeZone)))->format('Y-m-d');
    if ($start < $today) $errors[] = 'Le jour de retrait est déjà passé.';
    if ($end < $start) { $errors[] = 'Le retour doit être le jour du retrait ou après.'; return [null, null, 0]; }
    $days = (int)(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days + 1;
    if ($days > RENTAL_MAX_DAYS) $errors[] = 'La location ne peut pas dépasser ' . RENTAL_MAX_DAYS . ' jours.';
    return [$start, $end, $days];
}

/** Plus grand nombre d'exemplaires déjà réservés un même jour de la période. */
function rental_max_reserved(PDO $db, int $itemId, string $start, string $end): int
{
    $query = $db->prepare("SELECT start_date, end_date, quantity FROM rental_item_bookings
        WHERE item_id = ? AND status IN ('pending','confirmed','picked_up') AND start_date <= ? AND end_date >= ?");
    $query->execute([$itemId, $end, $start]);
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    $max = 0;
    for ($day = new DateTimeImmutable($start); $day->format('Y-m-d') <= $end; $day = $day->modify('+1 day')) {
        $d = $day->format('Y-m-d');
        $sum = 0;
        foreach ($rows as $row) if ($row['start_date'] <= $d && $row['end_date'] >= $d) $sum += (int)$row['quantity'];
        $max = max($max, $sum);
    }
    return $max;
}

/* ---------------------------------------------------------------------
 * Côté client
 * ------------------------------------------------------------------- */

/** Boutiques de location approuvées, avec leur nombre d'articles (d'une seule activité si $typeKey est donné). */
function rental_shops(PDO $db, string $city = '', ?string $typeKey = null): array
{
    $sql = "SELECT b.public_id, b.display_name, b.city, t.name AS type_name, t.type_key, COUNT(i.id) AS items,
            MIN(i.daily_price) AS from_price, MIN(i.currency) AS currency
        FROM businesses b
        INNER JOIN business_types t ON t.id = b.business_type_id
        INNER JOIN rental_items i ON i.business_id = b.id AND i.is_active = 1
        WHERE b.verification_status = 'approved' AND b.operational_status = 'active'";
    $params = [];
    if ($city !== '') { $sql .= ' AND b.city LIKE ?'; $params[] = '%' . addcslashes($city, '%_\\') . '%'; }
    if ($typeKey !== null) { $sql .= ' AND t.type_key = ?'; $params[] = $typeKey; }
    $query = $db->prepare($sql . ' GROUP BY b.id ORDER BY b.display_name LIMIT 100');
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Articles d'une boutique, avec les exemplaires libres sur la période (si donnée). */
function rental_catalog(PDO $db, int $businessId, ?string $start, ?string $end): array
{
    $items = rental_items($db, $businessId, true);
    foreach ($items as &$item) {
        $item['free'] = $start !== null ? max(0, (int)$item['stock'] - rental_max_reserved($db, (int)$item['id'], $start, $end)) : (int)$item['stock'];
    }
    return $items;
}

function rental_book(PDO $db, int $userId, array $business, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($userId, $business, $input): string {
        $errors = [];
        $itemId = module_input($input, 'item') ?? '';
        $item = null;
        if (module_is_uuid($itemId)) {
            $query = $db->prepare('SELECT * FROM rental_items WHERE public_id = ? AND business_id = ? AND is_active = 1 FOR UPDATE');
            $query->execute([strtolower($itemId), $business['id']]);
            $item = offers_apply_one($db, 'rental_item', $query->fetch(PDO::FETCH_ASSOC) ?: null, 'daily_price');
        }
        if (!$item) throw new ModuleException('Cet article n’est plus proposé.', 404);
        [$start, $end, $days] = rental_read_period($input, (string)$business['time_zone'], $errors);
        $quantity = module_int($input, 'quantity', 'Quantité', 1, 50, true, $errors);
        $phone = module_text($input, 'contact_phone', 'Téléphone', 30, true, $errors);
        if ($phone !== '' && preg_match('/\A\+?[0-9 ().-]{6,30}\z/D', $phone) !== 1) $errors[] = 'Numéro de téléphone invalide.';
        $license = mb_strtoupper(module_text($input, 'license_number', 'Numéro de permis', 40, (int)$item['needs_license'] === 1, $errors));
        $notes = module_text($input, 'notes', 'Remarques', 500, false, $errors);
        if ($start !== null && $days < (int)$item['min_days']) $errors[] = 'Durée minimum pour cet article : ' . (int)$item['min_days'] . ' jour(s).';
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));

        $free = (int)$item['stock'] - rental_max_reserved($db, (int)$item['id'], $start, $end);
        if ($quantity > $free) {
            throw new ModuleException($free > 0 ? "Il ne reste que {$free} exemplaire(s) libre(s) sur ces dates." : 'Cet article est déjà loué sur ces dates. Essayez d’autres dates.', 409);
        }
        $total = $quantity * rental_total_cents($item, $days);
        $publicId = module_uuid();
        $db->prepare('INSERT INTO rental_item_bookings (public_id, business_id, item_id, item_name, client_user_id, quantity, start_date,
                end_date, days, unit_price, total_price, deposit_total, currency, contact_phone, license_number, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$publicId, $business['id'], $item['id'], $item['name'], $userId, $quantity, $start, $end, $days, $item['daily_price'],
                module_from_cents($total), module_from_cents($quantity * module_cents($item['deposit'])), $item['currency'], $phone,
                $license ?: null, $notes ?: null]);
        $extras = in_array($item['kind'], RENTAL_EXTRA_KINDS, true) ? [] : rental_book_extras($db, $business, $item, $input, $start, $end, $days, $phone, $userId);
        module_notify($db, $business['owner_user_id'], $business['id'], 'new_reservation_request', 'Nouvelle demande de location',
            $quantity . ' × ' . $item['name'] . ($extras !== [] ? ' + ' . implode(', ', $extras) : '') . ' · ' . $days . ' jour(s)',
            'modules/40-item-rental/rentals.php?business=' . $business['public_id']);
        return $publicId;
    });
}

/** Types d'articles que le client peut ajouter à sa tenue. */
const RENTAL_EXTRA_KINDS = ['jewelry', 'accessory'];

/** Accessoires choisis avec la tenue (bijoux, chaussures, sacs) : une demande chacun, mêmes dates. Renvoie leurs noms. */
function rental_book_extras(PDO $db, array $business, array $item, array $input, ?string $start, ?string $end, int $days, string $phone, int $userId): array
{
    $ids = is_array($input['extras'] ?? null) ? array_slice(array_values(array_unique(array_filter($input['extras'], 'is_string'))), 0, 10) : [];
    $names = [];
    foreach ($ids as $id) {
        if (!module_is_uuid($id)) continue;
        $query = $db->prepare("SELECT * FROM rental_items WHERE public_id = ? AND business_id = ? AND is_active = 1 AND kind IN ('jewelry', 'accessory') FOR UPDATE");
        $query->execute([strtolower($id), $business['id']]);
        $extra = offers_apply_one($db, 'rental_item', $query->fetch(PDO::FETCH_ASSOC) ?: null, 'daily_price');
        if (!$extra) throw new ModuleException('Un accessoire choisi n’est plus proposé.', 404);
        if ((int)$extra['stock'] - rental_max_reserved($db, (int)$extra['id'], $start, $end) < 1) {
            throw new ModuleException('« ' . $extra['name'] . ' » est déjà loué sur ces dates. Retirez-le ou changez de dates.', 409);
        }
        $total = rental_total_cents($extra, $days);
        $db->prepare('INSERT INTO rental_item_bookings (public_id, business_id, item_id, item_name, client_user_id, quantity, start_date,
                end_date, days, unit_price, total_price, deposit_total, currency, contact_phone, license_number, notes)
            VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?)')
            ->execute([module_uuid(), $business['id'], $extra['id'], $extra['name'], $userId, $start, $end, $days, $extra['daily_price'],
                module_from_cents($total), $extra['deposit'], $extra['currency'], $phone, 'Avec la tenue « ' . $item['name'] . ' »']);
        $names[] = (string)$extra['name'];
    }
    return $names;
}

function rental_client_bookings(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT r.*, b.display_name, i.kind FROM rental_item_bookings r
        INNER JOIN businesses b ON b.id = r.business_id INNER JOIN rental_items i ON i.id = r.item_id
        WHERE r.client_user_id = ? ORDER BY r.start_date DESC LIMIT 100');
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Le client annule une demande en attente, ou une location confirmée au moins 2 jours avant le retrait. */
function rental_client_cancel(PDO $db, int $userId, string $bookingPublicId): void
{
    $query = $db->prepare("UPDATE rental_item_bookings SET status = 'cancelled' WHERE public_id = ? AND client_user_id = ?
        AND (status = 'pending' OR (status = 'confirmed' AND start_date >= CURRENT_DATE() + INTERVAL 2 DAY))");
    $query->execute([strtolower($bookingPublicId), $userId]);
    if ($query->rowCount() === 0) throw new ModuleException('Cette location ne peut plus être annulée en ligne. Contactez la boutique.');
}

/* ---------------------------------------------------------------------
 * Suivi (côté boutique)
 * ------------------------------------------------------------------- */

function rental_shop_bookings(PDO $db, int $businessId, string $filter): array
{
    $where = match ($filter) {
        'todo' => "r.status = 'pending'",
        'upcoming' => "r.status = 'confirmed'",
        'out' => "r.status = 'picked_up'",
        'done' => "r.status IN ('returned','cancelled','refused')",
        default => '1 = 1',
    };
    $query = $db->prepare("SELECT r.*, i.kind, i.size, u.first_name, u.last_name FROM rental_item_bookings r
        INNER JOIN rental_items i ON i.id = r.item_id INNER JOIN users u ON u.id = r.client_user_id
        WHERE r.business_id = ? AND {$where} ORDER BY r.start_date " . (in_array($filter, ['done', 'all'], true) ? 'DESC' : 'ASC') . ' LIMIT 200');
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function rental_shop_update(PDO $db, int $businessId, int $bookingId, string $action, array $input): string
{
    $errors = [];
    $note = module_text($input, 'shop_note', 'Message', 500, false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    [$from, $to] = match ($action) {
        'confirm' => ['pending', 'confirmed'], 'refuse' => ['pending', 'refused'],
        'pickup' => ['confirmed', 'picked_up'], 'return' => ['picked_up', 'returned'],
        default => throw new ModuleException('Action inconnue.'),
    };
    $find = $db->prepare('SELECT client_user_id, item_name FROM rental_item_bookings WHERE id = ? AND business_id = ?');
    $find->execute([$bookingId, $businessId]);
    $booking = $find->fetch(PDO::FETCH_ASSOC);
    if (!$booking) throw new ModuleException('Location introuvable.', 404);
    $query = $db->prepare('UPDATE rental_item_bookings SET status = ?, shop_note = COALESCE(?, shop_note) WHERE id = ? AND status = ?');
    $query->execute([$to, $note ?: null, $bookingId, $from]);
    if ($query->rowCount() === 0) throw new ModuleException('Cette location a déjà changé d’état. Rechargez la page.', 409);
    if ($to === 'confirmed') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_confirmed', 'Location confirmée', $booking['item_name'] . ($note ? ' · ' . $note : ''), 'modules/40-item-rental/mine.php');
    if ($to === 'refused') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_refused', 'Location refusée', $note ?: $booking['item_name'], 'modules/40-item-rental/mine.php');
    return ['confirmed' => 'Location confirmée : le client est prévenu.', 'refused' => 'Demande refusée.',
        'picked_up' => 'Article remis au client.', 'returned' => 'Retour enregistré : l’article est de nouveau disponible.'][$to];
}
