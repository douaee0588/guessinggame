<?php
declare(strict_types=1);

/**
 * Vraies photos des articles à louer : caftans et tenues, vélos et scooters.
 *
 * Photos dans assets/outfits/photos/ et assets/bikes/photos/, gardées entières avec leur fond.
 * Un article reçoit la photo de son type dont les mots se retrouvent dans son nom, sa couleur
 * ou sa description. Un article sans photo qui lui correspond garde son icône : on ne montre
 * jamais une tenue d'une autre couleur à la place de la vraie.
 */

/** Photo de la carte d'une boutique : la sienne, sinon celle de son activité. */
function rental_shop_photo(string $typeKey, ?string $businessId = null): ?string
{
    if (($sent = business_media_cover($businessId)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $own = RENTAL_BUSINESS_SHOP_PHOTOS[strtolower((string)$businessId)] ?? null;
    if ($own !== null && is_file(public_path() . '/' . $own)) return $own;
    return RENTAL_SHOP_PHOTOS[$typeKey] ?? null;
}

/** Présentation d'un type d'article, selon la boutique. */
function rental_kind_info(string $kind, bool $outfit): ?string
{
    return ($outfit ? RENTAL_OUTFIT_KIND_INFO[$kind] ?? null : null) ?? RENTAL_KIND_INFO[$kind] ?? null;
}

/** [chemin depuis la racine, affichage] de la photo d'un article, ou null. */
function rental_item_photo(array $item, ?string $businessId = null): ?array
{
    if (($sent = business_media_offer('item', $item['id'] ?? 0)) !== null) return [$sent, 'cover'];
    if (!business_media_uses_library($businessId)) return null;
    $own = RENTAL_BUSINESS_PHOTOS[strtolower((string)$businessId)] ?? null;
    if ($own !== null) {
        $path = isset($own[$item['name']]) ? 'assets/' . str_replace('/', '/photos/', $own[$item['name']]) . '.webp' : null;
        return $path !== null && is_file(public_path() . '/' . $path) ? [$path, 'contain'] : null;
    }
    $text = photo_plain_text($item['name'] . ' ' . ($item['color'] ?? '') . ' ' . ($item['description'] ?? ''));
    foreach (RENTAL_PHOTOS as $key => [$kind, $pattern, $fit]) {
        [$dir, $slug] = explode('/', $key, 2);
        $path = 'assets/' . $dir . '/photos/' . $slug . '.webp';
        if ($kind === $item['kind'] && preg_match($pattern, $text) === 1 && is_file(public_path() . '/' . $path)) {
            return [$path, $fit];
        }
    }
    return null;
}

/** Articles rangés par type, dans l'ordre de RENTAL_KINDS. */
function rental_items_by_kind(array $items): array
{
    $groups = array_fill_keys(array_keys(RENTAL_KINDS), []);
    foreach ($items as $item) $groups[$item['kind']][] = $item;
    return array_filter($groups);
}
