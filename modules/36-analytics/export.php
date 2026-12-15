<?php
declare(strict_types=1);

/**
 * Module 36 — Export CSV des statistiques (mois + espaces) pour Excel.
 *   export.php?business=<uuid>&period=30d|90d|12m
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/analytics.php';

$user = module_require_user();
$db = auth_db();
[, $business] = module_select_business($db, (int)$user['id'], ['manager', 'accountant']);
if (!$business) auth_redirect('dashboard.php');

$period = analytics_period(module_input($_GET, 'period') ?? '30d');
$currency = analytics_currency($db, $business['id']);
module_audit($db, (int)$user['id'], $business['id'], 'analytics.exported', 'business', $business['id'], ['period' => $period['key']]);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="statistiques-' . gmdate('Y-m-d') . '.csv"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
$cell = static fn($v): string => ($s = (string)$v) !== '' && in_array($s[0], ['=', '+', '-', '@'], true) ? "'" . $s : $s;

fputcsv($out, ['Chiffre d’affaires confirmé par mois (' . $currency . ')'], ';');
fputcsv($out, ['Mois', 'Réservations confirmées', 'Chiffre d’affaires'], ';');
foreach (analytics_monthly($db, $business['id'], $currency) as $m) {
    fputcsv($out, [$m['month'], $m['reservations'], number_format($m['revenue'], 2, ',', '')], ';');
}
fputcsv($out, [], ';');
fputcsv($out, ['Espaces — ' . $period['label']], ';');
fputcsv($out, ['Espace', 'Réservations', 'Confirmées', 'Heures réservées', 'Chiffre d’affaires'], ';');
foreach (analytics_top_resources($db, $business['id'], $period, $currency, 500) as $r) {
    fputcsv($out, [$cell($r['name']), $r['reservations'], $r['confirmed'], number_format((int)$r['booked_minutes'] / 60, 1, ',', ''),
        number_format((float)$r['revenue'], 2, ',', '')], ';');
}
fclose($out);
