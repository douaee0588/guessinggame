<?php
declare(strict_types=1);

require_once __DIR__ . '/business_media.php';

/**
 * Dossier de vérification d'une entreprise : informations légales, pièces justificatives, envoi.
 * Les pièces sont rangées HORS du dossier public (PRIVATE_DOCUMENTS_PATH dans .env).
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/business_site_settings.php';
require_once __DIR__ . '/document_check.php';
require_once __DIR__ . '/business_details.php';

class BusinessVerificationException extends RuntimeException
{
    public int $httpStatus;

    public function __construct(string $message, int $httpStatus = 422)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

const BUSINESS_VERIFICATION_STRUCTURES = ['individual_entrepreneur', 'sole_proprietorship', 'sarl', 'sarl_au', 'sa', 'partnership', 'association', 'cooperative', 'other'];
const BUSINESS_VERIFICATION_DOCUMENT_TYPES = ['identity_card', 'commercial_registration', 'tax_certificate', 'professional_certificate', 'supporting_document'];
const BUSINESS_VERIFICATION_MIME = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
const BUSINESS_VERIFICATION_MAX_BYTES = 5242880;
const BUSINESS_VERIFICATION_MAX_DOCUMENTS = 12;

function business_verification_is_editable_status(string $status): bool
{
    return in_array($status, ['draft', 'rejected'], true);
}

function business_verification_storage_dir(): string
{
    $configured = synkra_env('PRIVATE_DOCUMENTS_PATH');
    $dir = $configured !== '' ? $configured : SYNKRA_PROJECT_ROOT . DIRECTORY_SEPARATOR . 'business-documents';
    return rtrim(str_replace('\\', '/', $dir), '/');
}

/** Chemin du fichier stocké ; lève une exception si le nom est invalide ou si le fichier n'existe plus. */
function business_verification_document_path(string $storageFilename): string
{
    if (preg_match('/\A[a-f0-9]{64}\.(?:pdf|jpg|png)\z/D', $storageFilename) !== 1) throw new BusinessVerificationException('Document unavailable.', 404);
    $path = business_verification_storage_dir() . '/' . $storageFilename;
    if (!is_file($path) || !is_readable($path)) throw new BusinessVerificationException('Document unavailable.', 404);
    return $path;
}

