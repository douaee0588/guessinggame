<?php
declare(strict_types=1);

/**
 * Module 20 — Notifications : fonctions métier.
 *
 * - Notifications dans l'application (cloche) : table in_app_notifications
 * - Préférences par utilisateur, par événement et par canal : notification_preferences
 * - File d'envoi e-mail / SMS / WhatsApp : notification_queue (envoyée par worker.php)
 * - Rappels automatiques avant une réservation : business_reminder_settings
 *
 * Les autres modules appellent seulement notifications_notify().
 */

const NOTIFICATION_CHANNELS = ['in_app', 'email', 'sms', 'whatsapp'];
const NOTIFICATION_MAX_ATTEMPTS = 5;

/**
 * Catalogue des événements. « defaults » = canaux actifs tant que
 * l'utilisateur n'a rien changé dans ses préférences.
 *
 * @return array<string, array{label:string, audience:string, channels:list<string>, defaults:list<string>}>
 */
function notifications_events(): array
{
    return [
        'reservation_confirmed' => ['label' => 'Ma réservation est confirmée', 'audience' => 'client',
            'channels' => ['in_app', 'email', 'sms', 'whatsapp'], 'defaults' => ['in_app', 'email']],
        'reservation_refused' => ['label' => 'Ma réservation est refusée', 'audience' => 'client',
            'channels' => ['in_app', 'email', 'sms', 'whatsapp'], 'defaults' => ['in_app', 'email']],
        'reservation_reminder' => ['label' => 'Rappel avant ma réservation', 'audience' => 'client',
            'channels' => ['email', 'sms', 'whatsapp'], 'defaults' => ['email']],
        'reservation_tomorrow' => ['label' => 'Rappel la veille : « c’est demain »', 'audience' => 'client',
            'channels' => ['in_app', 'email', 'sms', 'whatsapp'], 'defaults' => ['in_app', 'email']],
        'review_request' => ['label' => 'Commande terminée : donner mon avis', 'audience' => 'client',
            'channels' => ['in_app', 'email'], 'defaults' => ['in_app']],
        'review_reply' => ['label' => 'Une entreprise a répondu à mon avis', 'audience' => 'client',
            'channels' => ['in_app', 'email'], 'defaults' => ['in_app']],
        'waitlist_spot' => ['label' => 'Une place s’est libérée (liste d’attente)', 'audience' => 'client',
            'channels' => ['in_app', 'email', 'sms', 'whatsapp'], 'defaults' => ['in_app', 'email']],
        'new_reservation_request' => ['label' => 'Nouvelle demande de réservation', 'audience' => 'pro',
            'channels' => ['in_app', 'email', 'sms', 'whatsapp'], 'defaults' => ['in_app', 'email']],
        'new_review' => ['label' => 'Nouvel avis client', 'audience' => 'pro',
            'channels' => ['in_app', 'email'], 'defaults' => ['in_app', 'email']],
        'payment_received' => ['label' => 'L’entreprise a reçu mon paiement', 'audience' => 'client',
            'channels' => ['in_app', 'email'], 'defaults' => ['in_app']],
        'new_payment' => ['label' => 'Nouveau paiement en ligne', 'audience' => 'pro',
            'channels' => ['in_app', 'email'], 'defaults' => ['in_app']],
        'complaint_reply' => ['label' => 'Réponse à ma réclamation', 'audience' => 'client',
            'channels' => ['in_app', 'email'], 'defaults' => ['in_app', 'email']],
        'account_decision' => ['label' => 'Décision de SYNKRA sur mon entreprise', 'audience' => 'pro',
            'channels' => ['in_app', 'email'], 'defaults' => ['in_app', 'email']],
        'new_complaint' => ['label' => 'Nouvelle réclamation', 'audience' => 'admin',
            'channels' => ['in_app', 'email'], 'defaults' => ['in_app', 'email']],
        'marketing' => ['label' => 'Offres et nouveautés des entreprises', 'audience' => 'client',
            'channels' => ['email', 'sms', 'whatsapp'], 'defaults' => []],
    ];
}

