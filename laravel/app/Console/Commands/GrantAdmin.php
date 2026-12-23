<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Donne (ou retire) le rôle administrateur SYNKRA à un compte actif et vérifié. */
class GrantAdmin extends Command
{
    protected $signature = 'synkra:admin {email} {--retirer : retire le rôle}';

    protected $description = 'Donne ou retire le rôle administrateur SYNKRA';

    public function handle(): int
    {
        $user = DB::table('users')->where('email', strtolower(trim($this->argument('email'))))->whereNull('deleted_at')->first();
        if ($user === null) {
            $this->error('Aucun compte n’utilise cette adresse. Créez-le d’abord sur le site.');
            return self::FAILURE;
        }
        $user = (object)$user;
        if ($this->option('retirer')) {
            DB::update("UPDATE user_roles SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND role_code='synkra_admin' AND revoked_at IS NULL", [$user->id]);
            $this->info('Rôle administrateur retiré.');
            return self::SUCCESS;
        }
        if ($user->status !== 'active' || $user->email_verified_at === null) {
            $this->error('Ce compte doit d’abord confirmer son adresse e-mail.');
            return self::FAILURE;
        }
        DB::insert("INSERT INTO user_roles (user_id, role_code) VALUES (?, 'synkra_admin') ON DUPLICATE KEY UPDATE revoked_at=NULL, granted_at=UTC_TIMESTAMP()", [$user->id]);
        $this->info('Rôle administrateur donné. Connectez-vous, puis ouvrez /admin.');
        return self::SUCCESS;
    }
}
