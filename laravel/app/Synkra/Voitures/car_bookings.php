<?php
declare(strict_types=1);

/** Voitures : réservations, côté client puis côté agence. */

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
            $local = static fn(string $utc): string => module_format_datetime($utc, (string)$vehicle['time_zone']);
            throw new ModuleException(already_booked($userId, (int)$vehicle['business_id'], car_label($vehicle), 'entre le ' . $local($pickupUtc) . ' et le ' . $local($returnUtc),
                'Choisissez d’autres dates ou une autre voiture.', route('cars.book') . '?vehicle=' . $vehicle['public_id']), 409);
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
            route('cars.rentals') . '?business=' . $vehicle['business_public_id']);
        promo_apply_order($db, (int)$vehicle['business_id'], $userId, $input, 'car_rental_bookings', $publicId);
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
                    'Location confirmée', $label . ' vous attend.' . ($note ? ' · ' . $note : ''), route('cars.mine'));
                return 'Location confirmée : le client est prévenu.';
            case 'refuse':
                $db->prepare("UPDATE car_rental_bookings SET status = 'refused', agency_note = ? WHERE id = ?")->execute([$note ?: null, $bookingId]);
                module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_refused',
                    'Location refusée', $label . ($note ? ' · ' . $note : ''), route('cars.mine'));
                return 'Demande refusée.';
            case 'pickup':
                $km = module_int($input, 'mileage', 'Kilométrage au départ', 0, 2000000, true, $errors);
                if ($errors !== []) throw new ModuleException(implode(' ', $errors));
                $db->prepare("UPDATE car_rental_bookings SET status = 'picked_up', mileage_out = ? WHERE id = ?")->execute([$km, $bookingId]);
                module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_confirmed', 'Véhicule remis', $label . ' : bonne route !', route('cars.mine'));
                return 'Clés remises : bonne route au client !';
            default: // return
                $km = module_int($input, 'mileage', 'Kilométrage au retour', 0, 2000000, true, $errors);
                if ($km !== null && $booking['mileage_out'] !== null && $km < (int)$booking['mileage_out']) {
                    $errors[] = 'Le kilométrage au retour ne peut pas être inférieur à celui du départ (' . (int)$booking['mileage_out'] . ' km).';
                }
                if ($errors !== []) throw new ModuleException(implode(' ', $errors));
                $db->prepare("UPDATE car_rental_bookings SET status = 'returned', mileage_in = ? WHERE id = ?")->execute([$km, $bookingId]);
                $db->prepare('UPDATE car_rental_vehicles SET mileage_km = GREATEST(mileage_km, ?) WHERE id = ?')->execute([$km, $booking['vehicle_id']]);
                order_finished_notify($db, (int)$booking['client_user_id'], $businessId, $label);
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
