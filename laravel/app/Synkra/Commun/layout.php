<?php
declare(strict_types=1);

/**
 * Mise en page commune des pages de modules (espace pro et espace client).
 *
 * Structure :  barre latérale (marque, entreprise, menu)  |  contenu (en-tête animé, page)
 * Gabarit : resources/views/layouts/module.blade.php   ·   Styles : public/css/module.css   ·   Animations : public/js/module.js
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
    $dir = basename(dirname(legacy_current_page()));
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

/**
 * Données de la mise en page commune (resources/views/layouts/module.blade.php) :
 * menu, icône et photo de la page, entreprise choisie, message d'accueil.
 * @return array<string,mixed>
 */
function module_layout_data(string $title, array $options = []): array
{
    $area = $options['area'] ?? 'pro';
    if ($area === 'auto') $area = module_user_is_pro() ? 'pro' : 'client';
    $business = $options['business'] ?? null;
    $groups = module_nav_groups($area, $business);
    $current = module_current_page();
    // Pages client : la vraie photo du service remplace le symbole (en-tête et écran vide).
    $pagePhoto = $options['photo'] ?? null;
    if ($pagePhoto === null && $area === 'client') {
        foreach ($groups as $items) foreach ($items as $navItem) {
            if ($pagePhoto === null && in_array($current, $navItem['match'], true)) $pagePhoto = MODULE_NAV_PHOTOS[$navItem['label']] ?? null;
        }
    }
    // Boutique d'un professionnel : sa propre photo, jamais celle du métier ; ses couleurs, sa couverture et sa galerie.
    $shopId = isset($options['shop']) ? (string)$options['shop'] : null;
    if ($shopId !== null && !business_media_uses_library($shopId)) $pagePhoto = business_media_cover($shopId);
    $panel = ($panelId = $options['panel'] ?? $shopId) !== null ? shop_panel(auth_db(), (string)$panelId, $options['room'] ?? null) : null;
    // Réglages du studio : ceux que l'entreprise a publiés, ou son brouillon dans l'aperçu privé.
    $shop = $options['shop_settings'] ?? ($shopId !== null ? business_shop_published($shopId) : null);
    if ($shop !== null) {
        if ((isset($options['shop_settings']) && $title !== 'Salles et coworking') || $title === ($panel['display_name'] ?? null)) $title = (string)$shop['business_name'];
        if ($pagePhoto === null || !isset($options['photo'])) $pagePhoto = business_shop_photo((string)$shopId, $shop) ?? $pagePhoto;
    }
    request()->attributes->set('module_page_photo', $pagePhoto);
    day_before_on_visit();
    return [
        'title' => $title, 'options' => $options, 'area' => $area, 'video' => isset($options['shop']) ? business_video((string)$options['shop']) : null, 'business' => $business,
        'businesses' => $options['businesses'] ?? [], 'user' => auth_user(), 'groups' => $groups, 'current' => $current,
        'icon' => $options['icon'] ?? module_nav_icon_for($groups, $current) ?? 'sparkle', 'pagePhoto' => $pagePhoto,
        'shop' => $shop,
        'shopCover' => $shopId !== null ? business_media_cover($shopId) : null,
        'panel' => $panel,
        'gallery' => $shopId !== null ? business_media_gallery($shopId) : [],
        // Location de véhicules et salles : vue agrandie des véhicules, photo des salles où l'on tourne.
        'vueAgrandie' => request()->routeIs('cars.*', 'rooms.*'),
    ];
}

/* ---------------------------------------------------------------------
 * Menu
 * ------------------------------------------------------------------- */

/** « 21-crm/customer.php » pour la page en cours. */
/** Service affiché par la page (caftans, vélos, hammam…), pour allumer la bonne entrée du menu. */
function module_nav_type(?string $type = null): ?string
{
    if ($type !== null) request()->attributes->set('module_nav_type', $type);
    return request()->attributes->get('module_nav_type');
}

