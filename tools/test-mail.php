<?php
declare(strict_types=1);
/*
 * SYNKRA — Teste l'envoi d'e-mails avec les réglages du fichier .env (ligne de commande uniquement).
 *   php tools/test-mail.php destinataire@exemple.com
 * Sous XAMPP : double-cliquez sur tester-mail.bat. N'affiche jamais le mot de passe.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../backend/config/mailer.php';

$file = SYNKRA_PROJECT_ROOT . DIRECTORY_SEPARATOR . '.env';
echo "Fichier lu : {$file}" . (is_file($file) ? '' : '  <-- INTROUVABLE') . "\n";
echo 'MAIL_TRANSPORT = ' . mailer_transport() . "\n";
foreach (['MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_FROM'] as $key) echo str_pad($key, 14) . ' = ' . synkra_env($key) . "\n";
$password = synkra_env('MAIL_PASSWORD');
echo 'MAIL_PASSWORD  = ' . ($password === '' ? 'VIDE  <-- collez le code de 16 lettres juste après MAIL_PASSWORD=' : strlen($password) . ' caractères' . (strlen($password) === 16 ? ' (bon format)' : ' (un code Gmail fait 16 lettres, sans espaces)')) . "\n";
echo 'Certificats   = ' . (mailer_ca_file() ?? 'aucun trouvé') . "\n";
echo 'Extension openssl : ' . (extension_loaded('openssl') ? 'oui' : 'NON  <-- activez extension=openssl dans php.ini') . "\n\n";

if (mailer_transport() === 'log') { echo "MAIL_TRANSPORT=log : les e-mails ne partent pas, ils sont écrits dans private/mail/. Mettez MAIL_TRANSPORT=smtp.\n"; exit(1); }
$missing = mailer_missing_configuration();
if ($missing) { echo 'Réglages vides : ' . implode(', ', $missing) . "\n"; exit(1); }
$to = strtolower(trim((string)($argv[1] ?? '')));
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { echo "Adresse de test invalide.\n"; exit(2); }

echo "Envoi d'un e-mail de test à {$to} ...\n";
if (synkra_mail_send($to, 'SYNKRA - e-mail de test', "Si vous lisez ce message, l'envoi d'e-mails de SYNKRA fonctionne.")) {
    echo "[OK] Gmail a accepté l'e-mail. Regardez la boîte de réception (et les spams).\n";
    exit(0);
}
$error = mailer_last_error();
echo "[ERREUR] {$error}\n";
if (str_contains($error, 'AUTH')) echo "=> Gmail refuse le mot de passe : il faut le code de 16 lettres (mot de passe d'application), pas le mot de passe normal.\n";
exit(1);
