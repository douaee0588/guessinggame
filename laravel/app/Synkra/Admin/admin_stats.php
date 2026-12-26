<?php
declare(strict_types=1);

/**
 * Statistiques de toute la plateforme, pour l'administration SYNKRA (lecture seule).
 * Chaque métier range ses commandes dans sa propre table : admin_orders_sql() les réunit.
 * Une commande est rattachée à sa date de création ; les montants ne comptent que les
 * commandes confirmées, en dirhams. SYNKRA n'encaisse pas : c'est le chiffre d'affaires des entreprises.
 */

/** table => [montant, statuts en attente, statuts confirmés, date prévue, intitulé, jointure, condition « terminée »] */
const ADMIN_ORDER_TABLES = [
    'reservations' => ['k.total_price', ['pending'], ['confirmed'], 'k.starts_at', 'rs.name', 'LEFT JOIN resources rs ON rs.id=k.resource_id',
        "k.status='confirmed' AND k.ends_at<UTC_TIMESTAMP()"],
    'car_rental_bookings' => ['k.total_price', ['pending'], ['confirmed', 'picked_up', 'returned'], 'k.pickup_at', "CONCAT(v.brand,' ',v.model)", 'LEFT JOIN car_rental_vehicles v ON v.id=k.vehicle_id',
        "k.status='returned'"],
    'food_orders' => ['k.total', ['pending'], ['accepted', 'preparing', 'ready', 'on_the_way', 'completed'], 'k.requested_for', "'Commande de repas'", '',
        "k.status='completed'"],
    'chef_bookings' => ['k.total_price', ['pending'], ['confirmed', 'completed'], 'k.event_at', 'k.menu_title', '',
        "k.status='completed' OR (k.status='confirmed' AND k.event_at<UTC_TIMESTAMP() - INTERVAL 6 HOUR)"],
    'rental_item_bookings' => ['k.total_price', ['pending'], ['confirmed', 'picked_up', 'returned'], 'k.start_date', 'k.item_name', '',
        "k.status='returned'"],
    'experience_bookings' => ['k.total_price', [], ['confirmed'], 's.starts_at', 'e.title', 'LEFT JOIN experience_sessions s ON s.id=k.session_id LEFT JOIN experiences e ON e.id=s.experience_id',
        "k.status='confirmed' AND s.starts_at + INTERVAL e.duration_minutes MINUTE<UTC_TIMESTAMP()"],
    'appointments' => ['k.price', ['pending'], ['confirmed', 'completed'], 'k.starts_at', 'k.service_name', '',
        "k.status='completed' OR (k.status='confirmed' AND k.ends_at<UTC_TIMESTAMP())"],
];
const ADMIN_ORDER_STATES = ['pending' => 'En attente', 'done' => 'Confirmée', 'lost' => 'Refusée ou annulée'];
const ADMIN_BUSINESS_STATES = ['online' => 'En ligne', 'offline' => 'Approuvée, pas en ligne', 'pending' => 'À vérifier',
    'rejected' => 'À corriger', 'draft' => 'Brouillon', 'suspended' => 'Suspendue', 'archived' => 'Archivée'];
const ADMIN_USER_ROLES = ['client' => 'Clients', 'business_owner' => 'Professionnels', 'synkra_admin' => 'Administrateurs'];
const ADMIN_USER_STATES = ['active' => 'Actif', 'pending' => 'E-mail à confirmer', 'suspended' => 'Suspendu', 'deleted' => 'Supprimé'];

/**
 * Les commandes d'exemple, créées par l'installation, sont-elles comptées ? Oui partout, sauf dans les
 * statistiques de l'administration, qui montrent d'abord les vraies commandes.
 */
function admin_samples(?bool $count = null): bool
{
    static $counted = true;
    return $counted = $count ?? $counted;
}

/** Commande écrite par demo_services.sql : compte client d'exemple et numéro 0600000000. */
function admin_sample_order_sql(): string
{
    return "(k.contact_phone='0600000000' AND k.client_user_id=(SELECT id FROM users WHERE email='client@synkra.test'))";
}

