<?php
declare(strict_types=1);

/**
 * Réglages de design du site d'une entreprise (Reservation Studio).
 *
 * Forme normalisée (ordre des clés fixe : le hachage SHA-256 du JSON sert à détecter
 * les modifications concurrentes et les changements non publiés) :
 * {
 *   business_name, tagline, logo (text|ribbon|initial),
 *   hero: {headline, description, cta, image},
 *   palette: {primary, secondary, background, text, accent}   (#rrggbb),
 *   theme (modern|elegant|minimal|dark), font_pair,
 *   layout: {navigation, density, card_style, footer, show_resources, show_about, show_contact}
 * }
 */

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/config/auth.php';

const BUSINESS_SITE_SCHEMA_VERSION = 1;
const BUSINESS_SITE_CHOICES = [
    'logo' => ['text', 'ribbon', 'initial'],
    'theme' => ['modern', 'elegant', 'minimal', 'dark'],
    'font_pair' => ['playfair-dm', 'georgia-system', 'system-serif', 'system-sans'],
    'navigation' => ['split', 'centered', 'minimal'],
    'density' => ['comfortable', 'compact'],
    'card_style' => ['image', 'editorial'],
    'footer' => ['dark', 'light'],
];

/** Images d'en-tête autorisées (fichiers de assets/images). */
function business_site_hero_assets(): array
{
    return [
        ['key' => 'hero-morocco', 'label' => 'Bright meeting room', 'path' => 'assets/images/hero-morocco.jpg'],
        ['key' => 'open-work', 'label' => 'Open workspace', 'path' => 'assets/images/open-work.jpg'],
        ['key' => 'library', 'label' => 'Quiet room', 'path' => 'assets/images/library.jpg'],
        ['key' => 'boardroom', 'label' => 'Boardroom', 'path' => 'assets/images/boardroom.jpg'],
        ['key' => 'executive-room', 'label' => 'Executive room', 'path' => 'assets/images/executive-room.jpg'],
        ['key' => 'huddle-room', 'label' => 'Huddle room', 'path' => 'assets/images/huddle-room.jpg'],
        ['key' => 'creative', 'label' => 'Creative studio', 'path' => 'assets/images/creative.jpg'],
        ['key' => 'salle-ecran-conference', 'label' => 'Meeting room with screen', 'path' => 'assets/images/salle-ecran-conference.jpg'],
        ['key' => 'salle-direction-vue', 'label' => 'Executive room with a view', 'path' => 'assets/images/salle-direction-vue.jpg'],
        ['key' => 'salle-reunion-lumineuse', 'label' => 'Bright meeting room', 'path' => 'assets/images/salle-reunion-lumineuse.jpg'],
        ['key' => 'salle-conseil-bois', 'label' => 'Wooden boardroom', 'path' => 'assets/images/salle-conseil-bois.jpg'],
        ['key' => 'salle-formation-informatique', 'label' => 'Training room', 'path' => 'assets/images/salle-formation-informatique.jpg'],
        ['key' => 'rabat-formation-grande', 'label' => 'Large training room', 'path' => 'assets/images/rabat-formation-grande.webp'],
        ['key' => 'rabat-formation-petite', 'label' => 'Small training room', 'path' => 'assets/images/rabat-formation-petite.webp'],
        ['key' => 'rabat-bureau-orange', 'label' => 'Private office', 'path' => 'assets/images/rabat-bureau-orange.webp'],
        ['key' => 'rabat-bureau-vitre', 'label' => 'Glass private office', 'path' => 'assets/images/rabat-bureau-vitre.webp'],
        ['key' => 'rabat-ilot-postes', 'label' => 'Desk cluster', 'path' => 'assets/images/rabat-ilot-postes.webp'],
        ['key' => 'rabat-poste-fenetre', 'label' => 'Window desk', 'path' => 'assets/images/rabat-poste-fenetre.webp'],
        ['key' => 'rabat-poste-vue', 'label' => 'Desk with a city view', 'path' => 'assets/images/rabat-poste-vue.webp'],
        ['key' => 'rabat-poste-verdure', 'label' => 'Quiet green desk', 'path' => 'assets/images/rabat-poste-verdure.webp'],
        ['key' => 'marrakech-patio-riad', 'label' => 'Riad patio', 'path' => 'assets/images/marrakech-patio-riad.webp'],
        ['key' => 'marrakech-salon-lanternes', 'label' => 'Lantern lounge', 'path' => 'assets/images/marrakech-salon-lanternes.webp'],
        ['key' => 'marrakech-poste-terrasse', 'label' => 'Terrace desk', 'path' => 'assets/images/marrakech-poste-terrasse.webp'],
        ['key' => 'marrakech-table-terrasse', 'label' => 'Terrace table', 'path' => 'assets/images/marrakech-table-terrasse.webp'],
        ['key' => 'marrakech-bureau-prive', 'label' => 'Bright private office', 'path' => 'assets/images/marrakech-bureau-prive.webp'],
        ['key' => 'marrakech-coin-cafe', 'label' => 'Coffee corner', 'path' => 'assets/images/marrakech-coin-cafe.webp'],
        ['key' => 'tanger-salle-reunion', 'label' => 'Long meeting room', 'path' => 'assets/images/tanger-salle-reunion.webp'],
        ['key' => 'tanger-salle-spectacle', 'label' => 'Event hall with stage', 'path' => 'assets/images/tanger-salle-spectacle.webp'],
        ['key' => 'tanger-salle-conference', 'label' => 'Conference hall', 'path' => 'assets/images/tanger-salle-conference.webp'],
        ['key' => 'tanger-terrasse-port', 'label' => 'Terrace over the port', 'path' => 'assets/images/tanger-terrasse-port.webp'],
        // Une photo par métier (clé = type_key) : image de départ du studio hors coworking.
        ['key' => 'car_rental', 'label' => 'Photo du métier', 'path' => 'assets/cars/photos/ford-bronco--hot-pepper-red.webp'],
        ['key' => 'moroccan_kitchen', 'label' => 'Photo du métier', 'path' => 'assets/food/photos/couscous-7.webp'],
        ['key' => 'private_chef', 'label' => 'Photo du métier', 'path' => 'assets/chef/photos/service.webp'],
        ['key' => 'wedding_caterer', 'label' => 'Photo du métier', 'path' => 'assets/food/photos/nour-buffet-jardin.webp'],
        ['key' => 'pastry_orders', 'label' => 'Photo du métier', 'path' => 'assets/food/photos/chebakia.webp'],
        ['key' => 'cooking_class', 'label' => 'Photo du métier', 'path' => 'assets/experiences/photos/cuisine-preparation.webp'],
        ['key' => 'hammam_spa', 'label' => 'Photo du métier', 'path' => 'assets/spa/photos/hammam.webp'],
        ['key' => 'outfit_rental', 'label' => 'Photo du métier', 'path' => 'assets/outfits/photos/temara-caftan-blanc.webp'],
        ['key' => 'desert_tours', 'label' => 'Photo du métier', 'path' => 'assets/experiences/photos/desert-camp-feu.webp'],
        ['key' => 'bike_scooter', 'label' => 'Photo du métier', 'path' => 'assets/bikes/photos/velos-plage.webp'],
        ['key' => 'photo_studio', 'label' => 'Photo du métier', 'path' => 'assets/studio/photos/plateau-blanc.webp'],
        ['key' => 'driver_service', 'label' => 'Photo du métier', 'path' => 'assets/driver/photos/berline-van.webp'],
    ];
}

