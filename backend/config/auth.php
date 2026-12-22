<?php
declare(strict_types=1);

/**
 * SYNKRA — authentification, sessions, jeton CSRF, rôles et limitation des tentatives.
 *
 * Ce fichier est le point d'entrée du backend : il charge aussi tous les autres fichiers
 * de backend/ (voir la fin du fichier), si bien qu'une page n'a besoin que d'un require.
 *
 * Sessions : chaque connexion crée une ligne user_sessions (jeton aléatoire, stocké haché).
 * La session PHP ne garde que user_id et le hachage du jeton ; à chaque requête la ligne est
 * revérifiée, ce qui permet de déconnecter un appareil à distance (changement de mot de passe…).
 */

require_once __DIR__ . '/env.php';

const AUTH_SESSION_HOURS = 12;
const AUTH_REMEMBER_DAYS = 30;
const AUTH_REMEMBER_COOKIE = 'synkra_remember';

// ---------------------------------------------------------------------------
// Base de données
// ---------------------------------------------------------------------------

function auth_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $host = synkra_env('DB_HOST', '127.0.0.1');
    $port = (int)synkra_env('DB_PORT', '3306');
    $name = synkra_env('DB_NAME', 'plateforme_saas_v3');
    $socket = synkra_env('DB_SOCKET');
    $dsn = $socket !== ''
        ? 'mysql:unix_socket=' . $socket . ';dbname=' . $name . ';charset=utf8mb4'
        : 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4';
    $pdo = new PDO($dsn, synkra_env('DB_USER', 'root'), synkra_env('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

// ---------------------------------------------------------------------------
// Petites aides
// ---------------------------------------------------------------------------

function auth_h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function auth_redirect(string $url): never
{
    // Seules les adresses internes sont acceptées (pas de redirection ouverte).
    if (preg_match('~\A(?:[a-z][a-z0-9+.-]*:|//|\\\\)~i', $url) === 1 || str_contains($url, "\n") || str_contains($url, "\r")) {
        $url = 'platform.php';
    }
    header('Location: ' . $url, true, 303);
    exit;
}

function auth_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) return true;
    return synkra_env('TRUST_PROXY') === '1' && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function auth_cookie(string $name, string $value, int $expires): bool
{
    if (headers_sent()) return false;
    return setcookie($name, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => auth_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Adresse IP du visiteur. X-Forwarded-For n'est lu que si TRUST_PROXY=1 (derrière un proxy de confiance). */
function auth_client_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (synkra_env('TRUST_PROXY') === '1' && is_string($_SERVER['HTTP_X_FORWARDED_FOR'] ?? null)) {
        $first = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) $ip = $first;
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

// ---------------------------------------------------------------------------
// Session PHP et CSRF
// ---------------------------------------------------------------------------

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    if (headers_sent()) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name('synkra_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => auth_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function auth_csrf_token(): string
{
    auth_start_session();
    if (!is_string($_SESSION['csrf'] ?? null) || strlen($_SESSION['csrf']) !== 64) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Compare le jeton envoyé (champ csrf ou en-tête X-CSRF-Token) à celui de la session. */
function auth_verify_csrf(): bool
{
    auth_start_session();
    $expected = $_SESSION['csrf'] ?? null;
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    return is_string($expected) && strlen($expected) === 64 && is_string($sent) && hash_equals($expected, $sent);
}

// ---------------------------------------------------------------------------
// Mots de passe et jetons
// ---------------------------------------------------------------------------

/** Règle des mots de passe : 10 caractères minimum, au moins une lettre et un chiffre. */
function auth_password_error(string $password): ?string
{
    if (strlen($password) < 10) return 'Use a password of at least 10 characters.';
    if (strlen($password) > 72) return 'Use a password of 72 characters or fewer.';
    if (preg_match('/\p{L}/u', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
        return 'Use at least one letter and one number in your password.';
    }
    if (preg_match('/\A(.)\1+\z/su', $password) === 1) return 'Choose a less predictable password.';
    return null;
}

/** Crée un lien de vérification d'e-mail valable 24 h ; renvoie le jeton en clair (à envoyer par e-mail). */
function auth_issue_email_verification(PDO $db, int $userId, string $email): string
{
    $token = bin2hex(random_bytes(32));
    $db->prepare('UPDATE email_verification_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')
        ->execute([$userId]);
    $db->prepare('INSERT INTO email_verification_tokens (user_id, email, token_hash, expires_at) VALUES (?, ?, ?, UTC_TIMESTAMP() + INTERVAL 24 HOUR)')
        ->execute([$userId, strtolower($email), hash('sha256', $token)]);
    return $token;
}

// ---------------------------------------------------------------------------
// Limitation des tentatives
// ---------------------------------------------------------------------------

/**
 * Renvoie false si $key a déjà fait $max tentatives dans la portée $scope pendant les $minutes
 * dernières minutes ; sinon enregistre la tentative et renvoie true.
 */
function auth_rate_allowed(string $scope, string $key, int $max, int $minutes): bool
{
    try {
        $db = auth_db();
        $keyHash = hash('sha256', $scope . '|' . strtolower($key));
        $count = $db->prepare('SELECT COUNT(*) FROM auth_rate_limits WHERE scope=? AND key_hash=? AND created_at > UTC_TIMESTAMP() - INTERVAL ? MINUTE');
        $count->execute([substr($scope, 0, 60), $keyHash, max(1, $minutes)]);
        if ((int)$count->fetchColumn() >= $max) return false;
        $db->prepare('INSERT INTO auth_rate_limits (scope, key_hash) VALUES (?, ?)')->execute([substr($scope, 0, 60), $keyHash]);
        if (random_int(1, 50) === 1) {
            $db->exec('DELETE FROM auth_rate_limits WHERE created_at < UTC_TIMESTAMP() - INTERVAL 2 DAY');
        }
        return true;
    } catch (Throwable $e) {
        error_log('SYNKRA rate limit check failed: ' . $e->getMessage());
        return true;
    }
}

// ---------------------------------------------------------------------------
// Connexion / déconnexion
// ---------------------------------------------------------------------------

function auth_forget_current_user(): void
{
    $GLOBALS['synkra_auth_user_resolved'] = false;
    $GLOBALS['synkra_auth_user'] = null;
    $GLOBALS['synkra_auth_roles'] = null;
}

/** Ouvre une session pour un compte déjà vérifié (mot de passe contrôlé par l'appelant). */
function auth_login(array $account, bool $remember = false): bool
{
    auth_start_session();
    $userId = (int)($account['id'] ?? 0);
    if ($userId < 1) return false;
    $db = auth_db();
    $check = $db->prepare("SELECT id FROM users WHERE id=? AND status='active' AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1");
    $check->execute([$userId]);
    if (!$check->fetchColumn()) return false;

    session_regenerate_id(true);
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $selector = null;
    $validator = null;
    if ($remember) {
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
    }
    $hours = $remember ? AUTH_REMEMBER_DAYS * 24 : AUTH_SESSION_HOURS;
    $db->prepare('INSERT INTO user_sessions (user_id, session_token_hash, remember_selector, remember_hash, remember_expires_at, ip_address, user_agent, expires_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP() + INTERVAL ? HOUR)')
        ->execute([
            $userId, $tokenHash, $selector, $validator === null ? null : hash('sha256', $validator),
            $remember ? gmdate('Y-m-d H:i:s', time() + AUTH_REMEMBER_DAYS * 86400) : null,
            auth_client_ip(), substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255), $hours,
        ]);
    $db->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$userId]);

    $_SESSION['user_id'] = $userId;
    $_SESSION['auth_session_hash'] = $tokenHash;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    if ($remember) auth_cookie(AUTH_REMEMBER_COOKIE, $selector . '.' . $validator, time() + AUTH_REMEMBER_DAYS * 86400);
    else auth_cookie(AUTH_REMEMBER_COOKIE, '', time() - 3600);
    auth_forget_current_user();
    return true;
}

function auth_logout(): void
{
    auth_start_session();
    $hash = $_SESSION['auth_session_hash'] ?? null;
    if (is_string($hash) && $hash !== '') {
        try {
            auth_db()->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE session_token_hash=? AND revoked_at IS NULL')->execute([$hash]);
        } catch (Throwable $e) {
            error_log('SYNKRA session revocation failed.');
        }
    }
    auth_cookie(AUTH_REMEMBER_COOKIE, '', time() - 3600);
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    auth_forget_current_user();
}

/** Recharge le compte de la session courante (ou depuis le cookie « rester connecté »). */
function auth_user(): ?array
{
    if (!empty($GLOBALS['synkra_auth_user_resolved'])) return $GLOBALS['synkra_auth_user'];
    auth_start_session();
    $GLOBALS['synkra_auth_user_resolved'] = true;
    $GLOBALS['synkra_auth_user'] = null;
    try {
        $db = auth_db();
        $userId = (int)($_SESSION['user_id'] ?? 0);
        $hash = $_SESSION['auth_session_hash'] ?? '';
        if ($userId > 0 && is_string($hash) && strlen($hash) === 64) {
            $query = $db->prepare("SELECT u.*, s.id AS auth_session_id, TIMESTAMPDIFF(SECOND, s.last_seen_at, UTC_TIMESTAMP()) AS idle_seconds
                FROM user_sessions s INNER JOIN users u ON u.id=s.user_id
                WHERE s.session_token_hash=? AND s.user_id=? AND s.revoked_at IS NULL AND s.expires_at > UTC_TIMESTAMP()
                  AND u.status='active' AND u.email_verified_at IS NOT NULL AND u.deleted_at IS NULL LIMIT 1");
            $query->execute([$hash, $userId]);
            $row = $query->fetch();
            if ($row) {
                if ((int)$row['idle_seconds'] > 300) {
                    $db->prepare('UPDATE user_sessions SET last_seen_at=UTC_TIMESTAMP() WHERE id=?')->execute([(int)$row['auth_session_id']]);
                }
                return $GLOBALS['synkra_auth_user'] = auth_public_user_row($row);
            }
            unset($_SESSION['user_id'], $_SESSION['auth_session_hash']);
        }
        $cookie = $_COOKIE[AUTH_REMEMBER_COOKIE] ?? '';
        if (is_string($cookie) && preg_match('/\A([a-f0-9]{24})\.([a-f0-9]{64})\z/D', $cookie, $parts) === 1) {
            return $GLOBALS['synkra_auth_user'] = auth_resume_remembered_session($db, $parts[1], $parts[2]);
        }
    } catch (Throwable $e) {
        error_log('SYNKRA session lookup failed: ' . $e->getMessage());
    }
    return null;
}

function auth_public_user_row(array $row): array
{
    unset($row['password_hash'], $row['auth_session_id'], $row['idle_seconds']);
    $row['id'] = (int)$row['id'];
    return $row;
}

function auth_resume_remembered_session(PDO $db, string $selector, string $validator): ?array
{
    $query = $db->prepare("SELECT s.id AS session_row_id, s.remember_hash, u.*
        FROM user_sessions s INNER JOIN users u ON u.id=s.user_id
        WHERE s.remember_selector=? AND s.revoked_at IS NULL AND s.remember_expires_at > UTC_TIMESTAMP()
          AND u.status='active' AND u.email_verified_at IS NOT NULL AND u.deleted_at IS NULL LIMIT 1");
    $query->execute([$selector]);
    $row = $query->fetch();
    if (!$row || !hash_equals((string)$row['remember_hash'], hash('sha256', $validator))) {
        auth_cookie(AUTH_REMEMBER_COOKIE, '', time() - 3600);
        return null;
    }
    // Nouveau jeton de session et nouveau secret à chaque reprise : un cookie volé ne sert qu'une fois.
    session_regenerate_id(true);
    $token = bin2hex(random_bytes(32));
    $newValidator = bin2hex(random_bytes(32));
    $db->prepare('UPDATE user_sessions SET session_token_hash=?, remember_hash=?, last_seen_at=UTC_TIMESTAMP(), expires_at=remember_expires_at WHERE id=?')
        ->execute([hash('sha256', $token), hash('sha256', $newValidator), (int)$row['session_row_id']]);
    $_SESSION['user_id'] = (int)$row['id'];
    $_SESSION['auth_session_hash'] = hash('sha256', $token);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    auth_cookie(AUTH_REMEMBER_COOKIE, $selector . '.' . $newValidator, time() + AUTH_REMEMBER_DAYS * 86400);
    unset($row['session_row_id'], $row['remember_hash']);
    return auth_public_user_row($row);
}

// ---------------------------------------------------------------------------
// Rôles et accès professionnel
// ---------------------------------------------------------------------------

/** Rôles actifs : client, business_owner, synkra_admin. */
function auth_active_roles_for_user_id(PDO $db, int $userId): array
{
    $query = $db->prepare('SELECT role_code FROM user_roles WHERE user_id=? AND revoked_at IS NULL ORDER BY role_code');
    $query->execute([$userId]);
    return array_map('strval', $query->fetchAll(PDO::FETCH_COLUMN));
}

function auth_user_has_role(string $role): bool
{
    $user = auth_user();
    if (!$user) return false;
    if (!is_array($GLOBALS['synkra_auth_roles'] ?? null)) {
        try {
            $GLOBALS['synkra_auth_roles'] = auth_active_roles_for_user_id(auth_db(), (int)$user['id']);
        } catch (Throwable $e) {
            error_log('SYNKRA role lookup failed.');
            return false;
        }
    }
    return in_array($role, $GLOBALS['synkra_auth_roles'], true);
}

function auth_professional_enrollment_status(PDO $db, int $userId): ?string
{
    $query = $db->prepare('SELECT status FROM professional_enrollments WHERE user_id=? LIMIT 1');
    $query->execute([$userId]);
    $status = $query->fetchColumn();
    return is_string($status) ? $status : null;
}

/** Espace professionnel : compte actif et vérifié, inscrit comme professionnel ou déjà propriétaire. */
function auth_user_can_access_professional(PDO $db, int $userId): bool
{
    $query = $db->prepare("SELECT 1 FROM users u
        WHERE u.id=? AND u.status='active' AND u.email_verified_at IS NOT NULL AND u.deleted_at IS NULL
          AND (EXISTS (SELECT 1 FROM professional_enrollments pe WHERE pe.user_id=u.id AND pe.status='enrolled')
            OR EXISTS (SELECT 1 FROM user_roles ur WHERE ur.user_id=u.id AND ur.role_code IN ('business_owner','synkra_admin') AND ur.revoked_at IS NULL))
        LIMIT 1");
    $query->execute([$userId]);
    return (bool)$query->fetchColumn();
}

// ---------------------------------------------------------------------------
// Suppression de compte (anonymisation : l'historique des réservations reste cohérent)
// ---------------------------------------------------------------------------

function auth_soft_delete_user(PDO $db, int $userId): void
{
    $lookup = $db->prepare('SELECT public_id FROM users WHERE id=? AND deleted_at IS NULL LIMIT 1 FOR UPDATE');
    $lookup->execute([$userId]);
    $publicId = $lookup->fetchColumn();
    if (!is_string($publicId)) throw new DomainException('This account is no longer available.');

    $db->prepare("UPDATE users SET first_name='Deleted', last_name='member', email=?, phone=NULL, password_hash=?,
            status='deleted', email_verified_at=NULL, deleted_at=UTC_TIMESTAMP() WHERE id=?")
        ->execute(['deleted+' . $publicId . '@invalid.synkra', password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $userId]);
    $db->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL')->execute([$userId]);
    $db->prepare('UPDATE user_roles SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL')->execute([$userId]);
    $db->prepare('UPDATE email_verification_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')->execute([$userId]);
    $db->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')->execute([$userId]);
    $db->prepare("UPDATE professional_enrollments SET status='withdrawn', updated_at=UTC_TIMESTAMP() WHERE user_id=?")->execute([$userId]);
    $db->prepare("UPDATE business_customers SET status='left' WHERE user_id=?")->execute([$userId]);
    // Ses demandes à venir sont annulées pour libérer les créneaux.
    $db->prepare("UPDATE reservations SET status='cancelled', cancellation_reason='account_deleted', cancelled_at=UTC_TIMESTAMP()
        WHERE client_user_id=? AND status IN ('pending','confirmed') AND starts_at > UTC_TIMESTAMP()")->execute([$userId]);
    // Ses entreprises passent hors ligne (elles ne sont pas supprimées).
    $db->prepare("UPDATE businesses SET operational_status='inactive', updated_at=UTC_TIMESTAMP() WHERE owner_user_id=? AND operational_status='active'")
        ->execute([$userId]);
    auth_forget_current_user();
}

// Le reste du backend (chaque fichier ne contient que des fonctions et des classes).
require_once __DIR__ . '/platform_auth.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/turnstile.php';
require_once dirname(__DIR__) . '/status_page.php';
require_once dirname(__DIR__) . '/business_site_settings.php';
require_once dirname(__DIR__) . '/business_publication.php';
require_once dirname(__DIR__) . '/customer_membership.php';
require_once dirname(__DIR__) . '/reservations.php';
require_once dirname(__DIR__) . '/professional.php';
require_once dirname(__DIR__) . '/business_verification.php';
require_once dirname(__DIR__) . '/business_lifecycle.php';
require_once dirname(__DIR__) . '/transactional_email.php';
