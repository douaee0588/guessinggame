<?php
declare(strict_types=1);

/**
 * Module 36 — Statistiques : calculs pour le tableau de bord de l'entreprise.
 *
 * Les chiffres viennent des commandes de tous les services (admin_orders_sql), rattachées à leur date de commande.
 * business_daily_stats sert d'historique figé, rempli chaque nuit par cron.php
 * (utile quand le volume devient important, et pour les visites du site).
 *
 * Toutes les dates en base sont en UTC ; les heures de pointe sont converties
 * dans le fuseau de l'entreprise (businesses.time_zone).
 */

const ANALYTICS_PERIODS = ['30d' => '30 derniers jours', '90d' => '90 derniers jours', '12m' => '12 derniers mois'];

/** @return array{from:string, to:string, previous_from:string, label:string} bornes UTC de la période et de la période précédente */
function analytics_period(string $key): array
{
    $key = array_key_exists($key, ANALYTICS_PERIODS) ? $key : '30d';
    $to = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $interval = match ($key) { '90d' => new DateInterval('P90D'), '12m' => new DateInterval('P12M'), default => new DateInterval('P30D') };
    $from = $to->sub($interval);
    return ['key' => $key, 'from' => $from->format('Y-m-d H:i:s'), 'to' => $to->format('Y-m-d H:i:s'),
        'previous_from' => $from->sub($interval)->format('Y-m-d H:i:s'), 'label' => ANALYTICS_PERIODS[$key]];
}

/** Devise principale de l'entreprise (celle de la plupart des réservations). */
function analytics_currency(PDO $db, int $businessId): string
{
    $query = $db->query('SELECT currency FROM ' . admin_orders_sql($db, $businessId) . ' o GROUP BY currency ORDER BY COUNT(*) DESC LIMIT 1');
    return (string)($query->fetchColumn() ?: 'MAD');
}

/**
 * Indicateurs clés sur [from, to[ comparés à la période précédente de même durée.
 */
