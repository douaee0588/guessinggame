<?php
declare(strict_types=1);

/**
 * Modèle « Reservation Studio » : site public d'une entreprise (site.php) et aperçu privé
 * dans le studio (business-site-preview.php).
 *
 * Variables fournies par la page appelante :
 *   $business, $settings, $resources (avec preview_image), $isPrivatePreview
 *   site.php seulement : $businessHours, $businessPublicId, $siteBookingContext, $currentUser,
 *                        $isBusinessCustomer, $reservationCsrf
 *   $templateVariant ('original' pour le site historique SYNKRA Workspaces, sinon absent)
 *
 * Le studio envoie les réglages en direct (postMessage) : js/business-site.js les applique.
 */

if (!isset($business, $settings, $resources)) {
    http_response_code(500);
    exit;
}
require_once dirname(__DIR__) . '/backend/pro_page.php';
require_once dirname(__DIR__) . '/backend/pro_overview.php';
require_once dirname(__DIR__) . '/backend/business_media.php';
$isPrivatePreview = !empty($isPrivatePreview);
// Hors coworking, les prestations sont sur la page du métier : le site y conduit.
$offersUrl = pro_public_offers((string)($business['type_key'] ?? 'coworking'), (string)$business['public_id']);
$offerCount = $offersUrl === null ? count($resources) : pro_offer_count($db, (int)$business['id'], (string)$business['type_key']);
$variant = isset($templateVariant) && $templateVariant === 'original' ? 'original' : 'studio';
$publicId = (string)$business['public_id'];
$hours = isset($businessHours) && is_array($businessHours) ? $businessHours : [];
$viewer = $isPrivatePreview ? null : ($currentUser ?? null);
$palette = $settings['palette'];
$layout = $settings['layout'];
// Une photo de couverture envoyée par l'entreprise passe avant la photo choisie dans la liste.
$ownCover = business_media_cover((string)$business['public_id']);
$usesLibrary = business_media_uses_library((string)$business['public_id']);
$heroPath = $ownCover ?? ($usesLibrary ? business_site_hero_path((string)$settings['hero']['image']) : null);
$gallery = business_media_gallery((string)$business['public_id']);
$siteOffers = $offersUrl === null ? [] : pro_site_offers($db, (int)$business['id'], (string)$business['public_id'], (string)$business['type_key']);
$name = (string)$settings['business_name'];
$initial = mb_strtoupper(mb_substr($name, 0, 1));
$encodedId = rawurlencode($publicId);
$cities = array_values(array_unique(array_filter(array_map(static fn(array $r): string => (string)($r['city'] ?? ''), $resources))));
$weekdayNames = [1 => t('Lundi'), 2 => t('Mardi'), 3 => t('Mercredi'), 4 => t('Jeudi'), 5 => t('Vendredi'), 6 => t('Samedi'), 7 => t('Dimanche')];
$hoursByDay = [];
foreach ($hours as $row) $hoursByDay[(int)$row['weekday']] = $row;
$address = trim(implode(', ', array_filter([(string)($business['address_line_1'] ?? ''), (string)($business['address_line_2'] ?? ''), (string)($business['city'] ?? '')])));
$money = static function (mixed $amount, string $currency): string {
    $value = (float)$amount;
    return (floor($value) == $value ? number_format($value, 0, '.', ' ') : number_format($value, 2, '.', ' ')) . ' ' . $currency;
};
$bodyClasses = implode(' ', [
    'site', 'variant-' . $variant, 'theme-' . $settings['theme'], 'font-' . $settings['font_pair'], 'nav-' . $layout['navigation'],
    'density-' . $layout['density'], 'cards-' . $layout['card_style'], 'footer-' . $layout['footer'], 'logo-' . $settings['logo'],
    $isPrivatePreview ? 'is-preview' : 'is-live',
]);
$cssVars = '--site-primary:' . $palette['primary'] . ';--site-secondary:' . $palette['secondary'] . ';--site-bg:' . $palette['background']
    . ';--site-text:' . $palette['text'] . ';--site-accent:' . $palette['accent'];
