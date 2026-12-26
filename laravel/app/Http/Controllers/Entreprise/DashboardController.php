<?php
declare(strict_types=1);

namespace App\Http\Controllers\Entreprise;

use App\Http\Controllers\Controller;
use PDO;
use PDOException;
use ReservationEngineException;
use Throwable;

/** Tableau de bord des réservations et statistiques. */
class DashboardController extends Controller
{
    public function dashboard()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        if (!auth_user_has_role('business_owner')) {
            return synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à la gestion des réservations.'), [
                ['label' => t('Ouvrir l’espace pro'), 'href' => route('professional-workspace')],
            ], [], true, 'platform');
        }

        // Cette page montre les réservations de salles : les autres métiers vont à la leur (agenda, commandes, locations…).
        if (request()->isMethod('GET')) {
            $asked = is_string(request()->query('business')) && synkra_is_uuid(request()->query('business')) ? request()->query('business') : '';
            $bookings = pro_bookings_url(auth_db(), (int)$user['id'], $asked);
            if ($bookings !== null) return auth_redirect($bookings);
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
        $current = array_values(array_filter($businesses, static fn(array $b): bool => (string)$b['public_id'] === $businessSelector))[0] ?? ($businesses[0] ?? null);
        $tabType = (string)($current['type_key'] ?? 'coworking');
        return $this->page('business.business-dashboard', 'Réservations', ['area' => 'pro', 'icon' => 'calendar', 'business' => $current, 'businesses' => $businesses,
            'subtitle' => 'Les demandes de vos clients et leurs paiements. Répondez avant leur expiration.', 'styles' => ['css/gestion.css?v=design1'], 'scripts' => ['js/loading.js?v=2']],
            compact('tabType', 'businessNavigationQuery', 'businessSelector', 'businesses', 'databaseNowUtc', 'errors', 'filterQuery',
            'financeByBusiness', 'loadError', 'notice', 'pageNumber', 'reservations', 'statusFilter', 'summary',
            'totalPages', 'user'));
    }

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
}
