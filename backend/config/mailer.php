<?php
declare(strict_types=1);

/**
 * Envoi d'e-mails par SMTP, sans bibliothèque externe.
 *
 * .env :
 *   MAIL_TRANSPORT=smtp   (par défaut) — MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM, MAIL_FROM_NAME
 *                          Port 587 : STARTTLS ; port 465 : TLS direct. Gmail : utilisez un « mot de passe d'application ».
 *   MAIL_TRANSPORT=log    (développement) — les messages sont écrits dans private/mail/ au lieu d'être envoyés.
 */

require_once __DIR__ . '/auth.php';

function mailer_transport(): string
{
    return strtolower(synkra_env('MAIL_TRANSPORT', 'smtp')) === 'log' ? 'log' : 'smtp';
}

/** Réglages manquants dans .env (liste vide = l'envoi est configuré). */
function mailer_missing_configuration(): array
{
    if (mailer_transport() === 'log') return [];
    $missing = [];
    foreach (['MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_FROM'] as $key) {
        if (synkra_env($key) === '') $missing[] = $key;
    }
    return $missing;
}

function mailer_clean_header(string $value): string
{
    return trim(preg_replace('/[\r\n\t\x00]+/', ' ', $value) ?? '');
}

function mailer_encode_header(string $value): string
{
    $value = mailer_clean_header($value);
    return preg_match('/[^\x20-\x7E]/', $value) === 1 ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
}

/** Message MIME complet (texte + HTML facultatif). */
function mailer_build_message(string $to, string $subject, string $text, ?string $html): string
{
    $from = mailer_clean_header(synkra_env('MAIL_FROM', synkra_env('MAIL_USERNAME', 'no-reply@localhost')));
    $fromName = synkra_env('MAIL_FROM_NAME', 'SYNKRA');
    $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
    $headers = [
        'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
        'From: ' . mailer_encode_header($fromName) . ' <' . $from . '>',
        'To: <' . mailer_clean_header($to) . '>',
        'Subject: ' . mailer_encode_header($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Auto-Submitted: auto-generated',
    ];
    $textPart = chunk_split(base64_encode(str_replace(["\r\n", "\r"], "\n", $text)), 76, "\r\n");
    if ($html === null) {
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        return implode("\r\n", $headers) . "\r\n\r\n" . $textPart;
    }
    $boundary = 'synkra-' . bin2hex(random_bytes(10));
    $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
    return implode("\r\n", $headers) . "\r\n\r\n"
        . '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $textPart
        . '--' . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html), 76, "\r\n")
        . '--' . $boundary . "--\r\n";
}

/**
 * Envoie un e-mail. Renvoie true si le serveur l'a accepté.
 * Signature attendue par modules/20-notifications : synkra_mail_send($to, $subject, $textBody).
 */
function synkra_mail_send(string $to, string $subject, string $text, ?string $html = null): bool
{
    $to = strtolower(mailer_clean_header($to));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $message = mailer_build_message($to, $subject, $text, $html);

    if (mailer_transport() === 'log') {
        $dir = SYNKRA_PROJECT_ROOT . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'mail';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) return false;
        $file = $dir . DIRECTORY_SEPARATOR . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
        return file_put_contents($file, $message, LOCK_EX) !== false;
    }
    if (mailer_missing_configuration()) return false;
    return mailer_smtp_send($to, $message);
}

/** Dernière erreur SMTP (pour le diagnostic local tools/test-mail.php). */
function mailer_last_error(?string $set = null): string
{
    static $last = '';
    if ($set !== null) {
        $last = $set;
        error_log('SYNKRA SMTP: ' . $set);
    }
    return $last;
}

/**
 * Certificats racine pour vérifier le serveur SMTP. PHP sous XAMPP (Windows) n'en a souvent aucun
 * de configuré : on prend MAIL_CA_FILE, sinon openssl.cafile, sinon le fichier fourni avec XAMPP.
 */
