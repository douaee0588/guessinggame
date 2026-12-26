<?php
declare(strict_types=1);

/**
 * Paiement d'une commande confirmée : sur place (ou à la livraison), ou en ligne.
 * Le paiement en ligne est une DÉMONSTRATION : aucune carte n'est demandée et aucun argent n'est prélevé.
 * Pour de vrais paiements, il faut un contrat avec une banque ou un prestataire, à brancher dans payment_choose().
 */

/** Paiements d'une liste de commandes. @return array<string,array> clé « food_orders:17 » */
function payment_map(PDO $db, array $orders): array
{
    if ($orders === []) return [];
    $where = $params = [];
    foreach ($orders as $o) {
        $where[] = '(order_kind=? AND order_id=?)';
        array_push($params, $o['order_kind'], $o['order_id']);
    }
    $query = $db->prepare('SELECT * FROM order_payments WHERE ' . implode(' OR ', $where));
    $query->execute($params);
    $map = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $map[$row['order_kind'] . ':' . $row['order_id']] = $row;
    return $map;
}

function payment_for(PDO $db, array $order): ?array
{
    return payment_map($db, [$order])[$order['order_kind'] . ':' . $order['order_id']] ?? null;
}

/** [texte, couleur] pour module_status(), la page et la facture. */
function payment_label(?array $payment, bool $delivery = false): array
{
    if (($payment['status'] ?? '') === 'paid') return $payment['method'] === 'online_demo' ? ['Payé en ligne (démonstration)', 'ok'] : ['Payé sur place', 'ok'];
    if ($payment) return [$delivery ? 'À payer à la livraison' : 'À payer sur place', 'warn'];
    return ['À payer', 'warn'];
}

/** Choix du client. Une commande déjà payée ne peut pas être payée deux fois. */
function payment_choose(PDO $db, array $order, string $method): string
{
    if (!in_array($method, ['on_site', 'online_demo'], true)) throw new ModuleException('Choisissez comment payer.');
    $paid = $method === 'online_demo';
    $reference = $paid ? 'DEMO-' . strtoupper(bin2hex(random_bytes(4))) : null;
    module_transaction($db, static function (PDO $db) use ($order, $method, $paid, $reference): void {
        // La ligne est créée d'abord, puis verrouillée : deux clics en même temps ne font qu'un paiement.
        $db->prepare("INSERT IGNORE INTO order_payments (order_kind, order_id, business_id, client_user_id, method, amount, currency) VALUES (?, ?, ?, ?, 'on_site', ?, ?)")
            ->execute([$order['order_kind'], $order['order_id'], $order['business_id'], $order['client_user_id'], $order['amount'], $order['currency']]);
        $query = $db->prepare('SELECT id, status FROM order_payments WHERE order_kind=? AND order_id=? FOR UPDATE');
        $query->execute([$order['order_kind'], $order['order_id']]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if ($row['status'] === 'paid') throw new ModuleException('Cette commande est déjà payée.');
        $db->prepare("UPDATE order_payments SET method=?, status=?, amount=?, reference=?, recorded_by=?, paid_at=IF(?, UTC_TIMESTAMP(), NULL) WHERE id=?")
            ->execute([$method, $paid ? 'paid' : 'pending', $order['amount'], $reference, $order['client_user_id'], (int)$paid, $row['id']]);
    });
    if ($paid) {
        $owner = $db->prepare('SELECT owner_user_id FROM businesses WHERE id=?');
        $owner->execute([$order['business_id']]);
        module_notify($db, (int)$owner->fetchColumn(), (int)$order['business_id'], 'new_payment', 'Paiement en ligne (démonstration)',
            $order['title'] . ' : ' . module_format_money((string)$order['amount'], (string)$order['currency']) . '. C’est un essai : aucun argent réel n’est versé.', route('invoices.business'));
    }
    return $paid ? 'Paiement de démonstration enregistré. Aucun argent n’a été prélevé.' : 'C’est noté : vous payez l’entreprise directement.';
}

/** L'entreprise (ou la personne qui livre) a reçu l'argent. */
function payment_received(PDO $db, int $userId, array $order): void
{
    module_transaction($db, static function (PDO $db) use ($order, $userId): void {
        $db->prepare("INSERT IGNORE INTO order_payments (order_kind, order_id, business_id, client_user_id, method, amount, currency) VALUES (?, ?, ?, ?, 'on_site', ?, ?)")
            ->execute([$order['order_kind'], $order['order_id'], $order['business_id'], $order['client_user_id'], $order['amount'], $order['currency']]);
        $pay = $db->prepare("UPDATE order_payments SET status='paid', method='on_site', amount=?, recorded_by=?, paid_at=UTC_TIMESTAMP() WHERE order_kind=? AND order_id=? AND status='pending'");
        $pay->execute([$order['amount'], $userId, $order['order_kind'], $order['order_id']]);
        if ($pay->rowCount() !== 1) throw new ModuleException('Cette commande est déjà payée.');
        module_audit($db, $userId, (int)$order['business_id'], 'payment.received', (string)$order['order_kind'], (int)$order['order_id']);
    });
    module_notify($db, (int)$order['client_user_id'], (int)$order['business_id'], 'payment_received', 'Paiement reçu',
        ($order['client_name'] ?? $order['display_name']) . ' : nous avons bien reçu votre paiement de ' . module_format_money((string)$order['amount'], (string)$order['currency']) . '.', route('invoices.mine'));
}
