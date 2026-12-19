<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/config/mailer.php';
require_once __DIR__ . '/backend/customer_membership.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$accountTheme = is_string($_GET['theme'] ?? null) && $_GET['theme'] === 'platform' ? 'platform' : 'coworking';
$rawBusinessInput = $accountTheme === 'platform' ? '' : (is_string($_GET['business'] ?? null) ? strtolower(trim($_GET['business'])) : '');
$businessInput = preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $rawBusinessInput) === 1 ? $rawBusinessInput : '';
$accountContextQuery = $accountTheme === 'platform' ? '?theme=platform' : ($businessInput !== '' ? '?business=' . rawurlencode($businessInput) : '');
$accountActionUrl = 'account.php' . $accountContextQuery;
$accountLoginUrl = $accountTheme === 'platform' ? 'login.php?theme=platform&next=platform' : 'login.php';
if ($accountTheme !== 'platform' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $businessInput) === 1) {
    $accountLoginUrl .= '?business=' . rawurlencode($businessInput);
}
$user = auth_user();
if (!$user) auth_redirect($accountLoginUrl);
$accountCanUseProfessional = false;
try {
    $accountCanUseProfessional = auth_user_can_access_professional(auth_db(), (int)$user['id']);
} catch (Throwable $e) {
    error_log('SYNKRA account workspace navigation lookup failed.');
}
$accountIsAdmin = auth_user_has_role('synkra_admin');
$businessPublicId = $businessInput;
$accountReturnUrl = $accountTheme === 'platform' ? 'platform.php#main' : 'modules/00-services/index.php';
if ($rawBusinessInput !== '' && $businessInput === '') synkra_render_status_page(404, 'Business account unavailable', 'This business account view is not available.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]);
if ($businessInput !== '') {
    $businessContext = business_customer_lookup(auth_db(), $businessInput, false);
    if (!$businessContext) synkra_render_status_page(404, 'Business account unavailable', 'This business account view is not available.', [['label'=>'Return to SYNKRA','href'=>'platform.php']]);
    if (!business_customer_is_active_member(auth_db(), (int)$user['id'], (int)$businessContext['id'])) {
        auth_redirect('business-customer-enroll.php?business=' . rawurlencode($businessInput));
    }
    $accountReturnUrl = ($businessContext['operational_status'] === 'active' && $businessContext['verification_status'] === 'approved' && !empty($businessContext['published_settings_json']))
        ? 'site.php?business=' . rawurlencode($businessInput)
        : 'reservations.php?business=' . rawurlencode($businessInput);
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
        auth_redirect($accountLoginUrl);
    }
} catch (Throwable $e) {
    error_log('SYNKRA account load failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Your account is temporarily unavailable. Please try again shortly.');
}

