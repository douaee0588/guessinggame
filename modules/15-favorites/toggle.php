<?php
declare(strict_types=1);

/**
 * Module 15 — Ajouter / retirer un favori (POST uniquement).
 *
 * Champs : csrf, business (uuid), resource (uuid, facultatif), return=site|favorites
 * Réponse JSON si l'en-tête Accept contient application/json, sinon redirection.
 * La redirection ne vise que des pages internes connues (pas d'URL libre).
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/favorites.php';

$wantsJson = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$businessId = module_input($_POST, 'business') ?? '';
$return = module_choice($_POST, 'return', ['site', 'favorites'], 'favorites');
$back = $return === 'site' && module_is_uuid($businessId)
    ? module_url('site.php?business=' . rawurlencode(strtolower($businessId)))
    : 'index.php';

auth_start_session();
$user = auth_user();
if (!$user) {
    if ($wantsJson) module_json(401, ['error' => 'Connectez-vous pour enregistrer vos favoris.']);
    auth_redirect(module_url('login.php' . (module_is_uuid($businessId) ? '?business=' . rawurlencode($businessId) : '')));
}

try {
    module_require_post_csrf();
    if (!auth_rate_allowed('favorites-toggle', (string)$user['id'], 120, 15)) throw new ModuleException('Trop d’actions. Patientez quelques minutes.', 429);
    $isFavorite = module_transaction(auth_db(), static fn(PDO $db) => favorites_toggle($db, (int)$user['id'], $businessId, module_input($_POST, 'resource')));
    if ($wantsJson) module_json(200, ['favorite' => $isFavorite]);
    module_flash('notice', $isFavorite ? 'Ajouté à vos favoris.' : 'Retiré de vos favoris.');
} catch (ModuleException $e) {
    if ($wantsJson) module_json($e->httpStatus, ['error' => $e->getMessage()]);
    module_flash('error', $e->getMessage());
}
module_redirect_after_post($back);
