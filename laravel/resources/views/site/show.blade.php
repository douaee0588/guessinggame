@php
/**
 * Modèle « Reservation Studio » : site public d'une entreprise (route « site ») et aperçu privé
 * dans le studio (route « business.site-preview »).
 *
 * Variables fournies par le contrôleur :
 *   $business, $settings, $resources (avec preview_image), $isPrivatePreview
 *   site public seulement : $businessHours, $businessPublicId, $siteBookingContext, $currentUser,
 *                        $isBusinessCustomer, $reservationCsrf
 *
 * Le studio envoie les réglages en direct (postMessage) : js/business-site.js les applique.
 */

$isPrivatePreview = !empty($isPrivatePreview);
// Hors coworking, les prestations sont sur la page du métier : le site y conduit.
$offersUrl = pro_public_offers((string)($business['type_key'] ?? 'coworking'), (string)$business['public_id']);
$offerCount = $offersUrl === null ? count($resources) : pro_offer_count($db, (int)$business['id'], (string)$business['type_key']);
$variant = 'studio';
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
    . ';--site-text:' . $palette['text'] . ';--site-accent:' . $palette['accent']
    . ';--site-on-accent:' . business_site_on_color($palette['accent']) . ';--site-on-primary:' . business_site_on_color($palette['primary']);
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
    'login_url' => route('login') . '?business=' . $encodedId,
    'signup_url' => route('login') . '?mode=signup&business=' . $encodedId,
    'reservations_url' => route('reservations') . '?business=' . $encodedId,
    'hours' => array_values(array_map(static fn(array $h): array => [
        'weekday' => (int)$h['weekday'], 'closed' => (bool)$h['is_closed'],
        'opens' => $h['opens_at'] === null ? null : substr((string)$h['opens_at'], 0, 5),
        'closes' => $h['closes_at'] === null ? null : substr((string)$h['closes_at'], 0, 5),
    ], $hours)),
    'resources' => $resourcePayload,
    'hero_images' => $ownCover !== null || !$usesLibrary ? [] : array_column(business_site_hero_assets(), 'path', 'key'),
];
if (!$isPrivatePreview && !headers_sent()) {
    response_header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    response_header('X-Frame-Options: SAMEORIGIN');
}
@endphp
<!doctype html>
<html lang="{!! synkra_lang() !!}" dir="{!! synkra_dir() !!}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $name }} · {{ $settings['tagline'] }}</title>
  <meta name="description" content="{{ mb_substr((string)$settings['hero']['description'], 0, 160) }}">
  <meta name="theme-color" content="{{ $palette['background'] }}">
  @if ($isPrivatePreview)<meta name="robots" content="noindex,nofollow,noarchive">@endif
  <meta property="og:title" content="{{ $name }}"><meta property="og:description" content="{{ $settings['tagline'] }}">
  <link rel="stylesheet" href="{{ asset('css/refonte.css?v=design1') }}"><link rel="stylesheet" href="{{ asset('css/business-site-template.css?v=design4') }}">
  <link rel="stylesheet" href="{{ asset('css/moroccan-gate.css?v=sombre1') }}">
  <script src="{{ asset('js/moroccan-gate.js?v=1') }}"></script>
  <script defer src="{{ asset('js/business-site.js?v=design1') }}"></script>
  @if (array_filter(array_column($resources, 'preview_panorama')))
  <link rel="stylesheet" href="{{ asset('css/synkra-3d.css?v=sombre1') }}">
  <script defer src="{{ asset('assets/platform/vendor/three/three.min.js') }}"></script>
  <script defer src="{{ asset('assets/platform/vendor/three/OrbitControls.js') }}"></script>
  <script defer src="{{ asset('js/synkra-3d.js?v=langues1') }}"></script>
  @endif
</head>
<body class="{{ $bodyClasses }}" style="{{ $cssVars }}">
<a class="site-skip" href="#spaces">{{ t('Aller aux prestations') }}</a>
@if ($isPrivatePreview)<div class="site-preview-ribbon" role="note">{{ t('Aperçu privé · réservations désactivées') }}</div>@endif

