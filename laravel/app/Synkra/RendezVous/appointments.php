<?php
declare(strict_types=1);

/**
 * Module 42 — Rendez-vous : fonctions métier.
 *
 * Sert trois activités qui se réservent à l'heure : le hammam et le spa,
 * le studio photo, le chauffeur privé (transferts aéroport, mise à disposition).
 *
 * Créneaux : calculés à la volée à partir des horaires (heure locale de l'entreprise),
 * du pas (30 min…) et de la durée de la prestation. Un créneau est libre si les
 * rendez-vous qui le chevauchent sont moins nombreux que la capacité.
 * La réservation verrouille la ligne de réglages (FOR UPDATE) : deux clients
 * ne peuvent pas prendre la dernière cabine au même moment.
 */

const APPT_STATUS = [
    'pending' => ['En attente', 'warn'], 'confirmed' => ['Confirmé', 'ok'], 'completed' => ['Terminé', 'info'],
    'cancelled' => ['Annulé', 'off'], 'refused' => ['Refusé', 'off'], 'no_show' => ['Absent', 'off'],
];
const APPT_FILTERS = ['todo' => 'À confirmer', 'upcoming' => 'À venir', 'done' => 'Passés', 'all' => 'Tous'];
const APPT_DAYS = ['Dim.', 'Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.'];
const APPT_CANCEL_HOURS = 6;
const APPT_ACTIVE = "('pending','confirmed')";

/** Les trois services, chacun sur sa propre page (browse.php?type=…). */
const APPT_CATEGORIES = [
    'hammam_spa' => ['title' => 'Hammam et spa', 'icon' => 'drop',
        'subtitle' => 'Hammam, gommage au savon noir, massage à l’argan : choisissez votre heure.', 'empty' => 'Aucun hammam trouvé'],
    'photo_studio' => ['title' => 'Studio photo', 'icon' => 'camera',
        'subtitle' => 'Séance en famille, portrait professionnel, photos de bébé ou enregistrement : choisissez votre heure.', 'empty' => 'Aucun studio trouvé'],
    'driver_service' => ['title' => 'Chauffeur privé', 'icon' => 'car',
        'subtitle' => 'Transfert aéroport ou chauffeur à la journée : il vous attend à l’heure dite.', 'empty' => 'Aucun chauffeur trouvé'],
];

/** Service demandé dans l'adresse (hammam par défaut). */
function appt_category(?string $type): string
{
    return isset(APPT_CATEGORIES[$type]) ? (string)$type : 'hammam_spa';
}

/** Vocabulaire et icône selon l'activité. */
function appt_vocab(string $typeKey): array
{
    return match ($typeKey) {
        'photo_studio' => ['icon' => 'camera', 'unit' => 'plateau(x)', 'people' => 'Personnes sur la photo', 'title' => 'Studio photo'],
        'driver_service' => ['icon' => 'car', 'unit' => 'véhicule(s)', 'people' => 'Passagers', 'title' => 'Chauffeur privé'],
        default => ['icon' => 'drop', 'unit' => 'cabine(s)', 'people' => 'Personnes', 'title' => 'Hammam et spa'],
    };
}

/* ---------------------------------------------------------------------
 * Réglages et prestations (côté professionnel)
 * ------------------------------------------------------------------- */

