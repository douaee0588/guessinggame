<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use JsonException;
use PDO;
use PDOException;
use ReservationEngineException;
use Throwable;

class SiteController extends Controller
{
    public function show()
    {
        $publicId = is_string(request()->query('business')) ? strtolower(trim(request()->query('business'))) : '';
        if (!business_publication_valid_id($publicId)) { return synkra_render_status_page(404, 'Website unavailable', 'This business website is not available.', [['label'=>'Return to SYNKRA','href'=>route('platform')]]); }
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Content-Type-Options: nosniff');
        response_header('Referrer-Policy: strict-origin-when-cross-origin');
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
        if (!$business) { return synkra_render_status_page(404, 'Website unavailable', 'This business website is not available.', [['label'=>'Return to SYNKRA','href'=>route('platform')]]); }
        if ((int)$business['schema_version'] !== 1) { return synkra_render_status_page(503, 'Website temporarily unavailable', 'This website is temporarily unavailable. Please check back later.', [['label'=>'Try again','href'=>route('site') . '?business=' . rawurlencode($publicId)]]); }
            try {
                $settings = business_site_normalize_settings(json_decode((string)$business['published_settings_json'], true, 32, JSON_THROW_ON_ERROR), (string)$business['display_name']);
            } catch (Throwable $e) {
                error_log('SYNKRA published configuration failed validation.');
        return synkra_render_status_page(503, 'Website temporarily unavailable', 'This website is temporarily unavailable. Please check back later.', [['label'=>'Try again','href'=>route('site') . '?business=' . rawurlencode($publicId)]]);
            }
            if ((string)$business['operational_status'] === 'inactive') {
                return synkra_render_status_page(503, 'We’ll be back soon', 'This website is temporarily unavailable. Please check back later.', [
                    ['label' => 'Try again', 'href' => route('site') . '?business=' . rawurlencode($publicId)],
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
        return synkra_render_status_page(503, 'Website temporarily unavailable', 'This website is temporarily unavailable. Please try again later.', [['label'=>'Return to SYNKRA','href'=>route('platform')]]);
        }
        $templateVariant = $business['template_key'] === 'reservation_original' ? 'original' : 'standard';
        return view('site.show', compact('business', 'businessHours', 'businessPublicId', 'currentUser', 'db', 'isBusinessCustomer', 'isPrivatePreview',
            'reservationCsrf', 'resources', 'settings', 'siteBookingContext', 'templateVariant'));
    }

    public function book()
    {
        response_header('Content-Type: application/json; charset=utf-8');
        response_header('X-Content-Type-Options: nosniff');
        response_header('Cache-Control: no-store');

        if (!request()->isMethod('POST')) {
            response_header('Allow: POST');
            return reservation_http_response(405, ['success' => false, 'error' => ['code' => 'method_not_allowed', 'message' => 'Use POST to submit a reservation.']]);
        }

        $contentType = strtolower(trim(explode(';', (string)(request()->header('Content-Type') ?? ''))[0]));
        if ($contentType !== 'application/json') {
            return reservation_http_response(415, ['success' => false, 'error' => ['code' => 'json_required', 'message' => 'Send the reservation as JSON.']]);
        }

        $body = request()->getContent();
        if (!is_string($body) || strlen($body) > 8192) {
            return reservation_http_response(413, ['success' => false, 'error' => ['code' => 'request_too_large', 'message' => 'The reservation request is too large.']]);
        }

        try {
            $payload = json_decode($body, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            return reservation_http_response(400, ['success' => false, 'error' => ['code' => 'invalid_json', 'message' => 'The reservation request is not valid JSON.']]);
        }
        if (!is_array($payload)) {
            return reservation_http_response(400, ['success' => false, 'error' => ['code' => 'invalid_json', 'message' => 'The reservation request is not valid JSON.']]);
        }

        $businessPublicId = is_string($payload['business_public_id'] ?? null) ? strtolower(trim($payload['business_public_id'])) : '';
        $siteContext = is_string($payload['site_booking_context'] ?? null) ? $payload['site_booking_context'] : '';
        if ($businessPublicId !== '' || $siteContext !== '') {
            if (!business_publication_valid_id($businessPublicId) || !business_site_booking_context_matches($siteContext, $businessPublicId)) {
                return reservation_http_response(403, ['success' => false, 'error' => ['code' => 'business_context_invalid', 'message' => 'Reload this business website and try again.']]);
            }
            $payload['expected_business_public_id'] = $businessPublicId;
        }

        if (!auth_verify_csrf()) {
            return reservation_http_response(403, ['success' => false, 'error' => ['code' => 'csrf_invalid', 'message' => 'Your security token expired. Reload the page and try again.']]);
        }

        $user = auth_user();
        if (!$user) {
            return reservation_http_response(401, ['success' => false, 'error' => ['code' => 'authentication_required', 'message' => 'Sign in with a verified client account to reserve a space.']]);
        }
        if (!auth_user_has_role('client')) {
            return reservation_http_response(403, ['success' => false, 'error' => ['code' => 'client_role_required', 'message' => 'An active, verified client account is required to reserve a space.']]);
        }

        try {
            $db = auth_db();
            $db->beginTransaction();
            $result = reservation_create_in_transaction($db, (int)$user['id'], $payload);
            $db->commit();
            if (empty($result['idempotent']) && isset($result['reservation']['public_id'])) {
                synkra_email_after_commit($db, 'reservation_created', static fn():int=>synkra_email_reservation_notice($db, (string)$result['reservation']['public_id'], 'created'));
            }
            return reservation_http_response($result['idempotent'] ? 200 : 201, [
                'success' => true,
                'message' => $result['idempotent'] ? 'This reservation request was already received.' : 'Your reservation request is pending.',
                'idempotent' => $result['idempotent'],
                'reservation' => $result['reservation'],
            ]);
        } catch (ReservationEngineException $error) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return reservation_http_response($error->httpStatus, [
                'success' => false,
                'error' => ['code' => $error->errorCode, 'message' => $error->getMessage()],
            ]);
        } catch (PDOException $error) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            if ($error->getCode() === '23000') {
                return reservation_http_response(409, ['success' => false, 'error' => ['code' => 'reservation_conflict', 'message' => 'That reservation request could not be accepted. Refresh and try again.']]);
            }
            error_log('SYNKRA reservation database operation failed.');
            return reservation_http_response(503, ['success' => false, 'error' => ['code' => 'reservation_unavailable', 'message' => 'Reservations are temporarily unavailable. Please try again.']]);
        } catch (Throwable $error) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA reservation operation failed.');
            return reservation_http_response(503, ['success' => false, 'error' => ['code' => 'reservation_unavailable', 'message' => 'Reservations are temporarily unavailable. Please try again.']]);
        }
    }

