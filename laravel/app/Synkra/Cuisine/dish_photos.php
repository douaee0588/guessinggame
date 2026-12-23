<?php
declare(strict_types=1);

/**
 * Vraies photos des plats marocains, pour le service de cuisine marocaine.
 */

/** Chemin de la photo d'un plat d'après son nom (« Chebakia (500 g) » donne la photo de la chebakia), ou null. */
function food_dish_photo(string $name, ?string $businessId = null): ?string
{
    if (!business_media_uses_library($businessId)) return null;
    $name = photo_plain_text((string)preg_replace('/\s*\(.*\)\s*$/u', '', $name));
    foreach (FOOD_PHOTOS as $slug => $label) {
        if ($name === photo_plain_text($label) && is_file(public_path() . '/assets/food/photos/' . $slug . '.webp')) return 'assets/food/photos/' . $slug . '.webp';
    }
    return null;
}
