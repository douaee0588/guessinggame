<?php
declare(strict_types=1);

/** Profil et sécurité : photo, connexion en deux étapes (code par e-mail), historique de connexion. */

const TWO_FACTOR_MINUTES = 10;

function two_factor_enabled(PDO $db, int $userId): bool
{
    $query = $db->prepare('SELECT 1 FROM user_two_factor WHERE user_id=? AND enabled_at IS NOT NULL');
    $query->execute([$userId]);
    return (bool)$query->fetchColumn();
}

/** Envoie un code à 6 chiffres et le garde (haché) dans la session. $purpose : login ou enable. */
function two_factor_send(PDO $db, int $userId, string $purpose, array $extra = []): bool
{
    if (!auth_rate_allowed('2fa-send', (string)$userId, 5, 15)) throw new ModuleException('Trop de codes demandés. Réessayez dans 15 minutes.', 429);
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    session()->put('two_factor', ['user_id' => $userId, 'purpose' => $purpose, 'hash' => hash_hmac('sha256', $code, (string)config('app.key')), 'until' => time() + TWO_FACTOR_MINUTES * 60] + $extra);
    $user = synkra_email_user($db, $userId);
    return $user && synkra_email_deliver($db, 'two_factor_code', $user, 'Votre code de connexion SYNKRA', 'Votre code SYNKRA', [
        'Bonjour ' . $user['first_name'] . ',',
        "Votre code : {$code}",
        'Il est valable ' . TWO_FACTOR_MINUTES . ' minutes. Ne le donnez à personne. Si vous n’avez rien demandé, changez votre mot de passe.',
    ]);
}

/** Vérifie le code reçu, ou un code de secours pour la connexion. Le code ne sert qu'une fois. */
function two_factor_check(PDO $db, string $purpose, string $typed): array
{
    $pending = session('two_factor');
    if (!is_array($pending) || $pending['purpose'] !== $purpose) throw new ModuleException('Demandez d’abord un code.');
    $userId = (int)$pending['user_id'];
    if (!auth_rate_allowed('2fa-check', (string)$userId, 6, 15)) throw new ModuleException('Trop d’essais. Réessayez dans 15 minutes.', 429);
    $typed = strtoupper((string)preg_replace('/[^0-9A-Za-z]/', '', $typed));
    $ok = $pending['until'] >= time() && hash_equals($pending['hash'], hash_hmac('sha256', $typed, (string)config('app.key')));
    if (!$ok && $purpose === 'login' && strlen($typed) === 10) $ok = two_factor_use_recovery($db, $userId, $typed);
    if (!$ok) throw new ModuleException($pending['until'] < time() ? 'Ce code a expiré. Demandez-en un autre.' : 'Ce code n’est pas bon. Vérifiez et réessayez.');
    session()->forget('two_factor');
    return $pending;
}

function two_factor_use_recovery(PDO $db, int $userId, string $typed): bool
{
    $query = $db->prepare('SELECT id, code_hash FROM user_recovery_codes WHERE user_id=? AND used_at IS NULL');
    $query->execute([$userId]);
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (!password_verify($typed, $row['code_hash'])) continue;
        $use = $db->prepare('UPDATE user_recovery_codes SET used_at=UTC_TIMESTAMP() WHERE id=? AND used_at IS NULL');
        $use->execute([$row['id']]);
        return $use->rowCount() === 1;
    }
    return false;
}

/** Active les deux étapes. @return list<string> codes de secours, montrés une seule fois */
function two_factor_enable(PDO $db, int $userId): array
{
    return module_transaction($db, static function (PDO $db) use ($userId): array {
        $db->prepare("INSERT INTO user_two_factor (user_id, method, enabled_at) VALUES (?, 'email_code', UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE method='email_code', enabled_at=UTC_TIMESTAMP()")->execute([$userId]);
        $db->prepare('DELETE FROM user_recovery_codes WHERE user_id=?')->execute([$userId]);
        $codes = [];
        $insert = $db->prepare('INSERT INTO user_recovery_codes (user_id, code_hash) VALUES (?, ?)');
        for ($i = 0; $i < 5; $i++) {
            $code = strtoupper(bin2hex(random_bytes(5)));
            $insert->execute([$userId, password_hash($code, PASSWORD_DEFAULT)]);
            $codes[] = substr($code, 0, 5) . '-' . substr($code, 5);
        }
        return $codes;
    });
}

function two_factor_disable(PDO $db, int $userId): void
{
    $db->prepare('DELETE FROM user_two_factor WHERE user_id=?')->execute([$userId]);
    $db->prepare('DELETE FROM user_recovery_codes WHERE user_id=?')->execute([$userId]);
}

