<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('synkra:rappels', function () {
    $db = auth_db();
    notifications_release_stuck($db);
    $created = notifications_schedule_reminders($db) + day_before_schedule($db);
    if (mailer_missing_configuration()) { $this->warn("Rappels créés : {$created}. Les e-mails ne sont pas configurés : rien n’est envoyé."); return; }
    $stats = notifications_process_queue($db, notifications_default_senders(), 100);
    $this->info("Rappels créés : {$created} · messages envoyés : {$stats['sent']} · à réessayer : {$stats['retried']} · échecs : {$stats['failed']}");
})->purpose('Prépare les rappels de réservation et envoie les messages en attente')->hourly();