function business_site_hero_path(string $key): string
{
    foreach (business_site_hero_assets() as $asset) if ($asset['key'] === $key) return $asset['path'];
    return 'assets/images/hero-morocco.jpg';
}

function business_site_default_settings_for_template(string $businessName, string $description = '', string $templateKey = 'reservation', string $typeKey = 'coworking'): array
{
    $trade = $typeKey !== 'coworking' && in_array($typeKey, array_column(business_site_hero_assets(), 'key'), true);
    $name = trim($businessName) === '' || $businessName === 'New business draft' ? t('Mon entreprise') : trim($businessName);
    $about = trim($description) !== ''
        ? mb_substr(trim(preg_replace('/\s+/u', ' ', $description) ?? ''), 0, 350)
        : t('Réservez en quelques clics, nous nous occupons du reste.');
    $original = $templateKey === 'reservation_original';
    return [
        'business_name' => mb_substr($name, 0, 150),
        'tagline' => $original ? 'Workspaces with Moroccan soul' : t('Réservez en ligne, simplement'),
        'logo' => $original ? 'ribbon' : 'text',
        'hero' => [
            'headline' => $original ? 'Work beautifully, anywhere in Morocco.' : t($trade ? 'Réservez en quelques clics.' : 'La bonne salle pour bien travailler.'),
            'description' => $about,
            'cta' => t($trade ? 'Voir nos prestations' : 'Voir les salles'),
            'image' => $trade ? $typeKey : 'hero-morocco',
        ],
        'palette' => [
            'primary' => '#1f3a5f',
            'secondary' => '#d9a441',
            'background' => '#f8f5ef',
            'text' => '#29231f',
            'accent' => '#8c72c6',
        ],
        'theme' => 'modern',
        'font_pair' => 'playfair-dm',
        'layout' => [
            'navigation' => 'split',
            'density' => 'comfortable',
            'card_style' => 'image',
            'footer' => 'dark',
            'show_resources' => true,
            'show_about' => true,
            'show_contact' => true,
        ],
    ];
}