function appt_settings(PDO $db, int $businessId): array
{
    $query = $db->prepare('SELECT * FROM appointment_settings WHERE business_id = ?');
    $query->execute([$businessId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: ['business_id' => $businessId, 'capacity' => 1, 'slot_step_minutes' => 30, 'opens_at' => '09:00:00',
        'closes_at' => '20:00:00', 'closed_days' => '', 'min_notice_hours' => 2, 'booking_days_ahead' => 30, 'auto_confirm' => 0, 'women_hours' => null, 'men_hours' => null, 'languages' => null, 'is_new' => true];
}

/** @return int[] jours fermés (0 = dimanche) */
function appt_closed_days(array $settings): array
{
    return array_map('intval', array_filter(explode(',', (string)$settings['closed_days']), static fn($d) => $d !== ''));
}

function appt_save_settings(PDO $db, int $businessId, array $input): void
{
    $errors = [];
    $capacity = module_int($input, 'capacity', 'Capacité', 1, 50, true, $errors);
    $step = module_int($input, 'slot_step_minutes', 'Pas des créneaux', 10, 240, true, $errors);
    $notice = module_int($input, 'min_notice_hours', 'Délai minimum', 0, 240, true, $errors);
    $ahead = module_int($input, 'booking_days_ahead', 'Réservation jusqu’à', 1, 180, true, $errors);
    $times = [];
    foreach (['opens_at' => 'Ouverture', 'closes_at' => 'Fermeture'] as $key => $label) {
        $raw = (string)(module_input($input, $key) ?? '');
        if (preg_match('/\A([01][0-9]|2[0-3]):[0-5][0-9]\z/D', $raw) !== 1) $errors[] = $label . ' : heure invalide (HH:MM).';
        $times[$key] = $raw . ':00';
    }
    if (count($times) === 2 && $times['closes_at'] <= $times['opens_at']) $errors[] = 'La fermeture doit être après l’ouverture.';
    $closed = [];
    foreach ((array)($input['closed_days'] ?? []) as $day) {
        if (is_string($day) && preg_match('/\A[0-6]\z/D', $day) === 1) $closed[(int)$day] = (int)$day;
    }
    ksort($closed);
    if (count($closed) === 7) $errors[] = 'Gardez au moins un jour ouvert.';
    $womenHours = module_text($input, 'women_hours', 'Horaires femmes', 150, false, $errors);
    $menHours = module_text($input, 'men_hours', 'Horaires hommes', 150, false, $errors);
    $languages = module_text($input, 'languages', 'Langues parlées', 120, false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $db->prepare('INSERT INTO appointment_settings (business_id, capacity, slot_step_minutes, opens_at, closes_at, closed_days, min_notice_hours,
            booking_days_ahead, auto_confirm, women_hours, men_hours, languages) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE capacity = VALUES(capacity), slot_step_minutes = VALUES(slot_step_minutes), opens_at = VALUES(opens_at),
            closes_at = VALUES(closes_at), closed_days = VALUES(closed_days), min_notice_hours = VALUES(min_notice_hours),
            booking_days_ahead = VALUES(booking_days_ahead), auto_confirm = VALUES(auto_confirm), women_hours = VALUES(women_hours), men_hours = VALUES(men_hours), languages = VALUES(languages)')
        ->execute([$businessId, $capacity, $step, $times['opens_at'], $times['closes_at'], implode(',', $closed), $notice, $ahead,
            ($input['auto_confirm'] ?? '') === '1' ? 1 : 0, $womenHours ?: null, $menHours ?: null, $languages ?: null]);
}

/** Ce que comprend une prestation : un élément par ligne. */
function appt_includes(?string $includes): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)$includes) ?: [])));
}

/** Caractéristiques d'une prestation à afficher : [[icône, texte], …]. */
function appt_service_specs(array $service): array
{
    $specs = [['clock', (int)$service['duration_minutes'] . ' min']];
    if (!empty($service['vehicle'])) $specs[] = ['car', (string)$service['vehicle']];
    if ((int)($service['needs_address'] ?? 0) === 1) $specs[] = ['tag', 'Prix fixe, sans compteur'];
    if (!empty($service['photos_count'])) $specs[] = ['camera', (int)$service['photos_count'] . ' photo' . ((int)$service['photos_count'] > 1 ? 's' : '') . ' retouchée' . ((int)$service['photos_count'] > 1 ? 's' : '')];
    if (isset($service['delivery_days']) && $service['delivery_days'] !== null) {
        $d = (int)$service['delivery_days'];
        $specs[] = ['send', $d === 0 ? 'Livrées le jour même' : 'Livrées en ' . $d . ' jour' . ($d > 1 ? 's' : '')];
    }
    return $specs;
}