$resourcePayload = array_map(static fn(array $r): array => [
    'public_id' => (string)($r['public_id'] ?? ''),
    'name' => (string)$r['name'],
    'type' => (string)$r['resource_type'],
    'city' => (string)($r['city'] ?? ''),
    'capacity' => $r['capacity'] === null ? null : (int)$r['capacity'],
    'price' => number_format((float)$r['price'], 2, '.', ''),
    'pricing_unit' => (string)$r['pricing_unit'],
    'currency' => (string)$r['currency'],
], $resources);
$siteData = [
    'preview' => $isPrivatePreview,
    'business_public_id' => $publicId,
    'booking_context' => $isPrivatePreview ? '' : (string)($siteBookingContext ?? ''),
    'csrf' => $isPrivatePreview ? '' : (string)($reservationCsrf ?? ''),
    'time_zone' => (string)($business['time_zone'] ?? 'Africa/Casablanca'),
    'signed_in' => $viewer !== null,
    'is_customer' => !empty($isBusinessCustomer),
    'login_url' => 'login.php?business=' . $encodedId,
    'signup_url' => 'login.php?mode=signup&business=' . $encodedId,
    'reservations_url' => 'reservations.php?business=' . $encodedId,
    'hours' => array_values(array_map(static fn(array $h): array => [
        'weekday' => (int)$h['weekday'], 'closed' => (bool)$h['is_closed'],
        'opens' => $h['opens_at'] === null ? null : substr((string)$h['opens_at'], 0, 5),
        'closes' => $h['closes_at'] === null ? null : substr((string)$h['closes_at'], 0, 5),
    ], $hours)),
    'resources' => $resourcePayload,
    'hero_images' => $ownCover !== null || !$usesLibrary ? [] : array_column(business_site_hero_assets(), 'path', 'key'),
];
if (!$isPrivatePreview && !headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    header('X-Frame-Options: SAMEORIGIN');
}
?>
<!doctype html>
<html lang="<?= synkra_lang() ?>" dir="<?= synkra_dir() ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= auth_h($name) ?> · <?= auth_h((string)$settings['tagline']) ?></title>
  <meta name="description" content="<?= auth_h(mb_substr((string)$settings['hero']['description'], 0, 160)) ?>">
  <meta name="theme-color" content="<?= auth_h($palette['background']) ?>">
  <?php if ($isPrivatePreview): ?><meta name="robots" content="noindex,nofollow,noarchive"><?php endif; ?>
  <meta property="og:title" content="<?= auth_h($name) ?>"><meta property="og:description" content="<?= auth_h((string)$settings['tagline']) ?>">
  <link rel="stylesheet" href="css/business-site-template.css?v=shop3">
  <link rel="stylesheet" href="css/moroccan-gate.css?v=chaouen4">
  <script src="js/moroccan-gate.js?v=1"></script>
  <script defer src="js/business-site.js?v=1"></script>
  <?php if (array_filter(array_column($resources, 'preview_panorama'))): ?>
  <link rel="stylesheet" href="css/synkra-3d.css?v=chaouen4">
  <script defer src="assets/platform/vendor/three/three.min.js"></script>
  <script defer src="assets/platform/vendor/three/OrbitControls.js"></script>
  <script defer src="js/synkra-3d.js?v=chaouen4"></script>
  <?php endif; ?>
</head>
<body class="<?= auth_h($bodyClasses) ?>" style="<?= auth_h($cssVars) ?>">
<a class="site-skip" href="#spaces"><?= te('Aller aux prestations') ?></a>
<?php if ($isPrivatePreview): ?><div class="site-preview-ribbon" role="note"><?= te('Aperçu privé · réservations désactivées') ?></div><?php endif; ?>

<header class="site-header" data-site-header>
  <a class="site-brand" href="#top" aria-label="<?= auth_h($name) ?>">
    <span class="site-logo-mark" aria-hidden="true"><span class="site-logo-initial" data-bind-initial><?= auth_h($initial) ?></span><img class="site-logo-ribbon" src="assets/platform/brand/logo-3d-128.png" alt=""></span>
    <span class="site-brand-text"><strong data-bind="business_name"><?= auth_h($name) ?></strong><small data-bind="tagline"><?= auth_h((string)$settings['tagline']) ?></small></span>
  </a>
  <nav class="site-nav" aria-label="Main">
    <a href="#spaces" data-section-link="resources"><?= te('Prestations') ?></a>
    <a href="#about" data-section-link="about"><?= te('À propos') ?></a>
    <a href="#contact" data-section-link="contact"><?= te('Contact') ?></a>
  </nav>
  <div class="site-account">
    <?php if ($isPrivatePreview): ?>
      <span class="site-pill"><?= te('Aperçu') ?></span>
    <?php elseif ($viewer): ?>
      <a class="site-link" href="reservations.php?business=<?= $encodedId ?>"><?= te('Mes réservations') ?></a>
      <a class="site-avatar" href="account.php?business=<?= $encodedId ?>" aria-label="<?= te('Mon compte') ?>"><?= auth_h(mb_strtoupper(mb_substr((string)$viewer['first_name'], 0, 1) . mb_substr((string)$viewer['last_name'], 0, 1))) ?></a>
    <?php else: ?>
      <a class="site-link" href="login.php?business=<?= $encodedId ?>"><?= te('Se connecter') ?></a>
      <a class="site-button site-button-small" href="login.php?mode=signup&amp;business=<?= $encodedId ?>"><?= te('S’inscrire') ?></a>
    <?php endif; ?>
  </div>
