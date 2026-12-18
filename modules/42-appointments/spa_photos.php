<?php
declare(strict_types=1);

/**
 * Vraies photos du hammam et spa : les lieux, les soins et les produits.
 * Photos dans assets/spa/photos/<slug>.webp, gardées entières avec leur fond.
 * Seuls les établissements de type hammam_spa les reçoivent.
 */

/**
 * Photo d'un soin d'après son nom, puis sa description (texte sans accents, en minuscules).
 * L'ordre compte : la première photo qui convient est prise.
 */
const SPA_SERVICE_PHOTOS = [
    'gommage' => '/gommage|kessa/',
    'ghassoul' => '/ghassoul|mariee|enveloppement/',
    'nila' => '/nila/',
    'savon-noir' => '/savon noir/',
    'massage' => '/massage|argan|pierres/',
    'hammam' => '/hammam/',
];

/** Photo de l'établissement sur sa carte. */
const SPA_PLACE_PHOTO = 'assets/spa/photos/hammam.webp';

/** Les lieux : [photo, nom, phrase]. */
const SPA_ROOMS = [
    ['assets/spa/photos/hammam.webp', 'La salle chaude', 'Zellige, vapeur et banquettes de marbre : on se détend avant le gommage.'],
    ['assets/spa/photos/salon-repos.webp', 'Le salon de repos', 'Après le hammam, on se repose au calme avec un thé à la menthe.'],
    ['assets/spa/photos/salon-marocain.webp', 'Le salon marocain', 'Banquettes, lanternes et tapis pour prendre son temps.'],
    ['assets/spa/photos/massage.webp', 'La cabine de massage', 'Serviettes chaudes, bougies et huile d’argan.'],
];

/** Les produits du hammam : [photo, nom, phrase]. */
const SPA_PRODUCTS = [
    ['assets/spa/photos/savon-noir.webp', 'Savon noir (beldi)', 'Pâte d’olive qui ramollit la peau pendant la vapeur, avant le gommage.'],
    ['assets/spa/photos/gommage.webp', 'Gant kessa et huile d’argan', 'Le gant retire les peaux mortes ; l’huile d’argan nourrit la peau après.'],
    ['assets/spa/photos/ghassoul.webp', 'Ghassoul', 'Argile de l’Atlas mêlée d’eau de rose, en masque pour la peau et les cheveux.'],
    ['assets/spa/photos/nila.webp', 'Nila', 'Poudre bleue mêlée au savon noir pour un teint plus lumineux, surtout avant un mariage.'],
];

function spa_is_place(string $typeKey): bool
{
    return $typeKey === 'hammam_spa';
}

/** Chemin de la photo d'un soin, ou null. */
function spa_service_photo(array $service): ?string
{
    $plain = static fn(string $s): string => trim((string)preg_replace('/[^a-z0-9]+/', ' ',
        strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ', $s)))));
    foreach ([$plain((string)$service['name']), $plain((string)($service['description'] ?? ''))] as $text) {
        foreach (SPA_SERVICE_PHOTOS as $slug => $pattern) {
            if (preg_match($pattern, $text) === 1 && is_file(__DIR__ . '/../../assets/spa/photos/' . $slug . '.webp')) return 'assets/spa/photos/' . $slug . '.webp';
        }
    }
    return null;
}

/** Une rangée de photos avec légende. */
function spa_gallery(string $title, array $rows): string
{
    $html = '<section class="module-spa-gallery" aria-label="' . module_h($title) . '"><h2 class="module-spa-title">' . module_h($title) . '</h2><div class="module-occasions">';
    foreach ($rows as [$src, $name, $line]) {
        $html .= '<figure><img src="' . module_h(module_url($src)) . '" alt="" loading="lazy"><figcaption><strong>' . module_h($name) . '</strong><span>' . module_h($line) . '</span></figcaption></figure>';
    }
    return $html . '</div></section>';
}
