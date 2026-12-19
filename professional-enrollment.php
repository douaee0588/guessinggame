<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');

$errors = [];
$userId = (int)$user['id'];
$db = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload the page and try again.';
    } else {
        try {
            if (!auth_rate_allowed('professional-enroll-ip', auth_client_ip(), 8, 60)
                || !auth_rate_allowed('professional-enroll-user', (string)$userId, 4, 60)) {
                $errors[] = 'Too many enrollment requests. Wait before trying again.';
            } else {
                $db = auth_db();
                $db->beginTransaction();
                $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                    AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                $eligible->execute([$userId]);
                if (!$eligible->fetchColumn()) throw new DomainException('Verify your email address and sign in again before enrolling.');

                $current = $db->prepare('SELECT status FROM professional_enrollments WHERE user_id=? LIMIT 1 FOR UPDATE');
                $current->execute([$userId]);
                $status = $current->fetchColumn();
                if ($status === 'suspended') {
                    throw new DomainException('Professional enrollment is suspended. Contact SYNKRA support for assistance.');
                } elseif ($status === 'enrolled') {
                    $db->commit();
                    auth_redirect('professional-workspace.php');
                } elseif ($status === 'withdrawn') {
                    $db->prepare("UPDATE professional_enrollments SET status='enrolled', enrolled_at=UTC_TIMESTAMP(), updated_at=UTC_TIMESTAMP()
                        WHERE user_id=? AND status='withdrawn'")->execute([$userId]);
                } else {
                    $db->prepare("INSERT INTO professional_enrollments (user_id, status) VALUES (?, 'enrolled')")
                        ->execute([$userId]);
                }
                $db->commit();
                $_SESSION['professional_enrollment_notice'] = 'Your professional enrollment is recorded. Business creation is coming soon.';
                auth_redirect('professional-workspace.php');
            }
        } catch (DomainException $e) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA professional enrollment failed: ' . $e->getMessage());
            $errors[] = 'Enrollment is temporarily unavailable. Please try again later.';
        }
    }
}

try {
    $db = $db instanceof PDO ? $db : auth_db();
    $enrollmentStatus = auth_professional_enrollment_status($db, $userId);
    $isOwner = in_array('business_owner', auth_active_roles_for_user_id($db, $userId), true);
} catch (Throwable $e) {
    error_log('SYNKRA enrollment status lookup failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Professional access is temporarily unavailable. Please try again shortly.');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#163a5e">
  <title>Professional enrollment | SYNKRA</title><link rel="icon" href="assets/platform/brand/logo-3d-128.png"><link rel="stylesheet" href="css/professional-workspace.css?v=chaouen4">
</head>
<body class="professional-page">
  <header class="professional-header"><a class="professional-brand" href="platform.php" aria-label="SYNKRA home"><img src="assets/platform/brand/logo-3d-128.png" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a><a href="account.php?theme=platform">Account settings</a></header>
  <main class="professional-main">
    <p class="eyebrow">PROFESSIONAL ACCESS</p><h1>Take the next step.</h1>
    <p class="lead">Use your existing verified SYNKRA identity to enter the professional workspace.</p>
    <?php if ($errors): ?><div class="feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($isOwner): ?>
      <section class="enrollment-card"><p class="status-pill">Business owner access</p><h2>Your professional access is active.</h2><p>Business ownership is granted separately by an authorized approval workflow.</p><a class="primary" href="professional-workspace.php">Open professional workspace <span>→</span></a></section>
    <?php elseif ($enrollmentStatus === 'enrolled'): ?>
      <section class="enrollment-card"><p class="status-pill">Enrollment recorded</p><h2>Your professional workspace is ready.</h2><p>Enrollment does not grant business ownership or administrator privileges. Business creation is coming soon.</p><a class="primary" href="professional-workspace.php">Open professional workspace <span>→</span></a></section>
    <?php elseif ($enrollmentStatus === 'suspended'): ?>
      <section class="enrollment-card"><p class="status-pill warning">Enrollment suspended</p><h2>Access is temporarily suspended.</h2><p>Contact SYNKRA support if you believe this is a mistake.</p></section>
    <?php else: ?>
      <section class="enrollment-card"><p class="status-pill">Explicit enrollment</p><h2>Enroll as a professional.</h2><p>This records your intent to use SYNKRA’s business tools. It does not create a business or grant owner or administrator permissions.</p><form method="post" action="professional-enrollment.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><button class="primary" type="submit">Enroll as a professional <span>→</span></button></form></section>
    <?php endif; ?>
    <a class="back-link" href="platform.php">← Back to SYNKRA</a>
  </main>
  <footer class="professional-footer"><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="logout-link" type="submit">Sign out</button></form></footer>
</body>
</html>