<header class="site-header" data-site-header>
  <a class="site-brand" href="#top" aria-label="{{ $name }}">
    <span class="site-logo-mark" aria-hidden="true"><span class="site-logo-initial" data-bind-initial>{{ $initial }}</span><img class="site-logo-ribbon" src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""></span>
    <span class="site-brand-text"><strong data-bind="business_name">{{ $name }}</strong><small data-bind="tagline">{{ $settings['tagline'] }}</small></span>
  </a>
  <nav class="site-nav" aria-label="Main">
    <a href="#spaces" data-section-link="resources">{{ t('Prestations') }}</a>
    <a href="#about" data-section-link="about">{{ t('À propos') }}</a>
    <a href="#contact" data-section-link="contact">{{ t('Contact') }}</a>
    @unless ($isPrivatePreview)<a href="{{ route('services.index') }}">{{ t('Tous les services') }}</a>@endunless

  </nav>
  <div class="site-account">
    @unless ($isPrivatePreview){!! synkra_lang_switch('lang-switch', false) !!}@endunless

    @if ($isPrivatePreview)
      <span class="site-pill">{{ t('Aperçu') }}</span>
    @elseif ($viewer)
      <a class="site-link" href="{{ route('reservations') }}?business={!! $encodedId !!}">{{ t('Mes réservations') }}</a>
      <a class="site-avatar" href="{{ route('account') }}?business={!! $encodedId !!}" aria-label="{{ t('Mon compte') }}">{{ mb_strtoupper(mb_substr((string)$viewer['first_name'], 0, 1) . mb_substr((string)$viewer['last_name'], 0, 1)) }}</a>
    @else
      <a class="site-link" href="{{ route('login') }}?business={!! $encodedId !!}">{{ t('Se connecter') }}</a>
      <a class="site-button site-button-small" href="{{ route('login') }}?mode=signup&amp;business={!! $encodedId !!}">{{ t('S’inscrire') }}</a>
    @endif
  </div>
</header>

<main id="top">
  <section class="site-hero" aria-labelledby="site-hero-title">
    <figure class="site-hero-media">@if ($heroPath !== null)<img src="{{ $heroPath }}" alt="" data-bind-hero fetchpriority="high">@endif</figure>
    <div class="site-hero-glow" aria-hidden="true"></div>
    <div class="site-hero-content">
      <p class="site-kicker" data-reveal><span class="site-kicker-dot"></span><span data-bind="tagline">{{ $settings['tagline'] }}</span></p>
      <h1 dir="auto" id="site-hero-title" data-reveal data-split data-bind="hero.headline">{{ $settings['hero']['headline'] }}</h1>
      <p class="site-hero-lead" data-reveal data-bind="hero.description">{{ $settings['hero']['description'] }}</p>
      <div class="site-hero-actions" data-reveal>
        <a class="site-button" href="{!! $offersUrl !== null && !$isPrivatePreview ? auth_h($offersUrl) : '#spaces' !!}" data-bind="hero.cta">{{ $settings['hero']['cta'] }}</a>
        <a class="site-button site-button-ghost" href="#about">{{ t('Comment ça marche') }}</a>
      </div>
    </div>
    <ul class="site-hero-facts" data-reveal>
      <li><strong data-count="{!! $offerCount !!}">{!! $offerCount !!}</strong><span>{{ t($offersUrl === null ? 'salles à réserver' : 'prestations à réserver') }}</span></li>
      <li><strong>{{ count($cities) > 1 ? count($cities) : auth_h((string)($business['city'] ?? '—')) }}</strong><span>{{ t(count($cities) > 1 ? 'villes' : 'ville') }}</span></li>
      <li><strong>24 h</strong><span>{{ t('Confirmation') }}</span></li>
    </ul>
  </section>

  <section class="site-section site-spaces" id="spaces" data-section="resources" {!! $layout['show_resources'] ? '' : 'hidden' !!} aria-labelledby="spaces-title">
    <div class="site-section-head" data-reveal>
      <p class="site-eyebrow">{{ t($offersUrl === null ? 'Salles' : 'Prestations') }}</p>
      <h2 id="spaces-title">{{ t($offersUrl === null ? 'Choisissez votre salle.' : 'Choisissez votre prestation.') }}</h2>
      <p>{{ t('Choisissez, donnez votre date et envoyez votre demande.') }}</p>
      @if ($offersUrl !== null)<p><a class="site-button" {!! $isPrivatePreview ? 'aria-disabled="true"' : 'href="' . auth_h($offersUrl) . '"' !!}>{{ t('Voir les prestations et les prix') }}</a></p>@endif
    </div>
    @if ($offersUrl === null && (count($cities) > 1 || $variant === 'original'))
    <div class="site-filters" role="group" aria-label="{{ t('Filtrer') }}">
      <button type="button" class="site-chip is-active" data-filter="all" aria-pressed="true">{{ t('Tout') }}</button>
      @foreach (['coworking' => 'Coworking', 'meeting' => t('Salles de réunion')] as $key => $label)<button type="button" class="site-chip" data-filter="type:{{ $key }}" aria-pressed="false">{{ $label }}</button>@endforeach
      @foreach ($cities as $city)<button type="button" class="site-chip" data-filter="city:{{ $city }}" aria-pressed="false">{{ $city }}</button>@endforeach
    </div>
    @endif
    @if ($offersUrl !== null)@if ($siteOffers)
    <div class="site-grid">
      @foreach ($siteOffers as $index => $offer)
      <article class="site-card" data-reveal style="--i:{{ (int)$index }}">
        <div class="site-card-media">@if ($offer['photo'])<img src="{{ $offer['photo'] }}" alt="{{ $offer['name'] }}" loading="lazy">@else<div class="site-card-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($offer['name'], 0, 1)) }}</div>@endif</div>
        <div class="site-card-body">
          <h3>{{ $offer['name'] }}</h3>
          @if ($offer['text'] !== '')<p class="site-card-text">{{ mb_strimwidth($offer['text'], 0, 150, '…') }}</p>@endif
          <div class="site-card-foot"><p class="site-price"><strong>{{ $money($offer['price'], $offer['currency']) }}</strong>@if ($offer['unit'] !== '')<span>/ {{ t($offer['unit']) }}</span>@endif</p>
            <a class="site-button site-button-small" {!! $isPrivatePreview ? 'aria-disabled="true"' : 'href="' . auth_h($offersUrl) . '"' !!}>{{ t('Réserver') }}</a></div>
        </div>
      </article>
      @endforeach
    </div>
    @endif
    @elseif (!$resources)
      <div class="site-empty" data-reveal><p class="site-empty-mark" aria-hidden="true">◌</p><h3>{{ t('Les prestations arrivent bientôt.') }}</h3><p>{{ t('Cette entreprise prépare ses premières prestations. Revenez bientôt.') }}</p></div>
    @else
    <div class="site-grid">
      @foreach ($resources as $index => $resource)@php
