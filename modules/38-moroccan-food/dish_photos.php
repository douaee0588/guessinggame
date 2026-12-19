<?php
declare(strict_types=1);

/**
 * Vraies photos des plats marocains, pour le service de cuisine marocaine.
 */

/** Vraies photos des plats : assets/food/photos/<slug>.webp. Un plat sans photo reste en texte. */
const FOOD_PHOTOS = [
    'rfissa' => 'Rfissa', 'couscous-7' => 'Couscous aux sept légumes', 'tanjia' => 'Tanjia marrakchia',
    'tajine-pruneaux' => 'Tajine d’agneau aux pruneaux', 'bakoula' => 'Bakoula', 'harira' => 'Harira',
    'chebakia' => 'Chebakia', 'pastilla-poulet' => 'Pastilla au poulet et amandes',
    'briouates-miel' => 'Briouates au miel et amandes', 'cornes-gazelle' => 'Cornes de gazelle',
    'salade-marocaine' => 'Salade marocaine', 'zaalouk' => 'Zaalouk', 'briouates' => 'Briouates',
    'tajine-poulet-citron' => 'Tajine de poulet au citron confit', 'tajine-kefta' => 'Tajine de kefta aux œufs',
    'sellou' => 'Sellou', 'ghriba-amandes' => 'Ghriba aux amandes', 'mhencha' => 'M\'hencha',
    'taktouka' => 'Taktouka', 'fekkas' => 'Fekkas aux amandes et raisins', 'plateau-patisseries' => 'Plateau de pâtisseries marocaines', 'bissara' => 'Bissara', 'couscous-tfaya' => 'Couscous tfaya', 'mechoui' => 'Méchoui d\'épaule d\'agneau',
];

/** Chemin de la photo d'un plat d'après son nom (« Chebakia (500 g) » donne la photo de la chebakia), ou null. */
function food_dish_photo(string $name): ?string
{
    $plain = static fn(string $s): string => trim((string)preg_replace('/[^a-z0-9]+/', ' ', strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ', $s)))));
    $name = $plain((string)preg_replace('/\s*\(.*\)\s*$/u', '', $name));
    foreach (FOOD_PHOTOS as $slug => $label) {
        if ($name === $plain($label) && is_file(__DIR__ . '/../../assets/food/photos/' . $slug . '.webp')) return 'assets/food/photos/' . $slug . '.webp';
    }
    return null;
}
