<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/pro_page.php';
require_once __DIR__ . '/backend/business_site_settings.php';
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/status_page.php';
require_once __DIR__ . '/backend/business_verification.php';
require_once __DIR__ . '/backend/pro_overview.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');
$publicId = $_GET['business'] ?? '';
if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { synkra_render_status_page(404, t('Studio indisponible'), t('Cette page n’est pas disponible.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>'professional-workspace.php']]); }
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow, noarchive');
try {
    $db = auth_db();
    $db->beginTransaction();
    business_site_lock_editor_account($db, (int)$user['id'], false);
    $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
    $settingsRecord = business_site_locked_settings($db, $business);
    $settings = $settingsRecord['settings'];
    $hasSavedSettings = $settingsRecord['exists'];
    $isPublishedSite = $business['verification_status'] === 'approved';
    $isOnline = $isPublishedSite && $business['operational_status'] === 'active';
    $publishedSettings = null;
    $publishedHash = '';
    if ($isPublishedSite) {
        $publication = business_site_locked_publication($db, $business);
        $publishedSettings = $publication['settings'];
        $publishedHash = business_site_settings_hash($publishedSettings, (string)$business['display_name']);
    }
    $settingsHash = business_site_settings_hash($settings, (string)$business['display_name']);
    $defaults = business_site_default_settings_for_template((string)$business['display_name'], (string)($business['description'] ?? ''), (string)$business['template_key'], (string)$business['type_key']);
    $csrf = auth_csrf_token();
    $db->commit();
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    if ($e instanceof BusinessPublicationException && $e->httpStatus === 404) { synkra_render_status_page(404, t('Studio indisponible'), t('Ce compte ne peut pas modifier cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>'professional-workspace.php']]); }
    if ($e instanceof BusinessPublicationException && $e->httpStatus === 403) { synkra_render_status_page(403, t('Compte professionnel nécessaire'), t('Un compte professionnel actif et vérifié est nécessaire.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>'professional-workspace.php']], [], true, 'platform'); }
    error_log('SYNKRA website studio initialization failed: ' . $e->getMessage());
    http_response_code(503);
    synkra_render_status_page(503, t('Studio indisponible'), t('Le studio est momentanément indisponible. Réessayez.'), [['label'=>t('Réessayer'),'href'=>'professional-workspace.php'],['label'=>t('Ouvrir SYNKRA'),'href'=>'platform.php']]);
}
// La page se prépare après les documents légaux : sans eux, l'entreprise n'est pas créée.
if (business_verification_is_editable_status((string)$business['verification_status'])) {
    try {
        document_check_ensure_schema($db);
        $documentsReady = business_verification_documents_complete($db, $business);
    } catch (Throwable $e) {
        error_log('SYNKRA studio document check failed: ' . $e->getMessage());
        $documentsReady = false;
    }
    if (!$documentsReady) {
        $_SESSION['business_verification_notice'] = 'Terminez d’abord vos documents légaux : votre page s’ouvre juste après.';
        auth_redirect('business-verification.php?business=' . rawurlencode(strtolower($publicId)) . '#documents');
    }
}
$businessName = (string)$business['display_name'];
$trade = pro_trade((string)$business['type_key']);
$ownCover = business_media_cover((string)$business['public_id']);
$businessLabel = $businessName === 'New business draft' ? t('Entreprise sans nom') : $businessName;
?>
<!doctype html>
<html lang="<?= synkra_lang() ?>" dir="<?= synkra_dir() ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#163a5e"><meta name="robots" content="noindex,nofollow,noarchive">
  <title><?= te('Studio de votre page') ?> · <?= auth_h($businessLabel) ?> · SYNKRA</title>
  <link rel="icon" href="assets/platform/brand/logo-3d-128.png"><link rel="stylesheet" href="css/business-customization.css?v=shop2">
  <script defer src="assets/platform/vendor/gsap.min.js"></script><script defer src="js/business-customization.js?v=shop1"></script>
</head>
<body>
<div class="studio-shell" data-business-studio data-business="<?= auth_h((string)$business['public_id']) ?>" data-csrf="<?= auth_h($csrf) ?>" data-has-saved-settings="<?= $hasSavedSettings ? 'true' : 'false' ?>">
  <header class="studio-toolbar">
    <div class="studio-brand"><img src="assets/platform/brand/logo-3d-128.png" alt=""><div class="studio-identity"><strong><?= auth_h($businessLabel) ?></strong><span><?= te('Studio de votre page') ?> <span class="studio-status" id="studio-save-status" aria-live="polite"><?= te('Tout est enregistré') ?></span></span></div></div>
    <div class="studio-toolbar-center" role="group" aria-label="<?= te('Taille de l’aperçu') ?>"><button class="studio-device" type="button" data-preview-device="desktop" aria-pressed="true"><?= te('Ordinateur') ?></button><button class="studio-device" type="button" data-preview-device="tablet" aria-pressed="false"><?= te('Tablette') ?></button><button class="studio-device" type="button" data-preview-device="mobile" aria-pressed="false"><?= te('Téléphone') ?></button></div>
  <div class="studio-toolbar-actions"><?= synkra_lang_switch() ?><a class="studio-back" href="professional-workspace.php">← <?= te('Espace pro') ?></a><button class="studio-toolbar-button" id="studio-preview" type="button"><?= te('Aperçu') ?></button><?php if ($isOnline): ?><button class="studio-toolbar-button" id="studio-view-live" type="button"><?= te('Voir ma page') ?> ↗</button><?php endif; ?><?php if ($isPublishedSite): ?><button class="studio-toolbar-button" id="studio-discard" type="button" disabled><?= te('Annuler') ?></button><button class="studio-toolbar-button studio-publish" id="studio-publish" type="button"><?= te('Publier') ?></button><?php endif; ?><button class="studio-save" id="studio-save" type="submit" form="studio-controls"><?= te('Enregistrer') ?></button></div>
  </header>
  <main class="studio-main" data-published-site="<?= $isPublishedSite ? 'true' : 'false' ?>" data-site-online="<?= $isOnline ? 'true' : 'false' ?>" data-settings-hash="<?= auth_h($settingsHash) ?>" data-published-hash="<?= auth_h($publishedHash) ?>" data-live-url="<?= $isOnline ? auth_h('site.php?business=' . rawurlencode((string)$business['public_id'])) : '' ?>">
    <aside class="studio-sidebar" aria-label="<?= te('Réglages de la page') ?>">
      <div class="studio-sidebar-head"><p class="studio-kicker"><?= te('Studio de votre page') ?></p><h1><?= te('Créez votre page.') ?></h1><p><?= te('Changez le design : l’aperçu se met à jour tout de suite.') ?></p></div>
      <nav class="studio-shop-links" aria-label="<?= te('Ma boutique') ?>"><a href="business-photos.php?business=<?= rawurlencode((string)$business['public_id']) ?>"><strong><?= te('Mes photos') ?></strong><span><?= te('Couverture, galerie et prestations') ?></span></a><a href="<?= auth_h($trade['catalog']) ?>?business=<?= rawurlencode((string)$business['public_id']) ?>"><strong><?= te($trade['catalog_label']) ?></strong><span><?= te('Noms, textes, prix et options') ?></span></a></nav>
      <form id="studio-controls" novalidate>
        <details class="studio-group" open><summary><?= te('Nom et haut de page') ?></summary><div class="studio-fields">
          <div class="studio-field"><label for="brand-name"><?= te('Nom de l’entreprise') ?></label><input id="brand-name" name="business_name" data-path="business_name" type="text" maxlength="150" required></div>
          <div class="studio-field"><label for="brand-tagline"><?= te('Slogan') ?></label><input id="brand-tagline" name="tagline" data-path="tagline" type="text" maxlength="120" required></div>
          <div class="studio-inline"><div class="studio-field"><label for="brand-logo"><?= te('Logo') ?></label><select id="brand-logo" name="logo" data-path="logo"><option value="text"><?= te('Nom écrit') ?></option><option value="ribbon"><?= te('Ruban SYNKRA') ?></option><option value="initial"><?= te('Initiale') ?></option></select></div><div class="studio-field"><label for="hero-image"><?= te('Grande photo') ?></label><select id="hero-image"<?= $ownCover !== null ? ' disabled' : '' ?><?= business_media_uses_library((string)$business['public_id']) ? '' : ' hidden' ?> name="hero_image" data-path="hero.image"><?php if ($business['type_key'] !== 'coworking'): foreach ([$business['type_key'] => 'Photo du métier', 'marrakech-patio-riad' => 'Patio de riad', 'marrakech-table-terrasse' => 'Terrasse', 'tanger-terrasse-port' => 'Vue sur le port'] + [(string)$settings['hero']['image'] => 'Photo actuelle'] as $key => $label): ?><option value="<?= auth_h((string)$key) ?>"><?= te($label) ?></option><?php endforeach; else: ?><option value="hero-morocco"><?= te('Architecture marocaine') ?></option><option value="open-work"><?= te('Espace ouvert') ?></option><option value="library"><?= te('Bibliothèque') ?></option><option value="boardroom"><?= te('Salle du conseil') ?></option><option value="executive-room"><?= te('Bureau de direction') ?></option><option value="huddle-room"><?= te('Petite salle') ?></option><option value="creative"><?= te('Studio créatif') ?></option><option value="salle-ecran-conference"><?= te('Salle avec écran') ?></option><option value="salle-direction-vue"><?= te('Bureau avec vue') ?></option><option value="salle-reunion-lumineuse"><?= te('Salle lumineuse') ?></option><option value="salle-conseil-bois"><?= te('Salle en bois') ?></option><option value="salle-formation-informatique"><?= te('Salle de formation') ?></option><?php endif; ?></select><small><a href="business-photos.php?business=<?= rawurlencode((string)$business['public_id']) ?>"><?= te($ownCover !== null ? 'Votre photo est affichée. La changer' : 'Mettre ma propre photo') ?></a></small></div></div>
          <div class="studio-field"><label for="hero-headline"><?= te('Grand titre') ?></label><input id="hero-headline" name="headline" data-path="hero.headline" type="text" maxlength="110" required></div>
          <div class="studio-field"><label for="hero-description"><?= te('Texte de présentation') ?></label><textarea id="hero-description" name="hero_description" data-path="hero.description" maxlength="350" rows="3" required></textarea></div>
          <div class="studio-field"><label for="hero-cta"><?= te('Texte du bouton') ?></label><input id="hero-cta" name="cta" data-path="hero.cta" type="text" maxlength="40" required></div>
        </div></details>
        <details class="studio-group" open><summary><?= te('Couleurs') ?></summary><div class="studio-fields"><div class="studio-palettes" role="group" aria-label="<?= te('Couleurs prêtes') ?>"><?php foreach ([['Bleu nuit', '{"primary": "#1f3a5f", "secondary": "#d9a441", "background": "#f8f5ef", "text": "#29231f", "accent": "#8c72c6"}'], ['Majorelle', '{"primary": "#3b4cc0", "secondary": "#f0b429", "background": "#f5f7ff", "text": "#1b2140", "accent": "#e2725b"}'], ['Terracotta', '{"primary": "#a8472a", "secondary": "#e0a458", "background": "#fdf6f0", "text": "#3a241c", "accent": "#2f7f79"}'], ['Vert menthe', '{"primary": "#1f6b4f", "secondary": "#c9a227", "background": "#f3f9f5", "text": "#1c2b24", "accent": "#d9734e"}'], ['Rose de Kelaa', '{"primary": "#a83a63", "secondary": "#d8a48f", "background": "#fdf4f6", "text": "#35202a", "accent": "#6b7fb3"}'], ['Safran', '{"primary": "#8a5a00", "secondary": "#c0392b", "background": "#fffaf0", "text": "#33270f", "accent": "#2d6a8e"}']] as [$paletteName, $paletteJson]): ?><button type="button" class="studio-palette" data-palette="<?= auth_h($paletteJson) ?>"><span aria-hidden="true"><?php foreach (json_decode($paletteJson, true) as $swatch): ?><i style="background:<?= auth_h($swatch) ?>"></i><?php endforeach; ?></span><?= te($paletteName) ?></button><?php endforeach; ?></div><div class="studio-color-grid">
          <label class="studio-color"><input type="color" name="primary" data-path="palette.primary" aria-label="<?= te('Couleur principale') ?>"><span><?= te('Principale') ?></span></label><label class="studio-color"><input type="color" name="secondary" data-path="palette.secondary" aria-label="<?= te('Couleur secondaire') ?>"><span><?= te('Secondaire') ?></span></label><label class="studio-color"><input type="color" name="background" data-path="palette.background" aria-label="<?= te('Couleur du fond') ?>"><span><?= te('Fond') ?></span></label><label class="studio-color"><input type="color" name="text" data-path="palette.text" aria-label="<?= te('Couleur du texte') ?>"><span><?= te('Texte') ?></span></label><label class="studio-color"><input type="color" name="accent" data-path="palette.accent" aria-label="<?= te('Couleur d’accent') ?>"><span><?= te('Accent') ?></span></label>
        </div><small><?= te('Ces couleurs s’appliquent à toute la page.') ?></small></div></details>
        <details class="studio-group" open><summary><?= te('Style et écriture') ?></summary><div class="studio-fields">
          <div class="studio-field"><label for="theme"><?= te('Style') ?></label><select id="theme" name="theme" data-path="theme"><option value="modern"><?= te('Moderne · clair et équilibré') ?></option><option value="elegant"><?= te('Élégant · encadré') ?></option><option value="minimal"><?= te('Simple · calme et aéré') ?></option><option value="dark"><?= te('Sombre · ambiance cinéma') ?></option></select></div>
          <div class="studio-field"><label for="font-pair"><?= te('Écriture') ?></label><select id="font-pair" name="font_pair" data-path="font_pair"><option value="playfair-dm"><?= te('Titres classiques, textes modernes') ?></option><option value="georgia-system"><?= te('Georgia et texte simple') ?></option><option value="system-serif"><?= te('Palatino et Arial') ?></option><option value="system-sans"><?= te('Tout en écriture simple') ?></option></select><small><?= te('L’aperçu fonctionne aussi sans connexion.') ?></small></div>
        </div></details>
        <details class="studio-group"><summary><?= te('Menu et catalogue') ?></summary><div class="studio-fields">
          <div class="studio-inline"><div class="studio-field"><label for="navigation"><?= te('Menu') ?></label><select id="navigation" name="navigation" data-path="layout.navigation"><option value="split"><?= te('Séparé') ?></option><option value="centered"><?= te('Centré') ?></option><option value="minimal"><?= te('Simple') ?></option></select></div><div class="studio-field"><label for="density"><?= te('Espacement') ?></label><select id="density" name="density" data-path="layout.density"><option value="comfortable"><?= te('Confortable') ?></option><option value="compact"><?= te('Serré') ?></option></select></div></div>
          <div class="studio-inline"><div class="studio-field"><label for="card-style"><?= te('Cartes des prestations') ?></label><select id="card-style" name="card_style" data-path="layout.card_style"><option value="image"><?= te('Grande photo') ?></option><option value="editorial"><?= te('Magazine') ?></option></select></div><div class="studio-field"><label for="footer-style"><?= te('Bas de page') ?></label><select id="footer-style" name="footer" data-path="layout.footer"><option value="dark"><?= te('Sombre') ?></option><option value="light"><?= te('Clair') ?></option></select></div></div>
          <fieldset class="studio-field studio-check-field"><legend><?= te('Parties visibles') ?></legend><div class="studio-checks"><label class="studio-check"><input type="checkbox" name="show_resources" data-path="layout.show_resources"> <?= te('Prestations') ?></label><label class="studio-check"><input type="checkbox" name="show_about" data-path="layout.show_about"> <?= te('À propos') ?></label><label class="studio-check"><input type="checkbox" name="show_contact" data-path="layout.show_contact"> <?= te('Contact') ?></label></div></fieldset>
        </div></details>
        <?php if ($isPublishedSite): ?><p class="studio-reset-copy studio-publish-note"><?= $isOnline ? t('Les clients voient l’ancien design tant que vous n’avez pas publié.') : t('Votre page est hors ligne. Publier le design ne la remet pas en ligne.') ?></p><?php endif; ?>
        <details class="studio-group"><summary><?= te('Recommencer le design') ?></summary><div class="studio-fields"><p class="studio-reset-copy"><?= te('Revenir au design de départ. Rien n’est enregistré tant que vous ne cliquez pas sur « Enregistrer ».') ?></p><button type="button" class="studio-reset" id="studio-reset"><?= te('Revenir au départ') ?></button></div></details>
      </form>
    </aside>
    <section class="studio-stage" aria-label="<?= te('Aperçu privé de la page') ?>">
      <div class="studio-stage-top"><span class="studio-preview-note"><?= te('Aperçu privé · rien n’est publié') ?></span><span class="studio-device-size" id="studio-device-size"><?= te('Écran d’ordinateur') ?></span></div>
      <div class="studio-frame-wrap" data-device="desktop"><iframe id="site-preview-frame" class="studio-frame" title="<?= te('Aperçu privé de votre page') ?>" src="business-site-preview.php?business=<?= rawurlencode((string)$business['public_id']) ?>" sandbox="allow-scripts allow-same-origin" referrerpolicy="no-referrer"></iframe></div>
    </section>
  </main>
</div>
<div class="studio-toast" id="studio-toast" role="status" aria-live="polite"></div>
<script id="studio-settings" type="application/json"><?= json_encode($settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<script id="studio-defaults" type="application/json"><?= json_encode($defaults, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<script id="studio-published-settings" type="application/json"><?= json_encode($publishedSettings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
</body>
</html>
