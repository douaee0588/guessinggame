<?php
declare(strict_types=1);

/**
 * Moteur de réservation.
 *
 * Règles :
 *  - une demande « pending » bloque le créneau jusqu'à hold_expires_at (24 h au plus, jamais après le début) ;
 *  - le propriétaire confirme ou refuse ; le client peut annuler tant que la réservation n'a pas commencé ;
 *  - la ligne de l'espace (resources) est verrouillée (FOR UPDATE) : deux demandes simultanées
 *    sur le même créneau ne peuvent pas passer toutes les deux ;
 *  - les dates sont stockées en UTC, les horaires d'ouverture sont dans le fuseau de l'entreprise.
 *
 * Toutes les fonctions *_in_transaction doivent être appelées dans une transaction ouverte.
 */

const RESERVATION_HOLD_HOURS = 24;
const RESERVATION_MIN_LEAD_MINUTES = 30;
const RESERVATION_MAX_ADVANCE_DAYS = 180;
const RESERVATION_MAX_HOURS = 12;
const RESERVATION_MAX_DAYS = 30;

class ReservationEngineException extends RuntimeException
{
    public int $httpStatus;
    public string $errorCode;

    public function __construct(int $httpStatus, string $errorCode, string $message)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
        $this->errorCode = $errorCode;
    }
}

/** Condition SQL « ce créneau est occupé » (alias r). */
const RESERVATION_BLOCKING_SQL = "(r.status='confirmed' OR (r.status='pending' AND r.hold_expires_at > UTC_TIMESTAMP() AND r.starts_at > UTC_TIMESTAMP()))";

