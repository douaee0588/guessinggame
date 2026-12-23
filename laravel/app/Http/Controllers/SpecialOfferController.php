<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;

class SpecialOfferController extends Controller
{
    /**
    * Module 44 — Offres spéciales (espace pro) : choisir quelques articles et leur donner une réduction
    * pour une occasion (Nouvel an, Ramadan, Aïd…).
    */
    public function manage()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $type = $business ? offer_type_for_business($db, $business['id']) : null;
        $errors = [];
        $today = offer_today();
        $values = ['occasion' => 'new_year', 'percent_off' => '15', 'starts_on' => $today, 'ends_on' => '2027-01-10'];

        if ($business && $type && request()->isMethod('POST')) {
            $action = module_choice(request()->post(), 'action', ['create', 'delete'], '');
            try {
                module_require_post_csrf();
                if ($action === 'create') {
                    $values = array_merge($values, array_filter(request()->post(), 'is_string'));
                    $id = offer_create($db, $business['id'], $type, request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'offer.created', 'special_offer', $id);
                    module_flash('notice', 'Offre créée : vos clients voient le prix réduit pendant les dates choisies.');
                } elseif ($action === 'delete') {
                    $id = filter_var(request()->post('offer_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) throw new ModuleException('Offre introuvable.', 404);
                    offer_delete($db, $business['id'], $id);
                    module_flash('notice', 'Offre retirée.');
                } else {
                    throw new ModuleException('Action inconnue.');
                }
                return module_redirect_after_post(route('offers.manage') . '?business=' . rawurlencode($business['public_id']));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        $id ??= null;
        return $this->page('offers.manage', 'Offres spéciales', ['business' => $business, 'businesses' => $businesses, 'icon' => 'sparkle',
            'subtitle' => 'Une réduction sur quelques articles choisis, pour le Nouvel an, le Ramadan ou l’Aïd.'], compact('business', 'db', 'errors', 'today', 'type', 'value'));
    }
}
