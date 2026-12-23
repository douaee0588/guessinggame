<?php
declare(strict_types=1);

/** Voitures : dates, prix, recherche et agences, côté client. */

const CAR_SEARCH_TZ = 'Africa/Casablanca';

/* ---------------------------------------------------------------------
 * Période et prix
 * ------------------------------------------------------------------- */

/**
 * Lit pickup_at / return_at (champs datetime-local, heure locale de l'agence).
 * @return array{0:?string,1:?string,2:int} [prise UTC, retour UTC, nombre de jours]
 */
function car_read_period(array $input, string $timeZone, array &$errors): array
{
    $pickup = module_datetime($input, 'pickup_at', 'Prise du véhicule', true, $errors);
    $return = module_datetime($input, 'return_at', 'Retour du véhicule', true, $errors);
    if ($pickup === null || $return === null) return [null, null, 0];
    $pickupUtc = module_local_to_utc($pickup, $timeZone);
    $returnUtc = module_local_to_utc($return, $timeZone);
    if ($returnUtc <= $pickupUtc) { $errors[] = 'Le retour doit être après la prise du véhicule.'; return [null, null, 0]; }
    $days = car_days($pickupUtc, $returnUtc);
    if ($days > CAR_MAX_DAYS) $errors[] = 'La location ne peut pas dépasser ' . CAR_MAX_DAYS . ' jours.';
    return [$pickupUtc, $returnUtc, $days];
}

/** Jours facturés : chaque tranche de 24 h entamée compte. */
function car_days(string $pickupUtc, string $returnUtc): int
{
    $seconds = strtotime($returnUtc . ' UTC') - strtotime($pickupUtc . ' UTC');
    return max(1, (int)ceil($seconds / 86400));
}

/** Options proposées par l'agence : clé => [libellé, prix par jour]. */
function car_available_extras(array $settings): array
{
    $extras = [];
    foreach (CAR_EXTRAS as $key => [$label, $column]) {
        if ($settings[$column] !== null) $extras[$key] = [$label, (string)$settings[$column]];
    }
    return $extras;
}

/** Lieux de remise proposés : clé => [libellé, frais fixe]. */
function car_available_places(array $settings): array
{
    $places = [];
    foreach (CAR_PLACES as $key => [$label, $column]) {
        if ($column === null) $places[$key] = [$label, '0.00'];
        elseif ($settings[$column] !== null) $places[$key] = [$label, (string)$settings[$column]];
    }
    return $places;
}

/**
 * Calcule le prix (en centimes, puis converti). N'écrit rien.
 * @param list<string> $extraKeys
 */
function car_quote(array $vehicle, array $settings, int $days, array $extraKeys, string $place): array
{
    $extras = car_available_extras($settings);
    $places = car_available_places($settings);
    $rent = $days * module_cents($vehicle['daily_price']);
    $extrasCents = 0;
    $lines = [];
    foreach (array_unique($extraKeys) as $key) {
        if (!isset($extras[$key])) continue;
        $amount = $days * module_cents($extras[$key][1]);
        $extrasCents += $amount;
        $lines[$key] = ['label' => $extras[$key][0], 'per_day' => $extras[$key][1], 'amount' => module_from_cents($amount)];
    }
    $placeFee = isset($places[$place]) ? module_cents($places[$place][1]) : 0;
    if ($placeFee > 0) $lines['place'] = ['label' => $places[$place][0], 'per_day' => null, 'amount' => module_from_cents($placeFee)];
    return [
        'days' => $days,
        'rent' => module_from_cents($rent),
        'extras' => module_from_cents($extrasCents + $placeFee),
        'total' => module_from_cents($rent + $extrasCents + $placeFee),
        'lines' => $lines,
    ];
}

/* ---------------------------------------------------------------------
 * Côté client : recherche et réservation
 * ------------------------------------------------------------------- */

