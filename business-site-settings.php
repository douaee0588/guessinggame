<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/business_details.php';
auth_start_session();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function business_site_json_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    business_site_json_response(405, ['ok' => false, 'message' => 'Use the save action from the website studio.']);
}
$user = auth_user();
if (!$user) business_site_json_response(401, ['ok' => false, 'message' => t('Reconnectez-vous avant d’enregistrer.')]);
if (!auth_verify_csrf()) business_site_json_response(403, ['ok' => false, 'message' => t('Votre session a expiré. Rechargez la page et réessayez.')]);
$publicId = $_POST['business'] ?? '';
$serialized = $_POST['settings'] ?? '';
if (!is_string($publicId) || !business_publication_valid_id($publicId) || !is_string($serialized) || strlen($serialized) > 16000) {
    business_site_json_response(422, ['ok' => false, 'message' => t('Vérifiez vos modifications, puis réessayez.')]);
}
try {
    $input = json_decode($serialized, true, 32, JSON_THROW_ON_ERROR);
    $db = auth_db();
    $settings = business_site_normalize_settings($input, '');
    if (($problem = business_name_error($settings['business_name'])) !== null) throw new DomainException($problem);
    $db->beginTransaction();
    business_site_lock_editor_account($db, (int)$user['id'], false);
    $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
    $current = business_site_locked_settings($db, $business);
    $expectedHash = business_site_require_expected_hash($_POST['expected_settings_hash'] ?? null);
    $currentHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
    $requestedHash = business_site_settings_hash($settings, (string)$business['display_name']);
    if (!hash_equals($currentHash, $expectedHash) && !hash_equals($currentHash, $requestedHash)) {
        throw new BusinessPublicationException('Another session saved a newer design. Reload the studio before saving.', 409);
    }

    $json = business_site_canonical_settings($settings, (string)$business['display_name']);
    if (!hash_equals($currentHash, $requestedHash) || !$current['exists']) {
        $save = $db->prepare('INSERT INTO business_site_settings (business_id,settings_json,schema_version) VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE settings_json=VALUES(settings_json),schema_version=VALUES(schema_version)');
        $save->execute([(int)$business['id'], $json]);
    }
    $db->commit();
    business_site_json_response(200, [
        'ok' => true,
        'business_name' => $settings['business_name'],
        'settings_hash' => hash('sha256', $json),
        'settings' => $settings,
        'message' => t('Design enregistré.'),
    ]);
} catch (BusinessPublicationException $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    business_site_json_response($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
} catch (DomainException $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    business_site_json_response(422, ['ok' => false, 'message' => $e->getMessage()]);
} catch (JsonException $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    business_site_json_response(422, ['ok' => false, 'message' => t('Vérifiez vos modifications, puis réessayez.')]);
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    error_log('SYNKRA website settings save failed.');
    business_site_json_response(503, ['ok' => false, 'message' => t('Vos modifications n’ont pas pu être enregistrées. Réessayez.')]);
}
