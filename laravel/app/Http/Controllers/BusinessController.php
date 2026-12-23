<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use BusinessLifecycleException;
use BusinessMediaException;
use BusinessPublicationException;
use BusinessVerificationException;
use DomainException;
use JsonException;
use PDO;
use PDOException;
use ProfessionalManagementException;
use ReservationEngineException;
use RuntimeException;
use Throwable;

class BusinessController extends Controller
{
    public function analytics()
    {
        /*
         * SYNKRA — Raccourci vers le tableau de bord statistiques (module 36).
         * Conserve uniquement un identifiant d'entreprise valide et une période connue.
         */
        $query = [];
        $business = request()->query('business') ?? '';
        if (is_string($business) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $business) === 1) {
            $query['business'] = strtolower($business);
        }
        $period = request()->query('period') ?? '';
        if (is_string($period) && in_array($period, ['30d', '90d', '12m'], true)) $query['period'] = $period;
        return redirect(route('analytics.dashboard') . ($query ? '?' . http_build_query($query) : ''), 302);
    }

    public function customerEnroll()
    {
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Content-Type-Options: nosniff');

        $businessPublicId = is_string(request()->post('business_public_id') ?? request()->query('business'))
            ? strtolower(trim((string)(request()->post('business_public_id') ?? request()->query('business')))) : '';
        if (!business_publication_valid_id($businessPublicId)) {
            return synkra_render_status_page(404, 'Business unavailable', 'This business website is not available.', [['label'=>'Return to SYNKRA','href'=>route('platform')]]);
        }

        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?business=' . rawurlencode($businessPublicId));
        if (!auth_user_has_role('client')) {
            return synkra_render_status_page(403, 'Customer access unavailable', 'This account is not enabled for customer reservations. Business-owner and administrator access remain separate.', [['label'=>'Return to business website','href'=>route('site') . '?business=' . rawurlencode($businessPublicId)]]);
        }

        $db = auth_db();
        $business = business_customer_lookup($db, $businessPublicId, false);
        if (!$business) return synkra_render_status_page(404, 'Business unavailable', 'This business website is not available.', [['label'=>'Return to SYNKRA','href'=>route('platform')]]);
        if (business_customer_is_active_member($db, (int)$user['id'], (int)$business['id'])) {
            return auth_redirect(route('reservations') . '?business=' . rawurlencode($businessPublicId));
        }

        $membershipStatus = business_customer_status($db, (int)$user['id'], (int)$business['id']);
        $errors = [];
        $notice = '';
        if (request()->isMethod('POST')) {
            if (!hash_equals($businessPublicId, strtolower(trim(post_text('business_public_id'))))) {
                $errors[] = 'The business context changed. Reload this page and try again.';
            } elseif (!auth_verify_csrf()) {
                $errors[] = 'Your security token expired. Reload the page and try again.';
            } elseif ($membershipStatus === 'suspended') {
                $errors[] = 'Your membership is not active. Contact this business for assistance.';
            } elseif (!auth_rate_allowed('business-customer-enroll', (string)$user['id'] . ':' . (string)$business['id'], 8, 60)) {
                $errors[] = 'Too many enrollment attempts. Wait a moment before trying again.';
            } else {
                try {
                    $db->beginTransaction();
                    business_customer_enroll($db, (int)$user['id'], (int)$business['id']);
                    $db->commit();
                    session()->put('business_customer_notice', 'You are now registered with ' . (string)$business['display_name'] . '.');
                    return auth_redirect(route('reservations') . '?business=' . rawurlencode($businessPublicId));
                } catch (DomainException $error) {
                    if ($db->inTransaction()) $db->rollBack();
                    $errors[] = $error->getMessage();
                } catch (Throwable $error) {
                    if ($db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA business customer enrollment failed.');
                    $errors[] = 'Enrollment could not be completed. Please try again.';
                }
            }
        }

        $settings = [];
        if (!empty($business['published_settings_json'])) {
            try {
                $settings = business_site_normalize_settings(json_decode((string)$business['published_settings_json'], true, 32, JSON_THROW_ON_ERROR), (string)$business['display_name']);
            } catch (Throwable $error) {
                $settings = [];
            }
        }
        $canJoin = business_customer_lookup($db, $businessPublicId, true) !== null;
        $accent = $settings['palette']['accent'] ?? '#8c72c6';
        $background = $settings['palette']['background'] ?? '#f8f5ef';
        $textColor = $settings['palette']['text'] ?? '#29231f';
        $businessUrl = route('site') . '?business=' . rawurlencode($businessPublicId);
        return view('business.business-customer-enroll', compact('accent', 'background', 'business', 'businessPublicId', 'businessUrl', 'canJoin', 'errors',
            'membershipStatus', 'textColor', 'user'));
    }

    public function customization()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        $publicId = request()->query('business') ?? '';
        if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { return synkra_render_status_page(404, t('Studio indisponible'), t('Cette page n’est pas disponible.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]]); }
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('Pragma: no-cache');
        response_header('X-Robots-Tag: noindex, nofollow, noarchive');
        try {
            $db = auth_db();
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            $settingsRecord = business_site_locked_settings($db, $business);
            $settings = $settingsRecord['settings'];
            $hasSavedSettings = $settingsRecord['exists'];
            $isPublishedSite = $business['verification_status'] === 'approved';
            $isOnline = $isPublishedSite && $business['operational_status'] === 'active';
            $publishedSettings = null;
            $publishedHash = '';
            if ($isPublishedSite) {
                $publication = business_site_locked_publication($db, $business);
                $publishedSettings = $publication['settings'];
                $publishedHash = business_site_settings_hash($publishedSettings, (string)$business['display_name']);
            }
            $settingsHash = business_site_settings_hash($settings, (string)$business['display_name']);
            $defaults = business_site_default_settings_for_template((string)$business['display_name'], (string)($business['description'] ?? ''), (string)$business['template_key'], (string)$business['type_key']);
            $csrf = auth_csrf_token();
            $db->commit();
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            if ($e instanceof BusinessPublicationException && $e->httpStatus === 404) { return synkra_render_status_page(404, t('Studio indisponible'), t('Ce compte ne peut pas modifier cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]]); }
            if ($e instanceof BusinessPublicationException && $e->httpStatus === 403) { return synkra_render_status_page(403, t('Compte professionnel nécessaire'), t('Un compte professionnel actif et vérifié est nécessaire.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]], [], true, 'platform'); }
            error_log('SYNKRA website studio initialization failed: ' . $e->getMessage());
            response_status(503);
            return synkra_render_status_page(503, t('Studio indisponible'), t('Le studio est momentanément indisponible. Réessayez.'), [['label'=>t('Réessayer'),'href'=>route('professional-workspace')],['label'=>t('Ouvrir SYNKRA'),'href'=>route('platform')]]);
        }
        // La page se prépare après les documents légaux : sans eux, l'entreprise n'est pas créée.
        if (business_verification_is_editable_status((string)$business['verification_status'])) {
            try {
                document_check_ensure_schema($db);
                $documentsReady = business_verification_documents_complete($db, $business);
            } catch (Throwable $e) {
                error_log('SYNKRA studio document check failed: ' . $e->getMessage());
                $documentsReady = false;
            }
            if (!$documentsReady) {
                session()->put('business_verification_notice', 'Terminez d’abord vos documents légaux : votre page s’ouvre juste après.');
                return auth_redirect(route('business.verification') . '?business=' . rawurlencode(strtolower($publicId)) . '#documents');
            }
        }
        $businessName = (string)$business['display_name'];
        $trade = pro_trade((string)$business['type_key']);
        $ownCover = business_media_cover((string)$business['public_id']);
        $businessLabel = $businessName === 'New business draft' ? t('Entreprise sans nom') : $businessName;
        $business ??= null;
        $csrf ??= null;
        $hasSavedSettings ??= null;
        $isOnline ??= null;
        $isPublishedSite ??= null;
        $settingsHash ??= null;
        $publishedHash ??= null;
        $settings ??= null;
        $defaults ??= null;
        $publishedSettings ??= null;
        return view('business.business-customization', compact('business', 'businessLabel', 'csrf', 'defaults', 'hasSavedSettings', 'isOnline', 'isPublishedSite',
                    'ownCover', 'publishedHash', 'publishedSettings', 'settings', 'settingsHash', 'trade'));
    }

    public function dashboard()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        if (!auth_user_has_role('business_owner')) {
            return synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à la gestion des réservations.'), [
                ['label' => t('Ouvrir l’espace pro'), 'href' => route('professional-workspace')],
            ], [], true, 'platform');
        }

        $notice = (string)(session('owner_reservation_notice') ?? '');
        session()->forget(['owner_reservation_notice']);
        $errors = [];
        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
            } elseif (!is_string(request()->post('reservation_action')) || request()->post('reservation_action') !== 'decide') {
                $errors[] = t('Cette action n’est pas disponible.');
            } elseif (!is_string(request()->post('confirm_decision')) || request()->post('confirm_decision') !== '1') {
                $errors[] = t('Cochez la case pour confirmer votre décision.');
            } else {
                $db = null;
                try {
                    $db = auth_db();
                    $db->beginTransaction();
                    $result = reservation_decide_for_owner_in_transaction(
                        $db,
                        (int)$user['id'],
                        post_text('reservation_public_id'),
                        post_text('decision')
                    );
                    $decidedReservationPublicId = post_text('reservation_public_id');
                    $db->commit();
                    if (in_array($result['outcome'], ['confirmed', 'refused'], true)) synkra_email_after_commit($db, 'reservation_decision', static fn():int=>synkra_email_reservation_notice($db, $decidedReservationPublicId, (string)$result['outcome']));
                    session()->put('owner_reservation_notice', match ($result['outcome']) {
                        'confirmed' => t('Réservation confirmée. Le client est prévenu.'),
                        'refused' => t('Réservation refusée. Le créneau est de nouveau libre.'),
                        'expired' => t('Cette demande a expiré avant votre réponse.'),
                        default => t('La réservation est à jour.'),
                    });
                    return auth_redirect(route('business.dashboard'));
                } catch (ReservationEngineException $error) {
                    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    $errors[] = $error->getMessage();
                } catch (PDOException $error) {
                    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA owner reservation decision database operation failed.');
                    $errors[] = t('Votre décision n’a pas pu être enregistrée. Réessayez.');
                } catch (Throwable $error) {
                    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA owner reservation decision failed.');
                    $errors[] = t('Votre décision n’a pas pu être enregistrée. Réessayez.');
                }
            }
        }

        $statusInput = request()->query('status') ?? 'all';
        $businessInput = request()->query('business') ?? 'all';
        $statusFilter = strtolower(trim(is_string($statusInput) ? $statusInput : 'all'));
        $allowedStatuses = ['all', 'pending', 'confirmed', 'refused', 'cancelled', 'expired'];
        if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';
        $pageInput = request()->query('page') ?? 1;
        $pageNumber = (is_string($pageInput) || is_int($pageInput))
            ? (filter_var($pageInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1)
            : 1;
        $perPage = 15;
        $businesses = [];
        $businessByPublicId = [];
        $businessStats = [];
        $financeByBusiness = [];
        $reservations = [];
        $filteredCount = 0;
        $summary = ['total' => 0, 'pending' => 0, 'confirmed' => 0, 'cancelled' => 0, 'refused' => 0, 'expired' => 0];
        $loadError = false;
        $databaseNowUtc = '';
        try {
            $db = auth_db();
            $databaseNowUtc = (string)$db->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
            $businessQuery = $db->prepare("SELECT b.id, b.public_id, b.display_name, b.verification_status, b.operational_status,
                    b.time_zone, bt.type_key, bt.name AS category,
                    (SELECT COUNT(*) FROM resources rs WHERE rs.business_id=b.id) AS resource_count,
                    (SELECT COUNT(*) FROM reservations r WHERE r.business_id=b.id) AS total_reservations,
                    (SELECT COUNT(*) FROM reservations r WHERE r.business_id=b.id AND r.status='pending'
                        AND r.hold_expires_at>UTC_TIMESTAMP() AND r.starts_at>UTC_TIMESTAMP()) AS pending_reservations,
                    (SELECT COUNT(*) FROM reservations r WHERE r.business_id=b.id AND r.status='confirmed') AS confirmed_reservations,
                    (SELECT COUNT(*) FROM reservations r WHERE r.business_id=b.id AND r.status='cancelled'
                        AND (r.cancellation_reason IS NULL OR r.cancellation_reason<>'hold_expired')) AS cancelled_reservations,
                    (SELECT COUNT(*) FROM reservations r WHERE r.business_id=b.id AND r.status='refused') AS refused_reservations,
                    (SELECT COUNT(*) FROM reservations r WHERE r.business_id=b.id AND
                        ((r.status='pending' AND (r.hold_expires_at<=UTC_TIMESTAMP() OR r.starts_at<=UTC_TIMESTAMP()))
                        OR (r.status='cancelled' AND r.cancellation_reason='hold_expired'))) AS expired_reservations
                FROM businesses b
                INNER JOIN business_types bt ON bt.id=b.business_type_id
                WHERE b.owner_user_id=? ORDER BY b.display_name, b.id");
            $businessQuery->execute([(int)$user['id']]);
            $businesses = $businessQuery->fetchAll();
            foreach ($businesses as $business) {
                $businessByPublicId[(string)$business['public_id']] = $business;
                foreach (['total_reservations' => 'total', 'pending_reservations' => 'pending', 'confirmed_reservations' => 'confirmed', 'cancelled_reservations' => 'cancelled', 'refused_reservations' => 'refused', 'expired_reservations' => 'expired'] as $field => $key) {
                    $summary[$key] += (int)$business[$field];
                }
            }

            if ($businesses) {
                $financeQuery = $db->prepare("SELECT b.id AS business_id, rs.currency,
                        COALESCE(SUM(CASE WHEN r.status='confirmed' THEN r.total_price ELSE 0 END),0) AS confirmed_value,
                        COALESCE(SUM(CASE WHEN r.status='pending' AND r.hold_expires_at>UTC_TIMESTAMP()
                            AND r.starts_at>UTC_TIMESTAMP() THEN r.total_price ELSE 0 END),0) AS pending_value
                    FROM businesses b
                    INNER JOIN resources rs ON rs.business_id=b.id
                    LEFT JOIN reservations r ON r.business_id=b.id AND r.resource_id=rs.id
                    WHERE b.owner_user_id=?
                    GROUP BY b.id, rs.currency ORDER BY b.id, rs.currency");
                $financeQuery->execute([(int)$user['id']]);
                foreach ($financeQuery->fetchAll() as $amounts) $financeByBusiness[(int)$amounts['business_id']][] = $amounts;
            }

            $selectedBusinessId = null;
            if (is_string($businessInput) && $businessInput !== 'all' && isset($businessByPublicId[$businessInput])) {
                if ($tradePage = professional_redirect_to_trade($businessByPublicId[$businessInput], 'manage')) return $tradePage;
                $selectedBusinessId = (int)$businessByPublicId[$businessInput]['id'];
            }
            $where = ['b.owner_user_id = ?'];
            $parameters = [(int)$user['id']];
            if ($selectedBusinessId !== null) {
                $where[] = 'r.business_id = ?';
                $parameters[] = $selectedBusinessId;
            } else {
                $businessInput = 'all';
            }
            switch ($statusFilter) {
                case 'pending':
                    $where[] = "r.status='pending' AND r.hold_expires_at>UTC_TIMESTAMP() AND r.starts_at>UTC_TIMESTAMP()";
                    break;
                case 'confirmed':
                    $where[] = "r.status='confirmed'";
                    break;
                case 'refused':
                    $where[] = "r.status='refused'";
                    break;
                case 'cancelled':
                    $where[] = "r.status='cancelled' AND (r.cancellation_reason IS NULL OR r.cancellation_reason<>'hold_expired')";
                    break;
                case 'expired':
                    $where[] = "((r.status='pending' AND (r.hold_expires_at<=UTC_TIMESTAMP() OR r.starts_at<=UTC_TIMESTAMP())) OR (r.status='cancelled' AND r.cancellation_reason='hold_expired'))";
                    break;
            }
            $whereSql = implode(' AND ', $where);
            $countQuery = $db->prepare("SELECT COUNT(*) FROM reservations r INNER JOIN businesses b ON b.id=r.business_id WHERE {$whereSql}");
            $countQuery->execute($parameters);
            $filteredCount = (int)$countQuery->fetchColumn();
            $totalPages = max(1, (int)ceil($filteredCount / $perPage));
            if ($pageNumber > $totalPages) $pageNumber = $totalPages;
            $offset = ($pageNumber - 1) * $perPage;
            $listQuery = $db->prepare("SELECT r.public_id, r.status, r.cancellation_reason, r.starts_at, r.ends_at,
                    r.local_start_date, r.local_end_date, r.time_zone_snapshot, r.duration_units, r.pricing_unit,
                    r.guest_count, r.unit_price_snapshot, r.total_price, r.currency, r.hold_expires_at,
                    UNIX_TIMESTAMP(r.created_at) AS created_epoch,
                    CASE WHEN r.status='cancelled' AND r.cancellation_reason='hold_expired' THEN 'expired'
                         WHEN r.status='pending' AND (r.hold_expires_at<=UTC_TIMESTAMP() OR r.starts_at<=UTC_TIMESTAMP()) THEN 'expired'
                         ELSE r.status END AS display_status,
                    CASE WHEN u.status='deleted' OR u.deleted_at IS NOT NULL THEN 'Former member'
                         ELSE COALESCE(NULLIF(TRIM(CONCAT_WS(' ',u.first_name,u.last_name)),''),'Member') END AS customer_name,
                    rs.name AS resource_name, rs.cover_image_path, rs.city, b.display_name AS business_name
                FROM reservations r
                INNER JOIN businesses b ON b.id=r.business_id
                INNER JOIN resources rs ON rs.id=r.resource_id AND rs.business_id=r.business_id
                INNER JOIN users u ON u.id=r.client_user_id
                WHERE {$whereSql}
                ORDER BY (r.starts_at>UTC_TIMESTAMP()) DESC,
                    CASE WHEN r.starts_at>UTC_TIMESTAMP() THEN r.starts_at END ASC,
                    CASE WHEN r.starts_at<=UTC_TIMESTAMP() THEN r.starts_at END DESC,
                    r.created_at DESC
                LIMIT {$perPage} OFFSET ?");
            $listQuery->execute(array_merge($parameters, [$offset]));
            $reservations = $listQuery->fetchAll();
        } catch (Throwable $error) {
            error_log('SYNKRA professional dashboard could not be loaded.');
            $loadError = true;
            response_status(503);
        }

        $totalPages = max(1, (int)ceil($filteredCount / $perPage));
        $filterQuery = ['status' => $statusFilter, 'business' => is_string($businessInput) ? $businessInput : 'all'];
        $businessSelector = is_string($businessInput) ? $businessInput : 'all';
        $businessNavigationQuery = $businessSelector !== 'all' ? '?business=' . rawurlencode($businessSelector) : '';
        return view('business.business-dashboard', compact('businessNavigationQuery', 'businessSelector', 'businesses', 'databaseNowUtc', 'errors', 'filterQuery',
            'financeByBusiness', 'loadError', 'notice', 'pageNumber', 'reservations', 'statusFilter', 'summary',
            'totalPages', 'user'));
    }

    public function discardChanges()
    {
        response_header('Content-Type: application/json; charset=utf-8');
        response_header('Cache-Control: no-store, private');
        response_header('X-Content-Type-Options: nosniff');

        if (!request()->isMethod('POST')) { response_header('Allow: POST'); return business_discard_changes_reply(405, ['ok' => false, 'message' => 'Use Discard unpublished changes in the website studio.']); }
        $user = auth_user();
        if (!$user) return business_discard_changes_reply(401, ['ok' => false, 'message' => t('Reconnectez-vous avant d’enregistrer.')]);
        if (!auth_verify_csrf()) return business_discard_changes_reply(403, ['ok' => false, 'message' => t('Votre session a expiré. Rechargez la page et réessayez.')]);
        $publicId = request()->post('business') ?? '';
        if (!is_string($publicId) || !business_publication_valid_id($publicId)) return business_discard_changes_reply(422, ['ok' => false, 'message' => t('Choisissez une de vos entreprises.')]);

        try {
            $db = auth_db();
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            if ($business['verification_status'] !== 'approved' || !in_array($business['operational_status'], ['active','inactive'], true)) throw new BusinessPublicationException(t('Votre entreprise doit être approuvée par SYNKRA avant la publication.'), 409);
            $current = business_site_locked_settings($db, $business);
            if (!$current['exists']) throw new BusinessPublicationException(t('Ouvrez le studio et enregistrez votre design.'), 409);
            $published = business_site_locked_publication($db, $business);
            if (!$published['exists']) throw new BusinessPublicationException(t('Publiez d’abord votre page depuis l’espace pro.'), 409);
            $expectedSettings = business_site_require_expected_hash(request()->post('expected_settings_hash'));
            $expectedPublished = business_site_require_expected_hash(request()->post('expected_published_hash'));
            $settingsHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
            $publishedHash = business_site_settings_hash($published['settings'], (string)$business['display_name']);
            if (hash_equals($settingsHash, $publishedHash)) {
                $db->commit();
                return business_discard_changes_reply(200, ['ok' => true, 'settings' => $published['settings'], 'settings_hash' => $publishedHash, 'published_hash' => $publishedHash, 'message' => t('Ce design est déjà en ligne.')]);
            }
            if (!hash_equals($settingsHash, $expectedSettings) || !hash_equals($publishedHash, $expectedPublished)) {
                throw new BusinessPublicationException(t('Cette page a été modifiée ailleurs. Rechargez le studio.'), 409);
            }
            $json = business_site_canonical_settings($published['settings'], (string)$business['display_name']);
            $save = $db->prepare('UPDATE business_site_settings SET settings_json=?,schema_version=1 WHERE business_id=?');
            $save->execute([$json, (int)$business['id']]);
            $db->commit();
            return business_discard_changes_reply(200, ['ok' => true, 'settings' => $published['settings'], 'settings_hash' => hash('sha256', $json), 'published_hash' => hash('sha256', $json), 'message' => t('Modifications annulées.')]);
        } catch (BusinessPublicationException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_discard_changes_reply($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA unpublished website changes could not be discarded.');
            return business_discard_changes_reply(503, ['ok' => false, 'message' => t('Vos modifications n’ont pas pu être annulées. Réessayez.')]);
        }
    }

    public function document()
    {
        $user = auth_user();
        if (!$user) { return synkra_render_status_page(401, 'Sign in required', 'Sign in with an authorized professional account to access this document.', [['label'=>'Sign in','href'=>route('login') . '?theme=platform&next=platform']]); }
        $publicId = request()->query('document') ?? '';
        if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { return synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label'=>'Open professional workspace','href'=>route('professional-workspace')]]); }
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('Pragma: no-cache');
        response_header('X-Content-Type-Options: nosniff');
        response_header('Referrer-Policy: no-referrer');
        try {
            $db = auth_db();
            $userId = (int)$user['id'];
            if (!auth_user_can_access_professional($db, $userId)) { return synkra_render_status_page(403, 'Professional access required', 'This account cannot access that document.', [['label'=>'Open professional workspace','href'=>route('professional-workspace')]], [], true, 'platform'); }
            $query = $db->prepare('SELECT d.storage_filename,d.original_filename,d.mime_type,d.file_size
                FROM business_documents d INNER JOIN businesses b ON b.id=d.business_id
                WHERE d.public_id=? AND b.owner_user_id=? LIMIT 1');
            $query->execute([strtolower($publicId), $userId]);
            $document = $query->fetch(PDO::FETCH_ASSOC);
            if (!$document) { return synkra_render_status_page(404, 'Document unavailable', 'This document is not available to this account.', [['label'=>'Open professional workspace','href'=>route('professional-workspace')]]); }
            $path = business_verification_document_path((string)$document['storage_filename']);
            $mime = (string)$document['mime_type'];
            if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)
                || filesize($path) !== (int)$document['file_size']) { return synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label'=>'Open professional workspace','href'=>route('professional-workspace')]]); }
            $original = preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$document['original_filename']) ?? 'business-document';
            $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $original) ?? 'business-document';
            if ($fallback === '' || $fallback === '.' || $fallback === '..') $fallback = 'business-document';
            return response()->download($path, str_replace(['/', '\\', '%'], '_', $original), ['Content-Type' => $mime]);
        } catch (BusinessVerificationException $e) {
            $code = in_array($e->httpStatus, [403,404,422,503], true) ? $e->httpStatus : 404;
            return synkra_render_status_page($code, $code === 503 ? 'Document service unavailable' : 'Document unavailable', 'This document is not available to this account.', [['label'=>'Open professional workspace','href'=>route('professional-workspace')]]);
        } catch (Throwable $e) {
            error_log('SYNKRA private document access failed.');
            return synkra_render_status_page(503, 'Document service unavailable', 'This document is temporarily unavailable. Please try again later.', [['label'=>'Open professional workspace','href'=>route('professional-workspace')]]);
        }
    }

    public function lifecycle()
    {
        $user = auth_user();
        if (!$user) { return auth_redirect(route('login') . '?theme=platform&next=professional-workspace'); }
        if (!request()->isMethod('POST')) { response_header('Allow: POST'); response_status(405); return response('Use the business action in your professional workspace.'); }
        if (!auth_verify_csrf()) { session()->put('business_lifecycle_error', 'Votre session a expiré. Rechargez la page et réessayez.'); return redirect(route('professional-workspace'), 303); }
        $publicId = request()->post('business_public_id') ?? '';
        $action = request()->post('action') ?? '';
        $typedName = request()->post('confirm_business_name') ?? '';
        if (!is_string($publicId) || !is_string($action) || !is_string($typedName)) {
            session()->put('business_lifecycle_error', 'Cette action n’est pas disponible.');
            return redirect(route('professional-workspace'), 303);
        }
        try {
            $db = auth_db();
            $db->beginTransaction();
            $result = business_lifecycle_apply($db, (int)$user['id'], $publicId, $action, $typedName);
            $db->commit();
            session()->put($result['blocked'] ? 'business_lifecycle_error' : 'business_lifecycle_notice', $result['message']);
        } catch (BusinessLifecycleException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            session()->put('business_lifecycle_error', $e->getMessage());
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA business lifecycle action failed.');
            session()->put('business_lifecycle_error', 'Cette action n’a pas pu être terminée. Réessayez.');
        }
        return redirect(route('professional-workspace'), 303);
    }

    public function onboarding()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        $userId = (int)$user['id'];

        try {
            $db = auth_db();
            if (!auth_user_can_access_professional($db, $userId)) return auth_redirect(route('professional-enrollment'));
            $categoryRows = $db->query("SELECT id,type_key,name FROM business_types WHERE is_active=1 ORDER BY sort_order,name,id")->fetchAll(PDO::FETCH_ASSOC);
            if (!$categoryRows) throw new RuntimeException('No active business categories are configured.');
        } catch (Throwable $e) {
            error_log('SYNKRA onboarding initialization failed: ' . $e->getMessage());
            response_status(503);
            return response(t('La création d’entreprise est indisponible pour le moment. Réessayez dans un instant.'));
        }
        $categories = [];
        foreach ($categoryRows as $row) $categories[(int)$row['id']] = $row;
        $draftPublicIdInput = request()->query('draft') ?? request()->post('draft') ?? '';
        $draftPublicId = is_string($draftPublicIdInput) ? trim($draftPublicIdInput) : '';
        if ($draftPublicId !== '' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $draftPublicId) === 1) {
            $draftPublicId = strtolower($draftPublicId);
        }
        $draft = $draftPublicId !== '' ? business_onboarding_fetch_draft($db, $userId, $draftPublicId) : null;
        $isDraftEditable = $draft !== null && in_array($draft['verification_status'], ['draft', 'rejected'], true) && $draft['operational_status'] === 'inactive';
        if ($draft !== null && !$isDraftEditable) {
            response_status(409);
            return response(t('Ce dossier est en cours d’examen ou déjà décidé : il ne peut plus être modifié.'));
        }
        if ($draft !== null && $draft['template_key'] !== 'reservation') {
            response_status(409);
            return response(t('Ce brouillon n’est pas disponible.'));
        }
        $stepInput = request()->query('step') ?? request()->post('step') ?? 'template';
        $step = is_string($stepInput) && in_array($stepInput, ['template', 'details'], true) ? $stepInput : 'template';
        if ($draft === null && $step !== 'template') $step = 'template';
        $errors = [];
        $notice = '';

        $tokens = session('business_create_tokens') ?? [];
        if (!is_array($tokens)) $tokens = [];
        foreach ($tokens as $key => $entry) {
            if (!is_array($entry) || (int)($entry['created_at'] ?? 0) < time() - 3600) unset($tokens[$key]);
        }
        $createRequestKey = '';
        if (request()->isMethod('GET') && $draft === null) {
            $createRequestKey = business_onboarding_uuid_v4();
            $tokens[$createRequestKey] = ['created_at' => time(), 'public_id' => null];
            if (count($tokens) > 12) $tokens = array_slice($tokens, -12, null, true);
            session()->put('business_create_tokens', $tokens);
        } elseif (request()->isMethod('POST')) {
            $candidateKey = request()->post('creation_request_key') ?? '';
            if (is_string($candidateKey) && isset($tokens[$candidateKey])
                && (int)($tokens[$candidateKey]['created_at'] ?? 0) >= time() - 3600) $createRequestKey = $candidateKey;
        }

        $formValues = [
            'display_name' => (string)($draft['display_name'] ?? ''),
            'legal_name' => (string)($draft['legal_name'] ?? ''),
            'description' => (string)($draft['description'] ?? ''),
            'business_type_id' => (string)($draft['business_type_id'] ?? ''),
            'city' => (string)($draft['city'] ?? ''),
            'address_line_1' => (string)($draft['address_line_1'] ?? ''),
            'contact_email' => (string)($draft['contact_email'] ?? ''),
            'contact_phone' => (string)($draft['contact_phone'] ?? ''),
        ];
        if ($formValues['display_name'] === BUSINESS_DRAFT_NAME) $formValues['display_name'] = '';
        if ($formValues['legal_name'] === BUSINESS_DRAFT_NAME) $formValues['legal_name'] = '';
        $typeInput = request()->query('type') ?? '';
        if ($draft !== null && is_string($typeInput) && isset($categories[(int)$typeInput])) $formValues['business_type_id'] = (string)(int)$typeInput;
        $fieldErrors = [];

        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
            } elseif (!is_string(request()->post('onboarding_action'))) {
                $errors[] = t('Cette action n’est pas disponible.');
            } elseif (request()->post('onboarding_action') === 'create_draft') {
                $categoryId = (int)(is_string(request()->post('business_type_id')) ? request()->post('business_type_id') : 0);
                if (!isset($categories[$categoryId])) $errors[] = t('Choisissez votre métier dans la liste.');
                if ($createRequestKey === '') $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
                if (!$errors) {
                    try {
                        $existing = $db->prepare('SELECT public_id FROM businesses WHERE creation_request_key=? AND owner_user_id=? LIMIT 1');
                        $existing->execute([$createRequestKey, $userId]);
                        $existingId = $existing->fetchColumn();
                        if ($existingId) return auth_redirect(route('business.onboarding') . '?draft=' . rawurlencode((string)$existingId) . '&step=details');

                        if (!auth_rate_allowed('business-draft-create-ip', auth_client_ip(), 10, 60)
                            || !auth_rate_allowed('business-draft-create-user', (string)$userId, 8, 60)) {
                            $errors[] = t('Trop de brouillons créés. Attendez un peu avant de réessayer.');
                        } else {
                            $db->beginTransaction();
                            $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                                AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                            $eligible->execute([$userId]);
                            if (!$eligible->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
                                throw new DomainException(t('Un compte professionnel actif et vérifié est nécessaire.'));
                            }
                            $category = $categories[$categoryId] ?? null;
                            if (!$category || (int)$category['id'] < 1) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                            $activeCategory = $db->prepare("SELECT id FROM business_types WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE");
                            $activeCategory->execute([$categoryId]);
                            if (!$activeCategory->fetchColumn()) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                            $publicId = business_onboarding_uuid_v4();
                            $insert = $db->prepare("INSERT INTO businesses
                                (public_id,business_type_id,owner_user_id,legal_name,display_name,country_code,time_zone,
                                 verification_status,operational_status,template_key,creation_request_key)
                                VALUES (?,?,?,?,?,'MA','Africa/Casablanca','draft','inactive','reservation',?)");
                            $insert->execute([$publicId, $categoryId, $userId, 'New business draft', 'New business draft', $createRequestKey]);
                            $db->commit();
                            $tokens[$createRequestKey]['public_id'] = $publicId;
                            session()->put('business_create_tokens', $tokens);
                            return auth_redirect(route('business.onboarding') . '?draft=' . rawurlencode($publicId) . '&step=details');
                        }
                    } catch (PDOException $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        if ($e->getCode() === '23000') {
                            $existing = $db->prepare('SELECT public_id FROM businesses WHERE creation_request_key=? AND owner_user_id=? LIMIT 1');
                            $existing->execute([$createRequestKey, $userId]);
                            $existingId = $existing->fetchColumn();
                            if ($existingId) return auth_redirect(route('business.onboarding') . '?draft=' . rawurlencode((string)$existingId) . '&step=details');
                        }
                        error_log('SYNKRA business draft creation database operation failed.');
                        $errors[] = t('Le brouillon n’a pas pu être créé. Réessayez.');
                    } catch (DomainException $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors[] = $e->getMessage();
                    } catch (Throwable $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA business draft creation failed: ' . $e->getMessage());
                        $errors[] = t('Le brouillon n’a pas pu être créé. Réessayez.');
                    }
                }
                $step = 'template';
            } elseif (request()->post('onboarding_action') === 'save_details') {
                $step = 'details';
                if (!$draft || !$isDraftEditable) {
                    response_status(404);
                    return response(t('Ce brouillon n’est pas disponible.'));
                }
                foreach (['display_name', 'legal_name', 'description', 'city', 'address_line_1', 'contact_email', 'contact_phone', 'business_type_id'] as $key) {
                    $value = is_string(request()->post($key)) ? request()->post($key) : '';
                    $formValues[$key] = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
                }
                $fieldErrors = business_details_errors($formValues);
                $categoryId = (int)$formValues['business_type_id'];
                if (!isset($categories[$categoryId])) $fieldErrors['business_type_id'] = t('Choisissez votre métier dans la liste.');
                if ($fieldErrors) $errors[] = t('Il reste des champs à remplir ou à corriger. Ils sont signalés en rouge.');
                if (!$errors) {
                    try {
                        $db->beginTransaction();
                        $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                            AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                        $eligible->execute([$userId]);
                        if (!$eligible->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
                            throw new DomainException(t('Un compte professionnel actif et vérifié est nécessaire.'));
                        }
                        $lock = $db->prepare("SELECT id FROM businesses WHERE public_id=? AND owner_user_id=?
                            AND verification_status IN ('draft','rejected') AND operational_status='inactive' AND template_key='reservation' LIMIT 1 FOR UPDATE");
                        $lock->execute([$draftPublicId, $userId]);
                        $businessId = $lock->fetchColumn();
                        if (!$businessId) throw new DomainException(t('Ce dossier est en cours d’examen ou déjà décidé : il ne peut plus être modifié.'));
                        $activeCategory = $db->prepare("SELECT id FROM business_types WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE");
                        $activeCategory->execute([(int)$categoryId]);
                        if (!$activeCategory->fetchColumn()) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                        $update = $db->prepare("UPDATE businesses SET business_type_id=?,display_name=?,legal_name=?,description=?,country_code=?,city=?,
                            address_line_1=?,contact_email=?,contact_phone=?,time_zone=?,updated_at=UTC_TIMESTAMP()
                            WHERE id=? AND public_id=? AND owner_user_id=? AND verification_status IN ('draft','rejected') AND operational_status='inactive'");
                        $update->execute([
                            $categoryId, $formValues['display_name'], $formValues['legal_name'], $formValues['description'], 'MA', $formValues['city'],
                            $formValues['address_line_1'], strtolower($formValues['contact_email']), $formValues['contact_phone'], 'Africa/Casablanca',
                            (int)$businessId, $draftPublicId, $userId,
                        ]);
                        $db->commit();
                        return auth_redirect(route('business.verification') . '?business=' . rawurlencode($draftPublicId) . '#documents');
                    } catch (DomainException $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors[] = $e->getMessage();
                    } catch (Throwable $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA business draft save failed: ' . $e->getMessage());
                        $errors[] = t('Vos informations n’ont pas pu être enregistrées. Réessayez.');
                    }
                }
            } else {
                $errors[] = t('Cette action n’est pas disponible.');
            }
        }

        /** Photo et phrase de chaque métier : tous les services du site sont ouverts aux professionnels. */
        $tradeCards = [
            'coworking' => ['assets/images/salle-reunion-lumineuse.jpg', 'Bureaux, salles de réunion et postes à l’heure ou à la journée.'],
            'car_rental' => ['assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'Voitures, motos et quads, avec tarifs, caution et contrat.'],
            'moroccan_kitchen' => ['assets/food/photos/couscous-7.webp', 'Tajines, couscous et pastillas, en livraison ou à emporter.'],
            'private_chef' => ['assets/chef/photos/service.webp', 'Des menus par invité, cuisinés chez le client.'],
            'wedding_caterer' => ['assets/food/photos/nour-buffet-jardin.webp', 'Buffets et réceptions pour mariages, fiançailles et aqiqa.'],
            'pastry_orders' => ['assets/food/photos/chebakia.webp', 'Gâteaux marocains et plateaux sur commande.'],
            'cooking_class' => ['assets/experiences/photos/cuisine-preparation.webp', 'Des séances de cuisine à places limitées.'],
            'hammam_spa' => ['assets/spa/photos/hammam.webp', 'Hammam, gommage et massages sur rendez-vous.'],
            'outfit_rental' => ['assets/outfits/photos/temara-caftan-blanc.webp', 'Caftans, takchitas et tenues avec essayage et caution.'],
            'desert_tours' => ['assets/experiences/photos/desert-camp-feu.webp', 'Désert, Atlas et médinas, avec programme et guide.'],
            'bike_scooter' => ['assets/bikes/photos/velos-plage.webp', 'Vélos et scooters à la journée, avec livraison.'],
            'photo_studio' => ['assets/studio/photos/plateau-blanc.webp', 'Portraits, familles et enregistrements sur rendez-vous.'],
            'driver_service' => ['assets/driver/photos/berline-van.webp', 'Transferts aéroport et trajets à prix fixe.'],
        ];
        $selectedRegion = morocco_region_of($formValues['city']) ?? '';
        $postedRegion = post_text('region');
        if ($selectedRegion === '' && isset(MOROCCO_REGIONS[$postedRegion])) $selectedRegion = $postedRegion;
        $draftLabel = $draft && $draft['display_name'] !== BUSINESS_DRAFT_NAME ? (string)$draft['display_name'] : t('Entreprise sans nom');
        $fieldError = static fn(string $key): string => isset($fieldErrors[$key]) ? '<p class="field-error" id="error-' . $key . '">' . auth_h($fieldErrors[$key]) . '</p>' : '';
        $aria = static fn(string $key): string => isset($fieldErrors[$key]) ? ' aria-invalid="true" aria-describedby="error-' . $key . '"' : '';
        $csrf = auth_csrf_token();
        $category ??= null;
        return $this->proPage('business.business-onboarding', compact('aria', 'categories', 'category', 'createRequestKey', 'csrf', 'draft', 'draftLabel', 'draftPublicId',
                    'errors', 'fieldError', 'formValues', 'selectedRegion', 'step', 'tradeCards'), $step === 'template' ? 'Choisissez votre métier' : 'Informations de l’entreprise', 'onboarding-page', ['css/loading.css?v=chaouen4'], ['js/business-onboarding.js?v=pro2', 'js/loading.js?v=2']);
    }

    /**
    * Mes photos : couverture, galerie avec descriptions, et une photo par prestation.
    * Deux photos au minimum sont obligatoires avant l'envoi du dossier et la première publication.
    */
    public function photos()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        response_header('Cache-Control: private, no-store, max-age=0');
        $publicId = strtolower(query_text('business'));
        $self = route('business.photos') . '?business=' . rawurlencode($publicId);
        $back = ['cover' => '#couverture', 'gallery' => '#galerie'];
        try {
            $db = auth_db();
            business_media_ensure_schema($db);
            if (!business_publication_valid_id($publicId)) throw new BusinessPublicationException(t('Cette page n’est pas disponible.'), 404);
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            $db->commit();
            if (business_verification_is_editable_status((string)$business['verification_status']) && !business_verification_documents_complete($db, $business)) {
                session()->put('business_verification_notice', 'Terminez d’abord vos documents légaux : votre page s’ouvre juste après.');
                return auth_redirect(route('business.verification') . '?business=' . rawurlencode($publicId) . '#documents');
            }
            $businessId = (int)$business['id'];
            if (request()->isMethod('POST')) {
                $kind = post_text('kind');
                $anchor = $back[$kind] ?? '#prestations';
                try {
                    if (!auth_verify_csrf()) throw new BusinessMediaException(t('Votre session a expiré. Rechargez la page et réessayez.'));
                    $photoId = (int)(is_string(request()->post('photo_id')) ? request()->post('photo_id') : 0);
                    $caption = post_text('caption');
                    switch (request()->post('photo_action') ?? '') {
                        case 'save':
                            business_media_save($db, $businessId, $publicId, $kind, (int)(is_string(request()->post('offer_id')) ? request()->post('offer_id') : 0), uploaded_file_array('photo'), $caption);
                            $flash = ['ok', 'Photo enregistrée.'];
                            break;
                        case 'caption':
                            business_media_set_caption($db, $businessId, $photoId, $caption);
                            $flash = ['ok', 'Description enregistrée.'];
                            break;
                        case 'delete':
                            business_media_delete($db, $businessId, $photoId);
                            $flash = ['ok', 'Photo supprimée.'];
                            break;
                        default:
                            throw new BusinessMediaException(t('Cette action n’est pas disponible.'));
                    }
                } catch (BusinessMediaException $e) {
                    $flash = ['error', $e->getMessage()];
                }
                session()->put('business_photos_flash', $flash);
                return redirect($self . $anchor, 303);
            }
            $coverQuery = $db->prepare("SELECT id, path FROM business_photos WHERE business_id=? AND kind='cover' ORDER BY id DESC LIMIT 1");
            $coverQuery->execute([$businessId]);
            $cover = $coverQuery->fetch(PDO::FETCH_ASSOC) ?: null;
            $gallery = business_media_gallery($publicId);
            $offers = business_media_offers($db, $businessId, (string)$business['type_key']);
            $count = business_media_count($db, $businessId);
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            $status = $e instanceof BusinessPublicationException ? $e->httpStatus : 503;
            if ($status === 503) error_log('SYNKRA photos page failed: ' . $e->getMessage());
            response_status($status);
            return response(te($status === 503 ? 'Cette page est momentanément indisponible. Réessayez dans un instant.' : 'Cette page n’est pas disponible.'));
        }
        $flash = session('business_photos_flash') ?? null;
        session()->forget(['business_photos_flash']);
        $trade = pro_trade((string)$business['type_key']);
        $id = rawurlencode($publicId);
        $csrf = auth_csrf_token();
        $hidden = static function (string $action, string $kind, array $more = []) use ($csrf): string {
            $html = '';
            foreach (['_token' => $csrf, 'photo_action' => $action, 'kind' => $kind] + $more as $name => $value) $html .= '<input type="hidden" name="' . $name . '" value="' . auth_h((string)$value) . '">';
            return $html;
        };
        $picker = static fn(string $label): string => '<span class="slot-button">' . te($label) . '<input type="file" name="photo" required accept="image/jpeg,image/png,image/webp" data-photo-input data-photo-auto aria-label="' . te($label) . '"></span><noscript><button type="submit">OK</button></noscript>';
        $remove = static fn(string $kind, int $photo): string => '<form method="post" action="' . auth_h($self) . '">' . $hidden('delete', $kind, ['photo_id' => $photo]) . '<button class="photo-remove" type="submit">' . te('Supprimer') . '</button></form>';
        $count ??= null;
        $cover ??= null;
        $gallery ??= null;
        $offers ??= null;
        return $this->proPage('business.business-photos', compact('count', 'cover', 'flash', 'gallery', 'hidden', 'id', 'offers', 'picker', 'remove', 'self', 'trade'), 'Mes photos', 'photos-page', [], ['js/photo-upload.js?v=1']);
    }

    public function publishChanges()
    {
        response_header('Content-Type: application/json; charset=utf-8');
        response_header('Cache-Control: no-store, private');
        response_header('X-Content-Type-Options: nosniff');

        if (!request()->isMethod('POST')) { response_header('Allow: POST'); return business_publish_changes_reply(405, ['ok' => false, 'message' => 'Use Publish changes in the website studio.']); }
        $user = auth_user();
        if (!$user) return business_publish_changes_reply(401, ['ok' => false, 'message' => t('Reconnectez-vous avant d’enregistrer.')]);
        if (!auth_verify_csrf()) return business_publish_changes_reply(403, ['ok' => false, 'message' => t('Votre session a expiré. Rechargez la page et réessayez.')]);
        $publicId = request()->post('business') ?? '';
        if (!is_string($publicId) || !business_publication_valid_id($publicId)) return business_publish_changes_reply(422, ['ok' => false, 'message' => t('Choisissez une de vos entreprises.')]);

        try {
            $db = auth_db();
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            if ($business['verification_status'] !== 'approved' || !in_array($business['operational_status'], ['active','inactive'], true)) throw new BusinessPublicationException(t('Votre entreprise doit être approuvée par SYNKRA avant la publication.'), 409);
            $current = business_site_locked_settings($db, $business);
            if (!$current['exists']) throw new BusinessPublicationException(t('Ouvrez le studio et enregistrez votre design.'), 409);
            $published = business_site_locked_publication($db, $business);
            if (!$published['exists']) throw new BusinessPublicationException(t('Publiez d’abord votre page depuis l’espace pro.'), 409);
            $expectedSettings = business_site_require_expected_hash(request()->post('expected_settings_hash'));
            $expectedPublished = business_site_require_expected_hash(request()->post('expected_published_hash'));
            $settingsHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
            $publishedHash = business_site_settings_hash($published['settings'], (string)$business['display_name']);
            if (hash_equals($settingsHash, $publishedHash)) {
                $publishedAt = $published['published_at'];
                $db->commit();
                return business_publish_changes_reply(200, ['ok' => true, 'settings_hash' => $settingsHash, 'published_hash' => $publishedHash, 'published_at' => $publishedAt, 'message' => t('Ce design est déjà en ligne.')]);
            }
            if (!hash_equals($settingsHash, $expectedSettings) || !hash_equals($publishedHash, $expectedPublished)) {
                throw new BusinessPublicationException(t('Cette page a été modifiée ailleurs. Rechargez le studio.'), 409);
            }
            $json = business_site_canonical_settings($current['settings'], (string)$business['display_name']);
            $update = $db->prepare('UPDATE business_published_sites SET published_settings_json=?,schema_version=1,published_by_user_id=?,published_at=UTC_TIMESTAMP() WHERE business_id=?');
            $update->execute([$json, (int)$user['id'], (int)$business['id']]);
            $publishedAt = (string)$db->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
            $db->commit();
            return business_publish_changes_reply(200, ['ok' => true, 'settings_hash' => hash('sha256', $json), 'published_hash' => hash('sha256', $json), 'published_at' => $publishedAt, 'message' => t('Votre page est en ligne.')]);
        } catch (BusinessPublicationException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_publish_changes_reply($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA website update publication failed.');
            return business_publish_changes_reply(503, ['ok' => false, 'message' => t('La publication n’a pas pu être terminée. Réessayez.')]);
        }
    }

    public function publish()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        if (!request()->isMethod('POST')) { response_header('Allow: POST'); response_status(405); return response('Use the publish button in your professional workspace.'); }
        if (!auth_verify_csrf()) { response_status(403); return response('Your security token expired. Reload the page and try again.'); }
        $businessPublicId = post_text('business_public_id');
        try {
            $db = auth_db();
            $db->beginTransaction();
            $result = business_publish_in_transaction($db, (int)$user['id'], $businessPublicId);
            $db->commit();
            if (!$result['already_published']) {
                synkra_email_after_commit($db, 'website_published', static function () use ($db, $businessPublicId, $user): bool {
                    $lookup = $db->prepare('SELECT id FROM businesses WHERE public_id=? AND owner_user_id=? LIMIT 1');
                    $lookup->execute([strtolower($businessPublicId), (int)$user['id']]);
                    $publishedBusinessId = (int)$lookup->fetchColumn();
                    return $publishedBusinessId > 0 ? synkra_email_business_published($db, $publishedBusinessId) : false;
                });
            }
            session()->put('professional_enrollment_notice', $result['already_published'] ? 'Cette page est déjà en ligne.' : 'Votre page est en ligne.');
            return auth_redirect(route('professional-workspace'));
        } catch (BusinessPublicationException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            session()->put('professional_publication_error', $e->getMessage());
            return auth_redirect(route('professional-workspace'));
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA business publication failed.');
            session()->put('professional_publication_error', 'La publication n’a pas pu être terminée. Réessayez.');
            return auth_redirect(route('professional-workspace'));
        }
    }

    public function resources()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        if (!auth_user_has_role('business_owner')) { return synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]], [], true, 'platform'); }

        $db = null;
        $businesses = [];
        $resources = [];
        $selectedBusiness = null;
        $selectedBusinessPublicId = query_text('business');
        $editingPublicId = query_text('resource');
        $editingResource = null;
        $errors = [];
        $loadError = false;
        $notice = (string)(session('professional_resource_notice') ?? '');
        session()->forget(['professional_resource_notice']);

        try {
            $db = auth_db();
            $businesses = professional_owned_businesses($db, (int)$user['id']);
            foreach ($businesses as $business) if ((string)$business['public_id'] === $selectedBusinessPublicId) $selectedBusiness = $business;
            if (!$selectedBusiness && count($businesses) === 1) {
                $selectedBusiness = $businesses[0];
                $selectedBusinessPublicId = (string)$selectedBusiness['public_id'];
            }

            if ($selectedBusiness && ($tradePage = professional_redirect_to_trade($selectedBusiness, 'catalog'))) return $tradePage;

            if (request()->isMethod('POST')) {
                $postBusiness = post_text('business_public_id');
                if (!auth_verify_csrf()) {
                    $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
                } elseif (!professional_is_public_id($postBusiness)) {
                    $errors[] = t('Choisissez une de vos entreprises.');
                } else {
                    try {
                        $db->beginTransaction();
                        professional_lock_active_owner($db, (int)$user['id']);
                        $action = post_text('management_action');
                        if ($action === 'create_resource') {
                            $newPublicId = professional_create_resource($db, (int)$user['id'], $postBusiness, request()->post());
                            $flash = t('Prestation ajoutée.');
                        } elseif ($action === 'update_resource') {
                            professional_update_resource($db, (int)$user['id'], $postBusiness,
                                post_text('resource_public_id'), request()->post());
                            $flash = t('Prestation enregistrée. Le prix des réservations passées ne change pas.');
                        } elseif ($action === 'change_status') {
                            $status = post_text('new_status');
                            if (in_array($status, ['inactive', 'archived'], true)
                                && (!is_string(request()->post('confirm_change')) || request()->post('confirm_change') !== '1')) {
                                throw new ProfessionalManagementException(t('Cochez la case pour confirmer.'));
                            }
                            professional_change_resource_status($db, (int)$user['id'], $postBusiness,
                                post_text('resource_public_id'), $status);
                            $flash = $status === 'archived' ? t('Prestation archivée. Son historique est conservé.') : t('État mis à jour.');
                        } else {
                            throw new ProfessionalManagementException(t('Cette action n’est pas disponible.'));
                        }
                        $db->commit();
                        session()->put('professional_resource_notice', $flash);
                        $resourceQuery = isset($newPublicId) ? '&resource=' . rawurlencode($newPublicId) : '';
                        return auth_redirect(route('business.resources') . '?business=' . rawurlencode($postBusiness) . $resourceQuery);
                    } catch (ProfessionalManagementException $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors[] = $error->getMessage();
                        response_status($error->httpStatus);
                    } catch (PDOException $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA resource management database operation failed.');
                        $errors[] = t('La modification n’a pas pu être enregistrée. Vérifiez qu’elle n’existe pas déjà.');
                        response_status(503);
                    } catch (Throwable $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA resource management operation failed.');
                        $errors[] = t('La modification n’a pas pu être enregistrée. Réessayez.');
                        response_status(503);
                    }
                }
                if ($postBusiness !== '') {
                    foreach ($businesses as $business) if ((string)$business['public_id'] === $postBusiness) $selectedBusiness = $business;
                    if ($selectedBusiness) $selectedBusinessPublicId = $postBusiness;
                }
            }

            if ($selectedBusiness) {
                $query = $db->prepare('SELECT id, public_id, slug, resource_type, name, description, cover_image_path, panorama_image_path, city, country_code, capacity, pricing_unit, price, currency, status, created_at, updated_at FROM resources WHERE business_id=? ORDER BY CASE status WHEN "active" THEN 1 WHEN "draft" THEN 2 WHEN "inactive" THEN 3 ELSE 4 END, name, id');
                $query->execute([(int)$selectedBusiness['id']]);
                $resources = $query->fetchAll();
                $amenityOptions = professional_amenity_options($db);
                $monthPrices = [];
                try { $monthPrices = $db->query('SELECT id, month_price FROM resources WHERE business_id=' . (int)$selectedBusiness['id'])->fetchAll(PDO::FETCH_KEY_PAIR); } catch (PDOException) {}
                foreach ($resources as &$resourceRow) {
                    $resourceRow['amenity_keys'] = professional_resource_amenities($db, (int)$resourceRow['id']);
                    $resourceRow['month_price'] = $monthPrices[(int)$resourceRow['id']] ?? null;
                }
                unset($resourceRow);
                if ($editingPublicId !== '' && professional_is_uuid($editingPublicId)) {
                    foreach ($resources as $resource) if ((string)$resource['public_id'] === $editingPublicId) $editingResource = $resource;
                }
            }
        } catch (Throwable $error) {
            error_log('SYNKRA professional resources could not be loaded.');
            $loadError = true;
            response_status(503);
        }

        $resourceTypes = ['coworking' => t('Espace de coworking'), 'meeting' => t('Salle de réunion')];
        $images = [];
        foreach (glob(public_path() . '/assets/images/*') ?: [] as $file) {
            if (!is_file($file) || preg_match('/\.(?:avif|gif|jpe?g|png|webp)$/i', $file) !== 1) continue;
            $images[] = 'assets/images/' . basename($file);
        }
        $panoramas = synkra_panorama_files();
        // Seules les entreprises d'exemple utilisent la bibliothèque : un professionnel envoie ses photos dans « Mes photos ».
        if (!business_media_uses_library((string)$business['public_id'])) $images = [];
        $weekdays = [1 => t('Lundi'), 2 => t('Mardi'), 3 => t('Mercredi'), 4 => t('Jeudi'), 5 => t('Vendredi'), 6 => t('Samedi'), 7 => t('Dimanche')];
        $amenityOptions ??= null;
        return view('business.business-resources', compact('amenityOptions', 'businesses', 'editingResource', 'errors', 'images', 'loadError', 'notice', 'panoramas',
            'resourceTypes', 'resources', 'selectedBusiness', 'selectedBusinessPublicId'));
    }

    public function settings()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        if (!auth_user_has_role('business_owner')) { return synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]], [], true, 'platform'); }

        $db = null;
        $businesses = [];
        $selectedBusiness = null;
        $hours = [];
        $errors = [];
        $notice = (string)(session('professional_settings_notice') ?? '');
        session()->forget(['professional_settings_notice']);
        $selectedBusinessPublicId = query_text('business');
        $formBusiness = null;
        $submittedHours = null;
        $loadError = false;
        $weekdays = [1 => t('Lundi'), 2 => t('Mardi'), 3 => t('Mercredi'), 4 => t('Jeudi'), 5 => t('Vendredi'), 6 => t('Samedi'), 7 => t('Dimanche')];

        try {
            $db = auth_db();
            $businesses = professional_owned_businesses($db, (int)$user['id']);
            foreach ($businesses as $business) if ((string)$business['public_id'] === $selectedBusinessPublicId) $selectedBusiness = $business;
            if (!$selectedBusiness && count($businesses) === 1) {
                $selectedBusiness = $businesses[0];
                $selectedBusinessPublicId = (string)$selectedBusiness['public_id'];
            }

            if (request()->isMethod('POST')) {
                $postBusiness = post_text('business_public_id');
                if (!auth_verify_csrf()) {
                    $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
                } elseif (!professional_is_public_id($postBusiness)) {
                    $errors[] = t('Choisissez une de vos entreprises.');
                } else {
                    try {
                        $db->beginTransaction();
                        professional_lock_active_owner($db, (int)$user['id']);
                        $action = post_text('settings_action');
                        if ($action === 'save_business') {
                            professional_save_business($db, (int)$user['id'], $postBusiness, request()->post());
                            $flash = t('Informations enregistrées.');
                            $settingsAnchor = '#business-information';
                        } elseif ($action === 'save_hours') {
                            professional_save_business_hours($db, (int)$user['id'], $postBusiness, request()->post());
                            $flash = t('Horaires enregistrés.');
                            $settingsAnchor = '#opening-hours';
                        } else {
                            throw new ProfessionalManagementException(t('Cette action n’est pas disponible.'));
                        }
                        $db->commit();
                        session()->put('professional_settings_notice', $flash);
                        return auth_redirect(route('business.settings') . '?business=' . rawurlencode($postBusiness) . $settingsAnchor);
                    } catch (ProfessionalManagementException $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors[] = $error->getMessage();
                        response_status($error->httpStatus);
                    } catch (PDOException $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA business settings database operation failed.');
                        $errors[] = t('Vos modifications n’ont pas pu être enregistrées. Réessayez.');
                        response_status(503);
                    } catch (Throwable $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA business settings operation failed.');
                        $errors[] = t('Vos modifications n’ont pas pu être enregistrées. Réessayez.');
                        response_status(503);
                    }
                }
                if ($postBusiness !== '') {
                    foreach ($businesses as $business) if ((string)$business['public_id'] === $postBusiness) $selectedBusiness = $business;
                    if ($selectedBusiness) $selectedBusinessPublicId = $postBusiness;
                }
                if ($selectedBusiness && (request()->post('settings_action') ?? '') === 'save_business') {
                    $formBusiness = $selectedBusiness;
                    foreach (array_intersect_key(request()->post(), array_flip([
                        'display_name', 'legal_name', 'registration_number', 'contact_email', 'contact_phone',
                        'country_code', 'address_line_1', 'address_line_2', 'city', 'postal_code',
                    ])) as $key => $value) if (is_string($value)) $formBusiness[$key] = $value;
                }
                if (is_array(request()->post('opens_at')) || is_array(request()->post('closed'))) {
                    $submittedHours = [
                        'opens_at' => is_array(request()->post('opens_at')) ? request()->post('opens_at') : [],
                        'closes_at' => is_array(request()->post('closes_at')) ? request()->post('closes_at') : [],
                        'closed' => is_array(request()->post('closed')) ? request()->post('closed') : [],
                    ];
                }
            }

            if ($selectedBusiness) {
                $query = $db->prepare('SELECT weekday, is_closed, opens_at, closes_at FROM business_hours WHERE business_id=? ORDER BY weekday');
                $query->execute([(int)$selectedBusiness['id']]);
                foreach ($query->fetchAll() as $row) $hours[(int)$row['weekday']] = $row;
            }
        } catch (Throwable $error) {
            error_log('SYNKRA professional business settings could not be loaded.');
            $loadError = true;
            response_status(503);
        }

        $formBusiness ??= $selectedBusiness ?? [];
        return view('business.business-settings', compact('businesses', 'errors', 'formBusiness', 'hours', 'loadError', 'notice', 'selectedBusiness',
            'selectedBusinessPublicId', 'submittedHours', 'weekdays'));
    }

    public function sitePreview()
    {
        $user = auth_user();
        if (!$user) { response_status(401); return response('Connectez-vous pour voir cet aperçu.'); }
        $publicId = request()->query('business') ?? '';
        if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { response_status(404); return response('Cet aperçu n’est pas disponible.'); }
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('Pragma: no-cache');
        response_header('X-Robots-Tag: noindex, nofollow, noarchive');
        response_header('X-Frame-Options: SAMEORIGIN');
        response_header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'none'; frame-ancestors 'self'");
        response_header('Referrer-Policy: no-referrer');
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
                if (!$business) { response_status(404); return response('Cet aperçu n’est pas disponible.'); }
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
            if ($e instanceof BusinessPublicationException) { response_status($e->httpStatus); return response($e->httpStatus === 403 ? 'Un compte professionnel actif et vérifié est nécessaire.' : 'Cet aperçu n’est pas disponible.'); }
            error_log('SYNKRA private template preview failed: ' . $e->getMessage());
            response_status(503);
            return response('L’aperçu est momentanément indisponible.');
        }
        return view('site.show', compact('business', 'db', 'isPrivatePreview', 'resources', 'settings'));
    }

    public function siteSettings()
    {
        response_header('Content-Type: application/json; charset=utf-8');
        response_header('Cache-Control: no-store, private');
        response_header('X-Content-Type-Options: nosniff');

        if (!request()->isMethod('POST')) {
            response_header('Allow: POST');
            return business_site_json_response(405, ['ok' => false, 'message' => 'Use the save action from the website studio.']);
        }
        $user = auth_user();
        if (!$user) return business_site_json_response(401, ['ok' => false, 'message' => t('Reconnectez-vous avant d’enregistrer.')]);
        if (!auth_verify_csrf()) return business_site_json_response(403, ['ok' => false, 'message' => t('Votre session a expiré. Rechargez la page et réessayez.')]);
        $publicId = request()->post('business') ?? '';
        $serialized = request()->post('settings') ?? '';
        if (!is_string($publicId) || !business_publication_valid_id($publicId) || !is_string($serialized) || strlen($serialized) > 16000) {
            return business_site_json_response(422, ['ok' => false, 'message' => t('Vérifiez vos modifications, puis réessayez.')]);
        }
        try {
            $input = json_decode($serialized, true, 32, JSON_THROW_ON_ERROR);
            $db = auth_db();
            $settings = business_site_normalize_settings($input, '');
            if (($problem = business_name_error($settings['business_name'])) !== null) throw new DomainException($problem);
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            $current = business_site_locked_settings($db, $business);
            $expectedHash = business_site_require_expected_hash(request()->post('expected_settings_hash'));
            $currentHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
            $requestedHash = business_site_settings_hash($settings, (string)$business['display_name']);
            if (!hash_equals($currentHash, $expectedHash) && !hash_equals($currentHash, $requestedHash)) {
                throw new BusinessPublicationException('Another session saved a newer design. Reload the studio before saving.', 409);
            }

            $json = business_site_canonical_settings($settings, (string)$business['display_name']);
            if (!hash_equals($currentHash, $requestedHash) || !$current['exists']) {
                $save = $db->prepare('INSERT INTO business_site_settings (business_id,settings_json,schema_version) VALUES (?, ?, 1)
                    ON DUPLICATE KEY UPDATE settings_json=VALUES(settings_json),schema_version=VALUES(schema_version)');
                $save->execute([(int)$business['id'], $json]);
            }
            $db->commit();
            return business_site_json_response(200, [
                'ok' => true,
                'business_name' => $settings['business_name'],
                'settings_hash' => hash('sha256', $json),
                'settings' => $settings,
                'message' => t('Design enregistré.'),
            ]);
        } catch (BusinessPublicationException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_site_json_response($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (DomainException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_site_json_response(422, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (JsonException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_site_json_response(422, ['ok' => false, 'message' => t('Vérifiez vos modifications, puis réessayez.')]);
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA website settings save failed.');
            return business_site_json_response(503, ['ok' => false, 'message' => t('Vos modifications n’ont pas pu être enregistrées. Réessayez.')]);
        }
    }

    /**
    * Documents légaux d'une entreprise : statut et numéros, papiers obligatoires, récapitulatif et envoi.
    * Sans les documents acceptés, l'entreprise n'est pas créée : ni page, ni envoi, ni publication.
    */
    public function verification()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        $userId = (int)$user['id'];
        $publicId = request()->query('business') ?? request()->post('business') ?? '';
        if (!is_string($publicId) || !synkra_is_uuid(strtolower($publicId))) { response_status(404); return response(te('Ce dossier n’est pas disponible.')); }
        $publicId = strtolower($publicId);
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Robots-Tag: noindex, nofollow, noarchive');
        $self = route('business.verification') . '?business=' . rawurlencode($publicId);
        $errors = [];
        $errorSlot = '';
        try {
            $db = auth_db();
            if (!auth_user_can_access_professional($db, $userId)) return auth_redirect(route('professional-enrollment'));
            document_check_ensure_schema($db);
            $business = business_verification_business_id($db, $userId, $publicId);
            $canEdit = static fn(array $b): bool => business_verification_is_editable_status((string)$b['verification_status']) && $b['operational_status'] === 'inactive' && $b['template_key'] === 'reservation';
            // Les informations d'abord : cette page reste fermée tant qu'il manque un champ.
            if ($canEdit($business) && !business_details_complete($business)) return auth_redirect(route('business.onboarding') . '?draft=' . rawurlencode($publicId) . '&step=details');

            if (request()->isMethod('POST')) {
                $action = post_text('verification_action');
                $anchor = '#documents';
                try {
                    if ((int)request()->header('Content-Length', '0') > 0 && request()->post() === []) throw new BusinessVerificationException('Le fichier dépasse 5 Mo.');
                    if (!auth_verify_csrf()) throw new BusinessVerificationException('Votre session a expiré. Rechargez la page et réessayez.', 403);
                    if ($action === 'save_information') {
                        $resend = business_verification_save_information($db, $userId, $publicId, request()->post());
                        session()->put('business_verification_notice', $resend ? 'Numéros enregistrés. Renvoyez les documents qui portent l’ancien numéro.' : 'Statut et numéros enregistrés. Ajoutez maintenant vos documents.');
                    } elseif ($action === 'upload_document') {
                        $errorSlot = post_text('document_type');
                        if (!auth_rate_allowed('business-document-user', (string)$userId, 40, 60)) throw new BusinessVerificationException('Trop d’essais. Attendez un peu avant de renvoyer un document.', 429);
                        $file = uploaded_file_array('document');
                        business_verification_store_document($db, $userId, $publicId, request()->post(), $file);
                        session()->put('business_verification_notice', $errorSlot === 'supporting_document' ? 'Photo ajoutée au dossier.' : 'Document reconnu et accepté.');
                    } elseif ($action === 'delete_document') {
                        business_verification_delete_document($db, $userId, $publicId, post_text('document'));
                        session()->put('business_verification_notice', 'Document retiré du dossier.');
                    } elseif ($action === 'submit_application') {
                        $anchor = '#envoi';
                        if ((request()->post('confirm_accuracy') ?? '') !== '1') throw new BusinessVerificationException('Confirmez que vos informations et vos documents sont exacts.');
                        $submission = business_verification_submit($db, $userId, $publicId);
                        synkra_email_after_commit($db, 'application_submitted', static fn(): bool => synkra_email_application_submitted($db, (int)$submission['business_id']));
                        session()->put('business_verification_notice', 'Dossier envoyé. L’équipe SYNKRA l’examine et vous répond par e-mail.');
                        $anchor = '';
                    } else {
                        throw new BusinessVerificationException('Cette action n’est pas disponible.');
                    }
                    return auth_redirect($self . $anchor);
                } catch (BusinessVerificationException $e) {
                    $errors[] = t($e->getMessage());
                    response_status($e->httpStatus);
                } catch (Throwable $e) {
                    error_log('SYNKRA business verification operation failed: ' . $e->getMessage());
                    $errors[] = t('Cette action n’a pas pu être terminée. Réessayez.');
                    response_status(503);
                }
                $business = business_verification_business_id($db, $userId, $publicId);
            }
            $query = $db->prepare('SELECT d.public_id, d.document_type, d.original_filename, d.status, c.keywords FROM business_documents d
                LEFT JOIN business_document_checks c ON c.document_id=d.id WHERE d.business_id=? ORDER BY d.uploaded_at DESC, d.id DESC');
            $query->execute([(int)$business['id']]);
            $documents = [];
            foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $documents[$row['document_type']][] = $row;
            $typeQuery = $db->prepare('SELECT type_key FROM business_types WHERE id=?');
            $typeQuery->execute([(int)$business['business_type_id']]);
            $tradeHint = DOCUMENT_CHECK_TRADE_HINTS[(string)$typeQuery->fetchColumn()] ?? '';
            $checks = business_verification_completeness($db, $business);
            $documentsDone = business_verification_documents_complete($db, $business);
        } catch (BusinessVerificationException $e) {
            response_status($e->httpStatus);
            return response(te($e->getMessage()));
        } catch (Throwable $e) {
            error_log('SYNKRA business verification page could not load: ' . $e->getMessage());
            response_status(503);
            return response(te('Cette page est momentanément indisponible. Réessayez dans un instant.'));
        }
        $notice = (string)(session('business_verification_notice') ?? '');
        session()->forget(['business_verification_notice']);
        $editable = $canEdit($business);
        $legalDone = business_verification_legal_complete($business);
        $status = (string)$business['verification_status'];
        $done = count(array_filter($checks, static fn(array $c): bool => $c[1]));
        $ready = $done === count($checks);
        $pageDone = (bool)end($checks)[1];
        $photosDone = business_media_count($db, (int)$business['id']) >= BUSINESS_MEDIA_MINIMUM;
        $structures = ['individual_entrepreneur' => 'Auto-entrepreneur', 'sole_proprietorship' => 'Entreprise individuelle (personne physique)', 'sarl' => 'SARL', 'sarl_au' => 'SARL AU (associé unique)',
            'sa' => 'SA', 'partnership' => 'SNC ou société de personnes', 'association' => 'Association', 'cooperative' => 'Coopérative', 'other' => 'Autre'];
        $csrf = auth_csrf_token();
        $hidden = static fn(string $action): string => '<input type="hidden" name="_token" value="' . auth_h($csrf) . '"><input type="hidden" name="business" value="' . auth_h($publicId) . '"><input type="hidden" name="verification_action" value="' . $action . '">';
        $posted = static fn(string $key): string => (string)(is_string(request()->post($key)) ? request()->post($key) : ($business[$key] ?? ''));
        $slots = DOCUMENT_CHECK_TYPES + ['supporting_document' => ['title' => 'Vraie photo de votre lieu, équipe ou véhicules', 'required' => true,
            'help' => 'Une photo prise par vous. Elle montre à l’équipe SYNKRA que l’entreprise existe vraiment.', 'examples' => ['Façade, salle, cuisine, véhicules ou équipe au travail']]];
        $missing = array_values(array_filter($checks, static fn(array $c): bool => !$c[1]));

        $documentsDone ??= null;
        $business ??= null;
        $documents ??= null;
        $tradeHint ??= null;
        $file ??= null;
        $checks ??= null;
        return $this->proPage('business.business-verification', compact('business', 'checks', 'documents', 'documentsDone', 'editable', 'errorSlot', 'errors', 'file', 'hidden',
                    'legalDone', 'missing', 'notice', 'pageDone', 'photosDone', 'posted', 'publicId', 'ready', 'self', 'slots',
                    'status', 'structures', 'tradeHint'), 'Documents légaux', 'verification-page', ['css/loading.css?v=chaouen4'], ['js/business-verification.js?v=pro2', 'js/document-reader.js?v=pro2', 'js/loading.js?v=2']);
    }
}
