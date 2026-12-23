<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use ModuleException;

class ExperienceController extends Controller
{
    /**
    * Module 41 — Expériences (client).
    *   browse.php                                  → cours de cuisine et excursions
    *   browse.php?host=<uuid>                      → activités et prochaines séances
    *   browse.php?host=<uuid>&session=<uuid>       → réserver sa place
    */
    public function browse()
    {
        $user = module_require_user('modules/41-experiences/browse.php');
        $db = auth_db();
        $hostId = module_input(request()->query(), 'host') ?? module_input(request()->post(), 'host') ?? '';

        /* Organisateurs ----------------------------------------------------------- */
        if ($hostId === '') {
            $type = exp_category(module_input(request()->query(), 'type'));
            $category = EXP_CATEGORIES[$type];
            $city = mb_substr(trim(module_input(request()->query(), 'city') ?? ''), 0, 100);
            $hosts = exp_providers($db, $city, $type);
            module_nav_type($type);
            return $this->page('experiences.browse-list', $category['title'], ['area' => 'client', 'icon' => $category['icon'], 'subtitle' => $category['subtitle']], compact('category', 'city', 'hosts', 'type'));
        }

        /* Un organisateur --------------------------------------------------------- */
        $business = module_public_business($db, $hostId);
        if (!$business) return synkra_render_status_page(404, 'Organisateur introuvable', 'Cette page n’existe pas ou n’est plus en ligne.', [['label' => 'Tous les services', 'href' => route('services.index')]]);
        $tz = (string)$business['time_zone'];
        $hostType = module_business_type_key($db, $business['id']);
        $tour = exp_is_tour($hostType);
        module_nav_type($hostType);
        $values = ['participants' => '2', 'session' => module_input(request()->query(), 'session') ?? ''];
        $errors = [];
        if (request()->isMethod('POST')) {
            $values = array_merge($values, array_filter(request()->post(), 'is_string'));
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('experience-book', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de réservations en peu de temps. Réessayez dans un moment.', 429);
                $bookingId = exp_book($db, (int)$user['id'], $business, request()->post());
                module_audit($db, (int)$user['id'], $business['id'], 'experience.booked', 'experience_booking', null, ['booking' => $bookingId]);
                module_flash('notice', 'C’est réservé ! Retrouvez le point de rendez-vous dans « Mes activités ».');
                return module_redirect_after_post(route('experiences.mine'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $catalog = exp_catalog($db, $business['id']);
        $chosen = null;
        $chosenExperience = null;
        foreach ($catalog as $experience) foreach ($experience['sessions'] as $session) {
            if ($session['public_id'] === strtolower((string)$values['session'])) { $chosen = $session; $chosenExperience = $experience; }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        return $this->page('experiences.browse', $business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'icon' => $tour ? 'compass' : 'tajine', 'eyebrow' => module_business_type_name($db, $business['id']) . ' · ' . $business['city'],
            'subtitle' => $chosen ? 'Dernière étape : combien serez-vous ?' : 'Choisissez une activité et une date : la place est réservée tout de suite.',
            'back' => $chosen ? ['Toutes les dates', route('experiences.browse') . '?host=' . $business['public_id']] : [EXP_CATEGORIES[exp_category($hostType)]['title'], route('experiences.browse') . '?type=' . exp_category($hostType)]], compact('business', 'catalog', 'chosen', 'chosenExperience', 'errors', 'hostType', 'tour', 'tz', 'value'));
    }

    /**
    * Module 41 — Expériences (professionnel) : activités et séances.
    */
    public function manage()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $errors = [];
        $tour = $business ? exp_is_tour(module_business_type_key($db, $business['id'])) : false;
        $tz = $business ? module_business_time_zone($db, $business['id']) : 'Africa/Casablanca';
        $values = ['kind' => $tour ? 'tour' : 'cooking_class', 'duration_minutes' => $tour ? '1440' : '180', 'max_group' => $tour ? '12' : '8',
            'languages' => 'Français, Arabe'];

        $editId = module_input(request()->post(), 'edit_id') ?? module_input(request()->query(), 'edit');
        $editRow = $business ? module_edit_row($db, 'experiences', $business['id'], $editId) : null;
        if ($editRow) $values = array_map('strval', $editRow);

        if ($business && request()->isMethod('POST')) {
            $action = module_choice(request()->post(), 'action', ['add', 'session', 'toggle'], '');
            $back = route('experiences.manage') . '?business=' . rawurlencode($business['public_id']);
            try {
                module_require_post_csrf();
                if ($action === 'add') {
                    $values = array_filter(request()->post(), 'is_string') + ($editRow ? [] : $values);
                    $id = exp_add($db, $business['id'], request()->post(), $editRow ? (int)$editRow['id'] : null);
                    module_audit($db, (int)$user['id'], $business['id'], 'experience.added', 'experience', $id);
                    module_save_photo($db, $business, 'experience', $id);
                    module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Activité créée. Ajoutez maintenant ses séances.');
                } elseif ($action === 'session') {
                    $id = exp_add_session($db, $business['id'], $tz, request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'experience.session_added', 'experience_session', $id);
                    module_flash('notice', 'Séance ajoutée : les clients peuvent réserver.');
                } else {
                    $id = module_post_id('experience_id') ?? throw new ModuleException('Activité introuvable.', 404);
                    module_flash('notice', exp_toggle($db, $business['id'], $id));
                    module_audit($db, (int)$user['id'], $business['id'], 'experience.toggled', 'experience', $id);
                }
                return module_redirect_after_post($back);
            } catch (ModuleException $e) {
                if ($action !== 'add') { module_flash('error', $e->getMessage()); return module_redirect_after_post($back); }
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');
        $defaultStart = (new DateTimeImmutable('tomorrow ' . ($tour ? '08:00' : '10:00'), new DateTimeZone($tz)))->format('Y-m-d\TH:i');

        return $this->page('experiences.manage', $tour ? 'Mes excursions' : 'Mes cours', ['business' => $business, 'businesses' => $businesses, 'icon' => $tour ? 'compass' : 'tajine',
            'subtitle' => 'Créez une activité, puis ouvrez des séances datées : les clients réservent leur place tout de suite.',
            'actions' => $business ? '<a class="module-button" href="#ajouter">' . module_icon('plus') . 'Nouvelle activité</a>' : ''], compact('business', 'db', 'defaultStart', 'editRow', 'errors', 'tour', 'value'));
    }

    /**
    * Module 41 — Expériences (client) : mes cours et excursions.
    */
    public function mine()
    {
        $user = module_require_user('modules/41-experiences/mine.php');
        $db = auth_db();

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $bookingId = module_input(request()->post(), 'booking') ?? '';
                if (!module_is_uuid($bookingId)) throw new ModuleException('Réservation introuvable.', 404);
                exp_client_cancel($db, (int)$user['id'], $bookingId);
                module_audit($db, (int)$user['id'], null, 'experience.booking_cancelled', 'experience_booking', null, ['booking' => $bookingId]);
                module_flash('notice', 'Réservation annulée : votre place est libérée.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('experiences.mine'));
        }

        $bookings = exp_client_bookings($db, (int)$user['id']);
        $now = gmdate('Y-m-d H:i:s');
        $limit = gmdate('Y-m-d H:i:s', time() + EXP_CANCEL_HOURS * 3600);

        return $this->page('experiences.mine', 'Mes activités', ['area' => 'client', 'icon' => 'compass', 'subtitle' => count($bookings) . ' réservation(s)',
            'actions' => '<a class="module-button" href="' . route('experiences.browse') . '">' . module_icon('compass') . 'Découvrir</a>'], compact('bookings', 'limit', 'now'));
    }

    /**
    * Module 41 — Expériences (professionnel) : séances et participants.
    */
    public function participants()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $show = module_choice(request()->query(), 'show', ['upcoming', 'past'], 'upcoming');

        if ($business && request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $id = module_post_id('session_id') ?? throw new ModuleException('Séance introuvable.', 404);
                $count = exp_cancel_session($db, $business['id'], $id);
                module_audit($db, (int)$user['id'], $business['id'], 'experience.session_cancelled', 'experience_session', $id, ['bookings' => $count]);
                module_flash('notice', 'Séance annulée. ' . $count . ' inscription(s) annulée(s), les participants sont prévenus.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('experiences.participants') . '?business=' . rawurlencode($business['public_id']));
        }

        return $this->page('experiences.participants', 'Séances et participants', ['business' => $business, 'businesses' => $businesses, 'icon' => 'users',
            'subtitle' => 'Qui vient, combien de personnes, et ce qu’il faut prévoir.'], compact('business', 'db', 'show'));
    }
}
