<?php
declare(strict_types=1);

/**
 * Point d'entrée commun : chaque page de module commence par
 *   require_once __DIR__ . '/../_core/bootstrap.php';
 *
 * Il charge le backend SYNKRA existant (authentification, base de données,
 * pages d'erreur), puis les fonctions et la mise en page partagées.
 */

define('SYNKRA_ROOT', dirname(__DIR__, 2));

require_once SYNKRA_ROOT . '/backend/config/auth.php';
require_once SYNKRA_ROOT . '/backend/status_page.php';
require_once SYNKRA_ROOT . '/backend/business_media.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/layout.php';

// Les notifications sont utilisées par plusieurs modules (cloche du menu, avis…).
if (is_file(dirname(__DIR__) . '/20-notifications/notifications.php')) {
    require_once dirname(__DIR__) . '/20-notifications/notifications.php';
}

ini_set('display_errors', '0');
