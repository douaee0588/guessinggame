<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;

/** Réclamations d'une personne connectée. La réponse vient de l'administration (AdminController). */
class ComplaintController extends Controller
{
    public function index()
    {
        $user = module_require_user();
        $db = auth_db();
        admin_ensure_schema($db);
        $errors = [];
        $values = [];
        if (request()->isMethod('POST')) {
            $values = request()->post();
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('complaint-user', (string)$user['id'], 5, 60)) throw new ModuleException('Trop de réclamations envoyées. Réessayez dans une heure.', 429);
                complaint_create($db, (int)$user['id'], $values);
                module_flash('notice', 'Votre réclamation est envoyée. La réponse arrivera ici et dans vos notifications.');
                return module_redirect_after_post(route('complaints.index'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => is_string($values[$key] ?? null) ? $values[$key] : '';
        return $this->page('account.complaints', 'Réclamations', ['area' => 'auto', 'icon' => 'message', 'styles' => ['css/admin.css'], 'subtitle' => 'Un problème ? Écrivez à SYNKRA, nous vous répondons ici.'],
            ['errors' => $errors, 'value' => $value, 'businesses' => complaint_businesses($db, (int)$user['id']), 'mine' => complaint_mine($db, (int)$user['id'])]);
    }
}
