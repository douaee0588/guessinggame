<?php
declare(strict_types=1);

/** Affichage des réservations, chez le client et chez l’entreprise. */

function reservation_view_zone(string $name): DateTimeZone
{
    try {
        return new DateTimeZone($name);
    } catch (Throwable $error) {
        return new DateTimeZone('UTC');
    }
}


function reservation_view_local_time(string $utcValue, DateTimeZone $zone): DateTimeImmutable
{
    return (new DateTimeImmutable($utcValue, new DateTimeZone('UTC')))->setTimezone($zone);
}


function reservation_view_image(?string $path): string
{
    $path = trim((string)$path);
    if ($path !== '' && !str_contains($path, '..')
        && preg_match('~\Aassets/[A-Za-z0-9_./-]+\.(?:avif|gif|jpe?g|png|webp)\z~iD', $path) === 1) {
        return $path;
    }
    return 'assets/images/hero-morocco.jpg';
}


function client_reservation_period(array $row, DateTimeZone $zone): array
{
    if ($row['pricing_unit'] === 'day' && $row['local_start_date'] && $row['local_end_date']) {
        $start = new DateTimeImmutable((string)$row['local_start_date'], $zone);
        $endExclusive = new DateTimeImmutable((string)$row['local_end_date'], $zone);
        $lastReserved = $endExclusive->modify('-1 day');
        $oneDay = $start->format('Y-m-d') === $lastReserved->format('Y-m-d');
        $title = $oneDay ? 'Le ' . french_day($start) : 'Du ' . french_day($start) . ' au ' . french_day($lastReserved);
        return [
            'title' => $title,
            'detail' => $oneDay ? 'Toute la journée' : 'Journées entières',
        ];
    }

    $start = reservation_view_local_time((string)$row['starts_at'], $zone);
    $end = reservation_view_local_time((string)$row['ends_at'], $zone);
    return [
        'title' => ucfirst(french_day($start)),
        'detail' => $start->format('H:i') . ' – ' . $end->format('H:i'),
    ];
}


function client_reservation_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'En attente',
        'confirmed' => 'Confirmée',
        'refused' => 'Refusée',
        'cancelled' => 'Annulée',
        'expired' => 'Expirée',
        default => 'État inconnu',
    };
}
