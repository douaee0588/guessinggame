<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use ModuleException;
use PDO;

class CarRentalController extends Controller
{
    /**
    * Module 37 — Location de voitures (client) : les agences, chacune avec ses marques.
    * Le client choisit une agence, puis une marque, puis la voiture (agency.php).
    */
    public function agencies()
    {
        $user = module_require_user('modules/37-car-rental/agencies.php');
        $db = auth_db();
        $city = mb_substr(trim(module_input(request()->query(), 'city') ?? ''), 0, 100);
        $kind = module_choice(request()->query(), 'kind', array_keys(CAR_KINDS), 'car');
        $kindTitle = ['car' => 'Location de voitures', 'moto' => 'Location de motos et scooters', 'quad' => 'Location de quads', 'kids' => 'Quads et motos pour enfants'][$kind];
        $age = module_choice(request()->query(), 'age', array_keys(CAR_AGES), '');
        $agencies = car_agencies($db, $city, $age, $kind);
        $url = static fn(array $q): string => route('cars.agencies') . (($query = http_build_query(array_filter($q, 'strlen'))) !== '' ? '?' . $query : '');

        return $this->page('cars.agencies', $kindTitle, ['area' => 'client', 'icon' => 'car', 'styles' => CAR_3D_STYLES,
            'subtitle' => 'Choisissez une agence, puis la marque et le véhicule qui vous conviennent.',
            'actions' => '<a class="module-button module-button-light" href="' . route('cars.search') . '">' . module_icon('calendar') . 'Chercher par dates</a>'], compact('age', 'agencies', 'city', 'kind', 'url'));
    }

    /**
    * Module 37 — Location de voitures (client) : une agence, ses marques, puis les voitures de la marque choisie.
    * Exemple : chez Atlas Cars, le client clique sur « Ford » et ne voit que les Ford de cette agence.
    */
    public function agency()
    {
        $user = module_require_user('modules/37-car-rental/agencies.php');
        $db = auth_db();
        $agencyId = module_input(request()->query(), 'agency') ?? '';
        $agency = car_public_agency($db, $agencyId);
        $vehicles = $agency ? car_agency_vehicles($db, (int)$agency['id']) : [];
        if (!$agency || $vehicles === []) {
            return synkra_render_status_page(404, 'Agence introuvable', 'Cette agence ne propose pas de véhicule pour le moment.',
                [['label' => 'Voir les agences', 'href' => route('cars.agencies')]]);
        }

        $count = static function (array $list, callable $key): array {
            $counts = [];
            foreach ($list as $item) $counts[$key($item)] = ($counts[$key($item)] ?? 0) + 1;
            return $counts;
        };
        // 1. Voitures, motos et scooters, quads  2. modèles récents ou anciens  3. marque
        $kinds = $count($vehicles, 'car_kind');
        // Chaque type de véhicule reste dans sa propre catégorie.
        $kind = module_choice(request()->query(), 'kind', array_keys(CAR_KINDS), 'car');
        if (!isset($kinds[$kind])) $kind = (string)array_key_first($kinds);
        $inKind = array_values(array_filter($vehicles, static fn(array $v): bool => car_kind($v) === $kind));
        $ages = $count($inKind, 'car_age');
        $age = module_choice(request()->query(), 'age', array_keys(CAR_AGES), '');
        if (!isset($ages[$age])) $age = '';
        $inAge = $age === '' ? $inKind : array_values(array_filter($inKind, static fn(array $v): bool => car_age($v) === $age));
        $brands = $count($inAge, static fn(array $v): string => (string)$v['brand']);
        ksort($brands, SORT_NATURAL | SORT_FLAG_CASE);
        $brand = (string)(module_input(request()->query(), 'brand') ?? '');
        if (!isset($brands[$brand])) $brand = '';
        $shown = $brand === '' ? $inAge : array_values(array_filter($inAge, static fn(array $v): bool => (string)$v['brand'] === $brand));

        $url = static fn(array $q): string => route('cars.agency') . '?' . http_build_query(array_filter(['agency' => $agency['public_id']] + $q, 'strlen'));
        $ageTabs = ['' => 'Tous les modèles (' . count($inKind) . ')'];
        foreach (CAR_AGES as $key => $label) if (isset($ages[$key])) $ageTabs[$key] = $label . ' (' . $ages[$key] . ')';
        $tabs = ['' => 'Toutes les marques (' . count($inAge) . ')'];
        foreach ($brands as $name => $n) $tabs[$name] = $name . ' (' . $n . ')';
        $noun = ['car' => 'voiture(s)', 'moto' => 'moto(s) et scooter(s)', 'quad' => 'quad(s)', 'kids' => 'véhicule(s) pour enfants'][$kind] ?? 'véhicule(s)';

        return $this->page('cars.agency', $brand === '' ? (string)$agency['display_name'] : $brand . ' ' . t('chez') . ' ' . $agency['display_name'], [
            'shop' => (string)$agency['public_id'],
            'area' => 'client', 'icon' => 'car', 'styles' => CAR_3D_STYLES, 'scripts' => CAR_3D_SCRIPTS,
            'eyebrow' => 'Agence de location' . ($agency['city'] ? ' · ' . $agency['city'] : ''),
            'subtitle' => count($inAge) . ' ' . $noun . ($age === 'classic' ? ' de collection' : '') . ' de ' . count($brands) . ' marque(s). Choisissez une marque pour voir ses modèles.',
            'back' => ['Toutes les agences', route('cars.agencies') . '?kind=' . $kind],
        ], compact('age', 'ageTabs', 'agency', 'brand', 'key', 'kind', 'noun', 'shown', 'tabs', 'url'));
    }

