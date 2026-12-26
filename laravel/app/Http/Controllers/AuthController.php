<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;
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
                $errors[] = 'Votre session a expiré. Rechargez la page et réessayez.';
            } else {
                $email = strtolower(trim(post_text('email')));
                $password = post_text('password');
                $values['email'] = $email;

                try {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                        $errors[] = 'Entrez une adresse e-mail valide.';
                    }

                    if ($action === 'signup') {
                        $firstName = trim(post_text('first_name'));
                        $lastName = trim(post_text('last_name'));
                        $phone = trim(post_text('phone'));
                        $values['first_name'] = $firstName;
                        $values['last_name'] = $lastName;
                        $values['phone'] = $phone;
                        if ($firstName === '' || mb_strlen($firstName) > 100) $errors[] = 'Entrez votre prénom (100 caractères maximum).';
                        if ($lastName === '' || mb_strlen($lastName) > 100) $errors[] = 'Entrez votre nom (100 caractères maximum).';
                        if ($phone !== '' && (strlen($phone) > 30 || preg_match('/^[+0-9().\-\s]+$/u', $phone) !== 1)) $errors[] = 'Entrez un numéro de téléphone valide.';
                        if ($passwordError = auth_password_error($password)) $errors[] = $passwordError;
                        if ($password !== post_text('password_confirm')) $errors[] = 'Les deux mots de passe sont différents.';
                        if (empty(request()->post('terms'))) $errors[] = 'Acceptez les conditions et la politique de confidentialité pour créer un compte.';
                        if (!auth_rate_allowed('signup-ip', auth_client_ip(), 6, 60)) $errors[] = 'Trop d’essais. Réessayez dans une heure.';
                        if (!$errors) {
                            $turnstileError = turnstile_configuration_error();
                            if ($turnstileError !== null) $errors[] = $turnstileError;
                            elseif (!turnstile_verify_token(post_text('cf-turnstile-response'), 'signup')) {
                                $errors[] = 'Cochez la vérification anti-robot et réessayez.';
                            }
                        }

                        if (!$errors) {
                            $db = auth_db();
                            $customerBusiness = null;
                            if ($authBusiness !== '') {
                                $customerBusiness = business_customer_lookup($db, $authBusiness, true);
                                if (!$customerBusiness) $errors[] = 'Cette entreprise n’accepte pas de nouveaux clients pour le moment.';
                            }
                            $check = $db->prepare('SELECT id FROM users WHERE email=? AND deleted_at IS NULL LIMIT 1');
                            $check->execute([$email]);
                            if (!$errors && $check->fetch()) {
                                $errors[] = 'Ce compte n’a pas pu être créé. Si vous avez déjà un compte SYNKRA, connectez-vous. Sinon, vérifiez vos informations et réessayez.';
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
                                    session()->put('auth_notice', 'Votre compte est créé. Ouvrez le lien reçu par e-mail avant de vous connecter.');
                                } catch (Throwable $mailError) {
                                    error_log('SYNKRA verification email delivery failed.');
                                    $missingMailConfig = mailer_missing_configuration();
                                    session()->put('auth_notice_error', true);
                                    session()->put('auth_notice', $missingMailConfig
                                        ? 'Votre compte est créé, mais l’envoi d’e-mails n’est pas configuré. Il manque : ' . implode(', ', $missingMailConfig) . '. Configurez l’envoi, puis demandez un nouveau lien.'
                                        : 'Votre compte est créé, mais l’e-mail de vérification n’est pas parti. Demandez un nouveau lien.');
                                }
                                return auth_redirect(platform_auth_url(route('verify-email'), $authTheme, $authNext, ['business' => $authBusiness]));
                            }
                        }
                    } elseif ($action === 'login') {
                        if ($password === '') $errors[] = 'Entrez votre mot de passe.';
                        if (!auth_rate_allowed('signin-ip', auth_client_ip(), 12, 15)
                            || !auth_rate_allowed('signin-account', $email, 8, 15)) {
                            $errors[] = 'Trop d’essais. Réessayez dans 15 minutes.';
                        }

                        if (!$errors) {
                            [$account, $passwordOk] = $this->checkPassword($email, $password);
                            if (!$account || !$passwordOk) {
                                $errors[] = 'E-mail ou mot de passe incorrect.';
                            } elseif ($account['status'] === 'pending' || ($account['status'] === 'active' && empty($account['email_verified_at']))) {
                                $errors[] = 'Vérifiez votre adresse e-mail avant de vous connecter.';
                                $showVerifyLink = true;
                            } elseif ($account['status'] !== 'active') {
                                $errors[] = 'E-mail ou mot de passe incorrect.';
                            } elseif (in_array('synkra_admin', auth_active_roles_for_user_id(auth_db(), (int)$account['id']), true)) {
                                // Les administrateurs ont leur propre page de connexion.
                                return auth_redirect(route('admin.login'));
                            } else {
                                $db = auth_db();
                                if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
                                    $db->prepare("UPDATE users SET password_hash=? WHERE id=? AND status='active' AND email_verified_at IS NOT NULL AND deleted_at IS NULL")
                                        ->execute([password_hash($password, PASSWORD_DEFAULT), $account['id']]);
                                }
                                $remember = !empty(request()->post('remember'));
                                if (two_factor_enabled($db, (int)$account['id'])) {
                                    // Mot de passe bon, mais pas encore connecté : la page suivante demande le code reçu par e-mail.
                                    session()->regenerate();
                                    $sent = two_factor_send($db, (int)$account['id'], 'login', ['remember' => $remember, 'theme' => $authTheme, 'next' => $authNext, 'business' => $authBusiness]);
                                    if (!$sent) session()->put('auth_notice', 'L’e-mail n’est pas parti. Utilisez un code de secours ou réessayez dans un instant.');
                                    return auth_redirect(route('two-factor'));
                                }
                                if (!auth_login($account, $remember)) {
                                    $errors[] = 'E-mail ou mot de passe incorrect.';
                                } else {
                                    return $this->afterLogin($db, (int)$account['id'], $authTheme, $authNext, $authBusiness);
                                }
                            }
                        }
                    } else {
                        $errors[] = 'Cette action n’est pas disponible.';
                    }
                } catch (ModuleException $e) {
                    $errors[] = $e->getMessage();
                } catch (Throwable $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    if ($e instanceof PDOException && $e->getCode() === '23000' && $action === 'signup') {
                        $errors[] = 'Ce compte n’a pas pu être créé. Si vous avez déjà un compte SYNKRA, connectez-vous. Sinon, vérifiez vos informations et réessayez.';
                    } else {
                        error_log('SYNKRA account access error: ' . $e->getMessage());
                        $errors[] = 'La connexion est momentanément indisponible. Réessayez dans un moment.';
                        if (($hint = synkra_dev_db_hint($e)) !== '') $errors[] = $hint;
                    }
                }
            }
        }

        if ($user && $mode === 'login' && request()->isMethod('GET')) {
            $notice = 'Vous êtes déjà connecté·e avec ' . $user['email'] . '. Connectez-vous ci-dessous pour changer de compte.';
        }
        $formParams = $params;
        if ($platformTheme) { $formParams['theme'] = 'platform'; $formParams['next'] = $authNext; $formParams['mode'] = $mode; }
        if ($authBusiness !== '') $formParams['business'] = $authBusiness;
        $action = static fn(string $page, string $to): string => $page . (($p = $platformTheme ? ['mode' => $to] + $formParams : $formParams) ? '?' . http_build_query($p, '', '&', PHP_QUERY_RFC3986) : '');
        $loginAction = $action(route('login'), 'login');
        $signupAction = $action($platformTheme ? route('professional-register') : route('login'), 'signup');
        $formAction = $mode === 'signup' ? $signupAction : $loginAction;
        $key ??= null;
        return view('auth.login', compact('authBusiness', 'authNext', 'authTheme', 'errors', 'formAction', 'loginAction', 'signupAction', 'mode', 'notice', 'params', 'platformTheme',
            'showVerifyLink', 'turnstileSiteKey', 'values'));
    }

    /** @return array{0:array|false,1:bool} compte trouvé et mot de passe bon */
    private function checkPassword(string $email, string $password): array
    {
        $query = auth_db()->prepare("SELECT id, first_name, last_name, email, password_hash, status, email_verified_at
            FROM users WHERE email=? AND deleted_at IS NULL LIMIT 1");
        $query->execute([$email]);
        $account = $query->fetch();
        // Toujours vérifier un mot de passe, même sans compte : le temps de réponse ne révèle pas quels e-mails existent.
        $dummyHash = '$2y$10$slm10B2xDDg7S03zERNxEeWYqoK1pLgbqmCwwTAhf.aT63y65ChF.';
        return [$account, password_verify($password, is_array($account) ? (string)$account['password_hash'] : $dummyHash)];
    }

    /** Connexion réservée aux administrateurs. Un autre compte reçoit le même message qu'un mauvais mot de passe. */
    public function adminLogin()
    {
        if (auth_user_has_role('synkra_admin')) return auth_redirect(route('admin.dashboard'));
        $errors = [];
        $email = strtolower(trim(post_text('email')));
        $notice = (string)session()->pull('auth_notice', '');
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('signin-ip', auth_client_ip(), 12, 15) || !auth_rate_allowed('signin-account', $email, 8, 15)) throw new ModuleException('Trop d’essais. Réessayez dans 15 minutes.', 429);
                [$account, $passwordOk] = $this->checkPassword($email, (string)request()->post('password'));
                $db = auth_db();
                if (!$account || !$passwordOk || $account['status'] !== 'active' || empty($account['email_verified_at'])
                    || !in_array('synkra_admin', auth_active_roles_for_user_id($db, (int)$account['id']), true)) throw new ModuleException('E-mail ou mot de passe incorrect.');
                if (two_factor_enabled($db, (int)$account['id'])) {
                    session()->regenerate();
                    if (!two_factor_send($db, (int)$account['id'], 'login', ['remember' => false, 'theme' => 'platform', 'next' => '', 'business' => ''])) session()->put('auth_notice', 'L’e-mail n’est pas parti. Utilisez un code de secours ou réessayez dans un instant.');
                    return auth_redirect(route('two-factor'));
                }
                if (!auth_login($account, false)) throw new ModuleException('E-mail ou mot de passe incorrect.');
                return auth_redirect(route('admin.dashboard'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            } catch (PDOException $e) {
                error_log('SYNKRA admin login error: ' . $e->getMessage());
                $errors[] = 'La base de données ne répond pas. Réessayez dans un moment.';
            }
        }
        return view('auth.admin-login', compact('errors', 'email', 'notice'));
    }

    /** Page à ouvrir juste après la connexion. */
    private function afterLogin(PDO $db, int $userId, string $theme, string $next, string $business)
    {
        if (auth_user_has_role('synkra_admin')) return auth_redirect(route('admin.dashboard'));
        session()->put('auth_notice', 'Bienvenue. Vous êtes connecté·e.');
        if ($theme === 'platform' && $business === '') {
            session()->forget(['auth_notice']);
            if (auth_user_can_access_professional($db, $userId)) return auth_redirect(route('professional-workspace'));
            // Un client va vers les services, sauf s'il a demandé à créer une entreprise.
            return auth_redirect(in_array($next, ['build', 'professional-workspace'], true) ? route('professional-enrollment') : route('services.index'));
        }
        return auth_redirect(platform_auth_destination($theme, $next, $business));
    }

    /** Deuxième étape de la connexion : le code reçu par e-mail. */
    public function twoFactor()
    {
        $pending = session('two_factor');
        if (!is_array($pending) || $pending['purpose'] !== 'login') return auth_redirect(route('login'));
        $db = auth_db();
        $errors = [];
        $notice = (string)session()->pull('auth_notice', '');
        if (request()->isMethod('POST')) {
            $notice = '';
            try {
                module_require_post_csrf();
                if (request()->post('action') === 'resend') {
                    $sent = two_factor_send($db, (int)$pending['user_id'], 'login', array_intersect_key($pending, array_flip(['remember', 'theme', 'next', 'business'])));
                    $notice = $sent ? 'Un nouveau code est envoyé.' : 'L’e-mail n’est pas parti. Utilisez un code de secours ou réessayez dans un instant.';
                } else {
                    two_factor_check($db, 'login', post_text('code'));
                    if (!auth_login(['id' => $pending['user_id']], (bool)$pending['remember'])) return auth_redirect(route('login'));
                    $db->prepare('UPDATE user_two_factor SET last_used_at=UTC_TIMESTAMP() WHERE user_id=?')->execute([$pending['user_id']]);
                    return $this->afterLogin($db, (int)$pending['user_id'], $pending['theme'], $pending['next'], $pending['business']);
                }
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        return view('auth.two-factor', ['errors' => $errors, 'notice' => $notice, 'authTheme' => $pending['theme'], 'authNext' => $pending['next'], 'authBusiness' => $pending['business'],
            'platformTheme' => $pending['theme'] === 'platform']);
    }

    public function logout()
    {
        if (!request()->isMethod('POST')) {
            response_status(405);
            response_header('Allow: POST');
            response_header('Content-Type: text/html; charset=utf-8');
            return response('<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Déconnexion · SYNKRA</title><body><main><h1>Utilisez le bouton de déconnexion</h1><p>Pour votre sécurité, déconnectez-vous depuis une page de votre compte.</p><a href="' . e(route('platform')) . '">Retour à SYNKRA</a></main></body></html>');
        }
        if (!auth_verify_csrf()) { response_status(403); return response('Votre session a expiré. Rechargez la page.'); }
        $returnTo = is_string(request()->post('return_to')) ? request()->post('return_to') : 'platform';
        $businessId = is_string(request()->post('business_public_id')) ? strtolower(trim(request()->post('business_public_id'))) : '';
        auth_logout();
        $destination = route('platform') . '#main';
        if ($returnTo === 'business' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessId) === 1) {
            $destination = route('site') . '?business=' . rawurlencode($businessId);
        }
        return redirect($destination, 303);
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
                $errors[] = 'Votre session a expiré. Rechargez la page et réessayez.';
            } else {
                $action = post_text('verification_action');
                if ($action === 'resend') {
                    $email = strtolower(trim(post_text('email')));
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                        $errors[] = 'Entrez une adresse e-mail valide.';
                    } elseif (!auth_rate_allowed('email-verify-ip', auth_client_ip(), 6, 60)
                        || !auth_rate_allowed('email-verify-account', $email, 3, 60)) {
                        $errors[] = 'Trop de demandes. Réessayez dans une heure.';
                    } else {
                        $turnstileError = turnstile_configuration_error();
                        if ($turnstileError !== null) {
                            $errors[] = $turnstileError;
                        } elseif (!turnstile_verify_token(post_text('cf-turnstile-response'), 'resend')) {
                            $errors[] = 'Cochez la vérification anti-robot et réessayez.';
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
                                            ? 'L’envoi d’e-mails n’est pas configuré. Il manque : ' . implode(', ', $missing) . '.'
                                            : 'L’envoi d’e-mails est momentanément indisponible. Réessayez plus tard.';
                                    }
                                } else {
                                    $db->rollBack();
                                }
                            }
                            if (!$errors) $notice = 'Si cette adresse a un compte à vérifier, un nouveau lien est envoyé.';
                        } catch (Throwable $e) {
                            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                            error_log('SYNKRA verification resend request failed.');
                            $errors[] = 'La vérification est momentanément indisponible. Réessayez plus tard.';
                        }
                    }
                } elseif ($action === 'confirm') {
                    if (!auth_rate_allowed('email-verify-confirm-ip', auth_client_ip(), 12, 15)) {
                        $errors[] = 'Trop d’essais. Réessayez dans 15 minutes.';
                    } elseif (!$tokenValid) {
                        $errors[] = 'Ce lien n’est plus valable. Demandez un nouveau lien.';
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
                                $errors[] = 'Ce lien n’est plus valable. Demandez un nouveau lien.';
                            } else {
                                $db->prepare("UPDATE users SET status='active', email_verified_at=UTC_TIMESTAMP() WHERE id=? AND deleted_at IS NULL")
                                    ->execute([(int)$verification['user_id']]);
                                $db->prepare('UPDATE email_verification_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND used_at IS NULL')
                                    ->execute([(int)$verification['user_id']]);
                                $db->commit();
                                session()->put('auth_notice', 'Votre e-mail est vérifié. Vous pouvez vous connecter.');
                                return auth_redirect(platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]));
                            }
                        } catch (Throwable $e) {
                            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                            error_log('SYNKRA email verification failed: ' . $e->getMessage());
                            $errors[] = 'La vérification est momentanément indisponible. Réessayez plus tard.';
                        }
                    }
                } else {
                    $errors[] = 'Cette action n’est pas disponible.';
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
                if (!$showConfirmation) $errors[] = 'Ce lien n’est plus valable. Demandez un nouveau lien.';
            } catch (Throwable $e) {
                error_log('SYNKRA verification link lookup failed: ' . $e->getMessage());
                $errors[] = 'La vérification est momentanément indisponible. Réessayez plus tard.';
            }
        } elseif (request()->isMethod('GET') && $token !== '') {
            $errors[] = 'Ce lien n’est plus valable. Demandez un nouveau lien.';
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
