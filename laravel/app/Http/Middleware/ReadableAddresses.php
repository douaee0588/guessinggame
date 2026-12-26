<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Adresses faciles à lire : numéros et noms dans le navigateur, identifiants internes dans les pages. */
class ReadableAddresses
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Un ancien lien garde sa page : le navigateur affiche ensuite l'adresse claire.
            if ($request->isMethod('GET') && !$request->ajax() && !$request->expectsJson()) {
                $asked = $request->getRequestUri();
                $clear = address_readable($asked);
                if ($clear !== $asked) return redirect()->to($request->getSchemeAndHttpHost() . $clear, 302);
            }
            $this->read($request);
        } catch (Throwable) {
            // Base arrêtée : la page affiche elle-même son message.
        }
        $response = $next($request);
        try {
            $this->write($response);
        } catch (Throwable) {
            // Une adresse non raccourcie marche quand même.
        }
        return $response;
    }

    private function read(Request $request): void
    {
        foreach ($request->query->all() as $name => $value) {
            if (!is_string($value)) continue;
            $id = $name === 'reservation' ? address_order_public_id($value) : (isset(ADDRESS_PARAMS[$name]) ? address_to_public_id(ADDRESS_PARAMS[$name][0], $value) : null);
            if ($id !== null) $request->query->set($name, $id);
        }
        $route = $request->route();
        $value = $route?->parameter('publicId');
        if (!is_string($value)) return;
        $table = $route->getName() === 'admin.business' ? 'businesses' : ($route->getName() === 'admin.user' ? 'users' : array_search($route->parameter('kind'), ADDRESS_ORDERS, true));
        if ($table && ($id = address_to_public_id($table, $value)) !== null) $route->setParameter('publicId', $id);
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
        $clear = preg_replace_callback('~\b(href|action|src|data-copy-link|data-live-url)="([^"]*[0-9a-f]{8}-[0-9a-f]{4}-[^"]*)"~i',
            static fn(array $m): string => $m[1] . '="' . address_readable($m[2]) . '"', $html);
        if (is_string($clear) && $clear !== $html) {
            $original = $response->original ?? null;
            $response->setContent($clear);
            if (property_exists($response, 'original')) $response->original = $original;
        }
    }
}
