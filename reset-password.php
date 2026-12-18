<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/config/platform_auth.php';
auth_start_session();
$authContext = platform_auth_context();
$authTheme = $authContext['theme'];
$authNext = $authContext['next'];
$authBusiness = $authContext['business'];
$platformTheme = $authTheme === 'platform';
$errors = [];
$notice = '';
$token = (is_string($_POST['token'] ?? null) ? $_POST['token'] : (is_string($_GET['token'] ?? null) ? $_GET['token'] : ''));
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
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload the page and try again.';
    } elseif (!auth_rate_allowed('password-reset-complete-ip', auth_client_ip(), 10, 15)) {
        $errors[] = 'Too many password reset attempts. Wait 15 minutes and try again.';
    } elseif (!$tokenFormatValid || !$resetAccount) {
        $errors[] = 'This reset link is invalid, expired, or already used. Request a new link.';
    } else {
        $password = (is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        $confirmation = (is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '');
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
                    unset($_SESSION['user_id'], $_SESSION['auth_session_hash']);
                    auth_cookie('synkra_remember', '', time() - 3600);
                    $_SESSION['auth_notice'] = 'Password reset. Sign in with your new password.';
                    auth_redirect(platform_auth_url('login.php', $authTheme, $authNext, ['business' => $authBusiness]));
                }
            } catch (Throwable $e) {
                if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
                error_log('SYNKRA password reset completion failed: ' . $e->getMessage());
                $errors[] = 'Your new password could not be saved. Please try again.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="<?= $platformTheme ? '#163a5e' : '#f5f8fb' ?>">
  <title>Set a new password | SYNKRA</title><link rel="stylesheet" href="css/style.css?v=chaouen1">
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
    <section class="auth-visual"><div class="platform-auth-art" id="platform-auth-art" data-auth-showcase><div class="auth-object-stage" role="img" aria-label="A rotating showcase of SYNKRA sculptural forms"><img class="auth-object is-active" data-auth-object="chain" src="assets/platform/auth/chain.webp" alt="" aria-hidden="true" decoding="async" fetchpriority="high"><img class="auth-object" data-auth-object="elliptical-bangle" src="assets/platform/auth/elliptical-bangle.webp" alt="" aria-hidden="true" decoding="async"><img class="auth-object" data-auth-object="elliptical-twisted-cuboid" src="assets/platform/auth/elliptical-twisted-cuboid.webp" alt="" aria-hidden="true" decoding="async"></div></div><div class="platform-auth-visual-copy"><p class="eyebrow">SYNKRA · SECURE ACCESS</p><h1>Choose a new<br><em>way forward.</em></h1><p>Protect your account with a new password.</p></div><span class="platform-auth-caption">IMAGINE · CREATE · GROW</span></section>
    <?php else: ?>
    <section class="auth-visual"><img src="assets/images/creative.jpg" alt="A calm, thoughtfully designed workspace"><div class="auth-visual-copy"><p class="eyebrow">A PLACE TO FOCUS</p><h1>Your next<br><em>good idea</em><br>starts here.</h1><p>Thoughtful spaces for work that matters.</p></div><span class="auth-visual-caption">SYNKRA · WORK, WELL PLACED</span></section>
    <?php endif; ?>
    <section class="auth-panel"><div class="auth-card">
      <p class="eyebrow">ACCOUNT RECOVERY</p><h2>Set a new password</h2><p class="auth-description">Choose a new password for your SYNKRA account.</p>
      <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach (array_unique($errors) as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <?php if ($resetAccount): ?>
        <form class="recovery-form" method="post" data-loading-form action="<?= auth_h(platform_auth_url('reset-password.php', $authTheme, $authNext, ['token' => $token, 'business' => $authBusiness])) ?>" novalidate><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="token" value="<?= auth_h($token) ?>"><label for="new-password">New password</label><div class="password-wrap"><input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><?php if ($platformTheme): ?><button type="button" class="show-password" data-password-toggle="new-password" aria-label="Show new password">Show</button><?php endif; ?></div><p class="password-guidance">Use at least 8 characters.</p><label for="confirm-password">Confirm new password</label><div class="password-wrap"><input id="confirm-password" name="password_confirm" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><?php if ($platformTheme): ?><button type="button" class="show-password" data-password-toggle="confirm-password" aria-label="Show password confirmation">Show</button><?php endif; ?></div><button class="button button-dark auth-submit" type="submit"><span>Save new password</span><span>→</span></button></form>
      <?php else: ?><p class="recovery-back"><a href="<?= auth_h(platform_auth_url('forgot-password.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">Request another reset link</a></p><?php endif; ?>
      <p class="recovery-back"><a href="<?= auth_h(platform_auth_url('login.php', $authTheme, $authNext, ['business' => $authBusiness])) ?>">Return to log in</a></p>
    </div></section>
  </main>
  <?php if ($platformTheme): ?><footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="platform.php"><img src="assets/platform/brand/ribbon.svg" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a></footer><script type="module" src="js/platform-auth-showcase.js?v=52118"></script><script src="js/script.js?v=2"></script><script src="js/platform-auth.js?v=52116"></script>
  <?php else: ?><footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="index.php">Find a space <span>↗</span></a></footer><?php endif; ?>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>
