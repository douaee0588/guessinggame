<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use PDO;
use PDOException;
use Throwable;

class AuthController extends Controller
{
    /** Vrai seulement quand l'inscription passe par la route « professional-register ». */
    private bool $professionalRegistration = false;

    public function login()
    {
        $turnstileSiteKey = turnstile_site_key();
        $authContext = platform_auth_context();
        $authTheme = $authContext['theme'];
        $authNext = $authContext['next'];
        $authBusiness = $authContext['business'];
        $platformTheme = $authTheme === 'platform';
        $professionalRegistrationRequest = $this->professionalRegistration;

        $mode = (is_string(request()->query('mode')) ? request()->query('mode') : 'login');
        if (!in_array($mode, ['login', 'signup'], true)) $mode = 'login';
        $user = auth_user();
        if ($user && $authBusiness !== '') {
            return auth_redirect(business_customer_auth_destination(auth_db(), (int)$user['id'], $authBusiness));
        }
        if ($user && $mode === 'signup') {
            if ($platformTheme && $authBusiness === '') {
                $db = auth_db();
                return auth_redirect(auth_user_can_access_professional($db, (int)$user['id']) ? route('professional-workspace') : route('professional-enrollment'));
            }
            return auth_redirect(platform_auth_destination($authTheme, $authNext, $authBusiness));
        }
        $errors = [];
        $showVerifyLink = false;
        $notice = (string)(session('auth_notice') ?? '');
        session()->forget(['auth_notice']);
        $values = [
            'first_name' => post_text('first_name'),
            'last_name' => post_text('last_name'),
            'email' => post_text('email'),
            'phone' => post_text('phone'),
        ];
        $params = [];
        foreach (['space', 'date', 'duration', 'people', 'business'] as $key) {
            if (is_string(request()->query($key))) $params[$key] = request()->query($key);
            if (is_string(request()->post($key))) $params[$key] = request()->post($key);
        }

        if (request()->isMethod('POST')) {
            $action = (is_string(request()->post('action')) ? request()->post('action') : 'login');
            $mode = $action === 'signup' ? 'signup' : 'login';
            if (!auth_verify_csrf()) {
                $errors[] = 'Your security token expired. Reload the page and try again.';
            } else {
                $email = strtolower(trim(post_text('email')));
                $password = post_text('password');
                $values['email'] = $email;

                try {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                        $errors[] = 'Enter a valid email address.';
                    }

                    if ($action === 'signup') {
                        $firstName = trim(post_text('first_name'));
                        $lastName = trim(post_text('last_name'));
                        $phone = trim(post_text('phone'));
                        $values['first_name'] = $firstName;
                        $values['last_name'] = $lastName;
                        $values['phone'] = $phone;
                        if ($firstName === '' || mb_strlen($firstName) > 100) $errors[] = 'Enter your first name (up to 100 characters).';
                        if ($lastName === '' || mb_strlen($lastName) > 100) $errors[] = 'Enter your last name (up to 100 characters).';
                        if ($phone !== '' && (strlen($phone) > 30 || preg_match('/^[+0-9().\-\s]+$/u', $phone) !== 1)) $errors[] = 'Enter a valid phone number with up to 30 characters.';
                        if ($passwordError = auth_password_error($password)) $errors[] = $passwordError;
                        if ($password !== post_text('password_confirm')) $errors[] = 'Passwords do not match.';
                        if (empty(request()->post('terms'))) $errors[] = 'Accept the Terms and Privacy Policy to create an account.';
                        if (!auth_rate_allowed('signup-ip', auth_client_ip(), 6, 60)) $errors[] = 'Too many sign-up attempts. Try again in an hour.';
                        if (!$errors) {
                            $turnstileError = turnstile_configuration_error();
                            if ($turnstileError !== null) $errors[] = $turnstileError;
                            elseif (!turnstile_verify_token(post_text('cf-turnstile-response'), 'signup')) {
                                $errors[] = 'Please complete the bot check and try again.';
                            }
                        }

                        if (!$errors) {
                            $db = auth_db();
                            $customerBusiness = null;
                            if ($authBusiness !== '') {
                                $customerBusiness = business_customer_lookup($db, $authBusiness, true);
                                if (!$customerBusiness) $errors[] = 'This business is not currently accepting customer registrations.';
                            }
                            $check = $db->prepare('SELECT id FROM users WHERE email=? AND deleted_at IS NULL LIMIT 1');
                            $check->execute([$email]);
                            if (!$errors && $check->fetch()) {
                                $errors[] = 'We could not create this account. If you already have a SYNKRA account, sign in first; otherwise review your details and try again.';
                            } elseif (!$errors) {
                                $db->beginTransaction();
                                $publicId = sprintf('%s-%s-%s-%s-%s', bin2hex(random_bytes(4)), bin2hex(random_bytes(2)), bin2hex(random_bytes(2)), bin2hex(random_bytes(2)), bin2hex(random_bytes(6)));
                                $insert = $db->prepare("INSERT INTO users (public_id, first_name, last_name, email, phone, password_hash, status, password_changed_at)
                                    VALUES (?, ?, ?, ?, ?, ?, 'pending', UTC_TIMESTAMP())");
                                $insert->execute([$publicId, $firstName, $lastName, $email, $phone !== '' ? $phone : null, password_hash($password, PASSWORD_DEFAULT)]);
                                $userId = (int)$db->lastInsertId();
                                if ($professionalRegistrationRequest) {
                                    $enroll = $db->prepare("INSERT INTO professional_enrollments (user_id, status) VALUES (?, 'enrolled')");
                                    $enroll->execute([$userId]);
                                } else {
                                    $assignClient = $db->prepare("INSERT INTO user_roles (user_id, role_code) VALUES (?, 'client') ON DUPLICATE KEY UPDATE revoked_at=NULL");
                                    $assignClient->execute([$userId]);
                                    if ($customerBusiness) {
                                        $membership = $db->prepare("INSERT INTO business_customers (business_id,user_id,registered_at,status) VALUES (?, ?, UTC_TIMESTAMP(), 'active')");
                                        $membership->execute([(int)$customerBusiness['id'], $userId]);
                                    }
                                }
                                $verificationToken = auth_issue_email_verification($db, $userId, $email);
                                $db->commit();

                                try {
                                    send_verification_email($email, $firstName, $verificationToken, $authTheme, $authNext, $authBusiness, $db, $userId);
                                    session()->put('auth_notice', 'Your account was created. Check your inbox for the verification link before signing in.');
                                } catch (Throwable $mailError) {
                                    error_log('SYNKRA verification email delivery failed.');
                                    $missingMailConfig = mailer_missing_configuration();
                                    session()->put('auth_notice_error', true);
                                    session()->put('auth_notice', $missingMailConfig
                                        ? 'Your account was created, but verification email is not configured. Missing: ' . implode(', ', $missingMailConfig) . '. Configure email delivery, then request a new link.'
                                        : 'Your account was created, but the verification email could not be delivered. Check the mail server settings and request a new link.');
                                }
                                return auth_redirect(platform_auth_url(route('verify-email'), $authTheme, $authNext, ['business' => $authBusiness]));
                            }
                        }
                    } elseif ($action === 'login') {
                        if ($password === '') $errors[] = 'Enter your password.';
                        if (!auth_rate_allowed('signin-ip', auth_client_ip(), 12, 15)
                            || !auth_rate_allowed('signin-account', $email, 8, 15)) {
                            $errors[] = 'Too many sign-in attempts. Try again in 15 minutes.';
                        }

                        if (!$errors) {
                            $query = auth_db()->prepare("SELECT id, first_name, last_name, email, password_hash, status, email_verified_at
                                FROM users WHERE email=? AND deleted_at IS NULL LIMIT 1");
                            $query->execute([$email]);
                            $account = $query->fetch();
                            // Toujours vérifier un mot de passe, même sans compte : le temps de réponse ne révèle pas quels e-mails existent.
                            $dummyHash = '$2y$10$slm10B2xDDg7S03zERNxEeWYqoK1pLgbqmCwwTAhf.aT63y65ChF.';
                            $passwordOk = password_verify($password, is_array($account) ? (string)$account['password_hash'] : $dummyHash);
                            if (!$account || !$passwordOk) {
                                $errors[] = 'Email address or password is incorrect.';
                            } elseif ($account['status'] === 'pending' || ($account['status'] === 'active' && empty($account['email_verified_at']))) {
                                $errors[] = 'Verify your email address before signing in.';
                                $showVerifyLink = true;
                            } elseif ($account['status'] !== 'active') {
                                $errors[] = 'Email address or password is incorrect.';
                            } else {
                                $db = auth_db();
                                if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
                                    $db->prepare("UPDATE users SET password_hash=? WHERE id=? AND status='active' AND email_verified_at IS NOT NULL AND deleted_at IS NULL")
                                        ->execute([password_hash($password, PASSWORD_DEFAULT), $account['id']]);
                                }
                                if (!auth_login($account, !empty(request()->post('remember')))) {
                                    $errors[] = 'Email address or password is incorrect.';
                                } else {
                                    session()->put('auth_notice', 'Welcome back. You are signed in.');
                                    if ($authTheme === 'platform' && $authBusiness === '') {
                                        session()->forget(['auth_notice']);
                                        return auth_redirect(auth_user_can_access_professional($db, (int)$account['id']) ? route('professional-workspace') : route('professional-enrollment'));
                                    }
                                    return auth_redirect(platform_auth_destination($authTheme, $authNext, $authBusiness));
                                }
                            }
                        }
                    } else {
                        $errors[] = 'This form action is not supported.';
                    }
                } catch (Throwable $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    if ($e instanceof PDOException && $e->getCode() === '23000' && $action === 'signup') {
                        $errors[] = 'We could not create this account. If you already have a SYNKRA account, sign in first; otherwise review your details and try again.';
                    } else {
                        error_log('SYNKRA account access error: ' . $e->getMessage());
                        $errors[] = 'Account access is temporarily unavailable. Check the database connection and try again.';
                        if (($hint = synkra_dev_db_hint($e)) !== '') $errors[] = $hint;
                    }
                }
            }
        }

        if ($user && $mode === 'login' && request()->isMethod('GET')) {
            $notice = 'You are already signed in as ' . $user['email'] . '. Sign in below to switch accounts.';
        }
        $formParams = $params;
        if ($platformTheme) { $formParams['theme'] = 'platform'; $formParams['next'] = $authNext; $formParams['mode'] = $mode; }
        if ($authBusiness !== '') $formParams['business'] = $authBusiness;
        $formTarget = $platformTheme && $mode === 'signup' ? route('professional-register') : route('login');
        $formAction = $formTarget . ($formParams ? '?' . http_build_query($formParams, '', '&', PHP_QUERY_RFC3986) : '');
        $key ??= null;
        return view('auth.login', compact('authBusiness', 'authNext', 'authTheme', 'errors', 'formAction', 'mode', 'notice', 'params', 'platformTheme',
            'showVerifyLink', 'turnstileSiteKey', 'values'));
    }

