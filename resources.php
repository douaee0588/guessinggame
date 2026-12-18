<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/panoramas.php';

$businessPublicId = is_string($_GET['business'] ?? null) ? strtolower(trim($_GET['business'])) : '';
if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessPublicId)) {
    http_response_code(400);
    echo json_encode(['error' => 'A valid business identifier is required.']);
    exit;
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

    $assetRoot = realpath(__DIR__ . '/assets/images');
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
            $absoluteImage = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $image));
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
    $json = json_encode(['business_public_id' => $businessPublicId, 'resources' => $resources], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    http_response_code(200);
    echo $json;
} catch (Throwable $error) {
    error_log('SYNKRA public catalogue request failed.');
    http_response_code(503);
    echo json_encode(['error' => 'The workspace catalogue is temporarily unavailable.']);
}
