<?php
declare(strict_types=1);

/**
 * Module 20 — Modèles de messages et expéditeurs par canal.
 *
 * BRANCHEMENT À FAIRE (une seule fois) :
 *
 *  E-mail   : définissez dans backend/config/mailer.php une fonction
 *               synkra_mail_send(string $to, string $subject, string $textBody): bool
 *             qui utilise votre configuration SMTP existante.
 *  SMS      : définissez synkra_sms_send(string $phoneE164, string $text): string
 *             (renvoie l'identifiant du message chez le prestataire).
 *  WhatsApp : définissez synkra_whatsapp_send(string $phoneE164, string $templateKey, array $variables): string
 *             (WhatsApp Business impose des modèles de message validés à l'avance).
 *
 * Tant qu'une fonction n'existe pas, le canal échoue proprement : le message
 * reste dans la file avec l'erreur « non configuré » et est réessayé plus tard.
 * Rien n'est envoyé par un autre moyen.
 */

/**
 * Modèles : {variable} est remplacé par la valeur du payload (texte brut, jamais de HTML).
 * @return array<string, array{subject:string, text:string}>
 */
function notifications_templates(): array
{
    return [
        'reservation_reminder' => [
            'subject' => 'Rappel : {resource} chez {business}',
            'text' => "Bonjour,\n\nPetit rappel : votre réservation « {resource} » chez {business} commence le {date}.\n\nÀ bientôt sur SYNKRA.",
        ],
        'reservation_confirmed' => ['subject' => '{title}', 'text' => "{body}"],
        'reservation_refused' => ['subject' => '{title}', 'text' => "{body}"],
        'reservation_tomorrow' => ['subject' => '{title}', 'text' => "{body}"],
        'review_request' => ['subject' => '{title}', 'text' => "{body}"],
        'review_reply' => ['subject' => '{title}', 'text' => "{body}"],
        'waitlist_spot' => ['subject' => '{title}', 'text' => "{body}"],
        'new_reservation_request' => ['subject' => '{title}', 'text' => "{body}"],
        'new_review' => ['subject' => '{title}', 'text' => "{body}"],
        'marketing' => ['subject' => '{title}', 'text' => "{body}\n\nPour ne plus recevoir ces messages, modifiez vos préférences de notification dans votre compte SYNKRA."],
    ];
}

/** @return array{subject:string, text:string, template:string, variables:array<string,string>} */
function notifications_render_template(string $templateKey, array $payload): array
{
    $template = notifications_templates()[$templateKey] ?? throw new RuntimeException('Modèle de message inconnu : ' . $templateKey);
    $variables = [];
    foreach ($payload as $key => $value) {
        if (is_string($key) && (is_string($value) || is_int($value))) {
            $variables['{' . $key . '}'] = str_replace(["\r", "\0"], '', (string)$value);
        }
    }
    $render = static fn(string $text): string => trim(strtr($text, $variables));
    return [
        'subject' => mb_substr(str_replace("\n", ' ', $render($template['subject'])), 0, 190),
        'text' => $render($template['text']),
        'template' => $templateKey,
        'variables' => array_combine(array_map(static fn($k) => trim($k, '{}'), array_keys($variables)), array_values($variables)) ?: [],
    ];
}

/** Expéditeurs par défaut, branchés sur les fonctions décrites en tête de fichier. */
function notifications_default_senders(): array
{
    return [
        'email' => static function (string $to, array $message): ?string {
            if (!function_exists('synkra_mail_send')) throw new RuntimeException('Canal e-mail non configuré (synkra_mail_send absente).');
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Adresse e-mail invalide.');
            if (!synkra_mail_send($to, $message['subject'], $message['text'])) throw new RuntimeException('Le serveur SMTP a refusé le message.');
            return null;
        },
        'sms' => static function (string $phone, array $message): ?string {
            if (!function_exists('synkra_sms_send')) throw new RuntimeException('Canal SMS non configuré (synkra_sms_send absente).');
            return synkra_sms_send($phone, mb_substr($message['text'], 0, 480));
        },
        'whatsapp' => static function (string $phone, array $message): ?string {
            if (!function_exists('synkra_whatsapp_send')) throw new RuntimeException('Canal WhatsApp non configuré (synkra_whatsapp_send absente).');
            return synkra_whatsapp_send($phone, $message['template'], $message['variables']);
        },
    ];
}
