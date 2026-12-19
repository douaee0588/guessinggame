<?php
declare(strict_types=1);

/**
 * Lecture du fichier .env à la racine du projet (une seule fois par requête).
 * Les variables d'environnement du serveur (getenv) sont prioritaires sur le fichier.
 */

if (!defined('SYNKRA_PROJECT_ROOT')) define('SYNKRA_PROJECT_ROOT', dirname(__DIR__, 2));

function synkra_env_values(): array
{
    static $values = null;
    if ($values !== null) return $values;
    $values = [];
    $file = SYNKRA_PROJECT_ROOT . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($file) || !is_readable($file)) return $values;
    $lines = file($file, FILE_IGNORE_NEW_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        if (str_starts_with($line, 'export ')) $line = trim(substr($line, 7));
        $equals = strpos($line, '=');
        if ($equals === false) continue;
        $key = trim(substr($line, 0, $equals));
        if (preg_match('/\A[A-Z][A-Z0-9_]*\z/D', $key) !== 1) continue;
        $value = trim(substr($line, $equals + 1));
        $quote = $value[0] ?? '';
        if (($quote === '"' || $quote === "'") && strlen($value) >= 2 && str_ends_with($value, $quote)) {
            $value = substr($value, 1, -1);
            if ($quote === '"') $value = str_replace(['\\n', '\\"', '\\\\'], ["\n", '"', '\\'], $value);
        } else {
            $hash = strpos($value, ' #');
            if ($hash !== false) $value = rtrim(substr($value, 0, $hash));
        }
        $values[$key] = $value;
    }
    return $values;
}

function synkra_env(string $key, string $default = ''): string
{
    $server = getenv($key);
    if (is_string($server) && $server !== '') return $server;
    $values = synkra_env_values();
    return array_key_exists($key, $values) && $values[$key] !== '' ? $values[$key] : $default;
}

function synkra_is_production(): bool
{
    return strtolower(synkra_env('APP_ENV', 'production')) === 'production';
}

/**
 * En local seulement (APP_ENV différent de production, visite depuis cet ordinateur) :
 * explique en français pourquoi la base ne répond pas, et quoi faire. Ailleurs : chaîne vide.
 */
function synkra_dev_db_hint(Throwable $e): string
{
    if (synkra_is_production()) return '';
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (PHP_SAPI !== 'cli' && !in_array($ip, ['127.0.0.1', '::1'], true)) return '';
    $message = $e->getMessage();
    $name = synkra_env('DB_NAME', 'plateforme_saas_v2');
    if (str_contains($message, 'could not find driver')) {
        return 'Cause (visible en local seulement) : PHP n’a pas l’extension MySQL. Dans C:\xampp\php\php.ini, retirez le « ; » devant extension=pdo_mysql, puis redémarrez Apache.';
    }
    if (preg_match('/\[1049\]|Unknown database/i', $message)) {
        return "Cause (visible en local seulement) : la base « {$name} » n’existe pas. Créez-la dans phpMyAdmin avec ce nom exact, ou corrigez la ligne DB_NAME= du fichier .env.";
    }
    if (preg_match('/\[1045\]|Access denied/i', $message)) {
        return 'Cause (visible en local seulement) : MySQL refuse l’utilisateur ou le mot de passe. Vérifiez DB_USER= et DB_PASSWORD= dans le fichier .env (sur XAMPP : root et mot de passe vide).';
    }
    if (preg_match('/\[2002\]|\[2006\]|refused|actively refused|No such file|gone away/i', $message)) {
        return 'Cause (visible en local seulement) : MySQL ne répond pas. Démarrez MySQL dans XAMPP, puis vérifiez DB_HOST=127.0.0.1 et DB_PORT=3306 dans le fichier .env (le port est affiché à côté de MySQL dans XAMPP).';
    }
    if (preg_match("/Table '[^']*?\\.?([a-z0-9_]+)' doesn't exist/i", $message, $m)) {
        return "Cause (visible en local seulement) : la table « {$m[1]} » manque dans la base « {$name} ». Solution simple sous XAMPP : double-cliquez sur le fichier installer-xampp.bat (dans le dossier syynkra), puis rechargez cette page.";
    }
    if (preg_match("/Unknown column '([^']+)'/i", $message, $m)) {
        return "Cause (visible en local seulement) : la colonne « {$m[1]} » manque : la base « {$name} » vient d’une ancienne version. Supprimez-la, recréez-la vide, puis réimportez les fichiers SQL dans l’ordre.";
    }
    return 'Détail (visible en local seulement) : ' . mb_substr($message, 0, 300);
}

/** Adresse publique du site (APP_URL), sans barre finale ; sinon déduite de la requête. */
function synkra_app_url(string $path = ''): string
{
    $base = rtrim(synkra_env('APP_URL'), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 80) === 443;
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (preg_match('/\A[A-Za-z0-9.\-:\[\]]+\z/D', $host) !== 1) $host = 'localhost';
        $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
        $base = ($https ? 'https' : 'http') . '://' . $host . $dir;
    }
    return $base . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function synkra_uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-'
        . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
}

function synkra_is_uuid(mixed $value): bool
{
    return is_string($value)
        && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $value) === 1;
}
