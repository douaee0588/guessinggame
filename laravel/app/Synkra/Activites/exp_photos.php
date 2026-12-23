<?php
declare(strict_types=1);

/**
 * Vraies photos des cours de cuisine et des excursions.
 * Photos dans assets/experiences/photos/<slug>.webp, gardées entières avec leur fond.
 *
 * Pour chaque type d'activité :
 *   place      → photo de la carte de l'organisateur ;
 *   activities → [slug, motif], … : la photo d'une activité est choisie d'après son titre, puis
 *                sa description (texte sans accents, en minuscules). L'ordre compte ; « /./ » sert
 *                de photo par défaut ;
 *   galleries  → titre => [[slug, nom, phrase], …], montrées sous les activités.
 */

/** Chemins des photos du repas d'une excursion (vide s'il n'y en a pas). */
function exp_meal_photos(array $experience): array
{
    return array_values(array_filter(array_map('exp_photo_path', EXP_MEAL_PHOTOS[(string)$experience['title']] ?? [])));
}

/** Les photos à utiliser : celles de l'entreprise si elle en a, sinon celles du type. */
function exp_photo_set(string $typeKey, ?string $businessId = null): ?array
{
    if ($businessId !== null && isset(EXP_BUSINESS_PHOTOS[$businessId])) return EXP_BUSINESS_PHOTOS[$businessId];
    return EXP_PHOTOS[$typeKey] ?? null;
}

function exp_photo_path(string $slug): ?string
{
    return photo_existing('assets/experiences/photos/' . $slug . '.webp');
}

/** Photo de la carte de l'organisateur, ou null. */
function exp_place_photo(string $typeKey, ?string $businessId = null): ?string
{
    if (($sent = business_media_cover($businessId)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $set = exp_photo_set($typeKey, $businessId);
    return $set ? exp_photo_path($set['place']) : null;
}

/** Photo d'une activité d'après son titre, puis sa description, ou null. */
function exp_activity_photo(string $typeKey, array $experience, ?string $businessId = null): ?string
{
    if (($sent = business_media_offer('experience', $experience['id'] ?? 0)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $set = exp_photo_set($typeKey, $businessId);
    if (!$set) return null;
    foreach ([photo_plain_text((string)$experience['title']), photo_plain_text((string)($experience['description'] ?? ''))] as $text) {
        foreach ($set['activities'] as [$slug, $pattern]) {
            if ($pattern !== '/./' && preg_match($pattern, $text) === 1) return exp_photo_path($slug);
        }
    }
    foreach ($set['activities'] as [$slug, $pattern]) {
        if ($pattern === '/./') return exp_photo_path($slug);
    }
    return null;
}

/** Les galeries du type, en HTML. */
function exp_galleries(string $typeKey, ?string $businessId = null): string
{
    if (!business_media_uses_library($businessId) || business_media_gallery($businessId) !== []) return ''; // sa propre galerie s'affiche en bas de page
    return photo_galleries_html(exp_photo_set($typeKey, $businessId)['galleries'] ?? [], 'exp_photo_path');
}
