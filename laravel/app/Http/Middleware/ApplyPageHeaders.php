<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** En-têtes de sécurité communs, puis ceux demandés par la page (response_header, response_status). */
class ApplyPageHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $status = $request->attributes->get('page_status');
        if (is_int($status) && $response->getStatusCode() === 200) $response->setStatusCode($status);

        $defaults = ['X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-Frame-Options' => 'SAMEORIGIN', 'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()'];
        foreach ($request->attributes->get('page_headers', []) + $defaults as $name => $value) $response->headers->set($name, $value);
        return $response;
    }
}
