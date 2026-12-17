<?php
declare(strict_types=1);
/* SYNKRA Control — téléchargement d'une pièce justificative par un administrateur. */
require_once __DIR__ . '/../backend/business_verification.php';
require_once __DIR__ . '/../backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('../login.php?theme=platform&next=platform');
if (!auth_user_has_role('synkra_admin')) synkra_render_status_page(403, 'Administrator access required', 'This document is reserved for platform administrators.', [['label' => 'Back to SYNKRA', 'href' => '../platform.php']]);
$publicId = $_GET['document'] ?? '';
if (!is_string($publicId) || !synkra_is_uuid(strtolower($publicId))) synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label' => 'Back to applications', 'href' => 'index.php']]);
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
try {
    $query = auth_db()->prepare('SELECT storage_filename, original_filename, mime_type, file_size FROM business_documents WHERE public_id=? LIMIT 1');
    $query->execute([strtolower($publicId)]);
    $document = $query->fetch(PDO::FETCH_ASSOC);
    if (!$document || !in_array($document['mime_type'], ['application/pdf', 'image/jpeg', 'image/png'], true)) throw new BusinessVerificationException('Document unavailable.', 404);
    $path = business_verification_document_path((string)$document['storage_filename']);
    $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$document['original_filename']) ?: 'business-document';
    header('Content-Type: ' . $document['mime_type']);
    header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode((string)$document['original_filename']));
    header('Content-Length: ' . filesize($path));
    readfile($path);
} catch (Throwable $e) {
    synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label' => 'Back to applications', 'href' => 'index.php']]);
}
