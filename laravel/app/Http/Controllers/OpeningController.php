<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;
use PDO;
use ProfessionalManagementException;

/** Module 47 — Horaires d'ouverture et portions par jour des plats. */
class OpeningController extends Controller
{
    public function manage()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $food = $business && in_array(module_business_type_key($db, $business['id']), ['moroccan_kitchen', 'wedding_caterer', 'pastry_orders'], true);
        if ($business && request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                if (module_input(request()->post(), 'action') === 'stock' && $food) {
                    $errors = [];
                    $save = $db->prepare('UPDATE food_dishes SET daily_stock=? WHERE id=? AND business_id=?');
                    module_transaction($db, static function () use ($business, $save, &$errors): void {
                        foreach ((array)request()->post('stock') as $id => $value) {
                            $stock = module_int(['v' => $value], 'v', 'Portions par jour', 0, 5000, false, $errors);
                            if ($errors !== []) throw new ModuleException($errors[0]);
                            $save->execute([$stock, (int)$id, $business['id']]);
                        }
                    });
                    module_flash('notice', 'Portions par jour enregistrées.');
                } else {
                    module_transaction($db, static fn($db) => professional_save_business_hours($db, (int)$user['id'], $business['public_id'], request()->post()));
                    module_flash('notice', 'Horaires enregistrés.');
                }
            } catch (ModuleException | ProfessionalManagementException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('opening.manage') . '?business=' . $business['public_id']);
        }
        $hours = $business ? shop_hours($db, $business['id']) : [];
        $dishes = [];
        if ($food) {
            $query = $db->prepare('SELECT id, name, daily_stock FROM food_dishes WHERE business_id=? AND is_available=1 ORDER BY category, name');
            $query->execute([$business['id']]);
            $dishes = $query->fetchAll(PDO::FETCH_ASSOC);
        }
        $sold = $dishes === [] ? [] : food_sold_on($db, $business['id'], (new \DateTimeImmutable('now', new \DateTimeZone('Africa/Casablanca')))->format('Y-m-d'), 'Africa/Casablanca');
        return $this->page('opening.manage', $food ? 'Horaires et stock' : 'Horaires', ['business' => $business, 'businesses' => $businesses, 'icon' => 'clock',
            'subtitle' => 'Vos clients voient sur votre page si vous êtes ouvert.'], compact('business', 'dishes', 'hours', 'sold'));
    }
}
