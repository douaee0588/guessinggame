<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DomainException;
use PDO;
use Throwable;

class ProfessionalController extends Controller
{
    public function enrollment()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');

        $errors = [];
        $userId = (int)$user['id'];
        $db = null;

        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
            } else {
                try {
                    if (!auth_rate_allowed('professional-enroll-ip', auth_client_ip(), 8, 60)
                        || !auth_rate_allowed('professional-enroll-user', (string)$userId, 4, 60)) {
                        $errors[] = t('Trop de demandes. Attendez un peu avant de réessayer.');
                    } else {
                        $db = auth_db();
                        $db->beginTransaction();
                        $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                            AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                        $eligible->execute([$userId]);
                        if (!$eligible->fetchColumn()) throw new DomainException(t('Vérifiez votre e-mail et reconnectez-vous avant de vous inscrire.'));

                        $current = $db->prepare('SELECT status FROM professional_enrollments WHERE user_id=? LIMIT 1 FOR UPDATE');
                        $current->execute([$userId]);
                        $status = $current->fetchColumn();
                        if ($status === 'suspended') {
                            throw new DomainException(t('Votre inscription est suspendue. Écrivez à SYNKRA.'));
                        } elseif ($status === 'enrolled') {
                            $db->commit();
                            return auth_redirect(route('professional-workspace'));
                        } elseif ($status === 'withdrawn') {
                            $db->prepare("UPDATE professional_enrollments SET status='enrolled', enrolled_at=UTC_TIMESTAMP(), updated_at=UTC_TIMESTAMP()
                                WHERE user_id=? AND status='withdrawn'")->execute([$userId]);
                        } else {
                            $db->prepare("INSERT INTO professional_enrollments (user_id, status) VALUES (?, 'enrolled')")
                                ->execute([$userId]);
                        }
                        $db->commit();
                        session()->put('professional_enrollment_notice', t('Inscription enregistrée. Vous pouvez créer votre entreprise.'));
                        return auth_redirect(route('professional-workspace'));
                    }
                } catch (DomainException $e) {
                    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    $errors[] = $e->getMessage();
                } catch (Throwable $e) {
                    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA professional enrollment failed: ' . $e->getMessage());
                    $errors[] = t('L’inscription est momentanément indisponible. Réessayez plus tard.');
                }
            }
        }

        try {
            $db = $db instanceof PDO ? $db : auth_db();
            $enrollmentStatus = auth_professional_enrollment_status($db, $userId);
            $isOwner = in_array('business_owner', auth_active_roles_for_user_id($db, $userId), true);
        } catch (Throwable $e) {
            error_log('SYNKRA enrollment status lookup failed: ' . $e->getMessage());
            response_status(503);
            return response(t('L’espace pro est momentanément indisponible. Réessayez dans un instant.'));
        }
        $isOwner ??= null;
        $enrollmentStatus ??= null;
        return $this->proPage('professional.professional-enrollment', compact('enrollmentStatus', 'errors', 'isOwner'), 'Devenez professionnel sur SYNKRA.', '', [], [], [
            'area' => $isOwner ? 'pro' : 'client', 'icon' => 'building', 'photo' => 'assets/platform/photos/commercante-poterie.webp',
            'subtitle' => 'Votre compte SYNKRA actuel suffit pour ouvrir votre espace pro.', 'back' => ['Retour à SYNKRA', route('platform')],
        ]);
    }

    public function workspace()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');

        $userId = (int)$user['id'];
        try {
            $db = auth_db();
            if (!auth_user_can_access_professional($db, $userId)) return auth_redirect(route('professional-enrollment'));
            $roles = auth_active_roles_for_user_id($db, $userId);
            $isOwner = in_array('business_owner', $roles, true);
            $query = $db->prepare('SELECT b.id,b.public_id,b.display_name,b.description,b.legal_name,b.country_code,b.contact_email,b.contact_phone,b.time_zone,
                    b.verification_status,b.operational_status,b.city,b.review_notes,b.template_key,bt.name AS category,bt.type_key,bt.is_active AS category_active,
                    ps.published_at,ps.published_settings_json,ss.settings_json,
                    (SELECT COUNT(*) FROM resources r WHERE r.business_id=b.id) AS resource_count,
                    (SELECT COUNT(*) FROM reservations rsv WHERE rsv.business_id=b.id) AS reservation_count,
                    (SELECT COUNT(*) FROM business_documents d WHERE d.business_id=b.id) AS document_count,
                    (SELECT COUNT(*) FROM business_application_reviews ar WHERE ar.business_id=b.id) AS review_count
                FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id
                LEFT JOIN business_published_sites ps ON ps.business_id=b.id
                LEFT JOIN business_site_settings ss ON ss.business_id=b.id
                WHERE b.owner_user_id=? ORDER BY b.updated_at DESC,b.id DESC');
            $query->execute([$userId]);
            $allBusinesses = $query->fetchAll(PDO::FETCH_ASSOC);
            $drafts = array_values(array_filter($allBusinesses, static fn(array $b): bool => $b['verification_status'] === 'draft'));
            $businesses = array_values(array_filter($allBusinesses, static fn(array $b): bool => $b['verification_status'] !== 'draft'));
            $readinessByBusiness = [];
            $overviews = [];
            if ($drafts) document_check_ensure_schema($db);
            $progress = [];
            foreach ($drafts as $draft) {
                $full = business_verification_business_id($db, $userId, (string)$draft['public_id']);
                $checks = business_verification_completeness($db, $full);
                $progress[(int)$draft['id']] = ['details' => business_details_complete($full), 'documents' => business_verification_documents_complete($db, $full),
                    'done' => count(array_filter($checks, static fn(array $c): bool => $c[1])), 'total' => count($checks)];
            }
            if ($isOwner) {
                foreach ($businesses as $business) if ($business['verification_status'] === 'approved') $overviews[(int)$business['id']] = pro_overview($db, $business);
                foreach ($businesses as $business) {
                    $source = empty($business['published_at']) ? 'saved' : 'published';
                    $readinessByBusiness[(int)$business['id']] = business_operational_readiness($db, $business, $source);
                }
            }
        } catch (Throwable $e) {
            error_log('SYNKRA professional workspace load failed: ' . $e->getMessage());
            response_status(503);
            return response(te('L’espace professionnel est momentanément indisponible. Réessayez dans un instant.'));
        }
        $assistantContext = $isOwner ? 'owner' : 'platform';
        $assistantBusinessOptions = $isOwner ? $allBusinesses : [];
        $assistantBusinessPublicId = '';
        $assistantBusinessName = '';
        if ($isOwner && count($assistantBusinessOptions) === 1) $assistantBusinessPublicId = (string)$assistantBusinessOptions[0]['public_id'];
        $requestedAssistantBusiness = is_string(request()->query('business')) ? strtolower(trim(request()->query('business'))) : '';
        foreach ($assistantBusinessOptions as $assistantBusinessOption) {
            if ($requestedAssistantBusiness !== '' && hash_equals((string)$assistantBusinessOption['public_id'], $requestedAssistantBusiness)) {
                $assistantBusinessPublicId = (string)$assistantBusinessOption['public_id'];
                $assistantBusinessName = (string)$assistantBusinessOption['display_name'];
            }
        }
        if ($assistantBusinessPublicId !== '' && $assistantBusinessName === '') foreach ($assistantBusinessOptions as $assistantBusinessOption) if (hash_equals((string)$assistantBusinessOption['public_id'], $assistantBusinessPublicId)) $assistantBusinessName = (string)$assistantBusinessOption['display_name'];
        $assistantAccent = '#ee9f72';
        $assistantCsrf = auth_csrf_token();
        $notice = (string)(session('professional_enrollment_notice') ?? '');
        session()->forget(['professional_enrollment_notice']);
        $publicationError = (string)(session('professional_publication_error') ?? '');
        session()->forget(['professional_publication_error']);
        $lifecycleNotice = (string)(session('business_lifecycle_notice') ?? ''); session()->forget(['business_lifecycle_notice']);
        $lifecycleError = (string)(session('business_lifecycle_error') ?? ''); session()->forget(['business_lifecycle_error']);
        $statusLabel = static fn(string $value): string => ['draft'=>'Brouillon','pending'=>'En vérification','approved'=>'Approuvée','rejected'=>'À corriger','suspended'=>'Suspendue','active'=>'Active','inactive'=>'Hors ligne','archived'=>'Archivée'][$value] ?? ucfirst(str_replace('_', ' ', $value));
        $lifecycleForm = static function (array $business, string $action, string $label, string $csrf): string {
            return '<form method="post" action="' . route('business.lifecycle') . '" class="workspace-lifecycle-form" data-lifecycle-action="' . auth_h($action) . '" data-business-name="' . auth_h((string)$business['display_name']) . '">'
                . '<input type="hidden" name="_token" value="' . auth_h($csrf) . '"><input type="hidden" name="business_public_id" value="' . auth_h((string)$business['public_id']) . '">'
                . '<input type="hidden" name="action" value="' . auth_h($action) . '"><input type="hidden" name="confirm_business_name" value="">'
                . '<button type="submit" class="card-action lifecycle-action">' . te($label) . '</button></form>';
        };
        $hasUnpublishedDesign = static function (array $business): bool {
            if (empty($business['published_at'])) return false;
            if (!is_string($business['published_settings_json'] ?? null) || !is_string($business['settings_json'] ?? null)) return true;
            try {
                $published = business_site_settings_from_json_strict($business['published_settings_json'], (string)$business['display_name']);
                $editable = business_site_settings_from_json_strict($business['settings_json'], (string)$business['display_name']);
                return !hash_equals(business_site_settings_hash($published, (string)$business['display_name']), business_site_settings_hash($editable, (string)$business['display_name']));
            } catch (Throwable $e) {
                return true;
            }
        };
        $total = pro_overview_total($overviews);
        $reviewed = array_filter($overviews, static fn(array $o): bool => $o['rating'] !== null);
        $reviewCount = array_sum(array_column($reviewed, 'reviews'));
        $rating = $reviewCount > 0 ? array_sum(array_map(static fn(array $o): float => $o['rating'] * $o['reviews'], $reviewed)) / $reviewCount : null;
        $hasBusiness = $drafts !== [] || $businesses !== [];
        $drafts ??= null;
        $businesses ??= null;
        $overviews ??= null;
        $progress ??= null;
        $isOwner ??= null;
        $readinessByBusiness ??= null;
        return $this->proPage('professional.professional-workspace', compact('assistantAccent', 'assistantBusinessName', 'assistantBusinessOptions', 'assistantBusinessPublicId', 'assistantContext', 'assistantCsrf', 'businesses', 'drafts', 'hasBusiness', 'hasUnpublishedDesign', 'isOwner', 'lifecycleError', 'lifecycleForm',
                    'lifecycleNotice', 'notice', 'overviews', 'progress', 'publicationError', 'rating', 'readinessByBusiness',
                    'reviewCount', 'statusLabel', 'total', 'user'), sprintf(t('Bienvenue, %s.'), trim((string)$user['first_name'])), '', [], [], [
            'icon' => 'home', 'no_assistant' => true, 'photo' => 'assets/platform/photos/commercante-poterie.webp',
            'subtitle' => $total['pending'] > 0 ? 'Des clients attendent votre réponse.' : ($hasBusiness ? 'Voici votre activité du moment.' : 'Créez votre entreprise, ajoutez vos documents, préparez votre page : tout se fait ici.'),
            'actions' => '<a class="module-button" href="' . auth_h(route('business.onboarding')) . '">' . te($hasBusiness ? 'Créer une autre entreprise' : 'Créer une entreprise') . '</a>',
        ]);
    }
}
