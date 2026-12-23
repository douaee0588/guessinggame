<?php
declare(strict_types=1);

/**
 * Mise en page commune des pages de modules (espace pro et espace client).
 *
 * Structure :  barre latérale (marque, entreprise, menu)  |  contenu (en-tête animé, page)
 * Styles : modules/_core/module.css   ·   Animations : modules/_core/module.js
 * Toutes les animations s'arrêtent si le système demande moins de mouvement.
 */

/**
 * @param array{
 *   area?: 'pro'|'client'|'auto',
 *   business?: ?array,
 *   businesses?: list<array>,
 *   subtitle?: string,
 *   eyebrow?: string,
 *   icon?: string,                icône de l'en-tête (voir module_icon_paths())
 *   back?: array{0:string,1:string}, lien retour [libellé, url]
 *   actions?: string,             HTML déjà échappé affiché à droite du titre
 *   styles?: list<string>         feuilles de style en plus, chemins depuis la racine du site
 * } $options
 */
/**
 * Touche marocaine de chaque catégorie : un mot d'accueil en arabe (darija) et sa traduction,
 * choisi selon le dossier du module ouvert.
 * @return array{0:string,1:string}
 */
function module_moroccan_greeting(): array
{
    $dir = basename(dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? '')));
    $greetings = [
        '00-services'      => ['مرحبا بيك', 'Marhba bik — bienvenue chez vous'],
        '37-car-rental'    => ['طريق السلامة', 'Triq salama — bonne route'],
        '38-moroccan-food' => ['بالصحة', 'Bssaha — bon appétit'],
        '39-private-chef'  => ['مرحبا بالضياف', 'Marhba b’dyaf — nos invités sont rois'],
        '40-item-rental'   => ['نهار مبروك', 'Nhar mabrouk — que votre jour soit béni'],
        '41-experiences'   => ['مرحبا بكم فالمغرب', 'Marhba bikoum — bienvenue au Maroc'],
        '42-appointments'  => ['بالراحة', 'Brraha — prenez votre temps'],
    ];
    return $greetings[$dir] ?? ['مرحبا', 'Marhba — bienvenue'];
}

