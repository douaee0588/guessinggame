<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('synkra:rappels', function () {
    day_before_run(auth_db());
    $this->info('Rappels de la veille préparés et envoyés.');
})->purpose('Envoie les rappels des réservations de demain')->hourly();
