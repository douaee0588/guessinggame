<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/transactional_email.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Use the publish button in your professional workspace.'); }
if (!auth_verify_csrf()) { http_response_code(403); exit('Your security token expired. Reload the page and try again.'); }
$businessPublicId = is_string($_POST['business_public_id'] ?? null) ? $_POST['business_public_id'] : '';
try {
    $db = auth_db();
    $db->beginTransaction();
    $result = business_publish_in_transaction($db, (int)$user['id'], $businessPublicId);
    $db->commit();
    if (!$result['already_published']) {
        synkra_email_after_commit($db, 'website_published', static function () use ($db, $businessPublicId, $user): bool {
            $lookup = $db->prepare('SELECT id FROM businesses WHERE public_id=? AND owner_user_id=? LIMIT 1');
            $lookup->execute([strtolower($businessPublicId), (int)$user['id']]);
            $publishedBusinessId = (int)$lookup->fetchColumn();
            return $publishedBusinessId > 0 ? synkra_email_business_published($db, $publishedBusinessId) : false;
        });
    }
    $_SESSION['professional_enrollment_notice'] = $result['already_published'] ? 'This website is already published.' : 'Your website is now published.';
    auth_redirect('professional-workspace.php');
} catch (BusinessPublicationException $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    $_SESSION['professional_publication_error'] = $e->getMessage();
    auth_redirect('professional-workspace.php');
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    error_log('SYNKRA business publication failed.');
    $_SESSION['professional_publication_error'] = 'Publication could not be completed. Refresh and try again.';
    auth_redirect('professional-workspace.php');
}
