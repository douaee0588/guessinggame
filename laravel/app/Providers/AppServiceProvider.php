<?php

namespace App\Providers;

use App\Auth\SessionUserResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Connexion par la table user_sessions : un appareil peut être déconnecté à distance.
        Auth::viaRequest('synkra', new SessionUserResolver());
    }
}
