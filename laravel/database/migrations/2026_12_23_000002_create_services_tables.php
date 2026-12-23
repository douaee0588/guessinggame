<?php

use App\Support\SqlFile;
use Illuminate\Database\Migrations\Migration;

/** Services : avis, favoris, promos, clients, véhicules, cuisine, chefs, locations, activités, rendez-vous. */
return new class extends Migration
{
    public function up(): void
    {
        SqlFile::run('services_extension.sql');
    }

    public function down(): void
    {
        // Retirer ces tables effacerait les données : utilisez « php artisan migrate:fresh » si c'est voulu.
        throw new RuntimeException('Retour en arrière désactivé pour protéger les données.');
    }
};