function reservation_expire_holds(PDO $db, int $resourceId): void
{
    $db->prepare("UPDATE reservations SET status='cancelled', cancellation_reason='hold_expired', cancelled_at=UTC_TIMESTAMP()
        WHERE resource_id=? AND status='pending' AND (hold_expires_at <= UTC_TIMESTAMP() OR starts_at <= UTC_TIMESTAMP())")
        ->execute([$resourceId]);
}

function reservation_public_view(array $row, string $resourceName = ''): array
{
    $iso = static fn(?string $utc): ?string => $utc === null ? null : (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
    return [
        'public_id' => (string)$row['public_id'],
        'status' => (string)$row['status'],
        'resource_name' => $resourceName !== '' ? $resourceName : (string)($row['resource_name'] ?? ''),
        'starts_at' => $iso((string)$row['starts_at']),
        'ends_at' => $iso((string)$row['ends_at']),
        'local_start_date' => $row['local_start_date'] === null ? null : (string)$row['local_start_date'],
        'local_end_date' => $row['local_end_date'] === null ? null : (string)$row['local_end_date'],
        'time_zone' => (string)$row['time_zone_snapshot'],
        'duration_units' => (int)$row['duration_units'],
        'pricing_unit' => (string)$row['pricing_unit'],
        'guest_count' => (int)$row['guest_count'],
        'unit_price' => number_format((float)$row['unit_price_snapshot'], 2, '.', ''),
        'total_price' => number_format((float)$row['total_price'], 2, '.', ''),
        'currency' => (string)$row['currency'],
        'hold_expires_at' => $iso($row['hold_expires_at'] === null ? null : (string)$row['hold_expires_at']),
    ];
}

/** Horaires d'un jour (1 = lundi) : ['closed' => bool, 'opens' => 'HH:MM:SS', 'closes' => …] ou null s'ils ne sont pas définis. */
function reservation_hours_for_day(PDO $db, int $businessId, int $weekday): ?array
{
    $query = $db->prepare('SELECT is_closed, opens_at, closes_at FROM business_hours WHERE business_id=? AND weekday=? LIMIT 1');
    $query->execute([$businessId, $weekday]);
    $row = $query->fetch();
    if (!$row) return null;
    return ['closed' => (int)$row['is_closed'] === 1 || $row['opens_at'] === null || $row['closes_at'] === null,
        'opens' => (string)$row['opens_at'], 'closes' => (string)$row['closes_at']];
}

/**
 * Crée une demande de réservation.
 * $payload : resource_public_id, date (AAAA-MM-JJ, heure locale), start_time (HH:MM, location à l'heure),
 *            duration_units, guest_count, note, idempotency_key, expected_business_public_id (facultatif).
 * Renvoie ['idempotent' => bool, 'reservation' => [...]].
 */
function reservation_create_in_transaction(PDO $db, int $userId, array $payload): array
{
    $client = $db->prepare("SELECT u.id FROM users u INNER JOIN user_roles ur ON ur.user_id=u.id AND ur.role_code='client' AND ur.revoked_at IS NULL
        WHERE u.id=? AND u.status='active' AND u.email_verified_at IS NOT NULL AND u.deleted_at IS NULL LIMIT 1 FOR UPDATE");
    $client->execute([$userId]);
    if (!$client->fetchColumn()) throw new ReservationEngineException(403, 'client_role_required', 'An active, verified client account is required to reserve a space.');

    $idempotencyHash = null;
    $key = $payload['idempotency_key'] ?? null;
    if ($key !== null) {
        if (!is_string($key) || preg_match('/\A[A-Za-z0-9_-]{8,64}\z/D', $key) !== 1) {
            throw new ReservationEngineException(422, 'invalid_request', 'The reservation request is not valid. Reload the page and try again.');
        }
        $idempotencyHash = hash('sha256', $key);
        $existing = $db->prepare('SELECT r.*, rs.name AS resource_name FROM reservations r INNER JOIN resources rs ON rs.id=r.resource_id
            WHERE r.client_user_id=? AND r.idempotency_key=? LIMIT 1');
        $existing->execute([$userId, $idempotencyHash]);
        if ($row = $existing->fetch()) return ['idempotent' => true, 'reservation' => reservation_public_view($row)];
    }

    $resourcePublicId = is_string($payload['resource_public_id'] ?? null) ? strtolower(trim($payload['resource_public_id'])) : '';
    if (!synkra_is_uuid($resourcePublicId)) throw new ReservationEngineException(422, 'resource_required', 'Choose a space to reserve.');
    $resourceQuery = $db->prepare("SELECT rs.*, b.public_id AS business_public_id, b.owner_user_id, b.time_zone, b.display_name AS business_name
        FROM resources rs
        INNER JOIN businesses b ON b.id=rs.business_id
        INNER JOIN business_types bt ON bt.id=b.business_type_id AND bt.is_active=1
        INNER JOIN business_published_sites ps ON ps.business_id=b.id
        WHERE rs.public_id=? AND rs.status='active' AND b.verification_status='approved' AND b.operational_status='active'
        LIMIT 1 FOR UPDATE");
    $resourceQuery->execute([$resourcePublicId]);
    $resource = $resourceQuery->fetch();
    if (!$resource) throw new ReservationEngineException(404, 'resource_unavailable', 'This space is not available for reservations right now.');
    $expectedBusiness = $payload['expected_business_public_id'] ?? null;
    if (is_string($expectedBusiness) && !hash_equals((string)$resource['business_public_id'], $expectedBusiness)) {
        throw new ReservationEngineException(403, 'business_context_invalid', 'Reload this business website and try again.');
    }
    if ((int)$resource['owner_user_id'] === $userId) {
        throw new ReservationEngineException(403, 'owner_cannot_reserve', 'You cannot reserve a space in your own business.');
    }
    $businessId = (int)$resource['business_id'];

    // Inscription automatique comme client de l'entreprise (sauf adhésion suspendue).
    try {
        business_customer_enroll($db, $userId, $businessId);
    } catch (DomainException $e) {
        throw new ReservationEngineException(403, 'membership_unavailable', $e->getMessage());
    }

    try {
        $zone = new DateTimeZone((string)$resource['time_zone']);
    } catch (Throwable $e) {
        $zone = new DateTimeZone('UTC');
    }
    $date = is_string($payload['date'] ?? null) ? $payload['date'] : '';
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $date) !== 1 || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))) {
        throw new ReservationEngineException(422, 'date_required', 'Choose a valid date.');
    }
    $units = filter_var($payload['duration_units'] ?? null, FILTER_VALIDATE_INT);
    $guests = filter_var($payload['guest_count'] ?? 1, FILTER_VALIDATE_INT);
    $pricingUnit = (string)$resource['pricing_unit'];
    $maxUnits = $pricingUnit === 'day' ? RESERVATION_MAX_DAYS : RESERVATION_MAX_HOURS;
    if (!is_int($units) || $units < 1 || $units > $maxUnits) {
        throw new ReservationEngineException(422, 'duration_invalid', 'Choose a duration between 1 and ' . $maxUnits . ($pricingUnit === 'day' ? ' days.' : ' hours.'));
    }
    $capacity = $resource['capacity'] === null ? 50 : (int)$resource['capacity'];
    if (!is_int($guests) || $guests < 1 || $guests > max(1, $capacity)) {
        throw new ReservationEngineException(422, 'guest_count_invalid', 'This space welcomes up to ' . max(1, $capacity) . ' people.');
    }
    $note = $payload['note'] ?? '';
    if (!is_string($note) || mb_strlen($note) > 500) throw new ReservationEngineException(422, 'note_invalid', 'Keep your note under 500 characters.');
    $note = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $note) ?? '');

    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $localStartDate = null;
    $localEndDate = null;
    if ($pricingUnit === 'day') {
        $startLocal = new DateTimeImmutable($date . ' 00:00:00', $zone);
        $endLocal = $startLocal->modify('+' . $units . ' days');
        $localStartDate = $startLocal->format('Y-m-d');
        $localEndDate = $endLocal->format('Y-m-d');
        for ($day = $startLocal; $day < $endLocal; $day = $day->modify('+1 day')) {
            $hours = reservation_hours_for_day($db, $businessId, (int)$day->format('N'));
            if ($hours !== null && $hours['closed']) {
                throw new ReservationEngineException(409, 'business_closed', 'This business is closed on ' . $day->format('l, F j') . '.');
            }
        }
    } else {
        $time = is_string($payload['start_time'] ?? null) ? $payload['start_time'] : '';
        if (preg_match('/\A([01]\d|2[0-3]):(00|30)\z/D', $time) !== 1) throw new ReservationEngineException(422, 'time_required', 'Choose a start time on the hour or half hour.');
        $startLocal = new DateTimeImmutable($date . ' ' . $time . ':00', $zone);
        $endLocal = $startLocal->modify('+' . $units . ' hours');
        $hours = reservation_hours_for_day($db, $businessId, (int)$startLocal->format('N'));
        if ($hours === null) throw new ReservationEngineException(409, 'hours_unavailable', 'Opening hours are not available for this day yet.');
        if ($hours['closed']) throw new ReservationEngineException(409, 'business_closed', 'This business is closed on ' . $startLocal->format('l') . 's.');
        $opens = new DateTimeImmutable($date . ' ' . $hours['opens'], $zone);
        $closes = new DateTimeImmutable($date . ' ' . $hours['closes'], $zone);
        if ($startLocal < $opens || $endLocal > $closes) {
            throw new ReservationEngineException(409, 'outside_opening_hours',
                'Choose a time between ' . $opens->format('H:i') . ' and ' . $closes->format('H:i') . ' on that day.');
        }
    }
    $startsUtc = $startLocal->setTimezone(new DateTimeZone('UTC'));
    $endsUtc = $endLocal->setTimezone(new DateTimeZone('UTC'));
    if ($startsUtc < $now->modify('+' . RESERVATION_MIN_LEAD_MINUTES . ' minutes')) {
        throw new ReservationEngineException(422, 'start_too_soon', $pricingUnit === 'day'
            ? 'Daily reservations start tomorrow at the earliest.' : 'Choose a start time at least ' . RESERVATION_MIN_LEAD_MINUTES . ' minutes from now.');
    }
    if ($startsUtc > $now->modify('+' . RESERVATION_MAX_ADVANCE_DAYS . ' days')) {
        throw new ReservationEngineException(422, 'start_too_far', 'Reservations open up to ' . RESERVATION_MAX_ADVANCE_DAYS . ' days in advance.');
    }

    reservation_expire_holds($db, (int)$resource['id']);
    $overlap = $db->prepare('SELECT 1 FROM reservations r WHERE r.resource_id=? AND r.starts_at < ? AND r.ends_at > ? AND ' . RESERVATION_BLOCKING_SQL . ' LIMIT 1');
    $overlap->execute([(int)$resource['id'], $endsUtc->format('Y-m-d H:i:s'), $startsUtc->format('Y-m-d H:i:s')]);
    if ($overlap->fetchColumn()) throw new ReservationEngineException(409, 'slot_unavailable', already_booked($userId, $businessId, (string)$resource['name'],
        booked_label([$startLocal->format('Y-m-d\TH:i'), $endLocal->format('Y-m-d\TH:i')]), 'Choisissez une autre date ou un autre espace.', route('rooms.browse') . '?space=' . $resource['public_id']));

    $hold = min($now->modify('+' . RESERVATION_HOLD_HOURS . ' hours')->getTimestamp(), $startsUtc->getTimestamp());
    $unitPrice = round((float)$resource['price'], 2);
    $total = round($unitPrice * $units, 2);
    $publicId = synkra_uuid_v4();
    $db->prepare("INSERT INTO reservations (public_id, business_id, resource_id, client_user_id, status, starts_at, ends_at,
            local_start_date, local_end_date, time_zone_snapshot, duration_units, pricing_unit, guest_count, unit_price_snapshot,
            total_price, currency, customer_note, hold_expires_at, idempotency_key)
        VALUES (?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([
            $publicId, $businessId, (int)$resource['id'], $userId,
            $startsUtc->format('Y-m-d H:i:s'), $endsUtc->format('Y-m-d H:i:s'), $localStartDate, $localEndDate, $zone->getName(),
            $units, $pricingUnit, $guests, $unitPrice, $total, (string)$resource['currency'], $note !== '' ? $note : null,
            gmdate('Y-m-d H:i:s', $hold), $idempotencyHash,
        ]);
    try {
        promo_apply_order($db, $businessId, $userId, $payload, 'reservations', $publicId);
    } catch (ModuleException $e) {
        throw new ReservationEngineException(422, 'promo_invalid', $e->getMessage());
    }
    $row = $db->prepare('SELECT * FROM reservations WHERE public_id=? LIMIT 1');
    $row->execute([$publicId]);
    return ['idempotent' => false, 'reservation' => reservation_public_view($row->fetch(), (string)$resource['name'])];
}

