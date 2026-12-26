<?php

use App\Support\SqlFile;
use Illuminate\Database\Migrations\Migration;

/** Avis, codes promo et points pour tous les services ; trajets du chauffeur ; portions par jour. */
return new class extends Migration
{
    public function up(): void
    {
        SqlFile::run('avis_fidelite_trajets.sql');
    }

    public function down(): void
    {
        // Retirer cette table effacerait les données : utilisez « php artisan migrate:fresh » si c'est voulu.
        throw new RuntimeException('Retour en arrière désactivé pour protéger les données.');
    }
};