    /**
    * Module 37 — Location de voitures (client) : détail du prix et demande de réservation.
    */
    public function book()
    {
        $user = module_require_user('modules/37-car-rental/search.php');
        $db = auth_db();
        $vehiclePublicId = module_input(request()->query(), 'vehicle') ?? module_input(request()->post(), 'vehicle') ?? '';
        $vehicle = car_public_vehicle($db, $vehiclePublicId);
        if (!$vehicle) {
            return synkra_render_status_page(404, 'Voiture introuvable', 'Cette voiture n’est plus proposée à la location.',
                [['label' => 'Chercher une autre voiture', 'href' => route('cars.search')]]);
        }
        $settings = car_settings($db, (int)$vehicle['business_id']);
        $tz = (string)$vehicle['time_zone'];
        $errors = [];
        $values = [
            'pickup_at' => module_input(request()->query(), 'pickup_at') ?? '',
            'return_at' => module_input(request()->query(), 'return_at') ?? '',
            'driver_name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
            'contact_phone' => (string)($user['phone'] ?? ''),
            'pickup_place' => 'agency',
        ];
        $chosenExtras = [];

        if (request()->isMethod('POST')) {
            $values = array_merge($values, array_filter(request()->post(), 'is_string'));
            $chosenExtras = array_values(array_filter((array)(request()->post('extras') ?? []), 'is_string'));
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('car-book', (string)$user['id'], 10, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
                $publicId = car_book($db, (int)$user['id'], $vehiclePublicId, request()->post());
                module_audit($db, (int)$user['id'], (int)$vehicle['business_id'], 'car.booking_requested', 'car_rental_booking', null, ['booking' => $publicId]);
                module_flash('notice', 'Demande envoyée à ' . $vehicle['display_name'] . ' ! Vous serez prévenu dès que l’agence aura répondu.');
                return module_redirect_after_post(route('cars.mine'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }

        // Aperçu du prix (le serveur recalcule tout au moment de l'envoi)
        $periodErrors = [];
        [$pickupUtc, $returnUtc, $days] = car_read_period($values, $tz, $periodErrors);
        $quote = car_quote($vehicle, $settings, max(1, $days), $chosenExtras, (string)$values['pickup_place']);
        $extras = car_available_extras($settings);
        $places = car_available_places($settings);
        $currency = (string)$vehicle['currency'];
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        return $this->page('cars.book', car_label($vehicle), ['area' => 'client', 'icon' => 'car', 'eyebrow' => $vehicle['display_name'],
            'styles' => CAR_3D_STYLES, 'scripts' => CAR_3D_SCRIPTS,
            'subtitle' => (CAR_CATEGORIES[$vehicle['category']] ?? '') . ' · ' . (int)$vehicle['seats'] . ' places · ' . CAR_TRANSMISSIONS[$vehicle['transmission']] . ' · ' . CAR_FUELS[$vehicle['fuel']],
            'back' => ['Retour à la recherche', route('cars.search') . '?' . http_build_query(['pickup_at' => $value('pickup_at'), 'return_at' => $value('return_at')])]], compact('chosenExtras', 'currency', 'days', 'errors', 'extras', 'places', 'quote', 'value', 'vehicle'));
    }

    /**
    * Module 37 — Location de voitures (agence) : flotte, options et frais.
    */
    public function fleet()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $errors = [];
        $values = ['catalog_key' => 'dacia-logan', 'category' => 'sedan', 'transmission' => 'manual', 'fuel' => 'diesel', 'seats' => '5', 'has_air_conditioning' => '1',
            'min_driver_age' => '21', 'min_license_years' => '2'];

        $editId = module_input(request()->post(), 'edit_id') ?? module_input(request()->query(), 'edit');
        $editRow = $business ? module_edit_row($db, 'car_rental_vehicles', $business['id'], $editId) : null;
        if ($editRow) $values = array_map('strval', $editRow);

        if ($business && request()->isMethod('POST')) {
            $action = module_choice(request()->post(), 'action', ['add_vehicle', 'set_status', 'set_look', 'settings'], '');
            $back = route('cars.fleet') . '?business=' . rawurlencode($business['public_id']);
            try {
                module_require_post_csrf();
                if ($action === 'add_vehicle') {
                    $values = array_filter(request()->post(), 'is_string') + ($editRow ? [] : $values);
                    $id = module_transaction($db, static fn(PDO $db) => car_add_vehicle($db, $business['id'], request()->post(), $editRow ? (int)$editRow['id'] : null));
                    module_audit($db, (int)$user['id'], $business['id'], 'car.vehicle_added', 'car_rental_vehicle', $id);
                    module_save_photo($db, $business, 'car', $id);
                    module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Voiture ajoutée à votre flotte.');
                } elseif ($action === 'set_status') {
                    $id = module_post_id('vehicle_id') ?? throw new ModuleException('Voiture introuvable.', 404);
                    $status = module_choice(request()->post(), 'status', array_keys(CAR_VEHICLE_STATUS), '');
                    car_set_vehicle_status($db, $business['id'], $id, $status);
                    module_audit($db, (int)$user['id'], $business['id'], 'car.vehicle_' . $status, 'car_rental_vehicle', $id);
                    module_flash('notice', $status === 'available' ? 'La voiture est de nouveau proposée aux clients.' : 'Voiture mise de côté : elle n’apparaît plus dans les recherches.');
                } elseif ($action === 'set_look') {
                    $id = module_post_id('vehicle_id') ?? throw new ModuleException('Voiture introuvable.', 404);
                    car_set_vehicle_look($db, $business['id'], $id, request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'car.vehicle_look', 'car_rental_vehicle', $id);
                    module_flash('notice', 'Modèle et teinte enregistrés : les clients voient maintenant la voiture dans cette couleur.');
                } elseif ($action === 'settings') {
                    car_save_settings($db, $business['id'], request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'car.settings_saved', 'business', $business['id']);
                    module_flash('notice', 'Options et frais enregistrés.');
                } else {
                    throw new ModuleException('Action inconnue.');
                }
                return module_redirect_after_post($back);
            } catch (ModuleException $e) {
                if ($action !== 'add_vehicle') { module_flash('error', $e->getMessage()); return module_redirect_after_post($back); }
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        return $this->page('cars.fleet', 'Ma flotte', ['business' => $business, 'businesses' => $businesses, 'icon' => 'car',
            'styles' => CAR_3D_STYLES, 'scripts' => CAR_3D_SCRIPTS,
            'subtitle' => 'Vos voitures, leurs prix et les options proposées aux clients.',
            'actions' => $business ? '<a class="module-button" href="#add">' . module_icon('plus') . 'Ajouter une voiture</a>' : ''], compact('business', 'db', 'editRow', 'errors', 'value', 'values'));
    }

    /**
    * Module 37 — Location de voitures (client) : mes locations.
    */
    public function mine()
    {
        $user = module_require_user('modules/37-car-rental/mine.php');
        $db = auth_db();

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $bookingId = module_input(request()->post(), 'booking') ?? '';
                if (!module_is_uuid($bookingId)) throw new ModuleException('Location introuvable.', 404);
                car_client_cancel($db, (int)$user['id'], $bookingId);
                module_audit($db, (int)$user['id'], null, 'car.booking_cancelled', 'car_rental_booking', null, ['booking' => $bookingId]);
                module_flash('notice', 'Location annulée.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('cars.mine'));
        }

        $bookings = car_client_bookings($db, (int)$user['id']);
        $limit = gmdate('Y-m-d H:i:s', time() + 86400);

        return $this->page('cars.mine', 'Mes locations', ['area' => 'client', 'icon' => 'key', 'styles' => CAR_3D_STYLES, 'subtitle' => count($bookings) . ' location(s)',
            'actions' => '<a class="module-button" href="' . route('cars.search') . '">' . module_icon('car') . 'Louer une voiture</a>'], compact('bookings', 'limit'));
    }

    /**
    * Module 37 — Location de voitures (agence) : demandes, départs et retours.
    */
    public function rentals()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'staff']);
        $filter = module_choice(request()->query(), 'show', array_keys(CAR_AGENCY_FILTERS), 'todo');

        if ($business && request()->isMethod('POST')) {
            $back = route('cars.rentals') . '?' . http_build_query(['business' => $business['public_id'], 'show' => module_choice(request()->post(), 'show', array_keys(CAR_AGENCY_FILTERS), 'todo')]);
            try {
                module_require_post_csrf();
                $action = module_choice(request()->post(), 'action', ['confirm', 'refuse', 'pickup', 'return'], '');
                $id = module_post_id('booking_id') ?? throw new ModuleException('Location introuvable.', 404);
                $message = car_agency_update($db, $business['id'], $id, $action, request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'car.booking_' . $action, 'car_rental_booking', $id);
                module_flash('notice', $message);
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post($back);
        }

        return $this->page('cars.rentals', 'Locations', ['business' => $business, 'businesses' => $businesses, 'icon' => 'key',
            'subtitle' => 'Confirmez les demandes, remettez les clés et enregistrez les retours.'], compact('business', 'db', 'filter'));
    }

    /**
    * Module 37 — Location de voitures (client) : chercher une voiture libre entre deux dates.
    */
    public function search()
    {
        $user = module_require_user('modules/37-car-rental/search.php');
        $db = auth_db();

        // Les dates de recherche sont saisies à l'heure du Maroc ; chaque agence recalcule
        // ensuite avec son propre fuseau au moment de la réservation.

        $tz = new DateTimeZone(CAR_SEARCH_TZ);
        $defaultPickup = (new DateTimeImmutable('tomorrow 10:00', $tz))->format('Y-m-d\TH:i');
        $defaultReturn = (new DateTimeImmutable('tomorrow 10:00', $tz))->modify('+3 days')->format('Y-m-d\TH:i');

        $query = [
            'city' => mb_substr(trim(module_input(request()->query(), 'city') ?? ''), 0, 100),
            'category' => module_choice(request()->query(), 'category', array_keys(CAR_CATEGORIES), ''),
            'pickup_at' => module_input(request()->query(), 'pickup_at') ?? $defaultPickup,
            'return_at' => module_input(request()->query(), 'return_at') ?? $defaultReturn,
        ];
        $errors = [];
        [$pickupUtc, $returnUtc, $days] = car_read_period($query, CAR_SEARCH_TZ, $errors);
        if ($pickupUtc !== null && $pickupUtc < gmdate('Y-m-d H:i:s')) $errors[] = 'La date de prise est déjà passée.';
        $results = $errors === [] ? car_search($db, $query['city'], $query['category'], $pickupUtc, $returnUtc) : [];

        return $this->page('cars.search', 'Louer une voiture', ['area' => 'client', 'icon' => 'car', 'styles' => CAR_3D_STYLES, 'scripts' => CAR_3D_SCRIPTS,
            'subtitle' => 'Des agences de confiance, une voiture libre sur toutes vos dates, le prix exact avant de réserver.',
            'actions' => '<a class="module-button module-button-light" href="' . route('cars.agencies') . '">' . module_icon('building') . 'Voir par agence et par marque</a>'], compact('days', 'errors', 'pickupUtc', 'query', 'results', 'returnUtc'));
    }
}
