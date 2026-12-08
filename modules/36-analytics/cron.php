<?php
declare(strict_types=1);

/**
 * Module 36 — Calcul nocturne de l'historique business_daily_stats (ligne de commande).
 *
 *   php modules/36-analytics/cron.php                → recalcule hier (UTC)
 *   php modules/36-analytics/cron.php 2026-11-01 30  → 30 jours à partir du 1er novembre
 *
 * À planifier une fois par nuit (cron Linux ou Planificateur de tâches Windows).
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/analytics.php';

$start = $argv[1] ?? gmdate('Y-m-d', strtotime('-1 day'));
$days = max(1, min(366, (int)($argv[2] ?? 1)));
$db = auth_db();
$day = new DateTimeImmutable($start, new DateTimeZone('UTC'));
for ($i = 0; $i < $days; $i++) {
    $date = $day->modify("+{$i} days")->format('Y-m-d');
    $rows = analytics_rebuild_day($db, $date);
    fwrite(STDOUT, "{$date} : {$rows} ligne(s)\n");
}
