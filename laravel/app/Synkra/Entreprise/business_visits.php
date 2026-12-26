<?php
declare(strict_types=1);

/**
 * Qui a visité une entreprise et qui a acheté. Le propriétaire voit le nom complet, l'e-mail et le téléphone
 * d'une personne seulement après une commande ou une inscription chez lui ; avant, prénom et initiale.
 */

/** Page publique d'une entreprise : nom de route => paramètre qui porte son identifiant. */
const BUSINESS_VISIT_PAGES = ['site' => 'business', 'cars.agency' => 'agency', 'food.order' => 'kitchen', 'chef.book' => 'chef',
    'items.browse' => 'shop', 'experiences.browse' => 'host', 'appointments.browse' => 'place'];
/** Pages ouvertes par un article : route => [paramètre, table]. */
const BUSINESS_VISIT_ITEMS = ['cars.book' => ['vehicle', 'car_rental_vehicles'], 'rooms.browse' => ['space', 'resources']];

/** Compte la visite ; l'équipe de l'entreprise et l'administration ne sont pas comptées. */
function business_visit_count(PDO $db, string $route, string $visitor, ?int $userId): void
{
    if (isset(BUSINESS_VISIT_PAGES[$route])) {
        $id = module_input(request()->query(), BUSINESS_VISIT_PAGES[$route]) ?? '';
        $sql = 'SELECT b.id, b.owner_user_id FROM businesses b WHERE b.public_id=?';
    } elseif (isset(BUSINESS_VISIT_ITEMS[$route])) {
        [$key, $table] = BUSINESS_VISIT_ITEMS[$route];
        $id = module_input(request()->query(), $key) ?? '';
        $sql = "SELECT b.id, b.owner_user_id FROM businesses b INNER JOIN {$table} i ON i.business_id=b.id WHERE i.public_id=?";
    } else {
        return;
    }
    if (!module_is_uuid($id)) return;
    $query = $db->prepare($sql);
    $query->execute([strtolower($id)]);
    $business = $query->fetch(PDO::FETCH_ASSOC);
    if (!$business) return;
    if ($userId !== null) {
        if ((int)$business['owner_user_id'] === $userId || auth_user_has_role('synkra_admin')) return;
        $member = $db->prepare("SELECT 1 FROM business_members WHERE business_id=? AND user_id=? AND status='active'");
        $member->execute([$business['id'], $userId]);
        if ($member->fetchColumn()) return;
    }
    $db->prepare('INSERT INTO business_visits (business_id, visit_day, visitor, user_id, last_seen_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE pages=pages+1, last_seen_at=VALUES(last_seen_at), user_id=COALESCE(VALUES(user_id), user_id)')
        ->execute([$business['id'], now('Africa/Casablanca')->format('Y-m-d'), $visitor, $userId]);
}

/**
 * Personnes différentes entre deux dates UTC. Une personne qui a commandé a forcément ouvert la page :
 * elle compte comme visiteur, même si sa commande est plus ancienne que le comptage des visites.
 * @return array{visitors:int, ordered:int, buyers:int, loyal:int, rate:?float}
 */
function business_people(PDO $db, int $businessId, string $from, string $to): array
{
    $orders = admin_orders_sql($db, $businessId);
    $visitors = $db->prepare("SELECT COUNT(DISTINCT who) FROM (
            SELECT IF(user_id IS NULL, visitor, CONVERT(CONCAT('u', user_id) USING utf8mb4) COLLATE utf8mb4_unicode_ci) AS who FROM business_visits WHERE business_id=? AND visit_day>? AND visit_day<=?
            UNION SELECT CONVERT(CONCAT('u', client_user_id) USING utf8mb4) COLLATE utf8mb4_unicode_ci FROM {$orders} o WHERE created_at>=? AND created_at<?) p");
    $visitors->execute([$businessId, substr($from, 0, 10), (new DateTimeImmutable($to, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Casablanca'))->format('Y-m-d'), $from, $to]);
    $people = $db->prepare("SELECT COUNT(*) AS ordered, COALESCE(SUM(done>0),0) AS buyers, COALESCE(SUM(done>1),0) AS loyal
        FROM (SELECT client_user_id, SUM(state='done') AS done FROM {$orders} o WHERE created_at>=? AND created_at<? GROUP BY client_user_id) c");
    $people->execute([$from, $to]);
    $result = ['visitors' => (int)$visitors->fetchColumn()] + array_map('intval', $people->fetch(PDO::FETCH_ASSOC));
    $result['rate'] = $result['visitors'] > 0 ? round($result['buyers'] * 100 / $result['visitors'], 1) : null;
    return $result;
}

/** 30 derniers jours, jours vides inclus. @return list<array{label:string, visits:int, members:int, pages:int}> */
function business_daily_visits(PDO $db, int $businessId): array
{
    $start = (new DateTimeImmutable('today', new DateTimeZone('Africa/Casablanca')))->modify('-29 days');
    $query = $db->prepare('SELECT visit_day, COUNT(*) AS visits, COUNT(DISTINCT user_id) AS members, SUM(pages) AS pages FROM business_visits WHERE business_id=? AND visit_day>=? GROUP BY visit_day');
    $query->execute([$businessId, $start->format('Y-m-d')]);
    $byDay = array_column($query->fetchAll(PDO::FETCH_ASSOC), null, 'visit_day');
    $days = [];
    for ($i = 0; $i < 30; $i++) {
        $day = $start->modify("+{$i} days");
        $row = $byDay[$day->format('Y-m-d')] ?? [];
        $days[] = ['label' => $day->format('d/m'), 'visits' => (int)($row['visits'] ?? 0), 'members' => (int)($row['members'] ?? 0), 'pages' => (int)($row['pages'] ?? 0)];
    }
    return $days;
}

/** Personnes connectées venues sans commander ni s'inscrire. @return array{items:list<array>, total:int, anonymous:int} */
function business_visitors_without_order(PDO $db, int $businessId, int $page, int $perPage = 25): array
{
    $where = 'v.business_id=? AND u.deleted_at IS NULL AND u.id NOT IN ' . crm_customer_ids_sql($db, $businessId);
    $count = $db->prepare("SELECT COUNT(DISTINCT u.id) FROM business_visits v INNER JOIN users u ON u.id=v.user_id WHERE {$where}");
    $count->execute([$businessId]);
    $query = $db->prepare("SELECT u.first_name, LEFT(u.last_name, 1) AS initial, COUNT(DISTINCT v.visit_day) AS visits, SUM(v.pages) AS pages, MAX(v.last_seen_at) AS last_seen
        FROM business_visits v INNER JOIN users u ON u.id=v.user_id WHERE {$where} GROUP BY u.id, u.first_name, u.last_name ORDER BY last_seen DESC, u.id LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
    $query->execute([$businessId]);
    $anonymous = $db->prepare('SELECT COUNT(DISTINCT visitor) FROM business_visits WHERE business_id=? AND user_id IS NULL');
    $anonymous->execute([$businessId]);
    return ['items' => $query->fetchAll(PDO::FETCH_ASSOC), 'total' => (int)$count->fetchColumn(), 'anonymous' => (int)$anonymous->fetchColumn()];
}
