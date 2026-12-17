<?php
declare(strict_types=1);

/**
 * Cycle de vie d'une entreprise, depuis l'espace professionnel :
 *   delete_draft  : supprimer un brouillon jamais utilisé (nom à retaper) ;
 *   unpublish     : mettre le site hors ligne ;
 *   republish     : remettre en ligne le site déjà publié ;
 *   archive       : archiver (confirmation simple ; refusé s'il reste des réservations à venir) ;
 *   restore       : sortir des archives (hors ligne).
 * À appeler dans une transaction. Renvoie ['blocked' => bool, 'message' => string].
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/business_publication.php';

class BusinessLifecycleException extends RuntimeException
{
}

function business_lifecycle_log(PDO $db, int $businessId, int $userId, string $action, string $from, string $to): void
{
    $db->prepare('INSERT INTO business_lifecycle_events (business_id, actor_user_id, action, from_status, to_status) VALUES (?, ?, ?, ?, ?)')
        ->execute([$businessId, $userId, $action, $from, $to]);
}

function business_lifecycle_apply(PDO $db, int $userId, string $publicId, string $action, string $typedName): array
{
    $publicId = strtolower(trim($publicId));
    if (!synkra_is_uuid($publicId)) throw new BusinessLifecycleException('This business is not available.');
    if (!in_array($action, ['delete_draft', 'unpublish', 'republish', 'archive', 'restore'], true)) {
        throw new BusinessLifecycleException('The requested business action is invalid.');
    }
    $account = $db->prepare("SELECT id FROM users WHERE id=? AND status='active' AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
    $account->execute([$userId]);
    if (!$account->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
        throw new BusinessLifecycleException('An active, verified professional account is required.');
    }
    $query = $db->prepare('SELECT b.*, (SELECT COUNT(*) FROM business_published_sites ps WHERE ps.business_id=b.id) AS published
        FROM businesses b WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1 FOR UPDATE');
    $query->execute([$publicId, $userId]);
    $business = $query->fetch();
    if (!$business) throw new BusinessLifecycleException('This business is not available.');
    $businessId = (int)$business['id'];
    $name = (string)$business['display_name'];
    $status = (string)$business['operational_status'];
    $isOwner = in_array('business_owner', auth_active_roles_for_user_id($db, $userId), true);
    $requiresName = in_array($action, ['delete_draft'], true);
    if ($requiresName && !hash_equals(mb_strtolower(trim($name)), mb_strtolower(trim($typedName)))) {
        return ['blocked' => true, 'message' => 'Type the exact business name to confirm this action.'];
    }

    switch ($action) {
        case 'delete_draft':
            if ($business['verification_status'] !== 'draft') return ['blocked' => true, 'message' => 'Only unsubmitted drafts can be deleted.'];
            foreach (['resources', 'reservations', 'business_documents', 'business_application_reviews', 'business_published_sites'] as $table) {
                $count = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE business_id=?");
                $count->execute([$businessId]);
                if ((int)$count->fetchColumn() > 0) return ['blocked' => true, 'message' => 'This draft already has activity and cannot be deleted. Archive it instead.'];
            }
            $db->prepare('DELETE FROM business_hours WHERE business_id=?')->execute([$businessId]);
            $db->prepare('DELETE FROM business_site_settings WHERE business_id=?')->execute([$businessId]);
            $db->prepare('DELETE FROM business_lifecycle_events WHERE business_id=?')->execute([$businessId]);
            $db->prepare('DELETE FROM businesses WHERE id=?')->execute([$businessId]);
            return ['blocked' => false, 'message' => 'The unused draft “' . $name . '” was deleted.'];

        case 'unpublish':
            if (!$isOwner || $business['verification_status'] !== 'approved' || $status !== 'active') {
                return ['blocked' => true, 'message' => 'Only a live website can be unpublished.'];
            }
            $db->prepare("UPDATE businesses SET operational_status='inactive', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$businessId]);
            business_lifecycle_log($db, $businessId, $userId, $action, $status, 'inactive');
            return ['blocked' => false, 'message' => 'The website is now offline. Existing reservations are kept.'];

        case 'republish':
            if (!$isOwner || $business['verification_status'] !== 'approved' || $status !== 'inactive' || (int)$business['published'] === 0) {
                return ['blocked' => true, 'message' => 'Only an offline website that was published before can be republished.'];
            }
            $readiness = business_operational_readiness($db, $business, 'published');
            if (!$readiness['can_publish']) return ['blocked' => true, 'message' => 'Complete the readiness checklist before bringing the website back online.'];
            $db->prepare("UPDATE businesses SET operational_status='active', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$businessId]);
            business_lifecycle_log($db, $businessId, $userId, $action, $status, 'active');
            return ['blocked' => false, 'message' => 'The website is back online.'];

        case 'archive':
            if ($status === 'archived') return ['blocked' => true, 'message' => 'This business is already archived.'];
            $upcoming = $db->prepare("SELECT COUNT(*) FROM reservations WHERE business_id=? AND starts_at > UTC_TIMESTAMP()
                AND (status='confirmed' OR (status='pending' AND hold_expires_at > UTC_TIMESTAMP()))");
            $upcoming->execute([$businessId]);
            if ((int)$upcoming->fetchColumn() > 0) {
                return ['blocked' => true, 'message' => 'This business has upcoming reservations. Resolve them before archiving.'];
            }
            $db->prepare("UPDATE businesses SET operational_status='archived', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$businessId]);
            business_lifecycle_log($db, $businessId, $userId, $action, $status, 'archived');
            return ['blocked' => false, 'message' => '“' . $name . '” was archived. Its history is preserved.'];

        case 'restore':
            if ($status !== 'archived') return ['blocked' => true, 'message' => 'Only archived businesses can be restored.'];
            $db->prepare("UPDATE businesses SET operational_status='inactive', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$businessId]);
            business_lifecycle_log($db, $businessId, $userId, $action, $status, 'inactive');
            return ['blocked' => false, 'message' => '“' . $name . '” was restored offline. Republish it when you are ready.'];
    }
    throw new BusinessLifecycleException('The requested business action is invalid.');
}