function notifications_channel_label(string $channel): string
{
    return ['in_app' => 'Dans SYNKRA', 'email' => 'E-mail', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'][$channel] ?? $channel;
}

/* ---------------------------------------------------------------------
 * Préférences
 * ------------------------------------------------------------------- */

/** @return array<string, array<string,bool>> [événement][canal] => activé */
function notifications_preferences(PDO $db, int $userId): array
{
    $preferences = [];
    foreach (notifications_events() as $event => $definition) {
        foreach ($definition['channels'] as $channel) {
            $preferences[$event][$channel] = in_array($channel, $definition['defaults'], true);
        }
    }
    $query = $db->prepare('SELECT event_key, channel, enabled FROM notification_preferences WHERE user_id = ?');
    $query->execute([$userId]);
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($preferences[$row['event_key']][$row['channel']])) {
            $preferences[$row['event_key']][$row['channel']] = (int)$row['enabled'] === 1;
        }
    }
    return $preferences;
}

/** Enregistre les cases cochées du formulaire (prefs[événement][canal] = 1). */
function notifications_save_preferences(PDO $db, int $userId, mixed $submitted): void
{
    $submitted = is_array($submitted) ? $submitted : [];
    $upsert = $db->prepare('INSERT INTO notification_preferences (user_id, event_key, channel, enabled) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE enabled = VALUES(enabled)');
    foreach (notifications_events() as $event => $definition) {
        foreach ($definition['channels'] as $channel) {
            $enabled = isset($submitted[$event]) && is_array($submitted[$event]) && ($submitted[$event][$channel] ?? '') === '1';
            $upsert->execute([$userId, $event, $channel, $enabled ? 1 : 0]);
        }
    }
    // Consentement WhatsApp explicite : on garde la date du premier accord.
    $wantsWhatsapp = false;
    foreach ($submitted as $channels) {
        if (is_array($channels) && ($channels['whatsapp'] ?? '') === '1') $wantsWhatsapp = true;
    }
    $db->prepare($wantsWhatsapp
        ? 'UPDATE users SET whatsapp_opt_in_at = COALESCE(whatsapp_opt_in_at, UTC_TIMESTAMP()) WHERE id = ?'
        : 'UPDATE users SET whatsapp_opt_in_at = NULL WHERE id = ?')->execute([$userId]);
}

function notifications_is_enabled(PDO $db, int $userId, string $event, string $channel): bool
{
    return notifications_preferences($db, $userId)[$event][$channel] ?? false;
}

/* ---------------------------------------------------------------------
 * Envoi
 * ------------------------------------------------------------------- */

/**
 * Point d'entrée utilisé par les autres modules : prévient un utilisateur
 * sur tous les canaux qu'il a activés pour cet événement.
 *
 * @param string|null $link chemin interne relatif à la racine du site (ex. « modules/14-reviews/mine.php »)
 * @param array<string,string> $payload variables du modèle de message (voir channels.php)
 */
function notifications_notify(PDO $db, int $userId, ?int $businessId, string $event, string $title, string $body,
    ?string $link = null, array $payload = [], ?string $dedupeKey = null): void
{
    // route() donne une adresse complète : on garde la partie du site, valable même si son adresse change.
    if ($link !== null && str_starts_with($link, url('/') . '/')) $link = substr($link, strlen(url('/')) + 1);
    if (!isset(notifications_events()[$event])) throw new InvalidArgumentException('Événement de notification inconnu : ' . $event);
    $preferences = notifications_preferences($db, $userId)[$event];

    if (($preferences['in_app'] ?? false) === true) {
        notifications_create_in_app($db, $userId, $businessId, $title, $body, $link);
    }
    $contact = $db->prepare('SELECT email, phone, phone_verified_at, whatsapp_opt_in_at FROM users WHERE id = ? AND deleted_at IS NULL');
    $contact->execute([$userId]);
    $user = $contact->fetch(PDO::FETCH_ASSOC);
    if (!$user) return;

    // Le message envoyé contient aussi l'adresse de la page à ouvrir.
    $address = $link !== null && notifications_is_internal_link($link) ? "\n\n" . synkra_app_url($link) : '';
    $payload += ['title' => $title, 'body' => $body . $address, 'link' => $link ?? ''];
    foreach (['email', 'sms', 'whatsapp'] as $channel) {
        if (($preferences[$channel] ?? false) !== true) continue;
        $recipient = match ($channel) {
            'email' => (string)$user['email'],
            'sms' => $user['phone_verified_at'] !== null ? (string)$user['phone'] : '',
            'whatsapp' => $user['phone_verified_at'] !== null && $user['whatsapp_opt_in_at'] !== null ? (string)$user['phone'] : '',
        };
        if ($recipient === '') continue;
        notifications_enqueue($db, $channel, $event, $recipient, $event, $payload, $userId, $businessId,
            $dedupeKey === null ? null : $channel . ':' . $dedupeKey);
    }
}

