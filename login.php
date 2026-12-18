<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/config/mailer.php';
require_once __DIR__ . '/backend/config/turnstile.php';
require_once __DIR__ . '/backend/config/platform_auth.php';
require_once __DIR__ . '/backend/customer_membership.php';
auth_start_session();
$turnstileSiteKey = turnstile_site_key();
$authContext = platform_auth_context();
$authTheme = $authContext['theme'];
$authNext = $authContext['next'];
$authBusiness = $authContext['business'];
$platformTheme = $authTheme === 'platform';
$professionalRegistrationRequest = defined('SYNKRA_PROFESSIONAL_REGISTRATION') && SYNKRA_PROFESSIONAL_REGISTRATION === true;

$mode = (is_string($_GET['mode'] ?? null) ? $_GET['mode'] : 'login');
if (!in_array($mode, ['login', 'signup'], true)) $mode = 'login';
$user = auth_user();
if ($user && $authBusiness !== '') {
    auth_redirect(business_customer_auth_destination(auth_db(), (int)$user['id'], $authBusiness));
}
if ($user && $mode === 'signup') {
    if ($platformTheme && $authBusiness === '') {
        $db = auth_db();
        auth_redirect(auth_user_can_access_professional($db, (int)$user['id']) ? 'professional-workspace.php' : 'professional-enrollment.php');
    }
    auth_redirect(platform_auth_destination($authTheme, $authNext, $authBusiness));
}
$errors = [];
$showVerifyLink = false;
$notice = (string)($_SESSION['auth_notice'] ?? '');
unset($_SESSION['auth_notice']);
$values = [
    'first_name' => (is_string($_POST['first_name'] ?? null) ? $_POST['first_name'] : ''),
    'last_name' => (is_string($_POST['last_name'] ?? null) ? $_POST['last_name'] : ''),
    'email' => (is_string($_POST['email'] ?? null) ? $_POST['email'] : ''),
    'phone' => (is_string($_POST['phone'] ?? null) ? $_POST['phone'] : ''),
];
$params = [];
foreach (['space', 'date', 'duration', 'people', 'business'] as $key) {
    if (is_string($_GET[$key] ?? null)) $params[$key] = $_GET[$key];
    if (is_string($_POST[$key] ?? null)) $params[$key] = $_POST[$key];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (is_string($_POST['action'] ?? null) ? $_POST['action'] : 'login');
    $mode = $action === 'signup' ? 'signup' : 'login';
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload the page and try again.';
    } else {
        $email = strtolower(trim((is_string($_POST['email'] ?? null) ? $_POST['email'] : '')));
        $password = (is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        $values['email'] = $email;

        try {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                $errors[] = 'Enter a valid email address.';
            }

            if ($action === 'signup') {
                $firstName = trim((is_string($_POST['first_name'] ?? null) ? $_POST['first_name'] : ''));
                $lastName = trim((is_string($_POST['last_name'] ?? null) ? $_POST['last_name'] : ''));
                $phone = trim((is_string($_POST['phone'] ?? null) ? $_POST['phone'] : ''));
                $values['first_name'] = $firstName;
                $values['last_name'] = $lastName;
                $values['phone'] = $phone;
                if ($firstName === '' || mb_strlen($firstName) > 100) $errors[] = 'Enter your first name (up to 100 characters).';
                if ($lastName === '' || mb_strlen($lastName) > 100) $errors[] = 'Enter your last name (up to 100 characters).';
                if ($phone !== '' && (strlen($phone) > 30 || preg_match('/^[+0-9().\-\s]+$/u', $phone) !== 1)) $errors[] = 'Enter a valid phone number with up to 30 characters.';
                if ($passwordError = auth_password_error($password)) $errors[] = $passwordError;
                if ($password !== (is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '')) $errors[] = 'Passwords do not match.';
                if (empty($_POST['terms'])) $errors[] = 'Accept the Terms and Privacy Policy to create an account.';
                if (!auth_rate_allowed('signup-ip', auth_client_ip(), 6, 60)) $errors[] = 'Too many sign-up attempts. Try again in an hour.';
                if (!$errors) {
                    $turnstileError = turnstile_configuration_error();
                    if ($turnstileError !== null) $errors[] = $turnstileError;
                    elseif (!turnstile_verify_token((is_string($_POST['cf-turnstile-response'] ?? null) ? $_POST['cf-turnstile-response'] : ''), 'signup')) {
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
                            $_SESSION['auth_notice'] = 'Your account was created. Check your inbox for the verification link before signing in.';
                        } catch (Throwable $mailError) {
                            error_log('SYNKRA verification email delivery failed.');
                            $missingMailConfig = mailer_missing_configuration();
                            $_SESSION['auth_notice_error'] = true;
                            $_SESSION['auth_notice'] = $missingMailConfig
                                ? 'Your account was created, but verification email is not configured. Missing: ' . implode(', ', $missingMailConfig) . '. Configure email delivery, then request a new link.'
                                : 'Your account was created, but the verification email could not be delivered. Check the mail server settings and request a new link.';
                        }
                        auth_redirect(platform_auth_url('verify-email.php', $authTheme, $authNext, ['business' => $authBusiness]));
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
                        if (!auth_login($account, !empty($_POST['remember']))) {
                            $errors[] = 'Email address or password is incorrect.';
                        } else {
                            $_SESSION['auth_notice'] = 'Welcome back. You are signed in.';
                            if ($authTheme === 'platform' && $authBusiness === '') {
                                unset($_SESSION['auth_notice']);
                                auth_redirect(auth_user_can_access_professional($db, (int)$account['id']) ? 'professional-workspace.php' : 'professional-enrollment.php');
                            }
                            auth_redirect(platform_auth_destination($authTheme, $authNext, $authBusiness));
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
            }
        }
    }
}

if ($user && $mode === 'login' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $notice = 'You are already signed in as ' . $user['email'] . '. Sign in below to switch accounts.';
}
$formParams = $params;
if ($platformTheme) { $formParams['theme'] = 'platform'; $formParams['next'] = $authNext; $formParams['mode'] = $mode; }
if ($authBusiness !== '') $formParams['business'] = $authBusiness;
$formTarget = $platformTheme && $mode === 'signup' ? 'professional-register.php' : 'login.php';
$formAction = $formTarget . ($formParams ? '?' . http_build_query($formParams, '', '&', PHP_QUERY_RFC3986) : '');
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="<?= $platformTheme ? '#163a5e' : '#f5f8fb' ?>" /><title><?= $mode === 'signup' ? 'Create account' : 'Sign in' ?> | SYNKRA</title>
    <link rel="stylesheet" href="css/style.css?v=chaouen1" />
    <?php if ($platformTheme): ?>
      <link rel="stylesheet" href="css/platform-auth.css?v=chaouen1" />
      <script src="assets/platform/vendor/gsap.min.js?v=52116"></script>
    <?php else: ?>
      <link rel="preconnect" href="https://fonts.googleapis.com" /><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
      <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <?php endif; ?>
    <?php if ($turnstileSiteKey !== ''): ?>
    <script>window.synkraTurnstileReady = function () { document.dispatchEvent(new Event('synkra:turnstile-ready')); };</script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=synkraTurnstileReady&amp;render=explicit" async defer></script>
  <?php endif; ?>
  <link rel="stylesheet" href="css/loading.css?v=chaouen1">
</head>
  <body class="auth-page<?= $platformTheme ? ' platform-auth-page' : '' ?>" data-mode="<?= auth_h($mode) ?>">
    <?php if ($platformTheme): ?>
    <header class="platform-auth-header"><a class="platform-auth-brand" href="platform.php" aria-label="SYNKRA platform home"><img src="assets/platform/brand/ribbon.svg" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a><a class="platform-auth-back" href="platform.php">← Back to SYNKRA</a></header>
    <?php else: ?>
    <header class="navbar auth-navbar"><a href="index.php" class="logo">SYNKRA<span>.</span></a><a class="back-link" href="index.php">← Back to spaces</a></header>
    <?php endif; ?>
    <main class="auth-layout<?= $platformTheme ? ' platform-auth-layout' : '' ?>">
      <?php if ($platformTheme): ?>
      <section class="auth-visual"><div class="platform-auth-art" id="platform-auth-art" data-auth-showcase><div class="auth-object-stage" role="img" aria-label="A rotating showcase of SYNKRA sculptural forms"><img class="auth-object is-active" data-auth-object="chain" src="assets/platform/auth/chain.webp" alt="" aria-hidden="true" decoding="async" fetchpriority="high"><img class="auth-object" data-auth-object="elliptical-bangle" src="assets/platform/auth/elliptical-bangle.webp" alt="" aria-hidden="true" decoding="async"><img class="auth-object" data-auth-object="elliptical-twisted-cuboid" src="assets/platform/auth/elliptical-twisted-cuboid.webp" alt="" aria-hidden="true" decoding="async"></div></div><div class="platform-auth-visual-copy"><p class="eyebrow">SYNKRA · BUSINESS PLATFORM</p><h1 id="auth-visual-title"><?= $mode === 'signup' ? 'Bring your next<br><em>business to life.</em>' : 'Build what comes<br><em>next.</em>' ?></h1></div><span class="platform-auth-caption">IMAGINE · CREATE · GROW</span></section>
      <?php else: ?>
      <section class="auth-visual"><img src="assets/images/creative.jpg" alt="An inspiring workspace for thoughtful work" /><div class="auth-visual-copy"><p class="eyebrow">A PLACE TO FOCUS</p><h1>Your next<br /><em>good idea</em><br />starts here.</h1><p>Thoughtful spaces for work that matters.</p></div><span class="auth-visual-caption">SYNKRA · WORK, WELL PLACED</span></section>
      <?php endif; ?>
      <section class="auth-panel"><div class="auth-card">
        <p class="eyebrow" id="auth-eyebrow"><?= $platformTheme ? ($mode === 'signup' ? 'START YOUR BUSINESS' : 'SYNKRA ACCOUNT') : ($mode === 'signup' ? 'YOUR SPACE, YOUR WAY' : 'WELCOME BACK') ?></p>
        <h2 id="auth-title"><?= $platformTheme ? ($mode === 'signup' ? 'Create your account.' : 'Your next move starts here.') : ($mode === 'signup' ? 'Let’s get you settled.' : 'Good to see you.') ?></h2>
        <p class="auth-description" id="auth-description"><?= $platformTheme ? ($mode === 'signup' ? 'Create your SYNKRA account and enroll for professional tools. Business ownership and administrator access require separate authorization.' : 'Sign in to access your professional workspace.') : ($mode === 'signup' ? 'Create an account to keep your reservations and spaces in one place.' : 'Log in to manage your reservations and find your next space.') ?></p>
        <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= auth_h($notice) ?></p><?php endif; ?>
        <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?php if ($showVerifyLink): ?><p class="forgot-password-link"><a href="<?= auth_h(platform_auth_url('verify-email.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">Resend the verification email</a></p><?php endif; ?>
        <div class="auth-tabs" role="tablist" aria-label="Account access"><button type="button" id="login-tab" class="<?= $mode === 'login' ? 'active' : '' ?>" role="tab" aria-selected="<?= $mode === 'login' ? 'true' : 'false' ?>">Log in</button><button type="button" id="signup-tab" class="<?= $mode === 'signup' ? 'active' : '' ?>" role="tab" aria-selected="<?= $mode === 'signup' ? 'true' : 'false' ?>">Create account</button></div>
        <form id="auth-form" method="post" data-loading-form data-loading-message="Preparing your secure account request…" action="<?= auth_h($formAction) ?>" data-login-action="login.php" data-signup-action="<?= $platformTheme ? 'professional-register.php' : 'login.php' ?>" novalidate>
          <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>" /><input type="hidden" id="auth-action" name="action" value="<?= auth_h($mode) ?>" /><?php if ($platformTheme): ?><input type="hidden" name="theme" value="platform"><input type="hidden" name="next" value="<?= auth_h($authNext) ?>"><?php endif; ?>
          <?php foreach ($params as $key => $value): ?><input type="hidden" name="<?= auth_h($key) ?>" value="<?= auth_h($value) ?>" /><?php endforeach; ?>
          <div class="signup-fields" id="signup-fields" <?= $mode === 'signup' ? '' : 'hidden' ?>>
            <div class="name-fields">
              <div><label for="first-name">First name</label><input id="first-name" name="first_name" type="text" maxlength="100" autocomplete="given-name" <?= $mode === 'signup' ? 'required' : '' ?> value="<?= auth_h($values['first_name']) ?>" /></div>
              <div><label for="last-name">Last name</label><input id="last-name" name="last_name" type="text" maxlength="100" autocomplete="family-name" <?= $mode === 'signup' ? 'required' : '' ?> value="<?= auth_h($values['last_name']) ?>" /></div>
            </div>
            <?php if ($platformTheme): ?><div class="platform-phone-field"><label for="phone">Phone number <span>(optional)</span></label><input id="phone" name="phone" type="tel" maxlength="30" autocomplete="tel" value="<?= auth_h($values['phone']) ?>" placeholder="+212 …"></div><?php endif; ?>
          </div>
          <label for="email">Email address</label><input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" maxlength="190" required value="<?= auth_h($values['email']) ?>" />
          <label for="password">Password</label><div class="password-wrap"><input id="password" name="password" type="password" placeholder="At least 8 characters" autocomplete="<?= $mode === 'signup' ? 'new-password' : 'current-password' ?>" minlength="8" maxlength="72" required /><button type="button" class="show-password" aria-label="Show password">Show</button></div><?php if ($platformTheme): ?><div class="platform-password-strength" id="platform-password-strength" data-score="0" hidden><div class="platform-password-bars" aria-hidden="true"><span></span><span></span><span></span><span></span></div><output id="platform-password-label">Password strength</output></div><?php endif; ?>
          <div id="confirm-field" class="confirm-field" <?= $mode === 'signup' ? '' : 'hidden' ?>><label for="confirm-password">Confirm password</label><input id="confirm-password" name="password_confirm" type="password" placeholder="Enter your password again" minlength="8" maxlength="72" <?= $mode === 'signup' ? 'required' : '' ?> autocomplete="new-password" /></div>
          <div class="signup-extras" id="signup-extras" <?= $mode === 'signup' ? '' : 'hidden' ?>>
            <label class="terms-check"><input id="terms" name="terms" type="checkbox" value="1" <?= !empty($_POST['terms']) ? 'checked' : '' ?> <?= $mode === 'signup' ? 'required' : '' ?> /><span>I agree to the <a href="legal/terms.php" target="_blank" rel="noopener">Terms</a> and <a href="legal/privacy.php" target="_blank" rel="noopener">Privacy Policy</a>.</span></label>
            <?php if ($turnstileSiteKey !== ''): ?><div class="turnstile-field"><div id="signup-turnstile" data-sitekey="<?= auth_h($turnstileSiteKey) ?>" data-theme="<?= $platformTheme ? 'dark' : 'light' ?>"></div></div><?php else: ?><p class="auth-feedback error" role="alert"><?= auth_h(turnstile_configuration_error() ?? 'Bot protection is not available.') ?></p><?php endif; ?>
          </div>
          <p class="forgot-password-link" id="forgot-password-link" <?= $mode === 'signup' ? 'hidden' : '' ?>><a href="<?= auth_h(platform_auth_url('forgot-password.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">Forgot password?</a></p>
          <label class="remember-check" id="remember-field" <?= $mode === 'signup' ? 'hidden' : '' ?>><input type="checkbox" name="remember" value="1" /> Remember me</label>
          <button class="button button-dark auth-submit" type="submit"><span id="submit-label"><?= $platformTheme && $mode === 'signup' ? 'Enroll and create account' : ($mode === 'signup' ? 'Create account' : 'Log in') ?></span><span>→</span></button>
        </form>
        <p class="auth-switch"><span id="switch-copy"><?= $mode === 'signup' ? 'Already have an account?' : 'New to SYNKRA?' ?></span> <button type="button" id="switch-mode"><?= $mode === 'signup' ? 'Log in' : 'Create an account' ?></button></p>
        <p class="auth-message" id="auth-message" role="status" aria-live="polite"></p>
        <p class="auth-terms">By continuing, you agree to SYNKRA’s <a href="legal/terms.php">Terms</a> and <a href="legal/privacy.php">Privacy Policy</a>.</p>
      </div></section>
    </main>
    <?php if ($platformTheme): ?>
    <footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="platform.php"><img src="assets/platform/brand/ribbon.svg" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a></footer>
    <script type="module" src="js/platform-auth-showcase.js?v=52118"></script><script src="js/script.js?v=2"></script><script src="js/platform-auth.js?v=52116"></script>
    <?php else: ?>
    <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="index.php">Find a space <span>↗</span></a></footer>
    <script src="js/script.js"></script>
    <?php endif; ?>
    <script src="js/loading.js?v=1" defer></script>
</body>
</html>