    public function resources()
    {
        response_header('Content-Type: application/json; charset=utf-8');
        response_header('X-Content-Type-Options: nosniff');
        response_header('Cache-Control: public, max-age=60');

        if (!request()->isMethod('GET')) {
            response_header('Allow: GET');
            return synkra_json(405, ['error' => 'Method not allowed.']);
        }

        $businessPublicId = is_string(request()->query('business')) ? strtolower(trim(request()->query('business'))) : '';
        if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessPublicId)) {
            return synkra_json(400, ['error' => 'A valid business identifier is required.']);
        }

        try {
            $query = auth_db()->prepare("SELECT r.public_id, r.slug, r.resource_type, r.name, r.description,
                    r.city, r.country_code, r.capacity, r.price, r.pricing_unit, r.currency, r.cover_image_path, r.panorama_image_path,
                    b.time_zone, bh.weekday, bh.is_closed, bh.opens_at, bh.closes_at
                FROM resources r
                INNER JOIN businesses b ON b.id = r.business_id
                INNER JOIN business_types bt ON bt.id = b.business_type_id
                LEFT JOIN business_hours bh ON bh.business_id = b.id
                WHERE r.status = 'active'
                    AND b.verification_status = 'approved'
                    AND b.operational_status = 'active'
                    AND bt.is_active = 1
                    AND b.public_id = ?
                ORDER BY r.city ASC, r.name ASC, bh.weekday ASC");
            $query->execute([$businessPublicId]);
            $rows = $query->fetchAll();

            $assetRoot = realpath(public_path() . '/assets/images');
            $resourcesById = [];
            foreach ($rows as $row) {
                $resourceId = (string)$row['public_id'];
                if (isset($resourcesById[$resourceId])) {
                    if ($row['weekday'] !== null) {
                        $resourcesById[$resourceId]['business_hours'][] = [
                            'weekday' => (int)$row['weekday'],
                            'is_closed' => (int)$row['is_closed'] === 1,
                            'opens_at' => $row['opens_at'] === null ? null : substr((string)$row['opens_at'], 0, 5),
                            'closes_at' => $row['closes_at'] === null ? null : substr((string)$row['closes_at'], 0, 5),
                        ];
                    }
                    continue;
                }
                $kind = (string)$row['resource_type'];
                $capacity = $row['capacity'] === null ? null : (int)$row['capacity'];
                $capacityLabel = $capacity !== null
                    ? 'Up to ' . $capacity . ' people'
                    : ($kind === 'coworking' ? 'Open desks' : 'Capacity not specified');

                $image = (string)($row['cover_image_path'] ?? '');
                $publicImage = null;
                if ($assetRoot !== false
                    && preg_match('~\Aassets/images/[A-Za-z0-9][A-Za-z0-9._/-]*\z~D', $image) === 1
                    && preg_match('~(?:^|/)\.\.(?:/|$)~', $image) !== 1) {
                    $absoluteImage = realpath(public_path() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $image));
                    $allowedPrefix = $assetRoot . DIRECTORY_SEPARATOR;
                    if ($absoluteImage !== false
                        && is_file($absoluteImage)
                        && str_starts_with(strtolower($absoluteImage), strtolower($allowedPrefix))) {
                        $publicImage = $image;
                    }
                }

                $label = match ($kind) {
                    'coworking' => 'Coworking',
                    'meeting' => 'Meeting room',
                    default => ucwords(str_replace('_', ' ', $kind)),
                };
                $name = (string)$row['name'];
                $city = (string)$row['city'];
                $resourcesById[$resourceId] = [
                    'public_id' => (string)$row['public_id'],
                    'slug' => (string)$row['slug'],
                    'name' => $name,
                    'city' => $city,
                    'country_code' => (string)$row['country_code'],
                    'resource_type' => $kind,
                    'label' => $label,
                    'description' => (string)($row['description'] ?? ''),
                    'price' => (string)$row['price'],
                    'pricing_unit' => (string)$row['pricing_unit'],
                    'currency' => (string)$row['currency'],
                    'capacity' => $capacity,
                    'capacity_label' => $capacityLabel,
                    'time_zone' => (string)$row['time_zone'],
                    'business_hours' => $row['weekday'] === null ? [] : [[
                        'weekday' => (int)$row['weekday'],
                        'is_closed' => (int)$row['is_closed'] === 1,
                        'opens_at' => $row['opens_at'] === null ? null : substr((string)$row['opens_at'], 0, 5),
                        'closes_at' => $row['closes_at'] === null ? null : substr((string)$row['closes_at'], 0, 5),
                    ]],
                    'image' => $publicImage,
                    'panorama' => synkra_panorama_path($row['panorama_image_path'] === null ? null : (string)$row['panorama_image_path']),
                    'alt' => $name . ' in ' . $city,
                ];
            }

            $resources = array_values($resourcesById);
            return synkra_json(200, ['business_public_id' => $businessPublicId, 'resources' => $resources])->header('Cache-Control', 'public, max-age=60');
        } catch (Throwable $error) {
            error_log('SYNKRA public catalogue request failed.');
            return synkra_json(503, ['error' => 'The workspace catalogue is temporarily unavailable.']);
        }
    }

    /** Site historique « SYNKRA Workspaces » : la première entreprise publiée avec le modèle d'origine. */
    public function legacy()
    {
        request()->query->set('business', business_site_legacy_workspaces_public_id());
        return $this->show();
    }
}
