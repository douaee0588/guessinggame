<?php
declare(strict_types=1);

/**
 * Page d'état (erreur 403/404/503, site hors ligne…) qui termine la requête.
 *
 * synkra_render_status_page($code, $title, $message, $actions, $theme, $offerSignOut, $signOutReturnTo)
 *   $actions        : [['label' => '…', 'href' => '…'], …]
 *   $theme          : ['kind' => 'business', 'name', 'business_id', 'background', 'text', 'accent'] pour une page aux couleurs
 *                     d'une entreprise ; vide = style SYNKRA.
 *   $offerSignOut   : true = propose de se déconnecter (pour changer de compte) quand quelqu'un est connecté.
 *   $signOutReturnTo: platform | coworking | business (page après la déconnexion).
 */

function synkra_status_color(mixed $value, string $fallback): string
{
    return is_string($value) && preg_match('/\A#[0-9a-fA-F]{6}\z/D', $value) === 1 ? $value : $fallback;
}

function synkra_render_status_page(int $code, string $title, string $message, array $actions = [], array $theme = [],
    bool $offerSignOut = false, string $signOutReturnTo = 'platform'): Illuminate\Http\Response
{
    $isBusiness = ($theme['kind'] ?? '') === 'business';
    $links = [];
    foreach ($actions as $action) {
        if (!is_array($action) || !is_string($action['label'] ?? null) || !is_string($action['href'] ?? null)) continue;
        if (preg_match('~\A(?:[a-z][a-z0-9+.-]*:|//)~i', $action['href']) === 1 && !str_starts_with($action['href'], url('/'))) continue;
        $links[] = ['label' => $action['label'], 'href' => $action['href']];
    }
    $status = $code >= 400 && $code < 600 ? $code : 500;
    $response = response()->view('errors.status', [
        'code' => $code, 'title' => $title, 'message' => $message, 'links' => $links, 'isBusiness' => $isBusiness,
        'background' => synkra_status_color($theme['background'] ?? null, $isBusiness ? '#f8f5ef' : '#0c131f'),
        'text' => synkra_status_color($theme['text'] ?? null, $isBusiness ? '#29231f' : '#fcf9f2'),
        'accent' => synkra_status_color($theme['accent'] ?? null, '#ebb64c'),
        'brand' => $isBusiness && is_string($theme['name'] ?? null) && $theme['name'] !== '' ? $theme['name'] : 'SYNKRA',
        'lang' => str_starts_with(legacy_current_page(), 'modules/') ? 'fr' : 'en',
        'signOut' => $offerSignOut && auth_user() !== null,
        'signOutReturnTo' => in_array($signOutReturnTo, ['platform', 'coworking', 'business'], true) ? $signOutReturnTo : 'platform',
        'businessId' => is_string($theme['business_id'] ?? null) ? $theme['business_id'] : null,
    ], $status, ['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex']);
    if ($code === 503) $response->header('Retry-After', '300');
    response_status($status);
    return $response;
}
