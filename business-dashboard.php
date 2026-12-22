<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/pro_page.php';
require_once __DIR__ . '/backend/reservations.php';
require_once __DIR__ . '/backend/transactional_email.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=platform');
if (!auth_user_has_role('business_owner')) {
    synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à la gestion des réservations.'), [
        ['label' => t('Ouvrir l’espace pro'), 'href' => 'professional-workspace.php'],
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
        $title = pro_date($start) . ' – ' . pro_date($lastReserved);
        if ($start->format('Y-m-d') === $lastReserved->format('Y-m-d')) $title = pro_date($start);
        return ['title' => $title, 'detail' => $start->format('d/m/Y') . ' – ' . $lastReserved->format('d/m/Y')];
    }
    $start = owner_reservation_local_time((string)$row['starts_at'], $zone);
    $end = owner_reservation_local_time((string)$row['ends_at'], $zone);
    return ['title' => pro_date($start), 'detail' => $start->format('d/m/Y · H:i') . ' – ' . $end->format('H:i')];
}

function owner_reservation_status_label(string $status): string
{
    return match ($status) {
        'pending' => t('En attente'),
        'confirmed' => t('Confirmées'),
        'refused' => t('Refusées'),
        'cancelled' => t('Annulées'),
        'expired' => t('Expirée'),
        default => t('État inconnu'),
    };
}

$notice = (string)($_SESSION['owner_reservation_notice'] ?? '');
unset($_SESSION['owner_reservation_notice']);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
    } elseif (!is_string($_POST['reservation_action'] ?? null) || $_POST['reservation_action'] !== 'decide') {
        $errors[] = t('Cette action n’est pas disponible.');
    } elseif (!is_string($_POST['confirm_decision'] ?? null) || $_POST['confirm_decision'] !== '1') {
        $errors[] = t('Cochez la case pour confirmer votre décision.');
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
                'confirmed' => t('Réservation confirmée. Le client est prévenu.'),
                'refused' => t('Réservation refusée. Le créneau est de nouveau libre.'),
                'expired' => t('Cette demande a expiré avant votre réponse.'),
                default => t('La réservation est à jour.'),
            };
            auth_redirect('business-dashboard.php');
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
        professional_redirect_to_trade($businessByPublicId[$businessInput], 'manage');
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
<html lang="<?= synkra_lang() ?>" dir="<?= synkra_dir() ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8fb"><title><?= te('Réservations') ?> | SYNKRA</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen4">
  <link rel="stylesheet" href="css/pro-manage.css?v=1">
  <link rel="stylesheet" href="css/loading.css?v=chaouen4">