/** Annulation par le client. Renvoie ['outcome' => 'cancelled'|'expired']. */
function reservation_cancel_for_client_in_transaction(PDO $db, int $userId, string $reservationPublicId, string $businessPublicId = ''): array
{
    $reservationPublicId = strtolower(trim($reservationPublicId));
    if (!synkra_is_uuid($reservationPublicId)) throw new ReservationEngineException(404, 'reservation_not_found', 'This reservation is not available.');
    $sql = 'SELECT r.id, r.status, r.hold_expires_at, r.starts_at, r.hold_expires_at <= UTC_TIMESTAMP() AS hold_over, r.starts_at <= UTC_TIMESTAMP() AS started
        FROM reservations r INNER JOIN businesses b ON b.id=r.business_id WHERE r.public_id=? AND r.client_user_id=?';
    $params = [$reservationPublicId, $userId];
    if ($businessPublicId !== '') {
        $sql .= ' AND b.public_id=?';
        $params[] = strtolower($businessPublicId);
    }
    $query = $db->prepare($sql . ' LIMIT 1 FOR UPDATE');
    $query->execute($params);
    $reservation = $query->fetch();
    if (!$reservation) throw new ReservationEngineException(404, 'reservation_not_found', 'This reservation is not available.');
    if ($reservation['status'] === 'confirmed' && (int)$reservation['started'] === 1) {
        throw new ReservationEngineException(409, 'reservation_started', 'This reservation has already started and can no longer be cancelled.');
    }
    if ($reservation['status'] === 'pending' && ((int)$reservation['hold_over'] === 1 || (int)$reservation['started'] === 1)) {
        $db->prepare("UPDATE reservations SET status='cancelled', cancellation_reason='hold_expired', cancelled_at=UTC_TIMESTAMP() WHERE id=?")
            ->execute([(int)$reservation['id']]);
        return ['outcome' => 'expired'];
    }
    if (!in_array($reservation['status'], ['pending', 'confirmed'], true)) {
        throw new ReservationEngineException(409, 'reservation_closed', 'This reservation can no longer be cancelled.');
    }
    $db->prepare("UPDATE reservations SET status='cancelled', cancellation_reason='client_cancelled', cancelled_at=UTC_TIMESTAMP() WHERE id=?")
        ->execute([(int)$reservation['id']]);
    return ['outcome' => 'cancelled'];
}

