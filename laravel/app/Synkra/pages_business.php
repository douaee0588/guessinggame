<?php
declare(strict_types=1);

/** Constantes et fonctions propres à ces pages. */

function owner_reservation_escape(string $value): string
{
    return auth_h($value);
}


function owner_reservation_zone(string $name): DateTimeZone
{
    try {
        return new DateTimeZone($name);
    } catch (Throwable $error) {
        return new DateTimeZone('UTC');
    }
}


function owner_reservation_local_time(string $utcValue, DateTimeZone $zone): DateTimeImmutable
{
    return (new DateTimeImmutable($utcValue, new DateTimeZone('UTC')))->setTimezone($zone);
}


function owner_reservation_image(?string $path): string
{
    $path = trim((string)$path);
    if ($path !== '' && !str_contains($path, '..')
        && preg_match('~\Aassets/[A-Za-z0-9_./-]+\.(?:avif|gif|jpe?g|png|webp)\z~iD', $path) === 1) {
        return $path;
    }
    return 'assets/images/hero-morocco.jpg';
}


function owner_reservation_period(array $row, DateTimeZone $zone): array
{
    if ($row['pricing_unit'] === 'day' && $row['local_start_date'] && $row['local_end_date']) {
        $start = new DateTimeImmutable((string)$row['local_start_date'], $zone);
        $endExclusive = new DateTimeImmutable((string)$row['local_end_date'], $zone);
        $lastReserved = $endExclusive->modify('-1 day');
        $title = pro_date($start) . ' – ' . pro_date($lastReserved);
        if ($start->format('Y-m-d') === $lastReserved->format('Y-m-d')) $title = pro_date($start);
        return ['title' => $title, 'detail' => $start->format('d/m/Y') . ' – ' . $lastReserved->format('d/m/Y')];
    }
    $start = owner_reservation_local_time((string)$row['starts_at'], $zone);
    $end = owner_reservation_local_time((string)$row['ends_at'], $zone);
    return ['title' => pro_date($start), 'detail' => $start->format('d/m/Y · H:i') . ' – ' . $end->format('H:i')];
}


function owner_reservation_status_label(string $status): string
{
    return match ($status) {
        'pending' => t('En attente'),
        'confirmed' => t('Confirmées'),
        'refused' => t('Refusées'),
        'cancelled' => t('Annulées'),
        'expired' => t('Expirée'),
        default => t('État inconnu'),
    };
}

function business_discard_changes_reply(int $status, array $payload): Illuminate\Http\JsonResponse
{
    return synkra_json($status, $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

function business_onboarding_uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-'
        . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
}


function business_onboarding_fetch_draft(PDO $db, int $userId, string $publicId): array
{
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId)) {
        response_status(404);
        return response(t('Ce brouillon n’est pas disponible.'));
    }
    $query = $db->prepare('SELECT b.id,b.public_id,b.owner_user_id,b.business_type_id,b.display_name,b.legal_name,
            b.description,b.country_code,b.city,b.address_line_1,b.contact_email,b.contact_phone,b.time_zone,
            b.template_key,b.verification_status,b.operational_status,bt.name AS category,bt.type_key
        FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1');
    $query->execute([strtolower($publicId), $userId]);
    $draft = $query->fetch(PDO::FETCH_ASSOC);
    if (!$draft) {
        response_status(404);
        return response(t('Ce brouillon n’est pas disponible.'));
    }
    return $draft;
}

function business_publish_changes_reply(int $status, array $payload): Illuminate\Http\JsonResponse
{
    return synkra_json($status, $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

function professional_page_escape(string $value): string { return auth_h($value); }

function professional_settings_escape(string $value): string { return auth_h($value); }


function professional_settings_post_time($value): string { return is_string($value) ? $value : ''; }

function business_site_json_response(int $status, array $payload): Illuminate\Http\JsonResponse
{
    return synkra_json($status, $payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}
