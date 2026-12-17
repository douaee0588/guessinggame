<?php
declare(strict_types=1);

/**
 * E-mails envoyés après une action réussie (réinitialisation, dossier envoyé, site publié, réservations).
 * Un échec d'envoi n'annule jamais l'action : il est journalisé (email_delivery_log) et la page continue.
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/mailer.php';
require_once __DIR__ . '/config/platform_auth.php';

/** Lance l'envoi une fois la transaction validée ; les erreurs sont absorbées et journalisées. */
function synkra_email_after_commit(PDO $db, string $key, callable $send): void
{
    if ($db->inTransaction()) {
        error_log('SYNKRA email "' . $key . '" skipped: the transaction is still open.');
        return;
    }
    if (mailer_missing_configuration()) {
        synkra_email_log($db, $key, null, null, 'skipped', 'Email delivery is not configured.');
        return;
    }
    try {
        $send();
    } catch (Throwable $e) {
        error_log('SYNKRA email "' . $key . '" failed.');
        synkra_email_log($db, $key, null, null, 'failed', substr($e->getMessage(), 0, 200));
    }
}

function synkra_email_user(PDO $db, int $userId): ?array
{
    $query = $db->prepare("SELECT id, first_name, email FROM users WHERE id=? AND status IN ('active','pending') AND deleted_at IS NULL LIMIT 1");
    $query->execute([$userId]);
    $user = $query->fetch();
    return $user ?: null;
}

function synkra_email_deliver(PDO $db, string $key, array $user, string $subject, string $title, array $lines, ?string $buttonLabel = null, ?string $buttonUrl = null): bool
{
    $text = implode("\n\n", $lines) . ($buttonUrl !== null ? "\n\n" . $buttonLabel . ': ' . $buttonUrl : '') . "\n\n— SYNKRA";
    $html = mailer_html_layout($title, array_map('auth_h', $lines), $buttonLabel, $buttonUrl);
    $sent = synkra_mail_send((string)$user['email'], $subject, $text, $html);
    synkra_email_log($db, $key, (string)$user['email'], (int)$user['id'], $sent ? 'sent' : 'failed');
    return $sent;
}

function synkra_email_password_reset(PDO $db, int $userId, string $token, string $theme = 'coworking', string $next = '', string $business = ''): bool
{
    $user = synkra_email_user($db, $userId);
    if (!$user) return false;
    $link = synkra_app_url(platform_auth_url('reset-password.php', $theme, $next, ['token' => $token, 'business' => $business]));
    return synkra_email_deliver($db, 'password_recovery', $user, 'Reset your SYNKRA password', 'Reset your password', [
        'Hello ' . $user['first_name'] . ',',
        'We received a request to reset your SYNKRA password. This link works once and expires in 30 minutes.',
        'If you did not ask for this, ignore this email: your password stays the same.',
    ], 'Choose a new password', $link);
}

