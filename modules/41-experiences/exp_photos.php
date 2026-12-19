<?php
declare(strict_types=1);

/**
 * Vraies photos des cours de cuisine et des excursions.
 * Photos dans assets/experiences/photos/<slug>.webp, gardées entières avec leur fond.
 *
 * Pour chaque type d'activité :
 *   place      → photo de la carte de l'organisateur ;
 *   activities → [slug, motif], … : la photo d'une activité est choisie d'après son titre, puis
 *                sa description (texte sans accents, en minuscules). L'ordre compte ; « /./ » sert
 *                de photo par défaut ;
 *   galleries  → titre => [[slug, nom, phrase], …], montrées sous les activités.
 */

const EXP_PHOTOS = [
    'cooking_class' => [
        'place' => 'cuisine-atelier',
        'activities' => [
            ['cuisine-tajines', '/tajine/'],
            ['cuisine-preparation', '/couscous|pastilla|legume|marche|souk/'],
            ['cuisine-atelier', '/./'],
        ],
        'galleries' => [
            'L’atelier' => [
                ['cuisine-atelier', 'Tous autour de la table', 'Petit groupe, chacun à son poste, la cheffe passe de l’un à l’autre.'],
                ['cuisine-preparation', 'On coupe, on mélange, on goûte', 'Légumes, épices et herbes fraîches : vous préparez tout vous-même.'],
                ['cuisine-tajines', 'Chacun son tajine', 'Les tajines cuisent sur la table, puis on déjeune ensemble.'],
            ],
        ],
    ],
];

/** Chemin depuis la racine d'une photo, si le fichier existe. */
function exp_photo_path(string $slug): ?string
{
    $path = 'assets/experiences/photos/' . $slug . '.webp';
    return is_file(__DIR__ . '/../../' . $path) ? $path : null;
}

/** Photo de la carte de l'organisateur, ou null. */
function exp_place_photo(string $typeKey): ?string
{
    return isset(EXP_PHOTOS[$typeKey]) ? exp_photo_path(EXP_PHOTOS[$typeKey]['place']) : null;
}

/** Photo d'une activité d'après son titre, puis sa description, ou null. */
function exp_activity_photo(string $typeKey, array $experience): ?string
{
    if (!isset(EXP_PHOTOS[$typeKey])) return null;
    $plain = static fn(string $s): string => trim((string)preg_replace('/[^a-z0-9]+/', ' ',
        strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ', $s)))));
    foreach ([$plain((string)$experience['title']), $plain((string)($experience['description'] ?? ''))] as $text) {
        foreach (EXP_PHOTOS[$typeKey]['activities'] as [$slug, $pattern]) {
            if ($pattern !== '/./' && preg_match($pattern, $text) === 1 && ($path = exp_photo_path($slug))) return $path;
        }
    }
    foreach (EXP_PHOTOS[$typeKey]['activities'] as [$slug, $pattern]) {
        if ($pattern === '/./' && ($path = exp_photo_path($slug))) return $path;
    }
    return null;
}

/** Les galeries du type, en HTML. */
function exp_galleries(string $typeKey): string
{
    $html = '';
    foreach (EXP_PHOTOS[$typeKey]['galleries'] ?? [] as $title => $rows) {
        $html .= '<section class="module-spa-gallery" aria-label="' . module_h($title) . '"><h2 class="module-spa-title">' . module_h($title) . '</h2><div class="module-occasions">';
        foreach ($rows as [$slug, $name, $line]) {
            if (!($path = exp_photo_path($slug))) continue;
            $html .= '<figure><img src="' . module_h(module_url($path)) . '" alt="" loading="lazy"><figcaption><strong>' . module_h($name) . '</strong><span>' . module_h($line) . '</span></figcaption></figure>';
        }
        $html .= '</div></section>';
    }
    return $html;
}
