<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/business_site_settings.php';
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');
$publicId = $_GET['business'] ?? '';
if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { synkra_render_status_page(404, 'Studio unavailable', 'This editable business website is not available.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']]); }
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
    $defaults = business_site_default_settings_for_template((string)$business['display_name'], (string)($business['description'] ?? ''), (string)$business['template_key']);
    $csrf = auth_csrf_token();
    $db->commit();
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    if ($e instanceof BusinessPublicationException && $e->httpStatus === 404) { synkra_render_status_page(404, 'Studio unavailable', 'This website is not available for editing by this account.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']]); }
    if ($e instanceof BusinessPublicationException && $e->httpStatus === 403) { synkra_render_status_page(403, 'Professional access required', 'An active, verified professional account with the correct permissions is required.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']], [], true, 'platform'); }
    error_log('SYNKRA website studio initialization failed: ' . $e->getMessage());
    http_response_code(503);
    synkra_render_status_page(503, 'Website studio unavailable', 'The website studio is temporarily unavailable. Please try again.', [['label'=>'Try again','href'=>'professional-workspace.php'],['label'=>'Open SYNKRA','href'=>'platform.php']]);
}
$businessName = (string)$business['display_name'];
$businessLabel = $businessName === 'New business draft' ? 'Untitled business' : $businessName;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#163a5e"><meta name="robots" content="noindex,nofollow,noarchive">
  <title>Website studio · <?= auth_h($businessLabel) ?> · SYNKRA</title>
  <link rel="icon" href="assets/platform/brand/logo-3d-128.png"><link rel="stylesheet" href="css/business-customization.css?v=chaouen4">
  <script defer src="assets/platform/vendor/gsap.min.js"></script><script defer src="js/business-customization.js?v=523"></script>
