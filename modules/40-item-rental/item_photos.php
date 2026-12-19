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

/**
 * « dossier/slug » => [type d'article, motif (sur le texte sans accents, en minuscules), affichage].
 * Affichage : « contain », la photo entière telle qu'elle a été envoyée, avec son fond, sans recadrage
 * (« cover » pour une photo à recadrer).
 * L'ordre compte : la première photo qui convient est prise (les tenues de mariée et les djellabas
 * d'homme passent avant les autres). Un motif « /./ » sert de photo par défaut pour le type.
 */
const RENTAL_PHOTOS = [
    'outfits/mariee-fassia' => ['takchita', '/fassia|lebsa/', 'contain'],
    'outfits/mariee-amazighe' => ['takchita', '/amazigh|berbere/', 'contain'],
    'outfits/mariee-voile-dore' => ['takchita', '/voile/', 'contain'],
    'outfits/mariee-velours-vert' => ['takchita', '/mariee/', 'contain'],
    'outfits/takchita-velours-vert' => ['takchita', '/sapin|vert fonce|velours/', 'contain'],
    'outfits/takchita-emeraude' => ['takchita', '/emeraude|vert/', 'contain'],
    'outfits/caftan-vert-eau' => ['caftan', '/vert d eau|menthe|amande|vert clair/', 'contain'],
    'outfits/caftan-bordeaux' => ['caftan', '/bordeaux|grenat/', 'contain'],
    'outfits/djellaba-duo' => ['djellaba', '/\b(duo|couple)\b/', 'contain'],
    'outfits/djellaba-homme-gris' => ['djellaba', '/^(?=.*\bhomme\b)(?=.*\bgris\b)/', 'contain'],
    'outfits/djellaba-homme-anthracite' => ['djellaba', '/^(?=.*\bhomme\b)(?=.*\b(anthracite|noir|noire)\b)/', 'contain'],
    'outfits/djellaba-creme' => ['djellaba', '/^(?!.*\bhomme\b).*\b(creme|beige|ivoire)\b/', 'contain'],
    'outfits/djellaba-gris-bleu' => ['djellaba', '/^(?!.*\bhomme\b).*\b(gris|bleu)\b/', 'contain'],
    'outfits/parure-doree' => ['jewelry', '/\b(doree?|or|corail)\b/', 'contain'],
    'bikes/velos-plage' => ['bike', '/./', 'contain'],
    'bikes/velo-retro' => ['ebike', '/retro|marron|cuir/', 'contain'],
    'bikes/velo-grosses-roues' => ['ebike', '/grosses roues|moto|cross/', 'contain'],
    'bikes/velo-tout-terrain' => ['ebike', '/./', 'contain'],
    'bikes/scooter-compact' => ['scooter', '/compact|leger|petit/', 'contain'],
    'bikes/scooter-blanc' => ['scooter', '/blanc/', 'contain'],
    'bikes/scooter-rouge' => ['scooter', '/./', 'contain'],
    'bikes/casque-bleu' => ['accessory', '/^(?=.*\bcasque\b)(?=.*\bbleu)/', 'contain'],
    'bikes/casque-rouge' => ['accessory', '/\bcasque\b/', 'contain'],
];

/**
 * Boutiques qui ont leurs propres photos (public_id => photos, même forme que RENTAL_PHOTOS).
 * Leurs articles ne prennent que ces photos : jamais celles d'une autre boutique.
 */
