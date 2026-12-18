<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/reservations.php';
require_once __DIR__ . '/backend/transactional_email.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=platform');
if (!auth_user_has_role('business_owner')) {
    synkra_render_status_page(403, 'Owner workspace is restricted', 'This account does not have active business-owner access to reservation management.', [
        ['label' => 'Open SYNKRA workspace', 'href' => 'professional-workspace.php'],
    ], [], true, 'platform');
}

function owner_reservation_escape(string $value): string
{
    return auth_h($value);
}

function owner_reservation_zone(string $name): DateTimeZone
{
    try {
        return new DateTimeZone($name);
    } catch (Throwable $error) {
        return new DateTimeZone('UTC');
    }
}

function owner_reservation_local_time(string $utcValue, DateTimeZone $zone): DateTimeImmutable
{
    return (new DateTimeImmutable($utcValue, new DateTimeZone('UTC')))->setTimezone($zone);
}

function owner_reservation_image(?string $path): string
{
    $path = trim((string)$path);
    if ($path !== '' && !str_contains($path, '..')
        && preg_match('~\Aassets/[A-Za-z0-9_./-]+\.(?:avif|gif|jpe?g|png|webp)\z~iD', $path) === 1) {
        return $path;
    }
    return 'assets/images/hero-morocco.jpg';
}

function owner_reservation_period(array $row, DateTimeZone $zone): array
{
    if ($row['pricing_unit'] === 'day' && $row['local_start_date'] && $row['local_end_date']) {
        $start = new DateTimeImmutable((string)$row['local_start_date'], $zone);
        $endExclusive = new DateTimeImmutable((string)$row['local_end_date'], $zone);
        $lastReserved = $endExclusive->modify('-1 day');
        $startFormat = $start->format('Y') === $lastReserved->format('Y') ? 'M j' : 'M j, Y';
        $title = $start->format($startFormat) . ' – ' . $lastReserved->format('M j, Y');
        if ($start->format('Y-m-d') === $lastReserved->format('Y-m-d')) $title = $start->format('M j, Y');
        return ['title' => $title, 'detail' => 'Last reserved day: ' . $lastReserved->format('M j, Y') . ' · Exclusive end date: ' . $endExclusive->format('M j, Y')];
    }
    $start = owner_reservation_local_time((string)$row['starts_at'], $zone);
    $end = owner_reservation_local_time((string)$row['ends_at'], $zone);
    return ['title' => $start->format('D, M j, Y'), 'detail' => $start->format('g:i A') . ' – ' . $end->format('g:i A') . ' · ' . $zone->getName()];
}

function owner_reservation_status_label(string $status): string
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

$notice = (string)($_SESSION['owner_reservation_notice'] ?? '');
unset($_SESSION['owner_reservation_notice']);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload the page and try again.';
    } elseif (!is_string($_POST['reservation_action'] ?? null) || $_POST['reservation_action'] !== 'decide') {
        $errors[] = 'That reservation action is not available.';
    } elseif (!is_string($_POST['confirm_decision'] ?? null) || $_POST['confirm_decision'] !== '1') {
        $errors[] = 'Confirm that you want to apply this reservation decision.';
    } else {
        $db = null;
        try {
            $db = auth_db();
            $db->beginTransaction();
            $result = reservation_decide_for_owner_in_transaction(
                $db,
                (int)$user['id'],
                is_string($_POST['reservation_public_id'] ?? null) ? $_POST['reservation_public_id'] : '',
                is_string($_POST['decision'] ?? null) ? $_POST['decision'] : ''
            );
            $decidedReservationPublicId = is_string($_POST['reservation_public_id'] ?? null) ? $_POST['reservation_public_id'] : '';
            $db->commit();
            if (in_array($result['outcome'], ['confirmed', 'refused'], true)) synkra_email_after_commit($db, 'reservation_decision', static fn():int=>synkra_email_reservation_notice($db, $decidedReservationPublicId, (string)$result['outcome']));
            $_SESSION['owner_reservation_notice'] = match ($result['outcome']) {
                'confirmed' => 'Reservation confirmed. The client dashboard will show the updated status when refreshed.',
                'refused' => 'Reservation refused. The requested time is available again.',
                'expired' => 'This pending hold expired before a decision could be made.',
                default => 'The reservation was updated.',
            };
            auth_redirect('business-dashboard.php');
        } catch (ReservationEngineException $error) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            $errors[] = $error->getMessage();
        } catch (PDOException $error) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA owner reservation decision database operation failed.');
            $errors[] = 'This reservation decision could not be completed. Refresh and try again.';
        } catch (Throwable $error) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA owner reservation decision failed.');
            $errors[] = 'This reservation decision could not be completed. Refresh and try again.';
        }
    }
}

