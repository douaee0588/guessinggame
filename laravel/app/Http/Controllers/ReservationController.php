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
            module_flash('notice', t('Votre compte est un compte entreprise. Voici les réservations reçues par votre entreprise.'));
            return auth_redirect(pro_bookings_url(auth_db(), (int)$user['id']) ?? route('business.dashboard') . '#reservations');
        }
        if (!auth_user_has_role('client')) {
            return synkra_render_status_page(403, 'Réservations non accessibles', 'Connectez-vous avec un compte client pour voir vos réservations.', [
                ['label' => 'Tous les services', 'href' => route('services.index')],
            ], [], true, 'platform');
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

        $reservationHome = $platformTheme ? route('platform') . '#main' : ($businessPublicId !== '' ? route('site') . '?business=' . rawurlencode($businessPublicId) : route('services.index'));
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
            // Toutes les commandes du client : salles, véhicules, repas, chefs, tenues, activités, rendez-vous.
            $orders = client_orders_sql($db, (int)$user['id']);
            $done = CLIENT_ORDER_DONE;
            $scope = $businessFilterId ? 'o.business_id=' . (int)$businessFilterId : '1=1';
            $summary = $db->query("SELECT COUNT(*) AS total, COALESCE(SUM(o.status='pending'),0) AS pending, COALESCE(SUM(o.status IN {$done}),0) AS confirmed,
                    COALESCE(SUM(o.planned_at>UTC_TIMESTAMP() AND (o.status='pending' OR o.status IN {$done})),0) AS upcoming
                FROM {$orders} o WHERE {$scope}")->fetch();
            $where = [$scope];
            if ($statusFilter === 'confirmed') $where[] = "o.status IN {$done}";
            elseif ($statusFilter !== 'all') $where[] = "o.status='{$statusFilter}'"; // valeur prise dans $allowedStatuses
            if ($periodFilter === 'upcoming') $where[] = 'o.planned_at > UTC_TIMESTAMP()';
            if ($periodFilter === 'past') $where[] = 'o.planned_at <= UTC_TIMESTAMP()';
            $whereSql = implode(' AND ', $where);
            $filteredCount = (int)$db->query("SELECT COUNT(*) FROM {$orders} o WHERE {$whereSql}")->fetchColumn();
            $totalPages = max(1, (int)ceil($filteredCount / $perPage));
            $pageNumber = min($pageNumber, $totalPages);
            $offset = ($pageNumber - 1) * $perPage;
            $reservations = $db->query("SELECT o.*, b.public_id AS business_public_id, b.display_name AS business_name, b.time_zone, b.city AS business_city, bt.type_key
                FROM {$orders} o INNER JOIN businesses b ON b.id=o.business_id INNER JOIN business_types bt ON bt.id=b.business_type_id
                WHERE {$whereSql}
                ORDER BY (o.planned_at > UTC_TIMESTAMP()) DESC,
                    CASE WHEN o.planned_at > UTC_TIMESTAMP() THEN o.planned_at END ASC,
                    CASE WHEN o.planned_at <= UTC_TIMESTAMP() THEN o.planned_at END DESC,
                    o.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}")->fetchAll(PDO::FETCH_ASSOC);
            // Les salles s'annulent ici : on charge leur détail (durée, personnes, délai de réponse).
            $roomIds = array_column(array_filter($reservations, static fn(array $o): bool => $o['kind'] === 'reservations'), 'public_id');
            if ($roomIds !== []) {
                $roomQuery = $db->prepare("SELECT r.public_id, r.status, r.starts_at, r.ends_at, r.local_start_date, r.local_end_date, r.time_zone_snapshot,
                        r.duration_units, r.pricing_unit, r.guest_count, r.hold_expires_at, rs.id AS resource_id, rs.public_id AS space_public_id, rs.resource_type, rs.cover_image_path, rs.city
                    FROM reservations r INNER JOIN resources rs ON rs.id=r.resource_id
                    WHERE r.client_user_id=? AND r.public_id IN (" . implode(',', array_fill(0, count($roomIds), '?')) . ')');
                $roomQuery->execute(array_merge([(int)$user['id']], $roomIds));
                $rooms = array_column($roomQuery->fetchAll(PDO::FETCH_ASSOC), null, 'public_id');
            }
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
        $rooms ??= [];
        $shopName = $businessPublicId !== '' ? (string)$businessContext['display_name'] : '';
        return $this->page('reservation.reservations', 'Mes réservations', [
            'area' => 'client', 'icon' => 'calendar', 'photo' => 'assets/platform/hero/caravane-dunes.webp',
            'eyebrow' => $shopName !== '' ? $shopName : null,
            'subtitle' => $shopName !== '' ? sprintf(t('Bienvenue, %s. Vos réservations chez %s.'), $accountName, $shopName) : sprintf(t('Bienvenue, %s. Toutes vos réservations et vos commandes, au même endroit.'), $accountName),
            'back' => $shopName !== '' ? [$businessSiteAvailable ? 'Retour à l’entreprise' : 'Retour à SYNKRA', $reservationHome] : null,
            'actions' => $shopName !== '' ? '<a class="module-button" href="' . auth_h(route('reservations')) . '">Toutes mes réservations</a>'
                : '<a class="module-button" href="' . auth_h(route('services.index')) . '">Réserver un service</a>',
            'styles' => ['css/gestion.css?v=design1'],
        ], compact('businessPublicId', 'databaseNowUtc', 'errors', 'filterQuery', 'loadError', 'notice', 'pageNumber', 'periodFilter',
            'reservationContextQuery', 'reservations', 'rooms', 'statusFilter', 'summary', 'totalPages'));
    }
}
