<?php
declare(strict_types=1);

/**
 * Dossier de vérification d'une entreprise : informations légales, pièces justificatives, envoi.
 * Les pièces sont rangées HORS du dossier public (PRIVATE_DOCUMENTS_PATH dans .env).
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/business_site_settings.php';

class BusinessVerificationException extends RuntimeException
{
    public int $httpStatus;

    public function __construct(string $message, int $httpStatus = 422)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

const BUSINESS_VERIFICATION_STRUCTURES = ['individual_entrepreneur', 'sole_proprietorship', 'sarl', 'sarl_au', 'sa', 'partnership', 'association', 'other', 'not_registered_yet'];
const BUSINESS_VERIFICATION_DOCUMENT_TYPES = ['commercial_registration', 'professional_certificate', 'supporting_document'];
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
    if (!synkra_is_uuid($publicId)) throw new BusinessVerificationException('This business application is not available.', 404);
    $query = $db->prepare('SELECT b.*, bt.name AS category FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$publicId, $userId]);
    $business = $query->fetch();
    if (!$business) throw new BusinessVerificationException('This business application is not available.', 404);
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
        throw new BusinessVerificationException('This application is under review or already decided and can no longer be edited.', 409);
    }
    return $business;
}

function business_verification_text(array $input, string $key, string $label, int $max, bool $required): ?string
{
    $value = $input[$key] ?? '';
    if (!is_string($value)) throw new BusinessVerificationException('Enter a valid ' . $label . '.');
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
    if ($value === '') {
        if ($required) throw new BusinessVerificationException('Enter the ' . $label . '.');
        return null;
    }
    if (mb_strlen($value) > $max) throw new BusinessVerificationException('The ' . $label . ' must be ' . $max . ' characters or fewer.');
    return $value;
}

function business_verification_save_information(PDO $db, int $userId, string $publicId, array $input): void
{
    $db->beginTransaction();
    try {
        $business = business_verification_lock_editable($db, $userId, $publicId);
        $legalName = business_verification_text($input, 'legal_name', 'legal name', 190, true);
        $structure = $input['legal_structure'] ?? '';
        if (!is_string($structure) || !in_array($structure, BUSINESS_VERIFICATION_STRUCTURES, true)) throw new BusinessVerificationException('Choose the legal structure.');
        $other = business_verification_text($input, 'legal_structure_other', 'legal structure description', 120, $structure === 'other');
        $registration = business_verification_text($input, 'registration_number', 'registration number', 80, $structure !== 'not_registered_yet');
        $ice = business_verification_text($input, 'ice_identifier', 'ICE identifier', 30, false);
        if ($ice !== null && preg_match('/\A\d{15}\z/D', $ice) !== 1) throw new BusinessVerificationException('The ICE identifier has 15 digits.');
        $email = business_verification_text($input, 'contact_email', 'contact email', 190, false);
        $phone = business_verification_text($input, 'contact_phone', 'contact phone', 30, false);
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new BusinessVerificationException('Enter a valid contact email address.');
        if ($phone !== null && preg_match('/\A[+0-9().\-\s]{4,30}\z/uD', $phone) !== 1) throw new BusinessVerificationException('Enter a valid contact phone number.');
        $db->prepare('UPDATE businesses SET legal_name=?, legal_structure=?, legal_structure_other=?, registration_number=?, ice_identifier=?,
                contact_email=?, contact_phone=?, updated_at=UTC_TIMESTAMP() WHERE id=?')
            ->execute([$legalName, $structure, $structure === 'other' ? $other : null, $registration, $ice,
                $email === null ? null : strtolower($email), $phone, $business['id']]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

/** Range une pièce justificative (PDF, JPEG ou PNG, 5 Mo maximum) sous un nom aléatoire. */
function business_verification_store_document(PDO $db, int $userId, string $publicId, array $input, array $file): void
{
    $type = $input['document_type'] ?? '';
    if (!is_string($type) || !in_array($type, BUSINESS_VERIFICATION_DOCUMENT_TYPES, true)) throw new BusinessVerificationException('Choose the document type.');
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) throw new BusinessVerificationException('The document must be 5 MB or smaller.');
    if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new BusinessVerificationException('Choose a document to upload.');
    }
    $size = (int)filesize($file['tmp_name']);
    if ($size < 1 || $size > BUSINESS_VERIFICATION_MAX_BYTES) throw new BusinessVerificationException('The document must be 5 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!is_string($mime) || !isset(BUSINESS_VERIFICATION_MIME[$mime])) throw new BusinessVerificationException('Upload a PDF, JPEG or PNG document.');
    $original = is_string($file['name'] ?? null) ? $file['name'] : 'document';
    $original = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '_', basename($original)) ?? 'document'), 0, 190) ?: 'document';

    $sha256 = (string)hash_file('sha256', $file['tmp_name']);
    $dir = business_verification_storage_dir();
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        error_log('SYNKRA private document directory is not writable.');
        throw new BusinessVerificationException('Document storage is not available right now.', 503);
    }
    $storage = bin2hex(random_bytes(32)) . '.' . BUSINESS_VERIFICATION_MIME[$mime];
    $target = $dir . '/' . $storage;
    $db->beginTransaction();
    try {
        $business = business_verification_lock_editable($db, $userId, $publicId);
        $count = $db->prepare('SELECT COUNT(*) FROM business_documents WHERE business_id=?');
        $count->execute([$business['id']]);
        if ((int)$count->fetchColumn() >= BUSINESS_VERIFICATION_MAX_DOCUMENTS) throw new BusinessVerificationException('This application already has the maximum number of documents.');
        // Un même fichier envoyé par deux entreprises trahit souvent un dossier copié : on le refuse.
        $same = $db->prepare('SELECT business_id FROM business_documents WHERE sha256=? LIMIT 1');
        $same->execute([$sha256]);
        $owner = $same->fetchColumn();
        if ($owner !== false && (int)$owner === (int)$business['id']) throw new BusinessVerificationException('You already uploaded this exact file.');
        if ($owner !== false) throw new BusinessVerificationException('This exact file was already sent by another business. Upload your own original documents and photos.');
        if (!move_uploaded_file($file['tmp_name'], $target)) throw new BusinessVerificationException('The document could not be stored. Try again.', 503);
        @chmod($target, 0600);
        $db->prepare('INSERT INTO business_documents (public_id, business_id, uploaded_by_user_id, document_type, storage_filename, original_filename, mime_type, file_size, sha256)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([synkra_uuid_v4(), $business['id'], $userId, $type, $storage, $original, $mime, $size, $sha256]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if (is_file($target)) @unlink($target);
        throw $e;
    }
}

