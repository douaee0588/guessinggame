<?php
declare(strict_types=1);

/**
 * Charge les fonctions de SYNKRA : un dossier par service, plus « Commun » et « Donnees ».
 * Un fichier ajouté dans un de ces dossiers est chargé tout seul.
 */
foreach (glob(__DIR__ . '/*/*.php') as $file) {
    require_once $file;
}