function module_page_start(string $title, array $options = []): void
{
    $area = $options['area'] ?? 'pro';
    if ($area === 'auto') $area = module_user_is_pro() ? 'pro' : 'client';
    $business = $options['business'] ?? null;
    $businesses = $options['businesses'] ?? [];
    $user = auth_user();
    $groups = module_nav_groups($area, $business);
    $current = module_current_page();
    $icon = $options['icon'] ?? module_nav_icon_for($groups, $current) ?? 'sparkle';
    // Pages client : la vraie photo du service remplace le symbole (en-tête et écran vide).
    $pagePhoto = $options['photo'] ?? null;
    // Location de véhicules et salles : vue agrandie des véhicules, photo des salles où l'on tourne.
    $vueAgrandie = in_array(basename(dirname((string)($_SERVER['SCRIPT_NAME'] ?? ''))), ['37-car-rental', '43-rooms'], true);
    if ($pagePhoto === null && $area === 'client') {
        foreach ($groups as $items) foreach ($items as $navItem) {
            if ($pagePhoto === null && in_array($current, $navItem['match'], true)) $pagePhoto = MODULE_NAV_PHOTOS[$navItem['label']] ?? null;
        }
    }
    // Boutique d'un professionnel : sa propre photo, jamais celle du métier.
    if (isset($options['shop']) && !business_media_uses_library((string)$options['shop'])) $pagePhoto = business_media_cover((string)$options['shop']);
    $GLOBALS['module_page_photo'] = $pagePhoto;
    if (function_exists('day_before_on_visit')) day_before_on_visit();
    // Page d'une boutique : ses couleurs, sa photo de couverture et sa galerie.
    $shopId = isset($options['shop']) ? (string)$options['shop'] : null;
    $GLOBALS['module_shop'] = $shopId;
    $shop = $shopId !== null ? business_shop_published($shopId) : null;
    $shopCover = $shopId !== null ? business_media_cover($shopId) : null;

    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    ?>
<!doctype html>
<html lang="fr" class="module-no-js">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light dark">
  <meta name="theme-color" content="#2437c6">
  <title><?= module_h($title) ?> · SYNKRA</title>
  <link rel="icon" href="<?= module_h(module_url('assets/platform/brand/logo-3d-128.png')) ?>">
  <link rel="stylesheet" href="<?= module_h(module_url('modules/_core/module.css?v=shop2')) ?>">
  <link rel="stylesheet" href="<?= module_h(module_url('css/refonte.css?v=1')) ?>">
  <?php foreach ($options['styles'] ?? [] as $style): ?><link rel="stylesheet" href="<?= module_h(module_url($style)) ?>"><?php endforeach; ?>
  <link rel="stylesheet" href="<?= module_h(module_url('modules/_core/refonte.css?v=1')) ?>"><?php if ($vueAgrandie): ?><link rel="stylesheet" href="<?= module_h(module_url('modules/_core/vue-agrandie.css?v=1')) ?>"><?php endif; ?>
  <script defer src="<?= module_h(module_url('js/photo-upload.js?v=1')) ?>"></script>
  <link rel="stylesheet" href="<?= module_h(module_url('css/assistant.css?v=ia1')) ?>"><script defer src="<?= module_h(module_url('js/assistant.js?v=ia2')) ?>"></script>
  <?php if ($shop !== null): ?><style><?= business_shop_css($shop['palette']) ?></style><?php endif; ?>
  <script>document.documentElement.classList.replace('module-no-js', 'module-js');</script>
  <script defer src="<?= module_h(module_url('modules/_core/module.js?v=shop1')) ?>"></script>
  <?php foreach ($options['scripts'] ?? [] as $script): ?><script defer src="<?= module_h(module_url($script)) ?>"></script><?php endforeach; ?>
</head>
<body class="module-page module-area-<?= module_h($area) ?>">
<?= module_icon_sprite() ?>
<a class="module-skip" href="#module-main">Aller au contenu</a>
<div class="module-shell">
  <aside class="module-sidebar" id="module-sidebar" aria-label="Menu">
    <div class="module-aurora" aria-hidden="true"><i></i><i></i><i></i></div>
    <a class="module-brand" href="<?= module_h(module_url('platform.php')) ?>">
      <span class="module-brand-mark" aria-hidden="true"><img src="<?= module_h(module_url('assets/platform/brand/logo-3d-128.png')) ?>" alt="" onerror="this.remove()"></span>
      <span class="module-brand-word">SYNKRA</span>
    </a>

    <?php if ($area === 'pro' && $business): ?>
      <div class="module-business-card">
        <span class="module-avatar module-avatar-square" aria-hidden="true"><?= module_h(module_initials((string)$business['display_name'])) ?></span>
        <div>
          <small>Entreprise</small>
          <?php if (count($businesses) > 1): ?>
            <form method="get" class="module-business-picker">
              <label class="module-sr-only" for="module-business">Changer d’entreprise</label>
              <select id="module-business" name="business" data-autosubmit>
                <?php foreach ($businesses as $item): ?>
                  <option value="<?= module_h($item['public_id']) ?>" <?= $business['id'] === $item['id'] ? 'selected' : '' ?>><?= module_h($item['display_name']) ?></option>
                <?php endforeach; ?>
              </select>
              <noscript><button type="submit">OK</button></noscript>
            </form>
          <?php else: ?>
            <strong><?= module_h($business['display_name']) ?></strong>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <nav class="module-nav" aria-label="Navigation principale">
      <?php foreach ($groups as $groupLabel => $items): if ($items === []) continue; ?>
        <p class="module-nav-group"><?= module_h($groupLabel) ?></p>
        <ul>
          <?php foreach ($items as $item): $active = in_array($current, $item['match'], true); ?>
            <li><a href="<?= module_h($item['href']) ?>" <?= $active ? 'aria-current="page" class="is-active"' : '' ?>>
              <?php $navPhoto = $area === 'client' ? (MODULE_NAV_PHOTOS[$item['label']] ?? null) : null; ?>
            <?php if ($navPhoto): ?><img class="module-nav-photo" src="<?= module_h(module_url($navPhoto)) ?>" alt="" width="34" height="34"><?php else: ?><?= module_icon($item['icon']) ?><?php endif; ?><span><?= module_h($item['label']) ?></span>
              <?php if ($item['badge'] > 0): ?><span class="module-badge" aria-label="<?= (int)$item['badge'] ?> non lues"><?= (int)$item['badge'] ?></span><?php endif; ?>
            </a></li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    </nav>

    <?php if ($user): ?>
      <div class="module-sidebar-user">
        <span class="module-avatar" aria-hidden="true"><?= module_h(module_initials((string)$user['first_name'] . ' ' . (string)($user['last_name'] ?? ''))) ?></span>
        <span><strong><?= module_h((string)$user['first_name']) ?></strong><small><?= $area === 'pro' ? 'Espace professionnel' : 'Espace client' ?></small></span>
      </div>
    <?php endif; ?>
  </aside>

  <div class="module-content">
    <header class="module-topbar">
      <button class="module-menu-button" type="button" aria-controls="module-sidebar" aria-expanded="false" data-menu-toggle>
        <?= module_icon('menu') ?><span class="module-sr-only">Ouvrir le menu</span>
      </button>
      <a class="module-topbar-brand" href="<?= module_h(module_url('platform.php')) ?>">SYNKRA</a>
    </header>

    <main id="module-main" class="module-main">
      <?php if ($shopCover !== null): ?>
        <figure class="module-shop-cover" data-reveal><img src="<?= module_h(module_url($shopCover)) ?>" alt="">
          <?php if ($shop !== null): ?><figcaption><strong><?= module_h((string)($shop['hero']['headline'] ?? '')) ?></strong><span><?= module_h((string)($shop['hero']['description'] ?? '')) ?></span></figcaption><?php endif; ?></figure>
      <?php endif; ?>
      <header class="module-hero" data-reveal>
        <div class="module-hero-art" aria-hidden="true"><i></i><i></i><i></i><svg viewBox="0 0 400 120" preserveAspectRatio="none"><path d="M0 80 C 80 20, 160 120, 240 60 S 360 10, 400 50"/><path d="M0 100 C 100 50, 180 130, 260 80 S 360 40, 400 70"/></svg><?php if ($pagePhoto): ?><span class="module-arch<?= str_contains((string)$pagePhoto, 'assets/cars/photos/') ? ' is-objet' : '' ?>"><img src="<?= module_h(module_url($pagePhoto)) ?>" alt=""></span><?php endif; ?></div>
        <?php if (!empty($options['back'])): ?>
          <a class="module-back" href="<?= module_h($options['back'][1]) ?>"><?= module_icon('arrow-left') ?><?= module_h($options['back'][0]) ?></a>
        <?php endif; ?>
        <div class="module-hero-row">
          <?php if ($pagePhoto): ?><span class="module-hero-icon has-photo" aria-hidden="true"><img src="<?= module_h(module_url($pagePhoto)) ?>" alt="" width="56" height="56"></span><?php else: ?><span class="module-hero-icon" aria-hidden="true"><?= module_icon($icon) ?></span><?php endif; ?>
          <div class="module-hero-text">
            <?php $eyebrow = $options['eyebrow'] ?? ($business['display_name'] ?? null); if ($eyebrow): ?><p class="module-eyebrow"><?= module_h((string)$eyebrow) ?></p><?php endif; ?>
            <h1><?= module_h($title) ?></h1>
            <?php if (!empty($options['subtitle'])): ?><p class="module-subtitle"><?= module_h($options['subtitle']) ?></p><?php endif; ?>
            <?php [$greetingAr, $greetingFr] = module_moroccan_greeting(); ?><p class="module-greeting"><span lang="ar" dir="rtl"><?= module_h($greetingAr) ?></span><small><?= module_h($greetingFr) ?></small></p>
          </div>
          <?php if (!empty($options['actions'])): ?><div class="module-hero-actions"><?= $options['actions'] ?></div><?php endif; ?>
        </div>
      </header>

      <div class="module-toasts" aria-live="polite">
        <?php foreach (module_take_flashes() as $flash): $isError = $flash['type'] === 'error'; ?>
          <div class="module-flash module-flash-<?= module_h($flash['type']) ?>" role="<?= $isError ? 'alert' : 'status' ?>">
            <?= module_icon($isError ? 'alert' : 'check') ?><span><?= module_h($flash['message']) ?></span>
            <button type="button" class="module-flash-close" data-dismiss aria-label="Fermer le message"><?= module_icon('close') ?></button>
          </div>
        <?php endforeach; ?>
      </div>
<?php
}

