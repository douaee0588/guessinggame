<?php

use App\Support\SqlFile;
use Illuminate\Database\Migrations\Migration;

/** Photos envoyées par les entreprises. */
return new class extends Migration
{
    public function up(): void
    {
        SqlFile::run('photos_boutique.sql');
    }

    public function down(): void
    {
        // Retirer ces tables effacerait les données : utilisez « php artisan migrate:fresh » si c'est voulu.
        throw new RuntimeException('Retour en arrière désactivé pour protéger les données.');
    }
};
