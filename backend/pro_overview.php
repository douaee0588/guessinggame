<?php
declare(strict_types=1);

/**
 * Vue d'ensemble de l'espace professionnel, pour tous les métiers.
 * Chaque métier range ses réservations dans sa propre table : ce fichier les lit toutes de la même façon.
 */

require_once __DIR__ . '/i18n.php';

/**
 * métier => où lire les réservations et les offres, et vers quelles pages envoyer le professionnel.
 *  bookings : table (alias k), jointures, date, titre, total ; pending/done : statuts à confirmer et confirmés
 *  offers   : table et condition des prestations visibles par les clients
 *  manage   : page des réservations ; catalog : page des prestations
 */
function pro_trade(string $typeKey): array
{
    $appointments = ['table' => 'appointments k', 'date' => 'k.starts_at', 'title' => 'k.service_name', 'total' => 'k.price', 'pending' => ['pending'], 'done' => ['confirmed', 'completed'],
        'offers' => ['appointment_services', 'is_active=1'], 'manage' => 'modules/42-appointments/agenda.php', 'catalog' => 'modules/42-appointments/services.php',
        'manage_label' => 'Mon agenda', 'catalog_label' => 'Prestations et horaires', 'icon' => 'calendar'];
    $food = ['table' => 'food_orders k', 'date' => 'k.requested_for', 'title' => "'Commande'", 'total' => 'k.total', 'pending' => ['pending'], 'done' => ['accepted', 'preparing', 'ready', 'on_the_way', 'completed'],
        'offers' => ['food_dishes', 'is_available=1'], 'manage' => 'modules/38-moroccan-food/orders.php', 'catalog' => 'modules/38-moroccan-food/menu.php',
        'manage_label' => 'Mes commandes', 'catalog_label' => 'Ma carte et mes prix', 'icon' => 'tajine'];
    $items = ['table' => 'rental_item_bookings k', 'date' => 'k.start_date', 'title' => 'k.item_name', 'total' => 'k.total_price', 'pending' => ['pending'], 'done' => ['confirmed', 'picked_up', 'returned'],
        'offers' => ['rental_items', 'is_active=1'], 'manage' => 'modules/40-item-rental/rentals.php', 'catalog' => 'modules/40-item-rental/items.php',
        'manage_label' => 'Mes locations', 'catalog_label' => 'Mes articles et mes prix', 'icon' => 'dress'];
    $experiences = ['table' => 'experience_bookings k', 'join' => 'INNER JOIN experience_sessions s ON s.id=k.session_id INNER JOIN experiences e ON e.id=s.experience_id',
        'date' => 's.starts_at', 'title' => 'e.title', 'total' => 'k.total_price', 'pending' => [], 'done' => ['confirmed'],
        'offers' => ['experiences', 'is_active=1'], 'manage' => 'modules/41-experiences/participants.php', 'catalog' => 'modules/41-experiences/manage.php',
        'manage_label' => 'Participants', 'catalog_label' => 'Activités et séances', 'icon' => 'compass'];
    return match ($typeKey) {
        'car_rental' => ['table' => 'car_rental_bookings k', 'join' => 'INNER JOIN car_rental_vehicles v ON v.id=k.vehicle_id', 'date' => 'k.pickup_at',
            'title' => "CONCAT(v.brand,' ',v.model)", 'total' => 'k.total_price', 'pending' => ['pending'], 'done' => ['confirmed', 'picked_up', 'returned'],
            'offers' => ['car_rental_vehicles', "status='available'"], 'manage' => 'modules/37-car-rental/rentals.php', 'catalog' => 'modules/37-car-rental/fleet.php',
            'manage_label' => 'Mes locations', 'catalog_label' => 'Mes véhicules et mes prix', 'icon' => 'car'],
        'moroccan_kitchen', 'wedding_caterer', 'pastry_orders' => $food,
        'private_chef' => ['table' => 'chef_bookings k', 'date' => 'k.event_at', 'title' => 'k.menu_title', 'total' => 'k.total_price', 'pending' => ['pending'], 'done' => ['confirmed', 'completed'],
            'offers' => ['chef_menus', 'is_active=1'], 'manage' => 'modules/39-private-chef/bookings.php', 'catalog' => 'modules/39-private-chef/chef.php',
            'manage_label' => 'Mes demandes', 'catalog_label' => 'Mon profil et mes menus', 'icon' => 'chef'],
        'outfit_rental', 'bike_scooter' => $items,
        'cooking_class', 'desert_tours' => $experiences,
        'hammam_spa', 'photo_studio', 'driver_service' => $appointments,
        default => ['table' => 'reservations k', 'join' => 'INNER JOIN resources rs ON rs.id=k.resource_id', 'date' => 'k.starts_at', 'title' => 'rs.name', 'total' => 'k.total_price',
            'pending' => ['pending'], 'pending_sql' => 'k.hold_expires_at>UTC_TIMESTAMP()', 'done' => ['confirmed'], 'offers' => ['resources', "status='active'"],
            'manage' => 'business-dashboard.php', 'catalog' => 'business-resources.php', 'manage_label' => 'Réservations', 'catalog_label' => 'Mes salles et mes prix', 'icon' => 'building'],
    };
}

