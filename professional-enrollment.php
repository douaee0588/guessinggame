<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/pro_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');

$errors = [];
$userId = (int)$user['id'];
$db = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
    } else {
        try {
            if (!auth_rate_allowed('professional-enroll-ip', auth_client_ip(), 8, 60)
                || !auth_rate_allowed('professional-enroll-user', (string)$userId, 4, 60)) {
                $errors[] = t('Trop de demandes. Attendez un peu avant de réessayer.');
            } else {
                $db = auth_db();
                $db->beginTransaction();
                $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                    AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                $eligible->execute([$userId]);
                if (!$eligible->fetchColumn()) throw new DomainException(t('Vérifiez votre e-mail et reconnectez-vous avant de vous inscrire.'));

                $current = $db->prepare('SELECT status FROM professional_enrollments WHERE user_id=? LIMIT 1 FOR UPDATE');
                $current->execute([$userId]);
                $status = $current->fetchColumn();
                if ($status === 'suspended') {
                    throw new DomainException(t('Votre inscription est suspendue. Écrivez à SYNKRA.'));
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
                $_SESSION['professional_enrollment_notice'] = t('Inscription enregistrée. Vous pouvez créer votre entreprise.');
                auth_redirect('professional-workspace.php');
            }
        } catch (DomainException $e) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            if ($db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA professional enrollment failed: ' . $e->getMessage());
            $errors[] = t('L’inscription est momentanément indisponible. Réessayez plus tard.');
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
    exit(t('L’espace pro est momentanément indisponible. Réessayez dans un instant.'));
}
pro_page_start('Accès professionnel');
?>
  <main class="professional-main">
    <p class="eyebrow"><?= te('Accès professionnel') ?></p><h1><?= te('Devenez professionnel sur SYNKRA.') ?></h1>
    <p class="lead"><?= te('Votre compte SYNKRA actuel suffit pour ouvrir votre espace pro.') ?></p>
    <?php if ($errors): ?><div class="feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($isOwner): ?>
      <section class="enrollment-card"><p class="status-pill"><?= te('Propriétaire d’entreprise') ?></p><h2><?= te('Votre accès professionnel est actif.') ?></h2><p><?= te('Gérez vos entreprises et vos réservations dans votre espace pro.') ?></p><a class="primary" href="professional-workspace.php"><?= te('Ouvrir l’espace pro') ?> <?= pro_arrow() ?></a></section>
    <?php elseif ($enrollmentStatus === 'enrolled'): ?>
      <section class="enrollment-card"><p class="status-pill"><?= te('Inscription enregistrée') ?></p><h2><?= te('Votre espace pro est prêt.') ?></h2><p><?= te('Créez maintenant votre entreprise. Les documents légaux sont obligatoires.') ?></p><a class="primary" href="professional-workspace.php"><?= te('Ouvrir l’espace pro') ?> <?= pro_arrow() ?></a></section>
    <?php elseif ($enrollmentStatus === 'suspended'): ?>
      <section class="enrollment-card"><p class="status-pill warning"><?= te('Inscription suspendue') ?></p><h2><?= te('Votre accès est suspendu pour le moment.') ?></h2><p><?= te('Écrivez à SYNKRA si vous pensez que c’est une erreur.') ?></p></section>
    <?php else: ?>
      <section class="enrollment-card"><p class="status-pill"><?= te('Inscription gratuite') ?></p><h2><?= te('Inscrivez-vous comme professionnel.') ?></h2><p><?= te('L’inscription ouvre votre espace pro. Vous créez votre entreprise juste après, avec vos documents légaux.') ?></p><form method="post" action="professional-enrollment.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><button class="primary" type="submit"><?= te('M’inscrire comme professionnel') ?> <?= pro_arrow() ?></button></form></section>
    <?php endif; ?>
    <a class="back-link" href="platform.php"><?= pro_arrow(true) ?> <?= te('Retour à SYNKRA') ?></a>
  </main>
<?php pro_page_end();
