<?php
declare(strict_types=1);

/**
 * Module 20 — Rappel de la veille, pour tous les services.
 *
 * Une commande acceptée pour le 23 : le 22, le client reçoit « N'oubliez pas, c'est demain »
 * (cloche du site et e-mail). Un seul rappel par commande et par date.
 *
 * Lancé par worker.php, et aussi par les visites du site (au plus toutes les 10 minutes) :
 * XAMPP n'a donc rien à programmer tant que le site est utilisé.
 */

const DAY_BEFORE_FROM_HOUR = 9;      // pas d'e-mail pendant la nuit
const DAY_BEFORE_EVERY_SECONDS = 600;

/** Commandes confirmées de chaque service : [table et jointures, date, nom, statuts, page du client, date seule ?] */
function day_before_sources(): array
{
    return [
        'food' => ['food_orders k', 'k.requested_for', "''", ['accepted', 'preparing', 'ready'], 'modules/38-moroccan-food/mine.php', false],
        'chef' => ['chef_bookings k', 'k.event_at', 'k.menu_title', ['confirmed'], 'modules/39-private-chef/mine.php', false],
        'car' => ['car_rental_bookings k INNER JOIN car_rental_vehicles v ON v.id=k.vehicle_id', 'k.pickup_at', "CONCAT(v.brand,' ',v.model)", ['confirmed'], 'modules/37-car-rental/mine.php', false],
        'rental' => ['rental_item_bookings k', 'k.start_date', 'k.item_name', ['confirmed'], 'modules/40-item-rental/mine.php', true],
        'experience' => ["experience_bookings k INNER JOIN experience_sessions s ON s.id=k.session_id AND s.status='open' INNER JOIN experiences e ON e.id=s.experience_id",
            's.starts_at', 'e.title', ['confirmed'], 'modules/41-experiences/mine.php', false],
        'appointment' => ['appointments k', 'k.starts_at', 'k.service_name', ['confirmed'], 'modules/42-appointments/mine.php', false],
        'room' => ['reservations k INNER JOIN resources rs ON rs.id=k.resource_id', 'k.starts_at', 'rs.name', ['confirmed'], 'reservations.php', false],
    ];
}

/**
 * Date locale de la commande si elle est demain, sinon null.
 * @return array{day:string,label:string}|null
 */
function day_before_match(string $value, bool $dateOnly, string $timeZone, DateTimeImmutable $now): ?array
{
    try {
        $zone = new DateTimeZone($timeZone !== '' ? $timeZone : 'Africa/Casablanca');
    } catch (Throwable) {
        $zone = new DateTimeZone('Africa/Casablanca');
    }
    $local = $now->setTimezone($zone);
    if ((int)$local->format('G') < DAY_BEFORE_FROM_HOUR) return null;
    $date = $dateOnly ? new DateTimeImmutable(substr($value, 0, 10), $zone) : (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone($zone);
    if ($date->format('Y-m-d') !== $local->modify('+1 day')->format('Y-m-d')) return null;
    return ['day' => $date->format('Y-m-d'), 'label' => $date->format('d/m/Y') . ($dateOnly ? '' : ' à ' . $date->format('H:i'))];
}

/** @return array{title:string,body:string} */
function day_before_message(string $kind, string $item, string $business, string $label): array
{
    $food = $kind === 'food';
    return ['title' => ($food ? 'Votre commande' : 'Votre réservation') . ' est demain',
        'body' => 'N’oubliez pas : votre ' . ($food ? 'commande' : 'réservation « ' . $item . ' »') . ' chez ' . $business . ' est demain, le ' . $label . '.'];
}

function day_before_ensure_schema(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS booking_reminders_sent (
        kind VARCHAR(20) NOT NULL, booking_id INT UNSIGNED NOT NULL, event_day DATE NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (kind, booking_id, event_day)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

/** Prépare les rappels des commandes de demain. @return int nombre de clients prévenus */
function day_before_schedule(PDO $db, ?DateTimeImmutable $now = null): int
{
    day_before_ensure_schema($db);
    $now ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $from = $now->setTimezone(new DateTimeZone('UTC'));
    $claim = $db->prepare('INSERT IGNORE INTO booking_reminders_sent (kind, booking_id, event_day) VALUES (?, ?, ?)');
    $count = 0;
    foreach (day_before_sources() as $kind => [$tables, $date, $item, $statuses, $link, $dateOnly]) {
        try {
            $query = $db->prepare("SELECT k.id, k.client_user_id, k.business_id, {$date} AS happens_at, {$item} AS item, b.display_name, b.time_zone
                FROM {$tables} INNER JOIN businesses b ON b.id=k.business_id
                WHERE k.status IN ('" . implode("','", $statuses) . "') AND {$date} >= ? AND {$date} <= ? ORDER BY {$date} LIMIT 500");
            $query->execute([$from->format($dateOnly ? 'Y-m-d' : 'Y-m-d H:i:s'), $from->modify('+3 days')->format('Y-m-d H:i:s')]);
            $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            continue; // service pas installé dans cette base
        }
        foreach ($rows as $row) {
            $match = day_before_match((string)$row['happens_at'], $dateOnly, (string)$row['time_zone'], $now);
            if ($match === null) continue;
            $claim->execute([$kind, (int)$row['id'], $match['day']]);
            if ($claim->rowCount() !== 1) continue; // déjà prévenu
            $message = day_before_message($kind, (string)$row['item'], (string)$row['display_name'], $match['label']);
            try {
                notifications_notify($db, (int)$row['client_user_id'], (int)$row['business_id'], 'reservation_tomorrow', $message['title'], $message['body'], $link);
                $count++;
            } catch (Throwable $e) {
                $db->prepare('DELETE FROM booking_reminders_sent WHERE kind=? AND booking_id=? AND event_day=?')->execute([$kind, (int)$row['id'], $match['day']]);
                error_log('SYNKRA day-before reminder failed: ' . get_class($e));
            }
        }
    }
    return $count;
}

/** Prépare puis envoie. Un rappel resté en file plus de 12 heures est annulé : « demain » ne serait plus vrai. */
function day_before_run(PDO $db): void
{
    day_before_schedule($db);
    $db->exec("UPDATE notification_queue SET status='cancelled' WHERE event_key='reservation_tomorrow' AND status='queued' AND created_at < CURRENT_TIMESTAMP - INTERVAL 12 HOUR");
    require_once dirname(__DIR__, 2) . '/backend/config/mailer.php';
    if (!mailer_missing_configuration()) notifications_process_queue($db, notifications_default_senders(), 10, 0, 'reservation_tomorrow');
}

/** À appeler sur une page visitée : le travail se fait une fois la page envoyée. */
function day_before_on_visit(): void
{
    static $planned = false;
    if ($planned || PHP_SAPI === 'cli') return;
    $planned = true;
    $stamp = sys_get_temp_dir() . '/synkra-rappels-' . md5(__DIR__);
    if (is_file($stamp) && time() - (int)filemtime($stamp) < DAY_BEFORE_EVERY_SECONDS) return;
    if (!@touch($stamp)) return;
    register_shutdown_function(static function (): void {
        try {
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            ignore_user_abort(true);
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            else { while (ob_get_level() > 0 && @ob_end_flush()); flush(); }
            $db = auth_db();
            if (!$db->inTransaction()) day_before_run($db);
        } catch (Throwable $e) {
            error_log('SYNKRA day-before reminders failed: ' . get_class($e));
        }
    });
}
