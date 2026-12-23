<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use BusinessVerificationException;
use PDO;
use Throwable;

class AdminController extends Controller
{
    public function index()
    {
        /*
         * SYNKRA Control — examen des demandes de vérification d'entreprise.
         * Réservé au rôle synkra_admin. Pour accorder ce rôle : php artisan synkra:grant-admin email@exemple.com
         */
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Robots-Tag: noindex, nofollow, noarchive');
        response_header('Referrer-Policy: same-origin');
        response_header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        $db = auth_db();
        if (!auth_user_has_role('synkra_admin')) {
            return synkra_render_status_page(403, 'Administrator access required', 'SYNKRA Control is reserved for platform administrators.', [['label' => 'Back to SYNKRA', 'href' => route('platform')]], [], true, 'platform');
        }

        $notice = (string)(session('admin_notice') ?? '');
        session()->forget(['admin_notice']);
        $errors = [];
        if (request()->isMethod('POST')) {
            $publicId = post_text('business_public_id');
            $decision = post_text('decision');
            $notes = post_text('review_notes');
            if (!auth_verify_csrf()) {
                $errors[] = 'Your security token expired. Reload the page and try again.';
            } else {
                try {
                    $result = business_verification_decide($db, (int)$user['id'], $publicId, $decision, $notes);
                    try { synkra_email_application_decided($db, $result['business_id'], $result['outcome']); } catch (Throwable $mailError) { error_log('SYNKRA decision email failed.'); }
                    session()->put('admin_notice', $result['outcome'] === 'approved' ? 'The business was approved and its owner notified.' : 'Changes were requested and the owner notified.');
                    return auth_redirect(route('admin.index'));
                } catch (BusinessVerificationException $e) {
                    $errors[] = $e->getMessage();
                } catch (Throwable $e) {
                    error_log('SYNKRA admin decision failed: ' . $e->getMessage());
                    $errors[] = 'The decision could not be saved. Please retry.';
                }
            }
        }

        $filter = is_string(request()->query('status')) && in_array(request()->query('status'), ['pending', 'approved', 'rejected'], true) ? request()->query('status') : 'pending';
        $query = $db->prepare("SELECT b.id, b.public_id, b.display_name, b.legal_name, b.legal_structure, b.legal_structure_other, b.registration_number, b.ice_identifier,
                b.city, b.country_code, b.contact_email, b.contact_phone, b.verification_status, b.submitted_at, b.review_notes, bt.name AS category,
                u.first_name, u.last_name, u.email AS owner_email
            FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id INNER JOIN users u ON u.id=b.owner_user_id
            WHERE b.verification_status=? ORDER BY COALESCE(b.submitted_at, b.updated_at) ASC LIMIT 100");
        $query->execute([$filter]);
        $applications = $query->fetchAll(PDO::FETCH_ASSOC);
        $documents = [];
        if ($applications) {
            $ids = array_map(static fn(array $a): int => (int)$a['id'], $applications);
            $marks = implode(',', array_fill(0, count($ids), '?'));
            document_check_ensure_schema($db);
            $docs = $db->prepare("SELECT d.business_id, d.public_id, d.document_type, d.original_filename, d.file_size, d.status, c.keywords, c.notes FROM business_documents d LEFT JOIN business_document_checks c ON c.document_id=d.id WHERE d.business_id IN ($marks) ORDER BY d.uploaded_at");
            $docs->execute($ids);
            foreach ($docs->fetchAll(PDO::FETCH_ASSOC) as $doc) $documents[(int)$doc['business_id']][] = $doc;
        }
        $counts = $db->query("SELECT verification_status, COUNT(*) FROM businesses WHERE verification_status IN ('pending','approved','rejected') GROUP BY verification_status")->fetchAll(PDO::FETCH_KEY_PAIR);
        return view('admin.index', compact('applications', 'counts', 'documents', 'errors', 'filter', 'notice'));
    }

    public function document()
    {
        /* SYNKRA Control — téléchargement d'une pièce justificative par un administrateur. */
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        if (!auth_user_has_role('synkra_admin')) return synkra_render_status_page(403, 'Administrator access required', 'This document is reserved for platform administrators.', [['label' => 'Back to SYNKRA', 'href' => route('platform')]]);
        $publicId = request()->query('document') ?? '';
        if (!is_string($publicId) || !synkra_is_uuid(strtolower($publicId))) return synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label' => 'Back to applications', 'href' => route('admin.index')]]);
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Content-Type-Options: nosniff');
        response_header('Referrer-Policy: no-referrer');
        try {
            $query = auth_db()->prepare('SELECT storage_filename, original_filename, mime_type, file_size FROM business_documents WHERE public_id=? LIMIT 1');
            $query->execute([strtolower($publicId)]);
            $document = $query->fetch(PDO::FETCH_ASSOC);
            if (!$document || !in_array($document['mime_type'], ['application/pdf', 'image/jpeg', 'image/png'], true)) throw new BusinessVerificationException('Document unavailable.', 404);
            $path = business_verification_document_path((string)$document['storage_filename']);
            $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$document['original_filename']) ?: 'business-document';
            return response()->download($path, str_replace(['/', '\\'], '_', (string)$document['original_filename']), ['Content-Type' => $document['mime_type']]);
        } catch (Throwable $e) {
            return synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label' => 'Back to applications', 'href' => route('admin.index')]]);
        }
    }
}
