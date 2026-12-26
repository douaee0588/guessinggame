<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Réserve une route à un rôle : ->middleware('role:synkra_admin'). */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if ($request->user()?->hasRole($role)) return $next($request);
        return synkra_render_status_page(403, 'Accès administrateur nécessaire', 'Cette page est réservée aux administrateurs SYNKRA.',
            [['label' => 'Retour à SYNKRA', 'href' => route('platform')]], [], true, 'platform');
    }
}
