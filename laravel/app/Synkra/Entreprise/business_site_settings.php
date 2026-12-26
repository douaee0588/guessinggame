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
        ['key' => 'hero-morocco', 'label' => 'Salle de réunion lumineuse', 'path' => 'assets/images/hero-morocco.jpg'],
        ['key' => 'open-work', 'label' => 'Espace de travail ouvert', 'path' => 'assets/images/open-work.jpg'],
        ['key' => 'library', 'label' => 'Salle calme', 'path' => 'assets/images/library.jpg'],
        ['key' => 'boardroom', 'label' => 'Salle du conseil', 'path' => 'assets/images/boardroom.jpg'],
        ['key' => 'executive-room', 'label' => 'Salle de direction', 'path' => 'assets/images/executive-room.jpg'],
        ['key' => 'huddle-room', 'label' => 'Petite salle', 'path' => 'assets/images/huddle-room.jpg'],
        ['key' => 'creative', 'label' => 'Studio créatif', 'path' => 'assets/images/creative.jpg'],
        ['key' => 'salle-ecran-conference', 'label' => 'Salle de réunion avec écran', 'path' => 'assets/images/salle-ecran-conference.jpg'],
        ['key' => 'salle-direction-vue', 'label' => 'Salle de direction avec vue', 'path' => 'assets/images/salle-direction-vue.jpg'],
        ['key' => 'salle-reunion-lumineuse', 'label' => 'Salle de réunion lumineuse', 'path' => 'assets/images/salle-reunion-lumineuse.jpg'],
        ['key' => 'salle-conseil-bois', 'label' => 'Salle du conseil en bois', 'path' => 'assets/images/salle-conseil-bois.jpg'],
        ['key' => 'salle-formation-informatique', 'label' => 'Salle de formation', 'path' => 'assets/images/salle-formation-informatique.jpg'],
        ['key' => 'rabat-formation-grande', 'label' => 'Grande salle de formation', 'path' => 'assets/images/rabat-formation-grande.webp'],
        ['key' => 'rabat-formation-petite', 'label' => 'Petite salle de formation', 'path' => 'assets/images/rabat-formation-petite.webp'],
        ['key' => 'rabat-bureau-orange', 'label' => 'Bureau privé', 'path' => 'assets/images/rabat-bureau-orange.webp'],
        ['key' => 'rabat-bureau-vitre', 'label' => 'Bureau privé vitré', 'path' => 'assets/images/rabat-bureau-vitre.webp'],
        ['key' => 'rabat-ilot-postes', 'label' => 'Îlot de bureaux', 'path' => 'assets/images/rabat-ilot-postes.webp'],
        ['key' => 'rabat-poste-fenetre', 'label' => 'Bureau près de la fenêtre', 'path' => 'assets/images/rabat-poste-fenetre.webp'],
        ['key' => 'rabat-poste-vue', 'label' => 'Bureau avec vue sur la ville', 'path' => 'assets/images/rabat-poste-vue.webp'],
        ['key' => 'rabat-poste-verdure', 'label' => 'Bureau calme et verdure', 'path' => 'assets/images/rabat-poste-verdure.webp'],
        ['key' => 'marrakech-patio-riad', 'label' => 'Patio de riad', 'path' => 'assets/images/marrakech-patio-riad.webp'],
        ['key' => 'marrakech-salon-lanternes', 'label' => 'Salon aux lanternes', 'path' => 'assets/images/marrakech-salon-lanternes.webp'],
        ['key' => 'marrakech-poste-terrasse', 'label' => 'Bureau en terrasse', 'path' => 'assets/images/marrakech-poste-terrasse.webp'],
        ['key' => 'marrakech-table-terrasse', 'label' => 'Table en terrasse', 'path' => 'assets/images/marrakech-table-terrasse.webp'],
        ['key' => 'marrakech-bureau-prive', 'label' => 'Bureau privé lumineux', 'path' => 'assets/images/marrakech-bureau-prive.webp'],
        ['key' => 'marrakech-coin-cafe', 'label' => 'Coin café', 'path' => 'assets/images/marrakech-coin-cafe.webp'],
        ['key' => 'tanger-salle-reunion', 'label' => 'Longue salle de réunion', 'path' => 'assets/images/tanger-salle-reunion.webp'],
        ['key' => 'tanger-salle-spectacle', 'label' => 'Salle de spectacle', 'path' => 'assets/images/tanger-salle-spectacle.webp'],
        ['key' => 'tanger-salle-conference', 'label' => 'Salle de conférence', 'path' => 'assets/images/tanger-salle-conference.webp'],
        ['key' => 'tanger-terrasse-port', 'label' => 'Terrasse sur le port', 'path' => 'assets/images/tanger-terrasse-port.webp'],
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
        'tagline' => $original ? 'Des espaces de travail à l’âme marocaine' : t('Réservez en ligne, simplement'),
        'logo' => $original ? 'ribbon' : 'text',
        'hero' => [
            'headline' => $original ? 'Travaillez dans un beau lieu, partout au Maroc.' : t($trade ? 'Réservez en quelques clics.' : 'La bonne salle pour bien travailler.'),
            'description' => $about,
            'cta' => t($trade ? 'Voir nos prestations' : 'Voir les salles'),
            'image' => $trade ? $typeKey : 'hero-morocco',
        ],
        'palette' => [
            'primary' => '#2437c6',
            'secondary' => '#ffc04d',
            'background' => '#f3f4fc',
            'text' => '#0c1242',
            'accent' => '#ff8259',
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
    if (!is_string($value)) throw new DomainException('Champ non valable : ' . $label . '.');
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
    if ($value === '') throw new DomainException('Remplissez le champ : ' . $label . '.');
    if (mb_strlen($value) > $max) throw new DomainException('Trop long : ' . $label . ' (' . $max . ' caractères maximum).');
    return $value;
}

