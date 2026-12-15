<?php
declare(strict_types=1);

/**
 * Module 14 — API publique des avis d'une entreprise (lecture seule, JSON).
 *
 *   GET modules/14-reviews/api.php?business=<uuid>&page=1
 *
 * Réponse : { business, summary: {average, count, distribution}, reviews: [...], page, has_more }
 * Utilisable par le site public de l'entreprise (fetch) ou un widget externe.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/reviews.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    module_json(405, ['error' => 'Méthode non autorisée.']);
}

try {
    $db = auth_db();
    $business = reviews_public_business($db, module_input($_GET, 'business') ?? '');
    if (!$business) module_json(404, ['error' => 'Entreprise introuvable.']);
    $page = module_page_number($_GET);
    $perPage = 10;
    $summary = reviews_summary($db, (int)$business['id']);
    $reviews = reviews_public_list($db, (int)$business['id'], $page, $perPage);
    module_json(200, [
        'business' => ['id' => $business['public_id'], 'name' => $business['display_name']],
        'summary' => $summary,
        'reviews' => $reviews,
        'page' => $page,
        'has_more' => $page * $perPage < $summary['count'],
    ], 'public, max-age=60');
} catch (Throwable $e) {
    error_log('SYNKRA reviews API failed.');
    module_json(503, ['error' => 'Les avis sont temporairement indisponibles.']);
}
