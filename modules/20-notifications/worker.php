<?php
declare(strict_types=1);

/**
 * Module 20 — Travailleur d'envoi, en ligne de commande uniquement.
 *
 *   php modules/20-notifications/worker.php
 *
 * À lancer toutes les 5 minutes :
 *   Linux (cron)        : *\/5 * * * * cd /chemin/synkra && php modules/20-notifications/worker.php
 *   Windows (XAMPP)     : Planificateur de tâches → C:\xampp\php\php.exe
 *                         arguments : C:\xampp\htdocs\syynkra\modules\20-notifications\worker.php
 *
 * Étapes : 1) remet en file les envois bloqués, 2) crée les rappels dus,
 *          3) envoie les messages de la file.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../_core/bootstrap.php';

$lock = fopen(sys_get_temp_dir() . '/synkra-notifications-worker.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDOUT, "Un autre worker est déjà en cours.\n");
    exit(0);
}

$db = auth_db();
$released = notifications_release_stuck($db);
$reminders = notifications_schedule_reminders($db) + day_before_schedule($db);
$stats = notifications_process_queue($db, notifications_default_senders(), 100);

fwrite(STDOUT, sprintf("[%s] débloqués: %d · rappels créés: %d · envoyés: %d · à réessayer: %d · échecs définitifs: %d\n",
    gmdate('Y-m-d H:i:s'), $released, $reminders, $stats['sent'], $stats['retried'], $stats['failed']));
