<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/html; charset=utf-8');
    exit('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign out · SYNKRA</title><body><main><h1>Use the sign-out button</h1><p>For your security, sign out must be submitted from an authenticated page.</p><a href="platform.php">Return to SYNKRA</a></main></body></html>');
}
auth_start_session();
if (!auth_verify_csrf()) { http_response_code(403); exit('Invalid request token.'); }
$returnTo = is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : 'coworking';
$businessId = is_string($_POST['business_public_id'] ?? null) ? strtolower(trim($_POST['business_public_id'])) : '';
auth_logout();
$destination = 'index.php';
if ($returnTo === 'platform') {
    $destination = 'platform.php#main';
} elseif ($returnTo === 'business' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessId) === 1) {
    $destination = 'site.php?business=' . rawurlencode($businessId);
}
header('Location: ' . $destination, true, 303);
exit;
