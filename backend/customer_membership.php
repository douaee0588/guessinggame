<?php
declare(strict_types=1);

/**
 * Clients d'une entreprise : un compte client SYNKRA s'inscrit auprès de chaque entreprise
 * dont il veut réserver les espaces (table business_customers).
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/business_publication.php';

/**
 * Entreprise vue par un client. $acceptingOnly = true : seulement si elle accepte de nouveaux clients
 * (approuvée, en ligne, site publié, propriétaire actif).
 */
function business_customer_lookup(PDO $db, string $publicId, bool $acceptingOnly): ?array
{
    $publicId = strtolower(trim($publicId));
    if (!business_publication_valid_id($publicId)) return null;
    $sql = "SELECT b.id, b.public_id, b.display_name, b.description, b.city, b.time_zone, b.verification_status, b.operational_status,
            b.template_key, ps.published_settings_json, ps.published_at
        FROM businesses b
        LEFT JOIN business_published_sites ps ON ps.business_id=b.id
        WHERE b.public_id=? AND b.verification_status IN ('approved','suspended') AND b.operational_status<>'archived'";
    if ($acceptingOnly) {
        $sql .= " AND b.verification_status='approved' AND b.operational_status='active' AND ps.business_id IS NOT NULL
            AND EXISTS (SELECT 1 FROM users u WHERE u.id=b.owner_user_id AND u.status='active' AND u.deleted_at IS NULL)";
    }
    $query = $db->prepare($sql . ' LIMIT 1');
    $query->execute([$publicId]);
    $business = $query->fetch();
    if (!$business) return null;
    $business['id'] = (int)$business['id'];
    return $business;
}

function business_customer_status(PDO $db, int $userId, int $businessId): ?string
{
    $query = $db->prepare('SELECT status FROM business_customers WHERE user_id=? AND business_id=? LIMIT 1');
    $query->execute([$userId, $businessId]);
    $status = $query->fetchColumn();
    return is_string($status) ? $status : null;
}

function business_customer_is_active_member(PDO $db, int $userId, int $businessId): bool
{
    return business_customer_status($db, $userId, $businessId) === 'active';
}

/** Inscrit le client (dans une transaction). Lève DomainException avec un message affichable. */
function business_customer_enroll(PDO $db, int $userId, int $businessId): void
{
    $account = $db->prepare("SELECT u.id FROM users u INNER JOIN user_roles r ON r.user_id=u.id AND r.role_code='client' AND r.revoked_at IS NULL
        WHERE u.id=? AND u.status='active' AND u.email_verified_at IS NOT NULL AND u.deleted_at IS NULL LIMIT 1 FOR UPDATE");
    $account->execute([$userId]);
    if (!$account->fetchColumn()) throw new DomainException('An active, verified customer account is required.');

    $business = $db->prepare("SELECT b.id, b.owner_user_id FROM businesses b INNER JOIN business_published_sites ps ON ps.business_id=b.id
        WHERE b.id=? AND b.verification_status='approved' AND b.operational_status='active' LIMIT 1 FOR UPDATE");
    $business->execute([$businessId]);
    $row = $business->fetch();
    if (!$row) throw new DomainException('This business is not currently accepting customer registrations.');
    if ((int)$row['owner_user_id'] === $userId) throw new DomainException('Business owners cannot register as customers of their own business.');

    $current = $db->prepare('SELECT status FROM business_customers WHERE business_id=? AND user_id=? LIMIT 1 FOR UPDATE');
    $current->execute([$businessId, $userId]);
    $status = $current->fetchColumn();
    if ($status === 'suspended') throw new DomainException('Your membership is not active. Contact this business for assistance.');
    if ($status === 'active') return;
    if ($status === 'left') {
        $db->prepare("UPDATE business_customers SET status='active', registered_at=UTC_TIMESTAMP() WHERE business_id=? AND user_id=?")
            ->execute([$businessId, $userId]);
        return;
    }
    $db->prepare("INSERT INTO business_customers (business_id, user_id, status, registered_at) VALUES (?, ?, 'active', UTC_TIMESTAMP())")
        ->execute([$businessId, $userId]);
}

/** Page où envoyer un client connecté qui arrive depuis le site d'une entreprise. */
function business_customer_auth_destination(PDO $db, int $userId, string $businessPublicId): string
{
    $business = business_customer_lookup($db, $businessPublicId, false);
    if (!$business) return 'platform.php';
    $encoded = rawurlencode((string)$business['public_id']);
    if (!business_customer_is_active_member($db, $userId, (int)$business['id'])) {
        $roles = auth_active_roles_for_user_id($db, $userId);
        return in_array('client', $roles, true) ? 'business-customer-enroll.php?business=' . $encoded : 'site.php?business=' . $encoded;
    }
    $online = $business['verification_status'] === 'approved' && $business['operational_status'] === 'active' && !empty($business['published_settings_json']);
    return $online ? 'site.php?business=' . $encoded : 'reservations.php?business=' . $encoded;
}
