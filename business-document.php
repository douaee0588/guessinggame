<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_verification.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) { synkra_render_status_page(401, 'Sign in required', 'Sign in with an authorized professional account to access this document.', [['label'=>'Sign in','href'=>'login.php?theme=platform&next=platform']]); }
$publicId = $_GET['document'] ?? '';
if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']]); }
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
try {
    $db = auth_db();
    $userId = (int)$user['id'];
    if (!auth_user_can_access_professional($db, $userId)) { synkra_render_status_page(403, 'Professional access required', 'This account cannot access that document.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']], [], true, 'platform'); }
    $query = $db->prepare('SELECT d.storage_filename,d.original_filename,d.mime_type,d.file_size
        FROM business_documents d INNER JOIN businesses b ON b.id=d.business_id
        WHERE d.public_id=? AND b.owner_user_id=? LIMIT 1');
    $query->execute([strtolower($publicId), $userId]);
    $document = $query->fetch(PDO::FETCH_ASSOC);
    if (!$document) { synkra_render_status_page(404, 'Document unavailable', 'This document is not available to this account.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']]); }
    $path = business_verification_document_path((string)$document['storage_filename']);
    $mime = (string)$document['mime_type'];
    if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)
        || filesize($path) !== (int)$document['file_size']) { synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']]); }
    $original = preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$document['original_filename']) ?? 'business-document';
    $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $original) ?? 'business-document';
    if ($fallback === '' || $fallback === '.' || $fallback === '..') $fallback = 'business-document';
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($original));
    header('Content-Length: ' . (int)$document['file_size']);
    readfile($path);
} catch (BusinessVerificationException $e) {
    $code = in_array($e->httpStatus, [403,404,422,503], true) ? $e->httpStatus : 404;
    synkra_render_status_page($code, $code === 503 ? 'Document service unavailable' : 'Document unavailable', 'This document is not available to this account.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']]);
} catch (Throwable $e) {
    error_log('SYNKRA private document access failed.');
    synkra_render_status_page(503, 'Document service unavailable', 'This document is temporarily unavailable. Please try again later.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']]);
}
