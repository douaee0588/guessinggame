<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/reservations.php';
require_once __DIR__ . '/backend/transactional_email.php';
require_once __DIR__ . '/backend/status_page.php';
require_once __DIR__ . '/backend/customer_membership.php';
auth_start_session();
$businessPublicId = is_string($_POST['business_public_id'] ?? $_GET['business'] ?? null) ? strtolower(trim((string)($_POST['business_public_id'] ?? $_GET['business']))) : '';
$platformTheme = $businessPublicId === '' && (($_GET['theme'] ?? $_POST['theme'] ?? '') === 'platform');
$reservationContextQuery = $businessPublicId !== '' ? '?business=' . rawurlencode($businessPublicId) : ($platformTheme ? '?theme=platform' : '');
$user = auth_user();
if (!$user) {
    $loginUrl = $businessPublicId !== '' ? 'login.php?business=' . rawurlencode($businessPublicId) : ($platformTheme ? 'login.php?theme=platform&next=platform' : 'login.php');
    auth_redirect($loginUrl);
}
if (!auth_user_has_role('client')) {
    synkra_render_status_page(403, 'Reservation history is restricted', 'Sign in with an active, verified customer account to view reservation history.', [
        ['label' => 'Browse spaces', 'href' => 'index.php#spaces'],
    ], [], true, 'coworking');
}
if ($businessPublicId !== '') {
    if (!business_publication_valid_id($businessPublicId)) {
        synkra_render_status_page(404, 'Reservation history unavailable', 'This business reservation view is not available.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]);
    }
    try {
        $businessDb = auth_db();
        $businessContext = business_customer_lookup($businessDb, $businessPublicId, false);
        if (!$businessContext) synkra_render_status_page(404, 'Reservation history unavailable', 'This business reservation view is not available.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]);
        if (!business_customer_is_active_member($businessDb, (int)$user['id'], (int)$businessContext['id'])) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') auth_redirect('business-customer-enroll.php?business=' . rawurlencode($businessPublicId));
            synkra_render_status_page(403, 'Business membership required', 'Register with this business before managing its reservations.', [['label'=>'Join this business','href'=>'business-customer-enroll.php?business=' . rawurlencode($businessPublicId)]]);
        }
    } catch (Throwable $error) {
        error_log('SYNKRA customer membership check failed.');
        synkra_render_status_page(503, 'Reservation history unavailable', 'We could not verify this business membership. Please try again.', [['label'=>'Try again','href'=>'reservations.php?business=' . rawurlencode($businessPublicId)]]);
    }
}

function client_reservation_escape(string $value): string
{
    return auth_h($value);
}

function client_reservation_zone(string $name): DateTimeZone
{
    try {
        return new DateTimeZone($name);
    } catch (Throwable $error) {
        return new DateTimeZone('UTC');
    }
}

function client_reservation_local_time(string $utcValue, DateTimeZone $zone): DateTimeImmutable
{
    return (new DateTimeImmutable($utcValue, new DateTimeZone('UTC')))->setTimezone($zone);
}

function client_reservation_image(?string $path): string
{
    $path = trim((string)$path);
    if ($path !== '' && !str_contains($path, '..')
        && preg_match('~\Aassets/[A-Za-z0-9_./-]+\.(?:avif|gif|jpe?g|png|webp)\z~iD', $path) === 1) {
        return $path;
    }
    return 'assets/images/hero-morocco.jpg';
}

function client_reservation_period(array $row, DateTimeZone $zone): array
{
    if ($row['pricing_unit'] === 'day' && $row['local_start_date'] && $row['local_end_date']) {
        $start = new DateTimeImmutable((string)$row['local_start_date'], $zone);
        $endExclusive = new DateTimeImmutable((string)$row['local_end_date'], $zone);
        $lastReserved = $endExclusive->modify('-1 day');
        $startFormat = $start->format('Y') === $lastReserved->format('Y') ? 'M j' : 'M j, Y';
        $title = $start->format($startFormat) . ' – ' . $lastReserved->format('M j, Y');
        if ($start->format('Y-m-d') === $lastReserved->format('Y-m-d')) $title = $start->format('M j, Y');
        return [
            'title' => $title,
            'detail' => 'Last reserved day: ' . $lastReserved->format('M j, Y') . ' · Exclusive end date: ' . $endExclusive->format('M j, Y'),
        ];
    }

    $start = client_reservation_local_time((string)$row['starts_at'], $zone);
    $end = client_reservation_local_time((string)$row['ends_at'], $zone);
    return [
        'title' => $start->format('D, M j, Y'),
        'detail' => $start->format('g:i A') . ' – ' . $end->format('g:i A') . ' · ' . $zone->getName(),
    ];
}

function client_reservation_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'refused' => 'Refused',
        'cancelled' => 'Cancelled',
        'expired' => 'Expired',
        default => 'Status unavailable',
    };
}

