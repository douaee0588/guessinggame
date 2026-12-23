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