/** Page publique du métier : les prestations de l'entreprise, à réserver. null pour le coworking (site.php les affiche). */
function pro_public_offers(string $typeKey, string $publicId): ?string
{
    $id = rawurlencode($publicId);
    return match ($typeKey) {
        'car_rental' => "modules/37-car-rental/agency.php?agency={$id}",
        'moroccan_kitchen', 'wedding_caterer', 'pastry_orders' => "modules/38-moroccan-food/order.php?kitchen={$id}",
        'private_chef' => "modules/39-private-chef/book.php?chef={$id}",
        'outfit_rental', 'bike_scooter' => "modules/40-item-rental/browse.php?type={$typeKey}&shop={$id}",
        'cooking_class', 'desert_tours' => "modules/41-experiences/browse.php?type={$typeKey}&host={$id}",
        'hammam_spa', 'photo_studio', 'driver_service' => "modules/42-appointments/browse.php?type={$typeKey}&place={$id}",
        default => null,
    };
}

/** Premières prestations de l'entreprise pour son site : nom, texte, prix et photo. @return list<array> */
function pro_site_offers(PDO $db, int $businessId, string $publicId, string $typeKey, int $limit = 9): array
{
    $modules = dirname(__DIR__) . '/modules/';
    [$table, $condition] = pro_trade($typeKey)['offers'];
    try {
        $query = $db->prepare("SELECT * FROM {$table} WHERE business_id=? AND {$condition} ORDER BY id LIMIT " . $limit);
        $query->execute([$businessId]);
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        switch ($table) {
            case 'car_rental_vehicles':
                require_once $modules . '37-car-rental/car_catalog.php';
                $read = static fn(array $r): array => [$r['brand'] . ' ' . $r['model'], '', $r['daily_price'], 'jour', car_photo_file($r)];
                break;
            case 'food_dishes':
                require_once $modules . '38-moroccan-food/moroccan_food.php';
                $read = static fn(array $r): array => [$r['name'], $r['description'], $r['price'], '', business_media_offer('dish', $r['id']) ?? food_dish_photo((string)$r['name'], $publicId)];
                break;
            case 'chef_menus':
                require_once $modules . '39-private-chef/private_chef.php';
                $photos = chef_menu_photo_map($db);
                $read = static fn(array $r): array => [$r['title'], $r['description'], $r['price_per_guest'], 'invité', business_media_offer('menu', $r['id']) ?? $photos[$r['public_id']] ?? null];
                break;
            case 'rental_items':
                require_once $modules . '40-item-rental/item_photos.php';
                $read = static fn(array $r): array => [$r['name'], $r['description'], $r['daily_price'], 'jour', rental_item_photo($r, $publicId)[0] ?? null];
                break;
            case 'experiences':
                require_once $modules . '41-experiences/exp_photos.php';
                $read = static fn(array $r): array => [$r['title'], $r['description'], $r['price_per_person'], 'personne', exp_activity_photo($typeKey, $r, $publicId)];
                break;
            case 'appointment_services':
                require_once $modules . '42-appointments/place_photos.php';
                $read = static fn(array $r): array => [$r['name'], $r['description'], $r['price'], '', appt_service_photo($typeKey, $r, $publicId)];
                break;
            default:
                return [];
        }
        return array_map(static function (array $row) use ($read): array {
            [$name, $text, $price, $unit, $photo] = $read($row);
            return ['name' => (string)$name, 'text' => (string)$text, 'price' => (string)$price, 'unit' => $unit, 'photo' => $photo, 'currency' => (string)($row['currency'] ?? 'MAD')];
        }, $rows);
    } catch (Throwable $e) {
        error_log('SYNKRA site offers could not load: ' . $e->getMessage());
        return []; // le bouton vers la page du métier reste affiché
    }
}

/** Nombre de prestations que les clients peuvent réserver. */
function pro_offer_count(PDO $db, int $businessId, string $typeKey): int
{
    [$table, $condition] = pro_trade($typeKey)['offers'];
    try {
        $query = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE business_id=? AND {$condition}");
        $query->execute([$businessId]);
        return (int)$query->fetchColumn();
    } catch (PDOException) {
        return 0; // service pas encore installé dans cette base
    }
}

/**
 * Chiffres d'une entreprise.
 * @return array{pending:int,today:int,week:int,revenue:float,offers:int,rating:?float,reviews:int,days:array<string,int>,next:list<array>}
 */
