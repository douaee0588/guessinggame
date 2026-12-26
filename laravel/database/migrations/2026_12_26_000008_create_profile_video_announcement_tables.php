<?php

use App\Support\SqlFile;
use Illuminate\Database\Migrations\Migration;

/** Photo de profil, vidéo de boutique, annonces de l'administration. */
return new class extends Migration
{
    public function up(): void
    {
        SqlFile::run('compte_annonces_videos.sql');
    }

    public function down(): void
    {
        // Retirer cette table effacerait les données : utilisez « php artisan migrate:fresh » si c'est voulu.
        throw new RuntimeException('Retour en arrière désactivé pour protéger les données.');
    }
};
