<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;

/** Profil et sécurité : photo, deux étapes, appareils connectés. Et la page d'aide. */
class SecurityController extends Controller
{
    public function index()
    {
        $user = module_require_user();
        $db = auth_db();
        $id = (int)$user['id'];
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                module_flash('notice', $this->act($db, $id, module_input(request()->post(), 'action') ?? ''));
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('security'));
        }
        response_header('Cache-Control: private, no-store');
        $pending = session('two_factor');
        return $this->page('account.security', 'Profil et sécurité', ['area' => auth_user_has_role('synkra_admin') ? 'admin' : 'auto', 'icon' => 'key', 'subtitle' => 'Votre photo, la protection du compte et vos connexions.'], [
            'account' => $user, 'photo' => user_photo($db, $id), 'enabled' => two_factor_enabled($db, $id), 'sessions' => security_sessions($db, $id),
            'waiting' => is_array($pending) && $pending['purpose'] === 'enable' && $pending['until'] >= time(), 'codes' => session()->pull('two_factor_codes', []),
        ]);
    }

    private function act(\PDO $db, int $id, string $action): string
    {
        $input = request()->post();
        switch ($action) {
            case 'photo':
                user_photo_save($db, $id, uploaded_file_array('photo'));
                return 'Votre photo est enregistrée.';
            case 'photo_delete':
                user_photo_delete($db, $id);
                return 'Votre photo est supprimée.';
            case 'two_factor_send':
                if (!two_factor_send($db, $id, 'enable')) {
                    session()->forget('two_factor');
                    throw new ModuleException('L’e-mail n’est pas parti : la connexion en deux étapes reste désactivée. Réessayez plus tard.');
                }
                return 'Un code est envoyé à votre adresse e-mail.';
            case 'two_factor_confirm':
                two_factor_check($db, 'enable', module_input($input, 'code') ?? '');
                session()->put('two_factor_codes', two_factor_enable($db, $id));
                module_audit($db, $id, null, 'account.two_factor_enabled', 'user', $id);
                return 'La connexion en deux étapes est activée.';
            case 'two_factor_off':
                security_require_password($db, $id, module_input($input, 'password') ?? '');
                two_factor_disable($db, $id);
                module_audit($db, $id, null, 'account.two_factor_disabled', 'user', $id);
                return 'La connexion en deux étapes est désactivée.';
            case 'close':
                return security_close_sessions($db, $id, max(1, (int)(module_input($input, 'session') ?? 0))) > 0 ? 'L’appareil est déconnecté.' : 'Cet appareil était déjà déconnecté.';
            case 'close_others':
                return security_close_sessions($db, $id, null) . ' autre(s) appareil(s) déconnecté(s).';
        }
        throw new ModuleException('Cette action n’est pas disponible.');
    }

    public function help()
    {
        module_require_user();
        $area = auth_user_has_role('synkra_admin') ? 'admin' : 'auto';
        return $this->page('account.help', 'Aide', ['area' => $area, 'icon' => 'message', 'subtitle' => 'Les réponses aux questions les plus fréquentes.'],
            ['topics' => module_user_is_pro() ? ['pro' => HELP_TOPICS['pro']] + HELP_TOPICS : HELP_TOPICS]);
    }
}