/** Liste de contrôle du dossier : [[libellé, complet ?], …]. */
function business_verification_completeness(PDO $db, array $business): array
{
    $documents = $db->prepare("SELECT COUNT(*) FROM business_documents WHERE business_id=? AND document_type IN ('commercial_registration','professional_certificate') AND status<>'rejected'");
    $documents->execute([(int)$business['id']]);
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
    $name = trim((string)$business['display_name']);
    $structure = (string)($business['legal_structure'] ?? '');
    return [
        ['Business name and city', $name !== '' && $name !== 'New business draft' && trim((string)($business['city'] ?? '')) !== ''],
        ['Legal name and structure', trim((string)($business['legal_name'] ?? '')) !== '' && $structure !== ''
            && ($structure !== 'other' || trim((string)($business['legal_structure_other'] ?? '')) !== '')],
        ['Registration number', $structure === 'not_registered_yet' || trim((string)($business['registration_number'] ?? '')) !== ''],
        ['Contact email or phone', trim((string)($business['contact_email'] ?? '')) !== '' || trim((string)($business['contact_phone'] ?? '')) !== ''],
        ['Registration document uploaded', (int)$documents->fetchColumn() > 0],
        ['Real photo of your place, team or vehicles uploaded', (int)$photos->fetchColumn() > 0],
        ['Website design saved', $designSaved],
    ];
}

/** Envoie le dossier pour examen. Renvoie ['business_id' => int]. */
function business_verification_submit(PDO $db, int $userId, string $publicId): array
{
    $db->beginTransaction();
    try {
        $business = business_verification_lock_editable($db, $userId, $publicId);
        if ($business['template_key'] !== 'reservation') throw new BusinessVerificationException('This studio is not open for applications yet.', 409);
        foreach (business_verification_completeness($db, $business) as [$label, $complete]) {
            if (!$complete) throw new BusinessVerificationException('Complete this item before submitting: ' . $label . '.');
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
    if (!in_array($decision, ['approve', 'reject'], true)) throw new BusinessVerificationException('Choose approve or reject.');
    $notes = trim($notes);
    if ($decision === 'reject' && $notes === '') throw new BusinessVerificationException('Explain what the business must correct.');
    if (mb_strlen($notes) > 2000) throw new BusinessVerificationException('Keep the review notes under 2000 characters.');
    $db->beginTransaction();
    try {
        $admin = $db->prepare("SELECT 1 FROM user_roles WHERE user_id=? AND role_code='synkra_admin' AND revoked_at IS NULL LIMIT 1");
        $admin->execute([$adminUserId]);
        if (!$admin->fetchColumn()) throw new BusinessVerificationException('Administrator access is required.', 403);
        $query = $db->prepare("SELECT id, owner_user_id FROM businesses WHERE public_id=? AND verification_status='pending' LIMIT 1 FOR UPDATE");
        $query->execute([strtolower($publicId)]);
        $business = $query->fetch();
        if (!$business) throw new BusinessVerificationException('This application is no longer waiting for review.', 409);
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
