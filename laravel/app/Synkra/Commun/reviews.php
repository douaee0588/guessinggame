<?php
declare(strict_types=1);

/**
 * Module 14 — Avis et notes : fonctions métier.
 *
 * Règles :
 *  - tous les services : seul le client d'une commande TERMINÉE peut laisser un avis ;
 *  - une salle garde reservation_id ; les autres commandes ont order_kind (table) et order_id ;
 *  - un seul avis par réservation (contrainte UNIQUE en base) ;
 *  - le client peut modifier son avis pendant 14 jours ;
 *  - l'entreprise peut répondre publiquement et masquer un avis (l'avis reste en base) ;
 *  - seuls les avis « published » sont visibles publiquement.
 */

const REVIEW_EDIT_WINDOW_DAYS = 14;
const REVIEW_TITLE_MAX = 150;
const REVIEW_BODY_MAX = 3000;
const REVIEW_REPLY_MAX = 2000;
/** Avis rv de la commande o (admin_orders_sql). */
const REVIEW_ORDER_SQL = "((o.order_kind = 'reservations' AND rv.reservation_id = o.order_id) OR (rv.order_kind = o.order_kind AND rv.order_id = o.order_id))";

/**
 * Réservations terminées du client qui n'ont pas encore d'avis.
 * @return list<array>
 */
function reviews_pending_for_user(PDO $db, int $userId, int $limit = 20): array
{
    $query = $db->prepare('SELECT o.order_public_id AS public_id, o.planned_at AS starts_at, o.title AS resource_name, ' . CLIENT_SHOP_NAME . ' AS business_name, b.time_zone
        FROM ' . admin_orders_sql($db) . ' o INNER JOIN businesses b ON b.id = o.business_id
        WHERE o.client_user_id = ? AND o.finished AND o.planned_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 180 DAY)
          AND NOT EXISTS (SELECT 1 FROM reviews rv WHERE ' . REVIEW_ORDER_SQL . ')
        ORDER BY o.planned_at DESC LIMIT ?');
    $query->bindValue(1, $userId, PDO::PARAM_INT);
    $query->bindValue(2, $limit, PDO::PARAM_INT);
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Réservation que l'utilisateur peut évaluer, verrouillée pour l'écriture.
 * Lance une ModuleException si l'avis n'est pas autorisé.
 */
function reviews_lock_eligible_reservation(PDO $db, int $userId, string $reservationPublicId): array
{
    if (!module_is_uuid($reservationPublicId)) throw new ModuleException('Réservation introuvable.', 404);
    $query = $db->prepare('SELECT o.order_kind, o.order_id AS id, o.order_public_id AS public_id, o.business_id, o.state, o.finished, o.planned_at AS ends_at, o.title AS resource_name,
            ' . CLIENT_SHOP_NAME . ' AS business_name, b.owner_user_id, o.planned_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 180 DAY) AS is_recent
        FROM ' . admin_orders_sql($db) . ' o INNER JOIN businesses b ON b.id = o.business_id WHERE o.order_public_id = ? AND o.client_user_id = ?');
    $query->execute([strtolower($reservationPublicId), $userId]);
    $order = $query->fetch(PDO::FETCH_ASSOC);
    if (!$order) throw new ModuleException('Réservation introuvable.', 404);
    if ($order['state'] !== 'done') throw new ModuleException('Seule une réservation confirmée peut recevoir un avis.');
    if ((int)$order['finished'] !== 1) throw new ModuleException('Vous pourrez laisser un avis après la fin de votre réservation.');
    if ((int)$order['is_recent'] !== 1) throw new ModuleException('Le délai pour évaluer cette réservation (180 jours) est dépassé.');
    $isRoom = $order['order_kind'] === 'reservations';
    $lock = $db->prepare('SELECT ' . ($isRoom ? 'resource_id, staff_id' : 'NULL AS resource_id, NULL AS staff_id') . " FROM {$order['order_kind']} WHERE id = ? FOR UPDATE");
    $lock->execute([$order['id']]);
    return $order + $lock->fetch(PDO::FETCH_ASSOC);
}

/** Valide le formulaire d'avis. @return array{rating:int, rating_cleanliness:?int, rating_comfort:?int, rating_value:?int, title:?string, body:?string} */
function reviews_validate_input(array $input): array
{
    $errors = [];
    $data = [
        'rating' => module_int($input, 'rating', 'Note globale', 1, 5, true, $errors),
        'rating_cleanliness' => module_int($input, 'rating_cleanliness', 'Propreté', 1, 5, false, $errors),
        'rating_comfort' => module_int($input, 'rating_comfort', 'Confort', 1, 5, false, $errors),
        'rating_value' => module_int($input, 'rating_value', 'Rapport qualité-prix', 1, 5, false, $errors),
        'title' => module_text($input, 'title', 'Titre', REVIEW_TITLE_MAX, false, $errors),
        'body' => module_text($input, 'body', 'Commentaire', REVIEW_BODY_MAX, false, $errors),
    ];
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));
    $data['title'] = $data['title'] === '' ? null : $data['title'];
    $data['body'] = $data['body'] === '' ? null : $data['body'];
    return $data;
}

