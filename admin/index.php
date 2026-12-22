<?php
declare(strict_types=1);
/*
 * SYNKRA Control — examen des demandes de vérification d'entreprise.
 * Réservé au rôle synkra_admin. Pour accorder ce rôle : php tools/grant-admin.php email@exemple.com
 */
require_once __DIR__ . '/../backend/config/auth.php';
require_once __DIR__ . '/../backend/business_verification.php';
require_once __DIR__ . '/../backend/transactional_email.php';
require_once __DIR__ . '/../backend/status_page.php';
auth_start_session();
header('Cache-Control: private, no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$user = auth_user();
if (!$user) auth_redirect('../login.php?theme=platform&next=platform');
$db = auth_db();
if (!auth_user_has_role('synkra_admin')) {
    synkra_render_status_page(403, 'Administrator access required', 'SYNKRA Control is reserved for platform administrators.', [['label' => 'Back to SYNKRA', 'href' => '../platform.php']], [], true, 'platform');
}

$notice = (string)($_SESSION['admin_notice'] ?? '');
unset($_SESSION['admin_notice']);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $publicId = is_string($_POST['business_public_id'] ?? null) ? $_POST['business_public_id'] : '';
    $decision = is_string($_POST['decision'] ?? null) ? $_POST['decision'] : '';
    $notes = is_string($_POST['review_notes'] ?? null) ? $_POST['review_notes'] : '';
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload the page and try again.';
    } else {
        try {
            $result = business_verification_decide($db, (int)$user['id'], $publicId, $decision, $notes);
            try { synkra_email_application_decided($db, $result['business_id'], $result['outcome']); } catch (Throwable $mailError) { error_log('SYNKRA decision email failed.'); }
            $_SESSION['admin_notice'] = $result['outcome'] === 'approved' ? 'The business was approved and its owner notified.' : 'Changes were requested and the owner notified.';
            auth_redirect('index.php');
        } catch (BusinessVerificationException $e) {
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            error_log('SYNKRA admin decision failed: ' . $e->getMessage());
            $errors[] = 'The decision could not be saved. Please retry.';
        }
    }
}

$filter = is_string($_GET['status'] ?? null) && in_array($_GET['status'], ['pending', 'approved', 'rejected'], true) ? $_GET['status'] : 'pending';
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
$h = static fn($v): string => auth_h((string)$v);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#1a4268">
  <title>SYNKRA Control · Applications</title>
  <link rel="icon" href="../assets/platform/brand/logo-3d-128.png">
  <link rel="stylesheet" href="../css/style.css?v=chaouen4"><link rel="stylesheet" href="../css/platform-account.css?v=chaouen4"><link rel="stylesheet" href="../css/admin.css?v=chaouen4">