function analytics_kpis(PDO $db, int $businessId, array $period, string $currency): array
{
    $orders = admin_orders_sql($db, $businessId);
    $sql = "SELECT COUNT(*) AS total,
            COALESCE(SUM(state = 'done'), 0) AS confirmed,
            COALESCE(SUM(state = 'lost'), 0) AS cancelled,
            COALESCE(SUM(state = 'pending'), 0) AS pending,
            COALESCE(SUM(CASE WHEN state = 'done' AND currency = ? THEN amount END), 0) AS revenue,
            COUNT(DISTINCT CASE WHEN state = 'done' THEN client_user_id END) AS customers
        FROM {$orders} o WHERE created_at >= ? AND created_at < ?";
    $current = $db->prepare($sql);
    $current->execute([$currency, $period['from'], $period['to']]);
    $previous = $db->prepare($sql);
    $previous->execute([$currency, $period['previous_from'], $period['from']]);
    $now = $current->fetch(PDO::FETCH_ASSOC);
    $before = $previous->fetch(PDO::FETCH_ASSOC);

    // Nouveaux clients : premier achat confirmé chez l'entreprise pendant la période.
    $newCustomers = $db->prepare("SELECT COUNT(*) FROM (SELECT MIN(created_at) AS first_order FROM {$orders} o WHERE state = 'done' GROUP BY client_user_id) f
        WHERE f.first_order >= ? AND f.first_order < ?");
    $newCustomers->execute([$period['from'], $period['to']]);

    $rating = null;
    if (module_table_exists($db, 'reviews')) {
        $ratingQuery = $db->prepare("SELECT ROUND(AVG(rating), 2) AS average, COUNT(*) AS count FROM reviews
            WHERE business_id = ? AND status = 'published'");
        $ratingQuery->execute([$businessId]);
        $rating = $ratingQuery->fetch(PDO::FETCH_ASSOC);
    }
    $favorites = null;
    if (module_table_exists($db, 'user_favorites')) {
        $favoritesQuery = $db->prepare('SELECT COUNT(DISTINCT user_id) FROM user_favorites WHERE business_id = ?');
        $favoritesQuery->execute([$businessId]);
        $favorites = (int)$favoritesQuery->fetchColumn();
    }

    $rate = static fn(array $r): ?float => (int)$r['total'] > 0 ? round((int)$r['cancelled'] * 100 / (int)$r['total'], 1) : null;
    return [
        'revenue' => (float)$now['revenue'], 'revenue_previous' => (float)$before['revenue'],
        'confirmed' => (int)$now['confirmed'], 'confirmed_previous' => (int)$before['confirmed'],
        'pending' => (int)$now['pending'], 'cancelled' => (int)$now['cancelled'],
        'cancellation_rate' => $rate($now), 'cancellation_rate_previous' => $rate($before),
        'customers' => (int)$now['customers'],
        'new_customers' => (int)$newCustomers->fetchColumn(),
        'average_basket' => (int)$now['confirmed'] > 0 ? round((float)$now['revenue'] / (int)$now['confirmed'], 2) : null,
        'rating' => $rating && (int)$rating['count'] > 0 ? ['average' => (float)$rating['average'], 'count' => (int)$rating['count']] : null,
        'favorites' => $favorites,
    ];
}

/** Variation en % (null si la période précédente est vide). */
function analytics_change(float $current, float $previous): ?float
{
    return $previous > 0 ? round(($current - $previous) * 100 / $previous, 1) : null;
}

/**
 * Chiffre d'affaires confirmé et nombre de réservations par mois, sur 12 mois
 * glissants, mois vides inclus. @return list<array{month:string, label:string, revenue:float, reservations:int}>
 */
function analytics_monthly(PDO $db, int $businessId, string $currency, int $months = 12): array
{
    $start = (new DateTimeImmutable('first day of this month 00:00', new DateTimeZone('UTC')))->modify('-' . ($months - 1) . ' months');
    $query = $db->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month,
            COALESCE(SUM(CASE WHEN state = 'done' AND currency = ? THEN amount END), 0) AS revenue, COALESCE(SUM(state = 'done'), 0) AS reservations
        FROM " . admin_orders_sql($db, $businessId) . " o WHERE created_at >= ? GROUP BY month");
    $query->execute([$currency, $start->format('Y-m-d H:i:s')]);
    $byMonth = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $byMonth[$row['month']] = $row;

    $names = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $series = [];
    for ($i = 0; $i < $months; $i++) {
        $month = $start->modify("+{$i} months");
        $key = $month->format('Y-m');
        $series[] = ['month' => $key, 'label' => $names[(int)$month->format('n') - 1] . ' ' . $month->format('y'),
            'revenue' => (float)($byMonth[$key]['revenue'] ?? 0), 'reservations' => (int)($byMonth[$key]['reservations'] ?? 0)];
    }
    return $series;
}

/** Jour et heure où les clients commandent, dans le fuseau de l'entreprise. @return array<int, array<int,int>> [1=lundi..7][0..23] => nombre */
function analytics_peak_hours(PDO $db, int $businessId, string $timeZone, array $period): array
{
    try { $tz = new DateTimeZone($timeZone); } catch (Throwable) { $tz = new DateTimeZone('UTC'); }
    $grid = array_fill(1, 7, array_fill(0, 24, 0));
    $query = $db->prepare('SELECT created_at FROM ' . admin_orders_sql($db, $businessId) . ' o WHERE created_at >= ? AND created_at < ?');
    $query->execute([$period['from'], $period['to']]);
    foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $orderedAt) {
        $local = (new DateTimeImmutable((string)$orderedAt, new DateTimeZone('UTC')))->setTimezone($tz);
        $grid[(int)$local->format('N')][(int)$local->format('G')]++;
    }
    return $grid;
}

/**
 * Ce qui se vend le mieux sur la période : plats, véhicules, tenues, prestations ou espaces.
 * « booked_minutes » existe seulement pour les espaces de coworking. @return list<array>
 */
function analytics_top_resources(PDO $db, int $businessId, array $period, string $currency, int $limit = 10): array
{
    $type = module_business_type_key($db, $businessId);
    if ($type !== 'coworking') {
        if (in_array($type, ['moroccan_kitchen', 'wedding_caterer', 'pastry_orders'], true)) {
            $done = "k.status IN ('" . implode("','", ADMIN_ORDER_TABLES['food_orders'][2]) . "')";
            $sql = "SELECT i.dish_name AS name, SUM(i.quantity) AS reservations, SUM(IF({$done}, i.quantity, 0)) AS confirmed, SUM(IF({$done} AND k.currency = ?, i.line_total, 0)) AS revenue
                FROM food_orders k INNER JOIN food_order_items i ON i.order_id = k.id WHERE k.business_id = {$businessId} AND k.created_at >= ? AND k.created_at < ?";
        } else {
            $sql = "SELECT title AS name, COUNT(*) AS reservations, SUM(state = 'done') AS confirmed, SUM(CASE WHEN state = 'done' AND currency = ? THEN amount ELSE 0 END) AS revenue
                FROM " . admin_orders_sql($db, $businessId) . ' o WHERE created_at >= ? AND created_at < ?';
        }
        $query = $db->prepare($sql . ' GROUP BY name ORDER BY revenue DESC, confirmed DESC, name LIMIT ' . $limit);
        $query->execute([$currency, $period['from'], $period['to']]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
    $query = $db->prepare("SELECT rs.public_id, rs.name, rs.status,
            COUNT(r.id) AS reservations,
            COALESCE(SUM(r.status = 'confirmed'), 0) AS confirmed,
            COALESCE(SUM(CASE WHEN r.status = 'confirmed' AND r.currency = ? THEN r.total_price END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN r.status = 'confirmed' THEN TIMESTAMPDIFF(MINUTE, r.starts_at, r.ends_at) END), 0) AS booked_minutes
        FROM resources rs
        LEFT JOIN reservations r ON r.resource_id = rs.id AND r.created_at >= ? AND r.created_at < ?
        WHERE rs.business_id = ? AND rs.status <> 'archived'
        GROUP BY rs.id ORDER BY revenue DESC, confirmed DESC, rs.name LIMIT ?");
    $query->bindValue(1, $currency);
    $query->bindValue(2, $period['from']);
    $query->bindValue(3, $period['to']);
    $query->bindValue(4, $businessId, PDO::PARAM_INT);
    $query->bindValue(5, $limit, PDO::PARAM_INT);
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------------------------------------------------------------------
 * Historique journalier (cron)
 * ------------------------------------------------------------------- */

/**
 * Recalcule business_daily_stats pour une journée UTC (toutes les entreprises).
 * Les réservations sont comptées le jour où elles COMMENCENT (reservations_created =
 * toutes celles qui commencent ce jour-là, quel que soit leur statut).
 * Ré-exécutable : les lignes de la journée sont remplacées.
 */
function analytics_rebuild_day(PDO $db, string $dayUtc): int
{
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $dayUtc, new DateTimeZone('UTC'));
    if ($day === false) throw new InvalidArgumentException('Date attendue au format AAAA-MM-JJ.');
    $from = $day->format('Y-m-d H:i:s');
    $to = $day->modify('+1 day')->format('Y-m-d H:i:s');

    return module_transaction($db, static function (PDO $db) use ($dayUtc, $from, $to): int {
        $db->prepare('DELETE FROM business_daily_stats WHERE stat_date = ?')->execute([$dayUtc]);
        // Une ligne par ressource, puis une ligne « total » (resource_id = 0) par entreprise.
        $perResource = "SELECT r.business_id, ?, r.resource_id,
                COUNT(*),
                SUM(r.status = 'confirmed'), SUM(r.status = 'cancelled'), 0,
                COALESCE(SUM(CASE WHEN r.status = 'confirmed' THEN TIMESTAMPDIFF(MINUTE, r.starts_at, r.ends_at) END), 0), 0,
                COALESCE(SUM(CASE WHEN r.status = 'confirmed' THEN r.total_price END), 0), 0, 0
            FROM reservations r WHERE r.starts_at >= ? AND r.starts_at < ?
            GROUP BY r.business_id, r.resource_id";
        $insert = 'INSERT INTO business_daily_stats (business_id, stat_date, resource_id, reservations_created, reservations_confirmed,
            reservations_cancelled, no_shows, booked_minutes, open_minutes, revenue, new_customers, site_visits) ';
        $db->prepare($insert . $perResource)->execute([$dayUtc, $from, $to]);
        $db->prepare($insert . "SELECT business_id, stat_date, 0, SUM(reservations_created), SUM(reservations_confirmed),
                SUM(reservations_cancelled), SUM(no_shows), SUM(booked_minutes), 0, SUM(revenue), 0, 0
            FROM business_daily_stats WHERE stat_date = ? AND resource_id <> 0 GROUP BY business_id, stat_date")->execute([$dayUtc]);
        // Visites du site : on complète la ligne « total » (ou on la crée).
        $db->prepare("INSERT INTO business_daily_stats (business_id, stat_date, resource_id, site_visits)
                SELECT business_id, ?, 0, COUNT(*) FROM site_visits WHERE visited_at >= ? AND visited_at < ? GROUP BY business_id
            ON DUPLICATE KEY UPDATE site_visits = VALUES(site_visits)")->execute([$dayUtc, $from, $to]);
        $count = $db->prepare('SELECT COUNT(*) FROM business_daily_stats WHERE stat_date = ?');
        $count->execute([$dayUtc]);
        return (int)$count->fetchColumn();
    });
}
