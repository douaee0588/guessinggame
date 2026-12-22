<?php
declare(strict_types=1);

/**
 * Gestion professionnelle : informations de l'entreprise, horaires et espaces réservables.
 * Les fonctions qui écrivent doivent être appelées dans une transaction ouverte.
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/panoramas.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/business_details.php';

class ProfessionalManagementException extends RuntimeException
{
    public int $httpStatus;

    public function __construct(string $message, int $httpStatus = 422)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

const PROFESSIONAL_RESOURCE_TYPES = ['coworking', 'meeting'];

function professional_is_uuid(mixed $value): bool
{
    return is_string($value) && synkra_is_uuid(strtolower($value));
}

function professional_is_public_id(mixed $value): bool
{
    return synkra_is_uuid($value);
}

/** Hors coworking, les réservations et les prestations sont dans les pages du métier. */
function professional_redirect_to_trade(array $business, string $page): void
{
    if (($business['type_key'] ?? 'coworking') === 'coworking' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
    auth_redirect(pro_trade((string)$business['type_key'])[$page] . '?business=' . rawurlencode((string)$business['public_id']));
}

/** Entreprises gérables (dossier envoyé ou approuvé, non archivées). */
function professional_owned_businesses(PDO $db, int $userId): array
{
    $query = $db->prepare("SELECT b.id, b.public_id, b.display_name, b.legal_name, b.registration_number, b.contact_email, b.contact_phone,
            b.country_code, b.address_line_1, b.address_line_2, b.city, b.postal_code, b.time_zone, b.description,
            b.verification_status, b.operational_status, b.template_key, bt.type_key, bt.name AS category
        FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE b.owner_user_id=? AND b.verification_status<>'draft' AND b.operational_status<>'archived'
        ORDER BY b.display_name, b.id");
    $query->execute([$userId]);
    $rows = $query->fetchAll();
    foreach ($rows as &$row) $row['id'] = (int)$row['id'];
    return $rows;
}

function professional_lock_active_owner(PDO $db, int $userId): void
{
    $query = $db->prepare("SELECT u.id FROM users u INNER JOIN user_roles ur ON ur.user_id=u.id AND ur.role_code='business_owner' AND ur.revoked_at IS NULL
        WHERE u.id=? AND u.status='active' AND u.email_verified_at IS NOT NULL AND u.deleted_at IS NULL LIMIT 1 FOR UPDATE");
    $query->execute([$userId]);
    if (!$query->fetchColumn()) throw new ProfessionalManagementException(t('Un compte professionnel actif est nécessaire.'), 403);
}

function professional_lock_business(PDO $db, int $userId, string $publicId): array
{
    if (!professional_is_public_id($publicId)) throw new ProfessionalManagementException(t('Choisissez une de vos entreprises.'), 404);
    $query = $db->prepare("SELECT * FROM businesses WHERE public_id=? AND owner_user_id=? AND verification_status<>'draft'
        AND operational_status<>'archived' LIMIT 1 FOR UPDATE");
    $query->execute([$publicId, $userId]);
    $business = $query->fetch();
    if (!$business) throw new ProfessionalManagementException(t('Cette entreprise n’est pas disponible.'), 404);
    if ($business['verification_status'] === 'suspended') throw new ProfessionalManagementException(t('Cette entreprise est suspendue. Écrivez à SYNKRA.'), 409);
    return $business;
}

function professional_text(array $input, string $key, string $label, int $max, bool $required): ?string
{
    $value = $input[$key] ?? '';
    if (!is_string($value)) throw new ProfessionalManagementException(sprintf(t('Vérifiez ce champ : %s.'), $label));
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
    if ($value === '') {
        if ($required) throw new ProfessionalManagementException(sprintf(t('Ce champ est obligatoire : %s.'), $label));
        return null;
    }
    if (mb_strlen($value) > $max) throw new ProfessionalManagementException(sprintf(t('Ce champ est trop long : %s (%d caractères au maximum).'), $label, $max));
    return $value;
}

function professional_save_business(PDO $db, int $userId, string $publicId, array $input): void
{
    $business = professional_lock_business($db, $userId, $publicId);
    $displayName = professional_text($input, 'display_name', t('nom affiché aux clients'), 150, true);
    $legalName = professional_text($input, 'legal_name', t('nom légal'), 190, true);
    foreach ([$displayName, $legalName] as $value) if (($problem = business_name_error((string)$value)) !== null) throw new ProfessionalManagementException($problem);
    $registration = professional_text($input, 'registration_number', t('numéro d’enregistrement'), 80, true);
    $email = professional_text($input, 'contact_email', t('e-mail professionnel'), 190, true);
    $phone = professional_text($input, 'contact_phone', t('téléphone professionnel'), 30, true);
    $country = 'MA'; // SYNKRA fonctionne seulement au Maroc
    $address1 = professional_text($input, 'address_line_1', t('adresse'), 190, true);
    $address2 = professional_text($input, 'address_line_2', t('complément d’adresse'), 190, false);
    $city = professional_text($input, 'city', t('ville'), 100, true);
    $postal = professional_text($input, 'postal_code', t('code postal'), 20, false);
    // La ville vient de la liste ; une ancienne ville hors liste reste acceptée tant qu'elle ne change pas.
    if (morocco_region_of($city) === null && $city !== (string)$business['city']) throw new ProfessionalManagementException(t('Choisissez votre ville dans la liste.'));
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ProfessionalManagementException(t('Cette adresse e-mail n’est pas valide.'));
    if (!morocco_phone_is_valid($phone) && $phone !== (string)$business['contact_phone']) throw new ProfessionalManagementException(t('Écrivez un numéro marocain, par exemple 06 12 34 56 78.'));
    $db->prepare('UPDATE businesses SET display_name=?, legal_name=?, registration_number=?, contact_email=?, contact_phone=?, country_code=?,
            address_line_1=?, address_line_2=?, city=?, postal_code=?, updated_at=UTC_TIMESTAMP() WHERE id=?')
        ->execute([$displayName, $legalName ?? $displayName, $registration, $email === null ? null : strtolower($email), $phone, $country,
            $address1, $address2, $city, $postal, (int)$business['id']]);
}

/** $input['opens_at'][1..7], $input['closes_at'][1..7], $input['closed'][1..7] (cases cochées). */
function professional_save_business_hours(PDO $db, int $userId, string $publicId, array $input): void
{
    $business = professional_lock_business($db, $userId, $publicId);
    $opens = is_array($input['opens_at'] ?? null) ? $input['opens_at'] : [];
    $closes = is_array($input['closes_at'] ?? null) ? $input['closes_at'] : [];
    $closed = is_array($input['closed'] ?? null) ? $input['closed'] : [];
    $names = [1 => t('Lundi'), 2 => t('Mardi'), 3 => t('Mercredi'), 4 => t('Jeudi'), 5 => t('Vendredi'), 6 => t('Samedi'), 7 => t('Dimanche')];
    $rows = [];
    foreach ($names as $day => $name) {
        $isClosed = isset($closed[$day]) || isset($closed[(string)$day]);
        $open = $opens[$day] ?? '';
        $close = $closes[$day] ?? '';
        if ($isClosed) {
            $rows[] = [$day, 1, null, null];
            continue;
        }
        if (!is_string($open) || !is_string($close) || preg_match('/\A([01]\d|2[0-3]):[0-5]\d\z/D', $open) !== 1
            || preg_match('/\A([01]\d|2[0-3]):[0-5]\d\z/D', $close) !== 1) {
            throw new ProfessionalManagementException(sprintf(t('Écrivez les heures d’ouverture et de fermeture (%s) ou cochez « Fermé ».'), $name));
        }
        if ($close <= $open) throw new ProfessionalManagementException(sprintf(t('%s : l’heure de fermeture vient après l’heure d’ouverture.'), $name));
        $rows[] = [$day, 0, $open . ':00', $close . ':00'];
    }
    $save = $db->prepare('INSERT INTO business_hours (business_id, weekday, is_closed, opens_at, closes_at) VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE is_closed=VALUES(is_closed), opens_at=VALUES(opens_at), closes_at=VALUES(closes_at)');
    foreach ($rows as [$day, $isClosed, $open, $close]) $save->execute([(int)$business['id'], $day, $isClosed, $open, $close]);
    $db->prepare('UPDATE businesses SET updated_at=UTC_TIMESTAMP() WHERE id=?')->execute([(int)$business['id']]);
}

/** Chemin d'image local valide (fichier de assets/images) ou null. */
function professional_local_image_path(?string $path): ?string
{
    $path = trim((string)$path);
    if ($path === '' || str_contains($path, '..') || preg_match('~\Aassets/images/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:avif|gif|jpe?g|png|webp)\z~iD', $path) !== 1) return null;
    return is_file(SYNKRA_PROJECT_ROOT . '/' . $path) ? $path : null;
}

function professional_slugify(string $name): string
{
    $slug = strtolower(trim((string)(function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) : $name)));
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '', '-');
    return $slug === '' ? 'space' : substr($slug, 0, 100);
}

function professional_resource_values(array $input): array
{
    $name = professional_text($input, 'name', 'space name', 150, true);
    $type = $input['resource_type'] ?? '';
    if (!is_string($type) || !in_array($type, PROFESSIONAL_RESOURCE_TYPES, true)) throw new ProfessionalManagementException(t('Choisissez un type d’espace.'));
    $description = professional_text($input, 'description', 'description', 2000, false);
    $imageInput = $input['cover_image_path'] ?? '';
    $image = is_string($imageInput) && $imageInput !== '' ? professional_local_image_path($imageInput) : null;
    if (is_string($imageInput) && $imageInput !== '' && $image === null) throw new ProfessionalManagementException(t('Choisissez une des photos proposées.'));
    $panoramaInput = $input['panorama_image_path'] ?? '';
    $panorama = is_string($panoramaInput) && $panoramaInput !== '' ? synkra_panorama_path($panoramaInput) : null;
    if (is_string($panoramaInput) && $panoramaInput !== '' && $panorama === null) throw new ProfessionalManagementException(t('Choisissez une des photos 360° proposées.'));
    $city = professional_text($input, 'city', t('ville'), 100, true);
    $country = strtoupper((string)professional_text($input, 'country_code', 'country code', 2, true));
    if (preg_match('/\A[A-Z]{2}\z/D', $country) !== 1) throw new ProfessionalManagementException('Enter a two-letter country code, for example MA.');
    $capacityInput = $input['capacity'] ?? '';
    $capacity = null;
    if ($capacityInput !== '' && $capacityInput !== null) {
        $capacity = filter_var($capacityInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if ($capacity === false) throw new ProfessionalManagementException(t('Écrivez un nombre de places entre 1 et 500.'));
    }
    $unit = $input['pricing_unit'] ?? '';
    if (!in_array($unit, ['hour', 'day'], true)) throw new ProfessionalManagementException(t('Choisissez un tarif à l’heure ou à la journée.'));
    $priceInput = is_string($input['price'] ?? null) ? str_replace(',', '.', trim($input['price'])) : '';
    if (preg_match('/\A\d{1,7}(?:\.\d{1,2})?\z/D', $priceInput) !== 1 || (float)$priceInput <= 0) {
        throw new ProfessionalManagementException(t('Écrivez un prix supérieur à zéro.'));
    }
    $currency = strtoupper((string)professional_text($input, 'currency', 'currency', 3, true));
    if (preg_match('/\A[A-Z]{3}\z/D', $currency) !== 1) throw new ProfessionalManagementException(t('Écrivez la monnaie en trois lettres, par exemple MAD.'));
    $monthInput = is_string($input['month_price'] ?? null) ? str_replace(',', '.', trim($input['month_price'])) : '';
    $monthPrice = null;
    if ($monthInput !== '') {
        if (preg_match('/\A\d{1,7}(?:\.\d{1,2})?\z/D', $monthInput) !== 1 || (float)$monthInput <= 0) {
            throw new ProfessionalManagementException(t('Écrivez un prix au mois supérieur à zéro, ou laissez vide.'));
        }
        $monthPrice = number_format((float)$monthInput, 2, '.', '');
    }
    $amenities = [];
    foreach ((array)($input['amenities'] ?? []) as $key) {
        if (is_string($key) && preg_match('/\A[a-z0-9_]{1,50}\z/D', $key) === 1) $amenities[$key] = true;
    }
    return compact('name', 'type', 'description', 'image', 'panorama', 'city', 'country', 'capacity', 'unit', 'currency', 'monthPrice')
        + ['price' => number_format((float)$priceInput, 2, '.', ''), 'amenities' => array_keys($amenities)];
}

/** Équipements proposés aux espaces (Wi-Fi rapide, imprimante, café et thé…). @return array<string,string> clé => libellé */
function professional_amenity_options(PDO $db): array
{
    try {
        return $db->query('SELECT amenity_key, label_fr FROM amenities ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    } catch (PDOException) {
        return [];
    }
}

/** @return list<string> clés des équipements d'un espace */
function professional_resource_amenities(PDO $db, int $resourceId): array
{
    try {
        $q = $db->prepare('SELECT a.amenity_key FROM resource_amenities ra INNER JOIN amenities a ON a.id=ra.amenity_id WHERE ra.resource_id=?');
        $q->execute([$resourceId]);
        return array_map('strval', $q->fetchAll(PDO::FETCH_COLUMN));
    } catch (PDOException) {
        return [];
    }
}

/** Enregistre le prix au mois et les équipements cochés (colonnes et tables des modules 27 et 43). */
function professional_save_resource_extras(PDO $db, int $resourceId, array $values): void
{
    try {
        $db->prepare('UPDATE resources SET month_price=? WHERE id=?')->execute([$values['monthPrice'], $resourceId]);
        $db->prepare('DELETE FROM resource_amenities WHERE resource_id=?')->execute([$resourceId]);
        if ($values['amenities'] !== []) {
            $db->prepare('INSERT IGNORE INTO resource_amenities (resource_id, amenity_id) SELECT ?, id FROM amenities WHERE amenity_key IN ('
                . implode(',', array_fill(0, count($values['amenities']), '?')) . ')')->execute([$resourceId, ...$values['amenities']]);
        }
    } catch (PDOException) {
        // Base sans le module 43 : l'espace est enregistré sans ces informations.
    }
}

function professional_unique_slug(PDO $db, int $businessId, string $name, ?int $exceptResourceId = null): string
{
    $base = professional_slugify($name);
    for ($i = 1; $i < 200; $i++) {
        $slug = $i === 1 ? $base : substr($base, 0, 95) . '-' . $i;
        $check = $db->prepare('SELECT id FROM resources WHERE business_id=? AND slug=? LIMIT 1');
        $check->execute([$businessId, $slug]);
        $id = $check->fetchColumn();
        if (!$id || ($exceptResourceId !== null && (int)$id === $exceptResourceId)) return $slug;
    }
    return $base . '-' . bin2hex(random_bytes(3));
}

/** Crée un espace en brouillon (status draft). Renvoie son public_id. */
function professional_create_resource(PDO $db, int $userId, string $businessPublicId, array $input): string
{
    $business = professional_lock_business($db, $userId, $businessPublicId);
    $count = $db->prepare("SELECT COUNT(*) FROM resources WHERE business_id=? AND status<>'archived'");
    $count->execute([(int)$business['id']]);
    if ((int)$count->fetchColumn() >= 100) throw new ProfessionalManagementException(t('Une entreprise peut avoir 100 espaces au maximum.'));
    $values = professional_resource_values($input);
    $publicId = synkra_uuid_v4();
    $db->prepare("INSERT INTO resources (public_id, business_id, slug, resource_type, name, description, cover_image_path, panorama_image_path,
            city, country_code, address_line_1, capacity, price, pricing_unit, currency, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')")
        ->execute([$publicId, (int)$business['id'], professional_unique_slug($db, (int)$business['id'], $values['name']), $values['type'],
            $values['name'], $values['description'], $values['image'], $values['panorama'], $values['city'], $values['country'], $business['address_line_1'],
            $values['capacity'], $values['price'], $values['unit'], $values['currency']]);
    professional_save_resource_extras($db, (int)$db->lastInsertId(), $values);
    return $publicId;
}

function professional_lock_resource(PDO $db, array $business, string $resourcePublicId): array
{
    if (!professional_is_public_id($resourcePublicId)) throw new ProfessionalManagementException(t('Choisissez un de vos espaces.'), 404);
    $query = $db->prepare('SELECT * FROM resources WHERE public_id=? AND business_id=? LIMIT 1 FOR UPDATE');
    $query->execute([$resourcePublicId, (int)$business['id']]);
    $resource = $query->fetch();
    if (!$resource) throw new ProfessionalManagementException(t('Cet espace n’est pas disponible.'), 404);
    return $resource;
}

/** Modifie un espace. Les réservations gardent leur prix d'origine (unit_price_snapshot). */
function professional_update_resource(PDO $db, int $userId, string $businessPublicId, string $resourcePublicId, array $input): void
{
    $business = professional_lock_business($db, $userId, $businessPublicId);
    $resource = professional_lock_resource($db, $business, $resourcePublicId);
    if ($resource['status'] === 'archived') throw new ProfessionalManagementException(t('Un espace archivé ne peut plus être modifié.'), 409);
    $values = professional_resource_values($input);
    $slug = $values['name'] === $resource['name'] ? (string)$resource['slug'] : professional_unique_slug($db, (int)$business['id'], $values['name'], (int)$resource['id']);
    $db->prepare('UPDATE resources SET slug=?, resource_type=?, name=?, description=?, cover_image_path=?, panorama_image_path=?, city=?,
            country_code=?, capacity=?, price=?, pricing_unit=?, currency=? WHERE id=?')
        ->execute([$slug, $values['type'], $values['name'], $values['description'], $values['image'], $values['panorama'], $values['city'], $values['country'],
            $values['capacity'], $values['price'], $values['unit'], $values['currency'], (int)$resource['id']]);
    professional_save_resource_extras($db, (int)$resource['id'], $values);
}

/** active | inactive | archived. Un espace archivé ne revient pas ; son historique est conservé. */
function professional_change_resource_status(PDO $db, int $userId, string $businessPublicId, string $resourcePublicId, string $status): void
{
    if (!in_array($status, ['active', 'inactive', 'archived'], true)) throw new ProfessionalManagementException(t('Choisissez un état valable.'));
    $business = professional_lock_business($db, $userId, $businessPublicId);
    $resource = professional_lock_resource($db, $business, $resourcePublicId);
    if ($resource['status'] === 'archived') throw new ProfessionalManagementException(t('Cet espace est archivé.'), 409);
    if ($resource['status'] === $status) return;
    if ($status === 'archived') {
        $upcoming = $db->prepare("SELECT COUNT(*) FROM reservations WHERE resource_id=? AND starts_at > UTC_TIMESTAMP()
            AND (status='confirmed' OR (status='pending' AND hold_expires_at > UTC_TIMESTAMP()))");
        $upcoming->execute([(int)$resource['id']]);
        if ((int)$upcoming->fetchColumn() > 0) {
            throw new ProfessionalManagementException(t('Cet espace a des réservations à venir. Désactivez-le, puis archivez-le après.'), 409);
        }
    }
    $db->prepare('UPDATE resources SET status=? WHERE id=?')->execute([$status, (int)$resource['id']]);
}
