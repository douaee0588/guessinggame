<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use ModuleException;

class ItemRentalController extends Controller
{
    /**
    * Module 40 — Location d'articles (client).
    *   browse.php?type=outfit_rental           → boutiques de caftans et tenues (par défaut)
    *   browse.php?type=bike_scooter            → loueurs de vélos et scooters
    *   browse.php?shop=<uuid>&start_date&end_date → articles libres sur ces dates
    *   browse.php?shop=<uuid>&item=<uuid>…      → demande de location
    */
    public function browse()
    {
        $user = module_require_user('modules/40-item-rental/browse.php');
        $db = auth_db();
        $shopId = module_input(request()->query(), 'shop') ?? module_input(request()->post(), 'shop') ?? '';

        /* Boutiques ------------------------------------------------------------- */
        if ($shopId === '') {
            $type = rental_category(module_input(request()->query(), 'type'));
            $category = RENTAL_CATEGORIES[$type];
            $city = mb_substr(trim(module_input(request()->query(), 'city') ?? ''), 0, 100);
            $shops = rental_shops($db, $city, $type);
            module_nav_type($type);
            return $this->page('items.browse-list', $category['title'], ['area' => 'client', 'icon' => $category['icon'], 'subtitle' => $category['subtitle']], compact('category', 'city', 'shops', 'type'));
        }

        /* Une boutique ------------------------------------------------------------ */
        $business = module_public_business($db, $shopId);
        if (!$business) return synkra_render_status_page(404, 'Boutique introuvable', 'Cette boutique n’existe pas ou n’est plus en ligne.', [['label' => 'Tous les services', 'href' => route('services.index')]]);
        $shopType = module_business_type_key($db, $business['id']);
        $outfit = rental_is_outfit_shop($shopType);
        module_nav_type($shopType);
        $tz = (string)$business['time_zone'];
        $tomorrow = (new DateTimeImmutable('tomorrow', new DateTimeZone($tz)));
        $values = [
            'start_date' => module_input(request()->query(), 'start_date') ?? $tomorrow->format('Y-m-d'),
            'end_date' => module_input(request()->query(), 'end_date') ?? $tomorrow->modify($outfit ? '+1 day' : '+2 days')->format('Y-m-d'),
            'quantity' => '1', 'item' => module_input(request()->query(), 'item') ?? '',
        ];
        $errors = [];
        if (request()->isMethod('POST')) {
            $values = array_merge($values, array_filter(request()->post(), 'is_string'));
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('rental-book', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
                $bookingId = rental_book($db, (int)$user['id'], $business, request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'rental.booking_requested', 'rental_item_booking', null, ['booking' => $bookingId]);
                module_flash('notice', 'Demande envoyée à ' . $business['display_name'] . ' !');
                return module_redirect_after_post(route('items.mine'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $periodErrors = [];
        [$start, $end, $days] = rental_read_period($values, $tz, $periodErrors);
        $items = rental_catalog($db, $business['id'], $start, $end);
        $chosen = null;
        foreach ($items as $item) if ($item['public_id'] === strtolower((string)$values['item'])) $chosen = $item;
        $value = static fn(string $key): string => (string)($values[$key] ?? '');
        $query = ['shop' => $business['public_id'], 'start_date' => $value('start_date'), 'end_date' => $value('end_date')];
        $shopInfo = rental_shop_info($db, $business['id']);
        $infoTitles = $outfit
            ? ['included' => 'Compris dans la location', 'services' => 'Essayage, retouches et services', 'routes' => 'Bon à savoir']
            : ['included' => 'Inclus avec chaque location', 'services' => 'Services en plus', 'routes' => 'Circuits conseillés'];
        $infoIcons = ['included' => 'check', 'services' => 'sparkle', 'routes' => $outfit ? 'heart' : 'compass'];
        $itemSpecs = static function (array $item) use ($outfit): string {
            $li = '';
            if (!empty($item['fabric'])) $li .= '<li>' . module_icon('sparkle') . module_h((string)$item['fabric']) . '</li>';
            if (!empty($item['range_km'])) $li .= '<li>' . module_icon('bolt') . 'Autonomie ' . (int)$item['range_km'] . ' km</li>';
            if ((int)$item['needs_license'] === 1) $li .= '<li>' . module_icon('key') . 'Permis demandé</li>';
            if (!empty($item['hourly_price'])) $li .= '<li>' . module_icon('clock') . 'À l’heure : ' . module_h(module_format_money((string)$item['hourly_price'], (string)$item['currency'])) . ' (sur place)</li>';
            if (!empty($item['weekly_price'])) $li .= '<li>' . module_icon('calendar') . 'La semaine : ' . module_h(module_format_money((string)$item['weekly_price'], (string)$item['currency'])) . '</li>';
            if ((float)$item['deposit'] > 0) $li .= '<li>' . module_icon('tag') . 'Caution ' . module_h(module_format_money((string)$item['deposit'], (string)$item['currency'])) . '</li>';
            return $li === '' ? '' : '<ul class="module-specs module-rental-specs">' . $li . '</ul>';
        };

        return $this->page('items.browse', $business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'styles' => $outfit ? [] : ['css/vue-agrandie.css?v=sombre1'], 'scripts' => $outfit ? [] : ['js/car-zoom.js?v=langues1'], 'icon' => $outfit ? 'dress' : 'bike', 'eyebrow' => module_business_type_name($db, $business['id']) . ' · ' . $business['city'],
            'subtitle' => $outfit ? 'Choisissez vos dates : retrait la veille ou le jour même, retour le lendemain de la fête.' : 'Choisissez vos dates : le prix se compte par jour, retrait et retour compris.',
            'back' => $chosen ? ['Tous les articles', route('items.browse') . '?' . http_build_query($query)] : [RENTAL_CATEGORIES[rental_category($shopType)]['title'], route('items.browse') . '?type=' . rental_category($shopType)]], compact('business', 'chosen', 'days', 'errors', 'infoIcons', 'infoTitles', 'itemSpecs', 'items', 'outfit',
            'periodErrors', 'query', 'shopInfo', 'start', 'value'));
    }

    /**
    * Module 40 — Location d'articles (boutique) : articles, tailles et stock.
    */
    public function items()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $errors = [];
        $outfit = $business ? rental_is_outfit_shop(module_business_type_key($db, $business['id'])) : true;
        $values = ['kind' => $outfit ? 'caftan' : 'bike', 'stock' => '1', 'min_days' => '1'];

        $editId = module_input(request()->post(), 'edit_id') ?? module_input(request()->query(), 'edit');
        $editRow = $business ? module_edit_row($db, 'rental_items', $business['id'], $editId) : null;
        if ($editRow) $values = array_map('strval', $editRow);

        if ($business && request()->isMethod('POST')) {
            $action = module_choice(request()->post(), 'action', ['add', 'stock', 'toggle', 'info'], '');
            $back = route('items.items') . '?business=' . rawurlencode($business['public_id']);
            try {
                module_require_post_csrf();
                if ($action === 'info') {
                    rental_save_shop_info($db, $business['id'], request()->post());
                    module_flash('notice', 'Informations de la boutique enregistrées.');
                } elseif ($action === 'add') {
                    $values = array_filter(request()->post(), 'is_string') + ($editRow ? [] : $values);
                    $id = rental_add_item($db, $business['id'], request()->post(), $editRow ? (int)$editRow['id'] : null);
                    module_audit($db, (int)$user['id'], $business['id'], 'rental.item_added', 'rental_item', $id);
                    module_save_photo($db, $business, 'item', $id);
                    module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Article ajouté : vos clients peuvent le réserver.');
                } else {
                    $id = module_post_id('item_id') ?? throw new ModuleException('Article introuvable.', 404);
                    module_flash('notice', rental_update_item($db, $business['id'], $id, $action, request()->post()));
                    module_audit($db, (int)$user['id'], $business['id'], 'rental.item_' . $action, 'rental_item', $id);
                }
                return module_redirect_after_post($back);
            } catch (ModuleException $e) {
                if ($action !== 'add') { module_flash('error', $e->getMessage()); return module_redirect_after_post($back); }
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');
        $kinds = array_filter(rental_kinds($outfit), static fn($k) => $outfit ? !in_array($k, ['bike', 'ebike', 'scooter'], true) : in_array($k, ['bike', 'ebike', 'scooter', 'accessory', 'other'], true), ARRAY_FILTER_USE_KEY);

        return $this->page('items.items', $outfit ? 'Ma collection' : 'Mes vélos et scooters', ['business' => $business, 'businesses' => $businesses, 'icon' => $outfit ? 'dress' : 'bike',
            'subtitle' => $outfit ? 'Caftans, takchitas et tenues à louer pour les grands jours.' : 'Votre parc, vos prix et le nombre d’exemplaires disponibles.',
            'actions' => $business ? '<a class="module-button" href="#ajouter">' . module_icon('plus') . 'Nouvel article</a>' : ''], compact('business', 'db', 'editRow', 'errors', 'kinds', 'outfit', 'value'));
    }

    /**
    * Module 40 — Location d'articles (client) : mes articles loués.
    */
    public function mine()
    {
        $user = module_require_user('modules/40-item-rental/mine.php');
        $db = auth_db();

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $bookingId = module_input(request()->post(), 'booking') ?? '';
                if (!module_is_uuid($bookingId)) throw new ModuleException('Location introuvable.', 404);
                rental_client_cancel($db, (int)$user['id'], $bookingId);
                module_audit($db, (int)$user['id'], null, 'rental.booking_cancelled', 'rental_item_booking', null, ['booking' => $bookingId]);
                module_flash('notice', 'Location annulée.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('items.mine'));
        }

        $bookings = rental_client_bookings($db, (int)$user['id']);
        $limit = (new DateTimeImmutable('today'))->modify('+2 days')->format('Y-m-d');

        return $this->page('items.mine', 'Mes articles loués', ['area' => 'client', 'icon' => 'key', 'subtitle' => count($bookings) . ' location(s)',
            'actions' => '<a class="module-button" href="' . route('items.browse') . '">' . module_icon('dress') . 'Louer</a>'], compact('bookings', 'limit'));
    }

    /**
    * Module 40 — Location d'articles (boutique) : demandes, retraits et retours.
    */
    public function rentals()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'staff']);
        $filter = module_choice(request()->query(), 'show', array_keys(RENTAL_FILTERS), 'todo');

        if ($business && request()->isMethod('POST')) {
            $show = module_choice(request()->post(), 'show', array_keys(RENTAL_FILTERS), 'todo');
            try {
                module_require_post_csrf();
                $action = module_choice(request()->post(), 'action', ['confirm', 'refuse', 'pickup', 'return'], '');
                $id = module_post_id('booking_id') ?? throw new ModuleException('Location introuvable.', 404);
                module_flash('notice', rental_shop_update($db, $business['id'], $id, $action, request()->post()));
                module_audit($db, (int)$user['id'], $business['id'], 'rental.booking_' . $action, 'rental_item_booking', $id);
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('items.rentals') . '?' . http_build_query(['business' => $business['public_id'], 'show' => $show]));
        }

        return $this->page('items.rentals', 'Locations', ['business' => $business, 'businesses' => $businesses, 'icon' => 'key',
            'subtitle' => 'Confirmez les demandes, remettez les articles et enregistrez les retours.'], compact('business', 'db', 'filter'));
    }
}
