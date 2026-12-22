<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/pro_page.php';
require_once __DIR__ . '/backend/professional.php';
require_once __DIR__ . '/backend/business_details.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=platform');
if (!auth_user_has_role('business_owner')) { synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>'professional-workspace.php']], [], true, 'platform'); }

function professional_settings_escape(string $value): string { return auth_h($value); }
function professional_settings_post_time($value): string { return is_string($value) ? $value : ''; }
$db = null;
$businesses = [];
$selectedBusiness = null;
$hours = [];
$errors = [];
$notice = (string)($_SESSION['professional_settings_notice'] ?? '');
unset($_SESSION['professional_settings_notice']);
$selectedBusinessPublicId = is_string($_GET['business'] ?? null) ? $_GET['business'] : '';
$formBusiness = null;
$submittedHours = null;
$loadError = false;
$weekdays = [1 => t('Lundi'), 2 => t('Mardi'), 3 => t('Mercredi'), 4 => t('Jeudi'), 5 => t('Vendredi'), 6 => t('Samedi'), 7 => t('Dimanche')];

try {
    $db = auth_db();
    $businesses = professional_owned_businesses($db, (int)$user['id']);
    foreach ($businesses as $business) if ((string)$business['public_id'] === $selectedBusinessPublicId) $selectedBusiness = $business;
    if (!$selectedBusiness && count($businesses) === 1) {
        $selectedBusiness = $businesses[0];
        $selectedBusinessPublicId = (string)$selectedBusiness['public_id'];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postBusiness = is_string($_POST['business_public_id'] ?? null) ? $_POST['business_public_id'] : '';
        if (!auth_verify_csrf()) {
            $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
        } elseif (!professional_is_public_id($postBusiness)) {
            $errors[] = t('Choisissez une de vos entreprises.');
        } else {
            try {
                $db->beginTransaction();
                professional_lock_active_owner($db, (int)$user['id']);
                $action = is_string($_POST['settings_action'] ?? null) ? $_POST['settings_action'] : '';
                if ($action === 'save_business') {
                    professional_save_business($db, (int)$user['id'], $postBusiness, $_POST);
                    $flash = t('Informations enregistrées.');
                    $settingsAnchor = '#business-information';
                } elseif ($action === 'save_hours') {
                    professional_save_business_hours($db, (int)$user['id'], $postBusiness, $_POST);
                    $flash = t('Horaires enregistrés.');
                    $settingsAnchor = '#opening-hours';
                } else {
                    throw new ProfessionalManagementException(t('Cette action n’est pas disponible.'));
                }
                $db->commit();
                $_SESSION['professional_settings_notice'] = $flash;
                auth_redirect('business-settings.php?business=' . rawurlencode($postBusiness) . $settingsAnchor);
            } catch (ProfessionalManagementException $error) {
                if ($db->inTransaction()) $db->rollBack();
                $errors[] = $error->getMessage();
                http_response_code($error->httpStatus);
            } catch (PDOException $error) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA business settings database operation failed.');
                $errors[] = t('Vos modifications n’ont pas pu être enregistrées. Réessayez.');
                http_response_code(503);
            } catch (Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA business settings operation failed.');
                $errors[] = t('Vos modifications n’ont pas pu être enregistrées. Réessayez.');
                http_response_code(503);
            }
        }
        if ($postBusiness !== '') {
            foreach ($businesses as $business) if ((string)$business['public_id'] === $postBusiness) $selectedBusiness = $business;
            if ($selectedBusiness) $selectedBusinessPublicId = $postBusiness;
        }
        if ($selectedBusiness && ($_POST['settings_action'] ?? '') === 'save_business') {
            $formBusiness = $selectedBusiness;
            foreach (array_intersect_key($_POST, array_flip([
                'display_name', 'legal_name', 'registration_number', 'contact_email', 'contact_phone',
                'country_code', 'address_line_1', 'address_line_2', 'city', 'postal_code',
            ])) as $key => $value) if (is_string($value)) $formBusiness[$key] = $value;
        }
        if (is_array($_POST['opens_at'] ?? null) || is_array($_POST['closed'] ?? null)) {
            $submittedHours = [
                'opens_at' => is_array($_POST['opens_at'] ?? null) ? $_POST['opens_at'] : [],
                'closes_at' => is_array($_POST['closes_at'] ?? null) ? $_POST['closes_at'] : [],
                'closed' => is_array($_POST['closed'] ?? null) ? $_POST['closed'] : [],
            ];
        }
    }

    if ($selectedBusiness) {
        $query = $db->prepare('SELECT weekday, is_closed, opens_at, closes_at FROM business_hours WHERE business_id=? ORDER BY weekday');
        $query->execute([(int)$selectedBusiness['id']]);
        foreach ($query->fetchAll() as $row) $hours[(int)$row['weekday']] = $row;
    }
} catch (Throwable $error) {
    error_log('SYNKRA professional business settings could not be loaded.');
    $loadError = true;
    http_response_code(503);
}

