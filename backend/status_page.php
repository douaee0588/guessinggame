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

require_once __DIR__ . '/config/auth.php';

/** Chemin relatif vers la racine du projet depuis le script en cours ('' ou '../../'). */
function synkra_root_prefix(): string
{
    $script = realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $root = realpath(SYNKRA_PROJECT_ROOT);
    if ($script === false || $root === false || !str_starts_with($script, $root)) return '';
    $relative = trim(str_replace('\\', '/', substr(dirname($script), strlen($root))), '/');
    return $relative === '' ? '' : str_repeat('../', substr_count($relative, '/') + 1);
}

function synkra_status_color(mixed $value, string $fallback): string
{
    return is_string($value) && preg_match('/\A#[0-9a-fA-F]{6}\z/D', $value) === 1 ? $value : $fallback;
}

function synkra_render_status_page(int $code, string $title, string $message, array $actions = [], array $theme = [],
    bool $offerSignOut = false, string $signOutReturnTo = 'platform'): never
{
    if (!headers_sent()) {
        http_response_code($code >= 400 && $code < 600 ? $code : 500);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex');
        if ($code === 503) header('Retry-After: 300');
    }
    $isBusiness = ($theme['kind'] ?? '') === 'business';
    $background = synkra_status_color($theme['background'] ?? null, $isBusiness ? '#f8f5ef' : '#0c131f');
    $text = synkra_status_color($theme['text'] ?? null, $isBusiness ? '#29231f' : '#fcf9f2');
    $accent = synkra_status_color($theme['accent'] ?? null, '#ebb64c');
    $brand = $isBusiness && is_string($theme['name'] ?? null) && $theme['name'] !== '' ? (string)$theme['name'] : 'SYNKRA';
    $prefix = synkra_root_prefix();
    $lang = str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/modules/') ? 'fr' : 'en';

    $buttons = '';
    foreach ($actions as $index => $action) {
        if (!is_array($action) || !is_string($action['label'] ?? null) || !is_string($action['href'] ?? null)) continue;
        $href = $action['href'];
        if (preg_match('~\A(?:[a-z][a-z0-9+.-]*:|//)~i', $href) === 1) continue;
        $buttons .= '<a class="status-button' . ($index === 0 ? ' primary' : '') . '" href="' . auth_h($href) . '">' . auth_h($action['label']) . '</a>';
    }
    if ($offerSignOut && auth_user()) {
        $buttons .= '<form method="post" action="' . auth_h($prefix . 'logout.php') . '"><input type="hidden" name="csrf" value="' . auth_h(auth_csrf_token()) . '">'
            . '<input type="hidden" name="return_to" value="' . auth_h(in_array($signOutReturnTo, ['platform', 'coworking', 'business'], true) ? $signOutReturnTo : 'platform') . '">'
            . (is_string($theme['business_id'] ?? null) ? '<input type="hidden" name="business_public_id" value="' . auth_h($theme['business_id']) . '">' : '')
            . '<button class="status-button" type="submit">' . ($lang === 'fr' ? 'Changer de compte' : 'Use another account') . '</button></form>';
    }
    $codeLabel = $code === 503 ? '503' : (string)$code;
    echo '<!doctype html><html lang="' . $lang . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>' . auth_h($title) . ' · ' . auth_h($brand) . '</title>'
        . ($isBusiness ? '' : '<link rel="icon" href="' . auth_h($prefix . 'assets/platform/brand/logo-3d-128.png') . '">')
        . '<style>'
        . ':root{--bg:' . $background . ';--fg:' . $text . ';--accent:' . $accent . '}'
        . '*{box-sizing:border-box}html,body{margin:0;min-height:100%}'
        . 'body{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--bg);color:var(--fg);'
        . 'font:16px/1.6 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;overflow:hidden}'
        . 'body:before{content:"";position:fixed;inset:-30%;background:radial-gradient(circle at 30% 30%,color-mix(in srgb,var(--accent) 35%,transparent),transparent 45%),'
        . 'radial-gradient(circle at 75% 70%,color-mix(in srgb,var(--accent) 20%,transparent),transparent 40%);filter:blur(30px);animation:drift 16s ease-in-out infinite alternate;z-index:-1}'
        . '@keyframes drift{to{transform:translate3d(4%,-3%,0) rotate(8deg)}}'
        . 'main{width:min(560px,100%);padding:44px 40px;border-radius:28px;background:color-mix(in srgb,var(--bg) 82%,var(--fg) 6%);'
        . 'border:1px solid color-mix(in srgb,var(--fg) 14%,transparent);box-shadow:0 30px 80px rgba(0,0,0,.25);backdrop-filter:blur(12px);'
        . 'animation:rise .6s cubic-bezier(.2,.8,.2,1) both}@keyframes rise{from{opacity:0;transform:translateY(18px) scale(.98)}}'
        . '.brand{margin:0 0 28px;font-weight:800;letter-spacing:.24em;font-size:13px;color:var(--accent);text-transform:uppercase}'
        . '.code{font-size:13px;font-weight:700;letter-spacing:.12em;opacity:.6;margin:0 0 6px}'
        . 'h1{margin:0 0 12px;font-size:clamp(26px,5vw,34px);line-height:1.15}p.message{margin:0 0 28px;opacity:.82}'
        . '.actions{display:flex;flex-wrap:wrap;gap:12px}.actions form{margin:0}'
        . '.status-button{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 22px;border-radius:999px;'
        . 'border:1px solid color-mix(in srgb,var(--fg) 25%,transparent);background:transparent;color:var(--fg);font:inherit;font-weight:600;'
        . 'text-decoration:none;cursor:pointer;transition:transform .2s,background .2s}'
        . '.status-button:hover{transform:translateY(-2px);background:color-mix(in srgb,var(--fg) 8%,transparent)}'
        . '.status-button.primary{background:var(--accent);border-color:var(--accent);color:#fff}'
        . '.status-button:focus-visible{outline:3px solid var(--accent);outline-offset:3px}'
        . '@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}'
        . '@media (max-width:520px){main{padding:32px 24px}}'
        . '</style></head><body><main role="main"><p class="brand">' . auth_h($brand) . '</p>'
        . '<p class="code">' . auth_h($codeLabel) . '</p><h1>' . auth_h($title) . '</h1><p class="message">' . auth_h($message) . '</p>'
        . ($buttons !== '' ? '<div class="actions">' . $buttons . '</div>' : '')
        . '</main></body></html>';
    exit;
}