function business_site_choice(mixed $value, string $key, string $fallback): string
{
    if ($value === null) return $fallback;
    if (!is_string($value) || !in_array($value, BUSINESS_SITE_CHOICES[$key], true)) {
        throw new DomainException('Un choix de présentation n’est pas valable. Rechargez la page.');
    }
    return $value;
}

function business_site_color(mixed $value, string $label, string $fallback): string
{
    if ($value === null) return $fallback;
    if (!is_string($value) || preg_match('/\A#[0-9a-fA-F]{6}\z/D', $value) !== 1) throw new DomainException('Une couleur n’est pas valable. Choisissez-la de nouveau.');
    return strtolower($value);
}

function business_site_bool(mixed $value, bool $fallback): bool
{
    if ($value === null) return $fallback;
    if (is_bool($value)) return $value;
    if ($value === 1 || $value === '1' || $value === 'true') return true;
    if ($value === 0 || $value === '0' || $value === 'false') return false;
    throw new DomainException('Une option d’affichage n’est pas valable.');
}

/**
 * Valide et complète des réglages. Lève DomainException (message affichable) si une valeur est invalide.
 * $businessName sert de nom par défaut quand business_name est absent.
 */
/** Anciennes couleurs de départ : une page qui les a gardées prend celles de la plateforme actuelle. */
const BUSINESS_SITE_OLD_PALETTES = [
    ['primary' => '#1f3a5f', 'secondary' => '#d9a441', 'background' => '#f8f5ef', 'text' => '#29231f', 'accent' => '#8c72c6'],
    // Atlas Studio Rabat (entreprise d'exemple).
    ['primary' => '#0f4c45', 'secondary' => '#e07a5f', 'background' => '#fbf7f2', 'text' => '#1d2624', 'accent' => '#e07a5f'],
];

