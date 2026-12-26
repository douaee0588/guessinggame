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
        if ($rawBusinessInput !== '' && $businessInput === '') return synkra_render_status_page(404, 'Compte indisponible', 'Cette page de compte n’est pas disponible.', [['label'=>'Retour à SYNKRA','href'=>route('platform')]]);
        if ($businessInput !== '') {
            $businessContext = business_customer_lookup(auth_db(), $businessInput, false);
            if (!$businessContext) return synkra_render_status_page(404, 'Compte indisponible', 'Cette page de compte n’est pas disponible.', [['label'=>'Retour à SYNKRA','href'=>route('platform')]]);
            // Un compte sans rôle client n'a pas d'inscription à faire : son compte s'ouvre directement.
            if (!auth_user_has_role('client')) return auth_redirect(route('account'));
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
            return response('Votre compte est momentanément indisponible. Réessayez dans un instant.');
        }

        $profile = [
            'first_name' => (string)$account['first_name'],
            'last_name' => (string)$account['last_name'],
            'email' => (string)$account['email'],
            'phone' => (string)($account['phone'] ?? ''),
        ];

        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = 'Votre session a expiré. Rechargez la page et réessayez.';
            } else {
                $action = post_text('account_action');
                try {
                    if ($action === 'delete_account') {
                        $currentPassword = post_text('delete_password');
                        $confirmation = strtoupper(trim(post_text('delete_confirmation')));
                        if ($currentPassword === '') $errors[] = 'Entrez votre mot de passe actuel pour continuer.';
                        if ($confirmation !== 'SUPPRIMER') $errors[] = 'Écrivez SUPPRIMER pour confirmer.';
                        if (empty(request()->post('confirm_delete'))) $errors[] = 'Cochez la case : cette action est définitive.';
                        if (!auth_rate_allowed('account-delete-ip', auth_client_ip(), 5, 15)
                            || !auth_rate_allowed('account-delete-user', (string)$account['id'], 5, 15)) {
                            $errors[] = 'Trop d’essais. Réessayez dans 15 minutes.';
                        }

                        if (!$errors) {
                            $db = auth_db();
                            $db->beginTransaction();
                            $lock = $db->prepare("SELECT password_hash FROM users WHERE id=? AND status='active' AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                            $lock->execute([(int)$account['id']]);
                            $lockedAccount = $lock->fetch();
                            if (!$lockedAccount || !password_verify($currentPassword, (string)$lockedAccount['password_hash'])) {
                                $db->rollBack();
                                $errors[] = 'Mot de passe actuel incorrect. Votre compte n’est pas supprimé.';
                            } else {
                                auth_soft_delete_user($db, (int)$account['id']);
                                $db->commit();
                                auth_cookie('synkra_remember', '', time() - 3600);
                                session()->invalidate();
                                session()->put(['auth_notice' => 'Votre compte est supprimé et vos informations personnelles sont effacées. L’historique des réservations est gardé sans votre nom.']);
                                return auth_redirect(route('login'));
                            }
                        }            } elseif ($action === 'save_profile') {
                        foreach ($profile as $key => $_) $profile[$key] = trim(post_text($key));
                        if ($profile['first_name'] === '' || mb_strlen($profile['first_name']) > 100) $errors[] = 'Entrez votre prénom (100 caractères maximum).';
                        if ($profile['last_name'] === '' || mb_strlen($profile['last_name']) > 100) $errors[] = 'Entrez votre nom (100 caractères maximum).';
                        if (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL) || strlen($profile['email']) > 190) $errors[] = 'Entrez une adresse e-mail valide.';
                        if (strlen($profile['phone']) > 30) $errors[] = 'Le téléphone doit avoir 30 caractères maximum.';
                        if (!$errors) {
                            $db = auth_db();
                            $newEmail = strtolower($profile['email']);
                            $emailChanged = $newEmail !== strtolower((string)$account['email']);
                            if ($emailChanged && (!auth_rate_allowed('email-verify-change-ip', auth_client_ip(), 3, 60)
                                || !auth_rate_allowed('email-verify-change-account', (string)$account['id'], 3, 60))) {
                                $errors[] = 'Trop de changements d’e-mail. Réessayez dans une heure.';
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
                                    $verificationNotice = 'Votre e-mail est changé. Vérifiez la nouvelle adresse avant de vous reconnecter.';
                                } catch (Throwable $mailError) {
                                    error_log('SYNKRA changed-email verification failed.');
                                    $missingMailConfig = mailer_missing_configuration();
                                    $verificationNotice = $missingMailConfig
                                        ? 'Votre e-mail est changé, mais l’envoi d’e-mails n’est pas configuré. Il manque : ' . implode(', ', $missingMailConfig) . '. Configurez l’envoi, puis demandez un nouveau lien.'
                                        : 'Votre e-mail est changé, mais le message de vérification n’est pas parti. Demandez un nouveau lien.';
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
                                $notice = 'Vos informations sont enregistrées.';
                            }
                        }
                    } elseif ($action === 'change_password') {
                        $currentPassword = post_text('current_password');
                        $newPassword = post_text('new_password');
                        $confirmPassword = post_text('confirm_password');
                        if (!password_verify($currentPassword, (string)$account['password_hash'])) $errors[] = 'Mot de passe actuel incorrect.';
                        if ($passwordError = auth_password_error($newPassword)) $errors[] = $passwordError;
                        if ($newPassword !== $confirmPassword) $errors[] = 'Les deux nouveaux mots de passe sont différents.';
                        if (!$errors) {
                            $db = auth_db();
                            $db->beginTransaction();
                            $db->prepare('UPDATE users SET password_hash=?, password_changed_at=UTC_TIMESTAMP() WHERE id=?')
                                ->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$account['id']]);
                            $db->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND session_token_hash<>? AND revoked_at IS NULL')
                                ->execute([(int)$account['id'], (string)session('auth_session_hash')]);
                            $db->commit();
                            $notice = 'Votre mot de passe est changé. Vos autres appareils sont déconnectés.';
                            session()->regenerateToken();
                        }
                    } else {
                        $errors[] = 'Cette action n’est pas disponible.';
                    }
                } catch (DomainException $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    $errors[] = $e->getMessage();
                } catch (PDOException $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    if ($e->getCode() === '23000') $errors[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
                    else {
                        error_log('SYNKRA account update failed: ' . $e->getMessage());
                        $errors[] = 'Vos modifications n’ont pas pu être enregistrées. Réessayez.';
                    }
                } catch (Throwable $e) {
                    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA account update failed: ' . $e->getMessage());
                    $errors[] = 'Vos modifications n’ont pas pu être enregistrées. Réessayez.';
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
        $joined = module_format_datetime((string)$account['created_at'], withTime: false);
        $logoutReturnTo = $businessPublicId !== '' ? 'business' : 'platform';
        $reservationsUrl = route('reservations') . ($businessPublicId !== '' ? '?business=' . rawurlencode($businessPublicId) : ($accountTheme === 'platform' ? '?theme=platform' : ''));
        return $this->page('account.account', 'Mon compte', [
            'area' => $accountIsAdmin ? 'admin' : (auth_user_has_role('client') ? 'client' : 'auto'), 'icon' => 'user', 'photo' => 'assets/platform/gate/porte-ouverte.jpg',
            'subtitle' => sprintf(t('Bienvenue, %s. Vos informations, votre sécurité et vos réservations.'), (string)$account['first_name']),
            'back' => $businessPublicId !== '' ? ['Retour à l’entreprise', $accountReturnUrl] : null,
            'styles' => ['css/gestion.css?v=design1'],
        ], compact('account', 'accountActionUrl', 'accountCanUseProfessional', 'accountCustomerAccess', 'accountIsAdmin',
            'businessPublicId', 'errors', 'joined', 'logoutReturnTo', 'notice', 'profile', 'reservationsUrl'));
    }
}
