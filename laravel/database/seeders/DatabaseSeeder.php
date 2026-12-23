<?php

namespace Database\Seeders;

use App\Support\SqlFile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Entreprises et comptes d'exemple. En local seulement : leur mot de passe est connu. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Les exemples ne s’installent pas sur un site en ligne.');
            return;
        }
        if (DB::table('businesses')->exists()) {
            $this->command?->info('Cette base contient déjà des entreprises : les exemples ne sont pas ajoutés.');
            return;
        }
        SqlFile::run('demo_data.sql');
        SqlFile::run('demo_services.sql');
    }
}