function business_verification_fetch(PDO $db, int $userId, string $publicId, bool $lock): array
{
    $publicId = strtolower(trim($publicId));
    if (!synkra_is_uuid($publicId)) throw new BusinessVerificationException('Ce dossier n’est pas disponible.', 404);
    $query = $db->prepare('SELECT b.*, bt.name AS category FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$publicId, $userId]);
    $business = $query->fetch();
    if (!$business) throw new BusinessVerificationException('Ce dossier n’est pas disponible.', 404);
    $business['id'] = (int)$business['id'];
    return $business;
}

/** Entreprise du propriétaire (toutes les colonnes + category). */
function business_verification_business_id(PDO $db, int $userId, string $publicId): array
{
    return business_verification_fetch($db, $userId, $publicId, false);
}

function business_verification_lock_editable(PDO $db, int $userId, string $publicId): array
{
    $business = business_verification_fetch($db, $userId, $publicId, true);
    if (!business_verification_is_editable_status((string)$business['verification_status']) || $business['operational_status'] !== 'inactive') {
        throw new BusinessVerificationException('Ce dossier est en cours d’examen ou déjà décidé : il ne peut plus être modifié.', 409);
    }
    return $business;
}

function business_verification_text(array $input, string $key, string $label, int $max, bool $required): ?string
{
    $value = $input[$key] ?? '';
    if (!is_string($value)) throw new BusinessVerificationException(sprintf(t('Vérifiez ce champ : %s.'), t($label)));
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
    if ($value === '') {
        if ($required) throw new BusinessVerificationException(sprintf(t('Ce champ est obligatoire : %s.'), t($label)));
        return null;
    }
    if (mb_strlen($value) > $max) throw new BusinessVerificationException(sprintf(t('Ce champ est trop long : %s (%d caractères au maximum).'), t($label), $max));
    return $value;
}

/** Enregistre le statut et les numéros officiels. Renvoie vrai si des documents contrôlés sont à renvoyer. */
function business_verification_save_information(PDO $db, int $userId, string $publicId, array $input): bool
{
    $removed = [];
    $db->beginTransaction();
    try {
        $business = business_verification_lock_editable($db, $userId, $publicId);
        $structure = $input['legal_structure'] ?? '';
        if (!is_string($structure) || !in_array($structure, BUSINESS_VERIFICATION_STRUCTURES, true)) throw new BusinessVerificationException('Choisissez votre statut juridique.');
        $other = business_verification_text($input, 'legal_structure_other', 'Description du statut', 120, $structure === 'other');
        $registration = business_verification_text($input, 'registration_number', 'Numéro d’enregistrement', 80, true);
        if (preg_match('/\d/', (string)$registration) !== 1) throw new BusinessVerificationException('Le numéro d’enregistrement contient au moins un chiffre.');
        $ice = preg_replace('/[\s.\-]+/', '', (string)business_verification_text($input, 'ice_identifier', 'Numéro ICE', 30, true));
        if (preg_match('/\A\d{15}\z/D', (string)$ice) !== 1 || preg_match('/\A(\d)\1+\z/D', (string)$ice) === 1) throw new BusinessVerificationException('Le numéro ICE contient exactement 15 chiffres.');
        // Un ICE n'appartient qu'à une seule entreprise : un autre compte ne peut pas l'utiliser.
        $taken = $db->prepare('SELECT 1 FROM businesses WHERE ice_identifier=? AND owner_user_id<>? LIMIT 1');
        $taken->execute([$ice, $userId]);
        if ($taken->fetchColumn()) throw new BusinessVerificationException('Ce numéro ICE est déjà utilisé par un autre compte SYNKRA.', 409);
        $db->prepare('UPDATE businesses SET legal_structure=?, legal_structure_other=?, registration_number=?, ice_identifier=?, updated_at=UTC_TIMESTAMP() WHERE id=?')
            ->execute([$structure, $structure === 'other' ? $other : null, $registration, $ice, $business['id']]);
        // Un nouveau numéro ne correspond plus aux documents déjà contrôlés : ils sont à renvoyer.
        if ($ice !== (string)$business['ice_identifier'] || $registration !== (string)$business['registration_number']) {
            $stale = "business_id=? AND document_type IN ('commercial_registration','tax_certificate')";
            $files = $db->prepare("SELECT storage_filename FROM business_documents WHERE {$stale}");
            $files->execute([$business['id']]);
            $removed = $files->fetchAll(PDO::FETCH_COLUMN);
            $db->prepare("DELETE FROM business_documents WHERE {$stale}")->execute([$business['id']]);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    foreach ($removed as $filename) business_verification_remove_file((string)$filename);
    return $removed !== [];
}

/** Statut et numéros officiels saisis ? Les documents sont comparés à ces numéros. */
function business_verification_legal_complete(array $business): bool
{
    $structure = (string)($business['legal_structure'] ?? '');
    return in_array($structure, BUSINESS_VERIFICATION_STRUCTURES, true) && ($structure !== 'other' || trim((string)($business['legal_structure_other'] ?? '')) !== '')
        && trim((string)($business['registration_number'] ?? '')) !== '' && preg_match('/\A\d{15}\z/D', (string)($business['ice_identifier'] ?? '')) === 1;
}

/** Types de documents acceptés par le contrôle des mots-clés. @return list<string> */
function business_verification_accepted_types(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT d.document_type FROM business_documents d INNER JOIN business_document_checks c ON c.document_id=d.id WHERE d.business_id=? AND d.status='accepted'");
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_COLUMN);
}

/** Tous les documents légaux obligatoires sont-ils acceptés ? Tant que non, l'entreprise n'est pas créée. */
function business_verification_documents_complete(PDO $db, array $business): bool
{
    return business_details_complete($business) && business_verification_legal_complete($business)
        && array_diff(document_check_required_types(), business_verification_accepted_types($db, (int)$business['id'])) === [];
}

/** Range une pièce justificative (PDF, JPEG ou PNG, 5 Mo maximum) sous un nom aléatoire. */
function business_verification_store_document(PDO $db, int $userId, string $publicId, array $input, array $file): void
{
    $type = $input['document_type'] ?? '';
    if (!is_string($type) || !in_array($type, BUSINESS_VERIFICATION_DOCUMENT_TYPES, true)) throw new BusinessVerificationException('Choisissez le type de document.');
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) throw new BusinessVerificationException('Le fichier dépasse 5 Mo.');
    if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new BusinessVerificationException('Choisissez un fichier à envoyer.');
    }
    $size = (int)filesize($file['tmp_name']);
    if ($size < 1 || $size > BUSINESS_VERIFICATION_MAX_BYTES) throw new BusinessVerificationException('Le fichier dépasse 5 Mo.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!is_string($mime) || !isset(BUSINESS_VERIFICATION_MIME[$mime])) throw new BusinessVerificationException('Envoyez un fichier PDF, JPEG ou PNG.');
    $original = is_string($file['name'] ?? null) ? $file['name'] : 'document';
    $original = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '_', basename($original)) ?? 'document'), 0, 190) ?: 'document';

    // Documents légaux : les mots-clés officiels doivent être présents, sinon rien n'est enregistré.
    $check = null;
    if ($type !== 'supporting_document') {
        $current = business_verification_fetch($db, $userId, $publicId, false);
        if (!business_verification_legal_complete($current)) throw new BusinessVerificationException('Enregistrez d’abord votre statut et vos numéros officiels.');
        $text = is_string($input['document_text'] ?? null) ? $input['document_text'] : '';
        $check = document_check_analyze($type, $text, $current);
        if (!$check['accepted']) throw new BusinessVerificationException($check['reason']);
    } elseif (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        throw new BusinessVerificationException('Envoyez une photo JPEG ou PNG.');
    }

    $sha256 = (string)hash_file('sha256', $file['tmp_name']);
    $dir = business_verification_storage_dir();
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        error_log('SYNKRA private document directory is not writable.');
        throw new BusinessVerificationException('L’enregistrement des documents est indisponible pour le moment.', 503);
    }
    $storage = bin2hex(random_bytes(32)) . '.' . BUSINESS_VERIFICATION_MIME[$mime];
    $target = $dir . '/' . $storage;
    $replaced = [];
    $db->beginTransaction();
    try {
        $business = business_verification_lock_editable($db, $userId, $publicId);
        $count = $db->prepare('SELECT COUNT(*) FROM business_documents WHERE business_id=?');
        $count->execute([$business['id']]);
        if ((int)$count->fetchColumn() >= BUSINESS_VERIFICATION_MAX_DOCUMENTS) throw new BusinessVerificationException('Ce dossier contient déjà le nombre maximum de documents.');
        // Un même fichier envoyé par deux entreprises trahit souvent un dossier copié : on le refuse.
        $same = $db->prepare('SELECT business_id FROM business_documents WHERE sha256=? LIMIT 1');
        $same->execute([$sha256]);
        $owner = $same->fetchColumn();
        if ($owner !== false && (int)$owner === (int)$business['id']) throw new BusinessVerificationException('Vous avez déjà envoyé ce fichier.');
        if ($owner !== false) throw new BusinessVerificationException('Ce fichier a déjà été envoyé par une autre entreprise. Envoyez vos propres documents et photos.');
        if (!move_uploaded_file($file['tmp_name'], $target)) throw new BusinessVerificationException('Le document n’a pas pu être enregistré. Réessayez.', 503);
        @chmod($target, 0600);
        if ($check !== null) {
            // Un seul fichier par document légal : le nouveau remplace l'ancien.
            $old = $db->prepare('SELECT id, storage_filename FROM business_documents WHERE business_id=? AND document_type=?');
            $old->execute([$business['id'], $type]);
            foreach ($old->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $db->prepare('DELETE FROM business_documents WHERE id=?')->execute([(int)$row['id']]);
                $replaced[] = (string)$row['storage_filename'];
            }
        }
        $db->prepare('INSERT INTO business_documents (public_id, business_id, uploaded_by_user_id, document_type, storage_filename, original_filename, mime_type, file_size, sha256, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([synkra_uuid_v4(), $business['id'], $userId, $type, $storage, $original, $mime, $size, $sha256, $check !== null ? 'accepted' : 'uploaded']);
        if ($check !== null) {
            $db->prepare('INSERT INTO business_document_checks (document_id, reader, keywords, notes) VALUES (?, ?, ?, ?)')
                ->execute([(int)$db->lastInsertId(), ($input['document_reader'] ?? '') === 'pdf' ? 'pdf' : 'photo',
                    mb_substr(implode(' | ', $check['keywords']), 0, 500), mb_substr(implode(' | ', $check['notes']), 0, 1000)]);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if (is_file($target)) @unlink($target);
        throw $e;
    }
    foreach ($replaced as $filename) business_verification_remove_file($filename);
}

function business_verification_remove_file(string $storageFilename): void
{
    try { @unlink(business_verification_document_path($storageFilename)); } catch (BusinessVerificationException) { /* fichier déjà absent */ }
}

/** Retire un document du dossier, tant que le dossier est modifiable. */
function business_verification_delete_document(PDO $db, int $userId, string $publicId, string $documentPublicId): void
{
    $db->beginTransaction();
    try {
        $business = business_verification_lock_editable($db, $userId, $publicId);
        $query = $db->prepare('SELECT id, storage_filename FROM business_documents WHERE public_id=? AND business_id=? LIMIT 1');
        $query->execute([strtolower($documentPublicId), $business['id']]);
        $document = $query->fetch(PDO::FETCH_ASSOC);
        if (!$document) throw new BusinessVerificationException('Ce document n’est plus dans le dossier.', 404);
        $db->prepare('DELETE FROM business_documents WHERE id=?')->execute([(int)$document['id']]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    business_verification_remove_file((string)$document['storage_filename']);
}

/** Liste de contrôle du dossier : [[libellé, complet ?], …]. */
function business_verification_completeness(PDO $db, array $business): array
{
    // Un document légal compte seulement s'il a passé le contrôle des mots-clés.
    $accepted = business_verification_accepted_types($db, (int)$business['id']);
    $legal = array_map(static fn(string $type): array => [DOCUMENT_CHECK_TYPES[$type]['title'], in_array($type, $accepted, true)], document_check_required_types());
    $photos = $db->prepare("SELECT COUNT(*) FROM business_documents WHERE business_id=? AND document_type='supporting_document' AND mime_type IN ('image/jpeg','image/png') AND status<>'rejected'");
    $photos->execute([(int)$business['id']]);
    $settings = $db->prepare('SELECT settings_json FROM business_site_settings WHERE business_id=? LIMIT 1');
    $settings->execute([(int)$business['id']]);
    $json = $settings->fetchColumn();
    $designSaved = false;
    if (is_string($json)) {
        try {
            business_site_settings_from_json_strict($json, (string)$business['display_name']);
            $designSaved = true;
        } catch (Throwable $e) {
            $designSaved = false;
        }
    }
    return [
        ['Informations de l’entreprise', business_details_complete($business)],
        ['Statut et numéros officiels', business_verification_legal_complete($business)],
        ...$legal,
        ['Vraie photo de votre lieu, équipe ou véhicules', (int)$photos->fetchColumn() > 0],
        ['Au moins 2 photos de votre entreprise', business_media_count($db, (int)$business['id']) >= BUSINESS_MEDIA_MINIMUM],
        ['Design de votre page enregistré', $designSaved],
    ];
}

/** Envoie le dossier pour examen. Renvoie ['business_id' => int]. */
function business_verification_submit(PDO $db, int $userId, string $publicId): array
{
    $db->beginTransaction();
    try {
        $business = business_verification_lock_editable($db, $userId, $publicId);
        if ($business['template_key'] !== 'reservation') throw new BusinessVerificationException('Ce studio n’accepte pas encore de dossiers.', 409);
        foreach (business_verification_completeness($db, $business) as [$label, $complete]) {
            if (!$complete) throw new BusinessVerificationException(sprintf(t('À compléter avant l’envoi : %s.'), t($label)));
        }
        $db->prepare("UPDATE businesses SET verification_status='pending', submitted_at=UTC_TIMESTAMP(), review_notes=NULL, updated_at=UTC_TIMESTAMP() WHERE id=?")
            ->execute([$business['id']]);
        $db->prepare("INSERT INTO business_application_reviews (business_id, reviewer_user_id, decision, notes) VALUES (?, NULL, 'submitted', NULL)")
            ->execute([$business['id']]);
        $db->commit();
        return ['business_id' => (int)$business['id']];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

/**
 * Décision d'un administrateur SYNKRA (page admin-applications.php).
 * $decision = approve | reject. Approuver donne le rôle business_owner au propriétaire.
 */
function business_verification_decide(PDO $db, int $adminUserId, string $publicId, string $decision, string $notes): array
{
    if (!in_array($decision, ['approve', 'reject'], true)) throw new BusinessVerificationException('Choisissez « approuver » ou « demander des corrections ».');
    $notes = trim($notes);
    if ($decision === 'reject' && $notes === '') throw new BusinessVerificationException('Expliquez ce que l’entreprise doit corriger.');
    if (mb_strlen($notes) > 2000) throw new BusinessVerificationException('Les notes ne doivent pas dépasser 2000 caractères.');
    $db->beginTransaction();
    try {
        $admin = $db->prepare("SELECT 1 FROM user_roles WHERE user_id=? AND role_code='synkra_admin' AND revoked_at IS NULL LIMIT 1");
        $admin->execute([$adminUserId]);
        if (!$admin->fetchColumn()) throw new BusinessVerificationException('Un accès administrateur est nécessaire.', 403);
        $query = $db->prepare("SELECT id, owner_user_id FROM businesses WHERE public_id=? AND verification_status='pending' LIMIT 1 FOR UPDATE");
        $query->execute([strtolower($publicId)]);
        $business = $query->fetch();
        if (!$business) throw new BusinessVerificationException('Ce dossier n’attend plus de décision.', 409);
        if ($decision === 'approve') {
            $db->prepare("UPDATE businesses SET verification_status='approved', approved_at=UTC_TIMESTAMP(), review_notes=?, updated_at=UTC_TIMESTAMP() WHERE id=?")
                ->execute([$notes !== '' ? $notes : null, (int)$business['id']]);
            $db->prepare("INSERT INTO user_roles (user_id, role_code) VALUES (?, 'business_owner') ON DUPLICATE KEY UPDATE revoked_at=NULL, granted_at=UTC_TIMESTAMP()")
                ->execute([(int)$business['owner_user_id']]);
        } else {
            $db->prepare("UPDATE businesses SET verification_status='rejected', review_notes=?, updated_at=UTC_TIMESTAMP() WHERE id=?")
                ->execute([$notes, (int)$business['id']]);
        }
        $db->prepare('INSERT INTO business_application_reviews (business_id, reviewer_user_id, decision, notes) VALUES (?, ?, ?, ?)')
            ->execute([(int)$business['id'], $adminUserId, $decision === 'approve' ? 'approved' : 'rejected', $notes !== '' ? $notes : null]);
        $db->commit();
        return ['business_id' => (int)$business['id'], 'outcome' => $decision === 'approve' ? 'approved' : 'rejected'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