function synkra_email_business_owner(PDO $db, int $businessId): ?array
{
    $query = $db->prepare('SELECT b.public_id, b.display_name, u.id, u.first_name, u.email FROM businesses b
        INNER JOIN users u ON u.id=b.owner_user_id AND u.deleted_at IS NULL WHERE b.id=? LIMIT 1');
    $query->execute([$businessId]);
    $row = $query->fetch();
    return $row ?: null;
}

function synkra_email_application_submitted(PDO $db, int $businessId): bool
{
    $owner = synkra_email_business_owner($db, $businessId);
    if (!$owner) return false;
    return synkra_email_deliver($db, 'application_submitted', $owner, 'Application received: ' . $owner['display_name'], 'Your application is under review', [
        'Hello ' . $owner['first_name'] . ',',
        'We received the application for “' . $owner['display_name'] . '”. The SYNKRA team will review it and email you with the decision.',
        'Your business stays private and offline during the review.',
    ], 'Open my workspace', synkra_app_url('professional-workspace.php'));
}

function synkra_email_application_decided(PDO $db, int $businessId, string $outcome): bool
{
    $owner = synkra_email_business_owner($db, $businessId);
    if (!$owner) return false;
    $approved = $outcome === 'approved';
    return synkra_email_deliver($db, 'application_' . $outcome, $owner,
        ($approved ? 'Approved: ' : 'Changes requested: ') . $owner['display_name'],
        $approved ? 'Your business is approved' : 'Your application needs changes', [
        'Hello ' . $owner['first_name'] . ',',
        $approved
            ? '“' . $owner['display_name'] . '” was approved. Finish the readiness checklist and publish your website when you are ready.'
            : 'The SYNKRA team asked for changes to “' . $owner['display_name'] . '”. Open the application to read the notes and submit it again.',
    ], $approved ? 'Open my workspace' : 'Review the application',
        synkra_app_url($approved ? 'professional-workspace.php' : 'business-verification.php?business=' . rawurlencode((string)$owner['public_id'])));
}

function synkra_email_business_published(PDO $db, int $businessId): bool
{
    $owner = synkra_email_business_owner($db, $businessId);
    if (!$owner) return false;
    return synkra_email_deliver($db, 'website_published', $owner, 'Your website is live: ' . $owner['display_name'], 'Your website is live', [
        'Hello ' . $owner['first_name'] . ',',
        '“' . $owner['display_name'] . '” is now online. Share the link with your customers so they can reserve your spaces.',
    ], 'View my website', synkra_app_url('site.php?business=' . rawurlencode((string)$owner['public_id'])));
}

/**
 * Avis de réservation. $event : created (au client et au propriétaire), confirmed / refused (au client),
 * cancelled (au propriétaire). Renvoie le nombre d'e-mails envoyés.
 */
function synkra_email_reservation_notice(PDO $db, string $reservationPublicId, string $event): int
{
    $query = $db->prepare('SELECT r.public_id, r.starts_at, r.ends_at, r.pricing_unit, r.local_start_date, r.local_end_date, r.time_zone_snapshot,
            r.duration_units, r.total_price, r.currency, r.guest_count,
            rs.name AS resource_name, b.public_id AS business_public_id, b.display_name AS business_name,
            c.id AS client_id, c.first_name AS client_first_name, c.email AS client_email, c.deleted_at AS client_deleted,
            o.id AS owner_id, o.first_name AS owner_first_name, o.email AS owner_email, o.deleted_at AS owner_deleted
        FROM reservations r INNER JOIN resources rs ON rs.id=r.resource_id INNER JOIN businesses b ON b.id=r.business_id
        INNER JOIN users c ON c.id=r.client_user_id INNER JOIN users o ON o.id=b.owner_user_id
        WHERE r.public_id=? LIMIT 1');
    $query->execute([strtolower($reservationPublicId)]);
    $row = $query->fetch();
    if (!$row) return 0;
    try {
        $zone = new DateTimeZone((string)$row['time_zone_snapshot']);
    } catch (Throwable $e) {
        $zone = new DateTimeZone('UTC');
    }
    if ($row['pricing_unit'] === 'day' && $row['local_start_date']) {
        $start = new DateTimeImmutable((string)$row['local_start_date'], $zone);
        $last = (new DateTimeImmutable((string)$row['local_end_date'], $zone))->modify('-1 day');
        $when = $start->format('l j F Y') . ($last > $start ? ' – ' . $last->format('l j F Y') : '');
    } else {
        $start = (new DateTimeImmutable((string)$row['starts_at'], new DateTimeZone('UTC')))->setTimezone($zone);
        $end = (new DateTimeImmutable((string)$row['ends_at'], new DateTimeZone('UTC')))->setTimezone($zone);
        $when = $start->format('l j F Y, H:i') . ' – ' . $end->format('H:i') . ' (' . $zone->getName() . ')';
    }
    $summary = $row['resource_name'] . ' at ' . $row['business_name'] . ' · ' . $when . ' · '
        . number_format((float)$row['total_price'], 2, '.', ' ') . ' ' . $row['currency'];
    $client = ['id' => (int)$row['client_id'], 'first_name' => $row['client_first_name'], 'email' => $row['client_email']];
    $owner = ['id' => (int)$row['owner_id'], 'first_name' => $row['owner_first_name'], 'email' => $row['owner_email']];
    $clientUrl = synkra_app_url('reservations.php?business=' . rawurlencode((string)$row['business_public_id']));
    $ownerUrl = synkra_app_url('business-dashboard.php');
    $sent = 0;
    $toClient = static function (string $subject, string $title, string $line) use ($db, $client, $row, $summary, $clientUrl, &$sent): void {
        if ($row['client_deleted'] !== null) return;
        if (synkra_email_deliver($db, 'reservation_client', $client, $subject, $title, ['Hello ' . $client['first_name'] . ',', $line, $summary], 'View my reservations', $clientUrl)) $sent++;
    };
    $toOwner = static function (string $subject, string $title, string $line) use ($db, $owner, $row, $summary, $ownerUrl, &$sent): void {
        if ($row['owner_deleted'] !== null) return;
        if (synkra_email_deliver($db, 'reservation_owner', $owner, $subject, $title, ['Hello ' . $owner['first_name'] . ',', $line, $summary], 'Open the reservation dashboard', $ownerUrl)) $sent++;
    };
    switch ($event) {
        case 'created':
            $toClient('Request received: ' . $row['resource_name'], 'Your request is pending', 'Your reservation request was sent. The business will confirm it within 24 hours.');
            $toOwner('New reservation request: ' . $row['resource_name'], 'New reservation request', 'A customer requested a reservation. Confirm or refuse it within 24 hours, otherwise the hold expires.');
            break;
        case 'confirmed':
            $toClient('Confirmed: ' . $row['resource_name'], 'Your reservation is confirmed', 'Good news: your reservation is confirmed.');
            break;
        case 'refused':
            $toClient('Not available: ' . $row['resource_name'], 'Your request was declined', 'The business could not accept this request. The time is free again for another choice.');
            break;
        case 'cancelled':
            $toOwner('Cancelled: ' . $row['resource_name'], 'A reservation was cancelled', 'The customer cancelled this reservation. The time slot is available again.');
            break;
    }
    return $sent;
}