function appt_add_service(PDO $db, int $businessId, array $input, ?int $editId = null): int
{
    $errors = [];
    $name = module_text($input, 'name', 'Nom', 120, true, $errors);
    $description = module_text($input, 'description', 'Description', 500, false, $errors);
    $duration = module_int($input, 'duration_minutes', 'Durée', 10, 720, true, $errors);
    $price = module_money($input, 'price', 'Prix', true, $errors);
    $includes = module_text($input, 'includes', 'Ce qui est compris', 1500, false, $errors);
    if (count(appt_includes($includes)) > 15) $errors[] = 'Indiquez 15 éléments compris au maximum.';
    $photos = module_int($input, 'photos_count', 'Photos retouchées', 1, 1000, false, $errors);
    $delivery = module_int($input, 'delivery_days', 'Délai de livraison', 0, 120, false, $errors);
    $vehicle = module_text($input, 'vehicle', 'Véhicule', 150, false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    if ($editId !== null) return module_update_row($db, 'appointment_services', $businessId, $editId, ['name' => $name, 'description' => $description ?: null, 'duration_minutes' => $duration,
        'price' => $price, 'needs_address' => ($input['needs_address'] ?? '') === '1' ? 1 : 0, 'includes' => $includes ?: null, 'is_pack' => ($input['is_pack'] ?? '') === '1' ? 1 : 0,
        'photos_count' => $photos, 'delivery_days' => $delivery, 'vehicle' => $vehicle ?: null]);
    $db->prepare('INSERT IGNORE INTO appointment_settings (business_id) VALUES (?)')->execute([$businessId]);
    $db->prepare('INSERT INTO appointment_services (public_id, business_id, name, description, duration_minutes, price, needs_address,
            includes, is_pack, photos_count, delivery_days, vehicle) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([module_uuid(), $businessId, $name, $description ?: null, $duration, $price, ($input['needs_address'] ?? '') === '1' ? 1 : 0,
            $includes ?: null, ($input['is_pack'] ?? '') === '1' ? 1 : 0, $photos, $delivery, $vehicle ?: null]);
    return (int)$db->lastInsertId();
}

function appt_toggle_service(PDO $db, int $businessId, int $serviceId): string
{
    $check = $db->prepare('SELECT is_active FROM appointment_services WHERE id = ? AND business_id = ?');
    $check->execute([$serviceId, $businessId]);
    $active = $check->fetchColumn();
    if ($active === false) throw new ModuleException('Prestation introuvable.', 404);
    $db->prepare('UPDATE appointment_services SET is_active = 1 - is_active WHERE id = ?')->execute([$serviceId]);
    return (int)$active === 1 ? 'Prestation retirée de la réservation en ligne.' : 'Prestation de nouveau proposée.';
}

function appt_services(PDO $db, int $businessId, bool $onlyActive): array
{
    $query = $db->prepare("SELECT s.*, (SELECT COUNT(*) FROM appointments a WHERE a.service_id = s.id AND a.status IN " . APPT_ACTIVE . "
            AND a.starts_at > UTC_TIMESTAMP()) AS upcoming
        FROM appointment_services s WHERE s.business_id = ?" . ($onlyActive ? ' AND s.is_active = 1' : '') . ' ORDER BY s.is_active DESC, s.price');
    $query->execute([$businessId]);
    $services = $query->fetchAll(PDO::FETCH_ASSOC);
    if (!$onlyActive) return $services;
    $services = module_popular_mark($db, $services, "SELECT service_id FROM appointments WHERE business_id = ? AND status = 'completed' GROUP BY service_id", $businessId);
    return offers_apply($db, 'appointment_service', $services, 'price');
}

/* ---------------------------------------------------------------------
 * Créneaux
 * ------------------------------------------------------------------- */

/** Jours réservables (dates locales) à partir d'aujourd'hui. @return string[] */
function appt_bookable_days(array $settings, string $timeZone, int $count = 14): array
{
    $closed = appt_closed_days($settings);
    $days = [];
    $day = new DateTimeImmutable('today', new DateTimeZone($timeZone));
    $last = $day->modify('+' . (int)$settings['booking_days_ahead'] . ' days');
    while (count($days) < $count && $day <= $last) {
        if (!in_array((int)$day->format('w'), $closed, true)) $days[] = $day->format('Y-m-d');
        $day = $day->modify('+1 day');
    }
    return $days;
}

/**
 * Créneaux d'une journée locale pour une prestation.
 * @return list<array{time:string,starts_at:string,ends_at:string,free:bool}>
 */
function appt_slots(PDO $db, array $settings, string $timeZone, array $service, string $localDate): array
{
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $localDate) !== 1) return [];
    $tz = new DateTimeZone($timeZone);
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $localDate, $tz);
    if (!$day || $day->format('Y-m-d') !== $localDate) return [];
    $today = new DateTimeImmutable('today', $tz);
    if ($day < $today || $day > $today->modify('+' . (int)$settings['booking_days_ahead'] . ' days')) return [];
    if (in_array((int)$day->format('w'), appt_closed_days($settings), true)) return [];

    $utc = new DateTimeZone('UTC');
    $duration = (int)$service['duration_minutes'];
    $step = max(10, (int)$settings['slot_step_minutes']);
    $open = new DateTimeImmutable($localDate . ' ' . $settings['opens_at'], $tz);
    $close = new DateTimeImmutable($localDate . ' ' . $settings['closes_at'], $tz);
    $earliest = (new DateTimeImmutable('now', $utc))->modify('+' . (int)$settings['min_notice_hours'] . ' hours');

    $query = $db->prepare('SELECT starts_at, ends_at FROM appointments WHERE business_id = ? AND status IN ' . APPT_ACTIVE . ' AND starts_at < ? AND ends_at > ?');
    $query->execute([(int)$settings['business_id'], $close->setTimezone($utc)->format('Y-m-d H:i:s'), $open->setTimezone($utc)->format('Y-m-d H:i:s')]);
    $taken = $query->fetchAll(PDO::FETCH_ASSOC);

    $slots = [];
    for ($start = $open; $start->modify("+{$duration} minutes") <= $close; $start = $start->modify("+{$step} minutes")) {
        $startUtc = $start->setTimezone($utc);
        if ($startUtc < $earliest) continue;
        $s = $startUtc->format('Y-m-d H:i:s');
        $e = $startUtc->modify("+{$duration} minutes")->format('Y-m-d H:i:s');
        $overlap = 0;
        foreach ($taken as $row) if ($row['starts_at'] < $e && $row['ends_at'] > $s) $overlap++;
        $slots[] = ['time' => $start->format('H:i'), 'starts_at' => $s, 'ends_at' => $e, 'free' => $overlap < (int)$settings['capacity']];
    }
    return $slots;
}