function notifications_create_in_app(PDO $db, int $userId, ?int $businessId, string $title, string $body, ?string $link): int
{
    if ($link !== null && !notifications_is_internal_link($link)) $link = null;
    $db->prepare('INSERT INTO in_app_notifications (user_id, business_id, title, body, link_url) VALUES (?, ?, ?, ?, ?)')
        ->execute([$userId, $businessId, mb_substr($title, 0, 150), mb_substr($body, 0, 500), $link]);
    return (int)$db->lastInsertId();
}

/** Accepte seulement un chemin interne (pas de « http: », « // » ni « javascript: »). */
function notifications_is_internal_link(string $link): bool
{
    return $link !== '' && strlen($link) <= 255
        && preg_match('#\A(?![a-z][a-z0-9+.-]*:)(?!/)(?!.*\.\.)[A-Za-z0-9._/-]+(?:\?[A-Za-z0-9._~%&=+-]*)?\z#iD', $link) === 1;
}

/** Ajoute un message dans la file d'envoi. Avec une clé de déduplication, un second ajout est ignoré. */
function notifications_enqueue(PDO $db, string $channel, string $event, string $recipient, string $templateKey,
    array $payload, ?int $userId, ?int $businessId, ?string $dedupeKey = null, ?string $sendAfterUtc = null): bool
{
    if (!in_array($channel, ['email', 'sms', 'whatsapp'], true)) throw new InvalidArgumentException('Canal inconnu.');
    $insert = $db->prepare('INSERT IGNORE INTO notification_queue
        (user_id, business_id, channel, event_key, recipient, template_key, payload_json, dedupe_key, send_after)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, COALESCE(?, UTC_TIMESTAMP()))');
    $insert->execute([$userId, $businessId, $channel, $event, $recipient, $templateKey,
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $dedupeKey, $sendAfterUtc]);
    return $insert->rowCount() === 1;
}

/* ---------------------------------------------------------------------
 * Cloche (notifications dans l'application)
 * ------------------------------------------------------------------- */

function notifications_unread_count(PDO $db, int $userId): int
{
    $query = $db->prepare('SELECT COUNT(*) FROM in_app_notifications WHERE user_id = ? AND read_at IS NULL');
    $query->execute([$userId]);
    return (int)$query->fetchColumn();
}