function module_page_end(): void
{
    $gallery = isset($GLOBALS['module_shop']) ? business_media_gallery($GLOBALS['module_shop']) : [];
    if ($gallery !== []): ?>
      <section class="module-spa-gallery" aria-label="Nos photos"><h2 class="module-spa-title">Nos photos</h2><div class="module-occasions">
        <?php foreach ($gallery as $shot): ?><figure><img src="<?= module_h(module_url($shot['path'])) ?>" alt="<?= module_h($shot['caption']) ?>" loading="lazy"><?php if ($shot['caption'] !== ''): ?><figcaption><strong><?= module_h($shot['caption']) ?></strong></figcaption><?php endif; ?></figure><?php endforeach; ?>
      </div></section>
    <?php endif; ?>
    </main>
    <footer class="module-foot"><span>SYNKRA</span> · Imagine it. Build it. Make it yours.</footer>
  </div>
</div>
<div class="module-scrim" data-menu-close hidden></div>
<?php $assistantContext = 'platform'; $assistantBase = module_url(''); $assistantAccent = '#c4673f'; $assistantCsrf = auth_csrf_token(); require SYNKRA_ROOT . '/templates/assistant-widget.php'; ?>
</body>
</html>
<?php
}

/* ---------------------------------------------------------------------
 * Menu
 * ------------------------------------------------------------------- */

