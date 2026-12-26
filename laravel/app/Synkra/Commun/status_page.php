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
 *   $signOutReturnTo: platform | business (page après la déconnexion).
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
    // Hors page d'entreprise : des boutons vers la plateforme actuelle, selon le compte, et tous les services.
    $services = [];
    if (!$isBusiness) {
        $isPro = false;
        try {
            $isPro = $code !== 503 && auth_user() !== null && auth_user_has_role('business_owner') && !auth_user_has_role('client');
        } catch (Throwable) {
            // Base indisponible : la page s'affiche quand même.
        }
        $extra = $isPro ? [['label' => 'Espace pro', 'href' => route('professional-workspace')]] : [['label' => 'Tous les services', 'href' => route('services.index')]];
        foreach ($extra as $link) if (!in_array($link['href'], array_column($links, 'href'), true)) $links[] = $link;
        if (!$isPro) foreach (['hammam_spa', 'car_rental', 'moroccan_kitchen', 'private_chef', 'coworking', 'desert_tours', 'outfit_rental', 'bike_scooter', 'driver_service', 'photo_studio', 'cooking_class', 'wedding_caterer'] as $type) {
            [$name, $photo, , $href] = client_order_service($type);
            $services[] = ['name' => $name, 'photo' => MODULE_NAV_PHOTOS[$photo], 'href' => $href];
        }
    }
    $status = $code >= 400 && $code < 600 ? $code : 500;
    $response = response()->view('errors.status', [
        'code' => $code, 'title' => $title, 'message' => $message, 'links' => $links, 'services' => $services, 'isBusiness' => $isBusiness,
        'background' => synkra_status_color($theme['background'] ?? null, '#f3f4fc'),
        'text' => synkra_status_color($theme['text'] ?? null, '#0c1242'),
        'accent' => synkra_status_color($theme['accent'] ?? null, '#2437c6'),
        'brand' => $isBusiness && is_string($theme['name'] ?? null) && $theme['name'] !== '' ? $theme['name'] : 'SYNKRA',
        'lang' => 'fr',
        'signOut' => $offerSignOut && auth_user() !== null,
        'signOutReturnTo' => in_array($signOutReturnTo, ['platform', 'business'], true) ? $signOutReturnTo : 'platform',
        'businessId' => is_string($theme['business_id'] ?? null) ? $theme['business_id'] : null,
    ], $status, ['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex']);
    if ($code === 503) $response->header('Retry-After', '300');
    response_status($status);
    return $response;
}
