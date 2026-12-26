<?php

use App\Http\Middleware\ApplyPageHeaders;
use App\Http\Middleware\CountPlatformVisit;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ReadableAddresses;
use App\Http\Middleware\TranslatePage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Les adresses sont lues avant le choix de la page.
        $middleware->append([TranslatePage::class, ReadableAddresses::class]);
        $middleware->web(append: [ApplyPageHeaders::class, CountPlatformVisit::class]);
        $middleware->alias(['role' => EnsureUserHasRole::class]);
        // Un visiteur non connecté va à la page de connexion ; l'administration a la sienne.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('login', ['theme' => 'platform', 'next' => 'platform']));
        // Les formulaires font leur propre nettoyage : un mot de passe garde ses espaces, un champ vide reste ''.
        $middleware->remove([TrimStrings::class, ConvertEmptyStringsToNull::class]);
        // La langue et l'affichage clair ou sombre sont lus aussi par le navigateur : ces cookies ne sont pas chiffrés.
        $middleware->encryptCookies(except: ['synkra_lang', 'synkra_theme']);
        if (env('TRUST_PROXY') === '1' || env('TRUST_PROXY') === 1) $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Pages d'erreur aux couleurs de SYNKRA (404, jeton expiré…).
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $code = $e->getStatusCode();
            [$title, $message] = match ($code) {
                404 => ['Page introuvable', 'Cette page n’existe pas ou a changé d’adresse.'],
                405 => ['Action impossible', 'Cette page ne s’ouvre pas de cette façon.'],
                419 => ['Votre page a expiré', 'Rechargez la page, puis envoyez le formulaire de nouveau.'],
                default => ['Page indisponible', 'Réessayez dans un moment.'],
            };
            if ($request->expectsJson() || $request->isJson()) {
                return synkra_json($code, ['success' => false, 'ok' => false, 'message' => $message, 'error' => ['code' => 'http_' . $code, 'message' => $message]]);
            }
            return synkra_render_status_page($code, $title, $message, [['label' => 'Retour à SYNKRA', 'href' => route('platform')]]);
        });
    })->create();
