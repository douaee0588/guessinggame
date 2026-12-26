<?php
declare(strict_types=1);

/**
 * E-mails envoyés après une action réussie (réinitialisation, dossier envoyé, site publié, réservations).
 * Un échec d'envoi n'annule jamais l'action : il est journalisé (email_delivery_log) et la page continue.
 */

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
    $text = implode("\n\n", $lines) . ($buttonUrl !== null ? "\n\n" . $buttonLabel . ' : ' . $buttonUrl : '') . "\n\n— SYNKRA";
    $html = mailer_html_layout($title, $lines, $buttonLabel, $buttonUrl);
    $sent = synkra_mail_send((string)$user['email'], $subject, $text, $html);
    synkra_email_log($db, $key, (string)$user['email'], (int)$user['id'], $sent ? 'sent' : 'failed');
    return $sent;
}

function synkra_email_password_reset(PDO $db, int $userId, string $token, string $theme = 'coworking', string $next = '', string $business = ''): bool
{
    $user = synkra_email_user($db, $userId);
    if (!$user) return false;
    $link = synkra_app_url(platform_auth_url(route('reset-password'), $theme, $next, ['token' => $token, 'business' => $business]));
    return synkra_email_deliver($db, 'password_recovery', $user, 'Changer votre mot de passe SYNKRA', 'Changer votre mot de passe', [
        'Bonjour ' . $user['first_name'] . ',',
        'Vous avez demandé à changer votre mot de passe SYNKRA. Ce lien sert une seule fois et expire dans 30 minutes.',
        'Si ce n’est pas vous, ignorez cet e-mail : votre mot de passe ne change pas.',
    ], 'Choisir un nouveau mot de passe', $link);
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
    return synkra_email_deliver($db, 'application_submitted', $owner, 'Demande reçue : ' . $owner['display_name'], 'Votre demande est en vérification', [
        'Bonjour ' . $owner['first_name'] . ',',
        'Nous avons reçu la demande pour « ' . $owner['display_name'] . ' ». L’équipe SYNKRA la vérifie et vous répond par e-mail.',
        'Votre entreprise reste privée pendant la vérification.',
    ], 'Ouvrir mon espace', synkra_app_url(route('professional-workspace')));
}

function synkra_email_application_decided(PDO $db, int $businessId, string $outcome): bool
{
    $owner = synkra_email_business_owner($db, $businessId);
    if (!$owner) return false;
    $approved = $outcome === 'approved';
    return synkra_email_deliver($db, 'application_' . $outcome, $owner,
        ($approved ? 'Acceptée : ' : 'À corriger : ') . $owner['display_name'],
        $approved ? 'Votre entreprise est acceptée' : 'Votre demande est à corriger', [
        'Bonjour ' . $owner['first_name'] . ',',
        $approved
            ? '« ' . $owner['display_name'] . ' » est acceptée. Terminez la liste de préparation, puis publiez votre page.'
            : 'L’équipe SYNKRA demande des corrections pour « ' . $owner['display_name'] . ' ». Ouvrez la demande pour lire les remarques, puis renvoyez-la.',
    ], $approved ? 'Ouvrir mon espace' : 'Voir la demande',
        synkra_app_url($approved ? route('professional-workspace') : route('business.verification') . '?business=' . rawurlencode((string)$owner['public_id'])));
}

function synkra_email_business_published(PDO $db, int $businessId): bool
{
    $owner = synkra_email_business_owner($db, $businessId);
    if (!$owner) return false;
    return synkra_email_deliver($db, 'website_published', $owner, 'Votre page est en ligne : ' . $owner['display_name'], 'Votre page est en ligne', [
        'Bonjour ' . $owner['first_name'] . ',',
        '« ' . $owner['display_name'] . ' » est en ligne. Partagez le lien avec vos clients pour qu’ils réservent.',
    ], 'Voir ma page', synkra_app_url(route('site') . '?business=' . rawurlencode((string)$owner['public_id'])));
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
        $when = french_day($start) . ($last > $start ? ' – ' . french_day($last) : '');
    } else {
        $start = (new DateTimeImmutable((string)$row['starts_at'], new DateTimeZone('UTC')))->setTimezone($zone);
        $end = (new DateTimeImmutable((string)$row['ends_at'], new DateTimeZone('UTC')))->setTimezone($zone);
        $when = french_day($start) . ', ' . $start->format('H:i') . ' – ' . $end->format('H:i');
    }
    $summary = $row['resource_name'] . ' chez ' . $row['business_name'] . ' · ' . $when . ' · '
        . number_format((float)$row['total_price'], 2, ',', ' ') . ' ' . $row['currency'];
    $client = ['id' => (int)$row['client_id'], 'first_name' => $row['client_first_name'], 'email' => $row['client_email']];
    $owner = ['id' => (int)$row['owner_id'], 'first_name' => $row['owner_first_name'], 'email' => $row['owner_email']];
    $clientUrl = synkra_app_url(route('reservations') . '?business=' . rawurlencode((string)$row['business_public_id']));
    $ownerUrl = synkra_app_url(route('business.dashboard'));
    $sent = 0;
    $toClient = static function (string $subject, string $title, string $line) use ($db, $client, $row, $summary, $clientUrl, &$sent): void {
        if ($row['client_deleted'] !== null) return;
        if (synkra_email_deliver($db, 'reservation_client', $client, $subject, $title, ['Bonjour ' . $client['first_name'] . ',', $line, $summary], 'Voir mes réservations', $clientUrl)) $sent++;
    };
    $toOwner = static function (string $subject, string $title, string $line) use ($db, $owner, $row, $summary, $ownerUrl, &$sent): void {
        if ($row['owner_deleted'] !== null) return;
        if (synkra_email_deliver($db, 'reservation_owner', $owner, $subject, $title, ['Bonjour ' . $owner['first_name'] . ',', $line, $summary], 'Voir les réservations reçues', $ownerUrl)) $sent++;
    };
    switch ($event) {
        case 'created':
            $toClient('Demande reçue : ' . $row['resource_name'], 'Votre demande est en attente', 'Votre demande est envoyée. L’entreprise répond dans les 24 heures.');
            $toOwner('Nouvelle demande : ' . $row['resource_name'], 'Nouvelle demande de réservation', 'Un client demande une réservation. Répondez dans les 24 heures, sinon la demande expire.');
            break;
        case 'confirmed':
            $toClient('Confirmée : ' . $row['resource_name'], 'Votre réservation est confirmée', 'Bonne nouvelle : votre réservation est confirmée.');
            break;
        case 'refused':
            $toClient('Refusée : ' . $row['resource_name'], 'Votre demande est refusée', 'L’entreprise n’a pas pu accepter cette demande. Vous pouvez choisir un autre moment.');
            break;
        case 'cancelled':
            $toOwner('Annulée : ' . $row['resource_name'], 'Une réservation est annulée', 'Le client a annulé cette réservation. Le créneau est de nouveau libre.');
            break;
    }
    return $sent;
}
