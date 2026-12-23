<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use PDO;
use Throwable;

/** Mot de passe oublié et nouveau mot de passe. */
class PasswordController extends Controller
{
    public function forgotPassword()
    {
        $authContext = platform_auth_context();
        $authTheme = $authContext['theme'];
        $authNext = $authContext['next'];
        $authBusiness = $authContext['business'];
        $platformTheme = $authTheme === 'platform';
        $errors = [];
        $notice = '';
        $email = '';

        if (request()->isMethod('POST')) {
            $email = strtolower(trim(post_text('email')));
            if (!auth_verify_csrf()) {
                $errors[] = 'Your security token expired. Reload the page and try again.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                $errors[] = 'Enter a valid email address.';
            } else {
                try {
                    if (!auth_rate_allowed('password-reset-ip', auth_client_ip(), 8, 60)
                        || !auth_rate_allowed('password-reset-email', $email, 3, 60)) {
                        $errors[] = 'Too many reset requests. Wait before trying again.';
                    } else {
                        $missing = mailer_missing_configuration();
                        if ($missing) {
                            $errors[] = 'Email delivery is not configured. Add these settings to the project .env file: ' . implode(', ', $missing) . '.';
                        } else {
                            $db = auth_db();
                            $find = $db->prepare("SELECT id, first_name, email FROM users WHERE email=? AND status='active' AND deleted_at IS NULL LIMIT 1");
                            $find->execute([$email]);
                            $account = $find->fetch();
                            if ($account) {
                                $token = bin2hex(random_bytes(32));
                                $db->beginTransaction();
                                $db->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')
                                    ->execute([(int)$account['id']]);
                                $db->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, requested_ip, expires_at) VALUES (?, ?, ?, ?)')
                                    ->execute([(int)$account['id'], hash('sha256', $token), auth_client_ip(), gmdate('Y-m-d H:i:s', time() + 1800)]);
                                $db->commit();

                                synkra_email_after_commit($db, 'password_recovery', static fn(): bool => synkra_email_password_reset($db, (int)$account['id'], $token, $authTheme, $authNext, $authBusiness));
                            }
                            if (!$errors) $notice = 'If an account uses that email, a reset link will arrive shortly. Check your inbox and spam folder.';
                        }
                    }
                } catch (Throwable $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA password reset request failed.');
                    $errors[] = 'Password recovery is temporarily unavailable. Check the database connection and try again.';
                    if (($hint = synkra_dev_db_hint($e)) !== '') $errors[] = $hint;
                }
            }
        }
        return view('auth.forgot-password', compact('authBusiness', 'authNext', 'authTheme', 'email', 'errors', 'notice', 'platformTheme'));
    }

    public function resetPassword()
    {
        $authContext = platform_auth_context();
        $authTheme = $authContext['theme'];
        $authNext = $authContext['next'];
        $authBusiness = $authContext['business'];
        $platformTheme = $authTheme === 'platform';
        $errors = [];
        $notice = '';
        $token = (is_string(request()->post('token')) ? request()->post('token') : query_text('token'));
        $tokenFormatValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
        $resetAccount = null;
        $db = null;

        if ($tokenFormatValid) {
            try {
                $db = auth_db();
                $lookup = $db->prepare("SELECT r.id, r.user_id, u.email FROM password_reset_tokens r JOIN users u ON u.id=r.user_id
                    WHERE r.token_hash=? AND r.used_at IS NULL AND r.expires_at > UTC_TIMESTAMP()
                    AND u.status='active' AND u.deleted_at IS NULL LIMIT 1");
                $lookup->execute([hash('sha256', $token)]);
                $resetAccount = $lookup->fetch() ?: null;
            } catch (Throwable $e) {
                error_log('SYNKRA reset link lookup failed: ' . $e->getMessage());
                $errors[] = 'Password recovery is temporarily unavailable. Check the database connection and try again.';
                if (($hint = synkra_dev_db_hint($e)) !== '') $errors[] = $hint;
            }
        }

        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = 'Your security token expired. Reload the page and try again.';
            } elseif (!auth_rate_allowed('password-reset-complete-ip', auth_client_ip(), 10, 15)) {
                $errors[] = 'Too many password reset attempts. Wait 15 minutes and try again.';
            } elseif (!$tokenFormatValid || !$resetAccount) {
                $errors[] = 'This reset link is invalid, expired, or already used. Request a new link.';
            } else {
                $password = post_text('password');
                $confirmation = post_text('password_confirm');
                if ($passwordError = auth_password_error($password)) $errors[] = $passwordError;
                if ($password !== $confirmation) $errors[] = 'Passwords do not match.';
                if (!$errors) {
                    try {
                        $db->beginTransaction();
                        $lock = $db->prepare("SELECT r.id, r.user_id FROM password_reset_tokens r JOIN users u ON u.id=r.user_id
                            WHERE r.token_hash=? AND r.used_at IS NULL AND r.expires_at > UTC_TIMESTAMP()
                            AND u.status='active' AND u.deleted_at IS NULL LIMIT 1 FOR UPDATE");
                        $lock->execute([hash('sha256', $token)]);
                        $lockedToken = $lock->fetch();
                        if (!$lockedToken) {
                            $db->rollBack();
                            $errors[] = 'This reset link is invalid, expired, or already used. Request a new link.';
                        } else {
                            $userId = (int)$lockedToken['user_id'];
                            $db->prepare('UPDATE users SET password_hash=?, password_changed_at=UTC_TIMESTAMP() WHERE id=?')
                                ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                            $db->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')
                                ->execute([$userId]);
                            $db->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL')
                                ->execute([$userId]);
                            $db->commit();
                            session()->forget(['user_id', 'auth_session_hash']);
                            auth_cookie('synkra_remember', '', time() - 3600);
                            session()->put('auth_notice', 'Password reset. Sign in with your new password.');
                            return auth_redirect(platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]));
                        }
                    } catch (Throwable $e) {
                        if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA password reset completion failed: ' . $e->getMessage());
                        $errors[] = 'Your new password could not be saved. Please try again.';
                    }
                }
            }
        }
        return view('auth.reset-password', compact('authBusiness', 'authNext', 'authTheme', 'errors', 'platformTheme', 'resetAccount', 'token'));
    }
}
