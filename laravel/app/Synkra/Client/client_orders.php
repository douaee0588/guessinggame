<?php
declare(strict_types=1);

/**
 * « Mes réservations » : toutes les réservations et commandes d'un client, tous services confondus
 * (salles, véhicules, repas, chefs, tenues, vélos, activités, hammam, studio, chauffeur).
 */

/** Par métier : [nom, photo du menu client, page des réservations du client, page pour réserver]. */
function client_order_service(string $typeKey): array
{
    return match ($typeKey) {
        'car_rental' => ['Location de véhicules', 'Mes locations', route('cars.mine'), route('cars.agencies')],
        'moroccan_kitchen' => ['Cuisine marocaine', 'Cuisine marocaine', route('food.mine'), route('food.order')],
        'pastry_orders' => ['Pâtisserie marocaine', 'Pâtisserie', route('food.mine'), route('food.order') . '?type=patisserie'],
        'wedding_caterer' => ['Traiteur et réceptions', 'Traiteur et réceptions', route('food.mine'), route('food.order') . '?type=traiteur'],
        'private_chef' => ['Chef à domicile', 'Chef à domicile', route('chef.mine'), route('chef.book')],
        'outfit_rental' => ['Caftans et tenues', 'Caftans et tenues', route('items.mine'), route('items.browse') . '?type=outfit_rental'],
        'bike_scooter' => ['Vélos et scooters', 'Vélos et scooters', route('items.mine'), route('items.browse') . '?type=bike_scooter'],
        'cooking_class' => ['Cours de cuisine', 'Cours de cuisine', route('experiences.mine'), route('experiences.browse') . '?type=cooking_class'],
        'desert_tours' => ['Excursions', 'Excursions', route('experiences.mine'), route('experiences.browse') . '?type=desert_tours'],
        'hammam_spa' => ['Hammam et spa', 'Hammam et spa', route('appointments.mine'), route('appointments.browse') . '?type=hammam_spa'],
        'photo_studio' => ['Studio photo', 'Studio photo', route('appointments.mine'), route('appointments.browse') . '?type=photo_studio'],
        'driver_service' => ['Chauffeur privé', 'Chauffeur privé', route('appointments.mine'), route('appointments.browse') . '?type=driver_service'],
        default => ['Salles et coworking', 'Salles et coworking', route('reservations'), route('rooms.browse')],
    };
}

/** Nom montré au client : les salles sont un seul service, « Salles et coworking », sans nom d'agence. */
const CLIENT_SHOP_NAME = "(CASE WHEN b.business_type_id=(SELECT id FROM business_types WHERE type_key='coworking') THEN CONCAT('Salles et coworking', IF(COALESCE(b.city,'')='','',CONCAT(' · ',b.city))) ELSE b.display_name END)";

/** États affichés : [texte, couleur]. */
const CLIENT_ORDER_STATUS = [
    'pending' => ['En attente', 'warn'], 'confirmed' => ['Confirmée', 'ok'], 'accepted' => ['Acceptée', 'ok'], 'preparing' => ['En préparation', 'info'],
    'ready' => ['Prête', 'ok'], 'on_the_way' => ['En livraison', 'info'], 'picked_up' => ['En cours', 'info'], 'returned' => ['Terminée', 'ok'],
    'completed' => ['Terminée', 'ok'], 'refused' => ['Refusée', 'off'], 'cancelled' => ['Annulée', 'off'], 'expired' => ['Expirée', 'off'], 'no_show' => ['Absent', 'off'],
];
const CLIENT_ORDER_DONE = "('confirmed','accepted','preparing','ready','on_the_way','picked_up','returned','completed')";

/** Sous-requête de toutes les commandes du client : kind, public_id, business_id, status, title, planned_at, amount, currency, created_at. */
function client_orders_sql(PDO $db, int $userId): string
{
    $text = static fn(string $sql): string => "CONVERT({$sql} USING utf8mb4) COLLATE utf8mb4_unicode_ci";
    $parts = [];
    foreach (ADMIN_ORDER_TABLES as $table => [$amount, , , $planned, $title, $join]) {
        if (!module_table_exists($db, $table)) continue;
        if ($table === 'food_orders') $title = "COALESCE((SELECT LEFT(GROUP_CONCAT(CONCAT(i.quantity,' × ',i.dish_name) SEPARATOR ', '),200) FROM food_order_items i WHERE i.order_id=k.id), {$title})";
        $status = $table === 'reservations'
            ? "CASE WHEN k.status='cancelled' AND k.cancellation_reason='hold_expired' THEN 'expired'
                WHEN k.status='pending' AND (k.hold_expires_at<=UTC_TIMESTAMP() OR k.starts_at<=UTC_TIMESTAMP()) THEN 'expired' ELSE k.status END"
            : 'k.status';
        $parts[] = "SELECT {$text("'{$table}'")} AS kind, {$text('k.public_id')} AS public_id, k.business_id, {$text($status)} AS status, {$text($title)} AS title,
            CAST({$planned} AS DATETIME) AS planned_at, CAST({$amount} AS DECIMAL(12,2)) AS amount, {$text('k.currency')} AS currency, k.created_at
            FROM {$table} k {$join} WHERE k.client_user_id={$userId}";
    }
    return '(' . implode(' UNION ALL ', $parts) . ')';
}

/** Page des réservations reçues d'un compte entreprise : celle de son métier, null si ce sont des salles. */
function pro_bookings_url(PDO $db, int $ownerId, string $businessPublicId = ''): ?string
{
    $query = $db->prepare("SELECT b.public_id, bt.type_key FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE b.owner_user_id=? AND b.verification_status='approved' AND b.operational_status<>'archived'" . ($businessPublicId !== '' ? ' AND b.public_id=?' : '') . ' ORDER BY b.id');
    $query->execute($businessPublicId !== '' ? [$ownerId, $businessPublicId] : [$ownerId]);
    $list = $query->fetchAll(PDO::FETCH_ASSOC);
    if ($list === [] || in_array('coworking', array_column($list, 'type_key'), true)) return null;
    if (count($list) > 1) return route('professional-workspace');
    return pro_trade((string)$list[0]['type_key'])['manage'] . '?business=' . rawurlencode((string)$list[0]['public_id']);
}