/** « 21-crm/customer.php » pour la page en cours. */
/** Service affiché par la page (caftans, vélos, hammam…), pour allumer la bonne entrée du menu. */
function module_nav_type(?string $type = null): ?string
{
    static $current = null;
    if ($type !== null) $current = $type;
    return $current;
}

function module_current_page(): string
{
    $script = (string)($_SERVER['SCRIPT_FILENAME'] ?? '');
    $page = basename(dirname($script)) . '/' . basename($script);
    return module_nav_type() !== null ? $page . '?type=' . module_nav_type() : $page;
}

function module_user_is_pro(): bool
{
    return auth_user_has_role('business_owner');
}

/**
 * Groupes du menu ; seuls les modules réellement présents sont affichés.
 * @return array<string, list<array{label:string, href:string, icon:string, badge:int, match:list<string>}>>
 */
function module_nav_groups(string $area, ?array $business): array
{
    $query = $business ? ['business' => $business['public_id']] : [];
    $item = static function (string $module, string $page, string $label, string $icon, array $q = [], array $alsoActive = [], int $badge = 0): ?array {
        if (!is_file(SYNKRA_ROOT . '/modules/' . $module . '/' . $page)) return null;
        $match = array_merge([$module . '/' . $page . (isset($q['type']) ? '?type=' . $q['type'] : '')], array_map(static fn($p) => $module . '/' . $p, $alsoActive));
        return ['label' => $label, 'href' => module_link($module, $page, $q), 'icon' => $icon, 'badge' => $badge, 'match' => $match];
    };
    $external = static fn(string $path, string $label, string $icon): array => ['label' => $label, 'href' => module_url($path), 'icon' => $icon, 'badge' => 0, 'match' => []];

    $unread = 0;
    if (function_exists('notifications_unread_count') && ($user = auth_user())) {
        try { $unread = notifications_unread_count(auth_db(), (int)$user['id']); } catch (Throwable) { $unread = 0; }
    }

    if ($area === 'pro') {
        // Les pages propres à une activité (voitures, cuisine, chef) n'apparaissent
        // que pour les entreprises de ce type.
        $type = '';
        if ($business) {
            try { $type = module_business_type_key(auth_db(), (int)$business['id']); } catch (Throwable) { $type = ''; }
        }
        $groups = [
            'Pilotage' => [
                $external('professional-workspace.php', 'Espace pro', 'home'),
                ...($business ? [
                    $external('business-customization.php?business=' . rawurlencode((string)$business['public_id']), 'Design de ma boutique', 'sliders'),
                    $external('business-photos.php?business=' . rawurlencode((string)$business['public_id']), 'Mes photos', 'heart'),
                ] : []),
                $item('00-services', 'index.php', 'Tous les services', 'sparkle'),
                $item('36-analytics', 'dashboard.php', 'Statistiques', 'chart', $query),
            ],
            'Clientèle' => [
                $item('21-crm', 'customers.php', 'Clients', 'users', $query, ['customer.php']),
                $item('14-reviews', 'manage.php', 'Avis', 'star', $query),
                $item('12-promo-codes', 'manage.php', 'Codes promo', 'tag', $query),
                ...(in_array($type, ['car_rental', 'outfit_rental', 'bike_scooter', 'hammam_spa', 'photo_studio', 'driver_service', 'moroccan_kitchen', 'wedding_caterer', 'pastry_orders'], true) ? [
                    $item('44-special-offers', 'manage.php', 'Offres spéciales', 'sparkle', $query),
                ] : []),
            ],
            'Activité' => [
                ...($type === 'car_rental' ? [
                    $item('37-car-rental', 'fleet.php', 'Flotte', 'car', $query),
                    $item('37-car-rental', 'rentals.php', 'Locations', 'key', $query),
                ] : []),
                ...(in_array($type, ['moroccan_kitchen', 'wedding_caterer', 'pastry_orders'], true) ? [
                    $item('38-moroccan-food', 'menu.php', 'Menu', 'tajine', $query),
                    $item('38-moroccan-food', 'orders.php', 'Commandes', 'cart', $query),
                ] : []),
                ...($type === 'private_chef' ? [
                    $item('39-private-chef', 'chef.php', 'Profil et menus', 'chef', $query),
                    $item('39-private-chef', 'bookings.php', 'Demandes', 'calendar', $query),
                ] : []),
                ...(in_array($type, ['outfit_rental', 'bike_scooter'], true) ? [
                    $item('40-item-rental', 'items.php', 'Articles et stock', 'dress', $query),
                    $item('40-item-rental', 'rentals.php', 'Locations', 'key', $query),
                ] : []),
                ...(in_array($type, ['cooking_class', 'desert_tours'], true) ? [
                    $item('41-experiences', 'manage.php', 'Activités et séances', 'compass', $query),
                    $item('41-experiences', 'participants.php', 'Participants', 'users', $query),
                ] : []),
                ...(in_array($type, ['hammam_spa', 'photo_studio', 'driver_service'], true) ? [
                    $item('42-appointments', 'services.php', 'Prestations et horaires', 'sliders', $query),
                    $item('42-appointments', 'agenda.php', 'Agenda', 'calendar', $query),
                ] : []),
            ],
            'Communication' => [
                $item('20-notifications', 'reminders.php', 'Rappels', 'clock', $query),
                $item('20-notifications', 'index.php', 'Notifications', 'bell', [], [], $unread),
            ],
        ];
    } else {
        $groups = [
            'Mon espace' => [
                $item('00-services', 'index.php', 'Tous les services', 'sparkle'),
                $external('account.php?theme=platform', 'Mon compte', 'user'),
                $external('reservations.php?theme=platform', 'Mes réservations', 'calendar'),
                $item('15-favorites', 'index.php', 'Favoris', 'heart'),
                $item('14-reviews', 'mine.php', 'Mes avis', 'star', [], ['write.php']),
            ],
            'Réserver et commander' => [
                $item('43-rooms', 'browse.php', 'Salles et coworking', 'building'),
                $item('37-car-rental', 'agencies.php', 'Location de véhicules', 'car', [], ['agency.php', 'search.php', 'book.php']),
                $item('38-moroccan-food', 'order.php', 'Cuisine marocaine', 'tajine'),
                $item('38-moroccan-food', 'order.php', 'Traiteur et réceptions', 'utensils', ['type' => 'traiteur']),
                $item('39-private-chef', 'book.php', 'Chef à domicile', 'chef'),
                $item('40-item-rental', 'browse.php', 'Caftans et tenues', 'dress', ['type' => 'outfit_rental']),
                $item('40-item-rental', 'browse.php', 'Vélos et scooters', 'bike', ['type' => 'bike_scooter']),
                $item('41-experiences', 'browse.php', 'Cours de cuisine', 'tajine', ['type' => 'cooking_class']),
                $item('41-experiences', 'browse.php', 'Excursions', 'compass', ['type' => 'desert_tours']),
                $item('42-appointments', 'browse.php', 'Hammam et spa', 'drop', ['type' => 'hammam_spa']),
                $item('42-appointments', 'browse.php', 'Studio photo', 'camera', ['type' => 'photo_studio']),
                $item('42-appointments', 'browse.php', 'Chauffeur privé', 'car', ['type' => 'driver_service']),
            ],
            'Mes commandes' => [
                $item('37-car-rental', 'mine.php', 'Mes locations', 'key'),
                $item('38-moroccan-food', 'mine.php', 'Mes repas', 'cart'),
                $item('39-private-chef', 'mine.php', 'Mes chefs', 'calendar'),
                $item('40-item-rental', 'mine.php', 'Mes articles loués', 'key'),
                $item('41-experiences', 'mine.php', 'Mes activités', 'compass'),
                $item('42-appointments', 'mine.php', 'Mes rendez-vous', 'clock'),
            ],
            'Messages' => [
                $item('20-notifications', 'index.php', 'Notifications', 'bell', [], [], $unread),
                $item('20-notifications', 'preferences.php', 'Préférences', 'sliders'),
            ],
        ];
    }
    return array_filter(array_map(static fn(array $items): array => array_values(array_filter($items)), $groups));
}