$type = (string)$resource['resource_type'];
        $capacity = $resource['capacity'] === null ? null : (int)$resource['capacity'];
        $image = $resource['preview_image'] ?? null;
@endphp
      <article class="site-card" data-reveal data-card data-type="{{ $type }}" data-city="{{ (string)($resource['city'] ?? '') }}" style="--i:{{ (int)$index }}">
        <div class="site-card-media">
          @if ($image)<img src="{{ $image }}" alt="{{ $resource['name'] }}" loading="lazy">@else<div class="site-card-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr((string)$resource['name'], 0, 1)) }}</div>@endif
          <span class="site-card-tag">{!! $type === 'meeting' ? t('Salle de réunion') : 'Coworking' !!}</span>
          @if (!empty($resource['preview_panorama']))@php $tourId = 'tour-' . (int)$index; $tourFull = synkra_panorama_is_full((string)$resource['preview_panorama']); $tourName = $tourFull ? 'Visite 360°' : 'Visite immersive'; @endphp
          <button type="button" class="site-button site-button-small site-tour-button" data-open-3d="{!! $tourId !!}">{!! $tourName !!}</button>
          <dialog class="synkra-3d-dialog" id="{!! $tourId !!}" aria-label="{{ $tourName . ' : ' . (string)$resource['name'] }}">
            <div class="synkra-3d-dialog-head"><strong>{{ $resource['name'] }} · {!! mb_strtolower($tourName) !!}</strong><button type="button" class="site-button site-button-small" data-close-3d>{{ t('Fermer') }}</button></div>
            <div class="synkra-3d" data-panorama data-src="{{ $resource['preview_panorama'] }}" role="img" aria-label="{{ ($tourFull ? 'Photo 360° de ' : 'Photo de ') . (string)$resource['name'] . '. Faites glisser pour regarder autour.' }}"></div>
            <p class="synkra-3d-hint">{!! $tourFull ? 'Faites glisser pour regarder tout autour de la salle' : 'Vraie photo de la salle : faites glisser pour regarder de gauche à droite' !!} ; zoom avec + et −, la molette ou deux doigts.</p>
          </dialog>
          @endif
        </div>
        <div class="site-card-body">
          <h3>{{ $resource['name'] }}</h3>
          <p class="site-card-meta"><span>{{ (string)($resource['city'] ?? '') }}</span><span>{!! $capacity === null ? t('Places libres') : sprintf(t('%d places'), $capacity) !!}</span></p>
          @if (!empty($resource['description']))<p class="site-card-text">{{ mb_strimwidth(business_site_french((string)$resource['description']), 0, 180, '…') }}</p>@endif
          <div class="site-card-foot">
            <p class="site-price"><strong>{{ $money($resource['price'], (string)$resource['currency']) }}</strong><span>/ {!! $resource['pricing_unit'] === 'day' ? te('jour') : te('heure') !!}</span></p>
            <button type="button" class="site-button site-button-small" data-book="{{ (string)($resource['public_id'] ?? '') }}" {!! $isPrivatePreview ? 'disabled' : '' !!}>{{ t('Réserver') }}</button>
          </div>
        </div>
      </article>
      @endforeach
    </div>
    @endif
  </section>

  @if ($shopVideo = business_video((string)$business['public_id']))<section class="site-section" aria-labelledby="video-title"><h2 id="video-title">{{ t('Notre vidéo') }}</h2><video controls preload="metadata" playsinline src="{{ asset($shopVideo['path']) }}" style="width:100%;max-height:560px;border-radius:18px;background:#000"></video>@if ($shopVideo['caption'] !== '')<p>{{ $shopVideo['caption'] }}</p>@endif</section>@endif
  @if ($gallery)
  <section class="site-section site-gallery" id="photos" aria-labelledby="photos-title">
    <div class="site-section-head" data-reveal><p class="site-eyebrow">{{ t('Photos') }}</p><h2 id="photos-title">{{ t('Découvrez-nous en images.') }}</h2></div>
    <div class="site-gallery-grid">@foreach ($gallery as $shot)<figure data-reveal><img src="{{ $shot['path'] }}" alt="{{ $shot['caption'] }}" loading="lazy">@if ($shot['caption'] !== '')<figcaption>{{ $shot['caption'] }}</figcaption>@endif</figure>@endforeach</div>
  </section>
  @endif

  <section class="site-section site-about" id="about" data-section="about" {!! $layout['show_about'] ? '' : 'hidden' !!} aria-labelledby="about-title">
    <div class="site-about-copy" data-reveal>
      <p class="site-eyebrow">{{ t('À propos') }}</p>
      <h2 id="about-title">{{ t('Bienvenue chez nous.') }}</h2>
      <p data-bind="hero.description">{{ $settings['hero']['description'] }}</p>
      @if (!empty($business['description']) && trim(business_site_french((string)$business['description'])) !== trim((string)$settings['hero']['description']))<p>{!! nl2br(auth_h(business_site_french((string)$business['description']))) !!}</p>@endif
    </div>
    <ol class="site-steps" data-reveal>
      <li><span>01</span><div><h3>{{ t('Choisissez') }}</h3><p>{{ t('Comparez les prestations, avec des prix clairs.') }}</p></div></li>
      <li><span>02</span><div><h3>{{ t('Envoyez votre demande') }}</h3><p>{{ t('L’équipe la reçoit tout de suite.') }}</p></div></li>
      <li><span>03</span><div><h3>{{ t('Recevez la confirmation') }}</h3><p>{{ t('Vous recevez un e-mail dès que c’est confirmé.') }}</p></div></li>
    </ol>
  </section>

  <section class="site-section site-contact" id="contact" data-section="contact" {!! $layout['show_contact'] ? '' : 'hidden' !!} aria-labelledby="contact-title">
    <div class="site-contact-card" data-reveal>
      <div>
        <p class="site-eyebrow">{{ t('Adresse et contact') }}</p>
        <h2 id="contact-title">{{ t('Au plaisir de vous accueillir.') }}</h2>
        <ul class="site-contact-list">
          @if ($address !== '')<li><span>{{ t('Adresse') }}</span><strong>{{ $address }}</strong></li>@endif
          @if (!empty($business['contact_email']))<li><span>{{ t('E-mail') }}</span><a href="mailto:{{ $business['contact_email'] }}">{{ $business['contact_email'] }}</a></li>@endif
          @if (!empty($business['contact_phone']))<li><span>{{ t('Téléphone') }}</span><a href="tel:{{ preg_replace('/[^0-9+]/', '', (string)$business['contact_phone']) }}">{{ $business['contact_phone'] }}</a></li>@endif
        </ul>
      </div>
      @if ($hoursByDay)
      <div class="site-hours">
        <h3>{{ t('Horaires d’ouverture') }}</h3>
        <dl>
          @foreach ($weekdayNames as $day => $label)@php $row = $hoursByDay[$day] ?? null; @endphp
            <div data-weekday="{!! $day !!}"><dt>{!! $label !!}</dt><dd>{!! !$row || $row['is_closed'] ? t('Fermé') : auth_h(substr((string)$row['opens_at'], 0, 5) . ' – ' . substr((string)$row['closes_at'], 0, 5)) !!}</dd></div>
          @endforeach
        </dl>
      </div>
      @endif
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="site-footer-inner">
    <p class="site-footer-brand"><strong data-bind="business_name">{{ $name }}</strong><span data-bind="tagline">{{ $settings['tagline'] }}</span></p>
    <nav aria-label="Footer"><a href="#spaces">{{ t('Prestations') }}</a><a href="#about">{{ t('À propos') }}</a><a href="#contact">{{ t('Contact') }}</a>@if (!$isPrivatePreview)<a href="{{ route('services.index') }}">{{ t('Tous les services') }}</a><a href="{{ route('legal.terms') }}">{{ t('Conditions') }}</a><a href="{{ route('legal.privacy') }}">{{ t('Confidentialité') }}</a>@endif</nav>
    <p class="site-powered">{{ t('Créé avec') }} <a href="{{ route('platform') }}">SYNKRA</a></p>
  </div>