function business_site_text(mixed $value, string $label, int $max, string $fallback): string
{
    if ($value === null) return $fallback;
    if (!is_string($value)) throw new DomainException('The ' . $label . ' is not valid.');
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
    if ($value === '') throw new DomainException('Enter the ' . $label . '.');
    if (mb_strlen($value) > $max) throw new DomainException('The ' . $label . ' must be ' . $max . ' characters or fewer.');
    return $value;
}

function business_site_choice(mixed $value, string $key, string $fallback): string
{
    if ($value === null) return $fallback;
    if (!is_string($value) || !in_array($value, BUSINESS_SITE_CHOICES[$key], true)) {
        throw new DomainException('Choose a valid ' . str_replace('_', ' ', $key) . ' option.');
    }
    return $value;
}

function business_site_color(mixed $value, string $label, string $fallback): string
{
    if ($value === null) return $fallback;
    if (!is_string($value) || preg_match('/\A#[0-9a-fA-F]{6}\z/D', $value) !== 1) throw new DomainException('Choose a valid ' . $label . ' color.');
    return strtolower($value);
}

function business_site_bool(mixed $value, bool $fallback): bool
{
    if ($value === null) return $fallback;
    if (is_bool($value)) return $value;
    if ($value === 1 || $value === '1' || $value === 'true') return true;
    if ($value === 0 || $value === '0' || $value === 'false') return false;
    throw new DomainException('A visible-section option is not valid.');
}

/**
 * Valide et complète des réglages. Lève DomainException (message affichable) si une valeur est invalide.
 * $businessName sert de nom par défaut quand business_name est absent.
 */
function business_site_normalize_settings(mixed $input, string $businessName): array
{
    if (!is_array($input)) throw new DomainException('The website settings are not valid.');
    $defaults = business_site_default_settings_for_template($businessName);
    $hero = $input['hero'] ?? [];
    $palette = $input['palette'] ?? [];
    $layout = $input['layout'] ?? [];
    if (!is_array($hero) || !is_array($palette) || !is_array($layout)) throw new DomainException('The website settings are not valid.');
    $heroKeys = array_column(business_site_hero_assets(), 'key');
    $image = $hero['image'] ?? $defaults['hero']['image'];
    if (!is_string($image) || !in_array($image, $heroKeys, true)) throw new DomainException('Choose one of the available hero images.');
    $nameFallback = trim($businessName) !== '' ? $defaults['business_name'] : null;
    $name = $input['business_name'] ?? $nameFallback;
    if ($name === null) throw new DomainException('Enter the business name.');

    $colors = [];
    foreach (['primary', 'secondary', 'background', 'text', 'accent'] as $key) {
        $colors[$key] = business_site_color($palette[$key] ?? null, $key, $defaults['palette'][$key]);
    }
    return [
        'business_name' => business_site_text($name, 'business name', 150, $defaults['business_name']),
        'tagline' => business_site_text($input['tagline'] ?? null, 'tagline', 120, $defaults['tagline']),
        'logo' => business_site_choice($input['logo'] ?? null, 'logo', $defaults['logo']),
        'hero' => [
            'headline' => business_site_text($hero['headline'] ?? null, 'hero headline', 110, $defaults['hero']['headline']),
            'description' => business_site_text($hero['description'] ?? null, 'hero description', 350, $defaults['hero']['description']),
            'cta' => business_site_text($hero['cta'] ?? null, 'primary action label', 40, $defaults['hero']['cta']),
            'image' => $image,
        ],
        'palette' => $colors,
        'theme' => business_site_choice($input['theme'] ?? null, 'theme', $defaults['theme']),
        'font_pair' => business_site_choice($input['font_pair'] ?? null, 'font_pair', $defaults['font_pair']),
        'layout' => [
            'navigation' => business_site_choice($layout['navigation'] ?? null, 'navigation', $defaults['layout']['navigation']),
            'density' => business_site_choice($layout['density'] ?? null, 'density', $defaults['layout']['density']),
            'card_style' => business_site_choice($layout['card_style'] ?? null, 'card_style', $defaults['layout']['card_style']),
            'footer' => business_site_choice($layout['footer'] ?? null, 'footer', $defaults['layout']['footer']),
            'show_resources' => business_site_bool($layout['show_resources'] ?? null, true),
            'show_about' => business_site_bool($layout['show_about'] ?? null, true),
            'show_contact' => business_site_bool($layout['show_contact'] ?? null, true),
        ],
    ];
}

