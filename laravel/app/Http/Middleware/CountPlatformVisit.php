<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Compte les personnes et les pages vues, pour les statistiques de l'administration. Sans adresse IP. */
class CountPlatformVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (!$request->isMethod('GET') || $request->ajax() || $request->routeIs('admin.*') || $response->getStatusCode() !== 200
            || !str_starts_with((string)$response->headers->get('Content-Type'), 'text/html')
            || preg_match('/bot|crawl|spider|preview|curl|wget/i', (string)$request->userAgent() ?: 'bot')) return $response;
        try {
            if (!$request->session()->has('visitor')) $request->session()->put('visitor', bin2hex(random_bytes(16)));
            DB::insert('INSERT INTO platform_visits (visit_day, visitor, user_id) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE pages=pages+1, user_id=COALESCE(VALUES(user_id), user_id)',
                [now('Africa/Casablanca')->format('Y-m-d'), $request->session()->get('visitor'), $request->user()?->getAuthIdentifier()]);
        } catch (Throwable) {
            // Une visite non comptée ne doit jamais bloquer une page.
        }
        return $response;
    }
}