$formBusiness ??= $selectedBusiness ?? [];
?>
<!doctype html>
<html lang="<?= synkra_lang() ?>" dir="<?= synkra_dir() ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8fb"><title><?= te('Infos et horaires') ?> | SYNKRA</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen4">
  <link rel="stylesheet" href="css/pro-manage.css?v=1">
</head>
<body class="account-body professional-body">
<header class="navbar auth-navbar professional-navbar"><a href="platform.php#main" class="logo">SYNKRA<span>.</span></a><nav class="account-top-links" aria-label="<?= te('Navigation principale') ?>"><?= synkra_lang_switch() ?><a class="back-link" href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Espace professionnel') ?></a><a class="back-link" href="account.php?theme=platform"><?= te('Mon compte') ?></a><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit"><?= te('Se déconnecter') ?></button></form></nav></header>
  <main class="professional-shell">
    <section class="professional-heading"><div><p class="eyebrow"><?= te('Gestion de l’entreprise') ?></p><h1><?= te('Infos et horaires') ?></h1><p><?= te('Les informations vues par vos clients et vos horaires de la semaine.') ?></p></div></section>
    <nav class="professional-tabs" aria-label="<?= te('Gestion de l’entreprise') ?>"><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#overview"><?= te('Vue d’ensemble') ?></a><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#reservations"><?= te('Réservations') ?></a><a href="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Prestations') ?></a><a class="active" aria-current="page" href="business-settings.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Infos et horaires') ?></a><a href="business-analytics.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Statistiques') ?></a></nav>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= professional_settings_escape($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= professional_settings_escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($loadError): ?><section class="professional-message professional-error" role="alert"><h2><?= te('Cette page est momentanément indisponible') ?></h2><p><?= te('Nous n’avons pas pu charger votre entreprise. Rechargez la page dans un instant.') ?></p></section>
    <?php elseif (!$businesses): ?><section class="professional-message"><h2><?= te('Aucune entreprise sur ce compte.') ?></h2><p><?= te('Vos informations et vos horaires s’afficheront ici après l’approbation de votre entreprise.') ?></p></section>
    <?php else: ?>
      <form class="professional-business-picker" method="get" action="business-settings.php"><label for="settings-business"><?= te('Entreprise') ?></label><select id="settings-business" name="business"><?php foreach ($businesses as $business): ?><option value="<?= professional_settings_escape((string)$business['public_id']) ?>"<?= (string)$business['public_id'] === $selectedBusinessPublicId ? ' selected' : '' ?>><?= professional_settings_escape((string)$business['display_name']) ?></option><?php endforeach; ?></select><button class="button button-outline" type="submit"><?= te('Afficher') ?></button></form>
      <?php if (!$selectedBusiness): ?><section class="professional-message"><h2><?= te('Choisissez une entreprise.') ?></h2><p><?= te('Choisissez l’entreprise ci-dessus pour voir et modifier ses informations.') ?></p></section><?php else: ?>
      <section class="professional-management-section" id="business-information" aria-labelledby="business-information-title"><div class="professional-section-heading"><div><p class="eyebrow"><?= te('Informations publiques') ?></p><h2 id="business-information-title"><?= te('Informations de l’entreprise') ?></h2><p><?= te('Le métier et la vérification ne changent pas ici.') ?></p></div></div>
        <form class="professional-management-form" method="post" action="business-settings.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#business-information"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_settings_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="settings_action" value="save_business"><div class="professional-form-grid">
          <div><label for="business-display-name"><?= te('Nom affiché aux clients') ?></label><input id="business-display-name" name="display_name" minlength="3" maxlength="150" required value="<?= professional_settings_escape((string)($formBusiness['display_name'] ?? '')) ?>"></div>
          <div><label for="business-legal-name"><?= te('Nom légal') ?></label><input id="business-legal-name" name="legal_name" minlength="3" maxlength="190" required value="<?= professional_settings_escape((string)($formBusiness['legal_name'] ?? '')) ?>"></div>
          <div><label for="registration-number"><?= te('Numéro d’enregistrement') ?></label><input id="registration-number" name="registration_number" maxlength="80" required value="<?= professional_settings_escape((string)($formBusiness['registration_number'] ?? '')) ?>"></div>
          <div><label for="business-email"><?= te('E-mail professionnel') ?></label><input id="business-email" name="contact_email" type="email" maxlength="190" required value="<?= professional_settings_escape((string)($formBusiness['contact_email'] ?? '')) ?>"></div>
          <div><label for="business-phone"><?= te('Téléphone professionnel') ?></label><input id="business-phone" name="contact_phone" type="tel" maxlength="30" required value="<?= professional_settings_escape((string)($formBusiness['contact_phone'] ?? '')) ?>"></div>
          <div class="professional-form-wide"><label for="business-address-1"><?= te('Adresse') ?></label><input id="business-address-1" name="address_line_1" maxlength="190" required value="<?= professional_settings_escape((string)($formBusiness['address_line_1'] ?? '')) ?>"></div>
          <div class="professional-form-wide"><label for="business-address-2"><?= te('Complément d’adresse (facultatif)') ?></label><input id="business-address-2" name="address_line_2" maxlength="190" value="<?= professional_settings_escape((string)($formBusiness['address_line_2'] ?? '')) ?>"></div>
          <div><label for="business-city"><?= te('Ville') ?></label><select id="business-city" name="city" required><?= morocco_city_options((string)($formBusiness['city'] ?? ''), true) ?></select></div>
          <div><label for="business-postal"><?= te('Code postal (facultatif)') ?></label><input id="business-postal" name="postal_code" maxlength="20" value="<?= professional_settings_escape((string)($formBusiness['postal_code'] ?? '')) ?>"></div>
          <div><span class="professional-field-label"><?= te('Métier') ?></span><p class="professional-readonly-value"><?= te((string)$selectedBusiness['category']) ?></p></div>
          <div><span class="professional-field-label"><?= te('État') ?></span><p class="professional-readonly-value"><?= te(['draft' => 'Brouillon', 'pending' => 'En vérification', 'approved' => 'Approuvée', 'rejected' => 'À corriger', 'suspended' => 'Suspendue'][$selectedBusiness['verification_status']] ?? '—') ?></p></div>
          <div><span class="professional-field-label"><?= te('Pays') ?></span><p class="professional-readonly-value"><?= te('Maroc') ?></p></div>
          <button class="button button-dark professional-form-wide" type="submit"><?= te('Enregistrer les informations') ?></button>
        </div></form>
      </section>

      <section class="professional-management-section" id="opening-hours" aria-labelledby="opening-hours-title"><div class="professional-section-heading"><div><p class="eyebrow"><?= te('Horaires') ?></p><h2 id="opening-hours-title"><?= te('Horaires de la semaine') ?></h2><p><?= te('Les clients réservent seulement pendant ces horaires.') ?></p></div></div>
        <form class="professional-management-form" method="post" action="business-settings.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#opening-hours"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_settings_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="settings_action" value="save_hours"><div class="professional-hours-list">
          <?php foreach ($weekdays as $weekday => $label): $row = $hours[$weekday] ?? ['is_closed' => 0, 'opens_at' => null, 'closes_at' => null]; $closedPost = $submittedHours['closed'][$weekday] ?? null; $submittedClosed = is_scalar($closedPost) && (string)$closedPost === '1'; $openValue = $submittedHours !== null ? professional_settings_post_time($submittedHours['opens_at'][$weekday] ?? null) : ($row['opens_at'] === null ? '' : substr((string)$row['opens_at'], 0, 5)); $closeValue = $submittedHours !== null ? professional_settings_post_time($submittedHours['closes_at'][$weekday] ?? null) : ($row['closes_at'] === null ? '' : substr((string)$row['closes_at'], 0, 5)); $closedValue = $submittedHours !== null ? $submittedClosed : (int)$row['is_closed'] === 1; ?>
            <div class="professional-hours-row"><strong><?= $label ?></strong><label class="professional-closed-check"><input type="checkbox" name="closed[<?= $weekday ?>]" value="1"<?= $closedValue ? ' checked' : '' ?>> <?= te('Fermé') ?></label><div><label for="opens-<?= $weekday ?>"><?= te('Ouverture') ?></label><input id="opens-<?= $weekday ?>" name="opens_at[<?= $weekday ?>]" type="time" value="<?= professional_settings_escape($openValue) ?>"<?= $closedValue ? ' disabled' : '' ?>></div><div><label for="closes-<?= $weekday ?>"><?= te('Fermeture') ?></label><input id="closes-<?= $weekday ?>" name="closes_at[<?= $weekday ?>]" type="time" value="<?= professional_settings_escape($closeValue) ?>"<?= $closedValue ? ' disabled' : '' ?>></div></div>
          <?php endforeach; ?>
          <p class="professional-form-note"><?= te('L’heure de fermeture vient après l’heure d’ouverture. Cochez « Fermé » pour un jour de repos.') ?></p><button class="button button-dark" type="submit"><?= te('Enregistrer les horaires') ?></button>
        </div></form>
      </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Retour à l’espace pro') ?> <span>↗</span></a></footer>
  <script>
    document.querySelectorAll('.professional-hours-row').forEach((row) => {
      const closed = row.querySelector('input[type="checkbox"]');
      const times = row.querySelectorAll('input[type="time"]');
      closed?.addEventListener('change', () => times.forEach((input) => { input.disabled = closed.checked; }));
    });
  </script>
</body></html>
