<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DomainException;
use PDO;
use PDOException;
use Throwable;

class AccountController extends Controller
{
    public function show()
    {
        $accountTheme = is_string(request()->query('theme')) && request()->query('theme') === 'platform' ? 'platform' : 'coworking';
        $rawBusinessInput = $accountTheme === 'platform' ? '' : (is_string(request()->query('business')) ? strtolower(trim(request()->query('business'))) : '');
        $businessInput = preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $rawBusinessInput) === 1 ? $rawBusinessInput : '';
        $accountContextQuery = $accountTheme === 'platform' ? '?theme=platform' : ($businessInput !== '' ? '?business=' . rawurlencode($businessInput) : '');
        $accountActionUrl = route('account') . $accountContextQuery;
        $accountLoginUrl = $accountTheme === 'platform' ? route('login') . '?theme=platform&next=platform' : route('login');
        if ($accountTheme !== 'platform' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessInput) === 1) {
            $accountLoginUrl .= '?business=' . rawurlencode($businessInput);
        }
        $user = auth_user();
        if (!$user) return auth_redirect($accountLoginUrl);
        $accountCanUseProfessional = false;
        try {
            $accountCanUseProfessional = auth_user_can_access_professional(auth_db(), (int)$user['id']);
        } catch (Throwable $e) {
            error_log('SYNKRA account workspace navigation lookup failed.');
        }
        $accountIsAdmin = auth_user_has_role('synkra_admin');
        $businessPublicId = $businessInput;
        $accountReturnUrl = $accountTheme === 'platform' ? route('platform') . '#main' : route('services.index');
        if ($rawBusinessInput !== '' && $businessInput === '') return synkra_render_status_page(404, 'Business account unavailable', 'This business account view is not available.', [['label'=>'Return to SYNKRA','href'=>route('platform')]]);
        if ($businessInput !== '') {
            $businessContext = business_customer_lookup(auth_db(), $businessInput, false);
            if (!$businessContext) return synkra_render_status_page(404, 'Business account unavailable', 'This business account view is not available.', [['label'=>'Return to SYNKRA','href'=>route('platform')]]);
            if (!business_customer_is_active_member(auth_db(), (int)$user['id'], (int)$businessContext['id'])) {
                return auth_redirect(route('business.customer-enroll') . '?business=' . rawurlencode($businessInput));
            }
            $accountReturnUrl = ($businessContext['operational_status'] === 'active' && $businessContext['verification_status'] === 'approved' && !empty($businessContext['published_settings_json']))
                ? route('site') . '?business=' . rawurlencode($businessInput)
                : route('reservations') . '?business=' . rawurlencode($businessInput);
        }
        $accountCustomerAccess = $businessInput !== '' || auth_user_has_role('client');

        $errors = [];
        $notice = '';
        try {
            $loadUser = auth_db()->prepare('SELECT id, first_name, last_name, email, phone, password_hash, email_verified_at, created_at FROM users WHERE id=? AND deleted_at IS NULL LIMIT 1');
            $loadUser->execute([(int)$user['id']]);
            $account = $loadUser->fetch();
            if (!$account) {
                auth_logout();
                return auth_redirect($accountLoginUrl);
            }
        } catch (Throwable $e) {
            error_log('SYNKRA account load failed: ' . $e->getMessage());
            response_status(503);
            return response('Your account is temporarily unavailable. Please try again shortly.');
        }

        $profile = [
            'first_name' => (string)$account['first_name'],
            'last_name' => (string)$account['last_name'],
            'email' => (string)$account['email'],
            'phone' => (string)($account['phone'] ?? ''),
        ];

        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = 'Your security token expired. Reload the page and try again.';
            } else {
                $action = post_text('account_action');
                try {
                    if ($action === 'delete_account') {
                        $currentPassword = post_text('delete_password');
                        $confirmation = strtoupper(trim(post_text('delete_confirmation')));
                        if ($currentPassword === '') $errors[] = 'Enter your current password to continue.';
                        if ($confirmation !== 'DELETE') $errors[] = 'Type DELETE exactly to confirm account deletion.';
                        if (empty(request()->post('confirm_delete'))) $errors[] = 'Confirm that you understand this action is permanent.';
                        if (!auth_rate_allowed('account-delete-ip', auth_client_ip(), 5, 15)
                            || !auth_rate_allowed('account-delete-user', (string)$account['id'], 5, 15)) {
                            $errors[] = 'Too many deletion attempts. Wait 15 minutes before trying again.';
                        }

                        if (!$errors) {
                            $db = auth_db();
                            $db->beginTransaction();
                            $lock = $db->prepare("SELECT password_hash FROM users WHERE id=? AND status='active' AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                            $lock->execute([(int)$account['id']]);
                            $lockedAccount = $lock->fetch();
                            if (!$lockedAccount || !password_verify($currentPassword, (string)$lockedAccount['password_hash'])) {
                                $db->rollBack();
                                $errors[] = 'Your current password is incorrect. Your account was not deleted.';
                            } else {
                                auth_soft_delete_user($db, (int)$account['id']);
                                $db->commit();
                                auth_cookie('synkra_remember', '', time() - 3600);
                                session()->invalidate();
                                session()->put(['auth_notice' => 'Your SYNKRA account was deleted and its personal information anonymized. Reservation history is retained.']);
                                return auth_redirect(route('login'));
                            }
                        }            } elseif ($action === 'save_profile') {
                        foreach ($profile as $key => $_) $profile[$key] = trim(post_text($key));
                        if ($profile['first_name'] === '' || mb_strlen($profile['first_name']) > 100) $errors[] = 'Enter a first name up to 100 characters.';
                        if ($profile['last_name'] === '' || mb_strlen($profile['last_name']) > 100) $errors[] = 'Enter a last name up to 100 characters.';
                        if (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL) || strlen($profile['email']) > 190) $errors[] = 'Enter a valid email address.';
                        if (strlen($profile['phone']) > 30) $errors[] = 'Phone number must be 30 characters or fewer.';
                        if (!$errors) {
                            $db = auth_db();
                            $newEmail = strtolower($profile['email']);
                            $emailChanged = $newEmail !== strtolower((string)$account['email']);
                            if ($emailChanged && (!auth_rate_allowed('email-verify-change-ip', auth_client_ip(), 3, 60)
                                || !auth_rate_allowed('email-verify-change-account', (string)$account['id'], 3, 60))) {
                                $errors[] = 'Too many email changes. Wait an hour before trying again.';
                            } elseif ($emailChanged) {
                                $verificationNoticeError = false;
                                $db->beginTransaction();
                                $save = $db->prepare("UPDATE users SET first_name=?, last_name=?, email=?, email_verified_at=NULL, status='pending', phone=? WHERE id=? AND deleted_at IS NULL");
                                $save->execute([$profile['first_name'], $profile['last_name'], $newEmail, $profile['phone'] !== '' ? $profile['phone'] : null, (int)$account['id']]);
                                $verificationToken = auth_issue_email_verification($db, (int)$account['id'], $newEmail);
                                $db->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')
                                    ->execute([(int)$account['id']]);
                                $db->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL')
                                    ->execute([(int)$account['id']]);
                                $db->commit();

                                try {
                                    send_verification_email($newEmail, $profile['first_name'], $verificationToken, $accountTheme, 'platform', $businessPublicId, $db, (int)$account['id']);
                                    $verificationNotice = 'Your email was changed. Verify the new address before signing in again.';
                                } catch (Throwable $mailError) {
                                    error_log('SYNKRA changed-email verification failed.');
                                    $missingMailConfig = mailer_missing_configuration();
                                    $verificationNotice = $missingMailConfig
                                        ? 'Your email was changed, but verification email is not configured. Missing: ' . implode(', ', $missingMailConfig) . '. Configure email delivery, then request a new link.'
                                        : 'Your email was changed, but its verification email could not be delivered. Check the mail server and request a new link.';
                                    $verificationNoticeError = true;
                                }
                                auth_cookie('synkra_remember', '', time() - 3600);
                                session()->invalidate();
                                session()->put(['auth_notice' => $verificationNotice, 'auth_notice_error' => $verificationNoticeError]);
                                return auth_redirect(route('verify-email') . ($accountTheme === 'platform' ? '?theme=platform&next=platform' : ($businessPublicId !== '' ? '?business=' . rawurlencode($businessPublicId) : '')));
                            } else {
                                $save = $db->prepare('UPDATE users SET first_name=?, last_name=?, phone=? WHERE id=? AND deleted_at IS NULL');
                                $save->execute([$profile['first_name'], $profile['last_name'], $profile['phone'] !== '' ? $profile['phone'] : null, (int)$account['id']]);
                                $profile['email'] = $newEmail;
                                $notice = 'Your personal details have been saved.';
                            }
                        }
                    } elseif ($action === 'change_password') {
                        $currentPassword = post_text('current_password');
                        $newPassword = post_text('new_password');
                        $confirmPassword = post_text('confirm_password');
                        if (!password_verify($currentPassword, (string)$account['password_hash'])) $errors[] = 'Your current password is incorrect.';
                        if ($passwordError = auth_password_error($newPassword)) $errors[] = $passwordError;
                        if ($newPassword !== $confirmPassword) $errors[] = 'The new passwords do not match.';
                        if (!$errors) {
                            $db = auth_db();
                            $db->beginTransaction();
                            $db->prepare('UPDATE users SET password_hash=?, password_changed_at=UTC_TIMESTAMP() WHERE id=?')
                                ->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$account['id']]);
                            $db->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND session_token_hash<>? AND revoked_at IS NULL')
                                ->execute([(int)$account['id'], (string)session('auth_session_hash')]);
                            $db->commit();
                            $notice = 'Your password has been changed. Other signed-in devices have been logged out.';
                            session()->regenerateToken();
                        }
                    } else {
                        $errors[] = 'That account action is not available.';
                    }
                } catch (DomainException $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    $errors[] = $e->getMessage();
                } catch (PDOException $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    if ($e->getCode() === '23000') $errors[] = 'That email address is already used by another account.';
                    else {
                        error_log('SYNKRA account update failed: ' . $e->getMessage());
                        $errors[] = 'Your changes could not be saved. Please try again.';
                    }
                } catch (Throwable $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA account update failed: ' . $e->getMessage());
                    $errors[] = 'Your changes could not be saved. Please try again.';
                }
            }
        }

        try {
            $loadUser->execute([(int)$user['id']]);
            $freshAccount = $loadUser->fetch();
            if ($freshAccount) $account = $freshAccount;
        } catch (Throwable $e) {
            error_log('SYNKRA account refresh failed: ' . $e->getMessage());
        }
        if (!request()->isMethod('POST') || ((request()->post('account_action') ?? '') !== 'save_profile') || !$errors) {
            $profile = [
                'first_name' => (string)$account['first_name'],
                'last_name' => (string)$account['last_name'],
                'email' => (string)$account['email'],
                'phone' => (string)($account['phone'] ?? ''),
            ];
        }
        $initials = strtoupper(substr((string)$account['first_name'], 0, 1) . substr((string)$account['last_name'], 0, 1));
        $joined = date('F Y', strtotime((string)$account['created_at']));
        $logoutReturnTo = $businessPublicId !== '' ? 'business' : ($accountTheme === 'platform' ? 'platform' : 'coworking');
        $reservationsUrl = route('reservations') . ($businessPublicId !== '' ? '?business=' . rawurlencode($businessPublicId) : ($accountTheme === 'platform' ? '?theme=platform' : ''));
        $account ??= null;
        return view('account.account', compact('account', 'accountActionUrl', 'accountCanUseProfessional', 'accountCustomerAccess', 'accountIsAdmin',
            'accountReturnUrl', 'accountTheme', 'businessPublicId', 'errors', 'initials', 'joined', 'logoutReturnTo',
            'notice', 'profile', 'reservationsUrl'));
    }
}
