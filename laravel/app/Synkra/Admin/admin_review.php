<?php
declare(strict_types=1);

/** Fiches des entreprises et des personnes : lire les documents légaux, suspendre, réactiver. Rien n'est jamais effacé. */

const ADMIN_ACTIONS = ['admin.business_suspended' => 'Entreprise suspendue', 'admin.business_restored' => 'Entreprise réactivée', 'admin.user_suspended' => 'Compte suspendu',
    'admin.user_restored' => 'Compte réactivé', 'admin.document_accepted' => 'Document validé', 'admin.document_rejected' => 'Document refusé',
    'admin.business_approved' => 'Entreprise approuvée', 'admin.business_rejected' => 'Corrections demandées', 'admin.member_added' => 'Administrateur ajouté', 'admin.member_removed' => 'Administrateur retiré', 'complaint.answered' => 'Réclamation traitée', 'admin.analytics_exported' => 'Statistiques exportées'];

function admin_rows(PDO $db, string $sql, array $params): array
{
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** État d'un document : la décision d'un administrateur passe avant le contrôle automatique. */
function admin_document_badge(array $document): string
{
    return match ($document['decision'] ?? null) {
        'admin.document_accepted' => module_status('Validé par l’administration', 'ok'),
        'admin.document_rejected' => module_status('Refusé par l’administration', 'off'),
        default => ['accepted' => module_status('Contrôle automatique réussi', 'info'), 'rejected' => module_status('Contrôle automatique : refusé', 'off')][$document['status']] ?? module_status('À vérifier', 'warn'),
    };
}

/** Entreprise avec son propriétaire, ses documents, ses décisions et ses chiffres. null si elle n'existe pas. */
function admin_business_file(PDO $db, string $publicId): ?array
{
    $business = admin_rows($db, 'SELECT b.*, bt.name AS service, bt.type_key, EXISTS(SELECT 1 FROM business_published_sites ps WHERE ps.business_id=b.id) AS has_site, u.public_id AS owner_public_id, u.first_name, u.last_name, u.email AS owner_email, ' . admin_business_state_sql() . ' AS state
        FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id INNER JOIN users u ON u.id=b.owner_user_id WHERE b.public_id=?', [$publicId])[0] ?? null;
    if (!$business) return null;
    $id = (int)$business['id'];
    document_check_ensure_schema($db);
    return ['business' => $business, 'steps' => business_verification_completeness($db, $business),
        'documents' => admin_rows($db, 'SELECT d.*, c.keywords, c.notes, (SELECT a.action FROM audit_logs a WHERE a.entity_type=\'business_document\' AND a.entity_id=d.id AND a.action IN (\'admin.document_accepted\',\'admin.document_rejected\') ORDER BY a.id DESC LIMIT 1) AS decision FROM business_documents d LEFT JOIN business_document_checks c ON c.document_id=d.id WHERE d.business_id=? ORDER BY d.uploaded_at, d.id', [$id]),
        'reviews' => admin_rows($db, 'SELECT r.decision, r.notes, r.created_at, u.first_name, u.last_name FROM business_application_reviews r LEFT JOIN users u ON u.id=r.reviewer_user_id WHERE r.business_id=? ORDER BY r.id DESC LIMIT 20', [$id]),
        'totals' => admin_rows($db, "SELECT COUNT(*) AS orders, COALESCE(SUM(state='done'),0) AS done, COALESCE(SUM(state='lost'),0) AS lost, COALESCE(SUM(CASE WHEN state='done' AND currency='MAD' THEN amount END),0) AS revenue,
            COUNT(DISTINCT client_user_id) AS clients FROM " . admin_orders_sql($db) . ' o WHERE business_id=?', [$id])[0],
        'complaints' => admin_rows($db, 'SELECT subject, status, created_at FROM complaints WHERE business_id=? ORDER BY id DESC LIMIT 20', [$id])];
}

/** Personne avec ses entreprises, leurs documents, ses commandes et ses réclamations. null si elle n'existe pas. */
function admin_user_file(PDO $db, string $publicId): ?array
{
    $user = admin_rows($db, 'SELECT id, public_id, first_name, last_name, email, phone, status, email_verified_at, last_login_at, created_at FROM users WHERE public_id=?', [$publicId])[0] ?? null;
    if (!$user) return null;
    $id = (int)$user['id'];
    $orders = admin_rows($db, 'SELECT COUNT(*) AS total FROM ' . admin_orders_sql($db) . ' o WHERE client_user_id=?', [$id])[0]['total'];
    return ['person' => $user,
        'steps' => [['Compte créé', true], ['E-mail confirmé', $user['email_verified_at'] !== null], ['Première connexion', $user['last_login_at'] !== null],
            ['Téléphone donné', (string)$user['phone'] !== ''], ['Première commande', $orders > 0]],
        'roles' => array_column(admin_rows($db, 'SELECT role_code FROM user_roles WHERE user_id=? AND revoked_at IS NULL', [$id]), 'role_code'),
        'businesses' => admin_rows($db, 'SELECT b.public_id, b.display_name, b.city, bt.name AS service, ' . admin_business_state_sql() . ' AS state, (SELECT COUNT(*) FROM business_documents d WHERE d.business_id=b.id) AS documents
            FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id WHERE b.owner_user_id=? ORDER BY b.id', [$id]),
        // Le seul papier demandé à un client : son permis, quand il loue une voiture.
        'licenses' => module_table_exists($db, 'car_rental_bookings') ? admin_rows($db, 'SELECT DISTINCT k.driver_name, k.license_number, k.license_issued_on, b.display_name FROM car_rental_bookings k INNER JOIN businesses b ON b.id=k.business_id WHERE k.client_user_id=? ORDER BY k.driver_name LIMIT 20', [$id]) : [],
        'orders' => admin_rows($db, 'SELECT o.*, b.display_name, bt.name AS service, u.first_name, u.last_name, u.email FROM ' . admin_orders_sql($db) . ' o INNER JOIN businesses b ON b.id=o.business_id INNER JOIN business_types bt ON bt.id=b.business_type_id
            INNER JOIN users u ON u.id=o.client_user_id WHERE o.client_user_id=? ORDER BY o.created_at DESC LIMIT 25', [$id]),
        'complaints' => admin_rows($db, 'SELECT subject, status, created_at FROM complaints WHERE user_id=? ORDER BY id DESC LIMIT 20', [$id])];
}

/** Motif obligatoire pour suspendre. */
function admin_reason(array $input, bool $required): string
{
    $errors = [];
    $reason = module_text($input, 'reason', 'Motif', 500, $required, $errors);
    if ($errors) throw new ModuleException(implode(' ', $errors));
    return $reason;
}

/** suspend | restore | document_accepted | document_rejected. @return string message à afficher */
function admin_business_action(PDO $db, int $adminId, string $publicId, array $input): string
{
    $action = module_input($input, 'action') ?? '';
    $reason = admin_reason($input, $action === 'suspend');
    [$message, $notify] = module_transaction($db, static function (PDO $db) use ($adminId, $publicId, $input, $action, $reason): array {
        $business = admin_rows($db, 'SELECT id, owner_user_id, display_name, verification_status FROM businesses WHERE public_id=? FOR UPDATE', [$publicId])[0] ?? throw new ModuleException('Cette entreprise n’existe pas.', 404);
        $id = (int)$business['id'];
        if ($action === 'suspend' || $action === 'restore') {
            [$from, $to] = $action === 'suspend' ? ['approved', 'suspended'] : ['suspended', 'approved'];
            if ($business['verification_status'] !== $from) throw new ModuleException('L’état de cette entreprise a changé. Rechargez la page.', 409);
            $db->prepare('UPDATE businesses SET verification_status=?, updated_at=UTC_TIMESTAMP() WHERE id=?')->execute([$to, $id]);
            module_audit($db, $adminId, $id, $action === 'suspend' ? 'admin.business_suspended' : 'admin.business_restored', 'business', $id, ['reason' => $reason]);
            return $action === 'suspend'
                ? ['L’entreprise est suspendue : les clients ne la voient plus.', [(int)$business['owner_user_id'], $business['display_name'] . ' est suspendue', 'Motif : ' . $reason]]
                : ['L’entreprise est réactivée.', [(int)$business['owner_user_id'], $business['display_name'] . ' est réactivée', 'Votre entreprise est de nouveau visible par les clients.']];
        }
        if ($action === 'document_accepted' || $action === 'document_rejected') {
            $document = admin_rows($db, 'SELECT id FROM business_documents WHERE public_id=? AND business_id=? FOR UPDATE', [module_input($input, 'document') ?? '', $id])[0] ?? throw new ModuleException('Ce document n’existe plus.', 404);
            $db->prepare('UPDATE business_documents SET status=? WHERE id=?')->execute([substr($action, 9), (int)$document['id']]);
            module_audit($db, $adminId, $id, 'admin.' . $action, 'business_document', (int)$document['id']);
            return [$action === 'document_accepted' ? 'Le document est marqué valide.' : 'Le document est marqué refusé.', null];
        }
        throw new ModuleException('Action inconnue.');
    });
    if ($notify) module_notify($db, $notify[0], null, 'account_decision', $notify[1], $notify[2], 'professional-workspace.php');
    return $message;
}

/** Suspend ou réactive un compte. Un administrateur ne peut pas être suspendu ici. */
function admin_user_action(PDO $db, int $adminId, string $publicId, array $input): string
{
    $action = module_input($input, 'action') ?? '';
    if (!in_array($action, ['suspend', 'restore'], true)) throw new ModuleException('Action inconnue.');
    $reason = admin_reason($input, $action === 'suspend');
    return module_transaction($db, static function (PDO $db) use ($adminId, $publicId, $action, $reason): string {
        $user = admin_rows($db, 'SELECT id, status, email_verified_at FROM users WHERE public_id=? FOR UPDATE', [$publicId])[0] ?? throw new ModuleException('Ce compte n’existe pas.', 404);
        $id = (int)$user['id'];
        if (in_array('synkra_admin', auth_active_roles_for_user_id($db, $id), true)) throw new ModuleException('Un compte administrateur ne peut pas être suspendu.');
        if ($user['status'] !== ($action === 'suspend' ? 'active' : 'suspended')) throw new ModuleException('L’état de ce compte a changé. Rechargez la page.', 409);
        $db->prepare('UPDATE users SET status=? WHERE id=?')->execute([$action === 'suspend' ? 'suspended' : 'active', $id]);
        module_audit($db, $adminId, null, $action === 'suspend' ? 'admin.user_suspended' : 'admin.user_restored', 'user', $id, ['reason' => $reason]);
        return $action === 'suspend' ? 'Le compte est suspendu : la personne ne peut plus se connecter.' : 'Le compte est réactivé.';
    });
}

/** Journal : ce que les administrateurs ont fait. */
function admin_journal(PDO $db, int $page): array
{
    $marks = implode(',', array_fill(0, count(ADMIN_ACTIONS), '?'));
    return admin_list($db, "a.action, a.changes_json, a.created_at, u.first_name, u.last_name, COALESCE(b.display_name, CASE WHEN a.entity_type='user' THEN CONCAT(t.first_name,' ',t.last_name) END) AS target",
        "audit_logs a LEFT JOIN users u ON u.id=a.actor_user_id LEFT JOIN businesses b ON b.id=a.business_id LEFT JOIN users t ON a.entity_type='user' AND t.id=a.entity_id",
        ["a.action IN ({$marks})"], array_keys(ADMIN_ACTIONS), 'a.id DESC', $page);
}
