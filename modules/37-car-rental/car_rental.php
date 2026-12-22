<?php
declare(strict_types=1);

/**
 * Module 37 — Location de voitures : fonctions métier.
 *
 *  - L'agence gère sa flotte, ses options (GPS, siège bébé…) et ses frais de livraison.
 *  - Le client cherche une voiture libre entre deux dates, puis envoie une demande.
 *  - L'agence confirme ou refuse, note le kilométrage à la remise et au retour.
 *
 * Règles importantes :
 *  - une voiture ne peut pas être réservée deux fois sur la même période : la
 *    vérification se fait dans une transaction, la voiture verrouillée (FOR UPDATE) ;
 *  - le prix est recalculé côté serveur et figé dans la réservation ;
 *  - un jour de location = 24 h entamées (prise 10 h, retour le lendemain 12 h = 2 jours).
 *  - chaque voiture a sa marque, son modèle et sa teinte d'usine réels (car_catalog.php) :
 *    le client la voit en 3D dans cette couleur et ne peut pas la changer.
 */

require_once __DIR__ . '/car_catalog.php';
require_once __DIR__ . '/../44-special-offers/special_offers.php';

const CAR_CATEGORIES = ['city' => 'Citadine', 'sedan' => 'Berline', 'suv' => 'SUV', '4x4' => '4×4', 'van' => 'Monospace', 'luxury' => 'Luxe', 'utility' => 'Utilitaire', 'classic' => 'Ancienne de collection', 'scooter' => 'Scooter', 'motorcycle' => 'Moto', 'quad' => 'Quad', 'kids' => 'Pour enfants'];

/** Deux familles présentées au client : modèles récents et modèles anciens de collection. */
const CAR_AGES = ['recent' => 'Modèles récents', 'classic' => 'Modèles anciens'];

/** Ce que l'agence loue : voitures, motos et scooters, quads (déduit de la carrosserie ou de la catégorie). */
const CAR_KINDS = ['car' => 'Voitures', 'moto' => 'Motos et scooters', 'quad' => 'Quads', 'kids' => 'Quads et motos pour enfants'];

/** car | moto | quad | kids (les quads et motos pour enfants forment leur propre catégorie) */
function car_kind(array $vehicle): string
{
    $style = (string)($vehicle['body_style'] ?? '');
    $category = (string)($vehicle['category'] ?? '');
    if ($category === 'kids') return 'kids';
    if ($style === 'quad' || $category === 'quad') return 'quad';
    if (in_array($style, ['motorcycle', 'scooter'], true) || in_array($category, ['motorcycle', 'scooter'], true)) return 'moto';
    return 'car';
}

/** Condition SQL (alias v) pour un type de véhicule ; chaîne vide pour tous. */
function car_kind_sql(string $kind): string
{
    $quad = "(v.body_style = 'quad' OR v.category = 'quad')";
    $moto = "(COALESCE(v.body_style, '') IN ('motorcycle','scooter') OR v.category IN ('motorcycle','scooter'))";
    $kids = "v.category = 'kids'";
    return match ($kind) {
        'kids' => " AND $kids",
        'quad' => " AND $quad AND NOT $kids",
        'moto' => " AND $moto AND NOT $quad AND NOT $kids",
        'car' => " AND NOT $moto AND NOT $quad AND NOT $kids",
        default => '',
    };
}

