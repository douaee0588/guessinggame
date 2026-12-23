<?php

use App\Support\SqlFile;
use Illuminate\Database\Migrations\Migration;

/** Contrôle automatique des documents légaux. */
return new class extends Migration
{
    public function up(): void
    {
        SqlFile::run('documents_legaux.sql');
    }

    public function down(): void
    {
        // Retirer ces tables effacerait les données : utilisez « php artisan migrate:fresh » si c'est voulu.
        throw new RuntimeException('Retour en arrière désactivé pour protéger les données.');
    }
};
