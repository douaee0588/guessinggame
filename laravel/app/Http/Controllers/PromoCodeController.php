<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;
use PDO;
use Throwable;

class PromoCodeController extends Controller
{
    /**
    * Module 12 — Vérifier un code promo avant de réserver (API JSON, client connecté).
    *
    *   POST modules/12-promo-codes/check.php
    *   Content-Type: application/json
    *   { "csrf": "...", "business_public_id": "<uuid>", "code": "BIENVENUE",
    *     "amount": "300.00", "currency": "MAD", "item_type": "resources" }
    *
    * Réponse 200 : { valid: true, code, discount_amount, final_amount, label }
    * Réponse 422 : { valid: false, error: "message lisible" }
    * Rien n'est enregistré : l'utilisation est comptée seulement à la réservation (promo_redeem).
    */
    public function check()
    {
        if (!request()->isMethod('POST')) {
            response_header('Allow: POST');
            return module_json(405, ['valid' => false, 'error' => 'Méthode non autorisée.']);
        }

        try {
            $payload = module_read_json_body();
            if (!auth_verify_csrf()) throw new ModuleException('Votre jeton de sécurité a expiré. Rechargez la page.', 403);
            $user = auth_user();
            if (!$user) throw new ModuleException('Connectez-vous pour utiliser un code promo.', 401);
            // Limite les essais pour empêcher de deviner les codes.
            if (!auth_rate_allowed('promo-check-user', (string)$user['id'], 15, 15) || !auth_rate_allowed('promo-check-ip', auth_client_ip(), 30, 15)) {
                throw new ModuleException('Trop d’essais. Réessayez dans 15 minutes.', 429);
            }

            $db = auth_db();
            $businessPublicId = is_string($payload['business_public_id'] ?? null) ? strtolower($payload['business_public_id']) : '';
            $business = $db->prepare("SELECT id FROM businesses WHERE public_id = ? AND verification_status = 'approved' AND operational_status = 'active'");
            $business->execute([module_is_uuid($businessPublicId) ? $businessPublicId : '']);
            $businessId = (int)$business->fetchColumn();
            if ($businessId === 0) throw new ModuleException('Entreprise introuvable.', 404);

            $amount = is_string($payload['amount'] ?? null) || is_int($payload['amount'] ?? null) ? (string)$payload['amount'] : '';
            if (preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/D', $amount) !== 1) throw new ModuleException('Montant invalide.');
            $currency = is_string($payload['currency'] ?? null) ? strtoupper($payload['currency']) : '';
            if (preg_match('/\A[A-Z]{3}\z/D', $currency) !== 1) throw new ModuleException('Devise invalide.');
            $itemType = is_string($payload['item_type'] ?? null) && in_array($payload['item_type'], ['resources', 'services', 'classes'], true)
                ? $payload['item_type'] : 'resources';

            $quote = promo_quote($db, $businessId, (int)$user['id'], is_string($payload['code'] ?? null) ? $payload['code'] : '', $amount, $currency, $itemType);
            unset($quote['promo_id']);
            return module_json(200, ['valid' => true] + $quote);
        } catch (ModuleException $e) {
            return module_json(in_array($e->httpStatus, [401, 403, 404, 413, 415, 429], true) ? $e->httpStatus : 422, ['valid' => false, 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('SYNKRA promo check failed.');
            return module_json(503, ['valid' => false, 'error' => 'Vérification indisponible. Réessayez.']);
        }
    }

    /**
    * Module 12 — Codes promo (espace pro) : créer, suivre les utilisations, activer / désactiver.
    */
    public function manage()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        $errors = [];
        $values = ['discount_type' => 'percent', 'currency' => 'MAD', 'max_per_customer' => '1', 'applies_to' => 'all'];

        if ($business && request()->isMethod('POST')) {
            $action = module_choice(request()->post(), 'action', ['create', 'activate', 'deactivate'], '');
            try {
                module_require_post_csrf();
                if ($action === 'create') {
                    $values = array_merge($values, array_filter(request()->post(), 'is_string'));
                    $id = module_transaction($db, static fn(PDO $db) => promo_create($db, $business['id'], request()->post()));
                    module_audit($db, (int)$user['id'], $business['id'], 'promo.created', 'promo_code', $id);
                    module_flash('notice', 'Code promo créé. Partagez-le avec vos clients !');
                } elseif ($action === 'activate' || $action === 'deactivate') {
                    $id = filter_var(request()->post('promo_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) throw new ModuleException('Code promo introuvable.', 404);
                    promo_set_active($db, $business['id'], $id, $action === 'activate');
                    module_audit($db, (int)$user['id'], $business['id'], 'promo.' . $action . 'd', 'promo_code', $id);
                    module_flash('notice', $action === 'activate' ? 'Code réactivé.' : 'Code désactivé : il ne peut plus être utilisé.');
                } else {
                    throw new ModuleException('Action inconnue.');
                }
                return module_redirect_after_post(route('promo.manage') . '?business=' . rawurlencode($business['public_id']));
            } catch (ModuleException $e) {
                if ($action !== 'create') {
                    module_flash('error', $e->getMessage());
                    return module_redirect_after_post(route('promo.manage') . '?business=' . rawurlencode($business['public_id']));
                }
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => (string)($values[$key] ?? '');

        return $this->page('promo.manage', 'Codes promo', ['business' => $business, 'businesses' => $businesses, 'icon' => 'tag',
            'subtitle' => 'Offrez une remise à vos clients au moment de la réservation.',
            'actions' => $business ? '<a class="module-button" href="#create">' . module_icon('plus') . 'Nouveau code</a>' : ''], compact('business', 'db', 'errors', 'value'));
    }
}
