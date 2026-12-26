<?php
declare(strict_types=1);

/**
 * Module 21 — CRM : fichier clients d'une entreprise, notes privées et étiquettes.
 *
 * Un « client » de l'entreprise = un utilisateur inscrit chez elle (business_customers)
 * OU qui a déjà commandé chez elle, dans n'importe quel service.
 * Les notes et étiquettes sont privées : le client ne les voit pas.
 */

const CRM_NOTE_MAX = 2000;
const CRM_TAG_COLORS = ['#ad91f4' => 'Lilas', '#f4b69a' => 'Abricot', '#93d9ca' => 'Menthe', '#accdf7' => 'Ciel', '#f2d479' => 'Soleil', '#e89aa8' => 'Rose', '#b8b4c2' => 'Gris'];

/** Groupes de clients proposés dans le filtre. */
const CRM_GROUPS = ['' => 'Tous les clients', 'buyers' => 'Ont acheté', 'loyal' => 'Fidèles (2 achats ou plus)', 'inactive' => 'À relancer (rien depuis 60 jours)', 'none' => 'Pas encore d’achat confirmé'];

/** Sous-requête : personnes inscrites chez l'entreprise ou qui ont commandé, quel que soit le service. */
function crm_customer_ids_sql(PDO $db, int $businessId): string
{
    return "(SELECT user_id FROM business_customers WHERE business_id = {$businessId}
             UNION SELECT client_user_id FROM " . admin_orders_sql($db, $businessId) . ' co WHERE client_user_id IS NOT NULL)';
}

/**
 * @return array{items: list<array>, total: int}
 */
function crm_customers(PDO $db, int $businessId, string $search, ?int $tagId, int $page, int $perPage = 25, string $sort = 'last_order', string $group = ''): array
{
    $where = ['u.deleted_at IS NULL', 'u.id IN ' . crm_customer_ids_sql($db, $businessId)];
    $params = [];
    if ($search !== '') {
        $where[] = "(CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
        $like = '%' . addcslashes($search, '%_\\') . '%';
        array_push($params, $like, $like, $like);
    }
    if ($tagId !== null) {
        $where[] = 'EXISTS (SELECT 1 FROM customer_tag_assignments a INNER JOIN customer_tags t ON t.id = a.tag_id
                    WHERE a.customer_user_id = u.id AND a.tag_id = ? AND t.business_id = ?)';
        array_push($params, $tagId, $businessId);
    }
    $groupSql = ['buyers' => 'o.confirmed > 0', 'loyal' => 'o.confirmed > 1', 'none' => 'COALESCE(o.confirmed, 0) = 0',
        'inactive' => 'o.confirmed > 0 AND o.last_order < UTC_TIMESTAMP() - INTERVAL 60 DAY'][$group] ?? null;
    if ($groupSql !== null) $where[] = $groupSql;
    $orderSql = match ($sort) {
        'spent' => 'total_spent DESC, u.id',
        'name' => 'u.last_name, u.first_name, u.id',
        'orders' => 'confirmed DESC, u.id',
        default => 'o.last_order IS NULL, o.last_order DESC, u.id',
    };
    $from = "FROM users u
        LEFT JOIN (SELECT client_user_id, COUNT(*) AS orders, SUM(state = 'done') AS confirmed, SUM(CASE WHEN state = 'done' THEN amount ELSE 0 END) AS spent, MAX(created_at) AS last_order
            FROM " . admin_orders_sql($db, $businessId) . " k GROUP BY client_user_id) o ON o.client_user_id = u.id
        LEFT JOIN (SELECT user_id, COUNT(DISTINCT visit_day) AS visits, MAX(last_seen_at) AS last_seen FROM business_visits WHERE business_id = {$businessId} GROUP BY user_id) v ON v.user_id = u.id
        WHERE " . implode(' AND ', $where);

    $count = $db->prepare('SELECT COUNT(*) ' . $from);
    $count->execute($params);
    $query = $db->prepare("SELECT u.id, u.public_id, u.first_name, u.last_name, u.email, u.phone, COALESCE(o.orders, 0) AS orders, COALESCE(o.confirmed, 0) AS confirmed,
            COALESCE(o.spent, 0) AS total_spent, o.last_order, COALESCE(v.visits, 0) AS visits, v.last_seen,
            (SELECT GROUP_CONCAT(CONCAT(t.id, ':', t.color, ':', t.name) ORDER BY t.name SEPARATOR '|')
               FROM customer_tag_assignments a INNER JOIN customer_tags t ON t.id = a.tag_id
               WHERE a.customer_user_id = u.id AND t.business_id = {$businessId}) AS tags
        {$from} ORDER BY {$orderSql} LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage));
    $query->execute($params);
    $items = $query->fetchAll(PDO::FETCH_ASSOC);
    foreach ($items as &$item) $item['tags'] = crm_parse_tags($item['tags']);
    return ['items' => $items, 'total' => (int)$count->fetchColumn()];
}