function mailer_ca_file(): ?string
{
    $candidates = [synkra_env('MAIL_CA_FILE'), (string)ini_get('openssl.cafile'), (string)ini_get('curl.cainfo')];
    $phpDir = dirname(PHP_BINARY);
    foreach ([$phpDir . '/extras/ssl/cacert.pem', dirname($phpDir) . '/apache/bin/curl-ca-bundle.crt',
        'C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem'] as $path) $candidates[] = $path;
    foreach ($candidates as $path) {
        if ($path !== '' && is_file($path) && is_readable($path)) return $path;
    }
    return null;
}

function mailer_smtp_send(string $to, string $message): bool
{
    mailer_last_error('');
    $host = synkra_env('MAIL_HOST');
    $port = (int)synkra_env('MAIL_PORT', '587');
    $implicitTls = $port === 465 || strtolower(synkra_env('MAIL_ENCRYPTION')) === 'ssl';
    $ssl = ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host];
    $caFile = mailer_ca_file();
    if ($caFile !== null) $ssl['cafile'] = $caFile;
    $context = stream_context_create(['ssl' => $ssl]);
    $socket = @stream_socket_client(($implicitTls ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $error, 15, STREAM_CLIENT_CONNECT, $context);
    if (!is_resource($socket)) {
        mailer_last_error("connexion à {$host}:{$port} impossible ({$error})");
        return false;
    }
    stream_set_timeout($socket, 20);
    $read = static function () use ($socket): array {
        $lines = '';
        while (($line = fgets($socket, 1024)) !== false) {
            $lines .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return [(int)substr($lines, 0, 3), $lines];
    };
    $send = static function (string $command, array $expected) use ($socket, $read): bool {
        fwrite($socket, $command . "\r\n");
        [$code, $reply] = $read();
        if (!in_array($code, $expected, true)) {
            $what = strtok($command, ' ');
            if (!in_array($what, ['EHLO', 'STARTTLS', 'AUTH', 'MAIL', 'RCPT', 'DATA', 'QUIT'], true)) $what = 'AUTH (identifiant ou mot de passe)';
            mailer_last_error("le serveur a refusé {$what} ({$code}) : " . trim(substr($reply, 0, 200)));
            return false;
        }
        return true;
    };
    try {
        [$code] = $read();
        if ($code !== 220) { mailer_last_error("réponse inattendue du serveur ({$code})"); return false; }
        $hostname = preg_replace('/[^A-Za-z0-9.\-]/', '', (string)($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
        if (!$send('EHLO ' . $hostname, [250])) return false;
        if (!$implicitTls) {
            if (!$send('STARTTLS', [220])) return false;
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                $detail = function_exists('openssl_error_string') ? (string)openssl_error_string() : '';
                mailer_last_error('connexion sécurisée (TLS) impossible' . ($caFile === null ? ' : aucun fichier de certificats trouvé (réglez MAIL_CA_FILE)' : " avec {$caFile}") . ($detail !== '' ? " — {$detail}" : ''));
                return false;
            }
            if (!$send('EHLO ' . $hostname, [250])) return false;
        }
        if (!$send('AUTH LOGIN', [334])) return false;
        if (!$send(base64_encode(synkra_env('MAIL_USERNAME')), [334])) return false;
        if (!$send(base64_encode(synkra_env('MAIL_PASSWORD')), [235])) return false;
        $from = mailer_clean_header(synkra_env('MAIL_FROM', synkra_env('MAIL_USERNAME')));
        if (!$send('MAIL FROM:<' . $from . '>', [250])) return false;
        if (!$send('RCPT TO:<' . $to . '>', [250, 251])) return false;
        if (!$send('DATA', [354])) return false;
        // « Dot-stuffing » : une ligne qui commence par un point en reçoit un second.
        $body = preg_replace('/^\./m', '..', $message) ?? $message;
        if (!$send($body . "\r\n.", [250])) return false;
        $send('QUIT', [221]);
        return true;
    } finally {
        fclose($socket);
    }
}

/** Gabarit HTML commun aux e-mails SYNKRA. Les valeurs de $paragraphs doivent être déjà échappées. */
function mailer_html_layout(string $title, array $paragraphs, ?string $buttonLabel = null, ?string $buttonUrl = null): string
{
    $body = '';
    foreach ($paragraphs as $paragraph) $body .= '<p style="margin:0 0 16px;line-height:1.6;color:#2f4e7c">' . $paragraph . '</p>';
    if ($buttonLabel !== null && $buttonUrl !== null) {
        $body .= '<p style="margin:28px 0"><a href="' . auth_h($buttonUrl) . '" style="display:inline-block;background:#e8ac33;color:#0b1424;'
            . 'text-decoration:none;padding:14px 26px;border-radius:999px;font-weight:600">' . auth_h($buttonLabel) . '</a></p>'
            . '<p style="margin:0 0 16px;font-size:13px;color:#737f90;word-break:break-all">' . auth_h($buttonUrl) . '</p>';
    }
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>'
        . '<body style="margin:0;background:#fbf8f1;font-family:Segoe UI,Helvetica,Arial,sans-serif">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">'
        . '<table role="presentation" width="100%" style="max-width:560px;background:#fff;border-radius:20px;padding:36px" cellpadding="0" cellspacing="0"><tr><td>'
        . '<p style="margin:0 0 24px;font-weight:800;letter-spacing:.2em;color:#e8ac33">SYNKRA</p>'
        . '<h1 style="margin:0 0 20px;font-size:24px;color:#17253c">' . auth_h($title) . '</h1>' . $body
        . '</td></tr></table><p style="font-size:12px;color:#939dad;margin-top:20px">You receive this email because of activity on your SYNKRA account.</p>'
        . '</td></tr></table></body></html>';
}

/**
 * Lien de vérification d'adresse e-mail. Lève une exception si l'envoi échoue
 * (les pages l'attrapent et affichent ce qui manque dans la configuration).
 */
function send_verification_email(string $email, string $firstName, string $token, string $theme = 'coworking', string $next = '',
    string $business = '', ?PDO $db = null, ?int $userId = null): void
{
    $missing = mailer_missing_configuration();
    if ($missing) throw new RuntimeException('Email delivery is not configured.');
    $link = synkra_app_url(platform_auth_url('verify-email.php', $theme, $next, ['token' => $token, 'business' => $business]));
    $name = trim($firstName) !== '' ? trim($firstName) : 'there';
    $text = "Hello {$name},\n\nConfirm your email address to activate your SYNKRA account:\n{$link}\n\n"
        . "This link expires in 24 hours. If you did not create an account, you can ignore this email.\n\n— SYNKRA";
    $html = mailer_html_layout('Confirm your email address', [
        'Hello ' . auth_h($name) . ',',
        'Confirm your email address to activate your SYNKRA account. This link expires in 24 hours.',
    ], 'Verify my email', $link);
    $sent = synkra_mail_send($email, 'Confirm your SYNKRA email address', $text, $html);
    if ($db instanceof PDO) synkra_email_log($db, 'email_verification', $email, $userId, $sent ? 'sent' : 'failed');
    if (!$sent) throw new RuntimeException('The verification email could not be delivered.');
}

/** Journal d'envoi (sans contenu ; l'adresse est hachée). */
function synkra_email_log(PDO $db, string $key, ?string $recipient, ?int $userId, string $status, ?string $error = null): void
{
    try {
        $db->prepare('INSERT INTO email_delivery_log (message_key, recipient_hash, user_id, status, error_message) VALUES (?, ?, ?, ?, ?)')
            ->execute([substr($key, 0, 60), $recipient === null ? null : hash('sha256', strtolower($recipient)), $userId, $status,
                $error === null ? null : substr($error, 0, 255)]);
    } catch (Throwable $e) {
        error_log('SYNKRA email log failed.');
    }
}
