<?php
declare(strict_types=1);
/*
 * SYNKRA — Raccourci vers le tableau de bord statistiques (module 36).
 * Conserve uniquement un identifiant d'entreprise valide et une période connue.
 */
$query = [];
$business = $_GET['business'] ?? '';
if (is_string($business) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $business) === 1) {
    $query['business'] = strtolower($business);
}
$period = $_GET['period'] ?? '';
if (is_string($period) && in_array($period, ['30d', '90d', '12m'], true)) $query['period'] = $period;
header('Location: modules/36-analytics/dashboard.php' . ($query ? '?' . http_build_query($query) : ''), true, 302);
exit;