/**
 * Crée ou modifie l'avis d'une réservation (dans la fenêtre de modification).
 * À appeler dans une transaction. Renvoie [public_id de l'avis, créé ?].
 *
 * @return array{0:string, 1:bool}
 */
function reviews_save(PDO $db, int $userId, string $reservationPublicId, array $input): array
{
    $reservation = reviews_lock_eligible_reservation($db, $userId, $reservationPublicId);
    $data = reviews_validate_input($input);

    $existing = $db->prepare('SELECT id, public_id, created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . REVIEW_EDIT_WINDOW_DAYS . ' DAY) AS editable, status
        FROM reviews WHERE ' . ($reservation['order_kind'] === 'reservations' ? 'reservation_id = ?' : 'order_id = ? AND order_kind = ' . $db->quote($reservation['order_kind'])) . ' FOR UPDATE');
    $existing->execute([(int)$reservation['id']]);
    $review = $existing->fetch(PDO::FETCH_ASSOC);

    if ($review) {
        if ((int)$review['editable'] !== 1) throw new ModuleException('Cet avis ne peut plus être modifié (' . REVIEW_EDIT_WINDOW_DAYS . ' jours après sa publication).');
        if ($review['status'] === 'removed') throw new ModuleException('Cet avis a été retiré par la modération.');
        $db->prepare('UPDATE reviews SET rating = ?, rating_cleanliness = ?, rating_comfort = ?, rating_value = ?, title = ?, body = ? WHERE id = ?')
            ->execute([$data['rating'], $data['rating_cleanliness'], $data['rating_comfort'], $data['rating_value'], $data['title'], $data['body'], (int)$review['id']]);
        return [(string)$review['public_id'], false];
    }

    $publicId = module_uuid();
    $isRoom = $reservation['order_kind'] === 'reservations';
    $db->prepare("INSERT INTO reviews (public_id, business_id, resource_id, staff_id, reservation_id, author_user_id,
            rating, rating_cleanliness, rating_comfort, rating_value, title, body, order_kind, order_id, order_title, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published')")
        ->execute([$publicId, (int)$reservation['business_id'], $reservation['resource_id'], $reservation['staff_id'], $isRoom ? $reservation['id'] : null, $userId,
            $data['rating'], $data['rating_cleanliness'], $data['rating_comfort'], $data['rating_value'], $data['title'], $data['body'],
            $isRoom ? null : $reservation['order_kind'], $isRoom ? null : $reservation['id'], mb_substr((string)$reservation['resource_name'], 0, 200)]);

    if (function_exists('notifications_notify')) {
        notifications_notify($db, (int)$reservation['owner_user_id'], (int)$reservation['business_id'], 'new_review',
            'Nouvel avis : ' . $data['rating'] . '/5 pour ' . $reservation['resource_name'],
            $data['title'] ?? mb_substr((string)($data['body'] ?? 'Sans commentaire.'), 0, 140),
            route('reviews.manage') . '?business=' . reviews_business_public_id($db, (int)$reservation['business_id']));
    }
    return [$publicId, true];
}

/** Avis existant du client pour une réservation (pour pré-remplir le formulaire). */
function reviews_for_reservation(PDO $db, int $userId, string $reservationPublicId): ?array
{
    if (!module_is_uuid($reservationPublicId)) return null;
    $query = $db->prepare('SELECT rv.*, rv.created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . REVIEW_EDIT_WINDOW_DAYS . ' DAY) AS editable
        FROM reviews rv INNER JOIN ' . admin_orders_sql($db) . ' o ON ' . REVIEW_ORDER_SQL . '
        WHERE o.order_public_id = ? AND rv.author_user_id = ?');
    $query->execute([strtolower($reservationPublicId), $userId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** @return list<array> avis écrits par l'utilisateur */
function reviews_by_author(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT rv.public_id, rv.rating, rv.title, rv.body, rv.owner_reply, rv.owner_replied_at, rv.status, rv.created_at,
            rv.created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . REVIEW_EDIT_WINDOW_DAYS . ' DAY) AS editable,
            o.order_public_id AS reservation_public_id, COALESCE(rs.name, rv.order_title) AS resource_name, ' . CLIENT_SHOP_NAME . ' AS business_name
        FROM reviews rv
        INNER JOIN ' . admin_orders_sql($db) . ' o ON ' . REVIEW_ORDER_SQL . '
        INNER JOIN businesses b ON b.id = rv.business_id
        LEFT JOIN resources rs ON rs.id = rv.resource_id
        WHERE rv.author_user_id = ? ORDER BY rv.created_at DESC LIMIT 100');
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------------------------------------------------------------------
 * Côté entreprise
 * ------------------------------------------------------------------- */

/**
 * @param 'all'|'published'|'hidden'|'unanswered' $filter
 * @return array{items: list<array>, total: int}
 */
function reviews_list_for_business(PDO $db, int $businessId, string $filter, int $page, int $perPage = 20): array
{
    $where = 'rv.business_id = ? AND rv.status <> \'removed\'';
    if ($filter === 'published' || $filter === 'hidden') $where .= " AND rv.status = '{$filter}'";
    if ($filter === 'unanswered') $where .= " AND rv.status = 'published' AND rv.owner_reply IS NULL";

    $count = $db->prepare("SELECT COUNT(*) FROM reviews rv WHERE {$where}");
    $count->execute([$businessId]);
    $query = $db->prepare("SELECT rv.public_id, rv.rating, rv.rating_cleanliness, rv.rating_comfort, rv.rating_value,
            rv.title, rv.body, rv.owner_reply, rv.owner_replied_at, rv.status, rv.created_at,
            u.first_name, u.last_name, COALESCE(rs.name, rv.order_title) AS resource_name
        FROM reviews rv
        INNER JOIN users u ON u.id = rv.author_user_id
        LEFT JOIN resources rs ON rs.id = rv.resource_id
        WHERE {$where} ORDER BY rv.created_at DESC, rv.id DESC LIMIT ? OFFSET ?");
    $query->bindValue(1, $businessId, PDO::PARAM_INT);
    $query->bindValue(2, $perPage, PDO::PARAM_INT);
    $query->bindValue(3, ($page - 1) * $perPage, PDO::PARAM_INT);
    $query->execute();
    return ['items' => $query->fetchAll(PDO::FETCH_ASSOC), 'total' => (int)$count->fetchColumn()];
}

/** Note moyenne et répartition des notes publiées. @return array{average: ?float, count: int, distribution: array<int,int>} */
function reviews_summary(PDO $db, int $businessId): array
{
    $query = $db->prepare("SELECT rating, COUNT(*) AS total FROM reviews WHERE business_id = ? AND status = 'published' GROUP BY rating");
    $query->execute([$businessId]);
    $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    $count = 0;
    $sum = 0;
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $distribution[(int)$row['rating']] = (int)$row['total'];
        $count += (int)$row['total'];
        $sum += (int)$row['rating'] * (int)$row['total'];
    }
    return ['average' => $count > 0 ? round($sum / $count, 2) : null, 'count' => $count, 'distribution' => $distribution];
}

/** Charge un avis de l'entreprise, verrouillé pour modification. */
function reviews_lock_business_review(PDO $db, int $businessId, string $reviewPublicId): array
{
    if (!module_is_uuid($reviewPublicId)) throw new ModuleException('Avis introuvable.', 404);
    $query = $db->prepare("SELECT rv.id, rv.public_id, rv.status, rv.author_user_id, rv.owner_reply, COALESCE(rs.name, rv.order_title) AS resource_name
        FROM reviews rv LEFT JOIN resources rs ON rs.id = rv.resource_id
        WHERE rv.public_id = ? AND rv.business_id = ? AND rv.status <> 'removed' FOR UPDATE");
    $query->execute([strtolower($reviewPublicId), $businessId]);
    $review = $query->fetch(PDO::FETCH_ASSOC);
    if (!$review) throw new ModuleException('Avis introuvable.', 404);
    return $review;
}

/** Ajoute, modifie ou supprime (texte vide) la réponse publique de l'entreprise. */
function reviews_reply(PDO $db, array $business, string $reviewPublicId, string $replyInput): void
{
    $review = reviews_lock_business_review($db, $business['id'], $reviewPublicId);
    $errors = [];
    $reply = module_text(['reply' => $replyInput], 'reply', 'Réponse', REVIEW_REPLY_MAX, false, $errors);
    if ($errors !== []) throw new ModuleException(implode(' ', $errors));

    $db->prepare('UPDATE reviews SET owner_reply = ?, owner_replied_at = ? WHERE id = ?')
        ->execute([$reply === '' ? null : $reply, $reply === '' ? null : gmdate('Y-m-d H:i:s'), (int)$review['id']]);

    if ($reply !== '' && $review['owner_reply'] === null && function_exists('notifications_notify')) {
        notifications_notify($db, (int)$review['author_user_id'], $business['id'], 'review_reply',
            (module_business_type_key($db, (int)$business['id']) === 'coworking' ? 'Salles et coworking' : $business['display_name']) . ' a répondu à votre avis', mb_substr($reply, 0, 200), route('reviews.mine'));
    }
}

/** Publie ou masque un avis. Un avis masqué disparaît de la page publique mais reste en base. */
function reviews_set_visibility(PDO $db, int $businessId, string $reviewPublicId, string $status): void
{
    if (!in_array($status, ['published', 'hidden'], true)) throw new ModuleException('Statut invalide.');
    $review = reviews_lock_business_review($db, $businessId, $reviewPublicId);
    $db->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([$status, (int)$review['id']]);
}

/* ---------------------------------------------------------------------
 * Côté public
 * ------------------------------------------------------------------- */

/** Entreprise publique (approuvée et active) à partir de son identifiant public. */
function reviews_public_business(PDO $db, string $businessPublicId): ?array
{
    if (!module_is_uuid($businessPublicId)) return null;
    $query = $db->prepare("SELECT id, public_id, display_name FROM businesses
        WHERE public_id = ? AND verification_status = 'approved' AND operational_status IN ('active','inactive')");
    $query->execute([strtolower($businessPublicId)]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Avis publiés, sans données personnelles (prénom + initiale seulement). @return list<array> */
function reviews_public_list(PDO $db, int $businessId, int $page, int $perPage = 10): array
{
    $query = $db->prepare("SELECT rv.public_id, rv.rating, rv.title, rv.body, rv.owner_reply, rv.owner_replied_at, rv.created_at,
            u.first_name, u.last_name, COALESCE(rs.name, rv.order_title) AS resource_name
        FROM reviews rv INNER JOIN users u ON u.id = rv.author_user_id
        LEFT JOIN resources rs ON rs.id = rv.resource_id
        WHERE rv.business_id = ? AND rv.status = 'published'
        ORDER BY rv.created_at DESC, rv.id DESC LIMIT ? OFFSET ?");
    $query->bindValue(1, $businessId, PDO::PARAM_INT);
    $query->bindValue(2, $perPage, PDO::PARAM_INT);
    $query->bindValue(3, ($page - 1) * $perPage, PDO::PARAM_INT);
    $query->execute();
    return array_map(static fn(array $row): array => [
        'id' => $row['public_id'],
        'rating' => (int)$row['rating'],
        'title' => $row['title'],
        'body' => $row['body'],
        'author' => module_short_name((string)$row['first_name'], (string)$row['last_name']),
        'resource' => $row['resource_name'],
        'created_at' => $row['created_at'],
        'reply' => $row['owner_reply'] === null ? null : ['body' => $row['owner_reply'], 'created_at' => $row['owner_replied_at']],
    ], $query->fetchAll(PDO::FETCH_ASSOC));
}

function reviews_business_public_id(PDO $db, int $businessId): string
{
    $query = $db->prepare('SELECT public_id FROM businesses WHERE id = ?');
    $query->execute([$businessId]);
    return (string)$query->fetchColumn();
}

/** Recopie la note moyenne dans la fiche marketplace (module 27), si elle existe. */
function reviews_refresh_marketplace_rating(PDO $db, int $businessId): void
{
    if (!module_table_exists($db, 'marketplace_listings')) return;
    $summary = reviews_summary($db, $businessId);
    $db->prepare('UPDATE marketplace_listings SET rating_average = ?, rating_count = ? WHERE business_id = ?')
        ->execute([$summary['average'], $summary['count'], $businessId]);
}
