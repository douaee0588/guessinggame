<?php
declare(strict_types=1);

/**
 * Visites des salles : photos déposées dans assets/panoramas.
 *  - vraie photo 360° (équirectangulaire, rapport 2:1) : visite à 360°, on regarde tout autour ;
 *  - photo ordinaire : visite immersive, on regarde de gauche à droite dans la photo et on zoome.
 * Comme pour les photos de couverture, aucun envoi direct de fichier : le propriétaire choisit
 * une photo déjà présente dans ce dossier.
 */

if (!defined('SYNKRA_PROJECT_ROOT')) define('SYNKRA_PROJECT_ROOT', dirname(__DIR__));

/** Photo 360° valide (fichier de assets/panoramas) ou null. */
function synkra_panorama_path(?string $path): ?string
{
    $path = trim((string)$path);
    if ($path === '' || str_contains($path, '..') || preg_match('~\Aassets/panoramas/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp)\z~iD', $path) !== 1) return null;
    return is_file(SYNKRA_PROJECT_ROOT . '/' . $path) ? $path : null;
}

/** Photos 360° disponibles pour les salles. */
function synkra_panorama_files(): array
{
    $files = [];
    foreach (glob(SYNKRA_PROJECT_ROOT . '/assets/panoramas/*') ?: [] as $file) {
        $path = 'assets/panoramas/' . basename($file);
        if (synkra_panorama_path($path) !== null) $files[] = $path;
    }
    return $files;
}

/** Vraie photo 360° (rapport largeur/hauteur proche de 2:1) ? Sinon, c'est une photo ordinaire. */
function synkra_panorama_is_full(string $path): bool
{
    $size = @getimagesize(SYNKRA_PROJECT_ROOT . '/' . $path);
    return is_array($size) && $size[1] > 0 && $size[0] / $size[1] >= 1.9;
}
