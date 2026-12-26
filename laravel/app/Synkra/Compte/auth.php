<?php
declare(strict_types=1);

/**
 * SYNKRA — comptes, sessions d'appareils, rôles et limitation des tentatives.
 *
 * L'identité passe par le garde Laravel « synkra » (voir App\Auth\SessionUserResolver) :
 * Auth::user() est le modèle App\Models\User, auth_user() le même compte sous forme de tableau.
 * Chaque connexion crée une ligne user_sessions (jeton haché) : on peut donc déconnecter un appareil à distance.
 */

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

const AUTH_SESSION_HOURS = 12;
const AUTH_REMEMBER_DAYS = 30;
const AUTH_REMEMBER_COOKIE = 'synkra_remember';

// ---------------------------------------------------------------------------
// Base de données
// ---------------------------------------------------------------------------

/** Connexion de Laravel, sous forme PDO, pour les requêtes SQL détaillées des services. */
function auth_db(): PDO
{
    return DB::connection()->getPdo();
}

// ---------------------------------------------------------------------------
// Petites aides
// ---------------------------------------------------------------------------

function auth_h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Redirection 303 vers une page du site ; toute adresse extérieure est refusée (pas de redirection ouverte). */
function auth_redirect(string $url): Illuminate\Http\RedirectResponse
{
    $internal = str_starts_with($url, url('/') . '/') || $url === url('/');
    if (!$internal && (preg_match('~\A(?:[a-z][a-z0-9+.-]*:|//|\\\\)~i', $url) === 1 || str_contains($url, "\n") || str_contains($url, "\r"))) {
        $url = route('platform');
    }
    return redirect()->to($url, 303);
}

function auth_cookie(string $name, string $value, int $expires): bool
{
    Cookie::queue(cookie($name, $value, max(-525600, (int)round(($expires - time()) / 60)), '/', null, request()->isSecure(), true, false, 'lax'));
    return true;
}

/** Adresse IP du visiteur (le proxy de confiance est réglé dans bootstrap/app.php). */
function auth_client_ip(): string
{
    return request()->ip() ?? '0.0.0.0';
}

// ---------------------------------------------------------------------------
// Session PHP et CSRF
// ---------------------------------------------------------------------------

function auth_csrf_token(): string
{
    return csrf_token();
}

/** Le middleware CSRF de Laravel a déjà vérifié le jeton ; cette seconde vérification protège aussi les appels directs. */
function auth_verify_csrf(): bool
{
    $sent = request()->input('_token') ?? request()->header('X-CSRF-TOKEN');
    return is_string($sent) && hash_equals(session()->token(), $sent);
}

// ---------------------------------------------------------------------------
// Mots de passe et jetons
// ---------------------------------------------------------------------------

/** Règle des mots de passe : 10 caractères minimum, au moins une lettre et un chiffre. */
function auth_password_error(string $password): ?string
{
    if (strlen($password) < 10) return 'Le mot de passe doit avoir au moins 10 caractères.';
    if (strlen($password) > 72) return 'Le mot de passe doit avoir 72 caractères maximum.';
    if (preg_match('/\p{L}/u', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
        return 'Mettez au moins une lettre et un chiffre dans le mot de passe.';
    }
    if (preg_match('/\A(.)\1+\z/su', $password) === 1) return 'Choisissez un mot de passe plus difficile à deviner.';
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
    Auth::forgetUser();
}

/** Ouvre une session pour un compte déjà vérifié (mot de passe contrôlé par l'appelant). */
function auth_login(array $account, bool $remember = false): bool
{
        $userId = (int)($account['id'] ?? 0);
    if ($userId < 1) return false;
    $db = auth_db();
    $check = $db->prepare("SELECT id FROM users WHERE id=? AND status='active' AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1");
    $check->execute([$userId]);
    if (!$check->fetchColumn()) return false;

    session()->regenerate();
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
            auth_client_ip(), substr((string)(request()->userAgent() ?? ''), 0, 255), $hours,
        ]);
    $db->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$userId]);

    session()->put('user_id', $userId);
    session()->put('auth_session_hash', $tokenHash);
    session()->regenerateToken();
    if ($remember) auth_cookie(AUTH_REMEMBER_COOKIE, $selector . '.' . $validator, time() + AUTH_REMEMBER_DAYS * 86400);
    else auth_cookie(AUTH_REMEMBER_COOKIE, '', time() - 3600);
    auth_forget_current_user();
    return true;
}

function auth_logout(): void
{
        $hash = session('auth_session_hash') ?? null;
    if (is_string($hash) && $hash !== '') {
        try {
            auth_db()->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE session_token_hash=? AND revoked_at IS NULL')->execute([$hash]);
        } catch (Throwable $e) {
            error_log('SYNKRA session revocation failed.');
        }
    }
    auth_cookie(AUTH_REMEMBER_COOKIE, '', time() - 3600);
    session()->invalidate();
    session()->regenerateToken();
    auth_forget_current_user();
}

/** Le compte connecté, sous forme de tableau (sans le mot de passe), ou null. */
function auth_user(): ?array
{
    $user = Auth::user();
    return $user instanceof User ? $user->toAccountArray() : null;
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
    $user = Auth::user();
    return $user instanceof User && $user->hasRole($role);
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
    if (!is_string($publicId)) throw new DomainException('Ce compte n’est plus disponible.');

    $db->prepare("UPDATE users SET first_name='Deleted', last_name='member', email=?, phone=NULL, password_hash=?,
            status='deleted', email_verified_at=NULL, deleted_at=UTC_TIMESTAMP() WHERE id=?")
        ->execute(['deleted+' . $publicId . '@invalid.synkra', password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $userId]);
    $db->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL')->execute([$userId]);
    $db->prepare('UPDATE user_roles SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL')->execute([$userId]);
    $db->prepare('UPDATE email_verification_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')->execute([$userId]);
    $db->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')->execute([$userId]);
    $db->prepare("UPDATE professional_enrollments SET status='withdrawn', updated_at=UTC_TIMESTAMP() WHERE user_id=?")->execute([$userId]);
    $db->prepare("UPDATE business_customers SET status='left' WHERE user_id=?")->execute([$userId]);
    user_photo_delete($db, $userId);
    two_factor_disable($db, $userId);
    // Ses demandes à venir sont annulées pour libérer les créneaux.
    $db->prepare("UPDATE reservations SET status='cancelled', cancellation_reason='account_deleted', cancelled_at=UTC_TIMESTAMP()
        WHERE client_user_id=? AND status IN ('pending','confirmed') AND starts_at > UTC_TIMESTAMP()")->execute([$userId]);
    // Ses entreprises passent hors ligne (elles ne sont pas supprimées).
    $db->prepare("UPDATE businesses SET operational_status='inactive', updated_at=UTC_TIMESTAMP() WHERE owner_user_id=? AND operational_status='active'")
        ->execute([$userId]);
    auth_forget_current_user();
}
