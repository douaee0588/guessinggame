<?php
declare(strict_types=1);

/** Photos de tous les services : reconnaître un nom, trouver le fichier, afficher une galerie. */

/** « Tajine d’agneau (2 pers.) » devient « tajine d agneau 2 pers » : sans accents, majuscules ni ponctuation. */
function photo_plain_text(string $text): string
{
    $ascii = (string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ', $text));
    return trim((string)preg_replace('/[^a-z0-9]+/', ' ', strtolower($ascii)));
}

/** Le chemin donné (depuis public/) si le fichier existe, sinon null. */
function photo_existing(string $path): ?string
{
    return is_file(public_path() . '/' . $path) ? $path : null;
}

/**
 * Galeries en HTML : titre => liste de [photo, nom, texte].
 * @param callable(string):?string $path chemin d'une photo d'après son nom
 */
function photo_galleries_html(array $galleries, callable $path): string
{
    $html = '';
    foreach ($galleries as $title => $rows) {
        $html .= '<section class="module-spa-gallery" aria-label="' . module_h($title) . '"><h2 class="module-spa-title">' . module_h($title) . '</h2><div class="module-occasions">';
        foreach ($rows as [$slug, $name, $line]) {
            if (!($file = $path($slug))) continue;
            $html .= '<figure><img src="' . module_h(module_url($file)) . '" alt="" loading="lazy"><figcaption><strong>' . module_h($name) . '</strong><span>' . module_h($line) . '</span></figcaption></figure>';
        }
        $html .= '</div></section>';
    }
    return $html;
}
