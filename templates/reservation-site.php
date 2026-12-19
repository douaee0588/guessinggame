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
$isPrivatePreview = !empty($isPrivatePreview);
$variant = isset($templateVariant) && $templateVariant === 'original' ? 'original' : 'studio';
$publicId = (string)$business['public_id'];
$hours = isset($businessHours) && is_array($businessHours) ? $businessHours : [];
$viewer = $isPrivatePreview ? null : ($currentUser ?? null);
$palette = $settings['palette'];
$layout = $settings['layout'];
$heroPath = business_site_hero_path((string)$settings['hero']['image']);
$name = (string)$settings['business_name'];
$initial = mb_strtoupper(mb_substr($name, 0, 1));
$encodedId = rawurlencode($publicId);
$cities = array_values(array_unique(array_filter(array_map(static fn(array $r): string => (string)($r['city'] ?? ''), $resources))));
$weekdayNames = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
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
    'hero_images' => array_column(business_site_hero_assets(), 'path', 'key'),
];
if (!$isPrivatePreview && !headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    header('X-Frame-Options: SAMEORIGIN');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= auth_h($name) ?> · <?= auth_h((string)$settings['tagline']) ?></title>
  <meta name="description" content="<?= auth_h(mb_substr((string)$settings['hero']['description'], 0, 160)) ?>">
  <meta name="theme-color" content="<?= auth_h($palette['background']) ?>">
  <?php if ($isPrivatePreview): ?><meta name="robots" content="noindex,nofollow,noarchive"><?php endif; ?>
  <meta property="og:title" content="<?= auth_h($name) ?>"><meta property="og:description" content="<?= auth_h((string)$settings['tagline']) ?>">
  <link rel="stylesheet" href="css/business-site-template.css?v=1">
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
<a class="site-skip" href="#spaces">Skip to spaces</a>
<?php if ($isPrivatePreview): ?><div class="site-preview-ribbon" role="note">Private preview · bookings are disabled</div><?php endif; ?>

<header class="site-header" data-site-header>
  <a class="site-brand" href="#top" aria-label="<?= auth_h($name) ?> home">
    <span class="site-logo-mark" aria-hidden="true"><span class="site-logo-initial" data-bind-initial><?= auth_h($initial) ?></span><img class="site-logo-ribbon" src="assets/platform/brand/logo-3d-128.png" alt=""></span>
    <span class="site-brand-text"><strong data-bind="business_name"><?= auth_h($name) ?></strong><small data-bind="tagline"><?= auth_h((string)$settings['tagline']) ?></small></span>
  </a>
  <nav class="site-nav" aria-label="Main">
    <a href="#spaces" data-section-link="resources">Spaces</a>
    <a href="#about" data-section-link="about">About</a>
    <a href="#contact" data-section-link="contact">Contact</a>
  </nav>
  <div class="site-account">
    <?php if ($isPrivatePreview): ?>
      <span class="site-pill">Preview</span>
    <?php elseif ($viewer): ?>
      <a class="site-link" href="reservations.php?business=<?= $encodedId ?>">My reservations</a>
      <a class="site-avatar" href="account.php?business=<?= $encodedId ?>" aria-label="My account"><?= auth_h(mb_strtoupper(mb_substr((string)$viewer['first_name'], 0, 1) . mb_substr((string)$viewer['last_name'], 0, 1))) ?></a>
    <?php else: ?>
      <a class="site-link" href="login.php?business=<?= $encodedId ?>">Sign in</a>
      <a class="site-button site-button-small" href="login.php?mode=signup&amp;business=<?= $encodedId ?>">Join</a>
    <?php endif; ?>
  </div>
</header>

<main id="top">
  <section class="site-hero" aria-labelledby="site-hero-title">
    <figure class="site-hero-media"><img src="<?= auth_h($heroPath) ?>" alt="" data-bind-hero fetchpriority="high"></figure>
    <div class="site-hero-glow" aria-hidden="true"></div>
    <div class="site-hero-content">
      <p class="site-kicker" data-reveal><span class="site-kicker-dot"></span><span data-bind="tagline"><?= auth_h((string)$settings['tagline']) ?></span></p>
      <h1 id="site-hero-title" data-reveal data-split data-bind="hero.headline"><?= auth_h((string)$settings['hero']['headline']) ?></h1>
      <p class="site-hero-lead" data-reveal data-bind="hero.description"><?= auth_h((string)$settings['hero']['description']) ?></p>
      <div class="site-hero-actions" data-reveal>
        <a class="site-button" href="#spaces" data-bind="hero.cta"><?= auth_h((string)$settings['hero']['cta']) ?></a>
        <a class="site-button site-button-ghost" href="#about">How it works</a>
      </div>
    </div>
    <ul class="site-hero-facts" data-reveal>
      <li><strong data-count="<?= count($resources) ?>"><?= count($resources) ?></strong><span><?= count($resources) === 1 ? 'space' : 'spaces' ?> to book</span></li>
      <li><strong><?= count($cities) > 1 ? count($cities) : auth_h((string)($business['city'] ?? '—')) ?></strong><span><?= count($cities) > 1 ? 'cities' : 'location' ?></span></li>
      <li><strong>24 h</strong><span>confirmation</span></li>
    </ul>
  </section>

  <section class="site-section site-spaces" id="spaces" data-section="resources" <?= $layout['show_resources'] ? '' : 'hidden' ?> aria-labelledby="spaces-title">
    <div class="site-section-head" data-reveal>
      <p class="site-eyebrow">Spaces</p>
      <h2 id="spaces-title">Choose where your day happens.</h2>
      <p>Pick a space, choose a time and send your request. <span data-bind="business_name"><?= auth_h($name) ?></span> confirms within 24 hours.</p>
    </div>
    <?php if (count($cities) > 1 || $variant === 'original'): ?>
    <div class="site-filters" role="group" aria-label="Filter spaces">
      <button type="button" class="site-chip is-active" data-filter="all" aria-pressed="true">All</button>
      <?php foreach (['coworking' => 'Coworking', 'meeting' => 'Meeting rooms'] as $key => $label): ?><button type="button" class="site-chip" data-filter="type:<?= auth_h($key) ?>" aria-pressed="false"><?= auth_h($label) ?></button><?php endforeach; ?>
      <?php foreach ($cities as $city): ?><button type="button" class="site-chip" data-filter="city:<?= auth_h($city) ?>" aria-pressed="false"><?= auth_h($city) ?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (!$resources): ?>
      <div class="site-empty" data-reveal><p class="site-empty-mark" aria-hidden="true">◌</p><h3>Spaces are coming soon.</h3><p>This business is preparing its first bookable spaces. Come back shortly.</p></div>
    <?php else: ?>
    <div class="site-grid">
      <?php foreach ($resources as $index => $resource):
        $type = (string)$resource['resource_type'];
        $capacity = $resource['capacity'] === null ? null : (int)$resource['capacity'];
        $image = $resource['preview_image'] ?? null; ?>
      <article class="site-card" data-reveal data-card data-type="<?= auth_h($type) ?>" data-city="<?= auth_h((string)($resource['city'] ?? '')) ?>" style="--i:<?= (int)$index ?>">
        <div class="site-card-media">
          <?php if ($image): ?><img src="<?= auth_h($image) ?>" alt="<?= auth_h((string)$resource['name']) ?>" loading="lazy"><?php else: ?><div class="site-card-placeholder" aria-hidden="true"><?= auth_h(mb_strtoupper(mb_substr((string)$resource['name'], 0, 1))) ?></div><?php endif; ?>
          <span class="site-card-tag"><?= $type === 'meeting' ? 'Meeting room' : 'Coworking' ?></span>
          <?php if (!empty($resource['preview_panorama'])): $tourId = 'tour-' . (int)$index; $tourFull = synkra_panorama_is_full((string)$resource['preview_panorama']); $tourName = $tourFull ? 'Visite 360°' : 'Visite immersive'; ?>
          <button type="button" class="site-button site-button-small site-tour-button" data-open-3d="<?= $tourId ?>"><?= $tourName ?></button>
          <dialog class="synkra-3d-dialog" id="<?= $tourId ?>" aria-label="<?= auth_h($tourName . ' : ' . (string)$resource['name']) ?>">
            <div class="synkra-3d-dialog-head"><strong><?= auth_h((string)$resource['name']) ?> · <?= mb_strtolower($tourName) ?></strong><button type="button" class="site-button site-button-small" data-close-3d>Fermer</button></div>
            <div class="synkra-3d" data-panorama data-src="<?= auth_h((string)$resource['preview_panorama']) ?>" role="img" aria-label="<?= auth_h(($tourFull ? 'Photo 360° de ' : 'Photo de ') . (string)$resource['name'] . '. Faites glisser pour regarder autour.') ?>"></div>
            <p class="synkra-3d-hint"><?= $tourFull ? 'Faites glisser pour regarder tout autour de la salle' : 'Vraie photo de la salle : faites glisser pour regarder de gauche à droite' ?> ; zoom avec + et −, la molette ou deux doigts.</p>
          </dialog>
          <?php endif; ?>
        </div>
        <div class="site-card-body">
          <h3><?= auth_h((string)$resource['name']) ?></h3>
          <p class="site-card-meta"><span><?= auth_h((string)($resource['city'] ?? '')) ?></span><span><?= $capacity === null ? 'Open seating' : 'Up to ' . $capacity . ($capacity === 1 ? ' person' : ' people') ?></span></p>
          <?php if (!empty($resource['description'])): ?><p class="site-card-text"><?= auth_h(mb_strimwidth((string)$resource['description'], 0, 180, '…')) ?></p><?php endif; ?>
          <div class="site-card-foot">
            <p class="site-price"><strong><?= auth_h($money($resource['price'], (string)$resource['currency'])) ?></strong><span>/ <?= $resource['pricing_unit'] === 'day' ? 'day' : 'hour' ?></span></p>
            <button type="button" class="site-button site-button-small" data-book="<?= auth_h((string)($resource['public_id'] ?? '')) ?>" <?= $isPrivatePreview ? 'disabled' : '' ?>>Reserve</button>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <section class="site-section site-about" id="about" data-section="about" <?= $layout['show_about'] ? '' : 'hidden' ?> aria-labelledby="about-title">
    <div class="site-about-copy" data-reveal>
      <p class="site-eyebrow">About</p>
      <h2 id="about-title">Made for focused, beautiful work.</h2>
      <p data-bind="hero.description"><?= auth_h((string)$settings['hero']['description']) ?></p>
      <?php if (!empty($business['description']) && trim((string)$business['description']) !== trim((string)$settings['hero']['description'])): ?><p><?= nl2br(auth_h((string)$business['description'])) ?></p><?php endif; ?>
    </div>
    <ol class="site-steps" data-reveal>
      <li><span>01</span><div><h3>Choose a space</h3><p>Compare desks and rooms, with clear prices and capacity.</p></div></li>
      <li><span>02</span><div><h3>Send your request</h3><p>Your slot is held for you while the team reviews it.</p></div></li>
      <li><span>03</span><div><h3>Get confirmed</h3><p>You receive an email as soon as the reservation is confirmed.</p></div></li>
    </ol>
  </section>

  <section class="site-section site-contact" id="contact" data-section="contact" <?= $layout['show_contact'] ? '' : 'hidden' ?> aria-labelledby="contact-title">
    <div class="site-contact-card" data-reveal>
      <div>
        <p class="site-eyebrow">Visit &amp; contact</p>
        <h2 id="contact-title">We’d love to welcome you.</h2>
        <ul class="site-contact-list">
          <?php if ($address !== ''): ?><li><span>Address</span><strong><?= auth_h($address) ?></strong></li><?php endif; ?>
          <?php if (!empty($business['contact_email'])): ?><li><span>Email</span><a href="mailto:<?= auth_h((string)$business['contact_email']) ?>"><?= auth_h((string)$business['contact_email']) ?></a></li><?php endif; ?>
          <?php if (!empty($business['contact_phone'])): ?><li><span>Phone</span><a href="tel:<?= auth_h(preg_replace('/[^0-9+]/', '', (string)$business['contact_phone'])) ?>"><?= auth_h((string)$business['contact_phone']) ?></a></li><?php endif; ?>
        </ul>
      </div>
      <?php if ($hoursByDay): ?>
      <div class="site-hours">
        <h3>Opening hours</h3>
        <dl>
          <?php foreach ($weekdayNames as $day => $label): $row = $hoursByDay[$day] ?? null; ?>
            <div data-weekday="<?= $day ?>"><dt><?= $label ?></dt><dd><?= !$row || $row['is_closed'] ? 'Closed' : auth_h(substr((string)$row['opens_at'], 0, 5) . ' – ' . substr((string)$row['closes_at'], 0, 5)) ?></dd></div>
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
    <nav aria-label="Footer"><a href="#spaces">Spaces</a><a href="#about">About</a><a href="#contact">Contact</a><?php if (!$isPrivatePreview): ?><a href="legal/terms.php">Terms</a><a href="legal/privacy.php">Privacy</a><?php endif; ?></nav>
    <p class="site-powered">Powered by <a href="platform.php">SYNKRA</a></p>
  </div>
</footer>

<?php if (!$isPrivatePreview): ?>
<div class="site-drawer" data-drawer hidden>
  <div class="site-drawer-backdrop" data-drawer-close></div>
  <section class="site-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-title">
    <button type="button" class="site-drawer-close" data-drawer-close aria-label="Close">×</button>
    <p class="site-eyebrow" data-drawer-type>Reservation</p>
    <h2 id="drawer-title" data-drawer-name>Reserve a space</h2>
    <p class="site-drawer-meta" data-drawer-meta></p>
    <?php if (!$viewer): ?>
      <div class="site-drawer-gate">
        <p>Sign in or create a free account to send a reservation request. It takes less than a minute.</p>
        <a class="site-button" href="login.php?business=<?= $encodedId ?>">Sign in</a>
        <a class="site-button site-button-ghost" href="login.php?mode=signup&amp;business=<?= $encodedId ?>">Create an account</a>
      </div>
    <?php else: ?>
    <form class="site-booking" data-booking-form novalidate>
      <div class="site-field"><label for="booking-date">Date</label><input id="booking-date" name="date" type="date" required></div>
      <div class="site-field" data-time-field><label for="booking-time">Start time</label><select id="booking-time" name="start_time" required></select><small data-hours-note></small></div>
      <div class="site-field-row">
        <div class="site-field"><label for="booking-duration" data-duration-label>Duration</label><select id="booking-duration" name="duration_units" required></select></div>
        <div class="site-field"><label for="booking-guests">People</label><input id="booking-guests" name="guest_count" type="number" min="1" value="1" required></div>
      </div>
      <div class="site-field"><label for="booking-note">Note for the team <span>(optional)</span></label><textarea id="booking-note" name="note" maxlength="500" rows="2" placeholder="Anything we should prepare?"></textarea></div>
      <div class="site-total" aria-live="polite"><span>Estimated total</span><strong data-total>—</strong></div>
      <p class="site-form-message" data-booking-message role="alert" hidden></p>
      <button type="submit" class="site-button site-button-block" data-booking-submit>Send reservation request</button>
      <p class="site-fineprint">Your slot is held while the team confirms. You can cancel from <a href="reservations.php?business=<?= $encodedId ?>">My reservations</a>.</p>
    </form>
    <div class="site-success" data-booking-success hidden>
      <div class="site-success-mark" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-16"/></svg></div>
      <h3>Request sent!</h3>
      <p data-success-text>We’ll email you as soon as it is confirmed.</p>
      <a class="site-button" href="reservations.php?business=<?= $encodedId ?>">View my reservations</a>
    </div>
    <?php endif; ?>
  </section>
</div>
<?php endif; ?>
<script type="application/json" id="site-data"><?= json_encode($siteData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
</body>
</html>
