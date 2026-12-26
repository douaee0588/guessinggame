<?php
declare(strict_types=1);

/** Chef à domicile : réservations, côté client puis côté chef. */

/** Réserve un chef. Renvoie le public_id de la réservation. */
function chef_book(PDO $db, int $userId, array $business, array $input): string
{
    // Hors de la transaction : cette ligne prend un verrou partagé qui bloquerait deux demandes l'une contre l'autre.
    $db->prepare('INSERT IGNORE INTO chef_profiles (business_id) VALUES (?)')->execute([$business['id']]);
    return module_transaction($db, static function (PDO $db) use ($userId, $business, $input): string {
        // Verrouille le profil : deux clients ne peuvent pas prendre la dernière place du même jour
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
            throw new ModuleException(already_booked($userId, $business['id'], (string)$business['display_name'], 'le ' . date('d/m/Y', strtotime($eventDay)),
                'Choisissez une autre date.', route('chef.book') . '?chef=' . $business['public_id']), 409);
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
            $menu['title'] . ' · ' . $guests . ' invités · ' . CHEF_OCCASIONS[$occasion], route('chef.bookings') . '?business=' . $business['public_id']);
        promo_apply_order($db, $business['id'], $userId, $input, 'chef_bookings', $publicId);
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

    if ($to === 'confirmed') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_confirmed', 'Votre chef a confirmé', $booking['menu_title'] . ($message ? ' · ' . $message : ''), route('chef.mine'));
    if ($to === 'refused') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_refused', 'Demande refusée par le chef', $message ?: $booking['menu_title'], route('chef.mine'));
    if ($to === 'completed') order_finished_notify($db, (int)$booking['client_user_id'], $businessId, (string)$booking['menu_title']);
    return ['confirmed' => 'Réservation confirmée : le client est prévenu.', 'refused' => 'Demande refusée.', 'completed' => 'Prestation terminée. Bravo !'][$to];
}