/** Nombre de commandes d'exemple dans la base. */
function admin_sample_count(PDO $db): int
{
    $total = 0;
    foreach (['car_rental_bookings', 'food_orders', 'rental_item_bookings', 'experience_bookings', 'appointments'] as $table) {
        if (module_table_exists($db, $table)) $total += (int)$db->query("SELECT COUNT(*) FROM {$table} k WHERE " . admin_sample_order_sql())->fetchColumn();
    }
    return $total;
}

/** Toutes les commandes (ou celles d'une entreprise), tous services : business_id, client_user_id, amount, currency, state, title, planned_at, created_at, order_kind, order_id, order_public_id, finished. */
function admin_orders_sql(PDO $db, ?int $businessId = null): string
{
    $quote = static fn(array $list): string => "'" . implode("','", $list) . "'";
    $parts = [];
    foreach (ADMIN_ORDER_TABLES as $table => [$amount, $pending, $done, $planned, $title, $join, $finished]) {
        if (!module_table_exists($db, $table)) continue; // service pas installé dans cette base
        if ($businessId && $table === 'food_orders') $title = "COALESCE((SELECT LEFT(GROUP_CONCAT(CONCAT(i.quantity,' × ',i.dish_name) SEPARATOR ', '),200) FROM food_order_items i WHERE i.order_id=k.id), {$title})";
        $state = "CASE WHEN k.status IN ({$quote($done)}) THEN 'done' " . ($pending ? "WHEN k.status IN ({$quote($pending)}) THEN 'pending' " : '') . "ELSE 'lost' END";
        $where = $businessId ? ["k.business_id={$businessId}"] : [];
        if (!admin_samples() && !in_array($table, ['reservations', 'chef_bookings'], true)) $where[] = 'NOT ' . admin_sample_order_sql();
        $parts[] = "SELECT k.business_id, k.client_user_id, CAST({$amount} AS DECIMAL(12,2)) AS amount, CONVERT(k.currency USING utf8mb4) COLLATE utf8mb4_unicode_ci AS currency,
            {$state} AS state, CONVERT({$title} USING utf8mb4) COLLATE utf8mb4_unicode_ci AS title, CAST({$planned} AS DATETIME) AS planned_at, k.created_at,
            CONVERT('{$table}' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS order_kind, k.id AS order_id, CONVERT(k.public_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS order_public_id, ({$finished}) AS finished FROM {$table} k {$join}" . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
    }
    return '(' . implode(' UNION ALL ', $parts) . ')';
}

/** État d'une entreprise, en une seule valeur (clés de ADMIN_BUSINESS_STATES). */
function admin_business_state_sql(): string
{
    return "CASE WHEN b.operational_status='archived' THEN 'archived' WHEN b.verification_status<>'approved' THEN b.verification_status
        WHEN b.operational_status='active' THEN 'online' ELSE 'offline' END";
}

/** Indicateurs de la période et de la période précédente. */
function admin_overview(PDO $db, array $period): array
{
    $orders = admin_orders_sql($db);
    $read = static function (string $sql, array $params = []) use ($db): array {
        $query = $db->prepare($sql);
        $query->execute($params);
        return array_map('floatval', $query->fetch(PDO::FETCH_ASSOC) ?: []);
    };
    $totals = "SELECT COUNT(*) AS orders, COALESCE(SUM(state='done'),0) AS done, COALESCE(SUM(state='pending'),0) AS pending, COALESCE(SUM(state='lost'),0) AS lost,
        COALESCE(SUM(CASE WHEN state='done' AND currency='MAD' THEN amount END),0) AS revenue, COUNT(DISTINCT client_user_id) AS clients FROM {$orders} o WHERE created_at>=? AND created_at<?";
    $people = "SELECT COUNT(*) AS total, COALESCE(SUM(created_at>=?),0) AS recent, COALESCE(SUM(created_at>=? AND created_at<?),0) AS previous";
    $dates = [$period['from'], $period['previous_from'], $period['from']];
    $states = $db->query('SELECT ' . admin_business_state_sql() . ' AS state, COUNT(*) FROM businesses b GROUP BY state')->fetchAll(PDO::FETCH_KEY_PAIR);
    return [
        'now' => $read($totals, [$period['from'], $period['to']]),
        'before' => $read($totals, [$period['previous_from'], $period['from']]),
        'users' => $read($people . " FROM users WHERE status<>'deleted'", $dates),
        'businesses' => $read($people . " FROM businesses WHERE operational_status<>'archived'", $dates),
        'accounts' => array_map('intval', $db->query('SELECT status, COUNT(*) FROM users GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR)),
        'states' => array_map('intval', $states),
        'waiting' => (int)$db->query("SELECT COUNT(*) FROM {$orders} o WHERE state='pending'")->fetchColumn(),
        'reviews' => module_table_exists($db, 'reviews') ? $read("SELECT COUNT(*) AS count, COALESCE(AVG(rating),0) AS average FROM reviews WHERE status='published'") : ['count' => 0.0, 'average' => 0.0],
    ];
}

/** Personnes différentes, de la visite à l'achat. Qui se connecte ou commande a forcément visité. @return array{visitors:int,members:int,ordered:int,buyers:int} */
function admin_funnel(PDO $db, array $period): array
{
    $orders = admin_orders_sql($db);
    $who = "CONVERT(CONCAT('u', %s) USING utf8mb4) COLLATE utf8mb4_unicode_ci";
    $query = $db->prepare('SELECT COUNT(DISTINCT who) AS visitors, COUNT(DISTINCT member) AS members FROM (
            SELECT IF(user_id IS NULL, visitor, ' . sprintf($who, 'user_id') . ") AS who, user_id AS member FROM platform_visits WHERE visit_day>=DATE(?)
            UNION SELECT " . sprintf($who, 'id') . ", id FROM users WHERE last_login_at>=? AND status<>'deleted'
            UNION SELECT " . sprintf($who, 'client_user_id') . ", client_user_id FROM {$orders} o WHERE created_at>=? AND created_at<?) p");
    $query->execute([$period['from'], $period['from'], $period['from'], $period['to']]);
    $people = $query->fetch(PDO::FETCH_ASSOC);
    $query = $db->prepare("SELECT COUNT(DISTINCT client_user_id) AS ordered, COUNT(DISTINCT CASE WHEN state='done' THEN client_user_id END) AS buyers FROM {$orders} o WHERE created_at>=? AND created_at<?");
    $query->execute([$period['from'], $period['to']]);
    return array_map('intval', $people + $query->fetch(PDO::FETCH_ASSOC));
}

/** Comptes par rôle ; une personne compte une seule fois, dans son rôle le plus élevé. @return array<string,int> */
function admin_accounts_by_role(PDO $db): array
{
    return array_map('intval', $db->query("SELECT role, COUNT(*) FROM (SELECT u.id, CASE WHEN SUM(r.role_code='synkra_admin')>0 THEN 'synkra_admin' WHEN SUM(r.role_code='business_owner')>0 THEN 'business_owner' ELSE 'client' END AS role
        FROM users u LEFT JOIN user_roles r ON r.user_id=u.id AND r.revoked_at IS NULL WHERE u.status<>'deleted' GROUP BY u.id) x GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR));
}

/** 12 derniers mois, mois vides inclus. @return list<array{month:string,label:string,revenue:float,orders:int,users:int,businesses:int}> */
function admin_monthly(PDO $db): array
{
    $start = (new DateTimeImmutable('first day of this month 00:00', new DateTimeZone('UTC')))->modify('-11 months');
    $byMonth = static function (string $select, string $from) use ($db, $start): array {
        $query = $db->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, {$select} FROM {$from} AND created_at>=? GROUP BY month");
        $query->execute([$start->format('Y-m-d H:i:s')]);
        return array_column($query->fetchAll(PDO::FETCH_ASSOC), null, 'month');
    };
    $orders = $byMonth("COUNT(*) AS orders, SUM(CASE WHEN currency='MAD' THEN amount ELSE 0 END) AS revenue", admin_orders_sql($db) . " o WHERE state='done'");
    $users = $byMonth('COUNT(*) AS total', "users WHERE status<>'deleted'");
    $businesses = $byMonth('COUNT(*) AS total', 'businesses WHERE 1=1');
    $names = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $series = [];
    for ($i = 0; $i < 12; $i++) {
        $date = $start->modify("+{$i} months");
        $key = $date->format('Y-m');
        $series[] = ['month' => $key, 'label' => $names[(int)$date->format('n') - 1] . ' ' . $date->format('y'),
            'revenue' => (float)($orders[$key]['revenue'] ?? 0), 'orders' => (int)($orders[$key]['orders'] ?? 0),
            'users' => (int)($users[$key]['total'] ?? 0), 'businesses' => (int)($businesses[$key]['total'] ?? 0)];
    }
    return $series;
}

/**
 * Utilisation de la plateforme. Une personne est active si elle s'est connectée, a ouvert une page
 * ou a commandé pendant la période. Taux d'utilisation = personnes actives / comptes.
 */
function admin_usage(PDO $db, array $period): array
{
    $query = $db->prepare("SELECT COUNT(*) AS accounts, COALESCE(SUM(u.last_login_at>=:a OR EXISTS (SELECT 1 FROM platform_visits v WHERE v.user_id=u.id AND v.visit_day>=DATE(:b))
            OR u.id IN (SELECT o.client_user_id FROM " . admin_orders_sql($db) . " o WHERE o.created_at>=:c)),0) AS active FROM users u WHERE u.status<>'deleted'");
    $query->execute(['a' => $period['from'], 'b' => $period['from'], 'c' => $period['from']]);
    $people = array_map('intval', $query->fetch(PDO::FETCH_ASSOC));
    $query = $db->prepare('SELECT COUNT(*) AS visits, COALESCE(SUM(pages),0) AS pages FROM platform_visits WHERE visit_day>=DATE(?)');
    $query->execute([$period['from']]);
    return $people + array_map('intval', $query->fetch(PDO::FETCH_ASSOC)) + ['rate' => $people['accounts'] > 0 ? round($people['active'] * 100 / $people['accounts'], 1) : null];
}

/** Visites des 30 derniers jours, jours vides inclus. @return list<array{label:string,visits:int,users:int,pages:int}> */
function admin_daily_visits(PDO $db): array
{
    $start = (new DateTimeImmutable('today', new DateTimeZone('Africa/Casablanca')))->modify('-29 days');
    $query = $db->prepare('SELECT visit_day, COUNT(*) AS visits, COUNT(DISTINCT user_id) AS users, SUM(pages) AS pages FROM platform_visits WHERE visit_day>=? GROUP BY visit_day');
    $query->execute([$start->format('Y-m-d')]);
    $byDay = array_column($query->fetchAll(PDO::FETCH_ASSOC), null, 'visit_day');
    $days = [];
    for ($i = 0; $i < 30; $i++) {
        $day = $start->modify("+{$i} days");
        $row = $byDay[$day->format('Y-m-d')] ?? [];
        $days[] = ['label' => $day->format('d/m'), 'visits' => (int)($row['visits'] ?? 0), 'users' => (int)($row['users'] ?? 0), 'pages' => (int)($row['pages'] ?? 0)];
    }
    return $days;
}

/** Jour et heure (Maroc) où les clients commandent. @return array<int,array<int,int>> [1=lundi..7][0..23] */
function admin_peak_hours(PDO $db, array $period): array
{
    $grid = array_fill(1, 7, array_fill(0, 24, 0));
    $query = $db->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m-%d %H:00:00') AS hour, COUNT(*) AS total FROM " . admin_orders_sql($db) . ' o WHERE created_at>=? AND created_at<? GROUP BY hour');
    $query->execute([$period['from'], $period['to']]);
    $zone = new DateTimeZone('Africa/Casablanca');
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $local = (new DateTimeImmutable((string)$row['hour'], new DateTimeZone('UTC')))->setTimezone($zone);
        $grid[(int)$local->format('N')][(int)$local->format('G')] += (int)$row['total'];
    }
    return $grid;
}

/** Chaque service : entreprises, commandes et montant confirmés sur la période. */
function admin_by_service(PDO $db, array $period): array
{
    $query = $db->prepare("SELECT bt.type_key, bt.name, COUNT(DISTINCT b.id) AS businesses, COUNT(o.business_id) AS orders,
            COALESCE(SUM(o.state='done'),0) AS done, COALESCE(SUM(CASE WHEN o.state='done' AND o.currency='MAD' THEN o.amount END),0) AS revenue
        FROM business_types bt LEFT JOIN businesses b ON b.business_type_id=bt.id AND b.operational_status<>'archived'
        LEFT JOIN (SELECT * FROM " . admin_orders_sql($db) . " a WHERE a.created_at>=? AND a.created_at<?) o ON o.business_id=b.id
        WHERE bt.is_active=1 GROUP BY bt.id, bt.type_key, bt.name, bt.sort_order ORDER BY revenue DESC, orders DESC, bt.sort_order");
    $query->execute([$period['from'], $period['to']]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Entreprises avec le plus grand montant confirmé sur la période. */
function admin_top_businesses(PDO $db, array $period, int $limit = 8): array
{
    $query = $db->prepare("SELECT b.display_name, b.city, bt.name AS service, COUNT(*) AS done, SUM(CASE WHEN o.currency='MAD' THEN o.amount ELSE 0 END) AS revenue
        FROM " . admin_orders_sql($db) . " o INNER JOIN businesses b ON b.id=o.business_id INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE o.state='done' AND o.created_at>=? AND o.created_at<? GROUP BY b.id, b.display_name, b.city, bt.name ORDER BY revenue DESC, done DESC LIMIT {$limit}");
    $query->execute([$period['from'], $period['to']]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Villes où se trouvent les entreprises. */
function admin_cities(PDO $db, int $limit = 8): array
{
    return $db->query("SELECT city, COUNT(*) AS businesses FROM businesses WHERE operational_status<>'archived' AND city IS NOT NULL AND city<>''
        GROUP BY city ORDER BY businesses DESC, city LIMIT {$limit}")->fetchAll(PDO::FETCH_ASSOC);
}

/** Services actifs, pour les filtres. @return array<string,string> */
function admin_service_names(PDO $db): array
{
    return $db->query('SELECT type_key, name FROM business_types WHERE is_active=1 ORDER BY sort_order, name')->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Recherche : « 50% » cherche bien « 50% ». */
function admin_like(string $text): string
{
    return '%' . addcslashes($text, '\\%_') . '%';
}

/** Une page de liste. @return array{0:int,1:list<array>} total et lignes */
function admin_list(PDO $db, string $select, string $from, array $where, array $params, string $order, int $page, int $perPage = 25): array
{
    $condition = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    $count = $db->prepare("SELECT COUNT(*) FROM {$from}{$condition}");
    $count->execute($params);
    $rows = $db->prepare("SELECT {$select} FROM {$from}{$condition} ORDER BY {$order} LIMIT {$perPage} OFFSET " . (max(1, $page) - 1) * $perPage);
    $rows->execute($params);
    return [(int)$count->fetchColumn(), $rows->fetchAll(PDO::FETCH_ASSOC)];
}

/** @param array{q:string,service:string,etat:string} $filters */
function admin_businesses(PDO $db, array $filters, int $page): array
{
    $where = $params = [];
    if ($filters['q'] !== '') {
        $where[] = "(b.display_name LIKE ? OR b.city LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ?)";
        array_push($params, ...array_fill(0, 4, admin_like($filters['q'])));
    }
    if ($filters['service'] !== '') { $where[] = 'bt.type_key=?'; $params[] = $filters['service']; }
    if ($filters['etat'] !== '') { $where[] = admin_business_state_sql() . '=?'; $params[] = $filters['etat']; }
    [$total, $rows] = admin_list($db, "b.*, bt.name AS service, u.first_name, u.last_name, u.email, " . admin_business_state_sql() . " AS state,
            (SELECT COUNT(*) FROM " . admin_orders_sql($db) . " o WHERE o.business_id=b.id AND o.state='done') AS done",
        'businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id INNER JOIN users u ON u.id=b.owner_user_id',
        $where, $params, 'b.created_at DESC, b.id DESC', $page);
    foreach ($rows as &$row) $row['steps'] = in_array($row['state'], ['draft', 'pending', 'rejected'], true) ? admin_steps_done(business_verification_completeness($db, $row)) : null;
    return [$total, $rows];
}

/** « 4 sur 9 » : étapes terminées de l'inscription. */
function admin_steps_done(array $steps): string
{
    return count(array_filter(array_column($steps, 1))) . ' sur ' . count($steps);
}

/** @param array{q:string,role:string,etat:string} $filters */
function admin_users(PDO $db, array $filters, int $page): array
{
    $where = $params = [];
    if ($filters['q'] !== '') {
        $where[] = "(u.email LIKE ? OR u.phone LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ?)";
        array_push($params, ...array_fill(0, 3, admin_like($filters['q'])));
    }
    if ($filters['role'] !== '') {
        $where[] = 'EXISTS (SELECT 1 FROM user_roles r WHERE r.user_id=u.id AND r.role_code=? AND r.revoked_at IS NULL)';
        $params[] = $filters['role'];
    }
    if ($filters['etat'] !== '') { $where[] = 'u.status=?'; $params[] = $filters['etat']; }
    return admin_list($db, "u.public_id, u.first_name, u.last_name, u.email, u.phone, u.status, u.created_at, u.last_login_at,
            (SELECT GROUP_CONCAT(r.role_code ORDER BY r.role_code) FROM user_roles r WHERE r.user_id=u.id AND r.revoked_at IS NULL) AS roles,
            (SELECT COUNT(*) FROM " . admin_orders_sql($db) . ' o WHERE o.client_user_id=u.id) AS orders',
        'users u', $where, $params, 'u.created_at DESC, u.id DESC', $page);
}

/** @param array{q:string,service:string,etat:string} $filters */
function admin_orders(PDO $db, array $filters, int $page, int $perPage = 25): array
{
    $where = $params = [];
    if ($filters['q'] !== '') {
        $where[] = "(b.display_name LIKE ? OR o.title LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ?)";
        array_push($params, ...array_fill(0, 4, admin_like($filters['q'])));
    }
    if ($filters['service'] !== '') { $where[] = 'bt.type_key=?'; $params[] = $filters['service']; }
    if ($filters['etat'] !== '') { $where[] = 'o.state=?'; $params[] = $filters['etat']; }
    return admin_list($db, 'o.title, o.amount, o.currency, o.state, o.planned_at, o.created_at, b.display_name, bt.name AS service, u.first_name, u.last_name, u.email',
        admin_orders_sql($db) . ' o INNER JOIN businesses b ON b.id=o.business_id INNER JOIN business_types bt ON bt.id=b.business_type_id INNER JOIN users u ON u.id=o.client_user_id',
        $where, $params, 'o.created_at DESC, b.display_name, o.title', $page, $perPage);
}

/** Pastille d'état d'une commande, d'une entreprise ou d'un compte. */
function admin_badge(array $labels, string $state): string
{
    $tone = match ($state) { 'done', 'online', 'active' => 'ok', 'pending', 'rejected' => 'warn', 'lost', 'suspended', 'archived', 'deleted' => 'off', default => 'info' };
    return module_status($labels[$state] ?? $state, $tone);
}