</header>

<main id="top">
  <section class="site-hero" aria-labelledby="site-hero-title">
    <figure class="site-hero-media"><?php if ($heroPath !== null): ?><img src="<?= auth_h($heroPath) ?>" alt="" data-bind-hero fetchpriority="high"><?php endif; ?></figure>
    <div class="site-hero-glow" aria-hidden="true"></div>
    <div class="site-hero-content">
      <p class="site-kicker" data-reveal><span class="site-kicker-dot"></span><span data-bind="tagline"><?= auth_h((string)$settings['tagline']) ?></span></p>
      <h1 id="site-hero-title" data-reveal data-split data-bind="hero.headline"><?= auth_h((string)$settings['hero']['headline']) ?></h1>
      <p class="site-hero-lead" data-reveal data-bind="hero.description"><?= auth_h((string)$settings['hero']['description']) ?></p>
      <div class="site-hero-actions" data-reveal>
        <a class="site-button" href="<?= $offersUrl !== null && !$isPrivatePreview ? auth_h($offersUrl) : '#spaces' ?>" data-bind="hero.cta"><?= auth_h((string)$settings['hero']['cta']) ?></a>
        <a class="site-button site-button-ghost" href="#about"><?= te('Comment ça marche') ?></a>
      </div>
    </div>
    <ul class="site-hero-facts" data-reveal>
      <li><strong data-count="<?= $offerCount ?>"><?= $offerCount ?></strong><span><?= te($offersUrl === null ? 'salles à réserver' : 'prestations à réserver') ?></span></li>
      <li><strong><?= count($cities) > 1 ? count($cities) : auth_h((string)($business['city'] ?? '—')) ?></strong><span><?= te(count($cities) > 1 ? 'villes' : 'ville') ?></span></li>
      <li><strong>24 h</strong><span>confirmation</span></li>
    </ul>
  </section>

  <section class="site-section site-spaces" id="spaces" data-section="resources" <?= $layout['show_resources'] ? '' : 'hidden' ?> aria-labelledby="spaces-title">
    <div class="site-section-head" data-reveal>
      <p class="site-eyebrow"><?= te($offersUrl === null ? 'Salles' : 'Prestations') ?></p>
      <h2 id="spaces-title"><?= te($offersUrl === null ? 'Choisissez votre salle.' : 'Choisissez votre prestation.') ?></h2>
      <p><?= te('Choisissez, donnez votre date et envoyez votre demande.') ?></p>
      <?php if ($offersUrl !== null): ?><p><a class="site-button" <?= $isPrivatePreview ? 'aria-disabled="true"' : 'href="' . auth_h($offersUrl) . '"' ?>><?= te('Voir les prestations et les prix') ?></a></p><?php endif; ?>
    </div>
    <?php if ($offersUrl === null && (count($cities) > 1 || $variant === 'original')): ?>
    <div class="site-filters" role="group" aria-label="<?= te('Filtrer') ?>">
      <button type="button" class="site-chip is-active" data-filter="all" aria-pressed="true"><?= te('Tout') ?></button>
      <?php foreach (['coworking' => 'Coworking', 'meeting' => t('Salles de réunion')] as $key => $label): ?><button type="button" class="site-chip" data-filter="type:<?= auth_h($key) ?>" aria-pressed="false"><?= auth_h($label) ?></button><?php endforeach; ?>
      <?php foreach ($cities as $city): ?><button type="button" class="site-chip" data-filter="city:<?= auth_h($city) ?>" aria-pressed="false"><?= auth_h($city) ?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($offersUrl !== null): if ($siteOffers): ?>
    <div class="site-grid">
      <?php foreach ($siteOffers as $index => $offer): ?>
      <article class="site-card" data-reveal style="--i:<?= (int)$index ?>">
        <div class="site-card-media"><?php if ($offer['photo']): ?><img src="<?= auth_h($offer['photo']) ?>" alt="<?= auth_h($offer['name']) ?>" loading="lazy"><?php else: ?><div class="site-card-placeholder" aria-hidden="true"><?= auth_h(mb_strtoupper(mb_substr($offer['name'], 0, 1))) ?></div><?php endif; ?></div>
        <div class="site-card-body">
          <h3><?= auth_h($offer['name']) ?></h3>
          <?php if ($offer['text'] !== ''): ?><p class="site-card-text"><?= auth_h(mb_strimwidth($offer['text'], 0, 150, '…')) ?></p><?php endif; ?>
          <div class="site-card-foot"><p class="site-price"><strong><?= auth_h($money($offer['price'], $offer['currency'])) ?></strong><?php if ($offer['unit'] !== ''): ?><span>/ <?= te($offer['unit']) ?></span><?php endif; ?></p>
            <a class="site-button site-button-small" <?= $isPrivatePreview ? 'aria-disabled="true"' : 'href="' . auth_h($offersUrl) . '"' ?>><?= te('Réserver') ?></a></div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php elseif (!$resources): ?>
      <div class="site-empty" data-reveal><p class="site-empty-mark" aria-hidden="true">◌</p><h3><?= te('Les prestations arrivent bientôt.') ?></h3><p><?= te('Cette entreprise prépare ses premières prestations. Revenez bientôt.') ?></p></div>
    <?php else: ?>
    <div class="site-grid">
      <?php foreach ($resources as $index => $resource):
        $type = (string)$resource['resource_type'];
        $capacity = $resource['capacity'] === null ? null : (int)$resource['capacity'];
        $image = $resource['preview_image'] ?? null; ?>
      <article class="site-card" data-reveal data-card data-type="<?= auth_h($type) ?>" data-city="<?= auth_h((string)($resource['city'] ?? '')) ?>" style="--i:<?= (int)$index ?>">
        <div class="site-card-media">
          <?php if ($image): ?><img src="<?= auth_h($image) ?>" alt="<?= auth_h((string)$resource['name']) ?>" loading="lazy"><?php else: ?><div class="site-card-placeholder" aria-hidden="true"><?= auth_h(mb_strtoupper(mb_substr((string)$resource['name'], 0, 1))) ?></div><?php endif; ?>
          <span class="site-card-tag"><?= $type === 'meeting' ? t('Salle de réunion') : 'Coworking' ?></span>
          <?php if (!empty($resource['preview_panorama'])): $tourId = 'tour-' . (int)$index; $tourFull = synkra_panorama_is_full((string)$resource['preview_panorama']); $tourName = $tourFull ? 'Visite 360°' : 'Visite immersive'; ?>
          <button type="button" class="site-button site-button-small site-tour-button" data-open-3d="<?= $tourId ?>"><?= $tourName ?></button>
          <dialog class="synkra-3d-dialog" id="<?= $tourId ?>" aria-label="<?= auth_h($tourName . ' : ' . (string)$resource['name']) ?>">
            <div class="synkra-3d-dialog-head"><strong><?= auth_h((string)$resource['name']) ?> · <?= mb_strtolower($tourName) ?></strong><button type="button" class="site-button site-button-small" data-close-3d><?= te('Fermer') ?></button></div>
            <div class="synkra-3d" data-panorama data-src="<?= auth_h((string)$resource['preview_panorama']) ?>" role="img" aria-label="<?= auth_h(($tourFull ? 'Photo 360° de ' : 'Photo de ') . (string)$resource['name'] . '. Faites glisser pour regarder autour.') ?>"></div>
            <p class="synkra-3d-hint"><?= $tourFull ? 'Faites glisser pour regarder tout autour de la salle' : 'Vraie photo de la salle : faites glisser pour regarder de gauche à droite' ?> ; zoom avec + et −, la molette ou deux doigts.</p>
          </dialog>
          <?php endif; ?>
        </div>
        <div class="site-card-body">
          <h3><?= auth_h((string)$resource['name']) ?></h3>
          <p class="site-card-meta"><span><?= auth_h((string)($resource['city'] ?? '')) ?></span><span><?= $capacity === null ? t('Places libres') : sprintf(t('%d places'), $capacity) ?></span></p>
          <?php if (!empty($resource['description'])): ?><p class="site-card-text"><?= auth_h(mb_strimwidth((string)$resource['description'], 0, 180, '…')) ?></p><?php endif; ?>
          <div class="site-card-foot">
            <p class="site-price"><strong><?= auth_h($money($resource['price'], (string)$resource['currency'])) ?></strong><span>/ <?= $resource['pricing_unit'] === 'day' ? te('jour') : te('heure') ?></span></p>
            <button type="button" class="site-button site-button-small" data-book="<?= auth_h((string)($resource['public_id'] ?? '')) ?>" <?= $isPrivatePreview ? 'disabled' : '' ?>><?= te('Réserver') ?></button>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <?php if ($gallery): ?>
  <section class="site-section site-gallery" id="photos" aria-labelledby="photos-title">
    <div class="site-section-head" data-reveal><p class="site-eyebrow"><?= te('Photos') ?></p><h2 id="photos-title"><?= te('Découvrez-nous en images.') ?></h2></div>
    <div class="site-gallery-grid"><?php foreach ($gallery as $shot): ?><figure data-reveal><img src="<?= auth_h($shot['path']) ?>" alt="<?= auth_h($shot['caption']) ?>" loading="lazy"><?php if ($shot['caption'] !== ''): ?><figcaption><?= auth_h($shot['caption']) ?></figcaption><?php endif; ?></figure><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <section class="site-section site-about" id="about" data-section="about" <?= $layout['show_about'] ? '' : 'hidden' ?> aria-labelledby="about-title">
    <div class="site-about-copy" data-reveal>
      <p class="site-eyebrow"><?= te('À propos') ?></p>
      <h2 id="about-title"><?= te('Bienvenue chez nous.') ?></h2>
      <p data-bind="hero.description"><?= auth_h((string)$settings['hero']['description']) ?></p>
      <?php if (!empty($business['description']) && trim((string)$business['description']) !== trim((string)$settings['hero']['description'])): ?><p><?= nl2br(auth_h((string)$business['description'])) ?></p><?php endif; ?>
    </div>
    <ol class="site-steps" data-reveal>
      <li><span>01</span><div><h3><?= te('Choisissez') ?></h3><p><?= te('Comparez les prestations, avec des prix clairs.') ?></p></div></li>
      <li><span>02</span><div><h3><?= te('Envoyez votre demande') ?></h3><p><?= te('L’équipe la reçoit tout de suite.') ?></p></div></li>
      <li><span>03</span><div><h3><?= te('Recevez la confirmation') ?></h3><p><?= te('Vous recevez un e-mail dès que c’est confirmé.') ?></p></div></li>
    </ol>
  </section>

  <section class="site-section site-contact" id="contact" data-section="contact" <?= $layout['show_contact'] ? '' : 'hidden' ?> aria-labelledby="contact-title">
    <div class="site-contact-card" data-reveal>
      <div>
        <p class="site-eyebrow"><?= te('Adresse et contact') ?></p>
        <h2 id="contact-title"><?= te('Au plaisir de vous accueillir.') ?></h2>
        <ul class="site-contact-list">
          <?php if ($address !== ''): ?><li><span><?= te('Adresse') ?></span><strong><?= auth_h($address) ?></strong></li><?php endif; ?>
          <?php if (!empty($business['contact_email'])): ?><li><span><?= te('E-mail') ?></span><a href="mailto:<?= auth_h((string)$business['contact_email']) ?>"><?= auth_h((string)$business['contact_email']) ?></a></li><?php endif; ?>
          <?php if (!empty($business['contact_phone'])): ?><li><span><?= te('Téléphone') ?></span><a href="tel:<?= auth_h(preg_replace('/[^0-9+]/', '', (string)$business['contact_phone'])) ?>"><?= auth_h((string)$business['contact_phone']) ?></a></li><?php endif; ?>
        </ul>
      </div>
      <?php if ($hoursByDay): ?>
      <div class="site-hours">
        <h3><?= te('Horaires d’ouverture') ?></h3>
        <dl>
          <?php foreach ($weekdayNames as $day => $label): $row = $hoursByDay[$day] ?? null; ?>
            <div data-weekday="<?= $day ?>"><dt><?= $label ?></dt><dd><?= !$row || $row['is_closed'] ? t('Fermé') : auth_h(substr((string)$row['opens_at'], 0, 5) . ' – ' . substr((string)$row['closes_at'], 0, 5)) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="site-footer-inner">
    <p class="site-footer-brand"><strong data-bind="business_name"><?= auth_h($name) ?></strong><span data-bind="tagline"><?= auth_h((string)$settings['tagline']) ?></span></p>
    <nav aria-label="Footer"><a href="#spaces"><?= te('Prestations') ?></a><a href="#about"><?= te('À propos') ?></a><a href="#contact"><?= te('Contact') ?></a><?php if (!$isPrivatePreview): ?><a href="legal/terms.php"><?= te('Conditions') ?></a><a href="legal/privacy.php"><?= te('Confidentialité') ?></a><?php endif; ?></nav>
    <p class="site-powered"><?= te('Créé avec') ?> <a href="platform.php">SYNKRA</a></p>
  </div>
