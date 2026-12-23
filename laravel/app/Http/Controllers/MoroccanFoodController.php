<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use ModuleException;
use PDO;

class MoroccanFoodController extends Controller
{
    /**
    * Module 38 — Cuisine marocaine (cuisine) : carte, import des classiques et réglages.
    */
    public function menu()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $errors = [];
        $values = ['category' => 'tajine', 'serves' => '1', 'spice_level' => '0', 'min_notice_hours' => '0'];

        $editId = module_input(request()->post(), 'edit_id') ?? module_input(request()->query(), 'edit');
        $editRow = $business ? module_edit_row($db, 'food_dishes', $business['id'], $editId) : null;
        if ($editRow) $values = array_map('strval', $editRow);

        if ($business && request()->isMethod('POST')) {
            $action = module_choice(request()->post(), 'action', ['add_dish', 'import', 'toggle', 'price', 'composition', 'settings'], '');
            $back = route('food.menu') . '?business=' . rawurlencode($business['public_id']);
            try {
                module_require_post_csrf();
                if ($action === 'add_dish') {
                    $values = array_filter(request()->post(), 'is_string') + ($editRow ? [] : $values);
                    foreach (['allergens', 'health_flags'] as $set) $values[$set] = implode(',', array_filter((array)(request()->post($set) ?? []), 'is_string'));
                    $id = module_transaction($db, static fn(PDO $db) => food_add_dish($db, $business['id'], request()->post(), $editRow ? (int)$editRow['id'] : null));
                    module_save_photo($db, $business, 'dish', $id);
                    module_audit($db, (int)$user['id'], $business['id'], 'food.dish_added', 'food_dish', $id);
                    module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Plat ajouté à votre carte.');
                    $back .= '#carte';
                } elseif ($action === 'import') {
                    $count = module_transaction($db, static fn(PDO $db) => food_import_catalog($db, $business['id'], (array)(request()->post('slugs') ?? [])));
                    module_audit($db, (int)$user['id'], $business['id'], 'food.catalog_imported', 'business', $business['id'], ['count' => $count]);
                    module_flash('notice', $count . ' plat(s) ajouté(s). Ajustez les prix si besoin.');
                    $back .= '#carte';
                } elseif ($action === 'toggle' || $action === 'price') {
                    $id = module_post_id('dish_id') ?? throw new ModuleException('Plat introuvable.', 404);
                    $message = food_update_dish($db, $business['id'], $id, $action === 'price' ? ['price' => module_input(request()->post(), 'price') ?? ''] : []);
                    module_audit($db, (int)$user['id'], $business['id'], 'food.dish_' . $action, 'food_dish', $id);
                    module_flash('notice', $message);
                    $back .= '#carte';
                } elseif ($action === 'composition') {
                    $id = module_post_id('dish_id') ?? throw new ModuleException('Plat introuvable.', 404);
                    food_update_composition($db, $business['id'], $id, request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'food.dish_composition', 'food_dish', $id);
                    module_flash('notice', 'Composition enregistrée : les clients voient les allergènes et les conseils santé de ce plat.');
                    $back .= '#carte';
                } elseif ($action === 'settings') {
                    food_save_settings($db, $business['id'], request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'food.settings_saved', 'business', $business['id']);
                    module_flash('notice', 'Réglages enregistrés.');
                } else {
                    throw new ModuleException('Action inconnue.');
                }
                return module_redirect_after_post($back);
            } catch (ModuleException $e) {
                if ($action !== 'add_dish') { module_flash('error', $e->getMessage()); return module_redirect_after_post($back); }
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        $count ??= null;
        return $this->page('food.menu', 'Ma carte', ['business' => $business, 'businesses' => $businesses, 'icon' => 'tajine', 'styles' => ['css/food-health.css?v=chaouen4'],
            'subtitle' => 'Vos plats traditionnels, vos prix et la façon dont vos clients commandent.',
            'actions' => $business ? '<a class="module-button" href="#ajouter">' . module_icon('plus') . 'Nouveau plat</a>' : ''], compact('business', 'count', 'db', 'editRow', 'errors', 'value', 'values'));
    }

    /**
    * Module 38 — Cuisine marocaine (client) : mes commandes et leur avancement.
    */
    public function mine()
    {
        $user = module_require_user('modules/38-moroccan-food/mine.php');
        $db = auth_db();

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $orderId = module_input(request()->post(), 'order') ?? '';
                if (!module_is_uuid($orderId)) throw new ModuleException('Commande introuvable.', 404);
                food_client_cancel($db, (int)$user['id'], $orderId);
                module_audit($db, (int)$user['id'], null, 'food.order_cancelled', 'food_order', null, ['order' => $orderId]);
                module_flash('notice', 'Commande annulée.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('food.mine'));
        }

        $orders = food_client_orders($db, (int)$user['id']);

        return $this->page('food.mine', 'Mes repas', ['area' => 'client', 'icon' => 'cart', 'subtitle' => count($orders) . ' commande(s)',
            'actions' => '<a class="module-button" href="' . route('food.order') . '">' . module_icon('tajine') . 'Commander</a>'], compact('orders'));
    }

    /**
    * Module 38 — Cuisine marocaine (client).
    *   order.php                  → les cuisines et pâtisseries qui livrent ou préparent pour vous
    *   order.php?type=traiteur    → les traiteurs (mariages, fêtes, réceptions) ; ?type=patisserie : les pâtisseries
    *   order.php?kitchen=<uuid>   → la carte, le panier et la commande
    */
    public function order()
    {
        $user = module_require_user('modules/38-moroccan-food/order.php');
        $db = auth_db();
        $kitchenId = module_input(request()->query(), 'kitchen') ?? module_input(request()->post(), 'kitchen') ?? '';

        /* Liste des cuisines ------------------------------------------------------ */
        if ($kitchenId === '') {
            $city = mb_substr(trim(module_input(request()->query(), 'city') ?? ''), 0, 100);
            $list = module_choice(request()->query(), 'type', array_keys(FOOD_LISTS), '');
            [$listTypes, $listTitle, $listSubtitle, $listIcon] = FOOD_LISTS[$list];
            $kitchens = food_kitchens($db, $city, $listTypes);
            if ($list === 'traiteur') module_nav_type('traiteur');
            return $this->page('food.order-list', $listTitle, ['area' => 'client', 'icon' => $listIcon, 'subtitle' => $listSubtitle], compact('city', 'kitchens', 'list', 'listIcon'));
        }

        /* Carte d'une cuisine et commande ------------------------------------------ */
        $business = module_public_business($db, $kitchenId);
        if (!$business) {
            return synkra_render_status_page(404, 'Cuisine introuvable', 'Cette cuisine n’existe pas ou ne prend plus de commandes.',
                [['label' => 'Voir les cuisines', 'href' => route('food.order')]]);
        }
        $settings = food_settings($db, $business['id']);
        $modes = food_modes($settings);
        $errors = [];
        $values = ['fulfillment' => (string)array_key_first($modes), 'occasion' => FOOD_OCCASIONS[0]];
        $quantities = [];

        if (request()->isMethod('POST')) {
            $values = array_merge($values, array_filter(request()->post(), 'is_string'));
            $quantities = array_filter((array)(request()->post('qty') ?? []), 'is_string');
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('food-order', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de commandes en peu de temps. Réessayez dans un moment.', 429);
                $orderId = food_place_order($db, (int)$user['id'], $business, request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'food.order_placed', 'food_order', null, ['order' => $orderId]);
                module_flash('notice', 'Commande envoyée à ' . $business['display_name'] . ' ! Suivez sa préparation ici.');
                return module_redirect_after_post(route('food.mine'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if (!isset($values['requested_for'])) {
            $values['requested_for'] = (new DateTimeImmutable('now', new DateTimeZone($business['time_zone'])))
                ->modify('+' . ((int)$settings['prep_minutes'] + 30) . ' minutes')->format('Y-m-d\TH:i');
        }
        $menu = food_menu($db, $business['id'], true);
        $currency = (string)$settings['currency'];
        $open = (int)$settings['is_open'] === 1;
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        $isCaterer = food_list_of(module_business_type_key($db, (int)$business['id'])) === 'traiteur';
        if ($isCaterer) module_nav_type('traiteur');
        return $this->page('food.order', $business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'icon' => 'tajine',
            'styles' => ['css/food-health.css?v=chaouen4'], 'scripts' => ['js/food-health.js'], 'eyebrow' => module_business_type_name($db, $business['id']) . ' · ' . $business['city'],
            'subtitle' => $settings['delivery_area'] ? 'Livraison : ' . $settings['delivery_area'] : 'Commandez vos plats préférés, préparés le jour même.',
            'back' => $isCaterer ? ['Tous les traiteurs', route('food.order') . '?type=traiteur'] : ['Toutes les cuisines', route('food.order')]], compact('business', 'currency', 'errors', 'menu', 'modes', 'open', 'quantities', 'settings', 'value'));
    }

    /**
    * Module 38 — Cuisine marocaine (cuisine) : tableau de suivi des commandes.
    */
    public function orders()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'staff']);

        if ($business && request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $action = module_choice(request()->post(), 'action', ['accept', 'refuse', 'next'], '');
                $id = module_post_id('order_id') ?? throw new ModuleException('Commande introuvable.', 404);
                $message = food_kitchen_update($db, $business['id'], $id, $action, request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'food.order_' . $action, 'food_order', $id);
                module_flash('notice', $message);
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('food.orders') . '?business=' . rawurlencode($business['public_id']));
        }

        return $this->page('food.orders', 'Commandes', ['business' => $business, 'businesses' => $businesses, 'icon' => 'cart',
            'subtitle' => 'Acceptez les commandes et faites-les avancer jusqu’à la livraison.',
            'actions' => $business ? '<a class="module-button module-button-light" href="' . route('food.orders') . '?business=' . module_h($business['public_id']) . '">' . module_icon('clock') . 'Actualiser</a>' : ''], compact('business', 'db'));
    }
}
