<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Adresses avec des mots dans le navigateur, paramètres internes dans les pages (voir Commun/addresses.php). */
class ReadableAddresses
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            if ($redirect = $this->read($request)) return $redirect;
        } catch (Throwable $e) {
            // Base arrêtée : la page affiche elle-même son message.
            error_log('SYNKRA address: ' . $e->getMessage());
        }
        $response = $next($request);
        try {
            $this->write($response);
        } catch (Throwable $e) {
            // Une adresse non raccourcie marche quand même.
            error_log('SYNKRA address: ' . $e->getMessage());
        }
        return $response;
    }

    private function read(Request $request): ?RedirectResponse
    {
        $asked = trim(rawurldecode($request->getPathInfo()), '/');
        $sent = $request->query->all();
        [$path, $query] = address_decode($asked, $sent);
        if (address_page(address_split($path)[0]) === null) return null;

        if (in_array($request->getMethod(), ['GET', 'HEAD'], true) && !$request->ajax() && !$request->expectsJson()) {
            $lang = isset($query['lang'], SYNKRA_LANGS[$query['lang']]) ? $query['lang'] : null;
            if ($lang !== null) unset($query['lang']);
            $clear = address_encode($path, $query);
            $current = implode('/', array_map('rawurlencode', explode('/', $asked))) . ($sent === [] ? '' : '?' . http_build_query($sent, '', '&', PHP_QUERY_RFC3986));
            // Ancienne adresse, formulaire de recherche ou choix de la langue : le navigateur affiche l'adresse claire.
            if ($clear !== $current) {
                $response = new RedirectResponse($request->getSchemeAndHttpHost() . $request->getBaseUrl() . '/' . $clear, 302, ['Cache-Control' => 'no-store']);
                if ($lang !== null) $response->withCookie(cookie('synkra_lang', $lang, 525600, '/', null, $request->isSecure(), false, false, 'lax'));
                return $response;
            }
        }
        if ($path === $asked && $query === $sent) return null;
        $server = $request->server->all();
        $server['QUERY_STRING'] = http_build_query($query);
        $server['REQUEST_URI'] = $request->getBaseUrl() . '/' . $path . ($query === [] ? '' : '?' . $server['QUERY_STRING']);
        $request->initialize($query, $request->request->all(), $request->attributes->all(), $request->cookies->all(), $request->files->all(), $server, $request->getContent());
        return null;
    }

    private function write(Response $response): void
    {
        if ($response->headers->has('Location')) {
            $target = address_readable((string)$response->headers->get('Location'));
            method_exists($response, 'setTargetUrl') ? $response->setTargetUrl($target) : $response->headers->set('Location', $target);
            return;
        }
        $html = $response->getContent();
        if (!is_string($html) || !str_starts_with((string)$response->headers->get('Content-Type', 'text/html'), 'text/html')) return;
        $root = preg_quote(rtrim(url('/'), '/'), '~');
        $clear = preg_replace_callback('~(\s)(href|action|src|data-[a-z-]+)="((?:' . $root . '/|\?)[^"]*)"~', static function (array $m): string {
            if (!str_contains($m[3], '?') && preg_match('/' . ADDRESS_UUID . '/', $m[3]) !== 1) return $m[0];
            $url = html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $new = address_readable($url);
            return $new === $url ? $m[0] : $m[1] . $m[2] . '="' . htmlspecialchars($new, ENT_QUOTES, 'UTF-8') . '"';
        }, $html);
        // Les images d'une page « entreprise-espaces/salles-rabat » partent de la racine du site.
        $clear = preg_replace('~(\s(?:src|href|poster|data-[a-z-]+)=")((?:assets|css|js|uploads)/)~', '$1' . htmlspecialchars(rtrim(url('/'), '/'), ENT_QUOTES, 'UTF-8') . '/$2', (string)$clear);
        // Un formulaire de recherche repart de la page seule : ses anciens choix ne s'ajoutent pas aux nouveaux.
        $clear = preg_replace_callback('~<form\b(?=[^>]*\bmethod="get")(?![^>]*\baction=)~i',
            static fn(): string => '<form action="' . htmlspecialchars(url(request()->getPathInfo()), ENT_QUOTES, 'UTF-8') . '"', (string)$clear);
        if (is_string($clear) && $clear !== '' && $clear !== $html) {
            $original = $response->original ?? null;
            $response->setContent($clear);
            if (property_exists($response, 'original')) $response->original = $original;
        }
    }
}
