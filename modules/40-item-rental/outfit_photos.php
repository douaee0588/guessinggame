<?php
declare(strict_types=1);

/**
 * Vraies photos des tenues, pour la location de caftans et tenues.
 *
 * Les photos sont dans assets/outfits/photos/<slug>.webp. Une tenue reçoit
 * la photo de son type dont les mots se retrouvent dans son nom, sa couleur
 * ou sa description. Une tenue sans photo garde son icône : on ne montre
 * jamais une tenue d'une autre couleur à la place de la vraie.
 */

/**
 * slug => [type d'article, motif (sur le texte sans accents, en minuscules), affichage].
 * Affichage : « contain », la photo entière telle qu'elle a été envoyée, avec son fond, sans recadrage
 * (« cover » pour une photo à recadrer).
 * L'ordre compte : la première photo qui convient est prise (les tenues de mariée et les djellabas
 * d'homme passent avant les autres).
 */
const OUTFIT_PHOTOS = [
    'mariee-fassia' => ['takchita', '/fassia|lebsa/', 'contain'],
    'mariee-amazighe' => ['takchita', '/amazigh|berbere/', 'contain'],
    'mariee-voile-dore' => ['takchita', '/voile/', 'contain'],
    'mariee-velours-vert' => ['takchita', '/mariee/', 'contain'],
    'takchita-velours-vert' => ['takchita', '/sapin|vert fonce|velours/', 'contain'],
    'takchita-emeraude' => ['takchita', '/emeraude|vert/', 'contain'],
    'caftan-vert-eau' => ['caftan', '/vert d eau|menthe|amande|vert clair/', 'contain'],
    'caftan-bordeaux' => ['caftan', '/bordeaux|grenat/', 'contain'],
    'djellaba-duo' => ['djellaba', '/\b(duo|couple)\b/', 'contain'],
    'djellaba-homme-gris' => ['djellaba', '/^(?=.*\bhomme\b)(?=.*\bgris\b)/', 'contain'],
    'djellaba-homme-anthracite' => ['djellaba', '/^(?=.*\bhomme\b)(?=.*\b(anthracite|noir|noire)\b)/', 'contain'],
    'djellaba-creme' => ['djellaba', '/^(?!.*\bhomme\b).*\b(creme|beige|ivoire)\b/', 'contain'],
    'djellaba-gris-bleu' => ['djellaba', '/^(?!.*\bhomme\b).*\b(gris|bleu)\b/', 'contain'],
    'parure-doree' => ['jewelry', '/\b(doree?|or|corail)\b/', 'contain'],
];

/** Photo de la boutique (cartes des boutiques de tenues). */
const OUTFIT_SHOP_PHOTO = 'assets/outfits/photos/boutique.webp';

/** Présentation courte de chaque type de tenue, au-dessus de ses articles. */
const OUTFIT_KIND_INFO = [
    'takchita' => 'Deux pièces : une robe de dessous et une robe ouverte par-dessus, brodée de fil d’or, serrée par la ceinture. La tenue des mariages et du henné.',
    'caftan' => 'Une seule pièce en velours, en satin ou en mousseline, fermée par des boutons tissés et serrée par une ceinture. Pour les fiançailles et les fêtes.',
    'djellaba' => 'Longue robe à capuche, pour les femmes et pour les hommes : l’Aïd, le vendredi, une visite à la famille.',
    'jabador' => 'Ensemble pour homme : une tunique brodée à l’encolure et son pantalon assorti.',
    'jewelry' => 'Couronne, ceinture, collier et boucles d’oreilles assortis à la tenue.',
];

/** [chemin depuis la racine, affichage] de la photo d'une tenue, ou null. */
function outfit_item_photo(array $item): ?array
{
    $text = strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ',
        $item['name'] . ' ' . ($item['color'] ?? '') . ' ' . ($item['description'] ?? ''))));
    $text = trim((string)preg_replace('/[^a-z0-9]+/', ' ', $text));
    foreach (OUTFIT_PHOTOS as $slug => [$kind, $pattern, $fit]) {
        if ($kind === $item['kind'] && preg_match($pattern, $text) === 1
            && is_file(__DIR__ . '/../../assets/outfits/photos/' . $slug . '.webp')) {
            return ['assets/outfits/photos/' . $slug . '.webp', $fit];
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
