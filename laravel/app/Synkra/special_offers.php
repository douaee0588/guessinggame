<?php
declare(strict_types=1);

/**
 * Module 44 — Offres spéciales : une réduction en % sur quelques articles choisis par l'entreprise,
 * pour une occasion (Nouvel an, Ramadan, Aïd…) et entre deux dates.
 * Le prix réduit remplace le prix normal à l'affichage et au moment de la réservation.
 */

const OFFER_OCCASIONS = [
    'new_year' => 'Offre Nouvel an', 'ramadan' => 'Offre Ramadan', 'eid_fitr' => 'Offre Aïd el-Fitr',
    'eid_adha' => 'Offre Aïd el-Adha', 'summer' => 'Offre d’été', 'other' => 'Offre spéciale',
];

/** Types d'articles : table, colonne du prix, nom affiché, type d'entreprise. */
const OFFER_ITEM_TYPES = [
    'vehicle' => ['car_rental_vehicles', 'daily_price', "CONCAT(brand, ' ', model, ' · ', color_name)", 'Voitures'],
    'rental_item' => ['rental_items', 'daily_price', 'name', 'Articles en location'],
    'appointment_service' => ['appointment_services', 'price', 'name', 'Prestations'],
    'food_dish' => ['food_dishes', 'price', 'name', 'Plats'],
];

/** Date du jour au Maroc (les offres vont d'un jour à un autre, inclus). */
function offer_today(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Africa/Casablanca')))->format('Y-m-d');
}

/** Offres en cours pour ces articles : [item_id => offre]. Sans la table (base pas encore mise à jour), aucune offre. */
function offers_active(PDO $db, string $type, array $itemIds): array
{
    $itemIds = array_values(array_unique(array_filter(array_map('intval', $itemIds))));
    if ($itemIds === [] || !isset(OFFER_ITEM_TYPES[$type])) return [];
    try {
        $marks = implode(',', array_fill(0, count($itemIds), '?'));
        $query = $db->prepare("SELECT * FROM special_offers WHERE item_type = ? AND item_id IN ({$marks})
            AND starts_on <= ? AND ends_on >= ? ORDER BY percent_off DESC");
        $today = offer_today();
        $query->execute(array_merge([$type], $itemIds, [$today, $today]));
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1146) return [];
        throw $e;
    }
    $offers = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $offer) $offers[(int)$offer['item_id']] ??= $offer;
    return $offers;
}

/** Applique les offres en cours : le prix devient le prix réduit, l'ancien reste dans offer_original. */
function offers_apply(PDO $db, string $type, array $rows, string $priceKey, string $idKey = 'id'): array
{
    $offers = offers_active($db, $type, array_column($rows, $idKey));
    if ($offers === []) return $rows;
    foreach ($rows as &$row) {
        $offer = $offers[(int)($row[$idKey] ?? 0)] ?? null;
        if (!$offer) continue;
        $cents = module_cents($row[$priceKey]);
        $row['offer'] = $offer;
        $row['offer_original'] = $row[$priceKey];
        $row[$priceKey] = module_from_cents((int)round($cents * (100 - (int)$offer['percent_off']) / 100));
    }
    return $rows;
}

function offers_apply_one(PDO $db, string $type, ?array $row, string $priceKey, string $idKey = 'id'): ?array
{
    return $row === null ? null : offers_apply($db, $type, [$row], $priceKey, $idKey)[0];
}

/** Badge « Offre Nouvel an −15 % » d'un article (vide sans offre). */
function offer_badge_html(array $row): string
{
    if (empty($row['offer'])) return '';
    $o = $row['offer'];
    return '<span class="module-offer-badge" title="Jusqu’au ' . module_h(date('d/m/Y', strtotime((string)$o['ends_on']))) . '">'
        . module_h(OFFER_OCCASIONS[$o['occasion']] ?? 'Offre spéciale') . ' −' . (int)$o['percent_off'] . ' %</span>';
}

