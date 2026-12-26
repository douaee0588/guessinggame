<?php

use App\Support\SqlFile;
use Illuminate\Database\Migrations\Migration;

/** Paiement des commandes : sur place ou en ligne (démonstration). */
return new class extends Migration
{
    public function up(): void
    {
        SqlFile::run('paiements_commandes.sql');
    }

    public function down(): void
    {
        // Retirer cette table effacerait les données : utilisez « php artisan migrate:fresh » si c'est voulu.
        throw new RuntimeException('Retour en arrière désactivé pour protéger les données.');
    }
};
