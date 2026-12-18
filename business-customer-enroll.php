<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/config/platform_auth.php';
require_once __DIR__ . '/backend/customer_membership.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

$businessPublicId = is_string($_POST['business_public_id'] ?? $_GET['business'] ?? null)
    ? strtolower(trim((string)($_POST['business_public_id'] ?? $_GET['business']))) : '';
if (!business_publication_valid_id($businessPublicId)) {
    synkra_render_status_page(404, 'Business unavailable', 'This business website is not available.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]);
}

$user = auth_user();
if (!$user) auth_redirect('login.php?business=' . rawurlencode($businessPublicId));
if (!auth_user_has_role('client')) {
    synkra_render_status_page(403, 'Customer access unavailable', 'This account is not enabled for customer reservations. Business-owner and administrator access remain separate.', [['label'=>'Return to business website','href'=>'site.php?business=' . rawurlencode($businessPublicId)]]);
}

$db = auth_db();
$business = business_customer_lookup($db, $businessPublicId, false);
if (!$business) synkra_render_status_page(404, 'Business unavailable', 'This business website is not available.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]);
if (business_customer_is_active_member($db, (int)$user['id'], (int)$business['id'])) {
    auth_redirect('reservations.php?business=' . rawurlencode($businessPublicId));
}

$membershipStatus = business_customer_status($db, (int)$user['id'], (int)$business['id']);
$errors = [];
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($businessPublicId, strtolower(trim((is_string($_POST['business_public_id'] ?? null) ? $_POST['business_public_id'] : ''))))) {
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
            $_SESSION['business_customer_notice'] = 'You are now registered with ' . (string)$business['display_name'] . '.';
            auth_redirect('reservations.php?business=' . rawurlencode($businessPublicId));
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
$businessUrl = 'site.php?business=' . rawurlencode($businessPublicId);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="<?= auth_h((string)$background) ?>"><title>Join <?= auth_h((string)$business['display_name']) ?> | SYNKRA</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen4"><link rel="stylesheet" href="css/business-site-template.css"><link rel="stylesheet" href="css/loading.css?v=chaouen4">
  <style>:root{--brand-accent:<?= auth_h((string)$accent) ?>;--brand-background:<?= auth_h((string)$background) ?>;--brand-text:<?= auth_h((string)$textColor) ?>}.business-enrollment-page{min-height:100vh;background:var(--brand-background);color:var(--brand-text);display:grid;grid-template-rows:auto 1fr auto}.business-enrollment-header,.business-enrollment-footer{padding:1.25rem clamp(1.25rem,5vw,4.5rem);display:flex;justify-content:space-between;align-items:center;gap:1rem}.business-enrollment-header a,.business-enrollment-footer a{color:inherit}.business-enrollment-card{width:min(100% - 2.5rem,620px);margin:auto;padding:clamp(1.5rem,5vw,3rem);border:1px solid color-mix(in srgb,var(--brand-text) 14%,transparent);background:color-mix(in srgb,var(--brand-background) 94%,white);box-shadow:0 18px 60px #211c2914}.business-enrollment-card h1{font-size:clamp(2rem,5vw,3rem);line-height:1.08;margin:.6rem 0 1rem}.business-enrollment-card p{line-height:1.7}.business-enrollment-context{padding:1rem;border-left:3px solid var(--brand-accent);background:color-mix(in srgb,var(--brand-accent) 8%,transparent);margin:1.5rem 0}.business-enrollment-card button{width:100%;margin-top:1rem}.business-enrollment-error{padding:1rem;border:1px solid #b44435;color:#8f2e24;background:#fff5f2}.business-enrollment-actions{display:flex;flex-wrap:wrap;gap:1rem;margin-top:1.2rem}@media(max-width:600px){.business-enrollment-header,.business-enrollment-footer{padding:1rem 1.25rem}.business-enrollment-card{width:calc(100% - 1.5rem)}}</style>
</head>
<body class="business-enrollment-page">
  <header class="business-enrollment-header"><a class="logo" href="<?= auth_h($businessUrl) ?>"><?= auth_h((string)$business['display_name']) ?><span>.</span></a><a href="<?= auth_h($businessUrl) ?>">Back to the business</a></header>
  <main class="business-enrollment-card">
    <p class="eyebrow">CUSTOMER MEMBERSHIP · <?= auth_h((string)$business['display_name']) ?></p>
    <h1>Join this business.</h1>
    <p>Your SYNKRA account is your shared identity. Customer access is registered separately for each business, so signing in here does not automatically enroll you with <?= auth_h((string)$business['display_name']) ?>.</p>
    <div class="business-enrollment-context"><strong>Signed in as <?= auth_h((string)$user['email']) ?></strong><br><span>This will use your existing verified account and password. Your membership will apply only to this business.</span></div>
    <?php if ($errors): ?><div class="business-enrollment-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($membershipStatus === 'suspended'): ?>
      <p>Your membership is currently inactive. Contact the business if you need help restoring access.</p>
    <?php elseif (!$canJoin): ?>
      <p>This business is not currently accepting new customer memberships. Existing members can still use their reservation history when signed in.</p>
    <?php else: ?>
      <form method="post" action="business-customer-enroll.php?business=<?= rawurlencode($businessPublicId) ?>" data-loading-form data-loading-context="business" data-loading-message="Registering your business membership…">
        <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>">
        <input type="hidden" name="business_public_id" value="<?= auth_h($businessPublicId) ?>">
        <button class="button button-dark" type="submit">Register with <?= auth_h((string)$business['display_name']) ?> <span aria-hidden="true">→</span></button>
      </form>
    <?php endif; ?>
    <div class="business-enrollment-actions"><a href="<?= auth_h($businessUrl) ?>">Return to the website</a><a href="account.php?theme=platform">Manage shared SYNKRA identity</a></div>
  </main>
  <footer class="business-enrollment-footer"><span>SYNKRA · Independent business membership</span><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="business"><input type="hidden" name="business_public_id" value="<?= auth_h($businessPublicId) ?>"><button type="submit" class="text-link">Sign out</button></form></footer>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>
