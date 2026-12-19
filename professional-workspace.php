<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/business_site_settings.php';
require_once __DIR__ . '/backend/business_publication.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');

$userId = (int)$user['id'];
try {
    $db = auth_db();
    if (!auth_user_can_access_professional($db, $userId)) auth_redirect('professional-enrollment.php');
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
    if ($isOwner) {
        foreach ($businesses as $business) {
            $source = empty($business['published_at']) ? 'saved' : 'published';
            $readinessByBusiness[(int)$business['id']] = business_operational_readiness($db, $business, $source);
        }
    }
} catch (Throwable $e) {
    error_log('SYNKRA professional workspace load failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Professional workspace is temporarily unavailable. Please try again shortly.');
}
$assistantContext = $isOwner ? 'owner' : 'platform';
$assistantBusinessOptions = $isOwner ? $allBusinesses : [];
$assistantBusinessPublicId = '';
$assistantBusinessName = '';
if ($isOwner && count($assistantBusinessOptions) === 1) $assistantBusinessPublicId = (string)$assistantBusinessOptions[0]['public_id'];
$requestedAssistantBusiness = is_string($_GET['business'] ?? null) ? strtolower(trim($_GET['business'])) : '';
foreach ($assistantBusinessOptions as $assistantBusinessOption) {
    if ($requestedAssistantBusiness !== '' && hash_equals((string)$assistantBusinessOption['public_id'], $requestedAssistantBusiness)) {
        $assistantBusinessPublicId = (string)$assistantBusinessOption['public_id'];
        $assistantBusinessName = (string)$assistantBusinessOption['display_name'];
    }
}
if ($assistantBusinessPublicId !== '' && $assistantBusinessName === '') foreach ($assistantBusinessOptions as $assistantBusinessOption) if (hash_equals((string)$assistantBusinessOption['public_id'], $assistantBusinessPublicId)) $assistantBusinessName = (string)$assistantBusinessOption['display_name'];
$assistantAccent = '#ee9f72';
$assistantCsrf = auth_csrf_token();
$notice = (string)($_SESSION['professional_enrollment_notice'] ?? '');
unset($_SESSION['professional_enrollment_notice']);
$publicationError = (string)($_SESSION['professional_publication_error'] ?? '');
unset($_SESSION['professional_publication_error']);
$lifecycleNotice = (string)($_SESSION['business_lifecycle_notice'] ?? ''); unset($_SESSION['business_lifecycle_notice']);
$lifecycleError = (string)($_SESSION['business_lifecycle_error'] ?? ''); unset($_SESSION['business_lifecycle_error']);
$statusLabel = static fn(string $value): string => ucfirst(str_replace('_', ' ', $value));
$lifecycleForm = static function (array $business, string $action, string $label, string $csrf): string {
    return '<form method="post" action="business-lifecycle.php" class="workspace-lifecycle-form" data-lifecycle-action="' . auth_h($action) . '" data-business-name="' . auth_h((string)$business['display_name']) . '">'
        . '<input type="hidden" name="csrf" value="' . auth_h($csrf) . '"><input type="hidden" name="business_public_id" value="' . auth_h((string)$business['public_id']) . '">'
        . '<input type="hidden" name="action" value="' . auth_h($action) . '"><input type="hidden" name="confirm_business_name" value="">'
        . '<button type="submit" class="card-action lifecycle-action">' . auth_h($label) . '</button></form>';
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
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#163a5e">
  <title>Professional workspace | SYNKRA</title><link rel="icon" href="assets/platform/brand/logo-3d-128.png"><link rel="stylesheet" href="css/professional-workspace.css?v=chaouen4"><link rel="stylesheet" href="css/assistant.css?v=chaouen4"><script defer src="js/assistant.js"></script>
</head>
<body class="professional-page">
  <header class="professional-header"><a class="professional-brand" href="platform.php" aria-label="SYNKRA home"><img src="assets/platform/brand/logo-3d-128.png" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a><div class="professional-header-actions"><a href="account.php?theme=platform">Account settings</a><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="logout-link" type="submit">Sign out</button></form></div></header>
  <main class="professional-main workspace-main">
    <div class="workspace-heading"><div><p class="eyebrow">PROFESSIONAL WORKSPACE</p><h1>Welcome, <?= auth_h(trim((string)$user['first_name'] . ' ' . (string)$user['last_name'])) ?>.</h1><p class="lead">Create and manage your business drafts from one place.</p></div><a class="primary create-business" href="business-onboarding.php">Create a business <span>+</span></a></div>
    <?php if ($notice !== ''): ?><p class="feedback success" role="status"><?= auth_h($notice) ?></p><?php endif; ?>
    <?php if ($publicationError !== ''): ?><p class="feedback error" role="alert"><?= auth_h($publicationError) ?></p><?php endif; ?>
    <?php if ($lifecycleNotice !== ''): ?><p class="feedback success" role="status"><?= auth_h($lifecycleNotice) ?></p><?php endif; ?>
    <?php if ($lifecycleError !== ''): ?><p class="feedback error" role="alert"><?= auth_h($lifecycleError) ?></p><?php endif; ?>
    <?php if (!$drafts && !$businesses): ?>
      <section class="workspace-empty"><div class="empty-mark" aria-hidden="true"><img src="assets/platform/brand/logo-3d-128.png" alt=""></div><div><p class="eyebrow">A CLEAR START</p><h2>Your next business starts with an idea.</h2><p>Choose a studio, save a private draft and return whenever you are ready.</p><a class="primary" href="business-onboarding.php">Create your first business <span>→</span></a></div></section>
    <?php endif; ?>

    <?php if ($drafts): ?>
      <section class="workspace-section" aria-labelledby="drafts-title"><div class="section-heading"><div><p class="eyebrow">IN PROGRESS</p><h2 id="drafts-title">Business drafts</h2></div><span class="section-count"><?= count($drafts) ?></span></div>
        <div class="workspace-grid"><?php foreach ($drafts as $business): $draftName = $business['display_name'] === 'New business draft' ? 'Untitled business' : (string)$business['display_name']; ?>
          <article class="workspace-card draft-card"><div class="card-topline"><span class="status-pill">Draft</span><span class="card-category"><?= auth_h((string)$business['category']) ?></span></div><h3><?= auth_h($draftName) ?></h3><p><?= auth_h((string)($business['city'] ?? 'Location not set')) ?></p><a class="card-action" href="business-onboarding.php?draft=<?= rawurlencode((string)$business['public_id']) ?>&amp;step=details">Continue business details <span>→</span></a><?php if (in_array($business['template_key'], ['reservation','reservation_original'], true)): ?><a class="card-action card-action-studio" href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Open website studio <span>↗</span></a><a class="card-action" href="business-verification.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Complete verification <span>→</span></a><?php endif; ?>
            <?php if ((int)$business['resource_count'] === 0 && (int)$business['reservation_count'] === 0 && (int)$business['document_count'] === 0 && (int)$business['review_count'] === 0 && !$business['published_at']): ?><details class="workspace-action-menu"><summary>More actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business, 'delete_draft', 'Delete unused draft', auth_csrf_token()) ?></div></details><?php endif; ?></article>
        <?php endforeach; ?></div>
      </section>
    <?php endif; ?>

    <?php if ($businesses): ?>
      <section class="workspace-section" aria-labelledby="businesses-title"><div class="section-heading"><div><p class="eyebrow">YOUR PORTFOLIO</p><h2 id="businesses-title">Businesses</h2></div><span class="section-count"><?= count($businesses) ?></span></div>
        <div class="workspace-grid"><?php foreach ($businesses as $business): ?>
          <?php $designChanged = $hasUnpublishedDesign($business); $published = !empty($business['published_at']); $approved = $business['verification_status'] === 'approved'; $online = $approved && $business['operational_status'] === 'active' && $published; $offlinePublished = $approved && $business['operational_status'] === 'inactive' && $published; ?>
          <article class="workspace-card"><div class="card-topline"><span class="status-pill status-<?= auth_h($online ? 'approved' : (string)$business['verification_status']) ?>"><?= auth_h($online ? 'Published' : ($offlinePublished ? 'Offline' : $statusLabel((string)$business['verification_status']))) ?></span><span class="card-category"><?= auth_h((string)$business['category']) ?></span></div><h3><?= auth_h((string)$business['display_name']) ?></h3><p><?= auth_h((string)($business['city'] ?? 'Location not set')) ?><?= $business['operational_status'] === 'active' ? ' · Active' : ' · ' . auth_h($statusLabel((string)$business['operational_status'])) ?></p>
            <?php if ($isOwner && isset($readinessByBusiness[(int)$business['id']])): $readiness = $readinessByBusiness[(int)$business['id']]; $readinessLinks = ['business_information'=>'business-settings.php?business='.rawurlencode((string)$business['public_id']).'#business-information','configuration'=>'business-customization.php?business='.rawurlencode((string)$business['public_id']),'opening_hours'=>'business-settings.php?business='.rawurlencode((string)$business['public_id']).'#opening-hours','resources'=>'business-resources.php?business='.rawurlencode((string)$business['public_id']),'approval'=>'business-verification.php?business='.rawurlencode((string)$business['public_id'])]; ?>
              <section class="workspace-readiness" aria-label="Business readiness checklist"><h4>Readiness</h4><ul>
                <?php foreach ($readiness['items'] as $key => $item): $isComplete = (bool)$item['complete']; $isAdvisory = !(bool)$item['required'] && !$isComplete; ?>
                  <li class="<?= $isComplete ? 'readiness-complete' : ($isAdvisory ? 'readiness-advisory' : 'readiness-needed') ?>"><span class="readiness-check" aria-hidden="true"><?= $isComplete ? '✓' : ($isAdvisory ? '·' : '!') ?></span><div><strong><?= auth_h((string)$item['label']) ?> · <?= $isComplete ? 'Complete' : ($isAdvisory ? 'Recommended' : 'Needs attention') ?></strong><p><?= auth_h((string)$item['detail']) ?></p><?php if (!$isComplete && isset($readinessLinks[$key])): ?><a href="<?= auth_h($readinessLinks[$key]) ?>">Resolve <span aria-hidden="true">→</span></a><?php endif; ?></div></li>
                <?php endforeach; ?>
              </ul><?php if (!$readiness['can_publish'] && !$published): ?><p class="readiness-blocked-note">Publication stays unavailable until the required items above are complete.</p><?php endif; ?></section>
            <?php endif; ?>
            <?php if ($isOwner): ?><a class="card-action" href="business-analytics.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Business analytics <span>↗</span></a><?php endif; ?>
            <?php if ($isOwner && $online): ?>
              <a class="card-action card-action-studio" href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Customize website <span>✦</span></a>
              <a class="card-action" href="site.php?business=<?= rawurlencode((string)$business['public_id']) ?>" target="_blank" rel="noopener noreferrer">View website <span>↗</span></a>
              <button class="card-action workspace-copy-link" type="button" data-copy-link="site.php?business=<?= auth_h((string)$business['public_id']) ?>">Copy website link <span aria-hidden="true">⧉</span></button>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Manage business <span>→</span></a>
              <span class="card-note">Published <?= auth_h((new DateTimeImmutable((string)$business['published_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Casablanca'))->format('M j, Y · H:i')) ?> (Morocco time).</span>
              <span class="card-note"><?= $designChanged ? 'Unpublished design changes are saved privately.' : 'All saved design changes are live.' ?></span>
              <details class="workspace-action-menu"><summary>Business actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business,'unpublish','Unpublish website',auth_csrf_token()) ?><?= $lifecycleForm($business,'archive','Archive business',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $offlinePublished): ?>
              <a class="card-action card-action-studio" href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Customize offline website <span>✦</span></a>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Manage business <span>→</span></a>
              <span class="card-note">The saved public snapshot remains available for explicit republishing. Private changes stay unpublished.</span>
              <details class="workspace-action-menu"><summary>Business actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business,'republish','Republish saved website',auth_csrf_token()) ?><?= $lifecycleForm($business,'archive','Archive business',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $approved && $business['operational_status'] === 'archived'): ?>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Manage business history <span>→</span></a>
              <span class="card-note">Restoring returns this business offline. Resources and reservations are preserved.</span>
              <details class="workspace-action-menu"><summary>Business actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business,'restore','Restore offline',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $business['verification_status'] === 'suspended'): ?>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Manage reservation history <span>→</span></a>
              <span class="card-note">This business is suspended by SYNKRA administration. Lifecycle actions remain unavailable.</span>
            <?php elseif ($isOwner && $approved && !$published && in_array($business['operational_status'], ['active','inactive'], true)): ?>
              <form method="post" action="business-publish.php" class="workspace-publish-form"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= auth_h((string)$business['public_id']) ?>"><button class="card-action" type="submit">Publish website <span>↗</span></button></form>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Manage business <span>→</span></a>
              <span class="card-note">Publication also requires all seven weekdays to be configured, with at least one open day. An empty resource catalogue is allowed, but reservations remain unavailable until resources are active.</span>
              <details class="workspace-action-menu"><summary>Business actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business,'archive','Archive business',auth_csrf_token()) ?></div></details>
            <?php elseif (in_array($business['verification_status'], ['pending','rejected'], true)): ?><?php if($business['verification_status']==='rejected' && trim((string)($business['review_notes']??''))!==''): ?><p class="card-note rejection-explanation"><?= nl2br(auth_h((string)$business['review_notes'])) ?></p><?php endif; ?><a class="card-action" href="business-verification.php?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= $business['verification_status'] === 'pending' ? 'View application status' : 'Update and resubmit' ?> <span>→</span></a><?php else: ?><span class="card-note">Management tools are available after business approval.</span><?php endif; ?>
          </article>
        <?php endforeach; ?></div>
      </section>
    <?php endif; ?>
    <div class="workspace-bottom"><a href="platform.php">← Back to SYNKRA</a><a href="professional-enrollment.php">Enrollment settings</a></div>
  </main>
  <footer class="professional-footer"><span>SYNKRA · Imagine · Create · Grow</span></footer>
  <script>
    const lifecycleCopy = {
      unpublish: 'Take this website offline? Its public URL, published design, resources, customers and reservations will remain. New reservations will stop.',
      republish: 'Bring the previously published website back online? Private design changes will remain unpublished.',
      archive: 'Archive this business? Existing records and reservations will be preserved. New reservations will stop. Archiving is not permanent deletion.',
      restore: 'Restore this business offline? Its website will remain unpublished and resources will keep their current statuses.'
    };
    document.querySelectorAll('.workspace-lifecycle-form').forEach((form) => form.addEventListener('submit', (event) => {
      const action = form.dataset.lifecycleAction;
      if (action === 'delete_draft') {
        const expected = form.dataset.businessName || '';
        const typed = window.prompt(`Permanently delete this unused private draft? Type the business name exactly to confirm:\n\n${expected}`);
        if (typed !== expected) { event.preventDefault(); return; }
        form.querySelector('[name="confirm_business_name"]').value = typed;
        return;
      }
      if (!window.confirm(lifecycleCopy[action] || 'Confirm this business action?')) event.preventDefault();
    }));
    document.querySelectorAll('[data-copy-link]').forEach((button) => button.addEventListener('click', async () => {
      const url = new URL(button.dataset.copyLink, window.location.href).href;
      try { await navigator.clipboard.writeText(url); button.lastChild.textContent = ' Copied'; }
      catch (_) { const field=document.createElement('textarea'); field.value=url; field.style.position='fixed'; field.style.opacity='0'; document.body.append(field); field.select(); const copied=document.execCommand('copy'); field.remove(); button.lastChild.textContent=copied?' Copied':' Copy the address from the browser'; }
    }));
  </script>
  <?php require __DIR__ . '/templates/assistant-widget.php'; ?>
</body>
</html>
