<?php
declare(strict_types=1);

/**
 * Déjà réservé : la première personne qui réserve garde l'article, les suivantes sont refusées et prévenues.
 * Le contrôle se fait dans la transaction de chaque réservation, avec la fiche verrouillée :
 * deux demandes envoyées en même temps passent l'une après l'autre.
 */

/**
 * Périodes déjà prises, à venir, en heure locale. $kind : room, car, item ou chef.
 * Un article en plusieurs exemplaires n'est pris que les jours où tous sont sortis.
 * @return list<array{0:string,1:string}> début et fin, AAAA-MM-JJTHH:MM (fin non comprise)
 */
function booked_periods(PDO $db, string $kind, int $id, string $timeZone = 'Africa/Casablanca'): array
{
    $read = static function (string $sql) use ($db, $id): array {
        $query = $db->prepare($sql);
        $query->execute([$id]);
        return $query->fetchAll(PDO::FETCH_NUM);
    };
    $local = static fn(string $utc): string => (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($timeZone))->format('Y-m-d\TH:i');
    if ($kind === 'room' || $kind === 'car') {
        $rows = $read($kind === 'room'
            ? 'SELECT r.starts_at, r.ends_at FROM reservations r WHERE r.resource_id = ? AND r.ends_at > UTC_TIMESTAMP() AND ' . RESERVATION_BLOCKING_SQL . ' ORDER BY r.starts_at LIMIT 200'
            : "SELECT pickup_at, return_at FROM car_rental_bookings WHERE vehicle_id = ? AND status IN ('pending','confirmed','picked_up') AND return_at > UTC_TIMESTAMP() ORDER BY pickup_at LIMIT 200");
        return array_map(static fn(array $r): array => [$local($r[0]), $local($r[1])], $rows);
    }
    $used = [];
    $limit = 1;
    if ($kind === 'item') {
        $limit = (int)($read('SELECT stock FROM rental_items WHERE id = ?')[0][0] ?? 0);
        foreach ($read("SELECT start_date, end_date, quantity FROM rental_item_bookings WHERE item_id = ? AND status IN ('pending','confirmed','picked_up') AND end_date >= CURRENT_DATE() LIMIT 1000") as [$from, $to, $quantity]) {
            for ($day = new DateTimeImmutable($from); $day->format('Y-m-d') <= $to; $day = $day->modify('+1 day')) $used[$day->format('Y-m-d')] = ($used[$day->format('Y-m-d')] ?? 0) + (int)$quantity;
        }
    } else {
        $limit = (int)($read('SELECT max_events_per_day FROM chef_profiles WHERE business_id = ?')[0][0] ?? 1);
        foreach ($read("SELECT event_day, COUNT(*) FROM chef_bookings WHERE business_id = ? AND status IN ('pending','confirmed') AND event_day >= CURRENT_DATE() GROUP BY event_day") as [$day, $count]) $used[$day] = (int)$count;
        foreach ($read('SELECT day FROM chef_unavailable_days WHERE business_id = ? AND day >= CURRENT_DATE()') as [$day]) $used[$day] = $limit;
    }
    ksort($used);
    $periods = [];
    foreach ($used as $day => $count) {
        if ($count < $limit) continue;
        $next = (new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d\T00:00');
        if ($periods !== [] && $periods[count($periods) - 1][1] === $day . 'T00:00') $periods[count($periods) - 1][1] = $next;
        else $periods[] = [$day . 'T00:00', $next];
    }
    return $periods;
}

/** « du 28/12/2026 10:00 au 28/12/2026 12:00 » ou, pour des journées entières, « le 28/12/2026 ». */
function booked_label(array $period): string
{
    [$from, $to] = [new DateTimeImmutable($period[0]), new DateTimeImmutable($period[1])];
    if ($from->format('H:i') . $to->format('H:i') === '00:0000:00') {
        $last = $to->modify('-1 day');
        return $last <= $from ? 'le ' . $from->format('d/m/Y') : 'du ' . $from->format('d/m/Y') . ' au ' . $last->format('d/m/Y');
    }
    return $from->format('Y-m-d') === $to->format('Y-m-d')
        ? 'le ' . $from->format('d/m/Y') . ' de ' . $from->format('H:i') . ' à ' . $to->format('H:i')
        : 'du ' . $from->format('d/m/Y H:i') . ' au ' . $to->format('d/m/Y H:i');
}

/** Dates déjà prises, affichées avant l'envoi ; js/reservation.js bloque aussi le bouton si le choix tombe dessus. */
function booked_card(PDO $db, string $kind, int $id, string $timeZone = 'Africa/Casablanca'): string
{
    $periods = booked_periods($db, $kind, $id, $timeZone);
    $items = implode('', array_map(static fn(array $p): string => '<li>' . module_h(ucfirst(booked_label($p))) . '</li>', array_slice($periods, 0, 8)));
    return '<div class="booked" data-booked="' . module_h(json_encode($periods, JSON_THROW_ON_ERROR)) . '" data-kind="' . module_h($kind) . '"><h3>' . module_icon('calendar') . 'Dates déjà réservées</h3>'
        . ($periods === [] ? '<p class="module-meta">Aucune : toutes les dates à venir sont libres.</p>' : '<ul>' . $items . '</ul>' . (count($periods) > 8 ? '<p class="module-meta">et ' . (count($periods) - 8) . ' autre(s)</p>' : ''))
        . '<p class="booked-alert" role="alert" hidden></p>'
        . '<input type="hidden" name="wait_kind" value="' . module_h($kind) . '"><input type="hidden" name="wait_id" value="' . $id . '"><input type="hidden" name="wait_from"><input type="hidden" name="wait_to">'
        . '<button class="module-button module-button-small module-button-light booked-wait" type="submit" formnovalidate formaction="' . module_h(route('waiting.join')) . '" hidden>' . module_icon('bell') . 'Me prévenir si ça se libère</button></div><script defer src="' . module_h(asset('js/reservation.js?v=langues1')) . '"></script>';
}

/**
 * Message pour la personne arrivée en second. Elle le reçoit aussi dans ses notifications,
 * envoyées après la page : la réservation refusée, elle, est annulée avec sa transaction.
 */
function already_booked(int $userId, int $businessId, string $name, string $when, string $advice, string $link): string
{
    $message = '« ' . $name . ' » est déjà réservé par un autre client ' . $when . '. ' . $advice;
    app()->terminating(static fn() => module_notify(auth_db(), $userId, $businessId, 'reservation_refused', 'Déjà réservé', $message, $link));
    return $message;
}

/** Portions d'un plat déjà commandées pour un jour (heure locale). @return array<int,int> par id de plat */
function food_sold_on(PDO $db, int $businessId, string $localDay, string $timeZone): array
{
    $query = $db->prepare("SELECT i.dish_id, SUM(i.quantity) FROM food_order_items i INNER JOIN food_orders o ON o.id = i.order_id
        WHERE o.business_id = ? AND o.status NOT IN ('refused','cancelled') AND o.requested_for >= ? AND o.requested_for < ? AND i.dish_id IS NOT NULL GROUP BY i.dish_id");
    $query->execute([$businessId, module_local_to_utc($localDay . ' 00:00:00', $timeZone),
        module_local_to_utc((new DateTimeImmutable($localDay))->modify('+1 day')->format('Y-m-d') . ' 00:00:00', $timeZone)]);
    return array_map('intval', $query->fetchAll(PDO::FETCH_KEY_PAIR));
}
