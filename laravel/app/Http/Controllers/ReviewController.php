<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;
use PDO;
use Throwable;

class ReviewController extends Controller
{
    /**
    * Module 14 — API publique des avis d'une entreprise (lecture seule, JSON).
    *
    *   GET modules/14-reviews/api.php?business=<uuid>&page=1
    *
    * Réponse : { business, summary: {average, count, distribution}, reviews: [...], page, has_more }
    * Utilisable par le site public de l'entreprise (fetch) ou un widget externe.
    */
    public function api()
    {
        if (!request()->isMethod('GET')) {
            response_header('Allow: GET');
            return module_json(405, ['error' => 'Méthode non autorisée.']);
        }

        try {
            $db = auth_db();
            $business = reviews_public_business($db, module_input(request()->query(), 'business') ?? '');
            if (!$business) return module_json(404, ['error' => 'Entreprise introuvable.']);
            $page = module_page_number(request()->query());
            $perPage = 10;
            $summary = reviews_summary($db, (int)$business['id']);
            $reviews = reviews_public_list($db, (int)$business['id'], $page, $perPage);
            return module_json(200, [
                'business' => ['id' => $business['public_id'], 'name' => $business['display_name']],
                'summary' => $summary,
                'reviews' => $reviews,
                'page' => $page,
                'has_more' => $page * $perPage < $summary['count'],
            ], 'public, max-age=60');
        } catch (Throwable $e) {
            error_log('SYNKRA reviews API failed.');
            return module_json(503, ['error' => 'Les avis sont temporairement indisponibles.']);
        }
    }

    /**
    * Module 14 — Avis reçus (espace pro) : note moyenne, répartition,
    * réponse publique, masquer / republier un avis.
    */
    public function manage()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $filter = module_choice(request()->query(), 'filter', ['all', 'published', 'hidden', 'unanswered'], 'all');
        $page = module_page_number(request()->query());

        if ($business && request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $reviewId = module_input(request()->post(), 'review_public_id') ?? '';
                $action = module_choice(request()->post(), 'action', ['reply', 'hide', 'publish'], '');
                module_transaction($db, static function (PDO $db) use ($action, $business, $reviewId, $user): void {
                    if ($action === 'reply') {
                        reviews_reply($db, $business, $reviewId, module_input(request()->post(), 'reply') ?? '');
                    } elseif ($action === 'hide' || $action === 'publish') {
                        reviews_set_visibility($db, $business['id'], $reviewId, $action === 'hide' ? 'hidden' : 'published');
                        reviews_refresh_marketplace_rating($db, $business['id']);
                    } else {
                        throw new ModuleException('Action inconnue.');
                    }
                    module_audit($db, (int)$user['id'], $business['id'], 'review.' . $action, 'review', null, ['review' => $reviewId]);
                });
                module_flash('notice', ['reply' => 'Réponse enregistrée.', 'hide' => 'Avis masqué de votre page publique.', 'publish' => 'Avis de nouveau visible.'][$action]);
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('reviews.manage') . '?' . http_build_query(['business' => $business['public_id'], 'filter' => $filter, 'page' => $page]));
        }

        return $this->page('reviews.manage', 'Avis clients', ['business' => $business, 'businesses' => $businesses, 'icon' => 'star',
            'subtitle' => 'Répondez à vos clients : chaque réponse est publique.'], compact('business', 'db', 'filter', 'page'));
    }

    /**
    * Module 14 — Mes avis (client) : réservations à évaluer + avis déjà écrits.
    */
    public function mine()
    {
        $user = module_require_user();
        $db = auth_db();
        $pending = reviews_pending_for_user($db, (int)$user['id']);
        $written = reviews_by_author($db, (int)$user['id']);

        return $this->page('reviews.mine', 'Mes avis', ['area' => 'client', 'icon' => 'star', 'subtitle' => 'Partagez votre expérience, elle aide les autres clients.'], compact('pending', 'written'));
    }

    /**
    * Module 14 — Écrire ou modifier un avis (client).
    * URL : modules/14-reviews/write.php?reservation=<uuid de la réservation>
    */
    public function write()
    {
        $user = module_require_user();
        $db = auth_db();
        $userId = (int)$user['id'];
        $reservationId = module_input(request()->query(), 'reservation') ?? module_input(request()->post(), 'reservation') ?? '';
        $errors = [];
        $values = [];

        if (request()->isMethod('POST')) {
            $values = request()->post();
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('review-write-user', (string)$userId, 20, 60)) throw new ModuleException('Trop de tentatives. Réessayez dans une heure.', 429);
                [, $created] = module_transaction($db, static function (PDO $db) use ($userId, $reservationId): array {
                    $result = reviews_save($db, $userId, $reservationId, request()->post());
                    $businessId = (int)$db->query('SELECT business_id FROM reviews WHERE public_id = ' . $db->quote($result[0]))->fetchColumn();
                    reviews_refresh_marketplace_rating($db, $businessId);
                    return $result;
                });
                module_flash('notice', $created ? 'Merci ! Votre avis est publié.' : 'Votre avis a été modifié.');
                return module_redirect_after_post(route('reviews.mine'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }

        // Vérifie l'éligibilité (sans verrou) pour afficher le bon message.
        try {
            $reservation = module_transaction($db, static fn(PDO $db) => reviews_lock_eligible_reservation($db, $userId, $reservationId));
        } catch (ModuleException $e) {
            return synkra_render_status_page($e->httpStatus === 404 ? 404 : 422, 'Avis impossible', $e->getMessage(),
                [['label' => 'Mes avis', 'href' => route('reviews.mine')]]);
        }
        $existing = reviews_for_reservation($db, $userId, $reservationId);
        if ($existing && (int)$existing['editable'] !== 1) {
            return synkra_render_status_page(422, 'Avis déjà publié', 'Cet avis ne peut plus être modifié.', [['label' => 'Mes avis', 'href' => route('reviews.mine')]]);
        }
        if ($values === [] && $existing) $values = $existing;
        $value = static fn(string $key): string => is_scalar($values[$key] ?? null) ? (string)$values[$key] : '';

        $reservation ??= null;
        return $this->page('reviews.write', $existing ? 'Modifier mon avis' : 'Donner mon avis', ['area' => 'client', 'icon' => 'star',
            'back' => ['Mes avis', route('reviews.mine')], 'eyebrow' => $reservation['business_name'],
            'subtitle' => $reservation['resource_name'] . ' · ' . module_format_datetime($reservation['ends_at'] ?? null, 'Africa/Casablanca', false)], compact('errors', 'existing', 'reservation', 'value'));
    }
}
