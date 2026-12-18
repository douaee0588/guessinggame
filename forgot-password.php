<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/config/mailer.php';
require_once __DIR__ . '/backend/transactional_email.php';
require_once __DIR__ . '/backend/config/platform_auth.php';
auth_start_session();
$authContext = platform_auth_context();
$authTheme = $authContext['theme'];
$authNext = $authContext['next'];
$authBusiness = $authContext['business'];
$platformTheme = $authTheme === 'platform';
$errors = [];
$notice = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((is_string($_POST['email'] ?? null) ? $_POST['email'] : '')));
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
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="<?= $platformTheme ? '#163a5e' : '#f5f8fb' ?>">
  <title>Forgot password | SYNKRA</title><link rel="stylesheet" href="css/style.css?v=chaouen1">
  <?php if ($platformTheme): ?><link rel="stylesheet" href="css/platform-auth.css?v=chaouen1"><script src="assets/platform/vendor/gsap.min.js?v=52116"></script><?php else: ?>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet"><?php endif; ?>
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
    <section class="auth-visual"><div class="platform-auth-art" id="platform-auth-art" data-auth-showcase><div class="auth-object-stage" role="img" aria-label="A rotating showcase of SYNKRA sculptural forms"><img class="auth-object is-active" data-auth-object="chain" src="assets/platform/auth/chain.webp" alt="" aria-hidden="true" decoding="async" fetchpriority="high"><img class="auth-object" data-auth-object="elliptical-bangle" src="assets/platform/auth/elliptical-bangle.webp" alt="" aria-hidden="true" decoding="async"><img class="auth-object" data-auth-object="elliptical-twisted-cuboid" src="assets/platform/auth/elliptical-twisted-cuboid.webp" alt="" aria-hidden="true" decoding="async"></div></div><div class="platform-auth-visual-copy"><p class="eyebrow">SYNKRA · ACCOUNT RECOVERY</p><h1>A fresh start<br><em>is within reach.</em></h1><p>Reset your access and return to building your business.</p></div><span class="platform-auth-caption">IMAGINE · CREATE · GROW</span></section>
    <?php else: ?>
    <section class="auth-visual"><img src="assets/images/creative.jpg" alt="A calm, thoughtfully designed workspace"><div class="auth-visual-copy"><p class="eyebrow">A PLACE TO FOCUS</p><h1>Your next<br><em>good idea</em><br>starts here.</h1><p>Thoughtful spaces for work that matters.</p></div><span class="auth-visual-caption">SYNKRA · WORK, WELL PLACED</span></section>
    <?php endif; ?>
    <section class="auth-panel"><div class="auth-card">
      <p class="eyebrow">ACCOUNT RECOVERY</p><h2>Forgot your password?</h2><p class="auth-description">Enter the email you used for SYNKRA. If it belongs to an account, we’ll send a secure reset link.</p>
      <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= auth_h($notice) ?></p><?php endif; ?>
      <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form class="recovery-form" method="post" data-loading-form action="<?= auth_h(platform_auth_url('forgot-password.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>" novalidate><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><label for="recovery-email">Email address</label><input id="recovery-email" name="email" type="email" placeholder="you@example.com" autocomplete="email" maxlength="190" required value="<?= auth_h($email) ?>"><button class="button button-dark auth-submit" type="submit"><span>Send reset link</span><span>→</span></button></form>
      <p class="recovery-back"><a href="<?= auth_h(platform_auth_url('login.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">Return to log in</a></p>
    </div></section>
  </main>
  <?php if ($platformTheme): ?><footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="platform.php"><img src="assets/platform/brand/ribbon.svg" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a></footer><script type="module" src="js/platform-auth-showcase.js?v=52118"></script><script src="js/script.js?v=2"></script><script src="js/platform-auth.js?v=52116"></script>
  <?php else: ?><footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="index.php">Find a space <span>↗</span></a></footer><?php endif; ?>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>
