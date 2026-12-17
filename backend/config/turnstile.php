<?php
declare(strict_types=1);

/**
 * Cloudflare Turnstile (vérification anti-robots à l'inscription et au renvoi de lien).
 * Les clés de test de Cloudflare (1x000…AA) sont acceptées hors production, même sans Internet.
 */

require_once __DIR__ . '/auth.php';

const TURNSTILE_TEST_SECRETS = ['1x0000000000000000000000000000000AA'];

function turnstile_site_key(): string
{
    $key = synkra_env('TURNSTILE_SITE_KEY');
    return preg_match('/\A[0-9A-Za-z_\-]{10,100}\z/D', $key) === 1 ? $key : '';
}

function turnstile_secret_key(): string
{
    return synkra_env('TURNSTILE_SECRET_KEY');
}

function turnstile_configuration_error(): ?string
{
    if (turnstile_site_key() === '' || turnstile_secret_key() === '') {
        return 'Bot protection is not configured. Add TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY to the project .env file.';
    }
    if (synkra_is_production() && in_array(turnstile_secret_key(), TURNSTILE_TEST_SECRETS, true)) {
        return 'Bot protection still uses Cloudflare test keys. Add real Turnstile keys before going live.';
    }
    return null;
}

function turnstile_verify_token(string $token, string $expectedAction = ''): bool
{
    if ($token === '' || strlen($token) > 2048) return false;
    $secret = turnstile_secret_key();
    if ($secret === '') return false;
    if (!synkra_is_production() && in_array($secret, TURNSTILE_TEST_SECRETS, true)) return true;

    $body = http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => auth_client_ip()]);
    $response = false;
    if (function_exists('curl_init')) {
        $curl = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($curl, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $response = curl_exec($curl);
        curl_close($curl);
    } else {
        $response = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, stream_context_create([
            'http' => ['method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $body, 'timeout' => 10],
        ]));
    }
    if (!is_string($response)) {
        error_log('SYNKRA Turnstile verification request failed.');
        return false;
    }
    $result = json_decode($response, true);
    if (!is_array($result) || ($result['success'] ?? false) !== true) return false;
    if ($expectedAction !== '' && isset($result['action']) && $result['action'] !== $expectedAction) return false;
    return true;
}