/** recent | classic */
function car_age(array $vehicle): string
{
    return (string)($vehicle['category'] ?? '') === 'classic' ? 'classic' : 'recent';
}
const CAR_TRANSMISSIONS = ['manual' => 'Manuelle', 'automatic' => 'Automatique'];
const CAR_FUELS = ['petrol' => 'Essence', 'diesel' => 'Diesel', 'hybrid' => 'Hybride', 'electric' => 'Électrique'];
const CAR_VEHICLE_STATUS = ['available' => 'Disponible', 'maintenance' => 'En entretien', 'retired' => 'Retirée'];
const CAR_BOOKING_STATUS = [
    'pending' => ['En attente', 'warn'], 'confirmed' => ['Confirmée', 'ok'], 'picked_up' => ['En cours', 'info'],
    'returned' => ['Terminée', 'ok'], 'cancelled' => ['Annulée', 'off'], 'refused' => ['Refusée', 'off'],
];
/** Options facturées par jour : clé => [libellé, colonne de car_rental_settings]. */
const CAR_EXTRAS = [
    'gps' => ['GPS', 'gps_per_day'],
    'child_seat' => ['Siège enfant', 'child_seat_per_day'],
    'extra_driver' => ['Conducteur supplémentaire', 'extra_driver_per_day'],
    'full_insurance' => ['Assurance tous risques sans franchise', 'full_insurance_per_day'],
];
/** Lieu de remise : clé => [libellé, colonne du frais fixe (null = gratuit)]. */
const CAR_PLACES = [
    'agency' => ['À l’agence', null],
    'airport' => ['À l’aéroport', 'airport_fee'],
    'hotel' => ['À l’hôtel ou à domicile', 'hotel_delivery_fee'],
];
const CAR_MAX_DAYS = 90;

/* ---------------------------------------------------------------------
 * Réglages de l'agence
 * ------------------------------------------------------------------- */

