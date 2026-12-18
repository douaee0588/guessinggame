<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/config/mailer.php';
require_once __DIR__ . '/backend/config/turnstile.php';
require_once __DIR__ . '/backend/config/platform_auth.php';
auth_start_session();
$authContext = platform_auth_context();
$authTheme = $authContext['theme'];
$authNext = $authContext['next'];
$authBusiness = $authContext['business'];
$platformTheme = $authTheme === 'platform';
$turnstileSiteKey = turnstile_site_key();

$errors = [];
$notice = (string)($_SESSION['auth_notice'] ?? '');
$noticeError = !empty($_SESSION['auth_notice_error']);
unset($_SESSION['auth_notice'], $_SESSION['auth_notice_error']);
$token = (is_string($_POST['token'] ?? null) ? $_POST['token'] : (is_string($_GET['token'] ?? null) ? $_GET['token'] : ''));
$tokenValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
$showConfirmation = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload the page and try again.';
    } else {
        $action = (is_string($_POST['verification_action'] ?? null) ? $_POST['verification_action'] : '');
        if ($action === 'resend') {
            $email = strtolower(trim((is_string($_POST['email'] ?? null) ? $_POST['email'] : '')));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                $errors[] = 'Enter a valid email address.';
            } elseif (!auth_rate_allowed('email-verify-ip', auth_client_ip(), 6, 60)
                || !auth_rate_allowed('email-verify-account', $email, 3, 60)) {
                $errors[] = 'Too many verification requests. Wait an hour before trying again.';
            } else {
                $turnstileError = turnstile_configuration_error();
                if ($turnstileError !== null) {
                    $errors[] = $turnstileError;
                } elseif (!turnstile_verify_token((is_string($_POST['cf-turnstile-response'] ?? null) ? $_POST['cf-turnstile-response'] : ''), 'resend')) {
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
                        $_SESSION['auth_notice'] = 'Your email is verified. You can now sign in.';
                        auth_redirect(platform_auth_url('login.php', $authTheme, $authNext, ['business' => $authBusiness]));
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

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $tokenValid) {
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
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && $token !== '') {
    $errors[] = 'This verification link is invalid or expired. Request a new link.';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="<?= $platformTheme ? '#163a5e' : '#f5f8fb' ?>">
  <title>Verify your email | SYNKRA</title><link rel="stylesheet" href="css/style.css?v=chaouen1">
  <?php if ($platformTheme): ?><link rel="stylesheet" href="css/platform-auth.css?v=chaouen1"><script src="assets/platform/vendor/gsap.min.js?v=52116"></script><?php else: ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet"><?php endif; ?>
  <?php if ($turnstileSiteKey !== '' && !$showConfirmation): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  <?php endif; ?>
  <link rel="stylesheet" href="css/loading.css?v=chaouen1">
</head>
<body class="auth-page<?= $platformTheme ? ' platform-auth-page' : '' ?>">
  <?php if ($platformTheme): ?>
  <header class="platform-auth-header"><a class="platform-auth-brand" href="platform.php" aria-label="SYNKRA platform home"><img src="assets/platform/brand/ribbon.svg" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a><a class="platform-auth-back" href="<?= auth_h(platform_auth_url('login.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">← Back to sign in</a></header>
  <?php else: ?>
  <header class="navbar auth-navbar"><a href="index.php" class="logo">SYNKRA<span>.</span></a><a class="back-link" href="login.php">Back to log in</a></header>
  <?php endif; ?>
  <main class="auth-layout<?= $platformTheme ? ' platform-auth-layout' : '' ?>">
    <?php if ($platformTheme): ?>
    <section class="auth-visual"><div class="platform-auth-art" id="platform-auth-art" data-auth-showcase><div class="auth-object-stage" role="img" aria-label="A rotating showcase of SYNKRA sculptural forms"><img class="auth-object is-active" data-auth-object="chain" src="assets/platform/auth/chain.webp" alt="" aria-hidden="true" decoding="async" fetchpriority="high"><img class="auth-object" data-auth-object="elliptical-bangle" src="assets/platform/auth/elliptical-bangle.webp" alt="" aria-hidden="true" decoding="async"><img class="auth-object" data-auth-object="elliptical-twisted-cuboid" src="assets/platform/auth/elliptical-twisted-cuboid.webp" alt="" aria-hidden="true" decoding="async"></div></div><div class="platform-auth-visual-copy"><p class="eyebrow">SYNKRA · ACCOUNT SECURITY</p><h1>One secure<br><em>step forward.</em></h1><p>Verify your address to activate your SYNKRA account.</p></div><span class="platform-auth-caption">IMAGINE · CREATE · GROW</span></section>
    <?php else: ?>
    <section class="auth-visual"><img src="assets/images/creative.jpg" alt="A calm, thoughtfully designed workspace"><div class="auth-visual-copy"><p class="eyebrow">A PLACE TO FOCUS</p><h1>Your next<br><em>good idea</em><br>starts here.</h1><p>Thoughtful spaces for work that matters.</p></div><span class="auth-visual-caption">SYNKRA · WORK, WELL PLACED</span></section>
    <?php endif; ?>
    <section class="auth-panel"><div class="auth-card">
      <p class="eyebrow">ACCOUNT VERIFICATION</p><h2><?= $showConfirmation ? 'Confirm your email.' : 'Check your inbox.' ?></h2>
      <p class="auth-description"><?= $showConfirmation ? 'Confirm that this email address belongs to you to activate your SYNKRA account.' : 'Verify your email address to activate your account. The link expires after 24 hours.' ?></p>
      <?php if ($notice !== ''): ?><p class="auth-feedback <?= $noticeError ? 'error' : 'success' ?>" role="<?= $noticeError ? 'alert' : 'status' ?>"><?= auth_h($notice) ?></p><?php endif; ?>
      <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach (array_unique($errors) as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <?php if ($showConfirmation): ?>
        <form class="recovery-form" method="post" data-loading-form action="<?= auth_h(platform_auth_url('verify-email.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">
          <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>">
          <input type="hidden" name="verification_action" value="confirm">
          <input type="hidden" name="token" value="<?= auth_h($token) ?>">
          <button class="button button-dark auth-submit" type="submit"><span>Verify email</span><span>→</span></button>
        </form>
      <?php else: ?>
        <form class="recovery-form" method="post" data-loading-form action="<?= auth_h(platform_auth_url('verify-email.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">
          <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>">
          <input type="hidden" name="business" value="<?= auth_h($authBusiness) ?>">
          <input type="hidden" name="verification_action" value="resend">
          <label for="verification-email">Email address</label>
          <input id="verification-email" name="email" type="email" maxlength="190" autocomplete="email" required>
          <?php if ($turnstileSiteKey !== ''): ?><div class="turnstile-field"><div class="cf-turnstile" data-sitekey="<?= auth_h($turnstileSiteKey) ?>" data-action="resend" data-theme="<?= $platformTheme ? 'dark' : 'light' ?>"></div></div><?php else: ?><p class="auth-feedback error" role="alert"><?= auth_h(turnstile_configuration_error() ?? 'Bot protection is not available.') ?></p><?php endif; ?>
          <button class="button button-dark auth-submit" type="submit"><span>Send verification link</span><span>→</span></button>
        </form>
      <?php endif; ?>
      <p class="recovery-back"><a href="<?= auth_h(platform_auth_url('login.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">Return to log in</a></p>
    </div></section>
  </main>
  <?php if ($platformTheme): ?><footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="platform.php"><img src="assets/platform/brand/ribbon.svg" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a></footer><script type="module" src="js/platform-auth-showcase.js?v=52118"></script><script src="js/script.js?v=2"></script><script src="js/platform-auth.js?v=52116"></script>
  <?php else: ?><footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="index.php#spaces">Find a space <span>↗</span></a></footer><?php endif; ?>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>