/** Décision du propriétaire : $decision = confirm | refuse. Renvoie ['outcome' => 'confirmed'|'refused'|'expired']. */
function reservation_decide_for_owner_in_transaction(PDO $db, int $ownerUserId, string $reservationPublicId, string $decision): array
{
    if (!in_array($decision, ['confirm', 'refuse'], true)) throw new ReservationEngineException(422, 'decision_invalid', 'Choose to confirm or refuse this reservation.');
    $reservationPublicId = strtolower(trim($reservationPublicId));
    if (!synkra_is_uuid($reservationPublicId)) throw new ReservationEngineException(404, 'reservation_not_found', 'This reservation is not available.');
    $owner = $db->prepare("SELECT u.id FROM users u INNER JOIN user_roles ur ON ur.user_id=u.id AND ur.role_code='business_owner' AND ur.revoked_at IS NULL
        WHERE u.id=? AND u.status='active' AND u.deleted_at IS NULL LIMIT 1 FOR UPDATE");
    $owner->execute([$ownerUserId]);
    if (!$owner->fetchColumn()) throw new ReservationEngineException(403, 'owner_required', 'Business-owner access is required.');

    $lookup = $db->prepare('SELECT r.id, r.resource_id FROM reservations r INNER JOIN businesses b ON b.id=r.business_id
        WHERE r.public_id=? AND b.owner_user_id=? LIMIT 1');
    $lookup->execute([$reservationPublicId, $ownerUserId]);
    $found = $lookup->fetch();
    if (!$found) throw new ReservationEngineException(404, 'reservation_not_found', 'This reservation is not available.');
    // Même ordre de verrouillage que la création : l'espace puis la réservation.
    $db->prepare('SELECT id FROM resources WHERE id=? FOR UPDATE')->execute([(int)$found['resource_id']]);
    $query = $db->prepare('SELECT id, status, hold_expires_at <= UTC_TIMESTAMP() AS hold_over, starts_at <= UTC_TIMESTAMP() AS started
        FROM reservations WHERE id=? FOR UPDATE');
    $query->execute([(int)$found['id']]);
    $reservation = $query->fetch();
    if ($reservation['status'] !== 'pending') throw new ReservationEngineException(409, 'reservation_closed', 'This reservation was already ' . $reservation['status'] . '.');
    if ((int)$reservation['hold_over'] === 1 || (int)$reservation['started'] === 1) {
        $db->prepare("UPDATE reservations SET status='cancelled', cancellation_reason='hold_expired', cancelled_at=UTC_TIMESTAMP() WHERE id=?")
            ->execute([(int)$reservation['id']]);
        return ['outcome' => 'expired'];
    }
    $status = $decision === 'confirm' ? 'confirmed' : 'refused';
    $db->prepare('UPDATE reservations SET status=?, decided_at=UTC_TIMESTAMP(), decided_by_user_id=?, hold_expires_at=NULL WHERE id=?')
        ->execute([$status, $ownerUserId, (int)$reservation['id']]);
    return ['outcome' => $status];
}
