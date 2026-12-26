<?php
declare(strict_types=1);

/** Réclamations : une personne connectée écrit à SYNKRA, l'administration répond. */

const COMPLAINT_CATEGORIES = ['order' => 'Une commande ou une réservation', 'payment' => 'Un prix ou un paiement', 'behaviour' => 'Le comportement d’une personne',
    'technical' => 'Un problème sur le site', 'other' => 'Autre chose'];
const COMPLAINT_STATES = ['new' => 'Nouvelle', 'in_progress' => 'En cours', 'resolved' => 'Résolue'];

/** Crée les tables des visites et des réclamations si l'installation n'a pas été relancée. */
function admin_ensure_schema(PDO $db): void
{
    static $ready = false;
    if ($ready) return;
    $found = (int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('platform_visits','complaints','business_visits')")->fetchColumn();
    if ($found < 3) {
        App\Support\SqlFile::run('admin_plateforme.sql');
        App\Support\SqlFile::run('visites_entreprises.sql');
    }
    if (!$db->query("SHOW TABLES LIKE 'appointment_routes'")->fetchColumn()) App\Support\SqlFile::run('avis_fidelite_trajets.sql');
    if (!$db->query("SHOW TABLES LIKE 'user_photos'")->fetchColumn()) App\Support\SqlFile::run('compte_annonces_videos.sql');
    if (!$db->query("SHOW TABLES LIKE 'order_payments'")->fetchColumn()) App\Support\SqlFile::run('paiements_commandes.sql');
    $ready = true;
}

function complaint_badge(string $status): string
{
    return module_status(COMPLAINT_STATES[$status] ?? $status, ['new' => 'warn', 'in_progress' => 'info', 'resolved' => 'ok'][$status] ?? 'info');
}

/** Entreprises que la personne peut choisir : celles où elle a commandé. @return array<string,string> */
function complaint_businesses(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT DISTINCT b.public_id, ' . CLIENT_SHOP_NAME . ' AS display_name FROM ' . admin_orders_sql($db) . ' o INNER JOIN businesses b ON b.id=o.business_id WHERE o.client_user_id=? ORDER BY display_name');
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_KEY_PAIR);
}

function complaint_create(PDO $db, int $userId, array $input): void
{
    $errors = [];
    $subject = module_text($input, 'subject', 'Sujet', 150, true, $errors);
    $message = module_text($input, 'message', 'Votre message', 2000, true, $errors);
    $category = module_input($input, 'category') ?? '';
    if (!isset(COMPLAINT_CATEGORIES[$category])) $errors[] = 'Choisissez de quoi il s’agit.';
    $business = module_input($input, 'business') ?? '';
    $businessId = null;
    if ($business !== '') {
        if (!isset(complaint_businesses($db, $userId)[$business])) $errors[] = 'Choisissez une entreprise de la liste.';
        else {
            $query = $db->prepare('SELECT id FROM businesses WHERE public_id=?');
            $query->execute([$business]);
            $businessId = (int)$query->fetchColumn();
        }
    }
    if ($errors) throw new ModuleException(implode(' ', $errors));
    $db->prepare('INSERT INTO complaints (public_id, user_id, business_id, category, subject, message, created_at) VALUES (UUID(), ?, ?, ?, ?, ?, UTC_TIMESTAMP())')
        ->execute([$userId, $businessId, $category, $subject, $message]);
    $admins = $db->query("SELECT u.id FROM users u INNER JOIN user_roles r ON r.user_id=u.id WHERE r.role_code='synkra_admin' AND r.revoked_at IS NULL AND u.status='active'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $admin) module_notify($db, (int)$admin, null, 'new_complaint', 'Nouvelle réclamation', $subject, 'admin/complaints.php');
}

/** @return list<array> réclamations d'une personne, la plus récente d'abord */
function complaint_mine(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT c.*, ' . CLIENT_SHOP_NAME . ' AS display_name FROM complaints c LEFT JOIN businesses b ON b.id=c.business_id WHERE c.user_id=? ORDER BY c.id DESC LIMIT 50');
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Réponse de l'administration ; la personne est prévenue. */
function complaint_answer(PDO $db, int $adminId, array $input): void
{
    $errors = [];
    $reply = module_text($input, 'reply', 'Réponse', 2000, false, $errors);
    $status = module_input($input, 'status') ?? '';
    if (!in_array($status, ['in_progress', 'resolved'], true)) $errors[] = 'Choisissez « En cours » ou « Résolue ».';
    if ($errors) throw new ModuleException(implode(' ', $errors));
    $complaint = module_transaction($db, static function (PDO $db) use ($adminId, $input, $reply, $status): array {
        $query = $db->prepare('SELECT * FROM complaints WHERE public_id=? FOR UPDATE');
        $query->execute([module_input($input, 'complaint') ?? '']);
        $complaint = $query->fetch(PDO::FETCH_ASSOC);
        if (!$complaint) throw new ModuleException('Cette réclamation n’existe pas.', 404);
        $text = $reply !== '' ? $reply : (string)$complaint['admin_reply'];
        if ($status === 'resolved' && $text === '') throw new ModuleException('Écrivez une réponse avant de marquer la réclamation comme résolue.');
        $db->prepare('UPDATE complaints SET status=?, admin_reply=?, replied_by_user_id=?, replied_at=IF(?<>\'\', UTC_TIMESTAMP(), replied_at) WHERE id=?')
            ->execute([$status, $text !== '' ? $text : null, $adminId, $reply, (int)$complaint['id']]);
        module_audit($db, $adminId, null, 'complaint.answered', 'complaint', (int)$complaint['id'], ['status' => $status]);
        return $complaint;
    });
    module_notify($db, (int)$complaint['user_id'], null, 'complaint_reply', $status === 'resolved' ? 'Votre réclamation est résolue' : 'Votre réclamation est en cours',
        $reply !== '' ? $reply : (string)$complaint['subject'], 'modules/45-complaints/index.php');
}

/** @param array{q:string,etat:string} $filters */
function admin_complaints(PDO $db, array $filters, int $page): array
{
    $where = $params = [];
    if ($filters['q'] !== '') {
        $where[] = "(c.subject LIKE ? OR c.message LIKE ? OR b.display_name LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ?)";
        array_push($params, ...array_fill(0, 5, admin_like($filters['q'])));
    }
    if ($filters['etat'] !== '') { $where[] = 'c.status=?'; $params[] = $filters['etat']; }
    return admin_list($db, 'c.*, b.display_name, u.first_name, u.last_name, u.email, u.phone',
        'complaints c INNER JOIN users u ON u.id=c.user_id LEFT JOIN businesses b ON b.id=c.business_id', $where, $params, "FIELD(c.status,'new','in_progress','resolved'), c.id DESC", $page, 20);
}

/** @return array<string,int> nombre par état */
function complaint_counts(PDO $db): array
{
    return array_map('intval', $db->query('SELECT status, COUNT(*) FROM complaints GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR));
}
