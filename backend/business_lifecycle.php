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
    if (!synkra_is_uuid($publicId)) throw new BusinessLifecycleException('Cette entreprise n’est pas disponible.');
    if (!in_array($action, ['delete_draft', 'unpublish', 'republish', 'archive', 'restore'], true)) {
        throw new BusinessLifecycleException('Cette action n’est pas disponible.');
    }
    $account = $db->prepare("SELECT id FROM users WHERE id=? AND status='active' AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
    $account->execute([$userId]);
    if (!$account->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
        throw new BusinessLifecycleException('Un compte professionnel actif et vérifié est nécessaire.');
    }
    $query = $db->prepare('SELECT b.*, (SELECT COUNT(*) FROM business_published_sites ps WHERE ps.business_id=b.id) AS published
        FROM businesses b WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1 FOR UPDATE');
    $query->execute([$publicId, $userId]);
    $business = $query->fetch();
    if (!$business) throw new BusinessLifecycleException('Cette entreprise n’est pas disponible.');
    $businessId = (int)$business['id'];
    $name = (string)$business['display_name'];
    $status = (string)$business['operational_status'];
    $isOwner = in_array('business_owner', auth_active_roles_for_user_id($db, $userId), true);
    $requiresName = in_array($action, ['delete_draft'], true);
    if ($requiresName && !hash_equals(mb_strtolower(trim($name)), mb_strtolower(trim($typedName)))) {
        return ['blocked' => true, 'message' => 'Tapez exactement le nom de l’entreprise pour confirmer.'];
    }

    switch ($action) {
        case 'delete_draft':
            if ($business['verification_status'] !== 'draft') return ['blocked' => true, 'message' => 'Seuls les brouillons non envoyés peuvent être supprimés.'];
            foreach (['resources', 'reservations', 'business_documents', 'business_application_reviews', 'business_published_sites'] as $table) {
                $count = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE business_id=?");
                $count->execute([$businessId]);
                if ((int)$count->fetchColumn() > 0) return ['blocked' => true, 'message' => 'Ce brouillon contient déjà des documents ou une activité : retirez-les avant de le supprimer.'];
            }
            $db->prepare('DELETE FROM business_hours WHERE business_id=?')->execute([$businessId]);
            $db->prepare('DELETE FROM business_site_settings WHERE business_id=?')->execute([$businessId]);
            $db->prepare('DELETE FROM business_lifecycle_events WHERE business_id=?')->execute([$businessId]);
            $db->prepare('DELETE FROM businesses WHERE id=?')->execute([$businessId]);
            return ['blocked' => false, 'message' => 'Le brouillon a été supprimé.'];

        case 'unpublish':
            if (!$isOwner || $business['verification_status'] !== 'approved' || $status !== 'active') {
                return ['blocked' => true, 'message' => 'Seule une page en ligne peut être mise hors ligne.'];
            }
            $db->prepare("UPDATE businesses SET operational_status='inactive', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$businessId]);
            business_lifecycle_log($db, $businessId, $userId, $action, $status, 'inactive');
            return ['blocked' => false, 'message' => 'La page est hors ligne. Les réservations existantes sont conservées.'];

        case 'republish':
            if (!$isOwner || $business['verification_status'] !== 'approved' || $status !== 'inactive' || (int)$business['published'] === 0) {
                return ['blocked' => true, 'message' => 'Seule une page déjà publiée peut être remise en ligne.'];
            }
            $readiness = business_operational_readiness($db, $business, 'published');
            if (!$readiness['can_publish']) return ['blocked' => true, 'message' => 'Terminez les points à faire avant de remettre la page en ligne.'];
            $db->prepare("UPDATE businesses SET operational_status='active', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$businessId]);
            business_lifecycle_log($db, $businessId, $userId, $action, $status, 'active');
            return ['blocked' => false, 'message' => 'La page est de nouveau en ligne.'];

        case 'archive':
            if ($status === 'archived') return ['blocked' => true, 'message' => 'Cette entreprise est déjà archivée.'];
            $upcoming = $db->prepare("SELECT COUNT(*) FROM reservations WHERE business_id=? AND starts_at > UTC_TIMESTAMP()
                AND (status='confirmed' OR (status='pending' AND hold_expires_at > UTC_TIMESTAMP()))");
            $upcoming->execute([$businessId]);
            if ((int)$upcoming->fetchColumn() > 0) {
                return ['blocked' => true, 'message' => 'Cette entreprise a des réservations à venir. Traitez-les avant d’archiver.'];
            }
            $db->prepare("UPDATE businesses SET operational_status='archived', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$businessId]);
            business_lifecycle_log($db, $businessId, $userId, $action, $status, 'archived');
            return ['blocked' => false, 'message' => 'L’entreprise est archivée. Son historique est conservé.'];

        case 'restore':
            if ($status !== 'archived') return ['blocked' => true, 'message' => 'Seules les entreprises archivées peuvent être restaurées.'];
            $db->prepare("UPDATE businesses SET operational_status='inactive', updated_at=UTC_TIMESTAMP() WHERE id=?")->execute([$businessId]);
            business_lifecycle_log($db, $businessId, $userId, $action, $status, 'inactive');
            return ['blocked' => false, 'message' => 'L’entreprise est restaurée hors ligne. Remettez-la en ligne quand vous êtes prêt·e.'];
    }
    throw new BusinessLifecycleException('Cette action n’est pas disponible.');
}
