<?php
declare(strict_types=1);

/**
 * Module 36 — Statistiques : calculs pour le tableau de bord de l'entreprise.
 *
 * Les chiffres sont calculés directement depuis « reservations » (toujours à jour).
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
    $query = $db->prepare('SELECT currency FROM reservations WHERE business_id = ? GROUP BY currency ORDER BY COUNT(*) DESC LIMIT 1');
    $query->execute([$businessId]);
    return (string)($query->fetchColumn() ?: 'MAD');
}

/**
 * Indicateurs clés sur [from, to[ comparés à la période précédente de même durée.
 * Les réservations sont rattachées à la période par leur date de DÉBUT.
 */
function analytics_kpis(PDO $db, int $businessId, array $period, string $currency): array
{
    $sql = "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'confirmed'), 0) AS confirmed,
            COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
            COALESCE(SUM(status = 'pending'), 0) AS pending,
            COALESCE(SUM(CASE WHEN status = 'confirmed' AND currency = ? THEN total_price END), 0) AS revenue,
            COUNT(DISTINCT CASE WHEN status = 'confirmed' THEN client_user_id END) AS customers
        FROM reservations WHERE business_id = ? AND starts_at >= ? AND starts_at < ?";
    $current = $db->prepare($sql);
    $current->execute([$currency, $businessId, $period['from'], $period['to']]);
    $previous = $db->prepare($sql);
    $previous->execute([$currency, $businessId, $period['previous_from'], $period['from']]);
    $now = $current->fetch(PDO::FETCH_ASSOC);
    $before = $previous->fetch(PDO::FETCH_ASSOC);

    // Nouveaux clients : première réservation confirmée chez l'entreprise pendant la période.
    $newCustomers = $db->prepare("SELECT COUNT(*) FROM (
            SELECT client_user_id, MIN(starts_at) AS first_start FROM reservations
            WHERE business_id = ? AND status = 'confirmed' GROUP BY client_user_id) f
        WHERE f.first_start >= ? AND f.first_start < ?");
    $newCustomers->execute([$businessId, $period['from'], $period['to']]);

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
        'pending' => (int)$now['pending'],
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
    $query = $db->prepare("SELECT DATE_FORMAT(starts_at, '%Y-%m') AS month,
            COALESCE(SUM(CASE WHEN status = 'confirmed' AND currency = ? THEN total_price END), 0) AS revenue,
            COALESCE(SUM(status = 'confirmed'), 0) AS reservations
        FROM reservations WHERE business_id = ? AND starts_at >= ?
        GROUP BY DATE_FORMAT(starts_at, '%Y-%m')");
    $query->execute([$currency, $businessId, $start->format('Y-m-d H:i:s')]);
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

/**
 * Réservations (en attente + confirmées) par jour de semaine et heure de début,
 * dans le fuseau de l'entreprise. @return array<int, array<int,int>> [1=lundi..7][0..23] => nombre
 */
function analytics_peak_hours(PDO $db, int $businessId, string $timeZone, array $period): array
{
    try { $tz = new DateTimeZone($timeZone); } catch (Throwable) { $tz = new DateTimeZone('UTC'); }
    $grid = array_fill(1, 7, array_fill(0, 24, 0));
    $query = $db->prepare("SELECT starts_at FROM reservations WHERE business_id = ? AND status IN ('pending','confirmed')
        AND starts_at >= ? AND starts_at < ?");
    $query->execute([$businessId, $period['from'], $period['to']]);
    $utc = new DateTimeZone('UTC');
    foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $startsAt) {
        $local = (new DateTimeImmutable((string)$startsAt, $utc))->setTimezone($tz);
        $grid[(int)$local->format('N')][(int)$local->format('G')]++;
    }
    return $grid;
}

/** Ressources classées par chiffre d'affaires sur la période. @return list<array> */
function analytics_top_resources(PDO $db, int $businessId, array $period, string $currency, int $limit = 10): array
{
    $query = $db->prepare("SELECT rs.public_id, rs.name, rs.status,
            COUNT(r.id) AS reservations,
            COALESCE(SUM(r.status = 'confirmed'), 0) AS confirmed,
            COALESCE(SUM(CASE WHEN r.status = 'confirmed' AND r.currency = ? THEN r.total_price END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN r.status = 'confirmed' THEN TIMESTAMPDIFF(MINUTE, r.starts_at, r.ends_at) END), 0) AS booked_minutes
        FROM resources rs
        LEFT JOIN reservations r ON r.resource_id = rs.id AND r.starts_at >= ? AND r.starts_at < ?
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
 * Historique journalier (cron) et visites du site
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

/**
 * Enregistre une visite anonyme du site public (à appeler depuis site.php).
 * Aucune adresse IP n'est stockée. Si SYNKRA_ANALYTICS_SALT est défini dans
 * l'environnement, un hash journalier non réversible permet de compter les
 * visiteurs uniques ; sinon visitor_hash reste vide.
 */
function analytics_track_visit(PDO $db, int $businessId, string $page): void
{
    $agent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($agent === '' || preg_match('/bot|crawl|spider|slurp|preview/i', $agent) === 1) return;
    $device = preg_match('/iPad|Tablet/i', $agent) === 1 ? 'tablet' : (preg_match('/Mobi|Android|iPhone/i', $agent) === 1 ? 'mobile' : 'desktop');
    $referrer = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST);
    $salt = getenv('SYNKRA_ANALYTICS_SALT');
    $hash = is_string($salt) && strlen($salt) >= 16
        ? hash_hmac('sha256', gmdate('Y-m-d') . '|' . auth_client_ip() . '|' . $agent . '|' . $businessId, $salt)
        : null;
    try {
        $db->prepare('INSERT INTO site_visits (business_id, page, referrer_host, device, visitor_hash) VALUES (?, ?, ?, ?, ?)')
            ->execute([$businessId, mb_substr($page, 0, 60), is_string($referrer) ? mb_substr($referrer, 0, 190) : null, $device, $hash]);
    } catch (Throwable) {
        // Les statistiques ne doivent jamais empêcher l'affichage du site.
    }
}

/** Visites du site sur la période (null si le suivi n'a jamais enregistré de visite). */
function analytics_site_visits(PDO $db, int $businessId, array $period): ?array
{
    $query = $db->prepare('SELECT COUNT(*) AS visits, COUNT(DISTINCT visitor_hash) AS unique_visitors,
            SUM(device = \'mobile\') AS mobile FROM site_visits WHERE business_id = ? AND visited_at >= ? AND visited_at < ?');
    $query->execute([$businessId, $period['from'], $period['to']]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    return (int)$row['visits'] === 0 ? null : ['visits' => (int)$row['visits'], 'unique' => (int)$row['unique_visitors'], 'mobile' => (int)$row['mobile']];
}
