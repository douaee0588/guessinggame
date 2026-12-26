<?php
declare(strict_types=1);

/** Cuisine : commandes, côté client puis côté cuisine. */

/** Façons de commander proposées par la cuisine. */
function food_modes(array $settings): array
{
    return array_filter(FOOD_FULFILLMENT, static fn($k) => (int)$settings['accepts_' . ($k === 'event' ? 'events' : $k)] === 1, ARRAY_FILTER_USE_KEY);
}

/**
 * Passe une commande. $input['qty'] = [public_id du plat => quantité].
 * Renvoie le public_id de la commande.
 */
function food_place_order(PDO $db, int $userId, array $business, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($userId, $business, $input): string {
        $settings = food_settings($db, $business['id']);
        if ((int)$settings['is_open'] !== 1) throw new ModuleException('Cette cuisine ne prend pas de commandes pour le moment.');

        $errors = [];
        $modes = food_modes($settings);
        $mode = module_choice($input, 'fulfillment', array_keys($modes), '');
        if ($mode === '') $errors[] = 'Choisissez livraison, à emporter ou événement.';
        $when = module_datetime($input, 'requested_for', 'Date et heure', true, $errors);
        $phone = module_text($input, 'contact_phone', 'Téléphone', 30, true, $errors);
        if ($phone !== '' && preg_match('/\A\+?[0-9 ().-]{6,30}\z/D', $phone) !== 1) $errors[] = 'Numéro de téléphone invalide.';
        $address = module_text($input, 'delivery_address', 'Adresse', 255, in_array($mode, ['delivery', 'event'], true), $errors);
        $notes = module_text($input, 'notes', 'Remarques', 500, false, $errors);
        $guests = null;
        $occasion = null;
        if ($mode === 'event') {
            $guests = module_int($input, 'guests', 'Nombre d’invités', 1, 5000, true, $errors);
            if ($guests !== null && $guests < (int)$settings['event_min_guests']) $errors[] = 'Pour un événement, la cuisine demande au moins ' . (int)$settings['event_min_guests'] . ' invités.';
            $occasion = module_choice($input, 'occasion', FOOD_OCCASIONS, 'Autre');
        }

        // Quantités : uniquement des plats de cette cuisine, verrouillés le temps de la commande
        $wanted = [];
        foreach ((array)($input['qty'] ?? []) as $dishPublicId => $qty) {
            if (!is_string($dishPublicId) || !module_is_uuid($dishPublicId) || (!is_string($qty) && !is_int($qty))) continue;
            $qty = filter_var($qty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => FOOD_MAX_ITEMS]]);
            if ($qty === false) { $errors[] = 'Quantité invalide.'; continue; }
            if ($qty > 0) $wanted[strtolower($dishPublicId)] = $qty;
        }
        if ($wanted === []) $errors[] = 'Votre panier est vide : choisissez au moins un plat.';
        if (array_sum($wanted) > FOOD_MAX_ITEMS) $errors[] = 'Commande trop grande : contactez directement la cuisine.';
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));

        $placeholders = implode(',', array_fill(0, count($wanted), '?'));
        $query = $db->prepare("SELECT * FROM food_dishes WHERE business_id = ? AND public_id IN ({$placeholders}) FOR UPDATE");
        $query->execute(array_merge([$business['id']], array_keys($wanted)));
        $dishes = offers_apply($db, 'food_dish', $query->fetchAll(PDO::FETCH_ASSOC), 'price');
        if (count($dishes) !== count($wanted)) throw new ModuleException('Un plat de votre panier n’existe plus. Rechargez la carte.', 409);

        // Délai : le plus long entre la préparation normale, l'événement et chaque plat
        $noticeMinutes = $mode === 'event' ? max((int)$settings['prep_minutes'], 60 * (int)$settings['event_min_notice_hours']) : (int)$settings['prep_minutes'];
        $subtotal = 0;
        $lines = [];
        foreach ($dishes as $dish) {
            if ((int)$dish['is_available'] !== 1) throw new ModuleException('« ' . $dish['name'] . ' » est épuisé. Retirez-le de votre panier.', 409);
            $noticeMinutes = max($noticeMinutes, 60 * (int)$dish['min_notice_hours']);
            $qty = $wanted[$dish['public_id']];
            $line = $qty * module_cents($dish['price']);
            $subtotal += $line;
            $lines[] = [$dish['id'], $dish['name'], $dish['price'], $qty, module_from_cents($line)];
        }
        food_check_hours($db, $business['id'], $when);
        $sold = food_sold_on($db, $business['id'], substr($when, 0, 10), (string)$business['time_zone']);
        foreach ($dishes as $dish) {
            if ($dish['daily_stock'] === null) continue;
            $left = max(0, (int)$dish['daily_stock'] - ($sold[(int)$dish['id']] ?? 0));
            if ($wanted[$dish['public_id']] <= $left) continue;
            $day = 'le ' . date('d/m/Y', strtotime($when));
            throw new ModuleException($left > 0 ? "Il ne reste que {$left} portion(s) de « {$dish['name']} » {$day}."
                : already_booked($userId, $business['id'], (string)$dish['name'], $day, 'Choisissez un autre jour ou un autre plat.', route('food.order') . '?kitchen=' . $business['public_id']), 409);
        }
        $whenUtc = module_local_to_utc($when, (string)$business['time_zone']);
        $earliest = gmdate('Y-m-d H:i:s', time() + 60 * $noticeMinutes);
        if ($whenUtc < $earliest) {
            throw new ModuleException('Trop tôt pour cette commande : au plus tôt le '
                . module_format_datetime($earliest, (string)$business['time_zone']) . ' (certains plats demandent du temps).');
        }
        if ($subtotal < module_cents($settings['min_order_amount'])) {
            throw new ModuleException('Commande minimum : ' . module_format_money((string)$settings['min_order_amount'], (string)$settings['currency']) . '.');
        }
        $fee = $mode === 'delivery' ? module_cents($settings['delivery_fee']) : 0;
        if ($settings['free_delivery_from'] !== null && $subtotal >= module_cents($settings['free_delivery_from'])) $fee = 0;

        $publicId = module_uuid();
        $db->prepare('INSERT INTO food_orders (public_id, business_id, client_user_id, fulfillment, requested_for, guests, occasion,
                delivery_address, contact_phone, notes, subtotal, delivery_fee, total, currency)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$publicId, $business['id'], $userId, $mode, $whenUtc, $guests, $occasion, $address === '' ? null : $address,
                $phone, $notes === '' ? null : $notes, module_from_cents($subtotal), module_from_cents($fee),
                module_from_cents($subtotal + $fee), $settings['currency']]);
        $orderId = (int)$db->lastInsertId();
        $item = $db->prepare('INSERT INTO food_order_items (order_id, dish_id, dish_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($lines as $line) $item->execute(array_merge([$orderId], $line));

        module_notify($db, $business['owner_user_id'], $business['id'], 'new_reservation_request', 'Nouvelle commande',
            array_sum($wanted) . ' plat(s) · ' . FOOD_FULFILLMENT[$mode][0], route('food.orders') . '?business=' . $business['public_id']);
        promo_apply_order($db, $business['id'], $userId, $input, 'food_orders', $publicId);
        return $publicId;
    });
}