/** @return array{items: list<array>, total: int} */
function notifications_list(PDO $db, int $userId, int $page, int $perPage = 20, bool $unreadOnly = false): array
{
    $where = 'user_id = ?' . ($unreadOnly ? ' AND read_at IS NULL' : '');
    $count = $db->prepare("SELECT COUNT(*) FROM in_app_notifications WHERE {$where}");
    $count->execute([$userId]);
    $query = $db->prepare("SELECT id, title, body, link_url, read_at, created_at FROM in_app_notifications
        WHERE {$where} ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?");
    $query->bindValue(1, $userId, PDO::PARAM_INT);
    $query->bindValue(2, $perPage, PDO::PARAM_INT);
    $query->bindValue(3, ($page - 1) * $perPage, PDO::PARAM_INT);
    $query->execute();
    return ['items' => $query->fetchAll(PDO::FETCH_ASSOC), 'total' => (int)$count->fetchColumn()];
}

/** Marque une notification (ou toutes si $notificationId est null) comme lue. */
function notifications_mark_read(PDO $db, int $userId, ?int $notificationId): int
{
    if ($notificationId === null) {
        $query = $db->prepare('UPDATE in_app_notifications SET read_at = UTC_TIMESTAMP() WHERE user_id = ? AND read_at IS NULL');
        $query->execute([$userId]);
    } else {
        $query = $db->prepare('UPDATE in_app_notifications SET read_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ? AND read_at IS NULL');
        $query->execute([$notificationId, $userId]);
    }
    return $query->rowCount();
}

/* ---------------------------------------------------------------------
 * Rappels de réservation (réglés par chaque entreprise)
 * ------------------------------------------------------------------- */

/** @return list<array{channel:string,hours_before:int,is_enabled:bool}> */
function notifications_reminder_settings(PDO $db, int $businessId): array
{
    $query = $db->prepare('SELECT channel, hours_before, is_enabled FROM business_reminder_settings
        WHERE business_id = ? ORDER BY hours_before DESC, channel');
    $query->execute([$businessId]);
    return array_map(static fn(array $r): array => ['channel' => (string)$r['channel'], 'hours_before' => (int)$r['hours_before'],
        'is_enabled' => (int)$r['is_enabled'] === 1], $query->fetchAll(PDO::FETCH_ASSOC));
}

function notifications_add_reminder(PDO $db, int $businessId, string $channel, int $hoursBefore): void
{
    if (!in_array($channel, ['email', 'sms', 'whatsapp'], true)) throw new ModuleException('Choisissez un canal valide.');
    if ($hoursBefore < 1 || $hoursBefore > 336) throw new ModuleException('Le délai doit être compris entre 1 heure et 14 jours (336 heures).');
    $existing = $db->prepare('SELECT COUNT(*) FROM business_reminder_settings WHERE business_id = ?');
    $existing->execute([$businessId]);
    if ((int)$existing->fetchColumn() >= 6) throw new ModuleException('Six rappels au maximum par entreprise.');
    $db->prepare('INSERT INTO business_reminder_settings (business_id, channel, hours_before, is_enabled) VALUES (?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE is_enabled = 1')->execute([$businessId, $channel, $hoursBefore]);
}

function notifications_remove_reminder(PDO $db, int $businessId, string $channel, int $hoursBefore): void
{
    $db->prepare('DELETE FROM business_reminder_settings WHERE business_id = ? AND channel = ? AND hours_before = ?')
        ->execute([$businessId, $channel, $hoursBefore]);
}

/**
 * Met en file les rappels dus : réservations confirmées qui commencent dans
 * moins de « hours_before » heures. La clé de déduplication garantit un seul
 * envoi par réservation, par canal et par délai, même si le cron tourne souvent.
 */
function notifications_schedule_reminders(PDO $db, ?DateTimeImmutable $nowUtc = null): int
{
    $now = ($nowUtc ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    $query = $db->prepare("SELECT r.id, r.public_id, r.client_user_id, r.business_id, r.starts_at,
            rs.name AS resource_name, " . CLIENT_SHOP_NAME . " AS business_name, b.time_zone,
            s.channel, s.hours_before
        FROM business_reminder_settings s
        INNER JOIN reservations r ON r.business_id = s.business_id
        INNER JOIN resources rs ON rs.id = r.resource_id
        INNER JOIN businesses b ON b.id = r.business_id
        WHERE s.is_enabled = 1 AND r.status = 'confirmed'
          AND r.starts_at > ? AND r.starts_at <= DATE_ADD(?, INTERVAL s.hours_before HOUR)");
    $query->execute([$now, $now]);
    $queued = 0;
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $userId = (int)$row['client_user_id'];
        if (!notifications_is_enabled($db, $userId, 'reservation_reminder', (string)$row['channel'])) continue;
        $contact = $db->prepare('SELECT email, phone, phone_verified_at, whatsapp_opt_in_at FROM users WHERE id = ? AND deleted_at IS NULL');
        $contact->execute([$userId]);
        $user = $contact->fetch(PDO::FETCH_ASSOC);
        if (!$user) continue;
        $recipient = match ((string)$row['channel']) {
            'email' => (string)$user['email'],
            'sms' => $user['phone_verified_at'] !== null ? (string)$user['phone'] : '',
            'whatsapp' => $user['phone_verified_at'] !== null && $user['whatsapp_opt_in_at'] !== null ? (string)$user['phone'] : '',
            default => '',
        };
        if ($recipient === '') continue;
        $payload = [
            'business' => (string)$row['business_name'],
            'resource' => (string)$row['resource_name'],
            'date' => module_format_datetime((string)$row['starts_at'], (string)$row['time_zone']),
            'link' => route('reservations'),
        ];
        $dedupe = sprintf('reminder-%s-%dh:%s', $row['channel'], $row['hours_before'], $row['public_id']);
        if (notifications_enqueue($db, (string)$row['channel'], 'reservation_reminder', $recipient, 'reservation_reminder',
            $payload, $userId, (int)$row['business_id'], $dedupe)) {
            $queued++;
        }
    }
    return $queued;
}

/* ---------------------------------------------------------------------
 * Traitement de la file (appelé par worker.php)
 * ------------------------------------------------------------------- */

/**
 * Envoie jusqu'à $limit messages dus. Chaque message est « réservé » par un
 * UPDATE conditionnel, donc deux workers lancés en même temps ne l'envoient
 * pas deux fois. En cas d'échec : nouvel essai plus tard (2, 4, 8, 16 min),
 * puis statut « failed » après NOTIFICATION_MAX_ATTEMPTS essais.
 *
 * @param array<string, callable(string $recipient, array $message): void> $senders
 *        un expéditeur par canal ; il lance une exception en cas d'échec
 * @param int $afterId n'envoie que les messages ajoutés après cet identifiant (0 : tous)
 * @param string $event seulement ce type de message ('' : tous)
 * @return array{sent:int, retried:int, failed:int}
 */
function notifications_process_queue(PDO $db, array $senders, int $limit = 50, int $afterId = 0, string $event = ''): array
{
    $stats = ['sent' => 0, 'retried' => 0, 'failed' => 0];
    $due = $db->prepare("SELECT id FROM notification_queue WHERE status = 'queued' AND send_after <= UTC_TIMESTAMP()
        AND id > ? AND (? = '' OR event_key = ?) ORDER BY send_after, id LIMIT ?");
    $due->bindValue(1, $afterId, PDO::PARAM_INT);
    $due->bindValue(2, $event);
    $due->bindValue(3, $event);
    $due->bindValue(4, $limit, PDO::PARAM_INT);
    $due->execute();
    // send_after prend l'heure de la réservation du message : notifications_release_stuck() s'en sert.
    $claim = $db->prepare("UPDATE notification_queue SET status = 'sending', attempts = attempts + 1, send_after = UTC_TIMESTAMP()
        WHERE id = ? AND status = 'queued'");
    $load = $db->prepare('SELECT * FROM notification_queue WHERE id = ?');

    foreach ($due->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $claim->execute([$id]);
        if ($claim->rowCount() !== 1) continue;
        $load->execute([$id]);
        $row = $load->fetch(PDO::FETCH_ASSOC);
        try {
            $sender = $senders[$row['channel']] ?? null;
            if ($sender === null) throw new RuntimeException('Aucun expéditeur configuré pour le canal ' . $row['channel'] . '.');
            $payload = json_decode((string)$row['payload_json'], true, 8, JSON_THROW_ON_ERROR);
            $message = notifications_render_template((string)$row['template_key'], is_array($payload) ? $payload : []);
            $providerId = $sender((string)$row['recipient'], $message);
            $db->prepare("UPDATE notification_queue SET status = 'sent', sent_at = UTC_TIMESTAMP(), provider_message_id = ?, last_error = NULL WHERE id = ?")
                ->execute([is_string($providerId) ? mb_substr($providerId, 0, 190) : null, $id]);
            $stats['sent']++;
        } catch (Throwable $e) {
            $attempts = (int)$row['attempts'];
            $error = mb_substr($e->getMessage(), 0, 500);
            if ($attempts >= NOTIFICATION_MAX_ATTEMPTS) {
                $db->prepare("UPDATE notification_queue SET status = 'failed', last_error = ? WHERE id = ?")->execute([$error, $id]);
                $stats['failed']++;
            } else {
                $db->prepare("UPDATE notification_queue SET status = 'queued', last_error = ?,
                    send_after = DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? MINUTE) WHERE id = ?")
                    ->execute([$error, 2 ** $attempts, $id]);
                $stats['retried']++;
            }
        }
    }
    return $stats;
}

/**
 * Remet en file les messages restés « sending » plus de 15 minutes
 * (worker arrêté au milieu d'un envoi).
 */
function notifications_release_stuck(PDO $db): int
{
    $query = $db->prepare("UPDATE notification_queue SET status = 'queued'
        WHERE status = 'sending' AND send_after < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)");
    $query->execute();
    return $query->rowCount();
}

