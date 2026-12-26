<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Langue et mode sombre choisis par la personne, appliqués à toutes les pages. */
class TranslatePage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        try {
            $html = $response->getContent();
            if (!is_string($html) || !str_starts_with((string)$response->headers->get('Content-Type', 'text/html'), 'text/html') || !str_contains($html, '<html')) return $response;
            $lang = synkra_lang();
            $page = $lang === 'fr' ? $html : page_translate_html($html, $lang);
            // Le site d'une entreprise garde ses propres couleurs.
            if (synkra_theme() === 'dark' && !str_contains($html, 'business-site-template.css')) $page = (string)preg_replace('~<html\b~', '<html data-theme="dark"', $page, 1);
            $page = (string)preg_replace('~</head>~', '<link rel="stylesheet" href="' . asset('css/theme.css') . "?v=design1\">\n</head>", $page, 1);
            if ($page !== $html && $page !== '') {
                $original = $response->original ?? null;
                $response->setContent($page);
                if ($original !== null) $response->original = $original;
            }
        } catch (Throwable $e) {
            // La page d'origine, en français, est envoyée.
            error_log('SYNKRA page translation failed: ' . $e->getMessage());
        }
        return $response;
    }
}