    public function logout()
    {
        if (!request()->isMethod('POST')) {
            response_status(405);
            response_header('Allow: POST');
            response_header('Content-Type: text/html; charset=utf-8');
            return response('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign out · SYNKRA</title><body><main><h1>Use the sign-out button</h1><p>For your security, sign out must be submitted from an authenticated page.</p><a href="' . e(route('platform')) . '">Return to SYNKRA</a></main></body></html>');
        }
        if (!auth_verify_csrf()) { response_status(403); return response('Invalid request token.'); }
        $returnTo = is_string(request()->post('return_to')) ? request()->post('return_to') : 'coworking';
        $businessId = is_string(request()->post('business_public_id')) ? strtolower(trim(request()->post('business_public_id'))) : '';
        auth_logout();
        $destination = route('site.legacy');
        if ($returnTo === 'platform') {
            $destination = route('platform') . '#main';
        } elseif ($returnTo === 'business' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessId) === 1) {
            $destination = route('site') . '?business=' . rawurlencode($businessId);
        }
        return redirect($destination, 303);
    }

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

    public function verifyEmail()
    {
        $authContext = platform_auth_context();
        $authTheme = $authContext['theme'];
        $authNext = $authContext['next'];
        $authBusiness = $authContext['business'];
        $platformTheme = $authTheme === 'platform';
        $turnstileSiteKey = turnstile_site_key();

        $errors = [];
        $notice = (string)(session('auth_notice') ?? '');
        $noticeError = !empty(session('auth_notice_error'));
        session()->forget(['auth_notice', 'auth_notice_error']);
        $token = (is_string(request()->post('token')) ? request()->post('token') : query_text('token'));
        $tokenValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
        $showConfirmation = false;

        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = 'Your security token expired. Reload the page and try again.';
            } else {
                $action = post_text('verification_action');
                if ($action === 'resend') {
                    $email = strtolower(trim(post_text('email')));
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                        $errors[] = 'Enter a valid email address.';
                    } elseif (!auth_rate_allowed('email-verify-ip', auth_client_ip(), 6, 60)
                        || !auth_rate_allowed('email-verify-account', $email, 3, 60)) {
                        $errors[] = 'Too many verification requests. Wait an hour before trying again.';
                    } else {
                        $turnstileError = turnstile_configuration_error();
                        if ($turnstileError !== null) {
                            $errors[] = $turnstileError;
                        } elseif (!turnstile_verify_token(post_text('cf-turnstile-response'), 'resend')) {
                            $errors[] = 'Please complete the bot check and try again.';
                        }
                    }

                    if (!$errors) {
                        try {
                            $db = auth_db();
                            $find = $db->prepare('SELECT id, first_name, email, status, email_verified_at FROM users WHERE email=? AND deleted_at IS NULL LIMIT 1');
                            $find->execute([$email]);
                            $account = $find->fetch();
                            if ($account && ($account['status'] === 'pending' || empty($account['email_verified_at']))) {
                                $db->beginTransaction();
                                $lock = $db->prepare('SELECT id, first_name, email, status, email_verified_at FROM users WHERE id=? AND deleted_at IS NULL LIMIT 1 FOR UPDATE');
                                $lock->execute([(int)$account['id']]);
                                $account = $lock->fetch();
                                if ($account && ($account['status'] === 'pending' || empty($account['email_verified_at']))) {
                                    $resendToken = auth_issue_email_verification($db, (int)$account['id'], (string)$account['email']);
                                    $db->commit();
                                    try {
                                        send_verification_email((string)$account['email'], (string)$account['first_name'], $resendToken, $authTheme, $authNext, $authBusiness, $db, (int)$account['id']);
                                    } catch (Throwable $mailError) {
                                        error_log('SYNKRA verification resend failed.');
                                        $missing = mailer_missing_configuration();
                                        $errors[] = $missing
                                            ? 'Email delivery is not configured. Missing: ' . implode(', ', $missing) . '.'
                                            : 'Email delivery is temporarily unavailable. Try again later.';
                                    }
                                } else {
                                    $db->rollBack();
                                }
                            }
                            if (!$errors) $notice = 'If this address belongs to an account that needs verification, a new link has been sent.';
                        } catch (Throwable $e) {
                            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                            error_log('SYNKRA verification resend request failed.');
                            $errors[] = 'Verification is temporarily unavailable. Please try again later.';
                        }
                    }
                } elseif ($action === 'confirm') {
                    if (!auth_rate_allowed('email-verify-confirm-ip', auth_client_ip(), 12, 15)) {
                        $errors[] = 'Too many verification attempts. Wait 15 minutes and try again.';
                    } elseif (!$tokenValid) {
                        $errors[] = 'This verification link is invalid or expired. Request a new link.';
                    } else {
                        try {
                            $db = auth_db();
                            $db->beginTransaction();
                            $lookup = $db->prepare("SELECT t.id, t.user_id, t.email, u.email AS current_email, u.status
                                FROM email_verification_tokens t JOIN users u ON u.id=t.user_id
                                WHERE t.token_hash=? AND t.used_at IS NULL AND t.expires_at > UTC_TIMESTAMP()
                                AND u.deleted_at IS NULL LIMIT 1 FOR UPDATE");
                            $lookup->execute([hash('sha256', $token)]);
                            $verification = $lookup->fetch();
                            if (!$verification || !hash_equals((string)$verification['email'], (string)$verification['current_email'])) {
                                $db->rollBack();
                                $errors[] = 'This verification link is invalid or expired. Request a new link.';
                            } else {
                                $db->prepare("UPDATE users SET status='active', email_verified_at=UTC_TIMESTAMP() WHERE id=? AND deleted_at IS NULL")
                                    ->execute([(int)$verification['user_id']]);
                                $db->prepare('UPDATE email_verification_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')
                                    ->execute([(int)$verification['user_id']]);
                                $db->commit();
                                session()->put('auth_notice', 'Your email is verified. You can now sign in.');
                                return auth_redirect(platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]));
                            }
                        } catch (Throwable $e) {
                            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                            error_log('SYNKRA email verification failed: ' . $e->getMessage());
                            $errors[] = 'Email verification is temporarily unavailable. Please try again later.';
                        }
                    }
                } else {
                    $errors[] = 'That verification action is not available.';
                }
            }
        }

        if (request()->isMethod('GET') && $tokenValid) {
            try {
                $lookup = auth_db()->prepare("SELECT t.id FROM email_verification_tokens t JOIN users u ON u.id=t.user_id
                    WHERE t.token_hash=? AND t.used_at IS NULL AND t.expires_at > UTC_TIMESTAMP()
                    AND t.email=u.email AND u.deleted_at IS NULL LIMIT 1");
                $lookup->execute([hash('sha256', $token)]);
                $showConfirmation = (bool)$lookup->fetchColumn();
                if (!$showConfirmation) $errors[] = 'This verification link is invalid or expired. Request a new link.';
            } catch (Throwable $e) {
                error_log('SYNKRA verification link lookup failed: ' . $e->getMessage());
                $errors[] = 'Email verification is temporarily unavailable. Please try again later.';
            }
        } elseif (request()->isMethod('GET') && $token !== '') {
            $errors[] = 'This verification link is invalid or expired. Request a new link.';
        }
        return view('auth.verify-email', compact('authBusiness', 'authNext', 'authTheme', 'errors', 'notice', 'noticeError', 'platformTheme',
            'showConfirmation', 'token', 'turnstileSiteKey'));
    }

    /** Inscription d'un professionnel : la route elle-même décide du type de compte, jamais un champ du formulaire. */
    public function professionalRegister()
    {
        if (!request()->isMethod('POST')) {
            $user = auth_user();
            if ($user) {
                return auth_redirect(auth_user_can_access_professional(auth_db(), (int)$user['id'])
                    ? route('professional-workspace')
                    : route('professional-enrollment'));
            }
            return auth_redirect(route('login') . '?theme=platform&mode=signup&next=build');
        }
        $this->professionalRegistration = true;
        request()->query->add(['theme' => 'platform', 'mode' => 'signup', 'next' => 'build']);
        request()->request->add(['theme' => 'platform', 'next' => 'build', 'action' => 'signup']);
        return $this->login();
    }
}