$statusInput = $_GET['status'] ?? 'all';
$businessInput = $_GET['business'] ?? 'all';
$statusFilter = strtolower(trim(is_string($statusInput) ? $statusInput : 'all'));
$allowedStatuses = ['all', 'pending', 'confirmed', 'refused', 'cancelled', 'expired'];
if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';
$pageInput = $_GET['page'] ?? 1;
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
            b.time_zone, bt.name AS category,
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
    http_response_code(503);
}

$totalPages = max(1, (int)ceil($filteredCount / $perPage));
$filterQuery = ['status' => $statusFilter, 'business' => is_string($businessInput) ? $businessInput : 'all'];
$businessSelector = is_string($businessInput) ? $businessInput : 'all';
$businessNavigationQuery = $businessSelector !== 'all' ? '?business=' . rawurlencode($businessSelector) : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8fb"><title>Professional workspace | SYNKRA</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen2">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/loading.css?v=chaouen2">
</head>
<body class="account-body professional-body">
  <header class="navbar auth-navbar professional-navbar">
    <a href="platform.php#main" class="logo">SYNKRA<span>.</span></a>
    <nav class="account-top-links" aria-label="Main navigation">
      <a class="back-link" href="account.php?theme=platform">My account</a>
      <a class="back-link" href="professional-workspace.php">Professional workspace</a>
      <form method="post" data-loading-form action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit">Log out</button></form>
    </nav>
  </header>
  <main class="professional-shell">
    <section class="professional-heading"><div><p class="eyebrow">BUSINESS MANAGEMENT</p><h1>Professional workspace</h1><p>Welcome, <?= owner_reservation_escape(trim((string)$user['first_name'] . ' ' . (string)$user['last_name'])) ?>. Manage incoming reservation requests for your businesses.</p></div></section>
    <nav class="professional-tabs" aria-label="Business management"><a class="active" aria-current="page" href="#overview">Overview</a><a href="#reservations">Reservations</a><a href="business-resources.php<?= auth_h($businessNavigationQuery) ?>">Resources</a><a href="business-settings.php<?= auth_h($businessNavigationQuery) ?>">Business settings</a><a href="business-analytics.php<?= auth_h($businessNavigationQuery) ?>">Analytics</a></nav>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= owner_reservation_escape($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= owner_reservation_escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($loadError): ?>
      <section class="professional-message professional-error" role="alert"><h2>Workspace data is temporarily unavailable</h2><p>We could not load your business information. Please refresh in a moment.</p></section>
    <?php elseif (!$businesses): ?>
      <section class="professional-message"><span class="professional-empty-icon" aria-hidden="true">⌂</span><h2>No businesses are assigned to this account yet.</h2><p>When a business is linked to your owner account, its reservations will appear here.</p></section>
    <?php else: ?>
      <section class="professional-summary" id="overview" aria-label="Reservation overview">
        <article><span>Total requests</span><strong><?= (int)$summary['total'] ?></strong></article>
        <article><span>Active pending</span><strong><?= (int)$summary['pending'] ?></strong></article>
        <article><span>Confirmed</span><strong><?= (int)$summary['confirmed'] ?></strong></article>
        <article><span>Cancelled</span><strong><?= (int)$summary['cancelled'] ?></strong></article>
        <article><span>Refused</span><strong><?= (int)$summary['refused'] ?></strong></article>
        <article><span>Expired holds</span><strong><?= (int)$summary['expired'] ?></strong></article>
      </section>

      <section class="owner-business-section" aria-labelledby="owned-businesses-title">
        <div class="professional-section-heading"><div><p class="eyebrow">YOUR BUSINESSES</p><h2 id="owned-businesses-title">Workspace overview</h2><p>Reservation totals and values are calculated from saved records.</p></div></div>
        <div class="owner-business-grid">
          <?php foreach ($businesses as $business): ?>
            <article class="owner-business-card">
              <div class="owner-business-title"><div><p class="owner-business-category"><?= owner_reservation_escape((string)$business['category']) ?></p><h3><?= owner_reservation_escape((string)$business['display_name']) ?></h3></div><span class="owner-operational-status status-<?= owner_reservation_escape((string)$business['operational_status']) ?>"><?= owner_reservation_escape(ucfirst(str_replace('_', ' ', (string)$business['operational_status']))) ?></span></div>
              <p class="owner-business-verification">Verification: <?= owner_reservation_escape(ucfirst(str_replace('_', ' ', (string)$business['verification_status']))) ?></p>
              <div class="owner-business-stats"><div><span>Resources</span><strong><?= (int)$business['resource_count'] ?></strong></div><div><span>Requests</span><strong><?= (int)$business['total_reservations'] ?></strong></div><div><span>Pending</span><strong><?= (int)$business['pending_reservations'] ?></strong></div><div><span>Confirmed</span><strong><?= (int)$business['confirmed_reservations'] ?></strong></div><div><span>Cancelled</span><strong><?= (int)$business['cancelled_reservations'] ?></strong></div><div><span>Refused</span><strong><?= (int)$business['refused_reservations'] ?></strong></div></div>
              <?php if (!empty($financeByBusiness[(int)$business['id']])): ?>
                <div class="owner-finance-breakdown"><p class="owner-finance-note">Reservation values only; not collected revenue.</p><?php foreach ($financeByBusiness[(int)$business['id']] as $amounts): ?><div><span><?= owner_reservation_escape((string)$amounts['currency']) ?> confirmed value</span><strong><?= owner_reservation_escape((string)$amounts['confirmed_value']) ?> <?= owner_reservation_escape((string)$amounts['currency']) ?></strong><span><?= owner_reservation_escape((string)$amounts['currency']) ?> active pending value</span><strong><?= owner_reservation_escape((string)$amounts['pending_value']) ?> <?= owner_reservation_escape((string)$amounts['currency']) ?></strong></div><?php endforeach; ?></div>
              <?php else: ?><p class="owner-finance-note">Reservation values appear here once this business has resources with a currency.</p><?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="owner-reservations-section" id="reservations" aria-labelledby="incoming-reservations-title">
        <div class="professional-section-heading"><div><p class="eyebrow">INCOMING REQUESTS</p><h2 id="incoming-reservations-title">Reservations</h2><p>Review customer requests and decide before a pending hold expires.</p></div></div>
        <form class="owner-reservation-filters" method="get" action="business-dashboard.php">
          <div><label for="owner-business-filter">Business</label><select id="owner-business-filter" name="business"><option value="all"<?= $businessSelector === 'all' ? ' selected' : '' ?>>All my businesses</option><?php foreach ($businesses as $business): ?><option value="<?= owner_reservation_escape((string)$business['public_id']) ?>"<?= $businessSelector === (string)$business['public_id'] ? ' selected' : '' ?>><?= owner_reservation_escape((string)$business['display_name']) ?></option><?php endforeach; ?></select></div>
          <div><label for="owner-status-filter">Status</label><select id="owner-status-filter" name="status"><option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>>All statuses</option><option value="pending"<?= $statusFilter === 'pending' ? ' selected' : '' ?>>Active pending</option><option value="confirmed"<?= $statusFilter === 'confirmed' ? ' selected' : '' ?>>Confirmed</option><option value="refused"<?= $statusFilter === 'refused' ? ' selected' : '' ?>>Refused</option><option value="cancelled"<?= $statusFilter === 'cancelled' ? ' selected' : '' ?>>Cancelled</option><option value="expired"<?= $statusFilter === 'expired' ? ' selected' : '' ?>>Expired holds</option></select></div>
          <button class="button button-dark" type="submit">Apply filters <span aria-hidden="true">→</span></button>
          <?php if ($statusFilter !== 'all' || $businessSelector !== 'all'): ?><a class="owner-filter-clear" href="business-dashboard.php">Clear filters</a><?php endif; ?>
        </form>
        <?php if (!$reservations): ?>
          <div class="professional-message"><span class="professional-empty-icon" aria-hidden="true">▢</span><h3><?= $summary['total'] === 0 ? 'No reservation requests yet.' : 'No requests match these filters.' ?></h3><p><?= $summary['total'] === 0 ? 'New requests for your owned businesses will appear here.' : 'Try a different business or reservation status.' ?></p></div>
        <?php else: ?>
          <div class="owner-reservation-list" aria-live="polite">
            <?php foreach ($reservations as $reservation):
              $zone = owner_reservation_zone((string)$reservation['time_zone_snapshot']);
              $period = owner_reservation_period($reservation, $zone);
              $displayStatus = (string)$reservation['display_status'];
              $statusClass = preg_match('/\A[a-z]+\z/', $displayStatus) ? $displayStatus : 'unknown';
              $nowUtc = $databaseNowUtc;
              $holdActive = $reservation['status'] === 'pending' && (string)$reservation['hold_expires_at'] > $nowUtc && (string)$reservation['starts_at'] > $nowUtc;
              $canDecide = $holdActive;
              $createdAt = (new DateTimeImmutable('@' . (int)$reservation['created_epoch']))->setTimezone($zone);
              $imagePath = owner_reservation_image($reservation['cover_image_path'] === null ? null : (string)$reservation['cover_image_path']);
              $duration = rtrim(rtrim((string)$reservation['duration_units'], '0'), '.');
              if ($duration === '') $duration = '0';
              $unitLabel = $reservation['pricing_unit'] === 'day' ? 'day' : 'hour';
            ?>
              <article class="owner-reservation-card">
                <div class="owner-reservation-image"><img src="<?= owner_reservation_escape($imagePath) ?>" alt="<?= owner_reservation_escape((string)$reservation['resource_name']) ?>" loading="lazy"></div>
                <div class="owner-reservation-content">
                  <div class="owner-reservation-top"><div><p class="owner-reservation-business"><?= owner_reservation_escape((string)$reservation['business_name']) ?> · <?= owner_reservation_escape((string)$reservation['city']) ?></p><h3><?= owner_reservation_escape((string)$reservation['resource_name']) ?></h3></div><span class="reservation-status status-<?= owner_reservation_escape($statusClass) ?>"><?= owner_reservation_escape(owner_reservation_status_label($displayStatus)) ?></span></div>
                  <div class="owner-customer-row"><span>Customer</span><strong><?= owner_reservation_escape((string)$reservation['customer_name']) ?></strong></div>
                  <p class="owner-reservation-period"><?= owner_reservation_escape($period['title']) ?></p><p class="reservation-period-detail"><?= owner_reservation_escape($period['detail']) ?></p>
                  <dl class="owner-reservation-details"><div><dt>Duration</dt><dd><?= owner_reservation_escape($duration . ' ' . $unitLabel . ((float)$reservation['duration_units'] === 1.0 ? '' : 's')) ?></dd></div><div><dt>Guests</dt><dd><?= (int)$reservation['guest_count'] ?></dd></div><div><dt>Unit price</dt><dd><?= owner_reservation_escape((string)$reservation['unit_price_snapshot']) ?> <?= owner_reservation_escape((string)$reservation['currency']) ?> / <?= owner_reservation_escape($unitLabel) ?></dd></div><div><dt>Total</dt><dd><?= owner_reservation_escape((string)$reservation['total_price']) ?> <?= owner_reservation_escape((string)$reservation['currency']) ?></dd></div><div><dt>Requested</dt><dd><?= owner_reservation_escape($createdAt->format('M j, Y')) ?></dd></div><div><dt>Reference</dt><dd class="reservation-reference">#<?= owner_reservation_escape((string)$reservation['public_id']) ?></dd></div></dl>
                  <?php if ($holdActive): ?><p class="reservation-hold-note">Hold expires <?= owner_reservation_escape(owner_reservation_local_time((string)$reservation['hold_expires_at'], $zone)->format('M j, Y · g:i A')) ?> local time.</p><?php endif; ?>
                  <?php if ($canDecide): ?><form class="owner-decision-form" method="post" data-loading-form action="business-dashboard.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="reservation_action" value="decide"><input type="hidden" name="reservation_public_id" value="<?= owner_reservation_escape((string)$reservation['public_id']) ?>"><label class="owner-decision-confirm"><input type="checkbox" name="confirm_decision" value="1" required><span>I have reviewed this request and confirm my decision.</span></label><div><button class="owner-confirm-button" type="submit" name="decision" value="confirm" onclick="return confirm('Confirm this reservation? Its time will be blocked for other requests.');">Confirm</button><button class="owner-refuse-button" type="submit" name="decision" value="refuse" onclick="return confirm('Refuse this reservation? The requested time will be released.');">Refuse</button></div></form><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <?php if ($totalPages > 1): ?><nav class="reservation-pagination" aria-label="Reservation pages"><?php if ($pageNumber > 1): ?><a href="business-dashboard.php?<?= auth_h(http_build_query(array_merge($filterQuery, ['page' => $pageNumber - 1]))) ?>" rel="prev">← Previous</a><?php else: ?><span></span><?php endif; ?><span>Page <?= (int)$pageNumber ?> of <?= (int)$totalPages ?></span><?php if ($pageNumber < $totalPages): ?><a href="business-dashboard.php?<?= auth_h(http_build_query(array_merge($filterQuery, ['page' => $pageNumber + 1]))) ?>" rel="next">Next →</a><?php else: ?><span></span><?php endif; ?></nav><?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="professional-workspace.php">Back to professional workspace <span>↗</span></a></footer>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>
