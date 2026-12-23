<?php
declare(strict_types=1);

/** Constantes et fonctions propres à ces pages. */

function client_reservation_escape(string $value): string
{
    return auth_h($value);
}


function client_reservation_zone(string $name): DateTimeZone
{
    try {
        return new DateTimeZone($name);
    } catch (Throwable $error) {
        return new DateTimeZone('UTC');
    }
}


function client_reservation_local_time(string $utcValue, DateTimeZone $zone): DateTimeImmutable
{
    return (new DateTimeImmutable($utcValue, new DateTimeZone('UTC')))->setTimezone($zone);
}


function client_reservation_image(?string $path): string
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
        $startFormat = $start->format('Y') === $lastReserved->format('Y') ? 'M j' : 'M j, Y';
        $title = $start->format($startFormat) . ' – ' . $lastReserved->format('M j, Y');
        if ($start->format('Y-m-d') === $lastReserved->format('Y-m-d')) $title = $start->format('M j, Y');
        return [
            'title' => $title,
            'detail' => 'Last reserved day: ' . $lastReserved->format('M j, Y') . ' · Exclusive end date: ' . $endExclusive->format('M j, Y'),
        ];
    }

    $start = client_reservation_local_time((string)$row['starts_at'], $zone);
    $end = client_reservation_local_time((string)$row['ends_at'], $zone);
    return [
        'title' => $start->format('D, M j, Y'),
        'detail' => $start->format('g:i A') . ' – ' . $end->format('g:i A') . ' · ' . $zone->getName(),
    ];
}


function client_reservation_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'refused' => 'Refused',
        'cancelled' => 'Cancelled',
        'expired' => 'Expired',
        default => 'Status unavailable',
    };
}
