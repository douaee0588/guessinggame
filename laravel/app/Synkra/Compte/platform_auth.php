<?php
declare(strict_types=1);

/**
 * Contexte des pages de connexion : thème (platform = espace SYNKRA, coworking = site historique),
 * page de retour « next » et entreprise dont le client vient (business).
 * Seules des valeurs connues sont acceptées : aucune adresse de retour libre (pas de redirection ouverte).
 */

const PLATFORM_AUTH_NEXT = [
    'platform' => 'platform.php#main',
    'build' => 'professional-workspace.php',
    'professional-workspace' => 'professional-workspace.php',
    'reservations' => 'reservations.php',
    'account' => 'account.php',
];

function platform_auth_context(): array
{
    $read = static function (string $key): string {
        $value = request()->post($key) ?? request()->query($key) ?? '';
        return is_string($value) ? strtolower(trim($value)) : '';
    };
    $business = $read('business');
    if (!synkra_is_uuid($business)) $business = '';
    $theme = $read('theme') === 'platform' ? 'platform' : 'coworking';
    $next = $read('next');
    if (!array_key_exists($next, PLATFORM_AUTH_NEXT)) $next = '';
    return ['theme' => $theme, 'next' => $next, 'business' => $business];
}

/** Construit l'adresse d'une page de connexion en gardant le contexte. */
function platform_auth_url(string $page, string $theme, string $next, array $extra = []): string
{
    $query = [];
    if ($theme === 'platform') $query['theme'] = 'platform';
    if ($next !== '' && array_key_exists($next, PLATFORM_AUTH_NEXT)) $query['next'] = $next;
    foreach ($extra as $key => $value) {
        if (is_string($value) && $value !== '') $query[(string)$key] = $value;
    }
    return $page . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}

/** Page où envoyer un visiteur juste connecté. */
function platform_auth_destination(string $theme, string $next, string $business): string
{
    if (synkra_is_uuid($business)) {
        $user = auth_user();
        if ($user) {
            try {
                return business_customer_auth_destination(auth_db(), (int)$user['id'], $business);
            } catch (Throwable $e) {
                error_log('SYNKRA business destination lookup failed.');
            }
        }
        return route('site') . '?business=' . rawurlencode($business);
    }
    // Un administrateur arrive directement dans l'administration, sauf s'il a demandé une page précise.
    if (in_array($next, ['', 'platform', 'services'], true) && auth_user_has_role('synkra_admin')) return route('admin.dashboard');
    if ($next !== '' && isset(PLATFORM_AUTH_NEXT[$next])) {
        $target = PLATFORM_AUTH_NEXT[$next];
        if ($theme === 'platform' && in_array($next, ['reservations', 'account'], true)) $target .= '?theme=platform';
        return $target;
    }
    return $theme === 'platform' ? route('platform') . '#main' : route('services.index');
}