/* ---------------------------------------------------------------------
 * Côté client
 * ------------------------------------------------------------------- */

/** Établissements approuvés avec leurs prestations (d'une seule activité si $typeKey est donné). */
function appt_providers(PDO $db, string $city = '', ?string $typeKey = null): array
{
    $sql = "SELECT b.public_id, b.display_name, b.city, t.name AS type_name, t.type_key, COUNT(s.id) AS services,
            MIN(s.price) AS from_price, MIN(s.currency) AS currency
        FROM businesses b
        INNER JOIN business_types t ON t.id = b.business_type_id
        INNER JOIN appointment_services s ON s.business_id = b.id AND s.is_active = 1
        WHERE b.verification_status = 'approved' AND b.operational_status = 'active'";
    $params = [];
    if ($city !== '') { $sql .= ' AND b.city LIKE ?'; $params[] = '%' . addcslashes($city, '%_\\') . '%'; }
    if ($typeKey !== null) { $sql .= ' AND t.type_key = ?'; $params[] = $typeKey; }
    $query = $db->prepare($sql . ' GROUP BY b.id ORDER BY b.display_name LIMIT 100');
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function appt_book(PDO $db, int $userId, array $business, array $input): array
{
    return module_transaction($db, static function (PDO $db) use ($userId, $business, $input): array {
        $lock = $db->prepare('SELECT * FROM appointment_settings WHERE business_id = ? FOR UPDATE');
        $lock->execute([$business['id']]);
        $settings = $lock->fetch(PDO::FETCH_ASSOC);
        $serviceId = module_input($input, 'service') ?? '';
        $service = null;
        if ($settings && module_is_uuid($serviceId)) {
            $query = $db->prepare('SELECT * FROM appointment_services WHERE public_id = ? AND business_id = ? AND is_active = 1');
            $query->execute([strtolower($serviceId), $business['id']]);
            $service = offers_apply_one($db, 'appointment_service', $query->fetch(PDO::FETCH_ASSOC) ?: null, 'price');
        }
        if (!$service) throw new ModuleException('Cette prestation n’est plus proposée.', 404);

        $errors = [];
        $date = (string)(module_input($input, 'date') ?? '');
        $time = (string)(module_input($input, 'time') ?? '');
        $slot = null;
        foreach (appt_slots($db, $settings, (string)$business['time_zone'], $service, $date) as $candidate) {
            if ($candidate['time'] === $time) $slot = $candidate;
        }
        if (!$slot) $errors[] = 'Choisissez un créneau dans la liste.';
        $people = module_int($input, 'people', 'Personnes', 1, 20, false, $errors) ?? 1;
        $phone = module_text($input, 'contact_phone', 'Téléphone', 30, true, $errors);
        if ($phone !== '' && preg_match('/\A\+?[0-9 ().-]{6,30}\z/D', $phone) !== 1) $errors[] = 'Numéro de téléphone invalide.';
        $needsAddress = (int)$service['needs_address'] === 1;
        $pickup = module_text($input, 'pickup_address', 'Adresse de prise en charge', 200, $needsAddress, $errors);
        $destination = module_text($input, 'destination', 'Destination', 200, $needsAddress, $errors);
        $notes = module_text($input, 'notes', 'Remarques', 500, false, $errors);
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));
        if (!$slot['free']) throw new ModuleException(already_booked($userId, $business['id'], (string)$service['name'],
            'le ' . module_format_datetime($slot['starts_at'], (string)$business['time_zone']), 'Choisissez un autre créneau.', route('appointments.browse') . '?place=' . $business['public_id']), 409);

        $status = (int)$settings['auto_confirm'] === 1 ? 'confirmed' : 'pending';
        $publicId = module_uuid();
        $db->prepare('INSERT INTO appointments (public_id, business_id, service_id, client_user_id, starts_at, ends_at, service_name, price,
                currency, people, pickup_address, destination, contact_phone, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$publicId, $business['id'], $service['id'], $userId, $slot['starts_at'], $slot['ends_at'], $service['name'], $service['price'],
                $service['currency'], $people, $needsAddress ? $pickup : null, $needsAddress ? $destination : null, $phone, $notes ?: null, $status]);
        $when = module_format_datetime($slot['starts_at'], (string)$business['time_zone']);
        module_notify($db, $business['owner_user_id'], $business['id'], 'new_reservation_request',
            $status === 'confirmed' ? 'Nouveau rendez-vous' : 'Rendez-vous à confirmer', $service['name'] . ' · ' . $when,
            route('appointments.agenda') . '?business=' . $business['public_id']);
        if ($status === 'confirmed') module_notify($db, $userId, $business['id'], 'reservation_confirmed', 'Rendez-vous confirmé', $service['name'] . ' · ' . $when, route('appointments.mine'));
        trip_save($db, $publicId, $input);
        promo_apply_order($db, $business['id'], $userId, $input, 'appointments', $publicId);
        return [$publicId, $status];
    });
}