const RENTAL_BUSINESS_PHOTOS = [
    'eeeeeeee-0028-4eee-8eee-eeeeeeeeeeee' => [
        'outfits/fes-lebsa-izar-violet' => ['takchita', '/izar|violet/', 'contain'],
        'outfits/fes-mariee-rouge' => ['takchita', '/rouge/', 'contain'],
        'outfits/fes-mariee-vert' => ['takchita', '/vert/', 'contain'],
        'outfits/fes-lebsa-perles' => ['takchita', '/perles/', 'contain'],
        'outfits/fes-takchita-blanche' => ['takchita', '/blanc|ivoire/', 'contain'],
        'outfits/fes-caftan-blanc-or' => ['caftan', '/blanc/', 'contain'],
        'outfits/fes-caftan-satin-gris' => ['caftan', '/gris|satin/', 'contain'],
        'outfits/fes-caftan-paillettes' => ['caftan', '/paillettes|dore/', 'contain'],
        'outfits/fes-mdama-ancienne' => ['jewelry', '/ancienne|rosace/', 'contain'],
        'outfits/fes-parure-emeraude' => ['jewelry', '/emeraude|taj/', 'contain'],
    ],
];

/** Photo de la carte des boutiques qui ont la leur (public_id => chemin). */
const RENTAL_BUSINESS_SHOP_PHOTOS = [
    'eeeeeeee-0028-4eee-8eee-eeeeeeeeeeee' => 'assets/outfits/photos/fes-boutique.webp',
];

/** Photo de la carte d'une boutique : la sienne, sinon celle de son activité. */
function rental_shop_photo(string $typeKey, ?string $businessId = null): ?string
{
    $own = RENTAL_BUSINESS_SHOP_PHOTOS[strtolower((string)$businessId)] ?? null;
    if ($own !== null && is_file(__DIR__ . '/../../' . $own)) return $own;
    return RENTAL_SHOP_PHOTOS[$typeKey] ?? null;
}

/** Photo de la carte de chaque boutique, selon son activité. */
const RENTAL_SHOP_PHOTOS = [
    'outfit_rental' => 'assets/outfits/photos/boutique.webp',
    'bike_scooter' => 'assets/bikes/photos/velos-plage.webp',
];

/** Présentation courte de chaque type d'article, au-dessus de ses articles. */
const RENTAL_KIND_INFO = [
    'takchita' => 'Deux pièces : une robe de dessous et une robe ouverte par-dessus, brodée de fil d’or, serrée par la ceinture. La tenue des mariages et du henné.',
    'caftan' => 'Une seule pièce en velours, en satin ou en mousseline, fermée par des boutons tissés et serrée par une ceinture. Pour les fiançailles et les fêtes.',
    'djellaba' => 'Longue robe à capuche, pour les femmes et pour les hommes : l’Aïd, le vendredi, une visite à la famille.',
    'jabador' => 'Ensemble pour homme : une tunique brodée à l’encolure et son pantalon assorti.',
    'jewelry' => 'Couronne, ceinture, collier et boucles d’oreilles assortis à la tenue.',
    'bike' => 'Vélo de ville avec panier : pour une balade au bord de la mer ou dans les jardins.',
    'ebike' => 'Assistance électrique jusqu’à 25 km/h : on monte les côtes sans effort. Batterie chargée au retrait.',
    'scooter' => 'Scooter électrique pour la ville : silencieux, facile à garer. Permis demandé.',
    'accessory' => 'Casque, antivol et siège enfant, à ajouter à votre location.',
];

/** [chemin depuis la racine, affichage] de la photo d'un article, ou null. */
function rental_item_photo(array $item, ?string $businessId = null): ?array
{
    $photos = RENTAL_BUSINESS_PHOTOS[strtolower((string)$businessId)] ?? RENTAL_PHOTOS;
    $text = strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ',
        $item['name'] . ' ' . ($item['color'] ?? '') . ' ' . ($item['description'] ?? ''))));
    $text = trim((string)preg_replace('/[^a-z0-9]+/', ' ', $text));
    foreach ($photos as $key => [$kind, $pattern, $fit]) {
        [$dir, $slug] = explode('/', $key, 2);
        $path = 'assets/' . $dir . '/photos/' . $slug . '.webp';
        if ($kind === $item['kind'] && preg_match($pattern, $text) === 1 && is_file(__DIR__ . '/../../' . $path)) {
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
