<?php
declare(strict_types=1);

/**
 * Liste d'attente : « prévenez-moi si ça se libère », pour tous les services réservés à une date.
 * Les demandes restées sans réponse sont aussi annulées ici, ce qui rend la date libre.
 */

/** genre => [fiche avec son entreprise, nom, page de réservation] */
const WAITING_KINDS = [
    'room' => ['resources t', 't.name', 'rooms.browse', 'space'],
    'car' => ['car_rental_vehicles t', "CONCAT(t.brand,' ',t.model)", 'cars.book', 'vehicle'],
    'item' => ['rental_items t', 't.name', 'items.browse', 'shop'],
    'chef' => ['businesses t', 't.display_name', 'chef.book', 'chef'],
    'slot' => ['appointment_services t', 't.name', 'appointments.browse', 'place'],
    'session' => ['experience_sessions t INNER JOIN experiences e ON e.id=t.experience_id', 'e.title', 'experiences.browse', 'host'],
];

/** Délai de réponse d'une entreprise ; au-delà, la demande est annulée. Les salles ont le même délai. */
const ORDER_ANSWER_HOURS = 24;

/** Les demandes d'avant cette fonction ne sont pas annulées. */
const ORDER_EXPIRY_SINCE = '2026-12-26 00:00:00';

/** table => [début, colonne du message au client, page du client] */
const EXPIRING_ORDERS = [
    'car_rental_bookings' => ['pickup_at', 'agency_note', 'cars.mine'],
    'food_orders' => ['requested_for', 'kitchen_note', 'food.mine'],
    'chef_bookings' => ['event_at', 'chef_message', 'chef.mine'],
    'rental_item_bookings' => ["CAST(start_date AS DATETIME) + INTERVAL 1 DAY", 'shop_note', 'items.mine'],
    'appointments' => ['starts_at', 'business_note', 'appointments.mine'],
];

