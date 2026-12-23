<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use ModuleException;

class PrivateChefController extends Controller
{
    /**
    * Module 39 — Chef à domicile (client).
    *   book.php               → les chefs disponibles
    *   book.php?chef=<uuid>   → profil, menus et réservation
    */
    public function book()
    {
        $user = module_require_user('modules/39-private-chef/book.php');
        $db = auth_db();
        $chefId = module_input(request()->query(), 'chef') ?? module_input(request()->post(), 'chef') ?? '';

        /* Liste des chefs ------------------------------------------------------- */
        if ($chefId === '') {
            $city = mb_substr(trim(module_input(request()->query(), 'city') ?? ''), 0, 100);
            $chefs = chef_directory($db, $city);
            return $this->page('chef.book-list', 'Un chef chez vous', ['area' => 'client', 'icon' => 'chef',
                'subtitle' => 'Pour un dîner, un anniversaire, un ftour ou un henné : le chef fait les courses, cuisine chez vous et vous laisse profiter.'], compact('chefs', 'city'));
        }

        /* Profil du chef et réservation -------------------------------------------- */
        $business = module_public_business($db, $chefId);
        if (!$business) {
            return synkra_render_status_page(404, 'Chef introuvable', 'Ce chef n’existe pas ou ne propose plus de prestations.', [['label' => 'Voir les chefs', 'href' => route('chef.book')]]);
        }
        $profile = chef_profile($db, $business['id']);
        $menus = chef_menus($db, $business['id'], true);
        $tz = (string)$business['time_zone'];
        $errors = [];
        $earliest = (new DateTimeImmutable('today 20:00', new DateTimeZone($tz)))->modify('+' . (int)$profile['min_notice_days'] . ' days');
        $values = ['event_at' => $earliest->format('Y-m-d\TH:i'), 'guests' => (string)max(2, (int)$profile['min_guests'], (int)($menus[0]['min_guests'] ?? 0)), 'occasion' => 'dinner',
            'city' => (string)$business['city'], 'menu' => (string)($menus[0]['public_id'] ?? '')];

        if (request()->isMethod('POST')) {
            $values = array_merge($values, array_filter(request()->post(), 'is_string'));
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('chef-book', (string)$user['id'], 10, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
                $bookingId = chef_book($db, (int)$user['id'], $business, request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'chef.booking_requested', 'chef_booking', null, ['booking' => $bookingId]);
                module_flash('notice', 'Demande envoyée ! ' . $business['display_name'] . ' vous répond rapidement.');
                return module_redirect_after_post(route('chef.mine'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $currency = (string)$profile['currency'];
        $open = (int)$profile['is_accepting'] === 1;
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        return $this->page('chef.book', $business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'icon' => 'chef', 'eyebrow' => 'Chef à domicile',
            'subtitle' => (string)($profile['headline'] ?: 'Un repas d’exception, cuisiné chez vous.'), 'back' => ['Tous les chefs', route('chef.book')]], compact('business', 'currency', 'db', 'earliest', 'errors', 'menus', 'open', 'profile', 'value'));
    }

    /**
    * Module 39 — Chef à domicile (chef) : demandes et prestations à venir.
    */
    public function bookings()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $filter = module_choice(request()->query(), 'show', array_keys(CHEF_FILTERS), 'todo');

        if ($business && request()->isMethod('POST')) {
            $show = module_choice(request()->post(), 'show', array_keys(CHEF_FILTERS), 'todo');
            try {
                module_require_post_csrf();
                $action = module_choice(request()->post(), 'action', ['confirm', 'refuse', 'complete'], '');
                $id = module_post_id('booking_id') ?? throw new ModuleException('Réservation introuvable.', 404);
                $message = chef_update_booking($db, $business['id'], $id, $action, request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'chef.booking_' . $action, 'chef_booking', $id);
                module_flash('notice', $message);
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('chef.bookings') . '?' . http_build_query(['business' => $business['public_id'], 'show' => $show]));
        }

        return $this->page('chef.bookings', 'Demandes', ['business' => $business, 'businesses' => $businesses, 'icon' => 'calendar',
            'subtitle' => 'Les repas que vos clients veulent vous confier.'], compact('business', 'db', 'filter'));
    }

    /**
    * Module 39 — Chef à domicile (chef) : profil, menus et jours de repos.
    */
    public function chef()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $errors = [];
        $values = ['cuisine' => 'moroccan', 'min_guests' => '2', 'includes_groceries' => '1'];

        $editId = module_input(request()->post(), 'edit_id') ?? module_input(request()->query(), 'edit');
        $editRow = $business ? module_edit_row($db, 'chef_menus', $business['id'], $editId) : null;
        $dishRow = $business ? module_edit_row($db, 'chef_dishes', $business['id'], module_input(request()->post(), 'dish_edit_id') ?? module_input(request()->query(), 'dish')) : null;
        if ($editRow) $values = array_map('strval', $editRow);

        if ($business && request()->isMethod('POST')) {
            $action = module_choice(request()->post(), 'action', ['profile', 'add_menu', 'toggle_menu', 'block', 'unblock', 'add_dish', 'toggle_dish'], '');
            $back = route('chef.chef') . '?business=' . rawurlencode($business['public_id']);
            try {
                module_require_post_csrf();
                if ($action === 'add_menu') {
                    $values = array_filter(request()->post(), 'is_string') + ($editRow ? [] : $values);
                    $id = chef_add_menu($db, $business['id'], request()->post(), $editRow ? (int)$editRow['id'] : null);
                    module_audit($db, (int)$user['id'], $business['id'], 'chef.menu_added', 'chef_menu', $id);
                    module_save_photo($db, $business, 'menu', $id);
                    module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Menu ajouté : il est visible par les clients.');
                    $back .= '#menus';
                } elseif ($action === 'toggle_menu') {
                    $id = module_post_id('menu_id') ?? throw new ModuleException('Menu introuvable.', 404);
                    $active = chef_toggle_menu($db, $business['id'], $id);
                    module_flash('notice', $active ? 'Menu de nouveau proposé.' : 'Menu masqué aux clients.');
                    $back .= '#menus';
                } elseif ($action === 'add_dish') {
                    $id = chef_add_dish($db, $business['id'], request()->post(), $dishRow ? (int)$dishRow['id'] : null);
                    module_save_photo($db, $business, 'chef_dish', $id);
                    module_flash('notice', $dishRow ? 'Plat modifié.' : 'Plat ajouté : il s’affiche avec sa photo et sa composition.');
                    $back .= '#plats';
                } elseif ($action === 'toggle_dish') {
                    chef_toggle_dish($db, $business['id'], module_post_id('dish_id') ?? throw new ModuleException('Plat introuvable.', 404));
                    module_flash('notice', 'Plat mis à jour.');
                    $back .= '#plats';
                } elseif ($action === 'profile') {
                    chef_save_profile($db, $business['id'], request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'chef.profile_saved', 'business', $business['id']);
                    module_flash('notice', 'Profil enregistré.');
                } elseif ($action === 'block') {
                    chef_block_day($db, $business['id'], request()->post());
                    module_flash('notice', 'Jour bloqué : personne ne pourra réserver ce jour-là.');
                    $back .= '#repos';
                } elseif ($action === 'unblock') {
                    chef_unblock_day($db, $business['id'], module_input(request()->post(), 'day') ?? '');
                    module_flash('notice', 'Jour de nouveau disponible.');
                    $back .= '#repos';
                } else {
                    throw new ModuleException('Action inconnue.');
                }
                return module_redirect_after_post($back);
            } catch (ModuleException $e) {
                if ($action !== 'add_menu') { module_flash('error', $e->getMessage()); return module_redirect_after_post($back); }
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        return $this->page('chef.chef', 'Mon activité de chef', ['business' => $business, 'businesses' => $businesses, 'icon' => 'chef',
            'subtitle' => 'Votre présentation, vos menus et vos disponibilités.',
            'actions' => $business ? '<a class="module-button" href="#nouveau-menu">' . module_icon('plus') . 'Nouveau menu</a>' : ''], compact('business', 'db', 'dishRow', 'editRow', 'errors', 'value'));
    }

    /**
    * Module 39 — Chef à domicile (client) : mes réservations.
    */
    public function mine()
    {
        $user = module_require_user('modules/39-private-chef/mine.php');
        $db = auth_db();

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $bookingId = module_input(request()->post(), 'booking') ?? '';
                if (!module_is_uuid($bookingId)) throw new ModuleException('Réservation introuvable.', 404);
                chef_client_cancel($db, (int)$user['id'], $bookingId);
                module_audit($db, (int)$user['id'], null, 'chef.booking_cancelled', 'chef_booking', null, ['booking' => $bookingId]);
                module_flash('notice', 'Réservation annulée.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('chef.mine'));
        }

        $bookings = chef_client_bookings($db, (int)$user['id']);
        $cancelLimit = gmdate('Y-m-d H:i:s', time() + 48 * 3600);

        return $this->page('chef.mine', 'Mes chefs', ['area' => 'client', 'icon' => 'chef', 'subtitle' => count($bookings) . ' réservation(s)',
            'actions' => '<a class="module-button" href="' . route('chef.book') . '">' . module_icon('chef') . 'Réserver un chef</a>'], compact('bookings', 'cancelLimit'));
    }
}
