<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use PDO;
use PDOException;
use ReservationEngineException;
use RuntimeException;
use Throwable;

class ReservationController extends Controller
{
    public function index()
    {
        $businessPublicId = is_string(request()->post('business_public_id') ?? request()->query('business')) ? strtolower(trim((string)(request()->post('business_public_id') ?? request()->query('business')))) : '';
        $platformTheme = $businessPublicId === '' && ((request()->query('theme') ?? request()->post('theme') ?? '') === 'platform');
        $reservationContextQuery = $businessPublicId !== '' ? '?business=' . rawurlencode($businessPublicId) : ($platformTheme ? '?theme=platform' : '');
        $user = auth_user();
        if (!$user) {
            $loginUrl = $businessPublicId !== '' ? route('login') . '?business=' . rawurlencode($businessPublicId) : ($platformTheme ? route('login') . '?theme=platform&next=platform' : route('login'));
            return auth_redirect($loginUrl);
        }
        if (!auth_user_has_role('client') && auth_user_has_role('business_owner')) {
            // Un compte entreprise ne réserve pas : on lui montre les réservations qu'il a reçues.
            session()->put('owner_reservation_notice', t('Votre compte est un compte entreprise. Voici les réservations reçues par votre entreprise.'));
            return auth_redirect(route('business.dashboard') . '#reservations');
        }
        if (!auth_user_has_role('client')) {
            return synkra_render_status_page(403, 'Réservations non accessibles', 'Connectez-vous avec un compte client pour voir vos réservations.', [
                ['label' => 'Voir les espaces', 'href' => route('site.legacy') . '#spaces'],
            ], [], true, 'coworking');
        }
        if ($businessPublicId !== '') {
            if (!business_publication_valid_id($businessPublicId)) {
                return synkra_render_status_page(404, 'Réservations indisponibles', 'Les réservations de cette entreprise ne sont pas disponibles.', [['label'=>'Retour à SYNKRA','href'=>route('platform')]]);
            }
            try {
                $businessDb = auth_db();
                $businessContext = business_customer_lookup($businessDb, $businessPublicId, false);
                if (!$businessContext) return synkra_render_status_page(404, 'Réservations indisponibles', 'Les réservations de cette entreprise ne sont pas disponibles.', [['label'=>'Retour à SYNKRA','href'=>route('platform')]]);
                if (!business_customer_is_active_member($businessDb, (int)$user['id'], (int)$businessContext['id'])) {
                    if (request()->isMethod('GET')) return auth_redirect(route('business.customer-enroll') . '?business=' . rawurlencode($businessPublicId));
                    return synkra_render_status_page(403, 'Inscription nécessaire', 'Inscrivez-vous chez cette entreprise pour gérer vos réservations.', [['label'=>'Devenir client','href'=>route('business.customer-enroll') . '?business=' . rawurlencode($businessPublicId)]]);
                }
            } catch (Throwable $error) {
                error_log('SYNKRA customer membership check failed.');
                return synkra_render_status_page(503, 'Réservations indisponibles', 'Votre inscription n’a pas pu être vérifiée. Réessayez.', [['label'=>'Réessayer','href'=>route('reservations') . '?business=' . rawurlencode($businessPublicId)]]);
            }
        }

        $reservationHome = $platformTheme ? route('platform') . '#main' : ($businessPublicId !== '' ? route('site') . '?business=' . rawurlencode($businessPublicId) : route('site.legacy') . '#spaces');
        $businessSiteAvailable = $businessPublicId !== '' && ($businessContext['operational_status'] ?? '') === 'active'
            && ($businessContext['verification_status'] ?? '') === 'approved' && !empty($businessContext['published_settings_json']);
        if ($businessPublicId !== '' && !$businessSiteAvailable) $reservationHome = route('platform');
        $notice = (string)(session('business_customer_notice') ?? session('reservation_notice') ?? '');
        session()->forget(['business_customer_notice', 'reservation_notice']);
        $businessFilterId = null;
        $errors = [];
        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = 'Votre session a expiré. Rechargez la page et réessayez.';
            } elseif (!is_string(request()->post('reservation_action')) || request()->post('reservation_action') !== 'cancel') {
                $errors[] = 'Cette action n’est pas disponible.';
            } elseif (!is_string(request()->post('confirm_cancel')) || request()->post('confirm_cancel') !== '1') {
                $errors[] = 'Cochez la case pour confirmer l’annulation.';
            } else {
                $db = null;
                try {
                    $db = auth_db();
                    if ($businessPublicId !== '') {
                        if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessPublicId)) throw new ReservationEngineException(404, 'business_not_found', 'Les réservations de cette entreprise ne sont pas disponibles.');
                        $businessLookup = $db->prepare('SELECT id FROM businesses WHERE public_id=? LIMIT 1');
                        $businessLookup->execute([$businessPublicId]);
                        $businessFilterId = $businessLookup->fetchColumn();
                        if (!$businessFilterId) throw new ReservationEngineException(404, 'business_not_found', 'Les réservations de cette entreprise ne sont pas disponibles.');
                    }
                    $db->beginTransaction();
                    $result = reservation_cancel_for_client_in_transaction(
                        $db,
                        (int)$user['id'],
                        post_text('reservation_public_id'),
                        $businessPublicId
                    );
                    $cancelledReservationPublicId = post_text('reservation_public_id');
                    $db->commit();
                    if ($result['outcome'] === 'cancelled') synkra_email_after_commit($db, 'reservation_cancelled', static fn():int=>synkra_email_reservation_notice($db, $cancelledReservationPublicId, 'cancelled'));
                    session()->put('reservation_notice', $result['outcome'] === 'expired'
                        ? 'Cette demande avait déjà expiré. Le créneau est libre.'
                        : 'Votre réservation est annulée. Le créneau est libre.');
                    return auth_redirect(route('reservations') . $reservationContextQuery);
                } catch (ReservationEngineException $error) {
                    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    $errors[] = $error->getMessage();
                } catch (PDOException $error) {
                    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA client reservation cancellation database operation failed.');
                    $errors[] = 'L’annulation n’a pas abouti. Rechargez la page et réessayez.';
                } catch (Throwable $error) {
                    if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA client reservation cancellation failed.');
                    $errors[] = 'L’annulation n’a pas abouti. Rechargez la page et réessayez.';
                }
            }
        }

        $statusInput = request()->query('status') ?? 'all';
        $periodInput = request()->query('period') ?? 'all';
        $statusFilter = strtolower(trim(is_string($statusInput) ? $statusInput : 'all'));
        $periodFilter = strtolower(trim(is_string($periodInput) ? $periodInput : 'all'));
        $allowedStatuses = ['all', 'pending', 'confirmed', 'refused', 'cancelled', 'expired'];
        $allowedPeriods = ['all', 'upcoming', 'past'];
        if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';
        if (!in_array($periodFilter, $allowedPeriods, true)) $periodFilter = 'all';
        $pageInput = request()->query('page') ?? 1;
        $pageNumber = (is_string($pageInput) || is_int($pageInput))
            ? (filter_var($pageInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1)
            : 1;
        $perPage = 12;
        $summary = null;
        $reservations = [];
        $filteredCount = 0;
        $loadError = false;
        $databaseNowUtc = '';
        try {
            $db = auth_db();
            $databaseNowUtc = (string)$db->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
            if ($businessPublicId !== '') {
                if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessPublicId)) throw new RuntimeException('Invalid business filter.');
                $businessLookup = $db->prepare('SELECT id FROM businesses WHERE public_id=? LIMIT 1');
                $businessLookup->execute([$businessPublicId]);
                $businessFilterId = $businessLookup->fetchColumn();
                if (!$businessFilterId) throw new RuntimeException('Business not found.');
            }
            $summaryQuery = $db->prepare("SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status='pending' AND hold_expires_at > UTC_TIMESTAMP() AND starts_at > UTC_TIMESTAMP() THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN status='confirmed' THEN 1 ELSE 0 END) AS confirmed,
                    SUM(CASE WHEN starts_at > UTC_TIMESTAMP() AND (status='confirmed' OR (status='pending' AND hold_expires_at > UTC_TIMESTAMP())) THEN 1 ELSE 0 END) AS upcoming
                FROM reservations WHERE client_user_id=?");
            if ($businessFilterId) {
                $summaryQuery = $db->prepare("SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status='pending' AND hold_expires_at > UTC_TIMESTAMP() AND starts_at > UTC_TIMESTAMP() THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN status='confirmed' THEN 1 ELSE 0 END) AS confirmed,
                    SUM(CASE WHEN starts_at > UTC_TIMESTAMP() AND (status='confirmed' OR (status='pending' AND hold_expires_at > UTC_TIMESTAMP())) THEN 1 ELSE 0 END) AS upcoming
                    FROM reservations WHERE client_user_id=? AND business_id=?");
                $summaryQuery->execute([(int)$user['id'], (int)$businessFilterId]);
            } else $summaryQuery->execute([(int)$user['id']]);
            $summary = $summaryQuery->fetch();

            $where = ['r.client_user_id = ?'];
            $parameters = [(int)$user['id']];
            if ($businessFilterId) { $where[] = 'r.business_id = ?'; $parameters[] = (int)$businessFilterId; }
            switch ($statusFilter) {
                case 'pending':
                    $where[] = "r.status='pending' AND r.hold_expires_at > UTC_TIMESTAMP() AND r.starts_at > UTC_TIMESTAMP()";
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
                    $where[] = "((r.status='pending' AND (r.hold_expires_at <= UTC_TIMESTAMP() OR r.starts_at <= UTC_TIMESTAMP())) OR (r.status='cancelled' AND r.cancellation_reason='hold_expired'))";
                    break;
            }
            if ($periodFilter === 'upcoming') $where[] = 'r.starts_at > UTC_TIMESTAMP()';
            if ($periodFilter === 'past') $where[] = 'r.starts_at <= UTC_TIMESTAMP()';
            $whereSql = implode(' AND ', $where);
            $countQuery = $db->prepare("SELECT COUNT(*) FROM reservations r WHERE {$whereSql}");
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
                         WHEN r.status='pending' AND (r.hold_expires_at <= UTC_TIMESTAMP() OR r.starts_at <= UTC_TIMESTAMP()) THEN 'expired'
                         ELSE r.status END AS display_status,
                    rs.name AS resource_name, rs.cover_image_path, rs.city, rs.address_line_1, rs.address_line_2,
                    b.display_name AS business_name
                FROM reservations r
                INNER JOIN resources rs ON rs.id=r.resource_id AND rs.business_id=r.business_id
                INNER JOIN businesses b ON b.id=r.business_id
                WHERE {$whereSql}
                ORDER BY (r.starts_at > UTC_TIMESTAMP()) DESC,
                    CASE WHEN r.starts_at > UTC_TIMESTAMP() THEN r.starts_at END ASC,
                    CASE WHEN r.starts_at <= UTC_TIMESTAMP() THEN r.starts_at END DESC,
                    r.created_at DESC
                LIMIT {$perPage} OFFSET ?");
            $listQuery->execute(array_merge($parameters, [$offset]));
            $reservations = $listQuery->fetchAll();
        } catch (Throwable $error) {
            error_log('SYNKRA client reservation list could not be loaded.');
            $loadError = true;
            response_status(503);
        }

        $accountName = trim((string)$user['first_name'] . ' ' . (string)$user['last_name']);
        $totalPages = max(1, (int)ceil($filteredCount / $perPage));
        $filterQuery = ['status' => $statusFilter, 'period' => $periodFilter];
        if ($businessPublicId !== '') $filterQuery['business'] = $businessPublicId;
        if ($platformTheme) $filterQuery['theme'] = 'platform';
        $businessContext ??= null;
        return view('reservation.reservations', compact('accountName', 'businessContext', 'businessPublicId', 'businessSiteAvailable', 'databaseNowUtc', 'errors',
            'filterQuery', 'loadError', 'notice', 'pageNumber', 'periodFilter', 'platformTheme',
            'reservationContextQuery', 'reservationHome', 'reservations', 'statusFilter', 'summary', 'totalPages'));
    }
}