/** Menu client : une vraie photo à la place du symbole, par libellé. */
const MODULE_NAV_PHOTOS = [
    'Salles et coworking' => 'assets/images/salle-reunion-lumineuse.jpg',
    'Location de véhicules' => 'assets/cars/photos/ford-bronco--hot-pepper-red.webp',
    'Cuisine marocaine' => 'assets/food/photos/couscous-7.webp',
    'Traiteur et réceptions' => 'assets/food/photos/nour-buffet-jardin.webp',
    'Chef à domicile' => 'assets/chef/photos/service.webp',
    'Caftans et tenues' => 'assets/outfits/photos/temara-caftan-blanc.webp',
    'Vélos et scooters' => 'assets/bikes/photos/velos-plage.webp',
    'Cours de cuisine' => 'assets/experiences/photos/cuisine-preparation.webp',
    'Excursions' => 'assets/experiences/photos/desert-camp-feu.webp',
    'Hammam et spa' => 'assets/spa/photos/hammam.webp',
    'Studio photo' => 'assets/studio/photos/plateau-blanc.webp',
    'Chauffeur privé' => 'assets/driver/photos/berline-van.webp',
    'Mes locations' => 'assets/cars/photos/dacia-logan--gris-comete.webp',
    'Mes repas' => 'assets/food/photos/mes-repas.webp',
    'Mes chefs' => 'assets/chef/photos/mes-chefs.webp',
    'Mes articles loués' => 'assets/outfits/photos/mes-articles.webp',
    'Mes activités' => 'assets/experiences/photos/desert-dromadaires.webp',
    'Mes rendez-vous' => 'assets/spa/photos/mes-rendez-vous.webp',
];

