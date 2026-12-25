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
            $this->team();
            return;
        }
        SqlFile::run('demo_data.sql');
        SqlFile::run('demo_services.sql');
        $this->team();
    }

    /** Les 5 administrateurs, seulement dans une base d'exemple (celle qui a le premier compte de démonstration). */
    private function team(): void
    {
        if (DB::table('users')->where('public_id', '6f1c2a10-1111-4a1a-9a01-000000000001')->exists()) SqlFile::run('demo_equipe.sql');
    }
}