/** « 3:#ad91f4:VIP|5:#93d9ca:Étudiant » → liste d'étiquettes. @return list<array{id:int,color:string,name:string}> */
function crm_parse_tags(?string $concat): array
{
    if ($concat === null || $concat === '') return [];
    $tags = [];
    foreach (explode('|', $concat) as $part) {
        [$id, $color, $name] = array_pad(explode(':', $part, 3), 3, '');
        $tags[] = ['id' => (int)$id, 'color' => $color, 'name' => $name];
    }
    return $tags;
}

/** Client de l'entreprise à partir de son identifiant public ; 404 s'il n'est pas lié à l'entreprise. */
function crm_find_customer(PDO $db, int $businessId, string $customerPublicId): array
{
    if (!module_is_uuid($customerPublicId)) throw new ModuleException('Client introuvable.', 404);
    $query = $db->prepare('SELECT u.id, u.public_id, u.first_name, u.last_name, u.email, u.phone, u.created_at
        FROM users u WHERE u.public_id = ? AND u.deleted_at IS NULL AND u.id IN ' . crm_customer_ids_sql($db, $businessId));
    $query->execute([strtolower($customerPublicId)]);
    $customer = $query->fetch(PDO::FETCH_ASSOC);
    if (!$customer) throw new ModuleException('Client introuvable.', 404);
    return $customer;
}

/** Fiche complète : statistiques, réservations récentes, notes, étiquettes. */
function crm_customer_profile(PDO $db, int $businessId, array $customer): array
{
    $customerId = (int)$customer['id'];
    $orders = admin_orders_sql($db, $businessId);
    $stats = $db->prepare("SELECT COUNT(*) AS orders, COALESCE(SUM(state = 'done'), 0) AS confirmed, COALESCE(SUM(state = 'lost'), 0) AS lost,
            COALESCE(SUM(CASE WHEN state = 'done' THEN amount END), 0) AS total_spent, MIN(created_at) AS first_order, MAX(created_at) AS last_order,
            MIN(CASE WHEN state <> 'lost' AND planned_at > UTC_TIMESTAMP() THEN planned_at END) AS next_date, MAX(currency) AS currency
        FROM {$orders} o WHERE client_user_id = ?");
    $stats->execute([$customerId]);

    $history = $db->prepare("SELECT title, planned_at, created_at, state, amount, currency FROM {$orders} o WHERE client_user_id = ? ORDER BY created_at DESC LIMIT 50");
    $history->execute([$customerId]);

    $visits = $db->prepare('SELECT COUNT(DISTINCT visit_day) AS days, MAX(last_seen_at) AS last_seen FROM business_visits WHERE business_id = ? AND user_id = ?');
    $visits->execute([$businessId, $customerId]);

    $notes = $db->prepare('SELECT n.id, n.body, n.is_pinned, n.created_at, n.author_user_id, a.first_name AS author_first_name
        FROM customer_notes n INNER JOIN users a ON a.id = n.author_user_id
        WHERE n.business_id = ? AND n.customer_user_id = ? AND n.deleted_at IS NULL
        ORDER BY n.is_pinned DESC, n.created_at DESC');
    $notes->execute([$businessId, $customerId]);

    $tags = $db->prepare('SELECT t.id, t.name, t.color FROM customer_tag_assignments a INNER JOIN customer_tags t ON t.id = a.tag_id
        WHERE a.customer_user_id = ? AND t.business_id = ? ORDER BY t.name');
    $tags->execute([$customerId, $businessId]);

    $member = $db->prepare('SELECT registered_at, status FROM business_customers WHERE business_id = ? AND user_id = ?');
    $member->execute([$businessId, $customerId]);

    return [
        'stats' => $stats->fetch(PDO::FETCH_ASSOC),
        'orders' => $history->fetchAll(PDO::FETCH_ASSOC),
        'visits' => $visits->fetch(PDO::FETCH_ASSOC),
        'notes' => $notes->fetchAll(PDO::FETCH_ASSOC),
        'tags' => $tags->fetchAll(PDO::FETCH_ASSOC),
        'membership' => $member->fetch(PDO::FETCH_ASSOC) ?: null,
    ];
}

/* ---------------------------------------------------------------------
 * Notes privées
 * ------------------------------------------------------------------- */

function crm_add_note(PDO $db, int $businessId, int $customerId, int $authorId, string $bodyInput, bool $pinned): int
{
    $errors = [];
    $body = module_text(['body' => $bodyInput], 'body', 'Note', CRM_NOTE_MAX, true, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $db->prepare('INSERT INTO customer_notes (business_id, customer_user_id, author_user_id, body, is_pinned) VALUES (?, ?, ?, ?, ?)')
        ->execute([$businessId, $customerId, $authorId, $body, $pinned ? 1 : 0]);
    return (int)$db->lastInsertId();
}

function crm_update_note(PDO $db, int $businessId, int $customerId, int $noteId, string $action): void
{
    $sql = match ($action) {
        'pin' => 'UPDATE customer_notes SET is_pinned = 1 WHERE id = ? AND business_id = ? AND customer_user_id = ? AND deleted_at IS NULL',
        'unpin' => 'UPDATE customer_notes SET is_pinned = 0 WHERE id = ? AND business_id = ? AND customer_user_id = ? AND deleted_at IS NULL',
        'delete' => 'UPDATE customer_notes SET deleted_at = UTC_TIMESTAMP() WHERE id = ? AND business_id = ? AND customer_user_id = ? AND deleted_at IS NULL',
        default => throw new ModuleException('Action inconnue.'),
    };
    $query = $db->prepare($sql);
    $query->execute([$noteId, $businessId, $customerId]);
    if ($query->rowCount() === 0) {
        $check = $db->prepare('SELECT 1 FROM customer_notes WHERE id = ? AND business_id = ? AND customer_user_id = ? AND deleted_at IS NULL');
        $check->execute([$noteId, $businessId, $customerId]);
        if (!$check->fetchColumn()) throw new ModuleException('Note introuvable.', 404);
    }
}

/* ---------------------------------------------------------------------
 * Étiquettes
 * ------------------------------------------------------------------- */

/** @return list<array{id:int,name:string,color:string,customers:int}> */
function crm_tags(PDO $db, int $businessId): array
{
    $query = $db->prepare('SELECT t.id, t.name, t.color, COUNT(a.customer_user_id) AS customers
        FROM customer_tags t LEFT JOIN customer_tag_assignments a ON a.tag_id = t.id
        WHERE t.business_id = ? GROUP BY t.id ORDER BY t.name');
    $query->execute([$businessId]);
    return array_map(static fn(array $r): array => ['id' => (int)$r['id'], 'name' => (string)$r['name'],
        'color' => (string)$r['color'], 'customers' => (int)$r['customers']], $query->fetchAll(PDO::FETCH_ASSOC));
}

function crm_create_tag(PDO $db, int $businessId, array $input): int
{
    $errors = [];
    $name = module_text($input, 'name', 'Nom de l’étiquette', 60, true, $errors);
    $color = module_choice($input, 'color', array_keys(CRM_TAG_COLORS), '#ad91f4');
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $count = $db->prepare('SELECT COUNT(*) FROM customer_tags WHERE business_id = ?');
    $count->execute([$businessId]);
    if ((int)$count->fetchColumn() >= 50) throw new ModuleException('50 étiquettes au maximum.');
    try {
        $db->prepare('INSERT INTO customer_tags (business_id, name, color) VALUES (?, ?, ?)')->execute([$businessId, $name, $color]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') throw new ModuleException("L’étiquette « {$name} » existe déjà.");
        throw $e;
    }
    return (int)$db->lastInsertId();
}

function crm_delete_tag(PDO $db, int $businessId, int $tagId): void
{
    $query = $db->prepare('DELETE FROM customer_tags WHERE id = ? AND business_id = ?');
    $query->execute([$tagId, $businessId]);
    if ($query->rowCount() === 0) throw new ModuleException('Étiquette introuvable.', 404);
}

function crm_set_tag(PDO $db, int $businessId, int $customerId, int $tagId, bool $assign): void
{
    $tag = $db->prepare('SELECT 1 FROM customer_tags WHERE id = ? AND business_id = ?');
    $tag->execute([$tagId, $businessId]);
    if (!$tag->fetchColumn()) throw new ModuleException('Étiquette introuvable.', 404);
    $db->prepare($assign
        ? 'INSERT IGNORE INTO customer_tag_assignments (tag_id, customer_user_id) VALUES (?, ?)'
        : 'DELETE FROM customer_tag_assignments WHERE tag_id = ? AND customer_user_id = ?')->execute([$tagId, $customerId]);
}

/* ---------------------------------------------------------------------
 * Export
 * ------------------------------------------------------------------- */

/** Neutralise les formules Excel (=, +, -, @) dans une cellule CSV. */
function crm_csv_cell(string|int|float|null $value): string
{
    $value = (string)$value;
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) $value = "'" . $value;
    return $value;
}

/** Envoie le fichier clients en CSV (séparateur « ; » pour Excel en français, UTF-8 avec BOM). */
function crm_export_csv(PDO $db, array $business): Symfony\Component\HttpFoundation\StreamedResponse
{
    return response()->streamDownload(static function () use ($db, $business): void {
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Prénom', 'Nom', 'E-mail', 'Téléphone', 'Commandes', 'Confirmées', 'Total dépensé', 'Dernière commande (UTC)', 'Jours de visite', 'Étiquettes'], ';');
        $page = 1;
        do {
            $result = crm_customers($db, $business['id'], '', null, $page, 500, 'name');
            foreach ($result['items'] as $row) {
                fputcsv($out, array_map('crm_csv_cell', [$row['first_name'], $row['last_name'], $row['email'], $row['phone'],
                    $row['orders'], $row['confirmed'], $row['total_spent'], $row['last_order'], $row['visits'],
                    implode(', ', array_column($row['tags'], 'name'))]), ';');
            }
            $page++;
        } while (count($result['items']) === 500);
        fclose($out);
    }, 'clients-' . gmdate('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=utf-8', 'Cache-Control' => 'private, no-store']);
}
