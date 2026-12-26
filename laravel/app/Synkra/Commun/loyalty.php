<?php
declare(strict_types=1);

/**
 * Points de fidélité. Une commande terminée rapporte des points chez l'entreprise (montant payé en MAD × points par MAD) ;
 * le nombre de points voulu donne un code de remise, valable une fois et pour cette personne seulement.
 */

function loyalty_program(PDO $db, int $businessId, bool $lock = false): ?array
{
    $query = $db->prepare('SELECT * FROM loyalty_programs WHERE business_id=?' . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$businessId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function loyalty_save(PDO $db, int $businessId, array $input): void
{
    $errors = [];
    $name = module_text($input, 'name', 'Nom', 100, true, $errors);
    $reward = module_text($input, 'reward_description', 'Cadeau', 190, true, $errors);
    $rate = str_replace(',', '.', module_input($input, 'points_per_currency_unit') ?? '');
    $value = str_replace(',', '.', module_input($input, 'reward_value') ?? '');
    $points = module_int($input, 'points_for_reward', 'Points pour un cadeau', 1, 1000000, true, $errors);
    if (preg_match('/\A\d{1,3}(\.\d{1,2})?\z/D', $rate) !== 1 || (float)$rate <= 0) $errors[] = 'Points par MAD : un nombre entre 0,01 et 999.';
    if (preg_match('/\A\d{1,6}(\.\d{1,2})?\z/D', $value) !== 1 || (float)$value <= 0) $errors[] = 'Valeur du cadeau : un montant en MAD.';
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    if ((float)$value > $points / (float)$rate) throw new ModuleException('Le cadeau vaut plus que les achats demandés. Demandez plus de points ou baissez sa valeur.');
    $db->prepare('INSERT INTO loyalty_programs (business_id, name, points_per_currency_unit, points_for_reward, reward_description, reward_value, is_active) VALUES (?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE name=VALUES(name), points_per_currency_unit=VALUES(points_per_currency_unit), points_for_reward=VALUES(points_for_reward),
        reward_description=VALUES(reward_description), reward_value=VALUES(reward_value), is_active=VALUES(is_active)')
        ->execute([$businessId, $name, $rate, $points, $reward, $value, module_input($input, 'is_active') === '1' ? 1 : 0]);
}

/** Points de chaque client d'un programme. @return list<array{user_id:int,first_name:string,last_name:string,spent:string,points:int}> */
function loyalty_balances(PDO $db, array $program, ?int $userId = null, int $limit = 50): array
{
    $query = $db->prepare('SELECT * FROM (SELECT u.id AS user_id, u.first_name, u.last_name, o.spent, GREATEST(0, FLOOR(o.spent * ?) + COALESCE((SELECT SUM(points) FROM loyalty_transactions WHERE loyalty_program_id=? AND user_id=u.id),0)) AS points
        FROM (SELECT client_user_id, SUM(amount) AS spent FROM ' . admin_orders_sql($db, (int)$program['business_id']) . " a WHERE finished AND currency='MAD' GROUP BY client_user_id) o
        INNER JOIN users u ON u.id=o.client_user_id WHERE u.status<>'deleted'" . ($userId ? ' AND u.id=' . $userId : '') . ') x ORDER BY points DESC, user_id LIMIT ' . $limit);
    $query->execute([$program['points_per_currency_unit'], $program['id']]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Programmes des entreprises où la personne a déjà commandé, avec ses points. */
function loyalty_for_client(PDO $db, int $userId): array
{
    $query = $db->prepare("SELECT p.*, " . CLIENT_SHOP_NAME . " AS display_name, b.public_id AS business_public_id, bt.type_key FROM loyalty_programs p
        INNER JOIN businesses b ON b.id=p.business_id AND b.operational_status='active' INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE p.is_active=1 AND p.business_id IN (SELECT business_id FROM " . admin_orders_sql($db) . ' o WHERE client_user_id=?) ORDER BY display_name');
    $query->execute([$userId]);
    $programs = $query->fetchAll(PDO::FETCH_ASSOC);
    foreach ($programs as &$program) $program['points'] = (int)(loyalty_balances($db, $program, $userId)[0]['points'] ?? 0);
    return $programs;
}

/** Échange les points contre un code de remise. À appeler dans une transaction. */
function loyalty_claim(PDO $db, int $userId, string $businessPublicId): string
{
    $business = module_public_business($db, $businessPublicId);
    $program = $business ? loyalty_program($db, $business['id'], true) : null; // verrou : deux clics ne donnent pas deux cadeaux
    if (!$program || (int)$program['is_active'] !== 1) throw new ModuleException('Ce programme n’est plus proposé.', 404);
    if ((int)(loyalty_balances($db, $program, $userId)[0]['points'] ?? 0) < (int)$program['points_for_reward']) throw new ModuleException('Vous n’avez pas encore assez de points.');
    $code = 'CADEAU-' . strtoupper(bin2hex(random_bytes(4)));
    $db->prepare("INSERT INTO promo_codes (business_id, code, description, discount_type, discount_value, currency, max_redemptions, max_per_customer) VALUES (?,?,?,'fixed_amount',?,'MAD',1,1)")
        ->execute([$business['id'], $code, $program['reward_description'], $program['reward_value']]);
    $promoId = (int)$db->lastInsertId();
    $db->prepare('INSERT INTO loyalty_rewards (promo_code_id, user_id, business_id, points) VALUES (?,?,?,?)')->execute([$promoId, $userId, $business['id'], $program['points_for_reward']]);
    $db->prepare("INSERT INTO loyalty_transactions (loyalty_program_id, user_id, points, reason) VALUES (?,?,?,'reward')")->execute([$program['id'], $userId, -(int)$program['points_for_reward']]);
    return $code;
}

/** Cadeaux déjà pris par la personne. */
function loyalty_rewards_of(PDO $db, int $userId): array
{
    $query = $db->prepare("SELECT p.code, p.description, p.discount_value, " . CLIENT_SHOP_NAME . " AS display_name, b.public_id AS business_public_id, bt.type_key,
            EXISTS (SELECT 1 FROM promo_code_redemptions r LEFT JOIN " . admin_orders_sql($db) . " o ON o.order_kind=r.order_kind AND o.order_id=r.order_id WHERE r.promo_code_id=p.id AND COALESCE(o.state,'done')<>'lost') AS used
        FROM loyalty_rewards l INNER JOIN promo_codes p ON p.id=l.promo_code_id INNER JOIN businesses b ON b.id=l.business_id INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE l.user_id=? ORDER BY used, l.created_at DESC LIMIT 50");
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Commande terminée : le client est invité à donner son avis, et voit ses points. */
function order_finished_notify(PDO $db, int $clientId, int $businessId, string $title): void
{
    $program = loyalty_program($db, $businessId);
    $points = $program && (int)$program['is_active'] === 1 ? (int)(loyalty_balances($db, $program, $clientId)[0]['points'] ?? 0) : null;
    module_notify($db, $clientId, $businessId, 'review_request', 'Terminé : donnez votre avis', $title . '. Merci !' . ($points === null ? '' : " Vous avez {$points} point(s) de fidélité."), route('reviews.mine'));
}