$reservationHome = $platformTheme ? 'platform.php#main' : ($businessPublicId !== '' ? 'site.php?business=' . rawurlencode($businessPublicId) : 'index.php#spaces');
$businessSiteAvailable = $businessPublicId !== '' && ($businessContext['operational_status'] ?? '') === 'active'
    && ($businessContext['verification_status'] ?? '') === 'approved' && !empty($businessContext['published_settings_json']);
if ($businessPublicId !== '' && !$businessSiteAvailable) $reservationHome = 'platform.php';
$notice = (string)($_SESSION['business_customer_notice'] ?? $_SESSION['reservation_notice'] ?? '');
unset($_SESSION['business_customer_notice'], $_SESSION['reservation_notice']);
$businessFilterId = null;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload the page and try again.';
    } elseif (!is_string($_POST['reservation_action'] ?? null) || $_POST['reservation_action'] !== 'cancel') {
        $errors[] = 'That reservation action is not available.';
    } elseif (!is_string($_POST['confirm_cancel'] ?? null) || $_POST['confirm_cancel'] !== '1') {
        $errors[] = 'Confirm that you want to cancel this reservation.';
    } else {
        $db = null;
        try {
            $db = auth_db();
            if ($businessPublicId !== '') {
                if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessPublicId)) throw new ReservationEngineException(404, 'business_not_found', 'This business reservation view is not available.');
                $businessLookup = $db->prepare('SELECT id FROM businesses WHERE public_id=? LIMIT 1');
                $businessLookup->execute([$businessPublicId]);
                $businessFilterId = $businessLookup->fetchColumn();
                if (!$businessFilterId) throw new ReservationEngineException(404, 'business_not_found', 'This business reservation view is not available.');
            }
            $db->beginTransaction();
            $result = reservation_cancel_for_client_in_transaction(
                $db,
                (int)$user['id'],
                is_string($_POST['reservation_public_id'] ?? null) ? $_POST['reservation_public_id'] : '',
                $businessPublicId
            );
            $cancelledReservationPublicId = (is_string($_POST['reservation_public_id'] ?? null) ? $_POST['reservation_public_id'] : '');
            $db->commit();
            if ($result['outcome'] === 'cancelled') synkra_email_after_commit($db, 'reservation_cancelled', static fn():int=>synkra_email_reservation_notice($db, $cancelledReservationPublicId, 'cancelled'));
            $_SESSION['reservation_notice'] = $result['outcome'] === 'expired'
                ? 'This pending hold had already expired and no longer blocks availability.'
                : 'Your reservation was cancelled. It no longer holds that time slot.';
            auth_redirect('reservations.php' . $reservationContextQuery);
        } catch (ReservationEngineException $error) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            $errors[] = $error->getMessage();
        } catch (PDOException $error) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA client reservation cancellation database operation failed.');
            $errors[] = 'Your cancellation could not be completed. Please refresh and try again.';
        } catch (Throwable $error) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA client reservation cancellation failed.');
            $errors[] = 'Your cancellation could not be completed. Please refresh and try again.';
        }
    }
}

$statusInput = $_GET['status'] ?? 'all';
$periodInput = $_GET['period'] ?? 'all';
$statusFilter = strtolower(trim(is_string($statusInput) ? $statusInput : 'all'));
$periodFilter = strtolower(trim(is_string($periodInput) ? $periodInput : 'all'));
$allowedStatuses = ['all', 'pending', 'confirmed', 'refused', 'cancelled', 'expired'];
$allowedPeriods = ['all', 'upcoming', 'past'];
if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';
if (!in_array($periodFilter, $allowedPeriods, true)) $periodFilter = 'all';
$pageInput = $_GET['page'] ?? 1;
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
    http_response_code(503);
}

