<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/panoramas.php';
require_once __DIR__ . '/backend/status_page.php';
require_once __DIR__ . '/backend/customer_membership.php';
auth_start_session();
$publicId = is_string($_GET['business'] ?? null) ? strtolower(trim($_GET['business'])) : '';
if (!business_publication_valid_id($publicId)) { synkra_render_status_page(404, 'Website unavailable', 'This business website is not available.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]); }
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
try {
    $db = auth_db();
    $query = $db->prepare("SELECT b.id,b.public_id,b.display_name,b.description,b.city,b.address_line_1,b.address_line_2,
            b.contact_email,b.contact_phone,b.country_code,b.time_zone,b.template_key,b.verification_status,b.operational_status,
            bt.type_key,bt.is_active,
            ps.published_settings_json,ps.schema_version
        FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id
        INNER JOIN business_published_sites ps ON ps.business_id=b.id
        INNER JOIN users u ON u.id=b.owner_user_id AND u.status='active' AND u.email_verified_at IS NOT NULL AND u.deleted_at IS NULL
        INNER JOIN user_roles ur ON ur.user_id=u.id AND ur.role_code='business_owner' AND ur.revoked_at IS NULL
        WHERE b.public_id=? AND b.verification_status='approved' AND b.operational_status IN ('active','inactive')
            AND b.template_key IN ('reservation','reservation_original') AND bt.is_active=1 LIMIT 1");
    $query->execute([$publicId]);
    $business = $query->fetch(PDO::FETCH_ASSOC);
if (!$business) { synkra_render_status_page(404, 'Website unavailable', 'This business website is not available.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]); }
if ((int)$business['schema_version'] !== 1) { synkra_render_status_page(503, 'Website temporarily unavailable', 'This website is temporarily unavailable. Please check back later.', [['label'=>'Try again','href'=>'site.php?business=' . rawurlencode($publicId)]]); }
    try {
        $settings = business_site_normalize_settings(json_decode((string)$business['published_settings_json'], true, 32, JSON_THROW_ON_ERROR), (string)$business['display_name']);
    } catch (Throwable $e) {
        error_log('SYNKRA published configuration failed validation.');
synkra_render_status_page(503, 'Website temporarily unavailable', 'This website is temporarily unavailable. Please check back later.', [['label'=>'Try again','href'=>'site.php?business=' . rawurlencode($publicId)]]);
    }
    if ((string)$business['operational_status'] === 'inactive') {
        synkra_render_status_page(503, 'We’ll be back soon', 'This website is temporarily unavailable. Please check back later.', [
            ['label' => 'Try again', 'href' => 'site.php?business=' . rawurlencode($publicId)],
        ], [
            'kind' => 'business',
            'name' => (string)$business['display_name'],
            'business_id' => (string)$business['public_id'],
            'background' => (string)$settings['palette']['background'],
            'text' => (string)$settings['palette']['text'],
            'accent' => (string)$settings['palette']['accent'],
        ]);
    }
    $resourceQuery = $db->prepare("SELECT id,public_id,slug,resource_type,name,description,cover_image_path,panorama_image_path,city,capacity,pricing_unit,price,currency
        FROM resources WHERE business_id=? AND status='active' ORDER BY name,id");
    $resourceQuery->execute([(int)$business['id']]);
    $approvedImages = array_column(business_site_hero_assets(), 'path');
    $resources = [];
    foreach ($resourceQuery->fetchAll(PDO::FETCH_ASSOC) as $resource) {
        $path = is_string($resource['cover_image_path']) ? $resource['cover_image_path'] : '';
        $resource['preview_image'] = business_media_offer('room', $resource['id']) ?? (in_array($path, $approvedImages, true) ? $path : null);
        $resource['preview_panorama'] = synkra_panorama_path(is_string($resource['panorama_image_path']) ? $resource['panorama_image_path'] : null);
        $resources[] = $resource;
    }
    $hoursQuery = $db->prepare('SELECT weekday,is_closed,opens_at,closes_at FROM business_hours WHERE business_id=? ORDER BY weekday');
    $hoursQuery->execute([(int)$business['id']]);
    $businessHours = [];
    foreach ($hoursQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $businessHours[] = ['weekday'=>(int)$row['weekday'],'is_closed'=>(bool)$row['is_closed'],
            'opens_at'=>$row['opens_at']===null?null:(string)$row['opens_at'],'closes_at'=>$row['closes_at']===null?null:(string)$row['closes_at']];
    }
    $isPrivatePreview = false;
    $isPublishedSite = true;
    $businessPublicId = (string)$business['public_id'];
    $siteBookingContext = business_site_issue_booking_context($businessPublicId);
    $currentUser = auth_user();
    $isBusinessCustomer = $currentUser !== null
        && business_customer_is_active_member($db, (int)$currentUser['id'], (int)$business['id']);
    $reservationCsrf = auth_csrf_token();
} catch (Throwable $e) {
    error_log('SYNKRA public business site could not be loaded.');
synkra_render_status_page(503, 'Website temporarily unavailable', 'This website is temporarily unavailable. Please try again later.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]);
}
$templateFile = $business['template_key'] === 'reservation_original'
    ? __DIR__ . '/templates/original-workspaces-adapter.php'
    : __DIR__ . '/templates/reservation-site.php';
require $templateFile;
