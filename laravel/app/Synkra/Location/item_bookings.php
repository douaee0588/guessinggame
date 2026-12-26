<?php
declare(strict_types=1);

/** Location : réservations, côté client puis côté boutique. */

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
            throw new ModuleException($free > 0 ? "Il ne reste que {$free} exemplaire(s) libre(s) sur ces dates." : already_booked($userId, $business['id'], (string)$item['name'],
                $start === $end ? 'le ' . date('d/m/Y', strtotime($start)) : 'entre le ' . date('d/m/Y', strtotime($start)) . ' et le ' . date('d/m/Y', strtotime($end)),
                'Choisissez d’autres dates ou un autre article.', route('items.browse') . '?shop=' . $business['public_id']), 409);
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
            route('items.rentals') . '?business=' . $business['public_id']);
        promo_apply_order($db, $business['id'], $userId, $input, 'rental_item_bookings', $publicId);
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
    if ($to === 'confirmed') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_confirmed', 'Location confirmée', $booking['item_name'] . ($note ? ' · ' . $note : ''), route('items.mine'));
    if ($to === 'refused') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_refused', 'Location refusée', $note ?: $booking['item_name'], route('items.mine'));
    if ($to === 'picked_up') module_notify($db, (int)$booking['client_user_id'], $businessId, 'reservation_confirmed', 'Article remis', $booking['item_name'] . ' : pensez à la date de retour.', route('items.mine'));
    if ($to === 'returned') order_finished_notify($db, (int)$booking['client_user_id'], $businessId, (string)$booking['item_name']);
    return ['confirmed' => 'Location confirmée : le client est prévenu.', 'refused' => 'Demande refusée.',
        'picked_up' => 'Article remis au client.', 'returned' => 'Retour enregistré : l’article est de nouveau disponible.'][$to];
}
