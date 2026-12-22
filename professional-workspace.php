<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/pro_page.php';
require_once __DIR__ . '/backend/business_verification.php';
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
    $overviews = [];
    if ($drafts) document_check_ensure_schema($db);
    $progress = [];
    foreach ($drafts as $draft) {
        $full = business_verification_business_id($db, $userId, (string)$draft['public_id']);
        $checks = business_verification_completeness($db, $full);
        $progress[(int)$draft['id']] = ['details' => business_details_complete($full), 'documents' => business_verification_documents_complete($db, $full),
            'done' => count(array_filter($checks, static fn(array $c): bool => $c[1])), 'total' => count($checks)];
    }
    if ($isOwner) {
        foreach ($businesses as $business) if ($business['verification_status'] === 'approved') $overviews[(int)$business['id']] = pro_overview($db, $business);
        foreach ($businesses as $business) {
            $source = empty($business['published_at']) ? 'saved' : 'published';
            $readinessByBusiness[(int)$business['id']] = business_operational_readiness($db, $business, $source);
        }
    }
} catch (Throwable $e) {
    error_log('SYNKRA professional workspace load failed: ' . $e->getMessage());
    http_response_code(503);
    exit(te('L’espace professionnel est momentanément indisponible. Réessayez dans un instant.'));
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
        . '<button type="submit" class="card-action lifecycle-action">' . te($label) . '</button></form>';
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
$total = pro_overview_total($overviews);
$reviewed = array_filter($overviews, static fn(array $o): bool => $o['rating'] !== null);
$reviewCount = array_sum(array_column($reviewed, 'reviews'));
$rating = $reviewCount > 0 ? array_sum(array_map(static fn(array $o): float => $o['rating'] * $o['reviews'], $reviewed)) / $reviewCount : null;
$hasBusiness = $drafts !== [] || $businesses !== [];
pro_page_start('Espace pro', '', ['css/assistant.css?v=ia1'], ['js/assistant.js?v=ia2']);
?>
  <main class="professional-main workspace-main">
    <div class="workspace-heading"><div><h1><?= te('Bienvenue, %s.', trim((string)$user['first_name'])) ?></h1><p class="lead"><?= te($total['pending'] > 0 ? 'Des clients attendent votre réponse.' : ($hasBusiness ? 'Voici votre activité du moment.' : 'Créez votre entreprise, ajoutez vos documents, préparez votre page : tout se fait ici.')) ?></p></div><a class="primary create-business" href="business-onboarding.php"><?= te($hasBusiness ? 'Créer une autre entreprise' : 'Créer une entreprise') ?> <span>+</span></a></div>
    <?php if ($notice !== ''): ?><p class="feedback success" role="status"><?= te($notice) ?></p><?php endif; ?>
    <?php if ($publicationError !== ''): ?><p class="feedback error" role="alert"><?= te($publicationError) ?></p><?php endif; ?>
    <?php if ($lifecycleNotice !== ''): ?><p class="feedback success" role="status"><?= te($lifecycleNotice) ?></p><?php endif; ?>
    <?php if ($lifecycleError !== ''): ?><p class="feedback error" role="alert"><?= te($lifecycleError) ?></p><?php endif; ?>
    <?php if (!$drafts && !$businesses): ?>
      <section class="workspace-empty"><div class="empty-mark" aria-hidden="true"><img src="assets/platform/brand/logo-3d-128.png" alt=""></div><div><p class="eyebrow"><?= te('Pour commencer') ?></p><h2><?= te('Votre prochain business commence ici.') ?></h2><p><?= te('Choisissez votre métier, enregistrez un brouillon privé et revenez quand vous voulez.') ?></p><a class="primary" href="business-onboarding.php"><?= te('Créer ma première entreprise') ?> <?= pro_arrow() ?></a></div></section>
    <?php endif; ?>

    <?php if ($overviews): $peak = max(1, max($total['days'])); ?>
      <section aria-label="<?= te('Votre activité') ?>">
        <div class="pro-figures">
          <div class="pro-figure <?= $total['pending'] > 0 ? 'is-urgent' : '' ?>"><strong><?= $total['pending'] ?></strong><span><?= te('à confirmer') ?></span></div>
          <div class="pro-figure"><strong><?= $total['today'] ?></strong><span><?= te('aujourd’hui') ?></span></div>
          <div class="pro-figure"><strong><bdi><?= auth_h(pro_money($total['revenue'])) ?></bdi></strong><span><?= te('réservé et confirmé ce mois') ?></span></div>
          <div class="pro-figure"><strong><?= $rating !== null ? number_format($rating, 1, ',', '') . ' / 5' : '—' ?></strong><span><?= $rating !== null ? te('sur %d avis', $reviewCount) : te('pas encore d’avis') ?></span></div>
        </div>
        <div class="pro-panels">
          <div class="pro-panel"><h2><?= te('Les 7 prochains jours') ?></h2><ul class="pro-week"><?php foreach ($total['days'] as $day => $count): ?><li><div><b><?= $count ?: '' ?></b><i style="height:<?= round(105 * $count / $peak) ?>px"></i></div><span><?= auth_h(pro_date(new DateTimeImmutable($day))) ?></span></li><?php endforeach; ?></ul></div>
          <div class="pro-panel"><h2><?= te('À venir') ?></h2><?php if ($total['next']): ?><ul class="pro-next"><?php foreach ($total['next'] as $next): ?><li><div><strong><?= te($next['title']) ?></strong><span><?= auth_h($next['client']) ?><?= count($overviews) > 1 ? ' · ' . auth_h($next['business']) : '' ?></span></div><div><strong><?= auth_h(pro_date($next['at'], $next['has_time'])) ?></strong><span><?= te($next['pending'] ? 'À confirmer' : 'Confirmé') ?></span></div></li><?php endforeach; ?></ul>
            <?php else: ?><p class="card-note"><?= te('Aucune réservation à venir. Partagez le lien de votre page pour recevoir vos premières demandes.') ?></p><?php endif; ?></div>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($drafts): ?>
      <section class="workspace-section" aria-labelledby="drafts-title"><div class="section-heading"><div><p class="eyebrow"><?= te('En préparation') ?></p><h2 id="drafts-title"><?= te('Mes entreprises en préparation') ?></h2></div><span class="section-count"><?= count($drafts) ?></span></div>
        <div class="workspace-grid"><?php foreach ($drafts as $business): $draftName = $business['display_name'] === 'New business draft' ? t('Entreprise sans nom') : (string)$business['display_name']; ?>
          <?php $p = $progress[(int)$business['id']]; $id = rawurlencode((string)$business['public_id']);
            [$nextLabel, $nextLink] = !$p['details'] ? ['Compléter les informations', "business-onboarding.php?draft={$id}&step=details"] : (!$p['documents'] ? ['Ajouter les documents légaux', "business-verification.php?business={$id}#documents"]
                : ($p['done'] < $p['total'] ? ['Terminer le dossier', "business-verification.php?business={$id}#envoi"] : ['Envoyer le dossier', "business-verification.php?business={$id}#envoi"])); ?>
          <article class="workspace-card draft-card"><div class="card-topline"><span class="status-pill status-pending"><?= te('Création non terminée') ?></span><span class="card-category"><?= te((string)$business['category']) ?></span></div><h3><?= auth_h($draftName) ?></h3><p><?= auth_h((string)($business['city'] ?? t('Ville à compléter'))) ?></p>
            <div class="pro-progress" aria-hidden="true"><i style="width:<?= round(100 * $p['done'] / $p['total']) ?>%"></i></div><p class="card-note"><?= te('%d étapes sur %d.', $p['done'], $p['total']) ?> <?= te($p['documents'] ? 'Vos documents sont acceptés.' : 'L’entreprise sera créée après vos documents légaux.') ?></p>
            <a class="card-action card-action-studio" href="<?= auth_h($nextLink) ?>"><?= te($nextLabel) ?> <?= pro_arrow() ?></a>
             <?php if ($p['documents']): ?><a class="card-action" href="business-photos.php?business=<?= $id ?>"><?= te('Mes photos') ?> <?= pro_arrow() ?></a><a class="card-action" href="business-customization.php?business=<?= $id ?>"><?= te('Ouvrir le studio de ma page') ?> <?= pro_arrow() ?></a><?php endif; ?>
            <?php if ((int)$business['resource_count'] === 0 && (int)$business['reservation_count'] === 0 && (int)$business['document_count'] === 0 && (int)$business['review_count'] === 0 && !$business['published_at']): ?><details class="workspace-action-menu"><summary><?= te('Plus d’actions') ?></summary><div class="workspace-action-list"><?= $lifecycleForm($business, 'delete_draft', 'Supprimer ce brouillon', auth_csrf_token()) ?></div></details><?php endif; ?></article>
        <?php endforeach; ?></div>
      </section>
    <?php endif; ?>

    <?php if ($businesses): ?>
      <section class="workspace-section" aria-labelledby="businesses-title"><div class="section-heading"><div><p class="eyebrow"><?= te('Mes entreprises') ?></p><h2 id="businesses-title"><?= te('Entreprises') ?></h2></div><span class="section-count"><?= count($businesses) ?></span></div>
        <div class="workspace-grid"><?php foreach ($businesses as $business): $trade = pro_trade((string)$business['type_key']); ?>
          <?php $designChanged = $hasUnpublishedDesign($business); $published = !empty($business['published_at']); $approved = $business['verification_status'] === 'approved'; $online = $approved && $business['operational_status'] === 'active' && $published; $offlinePublished = $approved && $business['operational_status'] === 'inactive' && $published; ?>
          <article class="workspace-card"><div class="card-topline"><span class="status-pill status-<?= auth_h($online ? 'approved' : (string)$business['verification_status']) ?>"><?= te($online ? 'En ligne' : ($offlinePublished ? 'Hors ligne' : $statusLabel((string)$business['verification_status']))) ?></span><span class="card-category"><?= te((string)$business['category']) ?></span></div><h3><?= auth_h((string)$business['display_name']) ?></h3><p><?= auth_h((string)($business['city'] ?? t('Ville à compléter'))) ?><?= $business['operational_status'] === 'active' ? ' · ' . te('Active') : ' · ' . te($statusLabel((string)$business['operational_status'])) ?></p>
            <?php if ($isOwner && isset($readinessByBusiness[(int)$business['id']]) && !($published && $readinessByBusiness[(int)$business['id']]['can_publish'])): $readiness = $readinessByBusiness[(int)$business['id']]; $readinessLinks = ['photos'=>'business-photos.php?business='.rawurlencode((string)$business['public_id']),'business_information'=>'business-settings.php?business='.rawurlencode((string)$business['public_id']).'#business-information','configuration'=>'business-customization.php?business='.rawurlencode((string)$business['public_id']),'opening_hours'=>'business-settings.php?business='.rawurlencode((string)$business['public_id']).'#opening-hours','resources'=>$trade['catalog'].'?business='.rawurlencode((string)$business['public_id']),'approval'=>'business-verification.php?business='.rawurlencode((string)$business['public_id'])]; ?>
              <section class="workspace-readiness" aria-label="<?= te('Ce qu’il reste à faire') ?>"><h4><?= te('Avant la publication') ?></h4><ul>
                <?php foreach ($readiness['items'] as $key => $item): $isComplete = (bool)$item['complete']; $isAdvisory = !(bool)$item['required'] && !$isComplete; ?>
                  <li class="<?= $isComplete ? 'readiness-complete' : ($isAdvisory ? 'readiness-advisory' : 'readiness-needed') ?>"><span class="readiness-check" aria-hidden="true"><?= $isComplete ? '✓' : ($isAdvisory ? '·' : '!') ?></span><div><strong><?= te((string)$item['label']) ?> · <?= te($isComplete ? 'Fait' : ($isAdvisory ? 'Conseillé' : 'À faire')) ?></strong><p><?= auth_h((string)$item['detail']) ?></p><?php if (!$isComplete && isset($readinessLinks[$key])): ?><a href="<?= auth_h($readinessLinks[$key]) ?>"><?= te('Compléter') ?> <span aria-hidden="true">→</span></a><?php endif; ?></div></li>
                <?php endforeach; ?>
              </ul><?php if (!$readiness['can_publish'] && !$published): ?><p class="readiness-blocked-note"><?= te('La publication sera possible quand tous les points ci-dessus seront faits.') ?></p><?php endif; ?></section>
            <?php endif; ?>
            <?php if ($isOwner && isset($overviews[(int)$business['id']])): $o = $overviews[(int)$business['id']]; $id = rawurlencode((string)$business['public_id']); ?>
              <div class="pro-card-figures"><div><strong><?= $o['pending'] ?></strong><span><?= te('à confirmer') ?></span></div><div><strong><?= $o['week'] ?></strong><span><?= te('cette semaine') ?></span></div><div><strong><?= $o['offers'] ?></strong><span><?= te('prestations') ?></span></div></div>
              <div class="pro-tools"><a class="card-action" href="<?= auth_h($trade['catalog']) ?>?business=<?= $id ?>"><?= te($trade['catalog_label']) ?></a><a class="card-action" href="business-photos.php?business=<?= $id ?>"><?= te('Mes photos') ?></a><a class="card-action" href="business-settings.php?business=<?= $id ?>"><?= te('Infos et horaires') ?></a>
                <a class="card-action" href="modules/21-crm/customers.php?business=<?= $id ?>"><?= te('Mes clients') ?></a><a class="card-action" href="modules/14-reviews/manage.php?business=<?= $id ?>"><?= te('Avis reçus') ?></a>
                <a class="card-action" href="modules/12-promo-codes/manage.php?business=<?= $id ?>"><?= te('Codes promo') ?></a><a class="card-action" href="business-analytics.php?business=<?= $id ?>"><?= te('Statistiques') ?></a></div>
            <?php endif; ?>
            <?php if ($isOwner && $online): ?>
              <a class="card-action card-action-studio" href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te('Personnaliser ma page') ?> <span>✦</span></a>
              <a class="card-action" href="site.php?business=<?= rawurlencode((string)$business['public_id']) ?>" target="_blank" rel="noopener noreferrer"><?= te('Voir ma page') ?> <span>↗</span></a>
              <button class="card-action workspace-copy-link" type="button" data-copy-link="site.php?business=<?= auth_h((string)$business['public_id']) ?>"><?= te('Copier le lien de ma page') ?> <span aria-hidden="true">⧉</span></button>
              <a class="card-action" href="<?= auth_h($trade['manage']) ?>?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te($trade['manage_label']) ?> <?= pro_arrow() ?></a>
              <span class="card-note"><?= te('Publiée le') ?> <?= auth_h((new DateTimeImmutable((string)$business['published_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Casablanca'))->format('d/m/Y')) ?></span>
              <span class="card-note"><?= te($designChanged ? 'Des modifications de design sont enregistrées mais pas encore publiées.' : 'Toutes vos modifications sont en ligne.') ?></span>
              <details class="workspace-action-menu"><summary><?= te('Autres actions') ?></summary><div class="workspace-action-list"><?= $lifecycleForm($business,'unpublish','Mettre la page hors ligne',auth_csrf_token()) ?><?= $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $offlinePublished): ?>
              <a class="card-action card-action-studio" href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te('Personnaliser la page hors ligne') ?> <span>✦</span></a>
              <a class="card-action" href="<?= auth_h($trade['manage']) ?>?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te($trade['manage_label']) ?> <?= pro_arrow() ?></a>
              <span class="card-note"><?= te('La dernière version publiée reste disponible pour une remise en ligne. Les modifications privées ne sont pas publiées.') ?></span>
              <details class="workspace-action-menu"><summary><?= te('Autres actions') ?></summary><div class="workspace-action-list"><?= $lifecycleForm($business,'republish','Remettre la page en ligne',auth_csrf_token()) ?><?= $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $approved && $business['operational_status'] === 'archived'): ?>
              <a class="card-action" href="<?= auth_h($trade['manage']) ?>?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te('Voir l’historique') ?> <?= pro_arrow() ?></a>
              <span class="card-note"><?= te('La restauration remet l’entreprise hors ligne. Les espaces et les réservations sont conservés.') ?></span>
              <details class="workspace-action-menu"><summary><?= te('Autres actions') ?></summary><div class="workspace-action-list"><?= $lifecycleForm($business,'restore','Restaurer (hors ligne)',auth_csrf_token()) ?></div></details>
            <?php elseif ($isOwner && $business['verification_status'] === 'suspended'): ?>
              <a class="card-action" href="<?= auth_h($trade['manage']) ?>?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te('Historique des réservations') ?> <?= pro_arrow() ?></a>
              <span class="card-note"><?= te('Cette entreprise est suspendue par l’administration SYNKRA. Les actions sont indisponibles.') ?></span>
            <?php elseif ($isOwner && $approved && !$published && in_array($business['operational_status'], ['active','inactive'], true)): ?>
              <form method="post" action="business-publish.php" class="workspace-publish-form"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= auth_h((string)$business['public_id']) ?>"><button class="card-action" type="submit"><?= te('Publier ma page') ?> <span>↗</span></button></form>
              <a class="card-action" href="<?= auth_h($trade['manage']) ?>?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te($trade['manage_label']) ?> <?= pro_arrow() ?></a>
              <span class="card-note"><?= te('Pour publier, renseignez les horaires des sept jours, avec au moins un jour ouvert. Les réservations s’ouvrent dès qu’un espace est actif.') ?></span>
              <details class="workspace-action-menu"><summary><?= te('Autres actions') ?></summary><div class="workspace-action-list"><?= $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) ?></div></details>
            <?php elseif (in_array($business['verification_status'], ['pending','rejected'], true)): ?><?php if($business['verification_status']==='rejected' && trim((string)($business['review_notes']??''))!==''): ?><p class="card-note rejection-explanation"><?= nl2br(auth_h((string)$business['review_notes'])) ?></p><?php endif; ?><a class="card-action" href="business-verification.php?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te($business['verification_status'] === 'pending' ? 'Voir l’état de la vérification' : 'Corriger et renvoyer') ?> <?= pro_arrow() ?></a><?php else: ?><span class="card-note"><?= te('Les outils de gestion s’ouvrent après l’approbation de votre entreprise.') ?></span><?php endif; ?>
          </article>
        <?php endforeach; ?></div>
      </section>
    <?php endif; ?>
    <div class="workspace-bottom"><a href="entreprises.php"><?= te('SYNKRA Entreprises') ?></a><a href="professional-enrollment.php"><?= te('Mon inscription professionnelle') ?></a></div>
  </main>
  <?php $js = static fn(string $fr): string => json_encode(t($fr), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>
  <script>
    const lifecycleCopy = {
      unpublish: <?= $js('Mettre cette page hors ligne ? Son adresse, son design, vos espaces, vos clients et vos réservations sont conservés. Les nouvelles réservations s’arrêtent.') ?>,
      republish: <?= $js('Remettre en ligne la dernière version publiée ? Vos modifications privées restent non publiées.') ?>,
      archive: <?= $js('Archiver cette entreprise ? Les données et réservations sont conservées, les nouvelles réservations s’arrêtent. Ce n’est pas une suppression définitive.') ?>,
      restore: <?= $js('Restaurer cette entreprise hors ligne ? Sa page reste non publiée et vos espaces gardent leur état.') ?>
    };
    document.querySelectorAll('.workspace-lifecycle-form').forEach((form) => form.addEventListener('submit', (event) => {
      const action = form.dataset.lifecycleAction;
      if (action === 'delete_draft') {
        const expected = form.dataset.businessName || '';
        const typed = window.prompt(<?= $js('Supprimer définitivement ce brouillon ? Tapez exactement le nom de l’entreprise pour confirmer :') ?> + '\n\n' + expected);
        if (typed !== expected) { event.preventDefault(); return; }
        form.querySelector('[name="confirm_business_name"]').value = typed;
        return;
      }
      if (!window.confirm(lifecycleCopy[action] || <?= $js('Confirmer cette action ?') ?>)) event.preventDefault();
    }));
    document.querySelectorAll('[data-copy-link]').forEach((button) => button.addEventListener('click', async () => {
      const url = new URL(button.dataset.copyLink, window.location.href).href;
      try { await navigator.clipboard.writeText(url); button.lastChild.textContent = <?= $js('Copié') ?>; }
      catch (_) { const field=document.createElement('textarea'); field.value=url; field.style.position='fixed'; field.style.opacity='0'; document.body.append(field); field.select(); const copied=document.execCommand('copy'); field.remove(); button.lastChild.textContent=copied ? <?= $js('Copié') ?> : <?= $js('Copiez l’adresse depuis le navigateur') ?>; }
    }));
  </script>
  <?php require __DIR__ . '/templates/assistant-widget.php'; ?>
<?php pro_page_end();
