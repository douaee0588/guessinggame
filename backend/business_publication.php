<?php
declare(strict_types=1);

require_once __DIR__ . '/business_media.php';

/**
 * Édition et publication du site d'une entreprise.
 * Les fonctions *_lock_* utilisent SELECT … FOR UPDATE : appelez-les dans une transaction.
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/business_site_settings.php';
require_once __DIR__ . '/pro_overview.php';

class BusinessPublicationException extends RuntimeException
{
    public int $httpStatus;

    public function __construct(string $message, int $httpStatus = 409)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

function business_publication_valid_id(mixed $publicId): bool
{
    return synkra_is_uuid($publicId);
}

/** Verrouille le compte qui édite ; il doit être actif, vérifié et avoir accès à l'espace professionnel. */
function business_site_lock_editor_account(PDO $db, int $userId, bool $requireOwnerRole = false): array
{
    $query = $db->prepare("SELECT id, first_name, last_name, email FROM users
        WHERE id=? AND status='active' AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
    $query->execute([$userId]);
    $account = $query->fetch();
    if (!$account || !auth_user_can_access_professional($db, $userId)) {
        throw new BusinessPublicationException('An active, verified professional account is required.', 403);
    }
    if ($requireOwnerRole && !in_array('business_owner', auth_active_roles_for_user_id($db, $userId), true)) {
        throw new BusinessPublicationException('Business-owner access is required.', 403);
    }
    return $account;
}

/** Verrouille une entreprise de ce propriétaire dont le design peut être modifié. */
function business_site_lock_editable_business(PDO $db, int $userId, string $publicId): array
{
    $publicId = strtolower(trim($publicId));
    if (!business_publication_valid_id($publicId)) throw new BusinessPublicationException('This business website is not available.', 404);
    $query = $db->prepare('SELECT b.*, bt.type_key, bt.name AS category FROM businesses b
        INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1 FOR UPDATE');
    $query->execute([$publicId, $userId]);
    $business = $query->fetch();
    if (!$business) throw new BusinessPublicationException('This business website is not available.', 404);
    if (!in_array($business['template_key'], ['reservation', 'reservation_original'], true)) {
        throw new BusinessPublicationException('This website template cannot be edited in the studio.', 409);
    }
    if ($business['operational_status'] === 'archived' || $business['verification_status'] === 'suspended') {
        throw new BusinessPublicationException('This business is archived or suspended and cannot be edited.', 409);
    }
    return $business;
}

/** Réglages modifiables (brouillon privé). exists=false : rien d'enregistré, réglages par défaut. */
function business_site_locked_settings(PDO $db, array $business): array
{
    $query = $db->prepare('SELECT settings_json FROM business_site_settings WHERE business_id=? LIMIT 1 FOR UPDATE');
    $query->execute([(int)$business['id']]);
    $json = $query->fetchColumn();
    if (!is_string($json)) {
        return ['exists' => false, 'settings' => business_site_default_settings_for_template(
            (string)$business['display_name'], (string)($business['description'] ?? ''), (string)$business['template_key'], (string)($business['type_key'] ?? 'coworking'))];
    }
    return ['exists' => true, 'settings' => business_site_settings_from_json($json, (string)$business['display_name'], (string)($business['description'] ?? ''))];
}

/** Réglages publiés (ce que voient les visiteurs). */
function business_site_locked_publication(PDO $db, array $business): array
{
    $query = $db->prepare('SELECT published_settings_json, published_at FROM business_published_sites WHERE business_id=? LIMIT 1 FOR UPDATE');
    $query->execute([(int)$business['id']]);
    $row = $query->fetch();
    if (!$row) {
        $current = business_site_locked_settings($db, $business);
        return ['exists' => false, 'settings' => $current['settings'], 'published_at' => null];
    }
    return [
        'exists' => true,
        'settings' => business_site_settings_from_json((string)$row['published_settings_json'], (string)$business['display_name']),
        'published_at' => (string)$row['published_at'],
    ];
}

/** Le navigateur renvoie le hachage de la version qu'il a chargée : protège des enregistrements concurrents. */
function business_site_require_expected_hash(mixed $value): string
{
    if (!is_string($value) || preg_match('/\A[a-f0-9]{64}\z/D', $value) !== 1) {
        throw new BusinessPublicationException('Reload the website studio before saving again.', 422);
    }
    return $value;
}

// ---------------------------------------------------------------------------
// Préparation à la mise en ligne
// ---------------------------------------------------------------------------

/**
 * Liste de contrôle avant publication.
 * $source = 'saved' (design enregistré) ou 'published' (design déjà en ligne).
 * Renvoie ['can_publish' => bool, 'items' => [clé => ['label','detail','complete','required']]].
 */
function business_operational_readiness(PDO $db, array $business, string $source = 'saved'): array
{
    $businessId = (int)$business['id'];
    $name = trim((string)($business['display_name'] ?? ''));
    $hasInfo = $name !== '' && $name !== 'New business draft' && trim((string)($business['city'] ?? '')) !== ''
        && (trim((string)($business['contact_email'] ?? '')) !== '' || trim((string)($business['contact_phone'] ?? '')) !== '');

    $configured = false;
    $table = $source === 'published' ? 'business_published_sites' : 'business_site_settings';
    $column = $source === 'published' ? 'published_settings_json' : 'settings_json';
    $settingsQuery = $db->prepare("SELECT {$column} FROM {$table} WHERE business_id=? LIMIT 1");
    $settingsQuery->execute([$businessId]);
    $json = $settingsQuery->fetchColumn();
    if (is_string($json)) {
        try {
            business_site_settings_from_json_strict($json, $name);
            $configured = true;
        } catch (Throwable $e) {
            $configured = false;
        }
    }

    $hoursQuery = $db->prepare('SELECT COUNT(*) FROM business_hours WHERE business_id=? AND is_closed=0 AND opens_at IS NOT NULL AND closes_at > opens_at');
    $hoursQuery->execute([$businessId]);
    $openDays = (int)$hoursQuery->fetchColumn();

    // Les prestations dépendent du métier : salles, véhicules, plats, menus, articles, activités ou soins.
    $typeKey = (string)($business['type_key'] ?? '');
    if ($typeKey === '') {
        $typeQuery = $db->prepare('SELECT t.type_key FROM businesses b INNER JOIN business_types t ON t.id=b.business_type_id WHERE b.id=?');
        $typeQuery->execute([$businessId]);
        $typeKey = (string)$typeQuery->fetchColumn();
    }
    $activeResources = pro_offer_count($db, $businessId, $typeKey);

    // 2 photos obligatoires avant la première publication ; une page déjà publiée n'est pas bloquée.
    $photoCount = business_media_count($db, $businessId);
    $publishedQuery = $db->prepare('SELECT COUNT(*) FROM business_published_sites WHERE business_id=?');
    $publishedQuery->execute([$businessId]);
    $wasPublished = (int)$publishedQuery->fetchColumn() > 0;

    $approved = ($business['verification_status'] ?? '') === 'approved';
    $items = [
        'approval' => ['label' => 'Approbation SYNKRA', 'required' => true, 'complete' => $approved,
            'detail' => $approved ? t('Votre entreprise a été approuvée.') : t('Envoyez votre dossier et attendez l’approbation.')],
        'business_information' => ['label' => 'Informations de l’entreprise', 'required' => true, 'complete' => $hasInfo,
            'detail' => $hasInfo ? t('Nom, ville et contact sont complets.') : t('Ajoutez le nom, la ville et un e-mail ou un téléphone.')],
        'configuration' => ['label' => 'Design de la page', 'required' => true, 'complete' => $configured,
            'detail' => $configured ? t('Un design est enregistré.') : t('Ouvrez le studio et enregistrez votre design.')],
        'photos' => ['label' => 'Photos de votre entreprise', 'required' => !$wasPublished, 'complete' => $photoCount >= BUSINESS_MEDIA_MINIMUM,
            'detail' => sprintf(t('%d photo(s) envoyée(s), %d au minimum.'), $photoCount, BUSINESS_MEDIA_MINIMUM)],
        'opening_hours' => ['label' => 'Horaires d’ouverture', 'required' => true, 'complete' => $openDays > 0,
            'detail' => $openDays > 0 ? sprintf(t('%d jour(s) ouvert(s) par semaine.'), $openDays) : t('Ajoutez au moins un jour ouvert.')],
        'resources' => ['label' => 'Prestations réservables', 'required' => true, 'complete' => $activeResources > 0,
            'detail' => $activeResources > 0 ? sprintf(t('%d prestation(s) réservable(s).'), $activeResources) : t('Créez une prestation et rendez-la active.')],
    ];
    $canPublish = true;
    foreach ($items as $item) if ($item['required'] && !$item['complete']) $canPublish = false;
    return ['can_publish' => $canPublish, 'items' => $items];
}

/**
 * Première mise en ligne (ou remise en ligne) du design enregistré.
 * Renvoie ['already_published' => bool].
 */
function business_publish_in_transaction(PDO $db, int $userId, string $publicId): array
{
    business_site_lock_editor_account($db, $userId, true);
    $business = business_site_lock_editable_business($db, $userId, $publicId);
    if ($business['verification_status'] !== 'approved') {
        throw new BusinessPublicationException('Votre entreprise doit être approuvée par SYNKRA avant la publication.', 409);
    }
    $published = business_site_locked_publication($db, $business);
    if ($published['exists'] && $business['operational_status'] === 'active') return ['already_published' => true];

    $readiness = business_operational_readiness($db, $business, 'saved');
    if (!$readiness['can_publish']) {
        throw new BusinessPublicationException('Terminez les points à faire avant de publier votre page.', 409);
    }
    $current = business_site_locked_settings($db, $business);
    $json = business_site_canonical_settings($current['settings'], (string)$business['display_name']);
    $db->prepare('INSERT INTO business_published_sites (business_id, published_settings_json, schema_version, published_by_user_id, published_at)
        VALUES (?, ?, ?, ?, UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE published_settings_json=VALUES(published_settings_json), schema_version=VALUES(schema_version),
            published_by_user_id=VALUES(published_by_user_id), published_at=UTC_TIMESTAMP()')
        ->execute([(int)$business['id'], $json, BUSINESS_SITE_SCHEMA_VERSION, $userId]);
    $db->prepare("UPDATE businesses SET operational_status='active', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([(int)$business['id']]);
    $db->prepare("INSERT INTO business_lifecycle_events (business_id, actor_user_id, action, from_status, to_status) VALUES (?, ?, 'publish', ?, 'active')")
        ->execute([(int)$business['id'], $userId, (string)$business['operational_status']]);
    return ['already_published' => false];
}