function pro_overview(PDO $db, array $business, ?DateTimeImmutable $now = null): array
{
    $id = (int)$business['id'];
    $trade = pro_trade((string)$business['type_key']);
    try { $zone = new DateTimeZone((string)($business['time_zone'] ?: 'Africa/Casablanca')); } catch (Throwable) { $zone = new DateTimeZone('Africa/Casablanca'); }
    $utc = new DateTimeZone('UTC');
    $today = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($zone)->setTime(0, 0);
    $dateOnly = str_ends_with($trade['date'], '_date');
    $edge = static fn(DateTimeImmutable $d): string => $dateOnly ? $d->format('Y-m-d') : $d->setTimezone($utc)->format('Y-m-d H:i:s');
    $out = ['pending' => 0, 'today' => 0, 'week' => 0, 'revenue' => 0.0, 'offers' => pro_offer_count($db, $id, (string)$business['type_key']),
        'rating' => null, 'reviews' => 0, 'days' => [], 'next' => []];
    for ($i = 0; $i < 7; $i++) $out['days'][$today->modify("+{$i} day")->format('Y-m-d')] = 0;

    $from = $trade['table'] . ' ' . ($trade['join'] ?? '');
    $quote = static fn(array $list): string => $list === [] ? "''" : "'" . implode("','", $list) . "'";
    $live = $quote(array_merge($trade['pending'], $trade['done']));
    try {
        if ($trade['pending'] !== []) {
            $query = $db->prepare("SELECT COUNT(*) FROM {$from} WHERE k.business_id=? AND k.status IN ({$quote($trade['pending'])}) AND " . ($trade['pending_sql'] ?? '1=1'));
            $query->execute([$id]);
            $out['pending'] = (int)$query->fetchColumn();
        }
        $query = $db->prepare("SELECT {$trade['date']} FROM {$from} WHERE k.business_id=? AND k.status IN ({$live}) AND {$trade['date']}>=? AND {$trade['date']}<?");
        $query->execute([$id, $edge($today), $edge($today->modify('+7 day'))]);
        foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $value) {
            $day = $dateOnly ? substr((string)$value, 0, 10) : (new DateTimeImmutable((string)$value, $utc))->setTimezone($zone)->format('Y-m-d');
            if (isset($out['days'][$day])) $out['days'][$day]++;
        }
        $out['week'] = array_sum($out['days']);
        $out['today'] = $out['days'][$today->format('Y-m-d')];

        $month = $today->modify('first day of this month');
        $query = $db->prepare("SELECT COALESCE(SUM({$trade['total']}),0) FROM {$from} WHERE k.business_id=? AND k.status IN ({$quote($trade['done'])}) AND {$trade['date']}>=? AND {$trade['date']}<?");
        $query->execute([$id, $edge($month), $edge($month->modify('+1 month'))]);
        $out['revenue'] = (float)$query->fetchColumn();

        $query = $db->prepare("SELECT {$trade['date']} AS at, {$trade['title']} AS title, {$trade['total']} AS total, k.status, k.currency, u.first_name, u.last_name
            FROM {$from} INNER JOIN users u ON u.id=k.client_user_id
            WHERE k.business_id=? AND k.status IN ({$live}) AND {$trade['date']}>=? ORDER BY {$trade['date']}, k.id LIMIT 5");
        $query->execute([$id, $dateOnly ? $edge($today) : ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc)->format('Y-m-d H:i:s')]);
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $local = $dateOnly ? new DateTimeImmutable((string)$row['at'], $zone) : (new DateTimeImmutable((string)$row['at'], $utc))->setTimezone($zone);
            $out['next'][] = ['at' => $local, 'has_time' => !$dateOnly, 'title' => (string)$row['title'], 'total' => (float)$row['total'], 'currency' => (string)$row['currency'],
                'pending' => in_array($row['status'], $trade['pending'], true), 'client' => trim($row['first_name'] . ' ' . mb_substr((string)$row['last_name'], 0, 1) . '.'),
                'business' => (string)$business['display_name']];
        }
    } catch (PDOException $e) {
        error_log('SYNKRA overview: ' . $e->getMessage());
    }
    try {
        $query = $db->prepare("SELECT AVG(rating), COUNT(*) FROM reviews WHERE business_id=? AND status='published'");
        $query->execute([$id]);
        [$average, $count] = $query->fetch(PDO::FETCH_NUM);
        $out['reviews'] = (int)$count;
        $out['rating'] = $count > 0 ? round((float)$average, 1) : null;
    } catch (PDOException) {
    }
    return $out;
}

/** Additionne les chiffres de plusieurs entreprises. @param list<array> $overviews */
function pro_overview_total(array $overviews): array
{
    $total = ['pending' => 0, 'today' => 0, 'week' => 0, 'revenue' => 0.0, 'days' => [], 'next' => []];
    foreach ($overviews as $one) {
        foreach (['pending', 'today', 'week', 'revenue'] as $key) $total[$key] += $one[$key];
        foreach ($one['days'] as $day => $count) $total['days'][$day] = ($total['days'][$day] ?? 0) + $count;
        $total['next'] = array_merge($total['next'], $one['next']);
    }
    ksort($total['days']);
    usort($total['next'], static fn(array $a, array $b): int => $a['at'] <=> $b['at']);
    $total['next'] = array_slice($total['next'], 0, 6);
    return $total;
}
