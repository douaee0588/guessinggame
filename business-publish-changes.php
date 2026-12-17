<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_publication.php';
auth_start_session();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

function business_publish_changes_reply(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { header('Allow: POST'); business_publish_changes_reply(405, ['ok' => false, 'message' => 'Use Publish changes in the website studio.']); }
$user = auth_user();
if (!$user) business_publish_changes_reply(401, ['ok' => false, 'message' => 'Sign in again before publishing.']);
if (!auth_verify_csrf()) business_publish_changes_reply(403, ['ok' => false, 'message' => 'Your security token expired. Reload the studio and try again.']);
$publicId = $_POST['business'] ?? '';
if (!is_string($publicId) || !business_publication_valid_id($publicId)) business_publish_changes_reply(422, ['ok' => false, 'message' => 'Choose a valid business website.']);

try {
    $db = auth_db();
    $db->beginTransaction();
    business_site_lock_editor_account($db, (int)$user['id'], false);
    $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
    if ($business['verification_status'] !== 'approved' || !in_array($business['operational_status'], ['active','inactive'], true)) throw new BusinessPublicationException('Only an approved, active or unpublished website can receive design updates.', 409);
    $current = business_site_locked_settings($db, $business);
    if (!$current['exists']) throw new BusinessPublicationException('The editable design is missing. Contact support before publishing.', 409);
    $published = business_site_locked_publication($db, $business);
    if (!$published['exists']) throw new BusinessPublicationException('Publish this website from the workspace first.', 409);
    $expectedSettings = business_site_require_expected_hash($_POST['expected_settings_hash'] ?? null);
    $expectedPublished = business_site_require_expected_hash($_POST['expected_published_hash'] ?? null);
    $settingsHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
    $publishedHash = business_site_settings_hash($published['settings'], (string)$business['display_name']);
    if (hash_equals($settingsHash, $publishedHash)) {
        $publishedAt = $published['published_at'];
        $db->commit();
        business_publish_changes_reply(200, ['ok' => true, 'settings_hash' => $settingsHash, 'published_hash' => $publishedHash, 'published_at' => $publishedAt, 'message' => 'The saved design is already live.']);
    }
    if (!hash_equals($settingsHash, $expectedSettings) || !hash_equals($publishedHash, $expectedPublished)) {
        throw new BusinessPublicationException('Another session changed this website. Reload it and review the current design before publishing.', 409);
    }
    $json = business_site_canonical_settings($current['settings'], (string)$business['display_name']);
    $update = $db->prepare('UPDATE business_published_sites SET published_settings_json=?,schema_version=1,published_by_user_id=?,published_at=UTC_TIMESTAMP() WHERE business_id=?');
    $update->execute([$json, (int)$user['id'], (int)$business['id']]);
    $publishedAt = (string)$db->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
    $db->commit();
    business_publish_changes_reply(200, ['ok' => true, 'settings_hash' => hash('sha256', $json), 'published_hash' => hash('sha256', $json), 'published_at' => $publishedAt, 'message' => 'Your saved design is now live.']);
} catch (BusinessPublicationException $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    business_publish_changes_reply($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    error_log('SYNKRA website update publication failed.');
    business_publish_changes_reply(503, ['ok' => false, 'message' => 'The website update could not be published. Please retry.']);
}
