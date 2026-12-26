<?php
declare(strict_types=1);

/**
 * Module 12 — Codes promo : fonctions métier.
 *
 * Deux usages :
 *  1. promo_quote()  : aperçu de la remise (aucune écriture) — pour l'affichage avant réservation ;
 *  2. promo_redeem() : enregistre l'utilisation, À APPELER DANS LA MÊME TRANSACTION que la
 *                      création de la réservation (le code est verrouillé : pas de dépassement
 *                      de la limite même avec deux clients en même temps).
 *
 * Tous les montants sont calculés en centimes (entiers) pour éviter les erreurs d'arrondi.
 */

const PROMO_APPLIES_TO = ['all' => 'Tout', 'resources' => 'Espaces / ressources', 'services' => 'Prestations', 'classes' => 'Cours collectifs'];

function promo_normalize_code(string $code): string
{
    return strtoupper(trim($code));
}

function promo_is_valid_code_format(string $code): bool
{
    return preg_match('/\A[A-Z0-9][A-Z0-9_-]{2,39}\z/D', $code) === 1;
}

function promo_to_cents(string|float|int $amount): int
{
    return (int)round((float)$amount * 100);
}

function promo_from_cents(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}

/* ---------------------------------------------------------------------
 * Gestion par l'entreprise
 * ------------------------------------------------------------------- */