/** JSON canonique (celui qui est enregistré en base). */
function business_site_canonical_settings(array $settings, string $businessName): string
{
    return json_encode(business_site_normalize_settings($settings, $businessName),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function business_site_settings_hash(array $settings, string $businessName): string
{
    return hash('sha256', business_site_canonical_settings($settings, $businessName));
}

/** Lecture tolérante : renvoie les réglages par défaut si le JSON est absent ou invalide. */
function business_site_settings_from_json(mixed $json, string $businessName, string $description = ''): array
{
    if (is_string($json) && $json !== '') {
        try {
            return business_site_normalize_settings(json_decode($json, true, 32, JSON_THROW_ON_ERROR), $businessName);
        } catch (Throwable $e) {
            error_log('SYNKRA stored website settings were invalid; defaults used.');
        }
    }
    return business_site_default_settings_for_template($businessName, $description);
}

/** Lecture stricte : lève une exception si le JSON est invalide. */
function business_site_settings_from_json_strict(string $json, string $businessName): array
{
    return business_site_normalize_settings(json_decode($json, true, 32, JSON_THROW_ON_ERROR), $businessName);
}

// ---------------------------------------------------------------------------
// Jeton de contexte de réservation : prouve que la demande vient du site de CETTE entreprise.
// ---------------------------------------------------------------------------

function business_site_booking_secret(): string
{
    auth_start_session();
    if (!is_string($_SESSION['booking_context_key'] ?? null) || strlen($_SESSION['booking_context_key']) !== 64) {
        $_SESSION['booking_context_key'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['booking_context_key'];
}

function business_site_issue_booking_context(string $businessPublicId): string
{
    $expires = time() + 4 * 3600;
    return $expires . '.' . hash_hmac('sha256', strtolower($businessPublicId) . '|' . $expires, business_site_booking_secret());
}

function business_site_booking_context_matches(string $context, string $businessPublicId): bool
{
    if (preg_match('/\A(\d{10})\.([a-f0-9]{64})\z/D', $context, $parts) !== 1) return false;
    if ((int)$parts[1] < time()) return false;
    $expected = hash_hmac('sha256', strtolower($businessPublicId) . '|' . $parts[1], business_site_booking_secret());
    return hash_equals($expected, $parts[2]);
}

/**
 * Entreprise affichée par l'ancienne adresse d'accueil (index.php) : le site « SYNKRA Workspaces »
 * (template reservation_original) ou, à défaut, WORKSPACES_BUSINESS_ID dans .env.
 * S'il n'existe pas, le visiteur est envoyé vers la page d'accueil de la plateforme.
 */
function business_site_legacy_workspaces_public_id(): string
{
    $configured = strtolower(synkra_env('WORKSPACES_BUSINESS_ID'));
    if (synkra_is_uuid($configured)) return $configured;
    try {
        $query = auth_db()->query("SELECT b.public_id FROM businesses b INNER JOIN business_published_sites ps ON ps.business_id=b.id
            WHERE b.template_key='reservation_original' AND b.verification_status='approved' AND b.operational_status='active'
            ORDER BY b.id LIMIT 1");
        $publicId = $query->fetchColumn();
        if (is_string($publicId) && synkra_is_uuid($publicId)) return $publicId;
    } catch (Throwable $e) {
        error_log('SYNKRA legacy workspace lookup failed.');
    }
    auth_redirect('platform.php');
}