function module_nav_icon_for(array $groups, string $current): ?string
{
    foreach ($groups as $items) foreach ($items as $item) if (in_array($current, $item['match'], true)) return $item['icon'];
    return null;
}

/* ---------------------------------------------------------------------
 * Composants
 * ------------------------------------------------------------------- */

/** Tracés des icônes (24 × 24, trait). */
function module_icon_paths(): array
{
    return [
        'home' => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M8 17v-5M13 17V8M18 17v-9"/>',
        'users' => '<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2M16 3.13a4 4 0 0 1 0 7.75M22 21v-2a4 4 0 0 0-3-3.87"/>',
        'star' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
        'tag' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/>',
        'heart' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'sliders' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<path d="M20 6L9 17l-5-5"/>',
        'alert' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>',
        'close' => '<path d="M18 6L6 18M6 6l12 12"/>',
        'arrow-left' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/>',
        'message' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'pin' => '<path d="M12 17v5M9 3h6l-1 6 3 3H7l3-3z"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="M17.94 17.94A10 10 0 0 1 12 20c-7 0-11-8-11-8a18 18 0 0 1 5.06-5.94M9.9 4.24A9 9 0 0 1 12 4c7 0 11 8 11 8a18 18 0 0 1-2.16 3.19M1 1l22 22"/>',
        'trash' => '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
        'external' => '<path d="M7 17L17 7M8 7h9v9"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'building' => '<path d="M3 21h18M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1"/>',
        'sparkle' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
        'send' => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/>',
        'filter' => '<path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>',
        'car' => '<path d="M5 17H3v-5l2-5h14l2 5v5h-2"/><path d="M3 12h18"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M9.5 17h5"/>',
        'utensils' => '<path d="M4 2v7a3 3 0 0 0 3 3v10M10 2v7a3 3 0 0 1-3 3M7 2v6"/><path d="M17 22V2c2.5 1.5 4 4 4 8h-4"/>',
        'chef' => '<path d="M6 13.9A4 4 0 0 1 7.5 6a5 5 0 0 1 9 0A4 4 0 0 1 18 13.9V21H6z"/><path d="M6 17h12"/>',
        'tajine' => '<path d="M12 3v2"/><path d="M12 5c-3 3-6 7-7 11h14c-1-4-4-8-7-11z"/><path d="M2 16h20l-2 4H4z"/>',
        'truck' => '<path d="M1 4h14v12H1zM15 8h4l3 4v4h-7"/><circle cx="5.5" cy="18.5" r="2"/><circle cx="18.5" cy="18.5" r="2"/>',
        'location' => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
        'flame' => '<path d="M12 22a7 7 0 0 0 7-7c0-4-3-6-4-10-2 2-3 4-3 6-1-1-2-2-2-4-3 2-5 5-5 8a7 7 0 0 0 7 7z"/>',
        'leaf' => '<path d="M11 20A7 7 0 0 1 4 13c0-6 6-10 16-10 0 10-4 16-9 17z"/><path d="M4 21c3-6 7-9 12-11"/>',
        'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="M10.7 12.3L21 2M17 6l3 3M14 9l2 2"/>',
        'gauge' => '<path d="M12 14l4-4"/><path d="M3.3 19a10 10 0 1 1 17.4 0z"/>',
        'speed' => '<path d="M12 13l5-5"/><circle cx="12" cy="13" r="1.5"/><path d="M4.9 19.5a9 9 0 1 1 14.2 0"/>',
        'bolt' => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
        'bag' => '<rect x="4" y="7" width="16" height="13" rx="2"/><path d="M9 7V4h6v3"/><path d="M8 11v5M16 11v5"/>',
        'cart' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 7H6"/>',
        'dress' => '<path d="M9 3h6l1 3 5 4-2 3-3-2 2 10H6l2-10-3 2-2-3 5-4z"/><path d="M12 6v15M10 9h4"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
        'camera' => '<path d="M3 8a2 2 0 0 1 2-2h2l2-3h6l2 3h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="13" r="4"/>',
        'bike' => '<circle cx="5.5" cy="17" r="3.5"/><circle cx="18.5" cy="17" r="3.5"/><path d="M5.5 17l4-8h6l3 8M9.5 9L8 6H6M12 17l3.5-8"/>',
        'drop' => '<path d="M12 2.7l5.7 5.7a8 8 0 1 1-11.4 0z"/>',
        'ban' => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
    ];
}