/** Textes d'exemple de l'ancien modèle, écrits en anglais : affichés en français (la base n'est pas modifiée). */
const BUSINESS_SITE_FRENCH = [
    'Workspaces with Moroccan soul' => 'Des espaces de travail à l’âme marocaine',
    'Work beautifully, anywhere in Morocco.' => 'Travaillez dans un beau lieu, partout au Maroc.',
    'Coworking desks and meeting rooms in Casablanca and Marrakech — book by the hour or by the day, confirmed by our hosts within 24 hours.' => 'Bureaux et salles de réunion à Casablanca et Marrakech, à l’heure ou à la journée. Réponse sous 24 heures.',
    'Explore spaces' => 'Voir les salles',
    'Inspiring coworking spaces and meeting rooms across Morocco, from the Casablanca corniche to the Marrakech medina.' => 'Des espaces de coworking et des salles de réunion, de la corniche de Casablanca à la médina de Marrakech.',
    'Create in the light of Agdal' => 'Créez dans la lumière de l’Agdal',
    'A studio that makes ideas happen.' => 'Un studio où les idées prennent vie.',
    'Bright desks, a boardroom and a calm atmosphere in Agdal. Reserve in seconds, our team confirms within the day.' => 'Des bureaux lumineux, une salle du conseil et une ambiance calme à l’Agdal. Notre équipe confirme dans la journée.',
    'Book a space' => 'Réserver une salle',
    'A calm creative studio in the heart of Agdal: bright desks, a podcast room and a boardroom with a view.' => 'Un studio créatif et calme au cœur de l’Agdal : bureaux lumineux, salle de podcast et salle du conseil avec vue.',
    'A bright open workspace with long shared tables, fibre internet, specialty coffee and a quiet phone booth nearby.' => 'Un espace ouvert et lumineux : grandes tables partagées, fibre, bon café et cabine calme pour téléphoner.',
    'A calm, light-filled room for deep focus, with a large screen for the occasional call. Silence is the house rule.' => 'Une salle calme et lumineuse pour se concentrer, avec un grand écran pour les appels. Le silence est de règle.',
    'Twelve seats, a 4K screen and a whiteboard wall for decisive meetings.' => 'Douze places, un écran 4K et un mur tableau blanc pour vos réunions importantes.',
    'An elegant room for six, framed by hand-cut zellige, ideal for client meetings.' => 'Une salle élégante pour six, décorée de zellige taillé à la main, idéale pour recevoir vos clients.',
    'A cosy room for four around a fountain courtyard — perfect for quick syncs.' => 'Une petite salle pour quatre autour d’un patio avec fontaine, parfaite pour un point rapide.',
    'Large tables, natural light and a moodboard wall for designers and makers.' => 'De grandes tables, la lumière du jour et un mur d’inspiration pour les créatifs.',
    'A boardroom for eight with a view over the Agdal avenues.' => 'Une salle du conseil pour huit, avec vue sur les avenues de l’Agdal.',
];

function business_site_french(string $text): string
{
    return BUSINESS_SITE_FRENCH[trim($text)] ?? $text;
}

/** Couleur du texte posé sur une couleur : bleu nuit ou blanc, le plus lisible des deux. */
function business_site_on_color(string $hex): string
{
    $light = [];
    foreach ([1, 3, 5] as $at) {
        $v = hexdec(substr($hex, $at, 2)) / 255;
        $light[] = $v <= .03928 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4;
    }
    return .2126 * $light[0] + .7152 * $light[1] + .0722 * $light[2] > .2 ? '#0c1242' : '#ffffff';
}

function business_site_normalize_settings(mixed $input, string $businessName): array
{
    if (!is_array($input)) throw new DomainException('Les réglages de la page ne sont pas valables.');
    $defaults = business_site_default_settings_for_template($businessName);
    $hero = $input['hero'] ?? [];
    $palette = $input['palette'] ?? [];
    $layout = $input['layout'] ?? [];
    if (!is_array($hero) || !is_array($palette) || !is_array($layout)) throw new DomainException('Les réglages de la page ne sont pas valables.');
    $heroKeys = array_column(business_site_hero_assets(), 'key');
    $image = $hero['image'] ?? $defaults['hero']['image'];
    if (!is_string($image) || !in_array($image, $heroKeys, true)) throw new DomainException('Choisissez une des images proposées.');
    $nameFallback = trim($businessName) !== '' ? $defaults['business_name'] : null;
    $name = $input['business_name'] ?? $nameFallback;
    if ($name === null) throw new DomainException('Entrez le nom de l’entreprise.');

    $colors = [];
    foreach (['primary', 'secondary', 'background', 'text', 'accent'] as $key) {
        $colors[$key] = business_site_color($palette[$key] ?? null, $key, $defaults['palette'][$key]);
    }
    if (in_array($colors, BUSINESS_SITE_OLD_PALETTES, true)) $colors = $defaults['palette'];
    return [
        'business_name' => business_site_text($name, 'nom de l’entreprise', 150, $defaults['business_name']),
        'tagline' => business_site_french(business_site_text($input['tagline'] ?? null, 'slogan', 120, $defaults['tagline'])),
        'logo' => business_site_choice($input['logo'] ?? null, 'logo', $defaults['logo']),
        'hero' => [
            'headline' => business_site_french(business_site_text($hero['headline'] ?? null, 'grand titre', 110, $defaults['hero']['headline'])),
            'description' => business_site_french(business_site_text($hero['description'] ?? null, 'texte de présentation', 350, $defaults['hero']['description'])),
            'cta' => business_site_french(business_site_text($hero['cta'] ?? null, 'texte du bouton', 40, $defaults['hero']['cta'])),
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
        if (!is_string(session('booking_context_key') ?? null) || strlen(session('booking_context_key')) !== 64) {
        session()->put('booking_context_key', bin2hex(random_bytes(32)));
    }
    return session('booking_context_key');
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