</footer>

@if (!$isPrivatePreview)
<div class="site-drawer" data-drawer hidden>
  <div class="site-drawer-backdrop" data-drawer-close></div>
  <section class="site-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="drawer-title">
    <button type="button" class="site-drawer-close" data-drawer-close aria-label="{{ t('Fermer') }}">×</button>
    <p class="site-eyebrow" data-drawer-type>{{ t('Réservation') }}</p>
    <h2 id="drawer-title" data-drawer-name>{{ t('Réserver une salle') }}</h2>
    <p class="site-drawer-meta" data-drawer-meta></p>
    @if (!$viewer)
      <div class="site-drawer-gate">
        <p>{{ t('Connectez-vous ou créez un compte gratuit pour réserver.') }}</p>
        <a class="site-button" href="{{ route('login') }}?business={!! $encodedId !!}">{{ t('Se connecter') }}</a>
        <a class="site-button site-button-ghost" href="{{ route('login') }}?mode=signup&amp;business={!! $encodedId !!}">{{ t('Créer un compte') }}</a>
      </div>
    @else
    <form class="site-booking" data-booking-form novalidate>
      <div class="site-field"><label for="booking-date">{{ t('Date') }}</label><input id="booking-date" name="date" type="date" required></div>
      <div class="site-field" data-time-field><label for="booking-time">{{ t('Heure de début') }}</label><select id="booking-time" name="start_time" required></select><small data-hours-note></small></div>
      <div class="site-field-row">
        <div class="site-field"><label for="booking-duration" data-duration-label>{{ t('Durée') }}</label><select id="booking-duration" name="duration_units" required></select></div>
        <div class="site-field"><label for="booking-guests">{{ t('Personnes') }}</label><input id="booking-guests" name="guest_count" type="number" min="1" value="1" required></div>
      </div>
      <div class="site-field"><label for="booking-note">{{ t('Message pour l’équipe') }} <span>{{ t('(facultatif)') }}</span></label><textarea id="booking-note" name="note" maxlength="500" rows="2" placeholder="{{ t('Que devons-nous préparer ?') }}"></textarea></div>
      <div class="site-total" aria-live="polite"><span>{{ t('Total estimé') }}</span><strong data-total>—</strong></div>
      <p class="site-form-message" data-booking-message role="alert" hidden></p>
      <button type="submit" class="site-button site-button-block" data-booking-submit>{{ t('Envoyer la demande') }}</button>
      <p class="site-fineprint">{{ t('Vous pouvez annuler votre demande ici :') }} <a href="{{ route('reservations') }}?business={!! $encodedId !!}">{{ t('Mes réservations') }}</a>.</p>
    </form>
    <div class="site-success" data-booking-success hidden>
      <div class="site-success-mark" aria-hidden="true"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-16"/></svg></div>
      <h3>{{ t('Demande envoyée !') }}</h3>
      <p data-success-text>{{ t('Vous recevrez un e-mail dès que c’est confirmé.') }}</p>
      <a class="site-button" href="{{ route('reservations') }}?business={!! $encodedId !!}">{{ t('Voir mes réservations') }}</a>
    </div>
    @endif
  </section>
</div>
@endif
<script type="application/json" id="site-data">{!! json_encode($siteData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</body>
</html>