</footer>

<?php if (!$isPrivatePreview): ?>
<div class="site-drawer" data-drawer hidden>
  <div class="site-drawer-backdrop" data-drawer-close></div>
  <section class="site-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-title">
    <button type="button" class="site-drawer-close" data-drawer-close aria-label="<?= te('Fermer') ?>">×</button>
    <p class="site-eyebrow" data-drawer-type><?= te('Réservation') ?></p>
    <h2 id="drawer-title" data-drawer-name><?= te('Réserver une salle') ?></h2>
    <p class="site-drawer-meta" data-drawer-meta></p>
    <?php if (!$viewer): ?>
      <div class="site-drawer-gate">
        <p><?= te('Connectez-vous ou créez un compte gratuit pour réserver.') ?></p>
        <a class="site-button" href="login.php?business=<?= $encodedId ?>"><?= te('Se connecter') ?></a>
        <a class="site-button site-button-ghost" href="login.php?mode=signup&amp;business=<?= $encodedId ?>"><?= te('Créer un compte') ?></a>
      </div>
    <?php else: ?>
    <form class="site-booking" data-booking-form novalidate>
      <div class="site-field"><label for="booking-date"><?= te('Date') ?></label><input id="booking-date" name="date" type="date" required></div>
      <div class="site-field" data-time-field><label for="booking-time"><?= te('Heure de début') ?></label><select id="booking-time" name="start_time" required></select><small data-hours-note></small></div>
      <div class="site-field-row">
        <div class="site-field"><label for="booking-duration" data-duration-label><?= te('Durée') ?></label><select id="booking-duration" name="duration_units" required></select></div>
        <div class="site-field"><label for="booking-guests"><?= te('Personnes') ?></label><input id="booking-guests" name="guest_count" type="number" min="1" value="1" required></div>
      </div>
      <div class="site-field"><label for="booking-note"><?= te('Message pour l’équipe') ?> <span><?= te('(facultatif)') ?></span></label><textarea id="booking-note" name="note" maxlength="500" rows="2" placeholder="<?= te('Que devons-nous préparer ?') ?>"></textarea></div>
      <div class="site-total" aria-live="polite"><span><?= te('Total estimé') ?></span><strong data-total>—</strong></div>
      <p class="site-form-message" data-booking-message role="alert" hidden></p>
      <button type="submit" class="site-button site-button-block" data-booking-submit><?= te('Envoyer la demande') ?></button>
      <p class="site-fineprint"><?= te('Vous pouvez annuler votre demande ici :') ?> <a href="reservations.php?business=<?= $encodedId ?>"><?= te('Mes réservations') ?></a>.</p>
    </form>
    <div class="site-success" data-booking-success hidden>
      <div class="site-success-mark" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-16"/></svg></div>
      <h3><?= te('Demande envoyée !') ?></h3>
      <p data-success-text><?= te('Vous recevrez un e-mail dès que c’est confirmé.') ?></p>
      <a class="site-button" href="reservations.php?business=<?= $encodedId ?>"><?= te('Voir mes réservations') ?></a>
    </div>
    <?php endif; ?>
  </section>
</div>
<?php endif; ?>
<script type="application/json" id="site-data"><?= json_encode($siteData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</body>
</html>
