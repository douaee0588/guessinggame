<?php
declare(strict_types=1);

/**
 * Module 15 — Favoris : fonctions métier.
 * Un favori vise une entreprise entière (resource_id = 0) ou une ressource précise.
 * Seules les entreprises publiées (approuvées) peuvent être ajoutées.
 */

const FAVORITES_MAX_PER_USER = 200;

/**
 * Trouve l'entreprise publique (et la ressource active, si donnée).
 * @return array{business_id:int, resource_id:int}
 */
function favorites_resolve_target(PDO $db, string $businessPublicId, ?string $resourcePublicId): array
{
    if (!module_is_uuid($businessPublicId)) throw new ModuleException('Entreprise introuvable.', 404);
    $business = $db->prepare("SELECT id FROM businesses WHERE public_id = ? AND verification_status = 'approved'
        AND operational_status IN ('active','inactive')");
    $business->execute([strtolower($businessPublicId)]);
    $businessId = (int)$business->fetchColumn();
    if ($businessId === 0) throw new ModuleException('Entreprise introuvable.', 404);

    $resourceId = 0;
    if ($resourcePublicId !== null && $resourcePublicId !== '') {
        if (!module_is_uuid($resourcePublicId)) throw new ModuleException('Espace introuvable.', 404);
        $resource = $db->prepare("SELECT id FROM resources WHERE public_id = ? AND business_id = ? AND status = 'active'");
        $resource->execute([strtolower($resourcePublicId), $businessId]);
        $resourceId = (int)$resource->fetchColumn();
        if ($resourceId === 0) throw new ModuleException('Espace introuvable.', 404);
    }
    return ['business_id' => $businessId, 'resource_id' => $resourceId];
}

/** Ajoute ou retire le favori. Renvoie true si l'élément est maintenant en favori. */
function favorites_toggle(PDO $db, int $userId, string $businessPublicId, ?string $resourcePublicId): bool
{
    $target = favorites_resolve_target($db, $businessPublicId, $resourcePublicId);
    $delete = $db->prepare('DELETE FROM user_favorites WHERE user_id = ? AND business_id = ? AND resource_id = ?');
    $delete->execute([$userId, $target['business_id'], $target['resource_id']]);
    if ($delete->rowCount() > 0) return false;

    $count = $db->prepare('SELECT COUNT(*) FROM user_favorites WHERE user_id = ?');
    $count->execute([$userId]);
    if ((int)$count->fetchColumn() >= FAVORITES_MAX_PER_USER) {
        throw new ModuleException('Vous avez atteint la limite de ' . FAVORITES_MAX_PER_USER . ' favoris.');
    }
    $db->prepare('INSERT IGNORE INTO user_favorites (user_id, business_id, resource_id) VALUES (?, ?, ?)')
        ->execute([$userId, $target['business_id'], $target['resource_id']]);
    return true;
}

function favorites_is_favorite(PDO $db, int $userId, int $businessId, int $resourceId = 0): bool
{
    $query = $db->prepare('SELECT 1 FROM user_favorites WHERE user_id = ? AND business_id = ? AND resource_id = ?');
    $query->execute([$userId, $businessId, $resourceId]);
    return (bool)$query->fetchColumn();
}

/** Favoris de l'utilisateur ; les entreprises dépubliées sont signalées mais gardées. @return list<array> */
function favorites_list(PDO $db, int $userId): array
{
    $query = $db->prepare("SELECT f.created_at, b.public_id AS business_public_id, " . CLIENT_SHOP_NAME . " AS display_name, COALESCE(r.city, b.city) AS city,
            (SELECT type_key FROM business_types WHERE id = b.business_type_id) AS type_key,
            (b.verification_status = 'approved' AND b.operational_status = 'active') AS is_available,
            r.public_id AS resource_public_id, r.name AS resource_name, r.price, r.pricing_unit, r.currency,
            (r.id IS NULL OR r.status = 'active') AS resource_available
        FROM user_favorites f
        INNER JOIN businesses b ON b.id = f.business_id
        LEFT JOIN resources r ON r.id = f.resource_id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC");
    $query->execute([$userId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Nombre de personnes qui ont mis l'entreprise en favori (pour les statistiques). */
function favorites_count_for_business(PDO $db, int $businessId): int
{
    $query = $db->prepare('SELECT COUNT(DISTINCT user_id) FROM user_favorites WHERE business_id = ?');
    $query->execute([$businessId]);
    return (int)$query->fetchColumn();
}

/** Bouton prêt à inclure dans une page (ex. templates/reservation-site.php). */
function favorites_button(bool $isFavorite, string $businessPublicId, ?string $resourcePublicId, string $toggleUrl): string
{
    return '<form method="post" action="' . module_h($toggleUrl) . '" class="module-inline">'
        . module_form_tokens()
        . '<input type="hidden" name="return" value="shop"><input type="hidden" name="business" value="' . module_h($businessPublicId) . '">'
        . ($resourcePublicId ? '<input type="hidden" name="resource" value="' . module_h($resourcePublicId) . '">' : '')
        . '<button type="submit" class="module-heart' . ($isFavorite ? ' is-on' : '') . '" aria-pressed="' . ($isFavorite ? 'true' : 'false') . '">'
        . module_icon('heart') . '<span>' . ($isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris') . '</span></button></form>';
}
