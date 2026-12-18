<?php
declare(strict_types=1);

/**
 * Visites 360° des salles : photos équirectangulaires (rapport 2:1) déposées dans assets/panoramas.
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