function appt_client_list(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT a.*, b.display_name, b.time_zone, t.type_key FROM appointments a
        INNER JOIN businesses b ON b.id = a.business_id INNER JOIN business_types t ON t.id = b.business_type_id
        WHERE a.client_user_id = ? ORDER BY a.starts_at DESC LIMIT 100');
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function appt_client_cancel(PDO $db, int $userId, string $publicId): void
{
    $query = $db->prepare('UPDATE appointments SET status = \'cancelled\' WHERE public_id = ? AND client_user_id = ? AND status IN ' . APPT_ACTIVE . '
        AND starts_at >= UTC_TIMESTAMP() + INTERVAL ' . APPT_CANCEL_HOURS . ' HOUR');
    $query->execute([strtolower($publicId), $userId]);
    if ($query->rowCount() === 0) throw new ModuleException('Ce rendez-vous ne peut plus être annulé en ligne (moins de ' . APPT_CANCEL_HOURS . ' h avant). Appelez l’établissement.');
}

/* ---------------------------------------------------------------------
 * Agenda (côté professionnel)
 * ------------------------------------------------------------------- */

/** Rendez-vous d'une journée locale. */
function appt_day(PDO $db, int $businessId, string $timeZone, string $localDate): array
{
    $from = module_local_to_utc($localDate . ' 00:00:00', $timeZone);
    $to = module_local_to_utc((new DateTimeImmutable($localDate))->modify('+1 day')->format('Y-m-d') . ' 00:00:00', $timeZone);
    $query = $db->prepare("SELECT a.*, u.first_name, u.last_name FROM appointments a INNER JOIN users u ON u.id = a.client_user_id
        WHERE a.business_id = ? AND a.starts_at >= ? AND a.starts_at < ? AND a.status NOT IN ('cancelled','refused') ORDER BY a.starts_at");
    $query->execute([$businessId, $from, $to]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Demandes en attente (toutes dates à venir). */
function appt_pending(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT a.*, u.first_name, u.last_name FROM appointments a INNER JOIN users u ON u.id = a.client_user_id
        WHERE a.business_id = ? AND a.status = 'pending' AND a.starts_at > UTC_TIMESTAMP() ORDER BY a.starts_at LIMIT 100");
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function appt_update(PDO $db, int $businessId, int $appointmentId, string $action, array $input): string
{
    $errors = [];
    $note = module_text($input, 'business_note', 'Message', 500, false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    [$from, $to, $timeCheck] = match ($action) {
        'confirm' => ['pending', 'confirmed', ''], 'refuse' => ['pending', 'refused', ''],
        'complete' => ['confirmed', 'completed', ' AND starts_at <= UTC_TIMESTAMP()'],
        'no_show' => ['confirmed', 'no_show', ' AND starts_at <= UTC_TIMESTAMP()'],
        default => throw new ModuleException('Action inconnue.'),
    };
    $find = $db->prepare('SELECT client_user_id, service_name, starts_at FROM appointments WHERE id = ? AND business_id = ?');
    $find->execute([$appointmentId, $businessId]);
    $appointment = $find->fetch(PDO::FETCH_ASSOC);
    if (!$appointment) throw new ModuleException('Rendez-vous introuvable.', 404);
    $query = $db->prepare('UPDATE appointments SET status = ?, business_note = COALESCE(?, business_note) WHERE id = ? AND status = ?' . $timeCheck);
    $query->execute([$to, $note ?: null, $appointmentId, $from]);
    if ($query->rowCount() === 0) {
        throw new ModuleException($timeCheck !== '' && $from === 'confirmed' ? 'Le rendez-vous n’a pas encore commencé.' : 'Ce rendez-vous a déjà changé d’état. Rechargez la page.', 409);
    }
    $body = $appointment['service_name'] . ' · ' . module_format_datetime($appointment['starts_at']) . ($note ? ' · ' . $note : '');
    if ($to === 'confirmed') module_notify($db, (int)$appointment['client_user_id'], $businessId, 'reservation_confirmed', 'Rendez-vous confirmé', $body, route('appointments.mine'));
    if ($to === 'refused') module_notify($db, (int)$appointment['client_user_id'], $businessId, 'reservation_refused', 'Rendez-vous refusé', $body, route('appointments.mine'));
    if ($to === 'completed') order_finished_notify($db, (int)$appointment['client_user_id'], $businessId, (string)$appointment['service_name']);
    return ['confirmed' => 'Rendez-vous confirmé : le client est prévenu.', 'refused' => 'Demande refusée.',
        'completed' => 'Rendez-vous terminé.', 'no_show' => 'Absence enregistrée.'][$to];
}