function security_require_password(PDO $db, int $userId, string $password): void
{
    if (!auth_rate_allowed('security-password', (string)$userId, 6, 15)) throw new ModuleException('Trop d’essais. Réessayez dans 15 minutes.', 429);
    $query = $db->prepare('SELECT password_hash FROM users WHERE id=?');
    $query->execute([$userId]);
    if (!password_verify($password, (string)$query->fetchColumn())) throw new ModuleException('Ce mot de passe n’est pas le bon.');
}

/** Les 20 dernières connexions. */
function security_sessions(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT id, session_token_hash, ip_address, user_agent, created_at, last_seen_at, (revoked_at IS NULL AND expires_at>UTC_TIMESTAMP()) AS open
        FROM user_sessions WHERE user_id=? ORDER BY id DESC LIMIT 20');
    $query->execute([$userId]);
    return array_map(static fn(array $row): array => ['id' => (int)$row['id'], 'current' => $row['session_token_hash'] === session('auth_session_hash'), 'open' => (bool)$row['open'],
        'device' => security_device((string)$row['user_agent']), 'ip' => in_array($row['ip_address'], ['127.0.0.1', '::1'], true) ? 'cet ordinateur' : (string)$row['ip_address'],
        'created_at' => $row['created_at'], 'last_seen_at' => $row['last_seen_at']], $query->fetchAll(PDO::FETCH_ASSOC));
}

/** « Chrome sur Windows » à partir du navigateur annoncé. */
function security_device(string $agent): string
{
    $find = static function (array $names, string $default) use ($agent): string {
        foreach ($names as $needle => $name) if (stripos($agent, $needle) !== false) return $name;
        return $default;
    };
    return $find(['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari'], 'Navigateur inconnu')
        . $find(['iPhone' => ' sur iPhone', 'iPad' => ' sur iPad', 'Android' => ' sur Android', 'Windows' => ' sur Windows', 'Mac OS' => ' sur Mac', 'Linux' => ' sur Linux'], '');
}

/** Déconnecte un appareil, ou tous les autres si $sessionId est nul. */
function security_close_sessions(PDO $db, int $userId, ?int $sessionId): int
{
    $query = $db->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL AND session_token_hash<>?' . ($sessionId ? ' AND id=?' : ''));
    $query->execute([$userId, (string)session('auth_session_hash'), ...($sessionId ? [$sessionId] : [])]);
    return $query->rowCount();
}

/** Photo de profil, ou null. */
function user_photo(PDO $db, int $userId): ?string
{
    static $cache = [];
    if (array_key_exists($userId, $cache)) return $cache[$userId];
    try {
        $query = $db->prepare('SELECT path FROM user_photos WHERE user_id=?');
        $query->execute([$userId]);
        return $cache[$userId] = $query->fetchColumn() ?: null;
    } catch (PDOException) {
        return $cache[$userId] = null; // mise à jour de la base pas encore faite
    }
}

function user_photo_save(PDO $db, int $userId, array $file): void
{
    if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int)($file['size'] ?? 0) > BUSINESS_MEDIA_MAX_BYTES) throw new ModuleException('Cette photo est trop lourde : 8 Mo au maximum.');
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) throw new ModuleException('Choisissez une photo, puis réessayez.');
    try {
        [$data, $extension] = business_media_clean_image((string)file_get_contents($file['tmp_name']));
    } catch (BusinessMediaException $e) {
        throw new ModuleException($e->getMessage());
    }
    $path = 'uploads/profils/' . bin2hex(random_bytes(16)) . '.' . $extension;
    if ((!is_dir(public_path('uploads/profils')) && !@mkdir(public_path('uploads/profils'), 0755, true)) || @file_put_contents(public_path($path), $data) === false) throw new ModuleException('La photo n’a pas pu être enregistrée. Réessayez.');
    user_photo_delete($db, $userId);
    $db->prepare('INSERT INTO user_photos (user_id, path) VALUES (?, ?)')->execute([$userId, $path]);
}

function user_photo_delete(PDO $db, int $userId): void
{
    $query = $db->prepare('SELECT path FROM user_photos WHERE user_id=?');
    $query->execute([$userId]);
    $path = (string)$query->fetchColumn();
    $db->prepare('DELETE FROM user_photos WHERE user_id=?')->execute([$userId]);
    if (preg_match('~\Auploads/profils/[0-9a-f]{32}\.(?:jpg|png|webp)\z~D', $path) === 1) @unlink(public_path($path));
}
