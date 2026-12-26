<?php
declare(strict_types=1);

/** Sur la page d'une entreprise : ouvert ou fermé, note, favori, horaires et avis des clients. */

const SHOP_DAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

/** Horaires de la semaine (1 = lundi) : [ouverture, fermeture], null = fermé. Tableau vide si l'entreprise ne les a pas écrits. */
function shop_hours(PDO $db, int $businessId): array
{
    $hours = [];
    $query = $db->prepare('SELECT weekday, is_closed, opens_at, closes_at FROM business_hours WHERE business_id=? ORDER BY weekday');
    $query->execute([$businessId]);
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $hours[(int)$row['weekday']] = (int)$row['is_closed'] === 1 || $row['opens_at'] === null ? null : [substr($row['opens_at'], 0, 5), substr((string)$row['closes_at'], 0, 5)];
    }
    if ($hours !== [] || !module_table_exists($db, 'appointment_settings')) return $hours;
    $settings = appt_settings($db, $businessId); // hammam, studio, chauffeur : horaires des rendez-vous
    if (isset($settings['is_new'])) return [];
    foreach (range(1, 7) as $day) $hours[$day] = in_array($day % 7, appt_closed_days($settings), true) ? null : [substr($settings['opens_at'], 0, 5), substr($settings['closes_at'], 0, 5)];
    return $hours;
}

/** « Ouvert, ferme à 18:00 », « Fermé »… et si c'est ouvert. @return array{0:string,1:bool}|null */
function shop_open_state(array $hours, string $timeZone): ?array
{
    if ($hours === []) return null;
    $now = new DateTimeImmutable('now', new DateTimeZone($timeZone));
    $today = $hours[(int)$now->format('N')] ?? null;
    if ($today === null) return ['Fermé aujourd’hui', false];
    $time = $now->format('H:i');
    if ($time < $today[0]) return ['Fermé, ouvre à ' . $today[0], false];
    return $time < $today[1] ? ['Ouvert, ferme à ' . $today[1], true] : ['Fermé, ouvrait jusqu’à ' . $today[1], false];
}

/** Une cuisine ne reçoit pas de commande pour une heure où elle est fermée. $local : AAAA-MM-JJ HH:MM… */
function food_check_hours(PDO $db, int $businessId, string $local): void
{
    $when = new DateTimeImmutable($local);
    $hours = shop_hours($db, $businessId);
    if ($hours === []) return;
    $day = $hours[(int)$when->format('N')] ?? null;
    if ($day === null) throw new ModuleException('La cuisine est fermée ce jour-là. Choisissez un autre jour.');
    if ($when->format('H:i') < $day[0] || $when->format('H:i') > $day[1]) throw new ModuleException("Ce jour-là, la cuisine est ouverte de {$day[0]} à {$day[1]}. Choisissez une autre heure.");
}

function shop_panel(PDO $db, string $publicId, ?array $room = null): ?array
{
    $business = module_public_business($db, $publicId);
    if (!$business) return null;
    $user = auth_user();
    $hours = shop_hours($db, $business['id']);
    return $business + ['hours' => $hours, 'open' => shop_open_state($hours, (string)$business['time_zone']), 'summary' => reviews_summary($db, $business['id']),
        'reviews' => reviews_public_list($db, $business['id'], 1, 5), 'favorite' => $user && favorites_is_favorite($db, (int)$user['id'], $business['id'], (int)($room['resource_id'] ?? 0)), 'room' => $room['public_id'] ?? null];
}
