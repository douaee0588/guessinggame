<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function reservation_http_response(int $status, array $payload): void
{
    http_response_code($status);
    try {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        http_response_code(500);
        echo '{"success":false,"error":{"code":"server_error","message":"The reservation could not be completed."}}';
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    reservation_http_response(405, ['success' => false, 'error' => ['code' => 'method_not_allowed', 'message' => 'Use POST to submit a reservation.']]);
}

require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/reservations.php';
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/transactional_email.php';
auth_start_session();

$contentType = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
if ($contentType !== 'application/json') {
    reservation_http_response(415, ['success' => false, 'error' => ['code' => 'json_required', 'message' => 'Send the reservation as JSON.']]);
}

$body = file_get_contents('php://input', false, null, 0, 8193);
if (!is_string($body) || strlen($body) > 8192) {
    reservation_http_response(413, ['success' => false, 'error' => ['code' => 'request_too_large', 'message' => 'The reservation request is too large.']]);
}

try {
    $payload = json_decode($body, true, 8, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    reservation_http_response(400, ['success' => false, 'error' => ['code' => 'invalid_json', 'message' => 'The reservation request is not valid JSON.']]);
}
if (!is_array($payload)) {
    reservation_http_response(400, ['success' => false, 'error' => ['code' => 'invalid_json', 'message' => 'The reservation request is not valid JSON.']]);
}

$businessPublicId = is_string($payload['business_public_id'] ?? null) ? strtolower(trim($payload['business_public_id'])) : '';
$siteContext = is_string($payload['site_booking_context'] ?? null) ? $payload['site_booking_context'] : '';
if ($businessPublicId !== '' || $siteContext !== '') {
    if (!business_publication_valid_id($businessPublicId) || !business_site_booking_context_matches($siteContext, $businessPublicId)) {
        reservation_http_response(403, ['success' => false, 'error' => ['code' => 'business_context_invalid', 'message' => 'Reload this business website and try again.']]);
    }
    $payload['expected_business_public_id'] = $businessPublicId;
}

$_POST['csrf'] = is_string($payload['csrf'] ?? null) ? $payload['csrf'] : '';
if (!auth_verify_csrf()) {
    reservation_http_response(403, ['success' => false, 'error' => ['code' => 'csrf_invalid', 'message' => 'Your security token expired. Reload the page and try again.']]);
}

$user = auth_user();
if (!$user) {
    reservation_http_response(401, ['success' => false, 'error' => ['code' => 'authentication_required', 'message' => 'Sign in with a verified client account to reserve a space.']]);
}
if (!auth_user_has_role('client')) {
    reservation_http_response(403, ['success' => false, 'error' => ['code' => 'client_role_required', 'message' => 'An active, verified client account is required to reserve a space.']]);
}

try {
    $db = auth_db();
    $db->beginTransaction();
    $result = reservation_create_in_transaction($db, (int)$user['id'], $payload);
    $db->commit();
    if (empty($result['idempotent']) && isset($result['reservation']['public_id'])) {
        synkra_email_after_commit($db, 'reservation_created', static fn():int=>synkra_email_reservation_notice($db, (string)$result['reservation']['public_id'], 'created'));
    }
    reservation_http_response($result['idempotent'] ? 200 : 201, [
        'success' => true,
        'message' => $result['idempotent'] ? 'This reservation request was already received.' : 'Your reservation request is pending.',
        'idempotent' => $result['idempotent'],
        'reservation' => $result['reservation'],
    ]);
} catch (ReservationEngineException $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    reservation_http_response($error->httpStatus, [
        'success' => false,
        'error' => ['code' => $error->errorCode, 'message' => $error->getMessage()],
    ]);
} catch (PDOException $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    if ($error->getCode() === '23000') {
        reservation_http_response(409, ['success' => false, 'error' => ['code' => 'reservation_conflict', 'message' => 'That reservation request could not be accepted. Refresh and try again.']]);
    }
    error_log('SYNKRA reservation database operation failed.');
    reservation_http_response(503, ['success' => false, 'error' => ['code' => 'reservation_unavailable', 'message' => 'Reservations are temporarily unavailable. Please try again.']]);
} catch (Throwable $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    error_log('SYNKRA reservation operation failed.');
    reservation_http_response(503, ['success' => false, 'error' => ['code' => 'reservation_unavailable', 'message' => 'Reservations are temporarily unavailable. Please try again.']]);
}