/** Crée un code promo pour l'entreprise. Renvoie son id. */
function promo_create(PDO $db, int $businessId, array $input): int
{
    $errors = [];
    $code = promo_normalize_code(module_text($input, 'code', 'Code', 40, true, $errors));
    if ($code !== '' && !promo_is_valid_code_format($code)) $errors[] = 'Le code doit contenir 3 à 40 caractères : lettres, chiffres, « - » ou « _ ».';
    $description = module_text($input, 'description', 'Description', 190, false, $errors);
    $type = module_choice($input, 'discount_type', ['percent', 'fixed_amount'], '');
    if ($type === '') $errors[] = 'Choisissez le type de remise.';
    $value = module_money($input, 'discount_value', 'Valeur de la remise', true, $errors);
    if ($value !== null && promo_to_cents($value) <= 0) $errors[] = 'La remise doit être supérieure à zéro.';
    if ($type === 'percent' && $value !== null && promo_to_cents($value) > 10000) $errors[] = 'Une remise en pourcentage ne peut pas dépasser 100 %.';
    $currency = strtoupper(module_text($input, 'currency', 'Devise', 3, false, $errors)) ?: 'MAD';
    if (preg_match('/\A[A-Z]{3}\z/D', $currency) !== 1) $errors[] = 'Devise invalide (ex. MAD, EUR).';
    $minOrder = module_money($input, 'min_order_amount', 'Montant minimum', false, $errors);
    $appliesTo = module_choice($input, 'applies_to', array_keys(PROMO_APPLIES_TO), 'all');
    $maxRedemptions = module_int($input, 'max_redemptions', 'Utilisations maximum', 1, 1000000, false, $errors);
    $maxPerCustomer = module_int($input, 'max_per_customer', 'Utilisations par client', 1, 100, false, $errors) ?? 1;
    $firstOnly = ($input['first_booking_only'] ?? '') === '1' ? 1 : 0;
    $startsAt = module_datetime($input, 'starts_at', 'Début', false, $errors);
    $endsAt = module_datetime($input, 'ends_at', 'Fin', false, $errors);
    if ($startsAt !== null && $endsAt !== null && $endsAt <= $startsAt) $errors[] = 'La date de fin doit être après la date de début.';
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    $exists = $db->prepare('SELECT 1 FROM promo_codes WHERE business_id = ? AND code = ?');
    $exists->execute([$businessId, $code]);
    if ($exists->fetchColumn()) throw new ModuleException("Le code « {$code} » existe déjà pour cette entreprise.");

    $db->prepare('INSERT INTO promo_codes (business_id, code, description, discount_type, discount_value, currency, min_order_amount,
            applies_to, max_redemptions, max_per_customer, first_booking_only, starts_at, ends_at, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
        ->execute([$businessId, $code, $description === '' ? null : $description, $type, $value,
            $type === 'fixed_amount' || $minOrder !== null ? $currency : null, $minOrder, $appliesTo,
            $maxRedemptions, $maxPerCustomer, $firstOnly, $startsAt, $endsAt]);
    return (int)$db->lastInsertId();
}

function promo_set_active(PDO $db, int $businessId, int $promoId, bool $active): void
{
    $query = $db->prepare('UPDATE promo_codes SET is_active = ? WHERE id = ? AND business_id = ?');
    $query->execute([$active ? 1 : 0, $promoId, $businessId]);
    if ($query->rowCount() === 0) {
        $check = $db->prepare('SELECT 1 FROM promo_codes WHERE id = ? AND business_id = ?');
        $check->execute([$promoId, $businessId]);
        if (!$check->fetchColumn()) throw new ModuleException('Code promo introuvable.', 404);
    }
}

/** Codes de l'entreprise avec leurs statistiques d'utilisation. @return list<array> */
function promo_list(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT p.*, COUNT(r.id) AS redemptions, COALESCE(SUM(r.discount_amount), 0) AS total_discount,
            CASE WHEN p.is_active = 0 THEN 'inactive'
                 WHEN p.ends_at IS NOT NULL AND p.ends_at <= UTC_TIMESTAMP() THEN 'expired'
                 WHEN p.starts_at IS NOT NULL AND p.starts_at > UTC_TIMESTAMP() THEN 'scheduled'
                 WHEN p.max_redemptions IS NOT NULL AND COUNT(r.id) >= p.max_redemptions THEN 'exhausted'
                 ELSE 'active' END AS state
        FROM promo_codes p LEFT JOIN promo_code_redemptions r ON r.promo_code_id = p.id
        WHERE p.business_id = ? AND p.id NOT IN (SELECT promo_code_id FROM loyalty_rewards)
        GROUP BY p.id ORDER BY p.is_active DESC, p.created_at DESC");
    $query->execute([$businessId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function promo_state_label(string $state): string
{
    return ['active' => 'Actif', 'inactive' => 'Désactivé', 'expired' => 'Expiré', 'scheduled' => 'Programmé', 'exhausted' => 'Épuisé'][$state] ?? $state;
}

function promo_describe(array $promo): string
{
    $value = $promo['discount_type'] === 'percent'
        ? rtrim(rtrim(number_format((float)$promo['discount_value'], 2, ',', ''), '0'), ',') . ' %'
        : module_format_money((string)$promo['discount_value'], (string)$promo['currency']);
    return '-' . $value;
}

/* ---------------------------------------------------------------------
 * Application à une commande
 * ------------------------------------------------------------------- */

/**
 * Vérifie toutes les règles et calcule la remise. N'écrit rien.
 * Avec $lock = true, le code est verrouillé (SELECT … FOR UPDATE) : à utiliser dans une transaction.
 *
 * @param 'resources'|'services'|'classes' $itemType type de ce qui est réservé
 * @return array{promo_id:int, code:string, discount_amount:string, final_amount:string, label:string}
 */
function promo_quote(PDO $db, int $businessId, int $userId, string $rawCode, string $orderAmount, string $currency,
    ?string $itemType = null, bool $lock = false): array
{
    $code = promo_normalize_code($rawCode);
    if (!promo_is_valid_code_format($code)) throw new ModuleException('Ce code promo n’est pas valide.');

    $query = $db->prepare('SELECT * FROM promo_codes WHERE business_id = ? AND code = ?' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$businessId, $code]);
    $promo = $query->fetch(PDO::FETCH_ASSOC);
    // Même message pour « inexistant » et « désactivé » : on ne révèle pas quels codes existent.
    if (!$promo || (int)$promo['is_active'] !== 1) throw new ModuleException('Ce code promo n’est pas valide.');

    $now = gmdate('Y-m-d H:i:s');
    if ($promo['starts_at'] !== null && $promo['starts_at'] > $now) throw new ModuleException('Ce code promo n’est pas encore actif.');
    if ($promo['ends_at'] !== null && $promo['ends_at'] <= $now) throw new ModuleException('Ce code promo a expiré.');
    if ($itemType !== null && $promo['applies_to'] !== 'all' && $promo['applies_to'] !== $itemType) throw new ModuleException('Ce code ne s’applique pas à ce type de réservation.');

    $orderCents = promo_to_cents($orderAmount);
    if ($orderCents <= 0) throw new ModuleException('Montant de commande invalide.');
    $currency = strtoupper($currency);
    if ($promo['currency'] !== null && $promo['currency'] !== $currency) throw new ModuleException('Ce code n’est pas valable dans cette devise.');
    if ($promo['min_order_amount'] !== null && $orderCents < promo_to_cents((string)$promo['min_order_amount'])) {
        throw new ModuleException('Ce code demande un montant minimum de ' . module_format_money((string)$promo['min_order_amount'], $currency) . '.');
    }

    // Un cadeau de fidélité ne sert qu'à la personne qui l'a gagné.
    $owner = $db->prepare('SELECT user_id FROM loyalty_rewards WHERE promo_code_id = ?');
    $owner->execute([(int)$promo['id']]);
    if (!in_array($owner->fetchColumn(), [false, $userId, (string)$userId], true)) throw new ModuleException('Ce code promo n’est pas valide.');

    // Une commande refusée ou annulée rend son code.
    $orders = admin_orders_sql($db, $businessId);
    $used = $db->prepare("SELECT COUNT(*) AS total, SUM(r.user_id = ?) AS mine FROM promo_code_redemptions r
        LEFT JOIN {$orders} o ON o.order_kind = COALESCE(r.order_kind, 'reservations') AND o.order_id = COALESCE(r.order_id, r.reservation_id)
        WHERE r.promo_code_id = ? AND COALESCE(o.state, 'done') <> 'lost'");
    $used->execute([$userId, (int)$promo['id']]);
    $usage = $used->fetch(PDO::FETCH_ASSOC);
    if ($promo['max_redemptions'] !== null && (int)$usage['total'] >= (int)$promo['max_redemptions']) throw new ModuleException('Ce code promo a atteint sa limite d’utilisation.');
    if ((int)$usage['mine'] >= (int)$promo['max_per_customer']) throw new ModuleException('Vous avez déjà utilisé ce code promo.');

    if ((int)$promo['first_booking_only'] === 1) {
        $previous = $db->prepare("SELECT COUNT(*) FROM {$orders} o WHERE client_user_id = ? AND state <> 'lost'");
        $previous->execute([$userId]);
        // Avec $lock, la commande en cours est déjà enregistrée : elle ne compte pas.
        if ((int)$previous->fetchColumn() > ($lock ? 1 : 0)) throw new ModuleException('Ce code est réservé à une première réservation.');
    }

    $discountCents = $promo['discount_type'] === 'percent'
        ? intdiv($orderCents * promo_to_cents((string)$promo['discount_value']) + 5000, 10000)
        : promo_to_cents((string)$promo['discount_value']);
    $discountCents = min($discountCents, $orderCents);

    return [
        'promo_id' => (int)$promo['id'],
        'code' => $code,
        'discount_amount' => promo_from_cents($discountCents),
        'final_amount' => promo_from_cents($orderCents - $discountCents),
        'label' => promo_describe($promo) . ($promo['description'] ? ' · ' . $promo['description'] : ''),
    ];
}

/**
 * Enregistre l'utilisation du code pour une réservation. À appeler DANS la
 * transaction qui crée la réservation, juste après l'INSERT de la réservation.
 *
 * Exemple dans reservation_create_in_transaction() :
 *   $promo = promo_redeem($db, $businessId, $userId, $payload['promo_code'], $total, $currency, $reservationId);
 *   UPDATE reservations SET discount_amount = $promo['discount_amount'], promo_code_id = $promo['promo_id'],
 *          total_price = $promo['final_amount'] WHERE id = $reservationId
 */
function promo_redeem(PDO $db, int $businessId, int $userId, string $rawCode, string $orderAmount, string $currency,
    ?int $reservationId, ?int $paymentId = null, ?string $itemType = null, array $order = [null, null]): array
{
    if (!$db->inTransaction()) throw new LogicException('promo_redeem() doit être appelée dans une transaction.');
    $quote = promo_quote($db, $businessId, $userId, $rawCode, $orderAmount, $currency, $itemType, true);
    $db->prepare('INSERT INTO promo_code_redemptions (promo_code_id, user_id, reservation_id, payment_id, discount_amount, order_kind, order_id) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$quote['promo_id'], $userId, $reservationId, $paymentId, $quote['discount_amount'], $order[0], $order[1]]);
    return $quote;
}

/** Annule l'utilisation (réservation annulée avant paiement) : le client peut réutiliser son code. */
function promo_release_for_reservation(PDO $db, int $reservationId): void
{
    $db->prepare('DELETE FROM promo_code_redemptions WHERE reservation_id = ?')->execute([$reservationId]);
}

/**
 * Applique le code écrit dans le formulaire (champ promo_code) à la commande qui vient d'être enregistrée.
 * À appeler en dernier dans la transaction : un code refusé annule toute la commande, et le client voit pourquoi.
 */
function promo_apply_order(PDO $db, int $businessId, int $userId, array $input, string $table, string $publicId): void
{
    $code = trim(module_input($input, 'promo_code') ?? '');
    if ($code === '' || !isset(ADMIN_ORDER_TABLES[$table])) return;
    $column = ['food_orders' => 'subtotal', 'appointments' => 'price'][$table] ?? 'total_price';
    $query = $db->prepare("SELECT id, {$column} AS amount, currency FROM {$table} WHERE public_id = ?");
    $query->execute([$publicId]);
    $order = $query->fetch(PDO::FETCH_ASSOC);
    $promo = promo_redeem($db, $businessId, $userId, $code, (string)$order['amount'], (string)$order['currency'],
        $table === 'reservations' ? (int)$order['id'] : null, null, null, [$table, (int)$order['id']]);
    $total = $table === 'food_orders' ? ', total = subtotal + delivery_fee' : '';
    $db->prepare("UPDATE {$table} SET {$column} = ?{$total} WHERE id = ?")->execute([$promo['final_amount'], $order['id']]);
    module_flash('notice', 'Code ' . $promo['code'] . ' appliqué : ' . module_format_money($promo['discount_amount'], (string)$order['currency']) . ' de remise.');
}