/** Planche d'icônes insérée une fois en haut de page ; module_icon() y fait référence. */
function module_icon_sprite(): string
{
    $html = '<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">';
    foreach (module_icon_paths() as $name => $paths) {
        $html .= '<symbol id="mi-' . $name . '" viewBox="0 0 24 24">' . $paths . '</symbol>';
    }
    return $html . '</svg>';
}

function module_icon(string $name, string $class = ''): string
{
    return '<svg class="module-icon' . ($class !== '' ? ' ' . module_h($class) : '') . '" aria-hidden="true" focusable="false"><use href="#mi-' . module_h($name) . '"/></svg>';
}

/** Initiales (2 lettres) pour les avatars. */
function module_initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $initials = mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '');
    return mb_strtoupper($initials);
}

/** Avatar rond avec une teinte stable dérivée du nom (une des 4 couleurs de la marque). */
function module_avatar(string $name): string
{
    $tone = abs(crc32($name)) % 4;
    return '<span class="module-avatar module-tone-' . $tone . '" aria-hidden="true">' . module_h(module_initials($name)) . '</span>';
}

/** État vide illustré, avec une action facultative [libellé, url]. */
function module_empty_state(string $icon, string $title, string $text = '', ?array $action = null): string
{
    $photo = $GLOBALS['module_page_photo'] ?? null;
    $art = is_string($photo) && $photo !== ''
        ? '<span class="module-empty-photo" aria-hidden="true"><img src="' . module_h(module_url($photo)) . '" alt=""></span>'
        : '<span class="module-empty-icon" aria-hidden="true"><i></i>' . module_icon($icon) . '</span>';
    return '<div class="module-empty" data-reveal>' . $art
        . '<p class="module-empty-title">' . module_h($title) . '</p>'
        . ($text !== '' ? '<p class="module-empty-text">' . module_h($text) . '</p>' : '')
        . ($action ? '<a class="module-button module-button-small" href="' . module_h($action[1]) . '">' . module_h($action[0]) . '</a>' : '')
        . '</div>';
}