$profile = [
    'first_name' => (string)$account['first_name'],
    'last_name' => (string)$account['last_name'],
    'email' => (string)$account['email'],
    'phone' => (string)($account['phone'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload the page and try again.';
    } else {
        $action = (is_string($_POST['account_action'] ?? null) ? $_POST['account_action'] : '');
        try {
            if ($action === 'delete_account') {
                $currentPassword = (is_string($_POST['delete_password'] ?? null) ? $_POST['delete_password'] : '');
                $confirmation = strtoupper(trim((is_string($_POST['delete_confirmation'] ?? null) ? $_POST['delete_confirmation'] : '')));
                if ($currentPassword === '') $errors[] = 'Enter your current password to continue.';
                if ($confirmation !== 'DELETE') $errors[] = 'Type DELETE exactly to confirm account deletion.';
                if (empty($_POST['confirm_delete'])) $errors[] = 'Confirm that you understand this action is permanent.';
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
                        $_SESSION = ['auth_notice' => 'Your SYNKRA account was deleted and its personal information anonymized. Reservation history is retained.'];
                        session_regenerate_id(true);
                        auth_redirect('login.php');
                    }
                }            } elseif ($action === 'save_profile') {
                foreach ($profile as $key => $_) $profile[$key] = trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : '');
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
                        $_SESSION = ['auth_notice' => $verificationNotice, 'auth_notice_error' => $verificationNoticeError];
                        session_regenerate_id(true);
                        auth_redirect('verify-email.php' . ($accountTheme === 'platform' ? '?theme=platform&next=platform' : ($businessPublicId !== '' ? '?business=' . rawurlencode($businessPublicId) : '')));
                    } else {
                        $save = $db->prepare('UPDATE users SET first_name=?, last_name=?, phone=? WHERE id=? AND deleted_at IS NULL');
                        $save->execute([$profile['first_name'], $profile['last_name'], $profile['phone'] !== '' ? $profile['phone'] : null, (int)$account['id']]);
                        $profile['email'] = $newEmail;
                        $notice = 'Your personal details have been saved.';
                    }
                }
            } elseif ($action === 'change_password') {
                $currentPassword = (is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '');
                $newPassword = (is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '');
                $confirmPassword = (is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '');
                if (!password_verify($currentPassword, (string)$account['password_hash'])) $errors[] = 'Your current password is incorrect.';
                if ($passwordError = auth_password_error($newPassword)) $errors[] = $passwordError;
                if ($newPassword !== $confirmPassword) $errors[] = 'The new passwords do not match.';
                if (!$errors) {
                    $db = auth_db();
                    $db->beginTransaction();
                    $db->prepare('UPDATE users SET password_hash=?, password_changed_at=UTC_TIMESTAMP() WHERE id=?')
                        ->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int)$account['id']]);
                    $db->prepare('UPDATE user_sessions SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND session_token_hash<>? AND revoked_at IS NULL')
                        ->execute([(int)$account['id'], (string)$_SESSION['auth_session_hash']]);
                    $db->commit();
                    $notice = 'Your password has been changed. Other signed-in devices have been logged out.';
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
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
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || (($_POST['account_action'] ?? '') !== 'save_profile') || !$errors) {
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
$reservationsUrl = 'reservations.php' . ($businessPublicId !== '' ? '?business=' . rawurlencode($businessPublicId) : ($accountTheme === 'platform' ? '?theme=platform' : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="<?= $accountTheme === 'platform' ? '#163a5e' : '#f5f8fb' ?>"><title>My account | SYNKRA</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen4">
  <?php if ($accountTheme === 'platform'): ?><link rel="stylesheet" href="css/platform-account.css?v=chaouen4"><?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/loading.css?v=chaouen4">
</head>
<body class="account-body<?= $accountTheme === 'platform' ? ' platform-account-body' : '' ?>">
  <header class="navbar auth-navbar"><a href="<?= auth_h($accountReturnUrl) ?>" class="logo">SYNKRA<span>.</span></a><nav class="account-top-links" aria-label="Main navigation"><a class="back-link" href="<?= auth_h($accountReturnUrl) ?>"><?= $businessPublicId !== '' ? 'Back to business website' : ($accountTheme === 'platform' ? 'Back to SYNKRA' : 'Browse spaces') ?></a><form method="post" data-loading-form action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="<?= auth_h($logoutReturnTo) ?>"><?php if ($businessPublicId !== ''): ?><input type="hidden" name="business_public_id" value="<?= auth_h($businessPublicId) ?>"><?php endif; ?><button class="account-logout" type="submit">Log out</button></form></nav></header>
  <main class="account-shell">
    <div class="account-heading"><div><p class="eyebrow">YOUR SYNKRA ACCOUNT</p><h1>Welcome, <?= auth_h($account['first_name']) ?>.</h1><p class="account-lead">Manage your details, security and workspace plans.</p></div><a class="button button-dark" href="<?= auth_h($accountReturnUrl) ?>"><?= $businessPublicId !== '' ? 'Back to your business' : ($accountTheme === 'platform' ? 'Back to SYNKRA' : 'Find a workspace') ?> <span>→</span></a></div>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= auth_h($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <div class="account-grid">
      <aside class="account-sidebar" aria-label="Account sections"><div class="account-identity"><span class="account-avatar" aria-hidden="true"><?= auth_h($initials) ?></span><strong><?= auth_h($account['first_name'] . ' ' . $account['last_name']) ?></strong><span><?= auth_h($account['email']) ?></span></div><a href="#overview" class="account-nav-link active">Overview</a><a href="#personal-details" class="account-nav-link">Personal details</a><a href="#security" class="account-nav-link">Password &amp; security</a><?php if ($accountCustomerAccess): ?><a href="<?= auth_h($reservationsUrl) ?>" class="account-nav-link">My reservations</a><?php endif; ?><?php if ($accountCanUseProfessional): ?><a href="professional-workspace.php" class="account-nav-link">Professional Workspace</a><?php elseif (auth_user_has_role('client')): ?><a href="professional-enrollment.php" class="account-nav-link">Become a professional</a><?php endif; ?><?php if (auth_user_has_role('business_owner')): ?><a href="professional-workspace.php" class="account-nav-link">My businesses</a><?php endif; ?><?php if ($accountIsAdmin): ?><a href="admin/index.php" class="account-nav-link">SYNKRA Control</a><?php endif; ?><a href="#delete-account" class="account-nav-link">Delete account</a></aside>
      <div class="account-content">
        <section class="account-card" id="overview"><div class="account-card-heading"><div><p class="eyebrow">ACCOUNT OVERVIEW</p><h2>Your account at a glance</h2></div><span class="account-status">Active</span></div><div class="account-summary"><div><span>Account name</span><strong><?= auth_h($account['first_name'] . ' ' . $account['last_name']) ?></strong></div><div><span>Email address</span><strong><?= auth_h($account['email']) ?></strong></div><div><span>Member since</span><strong><?= auth_h($joined) ?></strong></div></div></section>
        <section class="account-card" id="personal-details"><div class="account-card-heading"><div><p class="eyebrow">YOUR PROFILE</p><h2>Personal details</h2><p>Keep your contact information up to date.</p></div></div><form class="account-form" method="post" data-loading-form action="<?= auth_h($accountActionUrl) ?>#personal-details"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="account_action" value="save_profile"><div class="account-form-row"><div><label for="first-name">First name</label><input id="first-name" name="first_name" required maxlength="100" autocomplete="given-name" value="<?= auth_h($profile['first_name']) ?>"></div><div><label for="last-name">Last name</label><input id="last-name" name="last_name" required maxlength="100" autocomplete="family-name" value="<?= auth_h($profile['last_name']) ?>"></div></div><div class="account-form-row"><div><label for="account-email">Email address</label><input id="account-email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= auth_h($profile['email']) ?>"><small>Changing this address will require verification and sign you out.</small></div><div><label for="account-phone">Phone number <span>(optional)</span></label><input id="account-phone" name="phone" type="tel" maxlength="30" autocomplete="tel" value="<?= auth_h($profile['phone']) ?>"></div></div><button class="button button-dark" type="submit">Save personal details <span>→</span></button></form></section>
        <section class="account-card" id="security"><div class="account-card-heading"><div><p class="eyebrow">KEEP YOUR ACCOUNT SAFE</p><h2>Password &amp; security</h2><p>This password belongs to your shared SYNKRA identity and works across business websites. Changing it signs out other devices.</p></div></div><form class="account-form" method="post" data-loading-form action="<?= auth_h($accountActionUrl) ?>#security"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="account_action" value="change_password"><div><label for="current-password">Current password</label><input id="current-password" name="current_password" type="password" required autocomplete="current-password"></div><div class="account-form-row"><div><label for="new-password">New password</label><input id="new-password" name="new_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"><small>Use at least 8 characters.</small></div><div><label for="confirm-password">Confirm new password</label><input id="confirm-password" name="confirm_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></div></div><button class="button button-dark" type="submit">Change password <span>→</span></button></form></section>
        <section class="account-card account-danger-card" id="delete-account" aria-labelledby="delete-account-title">
          <div class="account-card-heading"><div><p class="eyebrow">ACCOUNT CONTROL</p><h2 id="delete-account-title">Delete account</h2><p>This removes your access and anonymizes personal information. Reservation history is retained. You will be signed out, and this cannot be undone.</p></div></div>
          <form class="account-form account-delete-form" method="post" data-loading-form action="<?= auth_h($accountActionUrl) ?>#delete-account" onsubmit="return confirm('Permanently delete your SYNKRA account? This cannot be undone.');">
            <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>">
            <input type="hidden" name="account_action" value="delete_account">
            <div><label for="delete-password">Current password</label><input id="delete-password" name="delete_password" type="password" required autocomplete="current-password"></div>
            <div><label for="delete-confirmation">Type DELETE to confirm</label><input id="delete-confirmation" name="delete_confirmation" type="text" required maxlength="6" pattern="DELETE" autocomplete="off" autocapitalize="characters" spellcheck="false" title="Type DELETE exactly to confirm."></div>
            <label class="account-delete-consent"><input type="checkbox" name="confirm_delete" value="1" required><span>I understand my profile will be anonymized and access permanently removed.</span></label>
            <button class="account-delete-button" type="submit">Delete and anonymize my account</button>
          </form>
        </section>
        <?php if ($accountCustomerAccess): ?><section class="account-card account-reservations" id="reservations"><div><p class="eyebrow">YOUR WORKSPACE PLANS</p><h2>My reservations</h2><p><?= $businessPublicId !== '' ? 'Review only your reservations with this business.' : 'This account-wide view includes reservations from businesses where you have registered.' ?> Review your history or cancel an eligible request.</p></div><a class="button button-outline" href="<?= auth_h($reservationsUrl) ?>">Manage reservations <span>→</span></a></section><?php endif; ?>
        <?php if (auth_user_has_role('business_owner')): ?><section class="account-card account-reservations" id="professional-workspace"><div><p class="eyebrow">YOUR BUSINESS</p><h2>Professional workspace</h2><p>Review businesses you own and open their management tools.</p></div><a class="button button-outline" href="professional-workspace.php">Open professional workspace <span>→</span></a></section><?php endif; ?>
      </div>
    </div>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="<?= auth_h($accountReturnUrl) ?>"><?= $businessPublicId !== '' ? 'Back to business website' : ($accountTheme === 'platform' ? 'Back to SYNKRA' : 'Find a space') ?> <span>↗</span></a></footer>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>