</head>
<body>
<div class="studio-shell" data-business-studio data-business="<?= auth_h((string)$business['public_id']) ?>" data-csrf="<?= auth_h($csrf) ?>" data-has-saved-settings="<?= $hasSavedSettings ? 'true' : 'false' ?>">
  <header class="studio-toolbar">
    <div class="studio-brand"><img src="assets/platform/brand/logo-3d-128.png" alt=""><div class="studio-identity"><strong><?= auth_h($businessLabel) ?></strong><span>Reservation Studio <span class="studio-status" id="studio-save-status" aria-live="polite">All changes saved</span></span></div></div>
    <div class="studio-toolbar-center" role="group" aria-label="Preview size"><button class="studio-device" type="button" data-preview-device="desktop" aria-pressed="true">Desktop</button><button class="studio-device" type="button" data-preview-device="tablet" aria-pressed="false">Tablet</button><button class="studio-device" type="button" data-preview-device="mobile" aria-pressed="false">Mobile</button></div>
  <div class="studio-toolbar-actions"><a class="studio-back" href="professional-workspace.php">← Workspace</a><button class="studio-toolbar-button" id="studio-preview" type="button">Preview</button><?php if ($isOnline): ?><button class="studio-toolbar-button" id="studio-view-live" type="button">View live ↗</button><?php endif; ?><?php if ($isPublishedSite): ?><button class="studio-toolbar-button" id="studio-discard" type="button" disabled>Discard</button><button class="studio-toolbar-button studio-publish" id="studio-publish" type="button">Publish changes</button><?php endif; ?><button class="studio-save" id="studio-save" type="submit" form="studio-controls">Save changes</button></div>
  </header>
  <main class="studio-main" data-published-site="<?= $isPublishedSite ? 'true' : 'false' ?>" data-site-online="<?= $isOnline ? 'true' : 'false' ?>" data-settings-hash="<?= auth_h($settingsHash) ?>" data-published-hash="<?= auth_h($publishedHash) ?>" data-live-url="<?= $isOnline ? auth_h('site.php?business=' . rawurlencode((string)$business['public_id'])) : '' ?>">
    <aside class="studio-sidebar" aria-label="Website customization controls">
      <div class="studio-sidebar-head"><p class="studio-kicker">RESERVATION STUDIO</p><h1>Shape your website.</h1><p>Adjust the design and see the private preview update as you work.</p></div>
      <form id="studio-controls" novalidate>
        <details class="studio-group" open><summary>Brand &amp; hero</summary><div class="studio-fields">
          <div class="studio-field"><label for="brand-name">Business name</label><input id="brand-name" name="business_name" data-path="business_name" type="text" maxlength="150" required></div>
          <div class="studio-field"><label for="brand-tagline">Tagline</label><input id="brand-tagline" name="tagline" data-path="tagline" type="text" maxlength="120" required></div>
          <div class="studio-inline"><div class="studio-field"><label for="brand-logo">Logo treatment</label><select id="brand-logo" name="logo" data-path="logo"><option value="text">Text wordmark</option><option value="ribbon">SYNKRA ribbon mark</option><option value="initial">Text monogram</option></select></div><div class="studio-field"><label for="hero-image">Hero image</label><select id="hero-image" name="hero_image" data-path="hero.image"><option value="hero-morocco">Moroccan architecture</option><option value="open-work">Open workspace</option><option value="library">Workspace library</option><option value="boardroom">Boardroom</option><option value="executive-room">Executive room</option><option value="huddle-room">Huddle room</option><option value="creative">Creative studio</option><option value="salle-ecran-conference">Meeting room with screen</option><option value="salle-direction-vue">Executive room with a view</option><option value="salle-reunion-lumineuse">Bright meeting room</option><option value="salle-conseil-bois">Wooden boardroom</option><option value="salle-formation-informatique">Training room</option></select></div></div>
          <div class="studio-field"><label for="hero-headline">Hero headline</label><input id="hero-headline" name="headline" data-path="hero.headline" type="text" maxlength="110" required></div>
          <div class="studio-field"><label for="hero-description">Hero description</label><textarea id="hero-description" name="hero_description" data-path="hero.description" maxlength="350" rows="3" required></textarea></div>
          <div class="studio-field"><label for="hero-cta">Primary action label</label><input id="hero-cta" name="cta" data-path="hero.cta" type="text" maxlength="40" required></div>
        </div></details>
        <details class="studio-group" open><summary>Colors</summary><div class="studio-fields"><div class="studio-color-grid">
          <label class="studio-color"><input type="color" name="primary" data-path="palette.primary" aria-label="Primary color"><span>Primary</span></label><label class="studio-color"><input type="color" name="secondary" data-path="palette.secondary" aria-label="Secondary color"><span>Secondary</span></label><label class="studio-color"><input type="color" name="background" data-path="palette.background" aria-label="Background color"><span>Background</span></label><label class="studio-color"><input type="color" name="text" data-path="palette.text" aria-label="Text color"><span>Text</span></label><label class="studio-color"><input type="color" name="accent" data-path="palette.accent" aria-label="Accent color"><span>Accent</span></label>
        </div><small>These colors are applied throughout the page and its content sections.</small></div></details>
        <details class="studio-group" open><summary>Typography &amp; theme</summary><div class="studio-fields">
          <div class="studio-field"><label for="theme">Visual theme</label><select id="theme" name="theme" data-path="theme"><option value="modern">Modern · open and balanced</option><option value="elegant">Elegant · editorial and framed</option><option value="minimal">Minimal · quiet and spacious</option><option value="dark">Dark cinematic · low-light surfaces</option></select></div>
          <div class="studio-field"><label for="font-pair">Typography combination</label><select id="font-pair" name="font_pair" data-path="font_pair"><option value="playfair-dm">Editorial serif + clean sans</option><option value="georgia-system">Georgia + system sans</option><option value="system-serif">Palatino + Arial</option><option value="system-sans">System sans throughout</option></select><small>Local system fallbacks keep the preview usable offline.</small></div>
        </div></details>
        <details class="studio-group"><summary>Navigation &amp; catalogue</summary><div class="studio-fields">
          <div class="studio-inline"><div class="studio-field"><label for="navigation">Navigation style</label><select id="navigation" name="navigation" data-path="layout.navigation"><option value="split">Split</option><option value="centered">Centered</option><option value="minimal">Minimal</option></select></div><div class="studio-field"><label for="density">Grid density</label><select id="density" name="density" data-path="layout.density"><option value="comfortable">Comfortable</option><option value="compact">Compact</option></select></div></div>
          <div class="studio-inline"><div class="studio-field"><label for="card-style">Resource cards</label><select id="card-style" name="card_style" data-path="layout.card_style"><option value="image">Image-led</option><option value="editorial">Editorial</option></select></div><div class="studio-field"><label for="footer-style">Footer presentation</label><select id="footer-style" name="footer" data-path="layout.footer"><option value="dark">Dark brand</option><option value="light">Light surface</option></select></div></div>
          <fieldset class="studio-field studio-check-field"><legend>Visible sections</legend><div class="studio-checks"><label class="studio-check"><input type="checkbox" name="show_resources" data-path="layout.show_resources"> Resource catalogue</label><label class="studio-check"><input type="checkbox" name="show_about" data-path="layout.show_about"> About</label><label class="studio-check"><input type="checkbox" name="show_contact" data-path="layout.show_contact"> Contact</label></div></fieldset>
        </div></details>
        <?php if ($isPublishedSite): ?><p class="studio-reset-copy studio-publish-note"><?= $isOnline ? 'The public website keeps its current design until you publish saved changes.' : 'This website is offline. You can save and publish its design snapshot privately; publishing design changes will not bring it online.' ?></p><?php endif; ?>
        <details class="studio-group"><summary>Reset design</summary><div class="studio-fields"><p class="studio-reset-copy">Reset the editable design to template defaults. This does not save or publish the reset.</p><button type="button" class="studio-reset" id="studio-reset">Reset editable design</button></div></details>
      </form>
    </aside>
    <section class="studio-stage" aria-label="Live private website preview">
      <div class="studio-stage-top"><span class="studio-preview-note">Private preview · changes are not published</span><span class="studio-device-size" id="studio-device-size">Responsive desktop</span></div>
      <div class="studio-frame-wrap" data-device="desktop"><iframe id="site-preview-frame" class="studio-frame" title="Private Reservation Studio website preview" src="business-site-preview.php?business=<?= rawurlencode((string)$business['public_id']) ?>" sandbox="allow-scripts allow-same-origin" referrerpolicy="no-referrer"></iframe></div>
    </section>
  </main>
</div>
<div class="studio-toast" id="studio-toast" role="status" aria-live="polite"></div>
<script id="studio-settings" type="application/json"><?= json_encode($settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<script id="studio-defaults" type="application/json"><?= json_encode($defaults, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
<script id="studio-published-settings" type="application/json"><?= json_encode($publishedSettings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
</body>
</html>