/**
 * Tuile d'indicateur. $value est le texte affiché ; $number, s'il est donné,
 * sert à l'animation du compteur (le texte final reste celui de $value).
 */
function module_kpi(string $label, string $value, string $icon, string $footHtml = '', ?float $number = null, int $tone = 0): string
{
    $count = $number !== null ? ' data-count="' . module_h((string)$number) . '"' : '';
    return '<div class="module-kpi module-tone-' . ($tone % 4) . '" data-reveal>'
        . '<span class="module-kpi-icon" aria-hidden="true">' . module_icon($icon) . '</span>'
        . '<span class="module-kpi-label">' . module_h($label) . '</span>'
        . '<strong class="module-kpi-value"' . $count . '>' . module_h($value) . '</strong>'
        . ($footHtml !== '' ? '<span class="module-kpi-foot">' . $footHtml . '</span>' : '')
        . '</div>';
}

/** Jauge horizontale (0–100 %). */
function module_meter(float $percent, string $class = ''): string
{
    $percent = max(0, min(100, $percent));
    return '<span class="module-meter ' . module_h($class) . '" aria-hidden="true"><span style="--value: ' . round($percent, 1) . '%"></span></span>';
}

/**
 * Filtre en pastilles : [clé => libellé], lien construit par $href(clé).
 * @param array<string,string> $items
 */
function module_segmented(array $items, string $current, callable $href, string $label): string
{
    $html = '<nav class="module-segmented" aria-label="' . module_h($label) . '">';
    foreach ($items as $key => $text) {
        $active = (string)$key === $current;
        $html .= '<a href="' . module_h($href((string)$key)) . '"' . ($active ? ' aria-current="page" class="is-active"' : '') . '>' . module_h($text) . '</a>';
    }
    return $html . '</nav>';
}

/** Pastille d'état : tone = ok | warn | off | info. */
function module_status(string $label, string $tone = 'info'): string
{
    return '<span class="module-status module-status-' . module_h($tone) . '">' . module_h($label) . '</span>';
}

/** Pagination « Précédent / Suivant ». */
function module_pagination(int $page, int $totalItems, int $perPage, array $query = []): void
{
    $pages = max(1, (int)ceil($totalItems / $perPage));
    if ($pages <= 1) return;
    echo '<nav class="module-pagination" aria-label="Pagination">';
    echo $page > 1 ? '<a class="module-button module-button-small module-button-light" href="?' . module_h(http_build_query($query + ['page' => $page - 1])) . '">' . module_icon('arrow-left') . 'Précédent</a>' : '<span></span>';
    echo '<span class="module-meta">Page ' . $page . ' sur ' . $pages . '</span>';
    echo $page < $pages ? '<a class="module-button module-button-small module-button-light" href="?' . module_h(http_build_query($query + ['page' => $page + 1])) . '">Suivant' . module_icon('arrow-right') . '</a>' : '<span></span>';
    echo '</nav>';
}

/** Champs cachés communs à tous les formulaires POST des modules. */
function module_form_tokens(?array $business = null): string
{
    $html = '<input type="hidden" name="csrf" value="' . module_h(auth_csrf_token()) . '">';
    if ($business) $html .= '<input type="hidden" name="business_public_id" value="' . module_h($business['public_id']) . '">';
    return $html;
}

/** Étoiles accessibles pour une note de 0 à 5. */
function module_stars(float $rating): string
{
    $full = (int)round($rating);
    return '<span class="module-stars" role="img" aria-label="' . module_h(number_format($rating, 1, ',', '')) . ' sur 5">'
        . str_repeat('<i class="on">★</i>', $full) . str_repeat('<i>★</i>', 5 - $full) . '</span>';
}

/**
 * Étapes d'avancement génériques.
 * @param array<string,string> $steps clé d'état => libellé, dans l'ordre
 */
function module_steps(array $steps, string $current, bool $finished = false): string
{
    $keys = array_keys($steps);
    $position = array_search($current, $keys, true);
    if ($position === false) return '';
    $html = '<ol class="module-steps" aria-label="Avancement">';
    foreach ($keys as $index => $key) {
        $state = $finished || $index < $position ? 'is-done' : ($index === $position ? 'is-current' : '');
        $html .= '<li class="' . $state . '"' . ($state === 'is-current' ? ' aria-current="step"' : '') . '><span>' . module_h($steps[$key]) . '</span></li>';
    }
    return $html . '</ol>';
}

