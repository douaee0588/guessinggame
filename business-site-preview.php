<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/business_site_settings.php';
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/panoramas.php';
auth_start_session();
$user = auth_user();
if (!$user) { http_response_code(401); exit('Connectez-vous pour voir cet aperçu.'); }
$publicId = $_GET['business'] ?? '';
if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { http_response_code(404); exit('Cet aperçu n’est pas disponible.'); }
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'none'; frame-ancestors 'self'");
header('Referrer-Policy: no-referrer');
try {
    $db = auth_db();
    $isAdmin = in_array('synkra_admin', auth_active_roles_for_user_id($db, (int)$user['id']), true);
    if ($isAdmin) {
        $query = $db->prepare("SELECT b.id,b.public_id,(SELECT t.type_key FROM business_types t WHERE t.id=b.business_type_id) AS type_key,b.owner_user_id,b.display_name,b.description,b.city,b.address_line_1,
                b.contact_email,b.contact_phone,b.template_key,b.verification_status,b.operational_status
            FROM businesses b WHERE b.public_id=? AND b.verification_status='pending'
            AND b.operational_status='inactive' AND b.template_key='reservation' LIMIT 1");
        $query->execute([strtolower($publicId)]);
        $business = $query->fetch(PDO::FETCH_ASSOC);
        if (!$business) { http_response_code(404); exit('Cet aperçu n’est pas disponible.'); }
        $settingsQuery = $db->prepare('SELECT settings_json FROM business_site_settings WHERE business_id=? LIMIT 1');
        $settingsQuery->execute([(int)$business['id']]);
        $settings = business_site_settings_from_json($settingsQuery->fetchColumn(), (string)$business['display_name'], (string)($business['description'] ?? ''));
    } else {
        $db->beginTransaction();
        business_site_lock_editor_account($db, (int)$user['id'], false);
        $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
        $settingsRecord = business_site_locked_settings($db, $business);
        $settings = $settingsRecord['settings'];
        $db->commit();
    }
    $resourcesQuery = $db->prepare("SELECT id,slug,resource_type,name,description,cover_image_path,panorama_image_path,city,capacity,
            pricing_unit,price,currency FROM resources WHERE business_id=? AND status<>'archived' ORDER BY name,id");
    $resourcesQuery->execute([(int)$business['id']]);
    $resourceRows = $resourcesQuery->fetchAll(PDO::FETCH_ASSOC);
    $approvedImages = array_column(business_site_hero_assets(), 'path');
    $resources = [];
    foreach ($resourceRows as $resource) {
        $path = is_string($resource['cover_image_path']) ? $resource['cover_image_path'] : '';
        $resource['preview_image'] = business_media_offer('room', $resource['id']) ?? (in_array($path, $approvedImages, true) ? $path : null);
        $resource['preview_panorama'] = synkra_panorama_path(is_string($resource['panorama_image_path']) ? $resource['panorama_image_path'] : null);
        $resources[] = $resource;
    }
    $isPrivatePreview = true;
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    if ($e instanceof BusinessPublicationException) { http_response_code($e->httpStatus); exit($e->httpStatus === 403 ? 'Un compte professionnel actif et vérifié est nécessaire.' : 'Cet aperçu n’est pas disponible.'); }
    error_log('SYNKRA private template preview failed: ' . $e->getMessage());
    http_response_code(503);
    exit('L’aperçu est momentanément indisponible.');
}
require __DIR__ . '/templates/reservation-site.php';