</head>
<body class="account-body platform-account-body admin-body">
  <header class="navbar auth-navbar"><a href="../platform.php" class="logo">SYNKRA<span>.</span> <small class="admin-badge">Control</small></a><nav class="account-top-links" aria-label="Main navigation"><a class="back-link" href="../account.php?theme=platform">My account</a><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?= $h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit">Log out</button></form></nav></header>
  <main class="reservations-shell">
    <section class="reservations-heading"><div><p class="eyebrow">SYNKRA CONTROL</p><h1>Business applications</h1><p>Review submitted information and documents. Approving grants business-owner access; the owner still publishes the website.</p></div></section>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= $h($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= $h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <nav class="professional-tabs" aria-label="Application status"><?php foreach (['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Changes requested'] as $key => $label): ?><a href="?status=<?= $key ?>" class="<?= $filter === $key ? 'active' : '' ?>"<?= $filter === $key ? ' aria-current="page"' : '' ?>><?= $h($label) ?> · <?= (int)($counts[$key] ?? 0) ?></a><?php endforeach; ?></nav>
    <?php if (!$applications): ?>
      <section class="reservations-message"><span class="reservation-empty-icon" aria-hidden="true">✓</span><h2>Nothing here.</h2><p><?= $filter === 'pending' ? 'No application is waiting for review.' : 'No application has this status yet.' ?></p></section>
    <?php else: ?>
      <div class="admin-list">
      <?php foreach ($applications as $app): $docsFor = $documents[(int)$app['id']] ?? []; ?>
        <article class="account-card admin-application">
          <div class="account-card-heading"><div><p class="eyebrow"><?= $h($app['category']) ?> · <?= $h($app['city']) ?>, <?= $h($app['country_code']) ?></p><h2><?= $h($app['display_name']) ?></h2><p>Owner: <?= $h($app['first_name'] . ' ' . $app['last_name']) ?> · <?= $h($app['owner_email']) ?></p></div><span class="reservation-status status-<?= $h($app['verification_status']) ?>"><?= $h(ucfirst((string)$app['verification_status'])) ?></span></div>
          <dl class="reservation-details">
            <div><dt>Legal name</dt><dd><?= $h($app['legal_name']) ?></dd></div>
            <div><dt>Structure</dt><dd><?= $h($app['legal_structure'] === 'other' ? ($app['legal_structure_other'] ?: 'Other') : str_replace('_', ' ', (string)($app['legal_structure'] ?? '—'))) ?></dd></div>
            <div><dt>Registration</dt><dd><?= $h($app['registration_number'] ?: '—') ?></dd></div>
            <div><dt>ICE</dt><dd><?= $h($app['ice_identifier'] ?: '—') ?></dd></div>
            <div><dt>Contact</dt><dd><?= $h(trim(($app['contact_email'] ?? '') . ' ' . ($app['contact_phone'] ?? '')) ?: '—') ?></dd></div>
            <div><dt>Submitted</dt><dd><?= $app['submitted_at'] ? $h(gmdate('M j, Y · H:i', strtotime($app['submitted_at'] . ' UTC'))) . ' UTC' : '—' ?></dd></div>
          </dl>
          <div class="admin-docs"><h3>Supporting documents</h3><?php if ($docsFor): ?><ul><?php foreach ($docsFor as $doc): ?><li><span><strong><?= $h(DOCUMENT_CHECK_TYPES[$doc['document_type']]['title'] ?? 'Photo du lieu, de l’équipe ou des véhicules') ?></strong> · <?= $h($doc['original_filename']) ?> · <?= number_format((int)$doc['file_size'] / 1024) ?> KB<?php if ($doc['keywords']): ?><br>Mots-clés trouvés : <?= $h(str_replace(' | ', ', ', (string)$doc['keywords'])) ?><?php if ($doc['notes']): ?><br><strong><?= $h(str_replace(' | ', ' ', (string)$doc['notes'])) ?></strong><?php endif; ?><?php elseif ($doc['document_type'] !== 'supporting_document'): ?><br>Envoyé avant le contrôle automatique.<?php endif; ?></span><a href="document.php?document=<?= rawurlencode((string)$doc['public_id']) ?>">Download</a></li><?php endforeach; ?></ul><p>Le contrôle automatique reconnaît le type du papier et compare les numéros. Avant d’approuver, ouvrez chaque document et vérifiez que l’ICE et le registre de commerce existent sur les sites officiels (ICE : <a href="https://www.ice.gov.ma" rel="noreferrer">ice.gov.ma</a>, registre : <a href="https://www.directinfo.ma" rel="noreferrer">directinfo.ma</a>).</p><?php else: ?><p>No documents attached.</p><?php endif; ?></div>
          <?php if ($app['review_notes']): ?><p class="admin-notes"><strong>Review notes:</strong> <?= nl2br($h($app['review_notes'])) ?></p><?php endif; ?>
          <?php if ($app['verification_status'] === 'pending'): ?>
          <form class="account-form admin-decision" method="post" action="index.php">
            <input type="hidden" name="csrf" value="<?= $h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= $h($app['public_id']) ?>">
            <div><label for="notes-<?= (int)$app['id'] ?>">Notes for the owner <span>(required to request changes)</span></label><textarea id="notes-<?= (int)$app['id'] ?>" name="review_notes" maxlength="2000" rows="3"></textarea></div>
            <div class="admin-decision-buttons"><button class="owner-confirm-button" type="submit" name="decision" value="approve">Approve business</button><button class="owner-refuse-button" type="submit" name="decision" value="reject">Request changes</button></div>
          </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA · Control</p><a href="../platform.php">Back to SYNKRA <span>↗</span></a></footer>
</body>
</html>
