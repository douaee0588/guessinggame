<?php
declare(strict_types=1);

/**
 * SYNKRA — envoi des e-mails par le système Mail de Laravel (réglages MAIL_* du fichier .env).
 * MAIL_MAILER=log écrit les messages dans storage/logs/laravel.log au lieu de les envoyer.
 */

use App\Mail\SynkraMessage;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

/** Réglages manquants dans .env (liste vide = l'envoi est configuré). */
function mailer_missing_configuration(): array
{
    if (config('mail.default') !== 'smtp') return [];
    $missing = [];
    foreach (['MAIL_HOST' => 'mail.mailers.smtp.host', 'MAIL_PORT' => 'mail.mailers.smtp.port', 'MAIL_USERNAME' => 'mail.mailers.smtp.username',
        'MAIL_PASSWORD' => 'mail.mailers.smtp.password', 'MAIL_FROM_ADDRESS' => 'mail.from.address'] as $name => $key) {
        if ((string)config($key) === '') $missing[] = $name;
    }
    return $missing;
}

/** Envoie un e-mail. Renvoie true si le serveur l'a accepté. */
function synkra_mail_send(string $to, string $subject, string $text, ?string $html = null): bool
{
    $to = strtolower(trim($to));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || mailer_missing_configuration()) return false;
    try {
        mailer_use_ca_file();
        Mail::to($to)->send(new SynkraMessage($subject, address_readable_text($text), $html === null ? null : address_readable_text($html)));
        return true;
    } catch (Throwable $e) {
        error_log('SYNKRA SMTP: ' . $e->getMessage());
        return false;
    }
}

/** PHP sous XAMPP (Windows) n'a souvent aucun certificat racine configuré : on prend celui fourni avec XAMPP. */
function mailer_use_ca_file(): void
{
    if ((string)ini_get('openssl.cafile') !== '') return;
    $transport = Mail::mailer()->getSymfonyTransport();
    if (!$transport instanceof EsmtpTransport || !($stream = $transport->getStream()) instanceof SocketStream) return;
    foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem'] as $path) {
        if (!is_file($path)) continue;
        $options = $stream->getStreamOptions();
        $options['ssl']['cafile'] = $path;
        $stream->setStreamOptions($options);
        return;
    }
}

/** Gabarit HTML commun (resources/views/emails/message.blade.php). Les paragraphes sont échappés par Blade. */
function mailer_html_layout(string $title, array $paragraphs, ?string $buttonLabel = null, ?string $buttonUrl = null): string
{
    return view('emails.message', compact('title', 'paragraphs', 'buttonLabel', 'buttonUrl'))->render();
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
    $link = synkra_app_url(platform_auth_url(route('verify-email'), $theme, $next, ['token' => $token, 'business' => $business]));
    $name = trim($firstName) !== '' ? trim($firstName) : '';
    $text = "Bonjour {$name},\n\nConfirmez votre adresse e-mail pour activer votre compte SYNKRA :\n{$link}\n\n"
        . "Ce lien expire dans 24 heures. Si vous n’avez pas créé de compte, ignorez cet e-mail.\n\n— SYNKRA";
    $html = mailer_html_layout('Confirmez votre adresse e-mail', [
        'Bonjour ' . $name . ',',
        'Confirmez votre adresse e-mail pour activer votre compte SYNKRA. Ce lien expire dans 24 heures.',
    ], 'Confirmer mon e-mail', $link);
    $sent = synkra_mail_send($email, 'Confirmez votre adresse e-mail SYNKRA', $text, $html);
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
