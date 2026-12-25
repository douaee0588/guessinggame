<?php
// Répond 0 si Apache ouvre déjà ce dossier (http://localhost/syynkra/up), sinon 1. Utilisé par lancer.bat.
$url = 'http://localhost/' . rawurlencode($argv[1] ?? '') . '/up';
$page = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]]));
exit($page !== false && str_contains($page, 'Application up') ? 0 : 1);