/** Voitures disponibles (agence approuvée, voiture libre sur toute la période). */
function car_search(PDO $db, string $city, string $category, string $pickupUtc, string $returnUtc, int $limit = 60): array
{
    $sql = "SELECT v.id, v.public_id, v.brand, v.model, v.model_year, v.catalog_key, v.body_style, v.color_name, v.color_hex, v.category, v.transmission, v.fuel, v.seats,
            v.has_air_conditioning, v.daily_price, v.deposit_amount, v.currency, v.included_km_per_day, v.city,
            b.public_id AS business_public_id, b.display_name, b.city AS business_city
        FROM car_rental_vehicles v INNER JOIN businesses b ON b.id = v.business_id
        WHERE v.status = 'available' AND b.verification_status = 'approved' AND b.operational_status = 'active'
          AND NOT EXISTS (SELECT 1 FROM car_rental_bookings r WHERE r.vehicle_id = v.id
              AND r.status IN ('pending','confirmed','picked_up') AND r.pickup_at < ? AND r.return_at > ?)";
    $params = [$returnUtc, $pickupUtc];
    if ($city !== '') { $sql .= ' AND COALESCE(v.city, b.city) LIKE ?'; $params[] = '%' . addcslashes($city, '%_\\') . '%'; }
    if ($category !== '') { $sql .= ' AND v.category = ?'; $params[] = $category; }
    $sql .= ' ORDER BY v.daily_price, v.brand LIMIT ' . max(1, min(200, $limit));
    $query = $db->prepare($sql);
    $query->execute($params);
    return offers_apply($db, 'vehicle', $query->fetchAll(PDO::FETCH_ASSOC), 'daily_price');
}

/** Voiture publique (agence approuvée) avec son agence ; null si introuvable. */
function car_public_vehicle(PDO $db, string $publicId, bool $lock = false): ?array
{
    if (!module_is_uuid($publicId)) return null;
    $query = $db->prepare("SELECT v.*, b.public_id AS business_public_id, b.display_name, b.city AS business_city,
            b.time_zone, b.owner_user_id
        FROM car_rental_vehicles v INNER JOIN businesses b ON b.id = v.business_id
        WHERE v.public_id = ? AND v.status = 'available' AND b.verification_status = 'approved' AND b.operational_status = 'active'"
        . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([strtolower($publicId)]);
    return offers_apply_one($db, 'vehicle', $query->fetch(PDO::FETCH_ASSOC) ?: null, 'daily_price');
}

/* ---------------------------------------------------------------------
 * Côté client : présentation par agence, puis par marque
 * ------------------------------------------------------------------- */

/**
 * Agences publiques qui ont au moins une voiture disponible, avec leurs marques.
 * @return list<array{public_id:string,display_name:string,city:string,cars:int,brands:array<string,int>,min_price:string,currency:string,cover:?array}>
 */
function car_agencies(PDO $db, string $city = '', string $age = '', string $kind = ''): array
{
    $sql = "SELECT b.public_id AS business_public_id, b.display_name, b.city AS business_city,
            v.public_id, v.brand, v.model, v.model_year, v.catalog_key, v.body_style, v.color_name, v.color_hex, v.category, v.daily_price, v.currency
        FROM car_rental_vehicles v INNER JOIN businesses b ON b.id = v.business_id
        WHERE v.status = 'available' AND b.verification_status = 'approved' AND b.operational_status = 'active'";
    $params = [];
    if ($city !== '') { $sql .= ' AND COALESCE(v.city, b.city) LIKE ?'; $params[] = '%' . addcslashes($city, '%_\\') . '%'; }
    if ($age === 'classic') $sql .= " AND v.category = 'classic'";
    elseif ($age === 'recent') $sql .= " AND v.category <> 'classic'";
    $sql .= car_kind_sql($kind);
    $sql .= ' ORDER BY b.display_name, v.daily_price, v.brand LIMIT 2000';
    $query = $db->prepare($sql);
    $query->execute($params);
    $agencies = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $car) {
        $id = (string)$car['business_public_id'];
        if (!isset($agencies[$id])) {
            $agencies[$id] = ['public_id' => $id, 'display_name' => (string)$car['display_name'], 'city' => (string)($car['business_city'] ?? ''),
                'cars' => 0, 'brands' => [], 'min_price' => (string)$car['daily_price'], 'currency' => (string)$car['currency'], 'cover' => null];
        }
        $agency = &$agencies[$id];
        $agency['cars']++;
        $agency['brands'][(string)$car['brand']] = ($agency['brands'][(string)$car['brand']] ?? 0) + 1;
        if (module_cents($car['daily_price']) < module_cents($agency['min_price'])) $agency['min_price'] = (string)$car['daily_price'];
        if ($agency['cover'] === null && car_photo_file($car) !== null) $agency['cover'] = $car;
        unset($agency);
    }
    foreach ($agencies as &$agency) ksort($agency['brands'], SORT_NATURAL | SORT_FLAG_CASE);
    unset($agency);
    return array_values($agencies);
}