function module_current_page(): string
{
    $script = legacy_current_page();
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
        if (!isset(config('legacy')['modules/' . $module . '/' . $page])) return null;
        $match = array_merge([$module . '/' . $page . (isset($q['type']) ? '?type=' . $q['type'] : '')], array_map(static fn($p) => $module . '/' . $p, $alsoActive));
        return ['label' => $label, 'href' => module_link($module, $page, $q), 'icon' => $icon, 'badge' => $badge, 'match' => $match];
    };
    // Pages hors modules : $names = noms de route qui allument l'entrée du menu.
    $external = static fn(string $path, string $label, string $icon, string ...$names): array => ['label' => $label, 'href' => $path, 'icon' => $icon, 'badge' => 0,
        'match' => $names !== [] && request()->routeIs(...$names) ? [module_current_page()] : []];

    $unread = 0;
    if (function_exists('notifications_unread_count') && ($user = auth_user())) {
        try { $unread = notifications_unread_count(auth_db(), (int)$user['id']); } catch (Throwable) { $unread = 0; }
    }

    if ($area === 'admin') {
        $admin = static fn(string $name, string $label, string $icon, int $badge = 0, string $detail = ''): array => ['label' => $label, 'href' => route($name), 'icon' => $icon,
            'badge' => $badge, 'match' => request()->routeIs($name, $detail) ? [module_current_page()] : []];
        $pending = (int)auth_db()->query("SELECT COUNT(*) FROM businesses WHERE verification_status='pending'")->fetchColumn();
        admin_ensure_schema(auth_db());
        $groups = [
            'Administration' => [
                $admin('admin.dashboard', 'Statistiques', 'chart'),
                $admin('admin.index', 'Demandes', 'inbox', $pending),
                $admin('admin.complaints', 'Réclamations', 'message', complaint_counts(auth_db())['new'] ?? 0),
                $admin('admin.businesses', 'Entreprises', 'building', 0, 'admin.business'),
                $admin('admin.users', 'Utilisateurs', 'users', 0, 'admin.user'),
                $admin('admin.orders', 'Commandes', 'cart'),
                $admin('admin.categories', 'Services', 'sparkle'),
                $admin('admin.announcements', 'Annonces', 'send'),
                $admin('admin.alerts', 'Alertes', 'alert'),
                $admin('admin.team', 'Équipe', 'users'),
                $admin('admin.journal', 'Journal', 'clock'),
            ],
            'Mon espace' => [
                $item('20-notifications', 'index.php', 'Notifications', 'bell', [], [], $unread),
                $external(route('platform'), 'Voir la plateforme', 'home'),
                $external(route('account'), 'Mon compte', 'user', 'account'),
                $item('49-account', 'security.php', 'Profil et sécurité', 'key'),
            ],
        ];
    } elseif ($area === 'pro') {
        // Les pages propres à une activité (voitures, cuisine, chef) n'apparaissent
        // que pour les entreprises de ce type.
        $type = '';
        if ($business) {
            try { $type = module_business_type_key(auth_db(), (int)$business['id']); } catch (Throwable) { $type = ''; }
        }
        $groups = [
            'Pilotage' => [
                $external(route('professional-workspace'), 'Espace pro', 'home', 'professional-workspace', 'professional-enrollment', 'business.onboarding', 'business.verification'),
                ...($business ? [
                    $external(route('business.customization') . '?business=' . rawurlencode((string)$business['public_id']), 'Design de ma boutique', 'sliders'),
                    $external(route('business.photos') . '?business=' . rawurlencode((string)$business['public_id']), 'Mes photos', 'heart', 'business.photos'),
                    $external(route('business.settings') . '?business=' . rawurlencode((string)$business['public_id']), 'Infos et horaires', 'clock', 'business.settings'),
                ] : []),
                $item('00-services', 'index.php', 'Tous les services', 'sparkle'),
                $item('36-analytics', 'dashboard.php', 'Statistiques', 'chart', $query),
            ],
            'Clientèle' => [
                $item('21-crm', 'customers.php', 'Clients', 'users', $query, ['customer.php']),
                $item('50-invoices', 'business.php', 'Factures', 'download', $query),
                $item('14-reviews', 'manage.php', 'Avis', 'star', $query),
                $item('12-promo-codes', 'manage.php', 'Codes promo', 'tag', $query),
                $item('46-loyalty', 'manage.php', 'Fidélité', 'sparkle', $query),
                ...(in_array($type, ['car_rental', 'outfit_rental', 'bike_scooter', 'hammam_spa', 'photo_studio', 'driver_service', 'moroccan_kitchen', 'wedding_caterer', 'pastry_orders'], true) ? [
                    $item('44-special-offers', 'manage.php', 'Offres spéciales', 'sparkle', $query),
                ] : []),
            ],
            'Activité' => [
                ...($business && !in_array($type, ['coworking', 'hammam_spa', 'photo_studio', 'driver_service'], true) ? [
                    $item('47-opening', 'manage.php', 'Horaires' . (in_array($type, ['moroccan_kitchen', 'wedding_caterer', 'pastry_orders'], true) ? ' et stock' : ''), 'clock', $query),
                ] : []),
                ...($business && $type === 'coworking' ? [
                    $external(route('business.resources') . '?business=' . rawurlencode((string)$business['public_id']), 'Salles et prix', 'building', 'business.resources'),
                    $external(route('business.dashboard') . '?business=' . rawurlencode((string)$business['public_id']), 'Réservations', 'calendar', 'business.dashboard'),
                ] : []),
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
                $item('45-complaints', 'index.php', 'Réclamations', 'message'),
                $external(route('account'), 'Mon compte', 'user', 'account'),
                $item('49-account', 'security.php', 'Profil et sécurité', 'key'),
                $item('49-account', 'help.php', 'Aide', 'message'),
            ],
        ];
        // Pas encore d'entreprise sur ce compte : seulement les pages qui s'ouvrent déjà.
        if (!auth_user_has_role('business_owner')) {
            $groups['Pilotage'] = array_slice($groups['Pilotage'], 0, count($groups['Pilotage']) - 1);
            array_shift($groups['Communication']);
            unset($groups['Clientèle'], $groups['Activité']);
        }
    } else {
        $groups = [
            'Mon espace' => [
                $item('00-services', 'index.php', 'Tous les services', 'sparkle'),
                $external(route('account'), 'Mon compte', 'user', 'account'),
                $item('49-account', 'security.php', 'Profil et sécurité', 'key'),
                $external(route('reservations'), 'Mes réservations', 'calendar', 'reservations'),
                $item('15-favorites', 'index.php', 'Favoris', 'heart'),
                $item('14-reviews', 'mine.php', 'Mes avis', 'star', [], ['write.php']),
                $item('46-loyalty', 'mine.php', 'Mes points', 'sparkle'),
                $item('48-waiting', 'index.php', 'Liste d’attente', 'clock'),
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
                $item('50-invoices', 'mine.php', 'Mes factures', 'download'),
            ],
            'Messages' => [
                $item('20-notifications', 'index.php', 'Notifications', 'bell', [], [], $unread),
                $item('20-notifications', 'preferences.php', 'Préférences', 'sliders'),
                $item('45-complaints', 'index.php', 'Réclamations', 'message'),
                $item('49-account', 'help.php', 'Aide', 'message'),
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
    'Pâtisserie' => 'assets/food/photos/chebakia.webp',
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