function waiting_target(PDO $db, string $kind, int $id): ?array
{
    if (!isset(WAITING_KINDS[$kind])) return null;
    [$tables, $name, $route, $param] = WAITING_KINDS[$kind];
    $business = $kind === 'chef' ? 't.id' : 't.business_id';
    $query = $db->prepare("SELECT t.id, t.public_id, {$name} AS name, b.id AS business_id, b.public_id AS business_public_id, " . CLIENT_SHOP_NAME . " AS display_name, b.time_zone
        FROM {$tables} INNER JOIN businesses b ON b.id={$business} WHERE t.id=? AND b.verification_status='approved' AND b.operational_status='active'");
    $query->execute([$id]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    $own = in_array($kind, ['room', 'car'], true) ? $row['public_id'] : $row['business_public_id'];
    return $row + ['link' => route($route) . '?' . $param . '=' . $own . ($kind === 'item' ? '&item=' . $row['public_id'] : '')];
}

/** La date demandée est-elle libre ? $from et $to en heure locale, AAAA-MM-JJTHH:MM. */
function waiting_is_free(PDO $db, string $kind, array $target, string $from, string $to): bool
{
    $zone = (string)$target['time_zone'];
    if ($kind === 'session') {
        $query = $db->prepare("SELECT s.capacity - COALESCE((SELECT SUM(participants) FROM experience_bookings WHERE session_id=s.id AND status='confirmed'),0)
            FROM experience_sessions s WHERE s.id=? AND s.status='open' AND s.starts_at>UTC_TIMESTAMP()");
        $query->execute([$target['id']]);
        return (int)$query->fetchColumn() > 0;
    }
    if ($kind === 'slot') {
        $service = $db->prepare('SELECT * FROM appointment_services WHERE id=? AND is_active=1');
        $service->execute([$target['id']]);
        $row = $service->fetch(PDO::FETCH_ASSOC);
        if (!$row) return false;
        foreach (appt_slots($db, appt_settings($db, (int)$target['business_id']), $zone, $row, substr($from, 0, 10)) as $slot) {
            if ($slot['time'] === substr($from, 11, 5)) return $slot['free'];
        }
        return false;
    }
    foreach (booked_periods($db, $kind, (int)$target['id'], $zone) as [$start, $end]) if ($start < $to && $end > $from) return false;
    return true;
}

/** Inscrit la personne. Renvoie [message, page où revenir]. */
function waiting_join(PDO $db, int $userId, array $input): array
{
    $kind = module_input($input, 'wait_kind') ?? '';
    $id = (int)(module_input($input, 'wait_id') ?? 0);
    $target = waiting_target($db, $kind, $id);
    if (!$target) throw new ModuleException('Cette fiche n’existe plus.', 404);
    $dates = [];
    foreach (['wait_from', 'wait_to'] as $field) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', module_input($input, $field) ?? '');
        if (!$date) throw new ModuleException('Choisissez d’abord vos dates.');
        $dates[] = $date;
    }
    if ($dates[1] <= $dates[0] || $dates[1] < new DateTimeImmutable('today') || $dates[0] > new DateTimeImmutable('+1 year')) throw new ModuleException('Ces dates ne sont pas valides.');
    if (waiting_is_free($db, $kind, $target, $dates[0]->format('Y-m-d\TH:i'), $dates[1]->format('Y-m-d\TH:i'))) {
        return ['Bonne nouvelle : c’est libre à ces dates. Vous pouvez réserver.', $target['link']];
    }
    $count = $db->prepare('SELECT COUNT(*) FROM waiting_requests WHERE user_id=? AND notified_at IS NULL AND starts_local>=CURRENT_DATE()');
    $count->execute([$userId]);
    if ((int)$count->fetchColumn() >= 30) throw new ModuleException('Vous attendez déjà 30 réservations. C’est le maximum.');
    $db->prepare('INSERT INTO waiting_requests (user_id, business_id, kind, target_id, label, starts_local, ends_local) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE notified_at=NULL')
        ->execute([$userId, $target['business_id'], $kind, $target['id'], mb_substr((string)$target['name'], 0, 190), $dates[0]->format('Y-m-d H:i:s'), $dates[1]->format('Y-m-d H:i:s')]);
    return ['C’est noté : nous vous préviendrons si « ' . $target['name'] . ' » se libère.', $target['link']];
}

/** Bouton pour une séance complète ou un créneau pris. */
function waiting_button(string $kind, int $id, string $from, string $to, string $label = 'Me prévenir'): string
{
    $fields = '';
    foreach (['wait_kind' => $kind, 'wait_id' => $id, 'wait_from' => $from, 'wait_to' => $to] as $name => $value) $fields .= '<input type="hidden" name="' . $name . '" value="' . module_h((string)$value) . '">';
    return '<form method="post" action="' . module_h(route('waiting.join')) . '" class="module-inline">' . csrf_field() . $fields . '<button class="module-button module-button-small module-button-light" type="submit">' . module_icon('bell') . module_h($label) . '</button></form>';
}

/** Prévient les personnes dont la date s'est libérée, dans l'ordre d'inscription. La première qui réserve la garde. */
function waiting_run(PDO $db): int
{
    $rows = $db->query('SELECT * FROM waiting_requests WHERE notified_at IS NULL AND ends_local>NOW() ORDER BY id LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
    $claim = $db->prepare('UPDATE waiting_requests SET notified_at=UTC_TIMESTAMP() WHERE id=? AND notified_at IS NULL');
    $count = 0;
    foreach ($rows as $row) {
        $target = waiting_target($db, (string)$row['kind'], (int)$row['target_id']);
        if (!$target) continue;
        $period = [str_replace(' ', 'T', substr($row['starts_local'], 0, 16)), str_replace(' ', 'T', substr($row['ends_local'], 0, 16))];
        if (!waiting_is_free($db, (string)$row['kind'], $target, ...$period)) continue;
        $claim->execute([$row['id']]);
        if ($claim->rowCount() !== 1) continue;
        module_notify($db, (int)$row['user_id'], (int)$row['business_id'], 'waitlist_spot', 'C’est libre : ' . $row['label'],
            (str_starts_with($target['display_name'], 'Salles et coworking') ? '' : 'Chez ' . $target['display_name'] . ', ') . booked_label($period) . '. Réservez vite : la première personne qui réserve garde la place.', $target['link']);
        $count++;
    }
    return $count;
}

/** Annule les demandes sans réponse après ORDER_ANSWER_HOURS heures, ou dont la date est passée. */
function orders_expire(PDO $db): int
{
    $note = 'Annulée automatiquement : pas de réponse à temps.';
    $count = 0;
    $rooms = $db->query("SELECT id, client_user_id, business_id FROM reservations WHERE status='pending' AND created_at>'" . ORDER_EXPIRY_SINCE . "' AND (hold_expires_at<=UTC_TIMESTAMP() OR starts_at<=UTC_TIMESTAMP()) LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
    $cancelRoom = $db->prepare("UPDATE reservations SET status='cancelled', cancellation_reason='hold_expired', cancelled_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'");
    foreach ($rooms as $row) {
        $cancelRoom->execute([$row['id']]);
        if ($cancelRoom->rowCount() !== 1) continue;
        order_expired_notify($db, $row, 'reservations');
        $count++;
    }
    foreach (EXPIRING_ORDERS as $table => [$start, $column, $route]) {
        if (!module_table_exists($db, $table)) continue;
        $rows = $db->query("SELECT id, client_user_id, business_id FROM {$table} WHERE status='pending' AND created_at>'" . ORDER_EXPIRY_SINCE . "' AND (created_at < UTC_TIMESTAMP() - INTERVAL " . ORDER_ANSWER_HOURS . " HOUR OR {$start} < UTC_TIMESTAMP()) LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
        $cancel = $db->prepare("UPDATE {$table} SET status='cancelled', {$column}=? WHERE id=? AND status='pending'");
        foreach ($rows as $row) {
            $cancel->execute([$note, $row['id']]);
            if ($cancel->rowCount() !== 1) continue;
            order_expired_notify($db, $row, $route);
            $count++;
        }
    }
    return $count;
}

function order_expired_notify(PDO $db, array $order, string $route): void
{
    module_notify($db, (int)$order['client_user_id'], (int)$order['business_id'], 'reservation_refused', 'Demande annulée',
        'L’entreprise n’a pas répondu à temps. Vous pouvez choisir une autre date ou une autre entreprise.', route($route));
}