function car_settings(PDO $db, int $businessId): array
{
    $query = $db->prepare('SELECT * FROM car_rental_settings WHERE business_id = ?');
    $query->execute([$businessId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: [
        'business_id' => $businessId, 'currency' => 'MAD', 'gps_per_day' => null, 'child_seat_per_day' => null,
        'extra_driver_per_day' => null, 'full_insurance_per_day' => null, 'airport_fee' => null,
        'hotel_delivery_fee' => null, 'min_rental_days' => 1, 'min_notice_hours' => 4,
    ];
}

function car_save_settings(PDO $db, int $businessId, array $input): void
{
    $errors = [];
    $values = [];
    foreach (CAR_EXTRAS as [$label, $column]) $values[$column] = module_money($input, $column, $label . ' (par jour)', false, $errors);
    $values['airport_fee'] = module_money($input, 'airport_fee', 'Frais aéroport', false, $errors);
    $values['hotel_delivery_fee'] = module_money($input, 'hotel_delivery_fee', 'Frais de livraison', false, $errors);
    $minDays = module_int($input, 'min_rental_days', 'Durée minimum', 1, 30, true, $errors);
    $notice = module_int($input, 'min_notice_hours', 'Délai avant la prise', 0, 720, true, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    $db->prepare('INSERT INTO car_rental_settings (business_id, gps_per_day, child_seat_per_day, extra_driver_per_day,
            full_insurance_per_day, airport_fee, hotel_delivery_fee, min_rental_days, min_notice_hours)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE gps_per_day = VALUES(gps_per_day), child_seat_per_day = VALUES(child_seat_per_day),
            extra_driver_per_day = VALUES(extra_driver_per_day), full_insurance_per_day = VALUES(full_insurance_per_day),
            airport_fee = VALUES(airport_fee), hotel_delivery_fee = VALUES(hotel_delivery_fee),
            min_rental_days = VALUES(min_rental_days), min_notice_hours = VALUES(min_notice_hours)')
        ->execute([$businessId, $values['gps_per_day'], $values['child_seat_per_day'], $values['extra_driver_per_day'],
            $values['full_insurance_per_day'], $values['airport_fee'], $values['hotel_delivery_fee'], $minDays, $notice]);
}

/* ---------------------------------------------------------------------
 * Flotte
 * ------------------------------------------------------------------- */

/**
 * Modèle et teinte choisis dans le formulaire.
 * @return array{catalog_key:?string,brand:string,model:string,body_style:string,color_name:string,color_hex:string}
 */
function car_read_look(array $input, array &$errors): array
{
    $key = module_input($input, 'catalog_key') ?? '';
    $catalog = car_catalog_model($key === '' ? null : $key);
    if ($key !== '' && $catalog === null) $errors[] = 'Modèle inconnu : choisissez-le dans la liste ou « Autre modèle ».';
    if ($catalog !== null) {
        $brand = $catalog['brand'];
        $model = $catalog['model'];
        $style = $catalog['body_style'];
    } else {
        $brand = module_text($input, 'brand', 'Marque', 60, true, $errors);
        $model = module_text($input, 'model', 'Modèle', 60, true, $errors);
        $style = module_choice($input, 'body_style', array_keys(CAR_BODY_STYLES), '');
        if ($style === '') $errors[] = 'Choisissez le type de carrosserie de la voiture.';
    }
    $colorName = '';
    $colorHex = '';
    try {
        [$colorName, $colorHex] = car_resolve_color($catalog['key'] ?? null, trim((string)(module_input($input, 'color_name') ?? '')));
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
    return ['catalog_key' => $catalog['key'] ?? null, 'brand' => $brand, 'model' => $model, 'body_style' => $style,
        'color_name' => $colorName, 'color_hex' => $colorHex];
}

function car_add_vehicle(PDO $db, int $businessId, array $input, ?int $editId = null): int
{
    $errors = [];
    $look = car_read_look($input, $errors);
    $brand = $look['brand'];
    $model = $look['model'];
    $year = module_int($input, 'model_year', 'Année', 1990, (int)gmdate('Y') + 1, false, $errors);
    $category = module_choice($input, 'category', array_keys(CAR_CATEGORIES), 'city');
    $transmission = module_choice($input, 'transmission', array_keys(CAR_TRANSMISSIONS), 'manual');
    $fuel = module_choice($input, 'fuel', array_keys(CAR_FUELS), 'diesel');
    $seats = module_int($input, 'seats', 'Places', 1, 30, true, $errors);
    $plate = mb_strtoupper(module_text($input, 'plate_number', 'Immatriculation', 20, true, $errors));
    $mileage = module_int($input, 'mileage_km', 'Kilométrage', 0, 2000000, false, $errors) ?? 0;
    $price = module_money($input, 'daily_price', 'Prix par jour', true, $errors);
    if ($price !== null && module_cents($price) <= 0) $errors[] = 'Le prix par jour doit être supérieur à zéro.';
    $deposit = module_money($input, 'deposit_amount', 'Caution', false, $errors) ?? '0.00';
    $km = module_int($input, 'included_km_per_day', 'Kilomètres inclus par jour', 50, 2000, false, $errors);
    $age = module_int($input, 'min_driver_age', 'Âge minimum', 18, 30, false, $errors) ?? 21;
    $license = module_int($input, 'min_license_years', 'Années de permis', 0, 10, false, $errors) ?? 2;
    $city = module_text($input, 'city', 'Ville', 100, false, $errors);
    $ac = ($input['has_air_conditioning'] ?? '') === '1' ? 1 : 0;
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    $exists = $db->prepare('SELECT 1 FROM car_rental_vehicles WHERE business_id = ? AND plate_number = ? AND id <> ?');
    $exists->execute([$businessId, $plate, $editId ?? 0]);
    if ($exists->fetchColumn()) throw new ModuleException("Une voiture immatriculée « {$plate} » existe déjà dans votre flotte.");

    if ($editId !== null) return module_update_row($db, 'car_rental_vehicles', $businessId, $editId, $look + ['model_year' => $year, 'category' => $category, 'transmission' => $transmission, 'fuel' => $fuel,
        'seats' => $seats, 'has_air_conditioning' => $ac, 'plate_number' => $plate, 'mileage_km' => $mileage, 'daily_price' => $price, 'deposit_amount' => $deposit, 'included_km_per_day' => $km,
        'min_driver_age' => $age, 'min_license_years' => $license, 'city' => $city === '' ? null : $city]);
    $db->prepare('INSERT INTO car_rental_vehicles (public_id, business_id, brand, model, model_year, catalog_key, body_style,
            color_name, color_hex, category, transmission, fuel,
            seats, has_air_conditioning, plate_number, mileage_km, daily_price, deposit_amount, currency, included_km_per_day,
            min_driver_age, min_license_years, city)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([module_uuid(), $businessId, $brand, $model, $year, $look['catalog_key'], $look['body_style'],
            $look['color_name'], $look['color_hex'], $category, $transmission, $fuel, $seats, $ac, $plate,
            $mileage, $price, $deposit, car_settings($db, $businessId)['currency'], $km, $age, $license, $city === '' ? null : $city]);
    return (int)$db->lastInsertId();
}

/** Corrige le modèle et la teinte d'une voiture déjà dans la flotte. */
function car_set_vehicle_look(PDO $db, int $businessId, int $vehicleId, array $input): void
{
    $check = $db->prepare('SELECT 1 FROM car_rental_vehicles WHERE id = ? AND business_id = ?');
    $check->execute([$vehicleId, $businessId]);
    if (!$check->fetchColumn()) throw new ModuleException('Voiture introuvable.', 404);
    $errors = [];
    $look = car_read_look($input, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $db->prepare('UPDATE car_rental_vehicles SET brand = ?, model = ?, catalog_key = ?, body_style = ?, color_name = ?, color_hex = ?
        WHERE id = ? AND business_id = ?')
        ->execute([$look['brand'], $look['model'], $look['catalog_key'], $look['body_style'], $look['color_name'], $look['color_hex'], $vehicleId, $businessId]);
}

function car_set_vehicle_status(PDO $db, int $businessId, int $vehicleId, string $status): void
{
    if (!isset(CAR_VEHICLE_STATUS[$status])) throw new ModuleException('État inconnu.');
    $check = $db->prepare('SELECT 1 FROM car_rental_vehicles WHERE id = ? AND business_id = ?');
    $check->execute([$vehicleId, $businessId]);
    if (!$check->fetchColumn()) throw new ModuleException('Voiture introuvable.', 404);
    $db->prepare('UPDATE car_rental_vehicles SET status = ? WHERE id = ? AND business_id = ?')->execute([$status, $vehicleId, $businessId]);
}

/** Flotte avec, pour chaque voiture, la location en cours et la prochaine. */
function car_fleet(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT v.*,
            (SELECT b.return_at FROM car_rental_bookings b WHERE b.vehicle_id = v.id AND b.status = 'picked_up' ORDER BY b.return_at LIMIT 1) AS out_until,
            (SELECT b.pickup_at FROM car_rental_bookings b WHERE b.vehicle_id = v.id AND b.status IN ('pending','confirmed')
                AND b.pickup_at >= UTC_TIMESTAMP() ORDER BY b.pickup_at LIMIT 1) AS next_pickup
        FROM car_rental_vehicles v WHERE v.business_id = ? AND v.status <> 'retired'
        ORDER BY v.status = 'available' DESC, v.brand, v.model");
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function car_fleet_stats(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT
            (SELECT COUNT(*) FROM car_rental_vehicles WHERE business_id = ? AND status <> 'retired') AS vehicles,
            (SELECT COUNT(*) FROM car_rental_bookings WHERE business_id = ? AND status = 'picked_up') AS out_now,
            (SELECT COUNT(*) FROM car_rental_bookings WHERE business_id = ? AND status = 'pending') AS pending,
            (SELECT COALESCE(SUM(total_price), 0) FROM car_rental_bookings WHERE business_id = ?
                AND status IN ('confirmed','picked_up','returned') AND pickup_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')) AS month_revenue");
    $query->execute([$businessId, $businessId, $businessId, $businessId]);
    return $query->fetch(PDO::FETCH_ASSOC);
}

function car_label(array $vehicle): string
{
    return trim($vehicle['brand'] . ' ' . $vehicle['model']);
}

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

function car_is_free(PDO $db, int $vehicleId, string $pickupUtc, string $returnUtc): bool
{
    $query = $db->prepare("SELECT 1 FROM car_rental_bookings WHERE vehicle_id = ?
        AND status IN ('pending','confirmed','picked_up') AND pickup_at < ? AND return_at > ? LIMIT 1");
    $query->execute([$vehicleId, $returnUtc, $pickupUtc]);
    return !$query->fetchColumn();
}

/** Âge (en années pleines) à une date donnée. */
function car_years_between(string $fromDate, string $toDateTime): int
{
    return (new DateTimeImmutable($fromDate))->diff(new DateTimeImmutable(substr($toDateTime, 0, 10)))->y;
}

/**
 * Crée la demande de location. Renvoie le public_id de la réservation.
 * Toute la vérification (disponibilité, âge, permis, prix) est faite ici, dans une transaction.
 */
function car_book(PDO $db, int $userId, string $vehiclePublicId, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($userId, $vehiclePublicId, $input): string {
        $vehicle = car_public_vehicle($db, $vehiclePublicId, true);
        if (!$vehicle) throw new ModuleException('Cette voiture n’est plus disponible.', 404);
        $settings = car_settings($db, (int)$vehicle['business_id']);

        $errors = [];
        [$pickupUtc, $returnUtc, $days] = car_read_period($input, (string)$vehicle['time_zone'], $errors);
        $driver = module_text($input, 'driver_name', 'Nom du conducteur', 150, true, $errors);
        $birth = module_datetime($input, 'driver_birth_date', 'Date de naissance', true, $errors);
        $licenseNumber = mb_strtoupper(module_text($input, 'license_number', 'Numéro de permis', 40, true, $errors));
        $licenseDate = module_datetime($input, 'license_issued_on', 'Date d’obtention du permis', true, $errors);
        $phone = module_text($input, 'contact_phone', 'Téléphone', 30, true, $errors);
        if ($phone !== '' && preg_match('/\A\+?[0-9 ().-]{6,30}\z/D', $phone) !== 1) $errors[] = 'Numéro de téléphone invalide.';
        $places = car_available_places($settings);
        $place = module_choice($input, 'pickup_place', array_keys($places), 'agency');
        $address = module_text($input, 'delivery_address', 'Adresse ou numéro de vol', 255, $place !== 'agency', $errors);
        $extraKeys = array_values(array_filter((array)($input['extras'] ?? []), 'is_string'));

        if ($pickupUtc !== null) {
            $earliest = gmdate('Y-m-d H:i:s', time() + 3600 * (int)$settings['min_notice_hours']);
            if ($pickupUtc < $earliest) $errors[] = 'L’agence demande au moins ' . (int)$settings['min_notice_hours'] . ' h avant la prise du véhicule.';
            if ($days < (int)$settings['min_rental_days']) $errors[] = 'Durée minimum : ' . (int)$settings['min_rental_days'] . ' jour(s).';
            if ($birth !== null && car_years_between($birth, $pickupUtc) < (int)$vehicle['min_driver_age']) {
                $errors[] = 'Le conducteur doit avoir au moins ' . (int)$vehicle['min_driver_age'] . ' ans pour cette voiture.';
            }
            if ($licenseDate !== null && car_years_between($licenseDate, $pickupUtc) < (int)$vehicle['min_license_years']) {
                $errors[] = 'Le permis doit avoir au moins ' . (int)$vehicle['min_license_years'] . ' an(s) pour cette voiture.';
            }
        }
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));
        if (!car_is_free($db, (int)$vehicle['id'], $pickupUtc, $returnUtc)) {
            throw new ModuleException('Cette voiture vient d’être réservée sur ces dates. Choisissez d’autres dates ou une autre voiture.', 409);
        }

        $quote = car_quote($vehicle, $settings, $days, $extraKeys, $place);
        $publicId = module_uuid();
        $db->prepare('INSERT INTO car_rental_bookings (public_id, business_id, vehicle_id, client_user_id, pickup_at, return_at,
                rental_days, pickup_place, delivery_address, driver_name, driver_birth_date, license_number, license_issued_on,
                contact_phone, extras_json, daily_price, rental_amount, extras_amount, total_price, deposit_amount, currency)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$publicId, $vehicle['business_id'], $vehicle['id'], $userId, $pickupUtc, $returnUtc, $days, $place,
                $address === '' ? null : $address, $driver, substr($birth, 0, 10), $licenseNumber, substr($licenseDate, 0, 10), $phone,
                $quote['lines'] === [] ? null : json_encode($quote['lines'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $vehicle['daily_price'], $quote['rent'], $quote['extras'], $quote['total'], $vehicle['deposit_amount'], $vehicle['currency']]);

        module_notify($db, (int)$vehicle['owner_user_id'], (int)$vehicle['business_id'], 'new_reservation_request',
            'Nouvelle demande de location', car_label($vehicle) . ' · ' . $days . ' jour(s)',
            'modules/37-car-rental/rentals.php?business=' . $vehicle['business_public_id']);
        return $publicId;
    });
}

function car_client_bookings(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT r.*, v.brand, v.model, v.category, v.color_name, v.color_hex, b.display_name, b.time_zone, b.city AS business_city
        FROM car_rental_bookings r
        INNER JOIN car_rental_vehicles v ON v.id = r.vehicle_id
        INNER JOIN businesses b ON b.id = r.business_id
        WHERE r.client_user_id = ? ORDER BY r.pickup_at DESC LIMIT 100');
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Le client annule : demande en attente, ou location confirmée plus de 24 h avant la prise. */
function car_client_cancel(PDO $db, int $userId, string $bookingPublicId): void
{
    module_transaction($db, static function (PDO $db) use ($userId, $bookingPublicId): void {
        $query = $db->prepare('SELECT id, status, pickup_at FROM car_rental_bookings WHERE public_id = ? AND client_user_id = ? FOR UPDATE');
        $query->execute([strtolower($bookingPublicId), $userId]);
        $booking = $query->fetch(PDO::FETCH_ASSOC);
        if (!$booking) throw new ModuleException('Location introuvable.', 404);
        $limit = gmdate('Y-m-d H:i:s', time() + 86400);
        $allowed = $booking['status'] === 'pending' || ($booking['status'] === 'confirmed' && $booking['pickup_at'] > $limit);
        if (!$allowed) throw new ModuleException('Cette location ne peut plus être annulée en ligne. Contactez l’agence.');
        $db->prepare("UPDATE car_rental_bookings SET status = 'cancelled' WHERE id = ?")->execute([$booking['id']]);
    });
}

/* ---------------------------------------------------------------------
 * Côté agence : suivi des locations
 * ------------------------------------------------------------------- */

const CAR_AGENCY_FILTERS = ['todo' => 'À traiter', 'upcoming' => 'À venir', 'out' => 'En cours', 'done' => 'Terminées', 'all' => 'Toutes'];

function car_agency_bookings(PDO $db, int $businessId, string $filter): array
{
    $where = match ($filter) {
        'todo' => "r.status = 'pending'",
        'upcoming' => "r.status = 'confirmed'",
        'out' => "r.status = 'picked_up'",
        'done' => "r.status IN ('returned','cancelled','refused')",
        default => '1 = 1',
    };
    $order = in_array($filter, ['done', 'all'], true) ? 'r.pickup_at DESC' : 'r.pickup_at ASC';
    $query = $db->prepare("SELECT r.*, v.brand, v.model, v.plate_number, v.mileage_km, u.first_name, u.last_name, u.email
        FROM car_rental_bookings r
        INNER JOIN car_rental_vehicles v ON v.id = r.vehicle_id
        INNER JOIN users u ON u.id = r.client_user_id
        WHERE r.business_id = ? AND {$where} ORDER BY {$order} LIMIT 200");
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Fait avancer une location : confirm, refuse, pickup (remise des clés), return (retour).
 * Renvoie le message à afficher.
 */
function car_agency_update(PDO $db, int $businessId, int $bookingId, string $action, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($businessId, $bookingId, $action, $input): string {
        $query = $db->prepare('SELECT r.*, v.brand, v.model, v.mileage_km FROM car_rental_bookings r
            INNER JOIN car_rental_vehicles v ON v.id = r.vehicle_id
            WHERE r.id = ? AND r.business_id = ? FOR UPDATE');
        $query->execute([$bookingId, $businessId]);
        $booking = $query->fetch(PDO::FETCH_ASSOC);
        if (!$booking) throw new ModuleException('Location introuvable.', 404);

        $errors = [];
        $note = module_text($input, 'agency_note', 'Message', 500, false, $errors);
        $expected = ['confirm' => 'pending', 'refuse' => 'pending', 'pickup' => 'confirmed', 'return' => 'picked_up'][$action] ?? null;
        if ($expected === null) throw new ModuleException('Action inconnue.');
        if ($booking['status'] !== $expected) throw new ModuleException('Cette location a déjà changé d’état. Rechargez la page.', 409);

        $label = car_label($booking);
        switch ($action) {
            case 'confirm':
                $db->prepare("UPDATE car_rental_bookings SET status = 'confirmed', agency_note = ? WHERE id = ?")->execute([$note ?: null, $bookingId]);
                module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_confirmed',
                    'Location confirmée', $label . ' vous attend.' . ($note ? ' · ' . $note : ''), 'modules/37-car-rental/mine.php');
                return 'Location confirmée : le client est prévenu.';
            case 'refuse':
                $db->prepare("UPDATE car_rental_bookings SET status = 'refused', agency_note = ? WHERE id = ?")->execute([$note ?: null, $bookingId]);
                module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_refused',
                    'Location refusée', $label . ($note ? ' · ' . $note : ''), 'modules/37-car-rental/mine.php');
                return 'Demande refusée.';
            case 'pickup':
                $km = module_int($input, 'mileage', 'Kilométrage au départ', 0, 2000000, true, $errors);
                if ($errors !== []) throw new ModuleException(implode(' ', $errors));
                $db->prepare("UPDATE car_rental_bookings SET status = 'picked_up', mileage_out = ? WHERE id = ?")->execute([$km, $bookingId]);
                return 'Clés remises : bonne route au client !';
            default: // return
                $km = module_int($input, 'mileage', 'Kilométrage au retour', 0, 2000000, true, $errors);
                if ($km !== null && $booking['mileage_out'] !== null && $km < (int)$booking['mileage_out']) {
                    $errors[] = 'Le kilométrage au retour ne peut pas être inférieur à celui du départ (' . (int)$booking['mileage_out'] . ' km).';
                }
                if ($errors !== []) throw new ModuleException(implode(' ', $errors));
                $db->prepare("UPDATE car_rental_bookings SET status = 'returned', mileage_in = ? WHERE id = ?")->execute([$km, $bookingId]);
                $db->prepare('UPDATE car_rental_vehicles SET mileage_km = GREATEST(mileage_km, ?) WHERE id = ?')->execute([$km, $booking['vehicle_id']]);
                return 'Retour enregistré. Le kilométrage de la voiture est à jour.';
        }
    });
}

/** Étapes affichées au client et à l'agence. */
function car_steps(string $status): array
{
    $steps = ['pending' => 'Demande', 'confirmed' => 'Confirmée', 'picked_up' => 'En route', 'returned' => 'Rendue'];
    $order = array_keys($steps);
    $position = array_search($status, $order, true);
    $result = [];
    foreach ($steps as $key => $label) {
        $index = array_search($key, $order, true);
        $state = $position === false ? '' : ($index < $position || $status === 'returned' ? 'is-done' : ($index === $position ? 'is-current' : ''));
        $result[] = [$label, $state];
    }
    return $result;
}

function car_steps_html(string $status): string
{
    if (in_array($status, ['cancelled', 'refused'], true)) return '';
    $html = '<ol class="module-steps" aria-label="Avancement">';
    foreach (car_steps($status) as [$label, $state]) {
        $html .= '<li class="' . $state . '"' . ($state === 'is-current' ? ' aria-current="step"' : '') . '><span>' . module_h($label) . '</span></li>';
    }
    return $html . '</ol>';
}
