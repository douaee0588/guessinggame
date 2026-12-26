<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;

/** Module 46 — Points de fidélité. */
class LoyaltyController extends Controller
{
    /** Points et cadeaux du client. */
    public function mine()
    {
        $user = module_require_user();
        $db = auth_db();
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $code = module_transaction($db, static fn($db) => loyalty_claim($db, (int)$user['id'], module_input(request()->post(), 'shop') ?? ''));
                module_flash('notice', "Votre cadeau est prêt : écrivez le code {$code} dans votre prochaine commande.");
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('loyalty.mine'));
        }
        $programs = loyalty_for_client($db, (int)$user['id']);
        $rewards = loyalty_rewards_of($db, (int)$user['id']);
        return $this->page('loyalty.mine', 'Mes points', ['area' => 'client', 'icon' => 'sparkle', 'subtitle' => 'Chaque commande terminée rapporte des points, à échanger contre une remise.'], compact('programs', 'rewards'));
    }

    /** Programme de l'entreprise. */
    public function manage()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $errors = [];
        $program = $business ? loyalty_program($db, $business['id']) : null;
        $values = $program ?? ['name' => 'Fidélité', 'points_per_currency_unit' => '1', 'points_for_reward' => '500', 'reward_value' => '50', 'reward_description' => '50 MAD de remise', 'is_active' => 1];
        if ($business && request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                loyalty_save($db, $business['id'], request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'loyalty.saved', 'loyalty_program', null, []);
                module_flash('notice', 'Programme de fidélité enregistré.');
                return module_redirect_after_post(route('loyalty.manage') . '?business=' . $business['public_id']);
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
                $values = array_merge($values, ['is_active' => 0], array_filter(request()->post(), 'is_string'));
            }
        }
        $members = $program ? loyalty_balances($db, $program) : [];
        return $this->page('loyalty.manage', 'Fidélité', ['business' => $business, 'businesses' => $businesses, 'icon' => 'sparkle',
            'subtitle' => 'Vos clients gagnent des points à chaque commande terminée.'], compact('business', 'errors', 'members', 'program', 'values'));
    }
}
