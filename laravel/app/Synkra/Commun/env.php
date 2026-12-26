<?php
declare(strict_types=1);

/**
 * Lecture du fichier .env à la racine du projet (une seule fois par requête).
 * Les variables d'environnement du serveur (getenv) sont prioritaires sur le fichier.
 */

/** Réglage SYNKRA lu dans config/synkra.php (donc compatible avec « php artisan config:cache »). */
function synkra_env(string $key, string $default = ''): string
{
    $value = config('synkra.' . $key);
    return is_scalar($value) && (string)$value !== '' ? (string)$value : $default;
}

function synkra_is_production(): bool
{
    return app()->isProduction();
}

/**
 * En local seulement (APP_ENV différent de production, visite depuis cet ordinateur) :
 * explique en français pourquoi la base ne répond pas, et quoi faire. Ailleurs : chaîne vide.
 */
function synkra_dev_db_hint(Throwable $e): string
{
    if (synkra_is_production()) return '';
    $ip = (string)request()->ip();
    if (PHP_SAPI !== 'cli' && !in_array($ip, ['127.0.0.1', '::1'], true)) return '';
    $message = $e->getMessage();
    $name = (string)config('database.connections.mysql.database');
    if (str_contains($message, 'could not find driver')) {
        return 'Cause (visible en local seulement) : PHP n’a pas l’extension MySQL. Dans C:\xampp\php\php.ini, retirez le « ; » devant extension=pdo_mysql, puis redémarrez Apache.';
    }
    if (preg_match('/\[1049\]|Unknown database/i', $message)) {
        return "Cause (visible en local seulement) : la base « {$name} » n’existe pas. Créez-la dans phpMyAdmin avec ce nom exact, ou corrigez la ligne DB_DATABASE= du fichier .env.";
    }
    if (preg_match('/\[1045\]|Access denied/i', $message)) {
        return 'Cause (visible en local seulement) : MySQL refuse l’utilisateur ou le mot de passe. Vérifiez DB_USERNAME= et DB_PASSWORD= dans le fichier .env (sur XAMPP : root et mot de passe vide).';
    }
    if (preg_match('/\[2002\]|\[2006\]|refused|actively refused|No such file|gone away/i', $message)) {
        return 'Cause (visible en local seulement) : MySQL ne répond pas. Démarrez MySQL dans XAMPP, puis vérifiez DB_HOST=127.0.0.1 et DB_PORT=3306 dans le fichier .env (le port est affiché à côté de MySQL dans XAMPP).';
    }
    if (preg_match("/Table '[^']*?\\.?([a-z0-9_]+)' doesn't exist/i", $message, $m)) {
        return "Cause (visible en local seulement) : la table « {$m[1]} » manque dans la base « {$name} ». Solution : double-cliquez sur installer.bat, ou lancez « php artisan migrate --seed », puis rechargez cette page.";
    }
    if (preg_match("/Unknown column '([^']+)'/i", $message, $m)) {
        return "Cause (visible en local seulement) : la colonne « {$m[1]} » manque : la base « {$name} » vient d’une ancienne version. Double-cliquez sur installer.bat, puis rechargez cette page. Vos données ne sont pas effacées.";
    }
    return 'Détail (visible en local seulement) : ' . mb_substr($message, 0, 300);
}

/** Adresse complète d'une page (les routes Laravel sont déjà complètes). */
function synkra_app_url(string $path = ''): string
{
    return preg_match('~\Ahttps?://~i', $path) === 1 ? $path : url($path);
}

/**
 * Ancienne adresse du site (« modules/40-item-rental/mine.php?x=1 », « assets/… ») → adresse Laravel.
 * Sert pour les liens déjà enregistrés en base (notifications) et les listes de services.
 */
function legacy_url(string $path): string
{
    $path = ltrim($path, '/');
    if (preg_match('~\A(assets|css|js)/~', $path) === 1) return asset($path);
    if (preg_match('~\A([^?#]*)(\?[^#]*)?(#.*)?\z~s', $path, $m) !== 1) return url('/');
    $route = config('legacy')[$m[1]] ?? null;
    return ($route !== null ? route($route) : url($m[1])) . ($m[2] ?? '') . ($m[3] ?? '');
}

/** Ancien nom de fichier de la page affichée (« modules/40-item-rental/browse.php »), d'après la route. */
function legacy_current_page(): string
{
    $name = request()->route()?->getName();
    $file = $name === null ? false : array_search($name, config('legacy'), true);
    return $file === false ? '' : (string)$file;
}

/* ---------------------------------------------------------------------
 * Réponse : en-têtes et code choisis par la page, posés par ApplyPageHeaders
 * ------------------------------------------------------------------- */

function response_header(string $line, bool $replace = true, int $status = 0): void
{
    [$name, $value] = array_pad(explode(':', $line, 2), 2, '');
    $headers = request()->attributes->get('page_headers', []);
    $headers[trim($name)] = trim($value);
    request()->attributes->set('page_headers', $headers);
    if ($status > 0) response_status($status);
}

function response_status(?int $status = null): int
{
    if ($status !== null) request()->attributes->set('page_status', $status);
    return (int)request()->attributes->get('page_status', 200);
}

/** Réponse JSON avec les options d'encodage du site. */
function synkra_json(int $status, array $payload, int $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES): Illuminate\Http\JsonResponse
{
    // Les messages affichés suivent la langue choisie.
    if (synkra_lang() !== 'fr') array_walk_recursive($payload, static function (mixed &$value, int|string $key): void {
        if (is_string($value) && in_array($key, ['message', 'error', 'label', 'detail'], true)) $value = page_translate($value, synkra_lang()) ?? $value;
    });
    return response()->json($payload, $status, ['Cache-Control' => 'no-store'], $flags | JSON_INVALID_UTF8_SUBSTITUTE);
}

/** Champ texte d'un formulaire envoyé ('' s'il manque ou si c'est un tableau). */
function post_text(string $key): string
{
    $value = request()->post($key);
    return is_string($value) ? $value : '';
}

/** Même chose pour un paramètre de l'adresse. */
function query_text(string $key): string
{
    $value = request()->query($key);
    return is_string($value) ? $value : '';
}

/** Fichier envoyé, au format du tableau $_FILES attendu par business_verification_add_document(). */
function uploaded_file_array(string $key): array
{
    $file = request()->file($key);
    if (!$file instanceof Illuminate\Http\UploadedFile) return ['error' => UPLOAD_ERR_NO_FILE];
    return ['name' => $file->getClientOriginalName(), 'type' => (string)$file->getClientMimeType(),
        'tmp_name' => $file->getPathname(), 'error' => $file->getError(), 'size' => (int)$file->getSize()];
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