$accountName = trim((string)$user['first_name'] . ' ' . (string)$user['last_name']);
$totalPages = max(1, (int)ceil($filteredCount / $perPage));
$filterQuery = ['status' => $statusFilter, 'period' => $periodFilter];
if ($businessPublicId !== '') $filterQuery['business'] = $businessPublicId;
if ($platformTheme) $filterQuery['theme'] = 'platform';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="<?= $platformTheme ? '#163a5e' : '#f5f8fb' ?>"><title>My reservations | SYNKRA</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen4">
  <?php if ($platformTheme): ?><link rel="stylesheet" href="css/platform-account.css?v=chaouen4"><?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/loading.css?v=chaouen4">
</head>
<body class="account-body reservations-body<?= $platformTheme ? ' platform-account-body' : '' ?>">
  <header class="navbar auth-navbar reservations-navbar">
    <a href="<?= auth_h($reservationHome) ?>" class="logo">SYNKRA<span>.</span></a>
    <nav class="account-top-links" aria-label="Main navigation">
      <a class="back-link" href="account.php<?= $reservationContextQuery ?>">My account</a>
      <a class="back-link" href="<?= auth_h($reservationHome) ?>"><?= $businessPublicId !== '' ? ($businessSiteAvailable ? 'Back to business website' : 'Back to SYNKRA') : ($platformTheme ? 'Back to SYNKRA' : 'Browse spaces') ?></a>
      <form method="post" data-loading-form action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="<?= $businessPublicId !== '' ? 'business' : ($platformTheme ? 'platform' : 'coworking') ?>"><?php if ($businessPublicId !== ''): ?><input type="hidden" name="business_public_id" value="<?= auth_h($businessPublicId) ?>"><?php endif; ?><button class="account-logout" type="submit">Log out</button></form>
    </nav>
  </header>
  <main class="reservations-shell">
    <section class="reservations-heading">
      <div><p class="eyebrow"><?= $businessPublicId !== '' ? auth_h((string)$businessContext['display_name']) . ' · CUSTOMER ACCOUNT' : 'SYNKRA · ACCOUNT-WIDE HISTORY' ?></p><h1><?= $businessPublicId !== '' ? 'Reservations with this business' : 'All my reservations' ?></h1><p>Welcome, <?= client_reservation_escape($accountName) ?>. <?= $businessPublicId !== '' ? 'This page shows only reservations with ' . auth_h((string)$businessContext['display_name']) . '.' : 'This account-wide view includes only businesses where you are registered.' ?></p></div>
      <a class="button button-dark" href="<?= auth_h($reservationHome) ?>"><?= $businessPublicId !== '' ? 'Back to business' : ($platformTheme ? 'Back to SYNKRA' : 'Find a workspace') ?> <span aria-hidden="true">→</span></a>
    </section>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= client_reservation_escape($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= client_reservation_escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($loadError): ?>
      <section class="reservations-message reservations-error" role="alert"><h2>Reservations are temporarily unavailable</h2><p>We could not load your reservation details. Please refresh in a moment.</p></section>
    <?php else: ?>
      <section class="reservation-stats" aria-label="Reservation summary">
        <article><span>Total reservations</span><strong><?= (int)$summary['total'] ?></strong></article>
        <article><span>Pending requests</span><strong><?= (int)$summary['pending'] ?></strong></article>
        <article><span>Confirmed</span><strong><?= (int)$summary['confirmed'] ?></strong></article>
        <article><span>Upcoming</span><strong><?= (int)$summary['upcoming'] ?></strong></article>
      </section>
      <section class="reservation-list-section" aria-labelledby="reservation-list-title">
        <div class="reservation-list-heading"><div><p class="eyebrow">YOUR WORKSPACE PLANS</p><h2 id="reservation-list-title">Reservation history</h2><p>Times are shown in the workspace’s local timezone. Daily end dates are exclusive.</p></div></div>
        <form class="reservation-filters" method="get" action="reservations.php"><?php if ($businessPublicId !== ''): ?><input type="hidden" name="business" value="<?= client_reservation_escape($businessPublicId) ?>"><?php elseif ($platformTheme): ?><input type="hidden" name="theme" value="platform"><?php endif; ?>
          <div><label for="reservation-status">Status</label><select id="reservation-status" name="status"><option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>>All statuses</option><option value="pending"<?= $statusFilter === 'pending' ? ' selected' : '' ?>>Pending</option><option value="confirmed"<?= $statusFilter === 'confirmed' ? ' selected' : '' ?>>Confirmed</option><option value="refused"<?= $statusFilter === 'refused' ? ' selected' : '' ?>>Refused</option><option value="cancelled"<?= $statusFilter === 'cancelled' ? ' selected' : '' ?>>Cancelled</option><option value="expired"<?= $statusFilter === 'expired' ? ' selected' : '' ?>>Expired holds</option></select></div>
          <div><label for="reservation-period">Time period</label><select id="reservation-period" name="period"><option value="all"<?= $periodFilter === 'all' ? ' selected' : '' ?>>Any date</option><option value="upcoming"<?= $periodFilter === 'upcoming' ? ' selected' : '' ?>>Upcoming</option><option value="past"<?= $periodFilter === 'past' ? ' selected' : '' ?>>Past</option></select></div>
          <button class="button button-dark" type="submit">Apply filters <span aria-hidden="true">→</span></button>
          <?php if ($statusFilter !== 'all' || $periodFilter !== 'all'): ?><a class="reservation-clear-filter" href="reservations.php<?= auth_h($reservationContextQuery) ?>">Clear filters</a><?php endif; ?>
        </form>
        <?php if (!$reservations): ?>
          <div class="reservations-message"><span class="reservation-empty-icon" aria-hidden="true">▢</span><h3><?= (int)$summary['total'] === 0 ? 'Your workspace plans start here.' : 'No reservations match these filters.' ?></h3><p><?= (int)$summary['total'] === 0 ? 'Browse the spaces and send your first reservation request.' : 'Try another status or time period to see more of your history.' ?></p><?php if ((int)$summary['total'] === 0): ?><a class="button button-dark" href="<?= $businessPublicId !== '' ? 'site.php?business=' . rawurlencode($businessPublicId) : 'index.php#spaces' ?>">Explore spaces <span aria-hidden="true">→</span></a><?php endif; ?></div>
        <?php else: ?>
          <div class="reservation-list" aria-live="polite">
            <?php foreach ($reservations as $reservation):
              $zone = client_reservation_zone((string)$reservation['time_zone_snapshot']);
              $period = client_reservation_period($reservation, $zone);
              $displayStatus = (string)$reservation['display_status'];
              $statusClass = preg_match('/\A[a-z]+\z/', $displayStatus) ? $displayStatus : 'unknown';
              $nowUtc = $databaseNowUtc;
              $holdActive = $reservation['status'] === 'pending'
                  && (string)$reservation['hold_expires_at'] > $nowUtc
                  && (string)$reservation['starts_at'] > $nowUtc;
              $canCancel = in_array((string)$reservation['status'], ['pending', 'confirmed'], true)
                  && (string)$reservation['starts_at'] > $nowUtc
                  && ($reservation['status'] !== 'pending' || $holdActive);
              $createdAt = (new DateTimeImmutable('@' . (int)$reservation['created_epoch']))->setTimezone($zone);
              $imagePath = client_reservation_image($reservation['cover_image_path'] === null ? null : (string)$reservation['cover_image_path']);
              $locationParts = array_filter([(string)($reservation['address_line_1'] ?? ''), (string)($reservation['address_line_2'] ?? ''), (string)$reservation['city']]);
              $location = implode(', ', $locationParts);
              $durationValue = rtrim(rtrim((string)$reservation['duration_units'], '0'), '.');
              if ($durationValue === '') $durationValue = '0';
              $unitLabel = $reservation['pricing_unit'] === 'day' ? 'day' : 'hour';
            ?>
            <article class="reservation-card">
              <div class="reservation-card-image"><img src="<?= client_reservation_escape($imagePath) ?>" alt="<?= client_reservation_escape((string)$reservation['resource_name']) ?>" loading="lazy"></div>
              <div class="reservation-card-content">
                <div class="reservation-card-top"><div><p class="reservation-business"><?= client_reservation_escape((string)$reservation['business_name']) ?> · <?= client_reservation_escape($location) ?></p><h3><?= client_reservation_escape((string)$reservation['resource_name']) ?></h3></div><span class="reservation-status status-<?= client_reservation_escape($statusClass) ?>"><?= client_reservation_escape(client_reservation_status_label($displayStatus)) ?></span></div>
                <p class="reservation-period-title"><?= client_reservation_escape($period['title']) ?></p><p class="reservation-period-detail"><?= client_reservation_escape($period['detail']) ?></p>
                <dl class="reservation-details">
                  <div><dt>Duration</dt><dd><?= client_reservation_escape($durationValue . ' ' . $unitLabel . ((float)$reservation['duration_units'] === 1.0 ? '' : 's')) ?></dd></div>
                  <div><dt>Guests</dt><dd><?= (int)$reservation['guest_count'] ?></dd></div>
                  <div><dt>Unit price</dt><dd><?= client_reservation_escape((string)$reservation['unit_price_snapshot']) ?> <?= client_reservation_escape((string)$reservation['currency']) ?> / <?= client_reservation_escape($unitLabel) ?></dd></div>
                  <div><dt>Total</dt><dd><?= client_reservation_escape((string)$reservation['total_price']) ?> <?= client_reservation_escape((string)$reservation['currency']) ?></dd></div>
                  <div><dt>Requested</dt><dd><?= client_reservation_escape($createdAt->format('M j, Y')) ?></dd></div>
                  <div><dt>Reference</dt><dd class="reservation-reference">#<?= client_reservation_escape((string)$reservation['public_id']) ?></dd></div>
                </dl>
                <?php if ($holdActive): ?><p class="reservation-hold-note">Pending hold expires <?= client_reservation_escape(client_reservation_local_time((string)$reservation['hold_expires_at'], $zone)->format('M j, Y · g:i A')) ?> local time.</p><?php endif; ?>
                <?php if ($canCancel): ?>
                  <form class="reservation-cancel-form" method="post" data-loading-form action="reservations.php<?= auth_h($reservationContextQuery) ?>">
                    <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="reservation_action" value="cancel"><input type="hidden" name="reservation_public_id" value="<?= client_reservation_escape((string)$reservation['public_id']) ?>"><?php if ($businessPublicId !== ''): ?><input type="hidden" name="business_public_id" value="<?= client_reservation_escape($businessPublicId) ?>"><?php endif; ?>
                    <label class="reservation-confirm-label"><input type="checkbox" name="confirm_cancel" value="1" required><span>I want to cancel this reservation.</span></label>
                    <button class="reservation-cancel-button" type="submit" onclick="return confirm('Cancel this reservation? It will release the reserved time.');">Cancel reservation</button>
                  </form>
                <?php endif; ?>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
          <?php if ($totalPages > 1): ?><nav class="reservation-pagination" aria-label="Reservation pages"><?php if ($pageNumber > 1): ?><a href="reservations.php?<?= auth_h(http_build_query(array_merge($filterQuery, ['page' => $pageNumber - 1]))) ?>" rel="prev">← Previous</a><?php else: ?><span></span><?php endif; ?><span>Page <?= (int)$pageNumber ?> of <?= (int)$totalPages ?></span><?php if ($pageNumber < $totalPages): ?><a href="reservations.php?<?= auth_h(http_build_query(array_merge($filterQuery, ['page' => $pageNumber + 1]))) ?>" rel="next">Next →</a><?php else: ?><span></span><?php endif; ?></nav><?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="<?= auth_h($reservationHome) ?>"><?= $platformTheme ? 'Back to SYNKRA' : ($businessPublicId !== '' ? 'Back to business website' : 'Find a space') ?> <span>↗</span></a></footer>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>
