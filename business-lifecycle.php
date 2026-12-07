<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_lifecycle.php';
auth_start_session();
$user = auth_user();
if (!$user) { auth_redirect('login.php?theme=platform&next=professional-workspace'); }
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { header('Allow: POST'); http_response_code(405); exit('Use the business action in your professional workspace.'); }
if (!auth_verify_csrf()) { $_SESSION['business_lifecycle_error'] = 'Your security token expired. Reload the workspace and try again.'; header('Location: professional-workspace.php', true, 303); exit; }
$publicId = $_POST['business_public_id'] ?? '';
$action = $_POST['action'] ?? '';
$typedName = $_POST['confirm_business_name'] ?? '';
if (!is_string($publicId) || !is_string($action) || !is_string($typedName)) {
    $_SESSION['business_lifecycle_error'] = 'The requested business action is invalid.';
    header('Location: professional-workspace.php', true, 303); exit;
}
try {
    $db = auth_db();
    $db->beginTransaction();
    $result = business_lifecycle_apply($db, (int)$user['id'], $publicId, $action, $typedName);
    $db->commit();
    $_SESSION[$result['blocked'] ? 'business_lifecycle_error' : 'business_lifecycle_notice'] = $result['message'];
} catch (BusinessLifecycleException $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    $_SESSION['business_lifecycle_error'] = $e->getMessage();
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    error_log('SYNKRA business lifecycle action failed.');
    $_SESSION['business_lifecycle_error'] = 'The business action could not be completed. Please reload and try again.';
}
header('Location: professional-workspace.php', true, 303);
exit;
