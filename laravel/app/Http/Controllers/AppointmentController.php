<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use ModuleException;

class AppointmentController extends Controller
{
    /**
    * Module 42 — Rendez-vous (professionnel) : agenda du jour et demandes à confirmer.
    */
    public function agenda()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'staff']);
        $tz = $business ? module_business_time_zone($db, $business['id']) : 'Africa/Casablanca';
        $today = (new DateTimeImmutable('today', new DateTimeZone($tz)));
        $day = (string)(module_input(request()->query(), 'day') ?? $today->format('Y-m-d'));
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $day) !== 1 || !DateTimeImmutable::createFromFormat('!Y-m-d', $day)) $day = $today->format('Y-m-d');

        if ($business && request()->isMethod('POST')) {
            $backDay = (string)(module_input(request()->post(), 'day') ?? $day);
            try {
                module_require_post_csrf();
                $action = module_choice(request()->post(), 'action', ['confirm', 'refuse', 'complete', 'no_show'], '');
                $id = module_post_id('appointment_id') ?? throw new ModuleException('Rendez-vous introuvable.', 404);
                module_flash('notice', appt_update($db, $business['id'], $id, $action, request()->post()));
                module_audit($db, (int)$user['id'], $business['id'], 'appointment.' . $action, 'appointment', $id);
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('appointments.agenda') . '?' . http_build_query(['business' => $business['public_id'], 'day' => preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $backDay) ? $backDay : $day]));
        }

        $vocab = appt_vocab($business ? module_business_type_key($db, $business['id']) : '');
        return $this->page('appointments.agenda', 'Agenda', ['business' => $business, 'businesses' => $businesses, 'icon' => 'calendar',
            'subtitle' => 'Les rendez-vous de la journée, et les demandes qui attendent votre réponse.'], compact('business', 'day', 'db', 'today', 'tz', 'vocab'));
    }

    /**
    * Module 42 — Rendez-vous (client).
    *   browse.php                                         → hammams, studios photo, chauffeurs
    *   browse.php?place=<uuid>                            → prestations
    *   browse.php?place=<uuid>&service=<uuid>&date=…      → créneaux du jour
    *   browse.php?place=<uuid>&service=<uuid>&date=…&time=HH:MM → coordonnées et envoi
    */
    public function browse()
    {
        $user = module_require_user('modules/42-appointments/browse.php');
        $db = auth_db();
        $placeId = module_input(request()->query(), 'place') ?? module_input(request()->post(), 'place') ?? '';

        /* Établissements ---------------------------------------------------------- */
        if ($placeId === '') {
            $type = appt_category(module_input(request()->query(), 'type'));
            $category = APPT_CATEGORIES[$type];
            $city = mb_substr(trim(module_input(request()->query(), 'city') ?? ''), 0, 100);
            $places = appt_providers($db, $city, $type);
            module_nav_type($type);
            return $this->page('appointments.browse-list', $category['title'], ['area' => 'client', 'icon' => $category['icon'], 'subtitle' => $category['subtitle']], compact('category', 'city', 'places', 'type'));
        }

        /* Un établissement -------------------------------------------------------- */
        $business = module_public_business($db, $placeId);
        if (!$business) return synkra_render_status_page(404, 'Établissement introuvable', 'Cette page n’existe pas ou n’est plus en ligne.', [['label' => 'Tous les services', 'href' => route('services.index')]]);
        $tz = (string)$business['time_zone'];
        $typeKey = module_business_type_key($db, $business['id']);
        $vocab = appt_vocab($typeKey);
        module_nav_type($typeKey);
        $settings = appt_settings($db, $business['id']);
        $services = isset($settings['is_new']) ? [] : appt_services($db, $business['id'], true);
        $serviceKey = strtolower((string)(module_input(request()->query(), 'service') ?? module_input(request()->post(), 'service') ?? ''));
        $service = null;
        foreach ($services as $s) if ($s['public_id'] === $serviceKey) $service = $s;
        $days = appt_bookable_days($settings, $tz);
        $date = (string)(module_input(request()->query(), 'date') ?? module_input(request()->post(), 'date') ?? ($days[0] ?? ''));
        $time = (string)(module_input(request()->query(), 'time') ?? module_input(request()->post(), 'time') ?? '');
        $values = ['people' => '1'];
        $errors = [];

        if ($service && request()->isMethod('POST')) {
            $values = array_merge($values, array_filter(request()->post(), 'is_string'));
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('appointment-book', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
                [$appointmentId, $status] = appt_book($db, (int)$user['id'], $business, request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'appointment.requested', 'appointment', null, ['appointment' => $appointmentId]);
                module_flash('notice', $status === 'confirmed' ? 'Rendez-vous confirmé chez ' . $business['display_name'] . ' !' : 'Demande envoyée : ' . $business['display_name'] . ' vous confirme rapidement.');
                return module_redirect_after_post(route('appointments.mine'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $slots = $service ? appt_slots($db, $settings, $tz, $service, $date) : [];
        $chosen = null;
        foreach ($slots as $slot) if ($slot['time'] === $time && $slot['free']) $chosen = $slot;
        $value = static fn(string $key): string => (string)($values[$key] ?? '');
        $link = static fn(array $extra): string => route('appointments.browse') . '?' . http_build_query(['place' => $business['public_id']] + $extra);

        return $this->page('appointments.browse', $business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'icon' => $vocab['icon'], 'eyebrow' => module_business_type_name($db, $business['id']) . ' · ' . $business['city'],
            'subtitle' => !$service ? 'Choisissez votre prestation.' : ($chosen ? 'Dernière étape : vos coordonnées.' : 'Choisissez le jour puis l’heure.'),
            'back' => $service ? ['Toutes les prestations', $link([])] : [APPT_CATEGORIES[appt_category($typeKey)]['title'], route('appointments.browse') . '?type=' . appt_category($typeKey)]], compact('business', 'chosen', 'date', 'days', 'errors', 'link', 'service', 'services', 'settings', 'slots', 'time',
            'typeKey', 'tz', 'value', 'vocab'));
    }

    /**
    * Module 42 — Rendez-vous (client) : mes rendez-vous.
    */
    public function mine()
    {
        $user = module_require_user('modules/42-appointments/mine.php');
        $db = auth_db();

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $id = module_input(request()->post(), 'appointment') ?? '';
                if (!module_is_uuid($id)) throw new ModuleException('Rendez-vous introuvable.', 404);
                appt_client_cancel($db, (int)$user['id'], $id);
                module_audit($db, (int)$user['id'], null, 'appointment.cancelled', 'appointment', null, ['appointment' => $id]);
                module_flash('notice', 'Rendez-vous annulé.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('appointments.mine'));
        }

        $list = appt_client_list($db, (int)$user['id']);
        $limit = gmdate('Y-m-d H:i:s', time() + APPT_CANCEL_HOURS * 3600);

        return $this->page('appointments.mine', 'Mes rendez-vous', ['area' => 'client', 'icon' => 'clock', 'subtitle' => count($list) . ' rendez-vous',
            'actions' => '<a class="module-button" href="' . route('appointments.browse') . '">' . module_icon('plus') . 'Prendre rendez-vous</a>'], compact('limit', 'list'));
    }

    /**
    * Module 42 — Rendez-vous (professionnel) : prestations, horaires et capacité.
    */
    public function services()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $errors = [];
        $typeKey = $business ? module_business_type_key($db, $business['id']) : '';
        $vocab = appt_vocab($typeKey);
        $driver = $typeKey === 'driver_service';
        $values = ['duration_minutes' => $driver ? '60' : '60', 'needs_address' => $driver ? '1' : ''];

        $editId = module_input(request()->post(), 'edit_id') ?? module_input(request()->query(), 'edit');
        $editRow = $business ? module_edit_row($db, 'appointment_services', $business['id'], $editId) : null;
        if ($editRow) $values = array_map('strval', $editRow);

        if ($business && request()->isMethod('POST')) {
            $action = module_choice(request()->post(), 'action', ['settings', 'add', 'toggle'], '');
            $back = route('appointments.services') . '?business=' . rawurlencode($business['public_id']);
            try {
                module_require_post_csrf();
                if ($action === 'settings') {
                    appt_save_settings($db, $business['id'], request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'appointment.settings_saved', 'business', $business['id']);
                    module_flash('notice', 'Horaires enregistrés.');
                } elseif ($action === 'add') {
                    $values = array_filter(request()->post(), 'is_string') + ($editRow ? [] : $values);
                    $id = appt_add_service($db, $business['id'], request()->post(), $editRow ? (int)$editRow['id'] : null);
                    module_audit($db, (int)$user['id'], $business['id'], 'appointment.service_added', 'appointment_service', $id);
                    module_save_photo($db, $business, 'service', $id);
                    module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Prestation ajoutée : elle est réservable en ligne.');
                } else {
                    $id = module_post_id('service_id') ?? throw new ModuleException('Prestation introuvable.', 404);
                    module_flash('notice', appt_toggle_service($db, $business['id'], $id));
                    module_audit($db, (int)$user['id'], $business['id'], 'appointment.service_toggled', 'appointment_service', $id);
                }
                return module_redirect_after_post($back);
            } catch (ModuleException $e) {
                if ($action === 'toggle') { module_flash('error', $e->getMessage()); return module_redirect_after_post($back); }
                $errors[$action] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        return $this->page('appointments.services', 'Prestations et horaires', ['business' => $business, 'businesses' => $businesses, 'icon' => $vocab['icon'],
            'subtitle' => 'Ce que vous proposez, combien de temps ça dure, et quand on peut réserver.',
            'actions' => $business ? '<a class="module-button" href="#ajouter">' . module_icon('plus') . 'Nouvelle prestation</a>' : ''], compact('business', 'db', 'driver', 'editRow', 'errors', 'typeKey', 'value', 'vocab'));
    }
}
