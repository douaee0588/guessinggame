<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_publication.php';
auth_start_session();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function business_discard_changes_reply(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { header('Allow: POST'); business_discard_changes_reply(405, ['ok' => false, 'message' => 'Use Discard unpublished changes in the website studio.']); }
$user = auth_user();
if (!$user) business_discard_changes_reply(401, ['ok' => false, 'message' => 'Sign in again before discarding changes.']);
if (!auth_verify_csrf()) business_discard_changes_reply(403, ['ok' => false, 'message' => 'Your security token expired. Reload the studio and try again.']);
$publicId = $_POST['business'] ?? '';
if (!is_string($publicId) || !business_publication_valid_id($publicId)) business_discard_changes_reply(422, ['ok' => false, 'message' => 'Choose a valid business website.']);

try {
    $db = auth_db();
    $db->beginTransaction();
    business_site_lock_editor_account($db, (int)$user['id'], false);
    $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
    if ($business['verification_status'] !== 'approved' || !in_array($business['operational_status'], ['active','inactive'], true)) throw new BusinessPublicationException('Only an approved, active or unpublished website can discard design changes.', 409);
    $current = business_site_locked_settings($db, $business);
    if (!$current['exists']) throw new BusinessPublicationException('The editable design is missing. Contact support before discarding changes.', 409);
    $published = business_site_locked_publication($db, $business);
    if (!$published['exists']) throw new BusinessPublicationException('This website has not been published yet, so there are no live changes to restore.', 409);
    $expectedSettings = business_site_require_expected_hash($_POST['expected_settings_hash'] ?? null);
    $expectedPublished = business_site_require_expected_hash($_POST['expected_published_hash'] ?? null);
    $settingsHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
    $publishedHash = business_site_settings_hash($published['settings'], (string)$business['display_name']);
    if (hash_equals($settingsHash, $publishedHash)) {
        $db->commit();
        business_discard_changes_reply(200, ['ok' => true, 'settings' => $published['settings'], 'settings_hash' => $publishedHash, 'published_hash' => $publishedHash, 'message' => 'The live design is already the current design.']);
    }
    if (!hash_equals($settingsHash, $expectedSettings) || !hash_equals($publishedHash, $expectedPublished)) {
        throw new BusinessPublicationException('Another session changed this website. Reload it before discarding changes.', 409);
    }
    $json = business_site_canonical_settings($published['settings'], (string)$business['display_name']);
    $save = $db->prepare('UPDATE business_site_settings SET settings_json=?,schema_version=1 WHERE business_id=?');
    $save->execute([$json, (int)$business['id']]);
    $db->commit();
    business_discard_changes_reply(200, ['ok' => true, 'settings' => $published['settings'], 'settings_hash' => hash('sha256', $json), 'published_hash' => hash('sha256', $json), 'message' => 'Unpublished changes were discarded.']);
} catch (BusinessPublicationException $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    business_discard_changes_reply($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    error_log('SYNKRA unpublished website changes could not be discarded.');
    business_discard_changes_reply(503, ['ok' => false, 'message' => 'The unpublished changes could not be discarded. Please retry.']);
}
