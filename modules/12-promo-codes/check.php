<?php
declare(strict_types=1);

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

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/promo_codes.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    module_json(405, ['valid' => false, 'error' => 'Méthode non autorisée.']);
}

auth_start_session();
try {
    $payload = module_read_json_body();
    $_POST['csrf'] = is_string($payload['csrf'] ?? null) ? $payload['csrf'] : '';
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
    module_json(200, ['valid' => true] + $quote);
} catch (ModuleException $e) {
    module_json(in_array($e->httpStatus, [401, 403, 404, 413, 415, 429], true) ? $e->httpStatus : 422, ['valid' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('SYNKRA promo check failed.');
    module_json(503, ['valid' => false, 'error' => 'Vérification indisponible. Réessayez.']);
}
