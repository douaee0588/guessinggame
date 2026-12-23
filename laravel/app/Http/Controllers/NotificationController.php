<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;
use PDO;

class NotificationController extends Controller
{
    /**
    * Module 20 — Mes notifications (cloche).
    * GET  : liste paginée, filtre « non lues »
    * POST : action=read (une notification) ou action=read_all
    */
    public function index()
    {
        $user = module_require_user();
        $db = auth_db();
        $userId = (int)$user['id'];

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $action = module_choice(request()->post(), 'action', ['read', 'read_all', 'open'], '');
                if ($action === 'read_all') {
                    $count = notifications_mark_read($db, $userId, null);
                    module_flash('notice', $count > 0 ? "{$count} notification(s) marquée(s) comme lue(s)." : 'Tout était déjà lu.');
                } elseif ($action === 'read' || $action === 'open') {
                    $id = filter_var(request()->post('notification_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) throw new ModuleException('Notification introuvable.');
                    notifications_mark_read($db, $userId, $id);
                    if ($action === 'open') {
                        // Le lien est relu en base (jamais depuis le formulaire) : pas de redirection ouverte possible.
                        $query = $db->prepare('SELECT link_url FROM in_app_notifications WHERE id = ? AND user_id = ?');
                        $query->execute([$id, $userId]);
                        $link = (string)($query->fetchColumn() ?: '');
                        if ($link !== '' && notifications_is_internal_link($link)) return module_redirect_after_post(module_url($link));
                    }
                }
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('notifications.index') . (request()->query->has('unread') ? '?unread=1' : ''));
        }

        $unreadOnly = (request()->query('unread') ?? '') === '1';
        $page = module_page_number(request()->query());
        $result = notifications_list($db, $userId, $page, 20, $unreadOnly);
        $unreadCount = notifications_unread_count($db, $userId);

        $readAll = $unreadCount > 0 ? '<form method="post" class="module-inline">' . module_form_tokens() . '<input type="hidden" name="action" value="read_all">'
            . '<button class="module-button" type="submit">' . module_icon('check') . 'Tout marquer comme lu</button></form>' : '';
        return $this->page('notifications.index', 'Notifications', ['area' => 'auto', 'icon' => 'bell', 'eyebrow' => 'Boîte de réception',
            'subtitle' => $unreadCount > 0 ? "{$unreadCount} non lue(s)" : 'Tout est lu.', 'actions' => $readAll], compact('page', 'result', 'unreadOnly'));
    }

    /**
    * Module 20 — Préférences de notification de l'utilisateur connecté.
    * Une case par événement et par canal. Les SMS et WhatsApp ne partent que
    * vers un numéro vérifié ; WhatsApp demande en plus un consentement explicite.
    */
    public function preferences()
    {
        $user = module_require_user();
        $db = auth_db();
        $userId = (int)$user['id'];

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                module_transaction($db, static fn(PDO $db) => notifications_save_preferences($db, $userId, request()->post('prefs') ?? []));
                module_flash('notice', 'Vos préférences sont enregistrées.');
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('notifications.preferences'));
        }

        $preferences = notifications_preferences($db, $userId);
        $contact = $db->prepare('SELECT phone, phone_verified_at FROM users WHERE id = ?');
        $contact->execute([$userId]);
        $contact = $contact->fetch(PDO::FETCH_ASSOC) ?: ['phone' => null, 'phone_verified_at' => null];
        $isPro = auth_user_has_role('business_owner') || module_manageable_businesses($db, $userId) !== [];

        return $this->page('notifications.preferences', 'Préférences de notification', ['area' => 'auto', 'icon' => 'sliders', 'eyebrow' => 'Notifications',
            'back' => ['Notifications', route('notifications.index')], 'subtitle' => 'Choisissez comment SYNKRA vous prévient.'], compact('contact', 'isPro', 'preferences'));
    }

    /**
    * Module 20 — Rappels automatiques avant les réservations (espace pro).
    * Le propriétaire ou un gérant choisit les canaux et les délais (ex. e-mail 24 h avant).
    * Les rappels sont créés par worker.php, à lancer régulièrement (cron / Planificateur Windows).
    */
    public function reminders()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);

        if ($business && request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $channel = module_choice(request()->post(), 'channel', ['email', 'sms', 'whatsapp'], '');
                $errors = [];
                $hours = module_int(request()->post(), 'hours_before', 'Délai', 1, 336, true, $errors);
                if ($errors !== []) throw new ModuleException(implode(' ', $errors));
                if ((request()->post('action') ?? '') === 'remove') {
                    notifications_remove_reminder($db, $business['id'], $channel, (int)$hours);
                    module_audit($db, (int)$user['id'], $business['id'], 'reminder.removed', 'business', $business['id'], ['channel' => $channel, 'hours_before' => $hours]);
                    module_flash('notice', 'Rappel supprimé.');
                } else {
                    module_transaction($db, static fn(PDO $db) => notifications_add_reminder($db, $business['id'], $channel, (int)$hours));
                    module_audit($db, (int)$user['id'], $business['id'], 'reminder.added', 'business', $business['id'], ['channel' => $channel, 'hours_before' => $hours]);
                    module_flash('notice', 'Rappel ajouté.');
                }
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('notifications.reminders') . '?business=' . rawurlencode($business['public_id']));
        }

        return $this->page('notifications.reminders', 'Rappels automatiques', ['business' => $business, 'businesses' => $businesses, 'icon' => 'clock',
            'subtitle' => 'Vos clients reçoivent un rappel avant leur réservation confirmée.'], compact('business', 'db'));
    }
}