/** Photo de l'agence elle-même (clé : public_id), montrée sur sa carte à la place de la photo d'une voiture. */
const CAR_AGENCY_COVERS = [
    'eeeeeeee-0036-4eee-8eee-eeeeeeeeeeee' => 'assets/cars/agence-tanger.webp',
    'eeeeeeee-0057-4eee-8eee-eeeeeeeeeeee' => 'assets/cars/agence-fes.webp',
    'eeeeeeee-0058-4eee-8eee-eeeeeeeeeeee' => 'assets/cars/agence-tetouan.webp',
    'dddddddd-0005-4ddd-8ddd-dddddddddddd' => 'assets/cars/agence-marrakech.webp',
    'dddddddd-0020-4ddd-8ddd-dddddddddddd' => 'assets/cars/agence-casablanca.webp',
    'eeeeeeee-0035-4eee-8eee-eeeeeeeeeeee' => 'assets/cars/agence-agadir.webp',
    'eeeeeeee-0056-4eee-8eee-eeeeeeeeeeee' => 'assets/cars/agence-rabat.webp',
    'eeeeeeee-0059-4eee-8eee-eeeeeeeeeeee' => 'assets/cars/agence-ouarzazate.webp',
    'eeeeeeee-0060-4eee-8eee-eeeeeeeeeeee' => 'assets/cars/agence-dakhla.webp',
];

/** Agence de location publique (approuvée, active) ; null si introuvable. */
function car_public_agency(PDO $db, string $publicId): ?array
{
    if (!module_is_uuid($publicId)) return null;
    $query = $db->prepare("SELECT id, public_id, display_name, city FROM businesses
        WHERE public_id = ? AND verification_status = 'approved' AND operational_status = 'active'");
    $query->execute([strtolower($publicId)]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Voitures disponibles d'une agence, triées par marque, modèle puis prix. */
function car_agency_vehicles(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT v.id, v.public_id, v.brand, v.model, v.model_year, v.catalog_key, v.body_style, v.color_name, v.color_hex, v.category,
            v.transmission, v.fuel, v.seats, v.has_air_conditioning, v.daily_price, v.deposit_amount, v.currency, v.included_km_per_day, v.city,
            v.min_driver_age, v.min_license_years
        FROM car_rental_vehicles v WHERE v.business_id = ? AND v.status = 'available'
        ORDER BY v.brand, v.model, v.daily_price LIMIT 500");
    $query->execute([$businessId]);
    $vehicles = module_popular_mark($db, $query->fetchAll(PDO::FETCH_ASSOC),
        "SELECT vehicle_id FROM car_rental_bookings WHERE business_id = ? AND status = 'returned' GROUP BY vehicle_id", $businessId);
    return offers_apply($db, 'vehicle', $vehicles, 'daily_price');
}
