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
    exit('L’espace professionnel est momentanément indisponible. Réessayez dans un instant.');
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
$statusLabel = static fn(string $value): string => ['draft'=>'Brouillon','pending'=>'En vérification','approved'=>'Approuvée','rejected'=>'À corriger','suspended'=>'Suspendue','active'=>'Active','inactive'=>'Hors ligne','archived'=>'Archivée'][$value] ?? ucfirst(str_replace('_', ' ', $value));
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
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#163a5e">
  <title>Espace professionnel | SYNKRA</title><link rel="icon" href="assets/platform/brand/logo-3d-128.png"><link rel="stylesheet" href="css/professional-workspace.css?v=chaouen4"><link rel="stylesheet" href="css/pro-workspace-light.css?v=1"><link rel="stylesheet" href="css/assistant.css?v=chaouen4"><script defer src="js/assistant.js"></script>
</head>
<body class="professional-page workspace-light">
  <header class="professional-header"><a class="professional-brand" href="platform.php" aria-label="SYNKRA, accueil"><img src="assets/platform/brand/logo-3d-128.png" alt=""><span class="workspace-wordmark">SYNKRA</span></a><div class="professional-header-actions"><a href="entreprises.php">SYNKRA Entreprises</a><a href="account.php?theme=platform">Mon compte</a><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="logout-link" type="submit">Se déconnecter</button></form></div></header>
  <main class="professional-main workspace-main">
    <div class="workspace-heading"><div><p class="eyebrow">Espace professionnel</p><h1>Bienvenue, <?= auth_h(trim((string)$user['first_name'])) ?>.</h1><p class="lead">Créez votre business, préparez votre page et suivez vos réservations, tout au même endroit.</p></div><a class="primary create-business" href="business-onboarding.php">Créer une entreprise <span>+</span></a></div>
    <ol class="workspace-steps" aria-label="Les étapes pour ouvrir votre business">
      <li><span class="workspace-step-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-6h6v6"/></svg></span><div><strong>Informations</strong><span>Nom, ville, contact et métier.</span></div></li>
      <li><span class="workspace-step-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/></svg></span><div><strong>Documents</strong><span>Vérification de votre entreprise par SYNKRA.</span></div></li>
      <li><span class="workspace-step-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18M8 14h4"/></svg></span><div><strong>Votre page</strong><span>Couleurs, photos, prix et horaires.</span></div></li>
      <li><span class="workspace-step-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span><div><strong>Publication</strong><span>Votre lien est en ligne, les clients réservent.</span></div></li>
    </ol>
    <?php if ($notice !== ''): ?><p class="feedback success" role="status"><?= auth_h($notice) ?></p><?php endif; ?>
    <?php if ($publicationError !== ''): ?><p class="feedback error" role="alert"><?= auth_h($publicationError) ?></p><?php endif; ?>
    <?php if ($lifecycleNotice !== ''): ?><p class="feedback success" role="status"><?= auth_h($lifecycleNotice) ?></p><?php endif; ?>
    <?php if ($lifecycleError !== ''): ?><p class="feedback error" role="alert"><?= auth_h($lifecycleError) ?></p><?php endif; ?>
    <?php if (!$drafts && !$businesses): ?>
      <section class="workspace-empty"><div class="empty-mark" aria-hidden="true"><img src="assets/platform/brand/logo-3d-128.png" alt=""></div><div><p class="eyebrow">Pour commencer</p><h2>Votre prochain business commence ici.</h2><p>Choisissez votre métier, enregistrez un brouillon privé et revenez quand vous voulez.</p><a class="primary" href="business-onboarding.php">Créer ma première entreprise <span>→</span></a></div></section>
    <?php endif; ?>

    <?php if ($drafts): ?>
      <section class="workspace-section" aria-labelledby="drafts-title"><div class="section-heading"><div><p class="eyebrow">En préparation</p><h2 id="drafts-title">Mes entreprises en préparation</h2></div><span class="section-count"><?= count($drafts) ?></span></div>
        <div class="workspace-grid"><?php foreach ($drafts as $business): $draftName = $business['display_name'] === 'New business draft' ? 'Entreprise sans nom' : (string)$business['display_name']; ?>
          <article class="workspace-card draft-card"><div class="card-topline"><span class="status-pill">Brouillon</span><span class="card-category"><?= auth_h((string)$business['category']) ?></span></div><h3><?= auth_h($draftName) ?></h3><p><?= auth_h((string)($business['city'] ?? 'Ville à compléter')) ?></p><a class="card-action" href="business-onboarding.php?draft=<?= rawurlencode((string)$business['public_id']) ?>&amp;step=details">Continuer les informations <span>→</span></a><?php if (in_array($business['template_key'], ['reservation','reservation_original'], true)): ?><a class="card-action card-action-studio" href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Ouvrir le studio de ma page <span>↗</span></a><a class="card-action" href="business-verification.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Envoyer les documents <span>→</span></a><?php endif; ?>
            <?php if ((int)$business['resource_count'] === 0 && (int)$business['reservation_count'] === 0 && (int)$business['document_count'] === 0 && (int)$business['review_count'] === 0 && !$business['published_at']): ?><details class="workspace-action-menu"><summary>Plus d’actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business, 'delete_draft', 'Supprimer ce brouillon', auth_csrf_token()) ?></div></details><?php endif; ?></article>
        <?php endforeach; ?></div>
      </section>
    <?php endif; ?>

    <?php if ($businesses): ?>
      <section class="workspace-section" aria-labelledby="businesses-title"><div class="section-heading"><div><p class="eyebrow">Mes entreprises</p><h2 id="businesses-title">Entreprises</h2></div><span class="section-count"><?= count($businesses) ?></span></div>
        <div class="workspace-grid"><?php foreach ($businesses as $business): ?>
          <?php $designChanged = $hasUnpublishedDesign($business); $published = !empty($business['published_at']); $approved = $business['verification_status'] === 'approved'; $online = $approved && $business['operational_status'] === 'active' && $published; $offlinePublished = $approved && $business['operational_status'] === 'inactive' && $published; ?>
          <article class="workspace-card"><div class="card-topline"><span class="status-pill status-<?= auth_h($online ? 'approved' : (string)$business['verification_status']) ?>"><?= auth_h($online ? 'En ligne' : ($offlinePublished ? 'Hors ligne' : $statusLabel((string)$business['verification_status']))) ?></span><span class="card-category"><?= auth_h((string)$business['category']) ?></span></div><h3><?= auth_h((string)$business['display_name']) ?></h3><p><?= auth_h((string)($business['city'] ?? 'Ville à compléter')) ?><?= $business['operational_status'] === 'active' ? ' · Active' : ' · ' . auth_h($statusLabel((string)$business['operational_status'])) ?></p>
            <?php if ($isOwner && isset($readinessByBusiness[(int)$business['id']])): $readiness = $readinessByBusiness[(int)$business['id']]; $readinessLinks = ['business_information'=>'business-settings.php?business='.rawurlencode((string)$business['public_id']).'#business-information','configuration'=>'business-customization.php?business='.rawurlencode((string)$business['public_id']),'opening_hours'=>'business-settings.php?business='.rawurlencode((string)$business['public_id']).'#opening-hours','resources'=>'business-resources.php?business='.rawurlencode((string)$business['public_id']),'approval'=>'business-verification.php?business='.rawurlencode((string)$business['public_id'])]; ?>
              <section class="workspace-readiness" aria-label="Ce qu’il reste à faire"><h4>Avant la publication</h4><ul>
                <?php foreach ($readiness['items'] as $key => $item): $isComplete = (bool)$item['complete']; $isAdvisory = !(bool)$item['required'] && !$isComplete; ?>
                  <li class="<?= $isComplete ? 'readiness-complete' : ($isAdvisory ? 'readiness-advisory' : 'readiness-needed') ?>"><span class="readiness-check" aria-hidden="true"><?= $isComplete ? '✓' : ($isAdvisory ? '·' : '!') ?></span><div><strong><?= auth_h((string)$item['label']) ?> · <?= $isComplete ? 'Fait' : ($isAdvisory ? 'Conseillé' : 'À faire') ?></strong><p><?= auth_h((string)$item['detail']) ?></p><?php if (!$isComplete && isset($readinessLinks[$key])): ?><a href="<?= auth_h($readinessLinks[$key]) ?>">Compléter <span aria-hidden="true">→</span></a><?php endif; ?></div></li>
                <?php endforeach; ?>
              </ul><?php if (!$readiness['can_publish'] && !$published): ?><p class="readiness-blocked-note">La publication sera possible quand tous les points ci-dessus seront faits.</p><?php endif; ?></section>
            <?php endif; ?>
            <?php if ($isOwner): ?><a class="card-action" href="business-analytics.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Statistiques <span>↗</span></a><?php endif; ?>
            <?php if ($isOwner && $online): ?>
              <a class="card-action card-action-studio" href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Personnaliser ma page <span>✦</span></a>
              <a class="card-action" href="site.php?business=<?= rawurlencode((string)$business['public_id']) ?>" target="_blank" rel="noopener noreferrer">Voir ma page <span>↗</span></a>
              <button class="card-action workspace-copy-link" type="button" data-copy-link="site.php?business=<?= auth_h((string)$business['public_id']) ?>">Copier le lien de ma page <span aria-hidden="true">⧉</span></button>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Gérer l’entreprise <span>→</span></a>
              <span class="card-note">Publiée le <?= auth_h((new DateTimeImmutable((string)$business['published_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Casablanca'))->format('d/m/Y · H:i')) ?> (heure du Maroc).</span>
              <span class="card-note"><?= $designChanged ? 'Des modifications de design sont enregistrées mais pas encore publiées.' : 'Toutes vos modifications sont en ligne.' ?></span>
              <details class="workspace-action-menu"><summary>Autres actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business,'unpublish','Mettre la page hors ligne',auth_csrf_token()) ?><?= $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $offlinePublished): ?>
              <a class="card-action card-action-studio" href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Personnaliser la page hors ligne <span>✦</span></a>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Gérer l’entreprise <span>→</span></a>
              <span class="card-note">La dernière version publiée reste disponible pour une remise en ligne. Les modifications privées ne sont pas publiées.</span>
              <details class="workspace-action-menu"><summary>Autres actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business,'republish','Remettre la page en ligne',auth_csrf_token()) ?><?= $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $approved && $business['operational_status'] === 'archived'): ?>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Voir l’historique <span>→</span></a>
              <span class="card-note">La restauration remet l’entreprise hors ligne. Les espaces et les réservations sont conservés.</span>
              <details class="workspace-action-menu"><summary>Autres actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business,'restore','Restaurer (hors ligne)',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $business['verification_status'] === 'suspended'): ?>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Historique des réservations <span>→</span></a>
              <span class="card-note">Cette entreprise est suspendue par l’administration SYNKRA. Les actions sont indisponibles.</span>
            <?php elseif ($isOwner && $approved && !$published && in_array($business['operational_status'], ['active','inactive'], true)): ?>
              <form method="post" action="business-publish.php" class="workspace-publish-form"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= auth_h((string)$business['public_id']) ?>"><button class="card-action" type="submit">Publier ma page <span>↗</span></button></form>
              <a class="card-action" href="business-dashboard.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Gérer l’entreprise <span>→</span></a>
              <span class="card-note">Pour publier, renseignez les horaires des sept jours, avec au moins un jour ouvert. Les réservations s’ouvrent dès qu’un espace est actif.</span>
              <details class="workspace-action-menu"><summary>Autres actions</summary><div class="workspace-action-list"><?= $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) ?></div></details>
            <?php elseif (in_array($business['verification_status'], ['pending','rejected'], true)): ?><?php if($business['verification_status']==='rejected' && trim((string)($business['review_notes']??''))!==''): ?><p class="card-note rejection-explanation"><?= nl2br(auth_h((string)$business['review_notes'])) ?></p><?php endif; ?><a class="card-action" href="business-verification.php?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= $business['verification_status'] === 'pending' ? 'Voir l’état de la vérification' : 'Corriger et renvoyer' ?> <span>→</span></a><?php else: ?><span class="card-note">Les outils de gestion s’ouvrent après l’approbation de votre entreprise.</span><?php endif; ?>
          </article>
        <?php endforeach; ?></div>
      </section>
    <?php endif; ?>
    <div class="workspace-bottom"><a href="entreprises.php">← SYNKRA Entreprises</a><a href="professional-enrollment.php">Mon inscription professionnelle</a></div>
  </main>
  <footer class="professional-footer"><span>SYNKRA · Imaginez · Créez · Grandissez</span></footer>
  <script>
    const lifecycleCopy = {
      unpublish: 'Mettre cette page hors ligne ? Son adresse, son design, vos espaces, vos clients et vos réservations sont conservés. Les nouvelles réservations s’arrêtent.',
      republish: 'Remettre en ligne la dernière version publiée ? Vos modifications privées restent non publiées.',
      archive: 'Archiver cette entreprise ? Les données et réservations sont conservées, les nouvelles réservations s’arrêtent. Ce n’est pas une suppression définitive.',
      restore: 'Restaurer cette entreprise hors ligne ? Sa page reste non publiée et vos espaces gardent leur état.'
    };
    document.querySelectorAll('.workspace-lifecycle-form').forEach((form) => form.addEventListener('submit', (event) => {
      const action = form.dataset.lifecycleAction;
      if (action === 'delete_draft') {
        const expected = form.dataset.businessName || '';
        const typed = window.prompt(`Supprimer définitivement ce brouillon ? Tapez exactement le nom de l’entreprise pour confirmer :\n\n${expected}`);
        if (typed !== expected) { event.preventDefault(); return; }
        form.querySelector('[name="confirm_business_name"]').value = typed;
        return;
      }
      if (!window.confirm(lifecycleCopy[action] || 'Confirmer cette action ?')) event.preventDefault();
    }));
    document.querySelectorAll('[data-copy-link]').forEach((button) => button.addEventListener('click', async () => {
      const url = new URL(button.dataset.copyLink, window.location.href).href;
      try { await navigator.clipboard.writeText(url); button.lastChild.textContent = ' Copié'; }
      catch (_) { const field=document.createElement('textarea'); field.value=url; field.style.position='fixed'; field.style.opacity='0'; document.body.append(field); field.select(); const copied=document.execCommand('copy'); field.remove(); button.lastChild.textContent=copied?' Copié':' Copiez l’adresse depuis le navigateur'; }
    }));
  </script>
  <?php require __DIR__ . '/templates/assistant-widget.php'; ?>
</body>
</html>
