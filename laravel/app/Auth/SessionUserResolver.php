<?php

namespace App\Auth;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Garde « synkra » : retrouve le compte à partir de la session Laravel et de la ligne user_sessions.
 * La ligne est revérifiée à chaque requête : une session révoquée (mot de passe changé, compte supprimé)
 * est refusée tout de suite. Sinon, le cookie « rester connecté » est essayé.
 */
class SessionUserResolver
{
    public function __invoke(Request $request): ?User
    {
        if (!$request->hasSession()) return null;
        try {
            return $this->fromSession($request) ?? $this->fromRememberCookie($request);
        } catch (Throwable $e) {
            Log::error('SYNKRA session lookup failed: ' . $e->getMessage());
            return null;
        }
    }

    private function fromSession(Request $request): ?User
    {
        $userId = (int)$request->session()->get('user_id', 0);
        $hash = $request->session()->get('auth_session_hash', '');
        if ($userId < 1 || !is_string($hash) || strlen($hash) !== 64) return null;

        $session = UserSession::query()->active()->with('user')
            ->where('session_token_hash', $hash)->where('user_id', $userId)->first();
        if ($session?->user === null || !$session->user->canSignIn()) {
            $request->session()->forget(['user_id', 'auth_session_hash']);
            return null;
        }
        $session->touchIfIdle();
        return $session->user;
    }

    private function fromRememberCookie(Request $request): ?User
    {
        $cookie = $request->cookie(AUTH_REMEMBER_COOKIE, '');
        if (!is_string($cookie) || preg_match('/\A([a-f0-9]{24})\.([a-f0-9]{64})\z/D', $cookie, $parts) !== 1) return null;

        $session = UserSession::query()->with('user')->whereNull('revoked_at')
            ->where('remember_selector', $parts[1])->whereRaw('remember_expires_at > UTC_TIMESTAMP()')->first();
        if ($session?->user === null || !$session->user->canSignIn()
            || !hash_equals((string)$session->remember_hash, hash('sha256', $parts[2]))) {
            auth_cookie(AUTH_REMEMBER_COOKIE, '', time() - 3600);
            return null;
        }
        // Nouveau jeton et nouveau secret à chaque reprise : un cookie volé ne sert qu'une fois.
        $token = hash('sha256', bin2hex(random_bytes(32)));
        $validator = bin2hex(random_bytes(32));
        UserSession::query()->whereKey($session->id)->update([
            'session_token_hash' => $token, 'remember_hash' => hash('sha256', $validator),
            'last_seen_at' => now('UTC'), 'expires_at' => $session->getRawOriginal('remember_expires_at'),
        ]);
        $request->session()->regenerate();
        $request->session()->regenerateToken();
        $request->session()->put(['user_id' => $session->user->id, 'auth_session_hash' => $token]);
        auth_cookie(AUTH_REMEMBER_COOKIE, $parts[1] . '.' . $validator, time() + AUTH_REMEMBER_DAYS * 86400);
        return $session->user;
    }
}