/** Ancien prix barré (vide sans offre). */
function offer_old_price_html(array $row, string $currency): string
{
    if (empty($row['offer'])) return '';
    return '<s class="module-offer-old">' . module_h(module_format_money((string)$row['offer_original'], $currency)) . '</s> ';
}

/* ---------------------------------------------------------------------
 * Côté entreprise
 * ------------------------------------------------------------------- */

/** Type d'articles géré par cette entreprise, d'après son métier ; null si aucun. */
function offer_type_for_business(PDO $db, int $businessId): ?string
{
    $query = $db->prepare('SELECT bt.type_key FROM businesses b INNER JOIN business_types bt ON bt.id = b.business_type_id WHERE b.id = ?');
    $query->execute([$businessId]);
    return match ((string)$query->fetchColumn()) {
        'car_rental' => 'vehicle',
        'outfit_rental', 'bike_scooter' => 'rental_item',
        'hammam_spa', 'photo_studio', 'driver_service' => 'appointment_service',
        'moroccan_kitchen', 'wedding_caterer', 'pastry_orders' => 'food_dish',
        default => null,
    };
}

/** Articles de l'entreprise qui peuvent recevoir une offre : [id => [nom, prix, devise]]. */
function offer_items(PDO $db, int $businessId, string $type): array
{
    [$table, $price, $name] = OFFER_ITEM_TYPES[$type];
    $currency = $type === 'food_dish' ? "'MAD'" : 'currency';
    $query = $db->prepare("SELECT id, {$name} AS label, {$price} AS price, {$currency} AS currency FROM {$table} WHERE business_id = ? ORDER BY label");
    $query->execute([$businessId]);
    $items = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $items[(int)$row['id']] = $row;
    return $items;
}

function offer_list(PDO $db, int $businessId): array
{
    $query = $db->prepare('SELECT * FROM special_offers WHERE business_id = ? ORDER BY ends_on < CURDATE(), starts_on, id');
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function offer_create(PDO $db, int $businessId, string $type, array $input): int
{
    $errors = [];
    $items = offer_items($db, $businessId, $type);
    $itemId = filter_var($input['item'] ?? null, FILTER_VALIDATE_INT);
    if ($itemId === false || !isset($items[$itemId])) $errors[] = 'Choisissez l’article en offre.';
    $occasion = module_choice($input, 'occasion', array_keys(OFFER_OCCASIONS), '');
    if ($occasion === '') $errors[] = 'Choisissez l’occasion.';
    $percent = module_int($input, 'percent_off', 'Réduction', 5, 50, true, $errors);
    $start = module_datetime($input, 'starts_on', 'Début', true, $errors);
    $end = module_datetime($input, 'ends_on', 'Fin', true, $errors);
    if ($start !== null && $end !== null && substr($end, 0, 10) < substr($start, 0, 10)) $errors[] = 'La fin doit être après le début.';
    $count = $db->prepare('SELECT COUNT(*) FROM special_offers WHERE business_id = ? AND ends_on >= CURDATE()');
    $count->execute([$businessId]);
    if ((int)$count->fetchColumn() >= 20) $errors[] = 'Vingt offres en cours au maximum : gardez-les pour quelques articles choisis.';
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $publicId = module_uuid();
    try {
        $db->prepare('INSERT INTO special_offers (public_id, business_id, item_type, item_id, occasion, percent_off, starts_on, ends_on)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$publicId, $businessId, $type, $itemId, $occasion, $percent, substr((string)$start, 0, 10), substr((string)$end, 0, 10)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') throw new ModuleException('Cet article a déjà une offre qui commence ce jour-là.');
        throw $e;
    }
    return (int)$db->lastInsertId();
}

function offer_delete(PDO $db, int $businessId, int $offerId): void
{
    $db->prepare('DELETE FROM special_offers WHERE id = ? AND business_id = ?')->execute([$offerId, $businessId]);
}