</head>
<body class="account-body professional-body">
  <header class="navbar auth-navbar professional-navbar">
    <a href="platform.php#main" class="logo">SYNKRA<span>.</span></a>
    <nav class="account-top-links" aria-label="<?= te('Navigation principale') ?>"><?= synkra_lang_switch() ?>
      <a class="back-link" href="account.php?theme=platform"><?= te('Mon compte') ?></a>
      <a class="back-link" href="professional-workspace.php"><?= te('Espace professionnel') ?></a>
      <form method="post" data-loading-form action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit"><?= te('Se déconnecter') ?></button></form>
    </nav>
  </header>
  <main class="professional-shell">
    <section class="professional-heading"><div><p class="eyebrow"><?= te('Gestion de l’entreprise') ?></p><h1><?= te('Espace professionnel') ?></h1><p><?= te('Bienvenue, %s.', trim((string)$user['first_name'])) ?></p></div></section>
    <nav class="professional-tabs" aria-label="<?= te('Gestion de l’entreprise') ?>"><a class="active" aria-current="page" href="#overview"><?= te('Vue d’ensemble') ?></a><a href="#reservations"><?= te('Réservations') ?></a><a href="business-resources.php<?= auth_h($businessNavigationQuery) ?>"><?= te('Prestations') ?></a><a href="business-settings.php<?= auth_h($businessNavigationQuery) ?>"><?= te('Infos et horaires') ?></a><a href="business-analytics.php<?= auth_h($businessNavigationQuery) ?>"><?= te('Statistiques') ?></a></nav>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= owner_reservation_escape($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= owner_reservation_escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($loadError): ?>
      <section class="professional-message professional-error" role="alert"><h2><?= te('Vos données sont momentanément indisponibles') ?></h2><p><?= te('Nous n’avons pas pu charger votre entreprise. Rechargez la page dans un instant.') ?></p></section>
    <?php elseif (!$businesses): ?>
      <section class="professional-message"><span class="professional-empty-icon" aria-hidden="true">⌂</span><h2><?= te('Aucune entreprise sur ce compte pour l’instant.') ?></h2><p><?= te('Ses réservations s’afficheront ici dès que votre entreprise sera approuvée.') ?></p></section>
    <?php else: ?>
      <section class="professional-summary" id="overview" aria-label="<?= te('Résumé des réservations') ?>">
        <article><span><?= te('Demandes au total') ?></span><strong><?= (int)$summary['total'] ?></strong></article>
        <article><span><?= te('À confirmer') ?></span><strong><?= (int)$summary['pending'] ?></strong></article>
        <article><span><?= te('Confirmées') ?></span><strong><?= (int)$summary['confirmed'] ?></strong></article>
        <article><span><?= te('Annulées') ?></span><strong><?= (int)$summary['cancelled'] ?></strong></article>
        <article><span><?= te('Refusées') ?></span><strong><?= (int)$summary['refused'] ?></strong></article>
        <article><span><?= te('Expirées') ?></span><strong><?= (int)$summary['expired'] ?></strong></article>
      </section>

      <section class="owner-business-section" aria-labelledby="owned-businesses-title">
        <div class="professional-section-heading"><div><p class="eyebrow"><?= te('Vos entreprises') ?></p><h2 id="owned-businesses-title"><?= te('Vue d’ensemble') ?></h2><p><?= te('Les totaux sont calculés à partir de vos réservations enregistrées.') ?></p></div></div>
        <div class="owner-business-grid">
          <?php foreach ($businesses as $business): ?>
            <article class="owner-business-card">
              <div class="owner-business-title"><div><p class="owner-business-category"><?= te((string)$business['category']) ?></p><h3><?= owner_reservation_escape((string)$business['display_name']) ?></h3></div><span class="owner-operational-status status-<?= owner_reservation_escape((string)$business['operational_status']) ?>"><?= owner_reservation_escape(ucfirst(str_replace('_', ' ', (string)$business['operational_status']))) ?></span></div>
              <p class="owner-business-verification"><?= te('Vérification') ?> : <?= te(['draft' => 'Brouillon', 'pending' => 'En vérification', 'approved' => 'Approuvée', 'rejected' => 'À corriger', 'suspended' => 'Suspendue'][$business['verification_status']] ?? '—') ?></p>
              <div class="owner-business-stats"><div><span><?= te('Prestations') ?></span><strong><?= (int)$business['resource_count'] ?></strong></div><div><span><?= te('Demandes') ?></span><strong><?= (int)$business['total_reservations'] ?></strong></div><div><span><?= te('En attente') ?></span><strong><?= (int)$business['pending_reservations'] ?></strong></div><div><span><?= te('Confirmées') ?></span><strong><?= (int)$business['confirmed_reservations'] ?></strong></div><div><span><?= te('Annulées') ?></span><strong><?= (int)$business['cancelled_reservations'] ?></strong></div><div><span><?= te('Refusées') ?></span><strong><?= (int)$business['refused_reservations'] ?></strong></div></div>
              <?php if (!empty($financeByBusiness[(int)$business['id']])): ?>
                <div class="owner-finance-breakdown"><p class="owner-finance-note"><?= te('Montants réservés, pas encore encaissés.') ?></p><?php foreach ($financeByBusiness[(int)$business['id']] as $amounts): ?><div><span><?= owner_reservation_escape((string)$amounts['currency']) ?> <?= te('confirmé') ?></span><strong><?= owner_reservation_escape((string)$amounts['confirmed_value']) ?> <?= owner_reservation_escape((string)$amounts['currency']) ?></strong><span><?= owner_reservation_escape((string)$amounts['currency']) ?> <?= te('en attente') ?></span><strong><?= owner_reservation_escape((string)$amounts['pending_value']) ?> <?= owner_reservation_escape((string)$amounts['currency']) ?></strong></div><?php endforeach; ?></div>
              <?php else: ?><p class="owner-finance-note"><?= te('Les montants s’affichent ici dès votre première prestation.') ?></p><?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="owner-reservations-section" id="reservations" aria-labelledby="incoming-reservations-title">
        <div class="professional-section-heading"><div><p class="eyebrow"><?= te('Demandes reçues') ?></p><h2 id="incoming-reservations-title"><?= te('Réservations') ?></h2><p><?= te('Répondez à vos clients avant l’expiration de leur demande.') ?></p></div></div>
        <form class="owner-reservation-filters" method="get" action="business-dashboard.php">
          <div><label for="owner-business-filter"><?= te('Entreprise') ?></label><select id="owner-business-filter" name="business"><option value="all"<?= $businessSelector === 'all' ? ' selected' : '' ?>><?= te('Toutes mes entreprises') ?></option><?php foreach ($businesses as $business): ?><option value="<?= owner_reservation_escape((string)$business['public_id']) ?>"<?= $businessSelector === (string)$business['public_id'] ? ' selected' : '' ?>><?= owner_reservation_escape((string)$business['display_name']) ?></option><?php endforeach; ?></select></div>
          <div><label for="owner-status-filter"><?= te('État') ?></label><select id="owner-status-filter" name="status"><option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>><?= te('Tous les états') ?></option><option value="pending"<?= $statusFilter === 'pending' ? ' selected' : '' ?>><?= te('À confirmer') ?></option><option value="confirmed"<?= $statusFilter === 'confirmed' ? ' selected' : '' ?>><?= te('Confirmées') ?></option><option value="refused"<?= $statusFilter === 'refused' ? ' selected' : '' ?>><?= te('Refusées') ?></option><option value="cancelled"<?= $statusFilter === 'cancelled' ? ' selected' : '' ?>><?= te('Annulées') ?></option><option value="expired"<?= $statusFilter === 'expired' ? ' selected' : '' ?>><?= te('Expirées') ?></option></select></div>
          <button class="button button-dark" type="submit"><?= te('Filtrer') ?> <span aria-hidden="true">→</span></button>
          <?php if ($statusFilter !== 'all' || $businessSelector !== 'all'): ?><a class="owner-filter-clear" href="business-dashboard.php"><?= te('Effacer les filtres') ?></a><?php endif; ?>
        </form>
        <?php if (!$reservations): ?>
          <div class="professional-message"><span class="professional-empty-icon" aria-hidden="true">▢</span><h3><?= $summary['total'] === 0 ? t('Aucune demande pour l’instant.') : t('Aucune demande ne correspond à ces filtres.') ?></h3><p><?= $summary['total'] === 0 ? t('Les nouvelles demandes s’afficheront ici.') : t('Essayez une autre entreprise ou un autre état.') ?></p></div>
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
              $unitLabel = t($reservation['pricing_unit'] === 'day' ? 'jour(s)' : 'heure(s)');
            ?>
              <article class="owner-reservation-card">
                <div class="owner-reservation-image"><img src="<?= owner_reservation_escape($imagePath) ?>" alt="<?= owner_reservation_escape((string)$reservation['resource_name']) ?>" loading="lazy"></div>
                <div class="owner-reservation-content">
                  <div class="owner-reservation-top"><div><p class="owner-reservation-business"><?= owner_reservation_escape((string)$reservation['business_name']) ?> · <?= owner_reservation_escape((string)$reservation['city']) ?></p><h3><?= owner_reservation_escape((string)$reservation['resource_name']) ?></h3></div><span class="reservation-status status-<?= owner_reservation_escape($statusClass) ?>"><?= owner_reservation_escape(owner_reservation_status_label($displayStatus)) ?></span></div>
                  <div class="owner-customer-row"><span><?= te('Client') ?></span><strong><?= owner_reservation_escape((string)$reservation['customer_name']) ?></strong></div>
                  <p class="owner-reservation-period"><?= owner_reservation_escape($period['title']) ?></p><p class="reservation-period-detail"><?= owner_reservation_escape($period['detail']) ?></p>
                  <dl class="owner-reservation-details"><div><dt><?= te('Durée') ?></dt><dd><?= owner_reservation_escape($duration . ' ' . $unitLabel) ?></dd></div><div><dt><?= te('Personnes') ?></dt><dd><?= (int)$reservation['guest_count'] ?></dd></div><div><dt><?= te('Prix unitaire') ?></dt><dd><?= owner_reservation_escape((string)$reservation['unit_price_snapshot']) ?> <?= owner_reservation_escape((string)$reservation['currency']) ?> / <?= owner_reservation_escape(t($reservation['pricing_unit'] === 'day' ? 'jour' : 'heure')) ?></dd></div><div><dt><?= te('Total') ?></dt><dd><?= owner_reservation_escape((string)$reservation['total_price']) ?> <?= owner_reservation_escape((string)$reservation['currency']) ?></dd></div><div><dt><?= te('Demandée le') ?></dt><dd><?= owner_reservation_escape($createdAt->format('d/m/Y')) ?></dd></div><div><dt><?= te('Référence') ?></dt><dd class="reservation-reference">#<?= owner_reservation_escape((string)$reservation['public_id']) ?></dd></div></dl>
                  <?php if ($holdActive): ?><p class="reservation-hold-note"><?= te('Répondez avant le') ?> <?= owner_reservation_escape(owner_reservation_local_time((string)$reservation['hold_expires_at'], $zone)->format('d/m/Y · H:i')) ?> <?= te('heure du Maroc.') ?></p><?php endif; ?>
                  <?php if ($canDecide): ?><form class="owner-decision-form" method="post" data-loading-form action="business-dashboard.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="reservation_action" value="decide"><input type="hidden" name="reservation_public_id" value="<?= owner_reservation_escape((string)$reservation['public_id']) ?>"><label class="owner-decision-confirm"><input type="checkbox" name="confirm_decision" value="1" required><span><?= te('J’ai lu cette demande et je confirme ma décision.') ?></span></label><div><button class="owner-confirm-button" type="submit" name="decision" value="confirm" onclick="return confirm('Confirm this reservation? Its time will be blocked for other requests.');"><?= te('Confirmer') ?></button><button class="owner-refuse-button" type="submit" name="decision" value="refuse" onclick="return confirm('Refuse this reservation? The requested time will be released.');"><?= te('Refuser') ?></button></div></form><?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <?php if ($totalPages > 1): ?><nav class="reservation-pagination" aria-label="<?= te('Pages de réservations') ?>"><?php if ($pageNumber > 1): ?><a href="business-dashboard.php?<?= auth_h(http_build_query(array_merge($filterQuery, ['page' => $pageNumber - 1]))) ?>" rel="prev">← <?= te('Précédent') ?></a><?php else: ?><span></span><?php endif; ?><span><?= te('Page') ?> <?= (int)$pageNumber ?> of <?= (int)$totalPages ?></span><?php if ($pageNumber < $totalPages): ?><a href="business-dashboard.php?<?= auth_h(http_build_query(array_merge($filterQuery, ['page' => $pageNumber + 1]))) ?>" rel="next"><?= te('Suivant') ?> →</a><?php else: ?><span></span><?php endif; ?></nav><?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="professional-workspace.php"><?= te('Retour à l’espace pro') ?> <span>↗</span></a></footer>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>