/** Lignes des commandes données, groupées par commande. */
function food_items_for(PDO $db, array $orderIds): array
{
    if ($orderIds === []) return [];
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $query = $db->prepare("SELECT order_id, dish_name, quantity, line_total FROM food_order_items WHERE order_id IN ({$placeholders}) ORDER BY id");
    $query->execute(array_values($orderIds));
    $items = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $items[(int)$row['order_id']][] = $row;
    return $items;
}

function food_client_orders(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT o.*, b.display_name, b.time_zone FROM food_orders o INNER JOIN businesses b ON b.id = o.business_id
        WHERE o.client_user_id = ? ORDER BY o.created_at DESC LIMIT 100');
    $query->execute([$userId]);
    $orders = $query->fetchAll(PDO::FETCH_ASSOC);
    $items = food_items_for($db, array_map(static fn($o) => (int)$o['id'], $orders));
    foreach ($orders as &$order) $order['items'] = $items[(int)$order['id']] ?? [];
    return $orders;
}

/** Le client peut annuler tant que la cuisine n'a pas accepté. */
function food_client_cancel(PDO $db, int $userId, string $orderPublicId): void
{
    $query = $db->prepare("UPDATE food_orders SET status = 'cancelled', status_changed_at = UTC_TIMESTAMP()
        WHERE public_id = ? AND client_user_id = ? AND status = 'pending'");
    $query->execute([strtolower($orderPublicId), $userId]);
    if ($query->rowCount() === 0) throw new ModuleException('Cette commande est déjà en préparation : appelez la cuisine pour la modifier.');
}

/* ---------------------------------------------------------------------
 * Tableau de suivi (côté cuisine)
 * ------------------------------------------------------------------- */

const FOOD_BOARD = [
    'new' => ['Nouvelles', ['pending'], 1],
    'kitchen' => ['En cuisine', ['accepted', 'preparing'], 0],
    'out' => ['Prêtes et en route', ['ready', 'on_the_way'], 2],
    'done' => ['Terminées aujourd’hui', ['completed'], 3],
];

function food_board(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT o.*, u.first_name, u.last_name FROM food_orders o INNER JOIN users u ON u.id = o.client_user_id
        WHERE o.business_id = ? AND (o.status IN ('pending','accepted','preparing','ready','on_the_way')
            OR (o.status = 'completed' AND o.status_changed_at >= UTC_TIMESTAMP() - INTERVAL 1 DAY))
        ORDER BY o.requested_for");
    $query->execute([$businessId]);
    $orders = $query->fetchAll(PDO::FETCH_ASSOC);
    $items = food_items_for($db, array_map(static fn($o) => (int)$o['id'], $orders));
    $board = array_fill_keys(array_keys(FOOD_BOARD), []);
    foreach ($orders as $order) {
        $order['items'] = $items[(int)$order['id']] ?? [];
        foreach (FOOD_BOARD as $key => [, $statuses]) if (in_array($order['status'], $statuses, true)) $board[$key][] = $order;
    }
    return $board;
}

/** Étape suivante d'une commande, selon son mode. */
function food_next_status(string $status, string $mode): ?string
{
    return match ($status) {
        'accepted' => 'preparing',
        'preparing' => 'ready',
        'ready' => $mode === 'pickup' ? 'completed' : 'on_the_way',
        'on_the_way' => 'completed',
        default => null,
    };
}

function food_next_label(string $status, string $mode): string
{
    return match (food_next_status($status, $mode)) {
        'preparing' => 'Lancer la préparation',
        'ready' => 'Marquer prête',
        'on_the_way' => $mode === 'event' ? 'Partie vers l’événement' : 'Partie en livraison',
        'completed' => $mode === 'pickup' ? 'Récupérée par le client' : 'Livrée',
        default => '',
    };
}

function food_kitchen_update(PDO $db, int $businessId, int $orderId, string $action, array $input): string
{
    return module_transaction($db, static function (PDO $db) use ($businessId, $orderId, $action, $input): string {
        $query = $db->prepare('SELECT * FROM food_orders WHERE id = ? AND business_id = ? FOR UPDATE');
        $query->execute([$orderId, $businessId]);
        $order = $query->fetch(PDO::FETCH_ASSOC);
        if (!$order) throw new ModuleException('Commande introuvable.', 404);
        $errors = [];
        $note = module_text($input, 'kitchen_note', 'Message', 500, false, $errors);
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));

        if ($action === 'accept' || $action === 'refuse') {
            if ($order['status'] !== 'pending') throw new ModuleException('Cette commande a déjà été traitée.', 409);
            $status = $action === 'accept' ? 'accepted' : 'refused';
        } elseif ($action === 'next') {
            $status = food_next_status((string)$order['status'], (string)$order['fulfillment']);
            if ($status === null) throw new ModuleException('Cette commande ne peut plus avancer.', 409);
        } else {
            throw new ModuleException('Action inconnue.');
        }
        $db->prepare('UPDATE food_orders SET status = ?, kitchen_note = COALESCE(?, kitchen_note), status_changed_at = UTC_TIMESTAMP() WHERE id = ?')
            ->execute([$status, $note === '' ? null : $note, $orderId]);

        $client = (int)$order['client_user_id'];
        if ($status === 'accepted') module_notify($db, $client, $businessId, 'reservation_confirmed', 'Commande acceptée', $note ?: 'La cuisine prépare votre commande.', route('food.mine'));
        if ($status === 'refused') module_notify($db, $client, $businessId, 'reservation_refused', 'Commande refusée', $note ?: 'La cuisine ne peut pas honorer cette commande.', route('food.mine'));
        if ($status === 'on_the_way') module_notify($db, $client, $businessId, 'reservation_confirmed', 'Votre commande est en route', 'Préparez la table !', route('food.mine'));
        if ($status === 'preparing') module_notify($db, $client, $businessId, 'reservation_confirmed', 'Votre commande est en cuisine', 'Elle sera bientôt prête.', route('food.mine'));
        if ($status === 'ready') module_notify($db, $client, $businessId, 'reservation_confirmed', 'Votre commande est prête', $order['fulfillment'] === 'pickup' ? 'Vous pouvez venir la chercher.' : 'Elle part bientôt.', route('food.mine'));
        if ($status === 'completed') order_finished_notify($db, $client, $businessId, 'Votre commande');
        return FOOD_STATUS[$status][0] . ' : c’est noté.';
    });
}

function food_steps_html(string $status, string $mode): string
{
    if (in_array($status, ['refused', 'cancelled'], true)) return '';
    $steps = ['pending' => 'Envoyée', 'accepted' => 'Acceptée', 'preparing' => 'En cuisine', 'ready' => 'Prête'];
    if ($mode !== 'pickup') $steps['on_the_way'] = 'En route';
    $steps['completed'] = $mode === 'pickup' ? 'Récupérée' : 'Livrée';
    $keys = array_keys($steps);
    $position = array_search($status, $keys, true);
    $html = '<ol class="module-steps" aria-label="Avancement">';
    foreach ($keys as $index => $key) {
        $state = $status === 'completed' || $index < $position ? 'is-done' : ($index === $position ? 'is-current' : '');
        $html .= '<li class="' . $state . '"' . ($state === 'is-current' ? ' aria-current="step"' : '') . '><span>' . module_h($steps[$key]) . '</span></li>';
    }
    return $html . '</ol>';
}
