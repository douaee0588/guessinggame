<?php
declare(strict_types=1);

/**
 * Vraies photos des établissements sur rendez-vous : hammam et spa, studio photo, chauffeur privé.
 * Photos gardées entières avec leur fond, dans assets/<dossier>/photos/<slug>.webp.
 *
 * Pour chaque type d'établissement :
 *   place     → photo de la carte de l'établissement ;
 *   services  → [slug, motif], … : la photo d'une prestation est choisie d'après son nom,
 *               puis sa description (texte sans accents, en minuscules). L'ordre compte ;
 *   galleries → titre => [[photo, nom, phrase], …], montrées sous la liste des prestations.
 * Un type absent garde ses icônes.
 */

/** Réglages des photos : ceux de l'établissement s'il a les siens, sinon ceux de son type, ou null. */
function appt_photo_set(string $typeKey, string $businessId = ''): ?array
{
    return APPT_BUSINESS_PHOTOS[strtolower($businessId)] ?? APPT_PLACE_PHOTOS[$typeKey] ?? null;
}

/** Chemin depuis la racine d'une photo du type, si le fichier existe. */
function appt_photo_path(array $set, string $slug): ?string
{
    return photo_existing($set['dir'] . $slug . '.webp');
}

/** Photo de la carte de l'établissement, ou null. */
function appt_place_photo(string $typeKey, string $businessId = ''): ?string
{
    if (($sent = business_media_cover($businessId)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $set = appt_photo_set($typeKey, $businessId);
    return $set ? appt_photo_path($set, $set['place']) : null;
}

/** Photo d'une prestation d'après son nom, puis sa description, ou null. */
function appt_service_photo(string $typeKey, array $service, string $businessId = ''): ?string
{
    if (($sent = business_media_offer('service', $service['id'] ?? 0)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $set = appt_photo_set($typeKey, $businessId);
    if (!$set) return null;
    foreach ([photo_plain_text((string)$service['name']), photo_plain_text((string)($service['description'] ?? ''))] as $text) {
        foreach ($set['services'] as [$slug, $pattern]) {
            if (preg_match($pattern, $text) === 1 && ($path = appt_photo_path($set, $slug))) return $path;
        }
    }
    return null;
}

/** Les galeries du type (lieux, produits…), en HTML. */
function appt_galleries(string $typeKey, string $businessId = ''): string
{
    if (!business_media_uses_library($businessId) || business_media_gallery($businessId) !== []) return ''; // sa propre galerie s'affiche en bas de page
    $set = appt_photo_set($typeKey, $businessId);
    if (!$set) return '';
    return photo_galleries_html($set['galleries'], static fn(string $slug): ?string => appt_photo_path($set, $slug));
}
