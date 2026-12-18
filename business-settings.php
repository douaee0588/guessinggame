<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/professional.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=platform');
if (!auth_user_has_role('business_owner')) { synkra_render_status_page(403, 'Business settings are restricted', 'This account does not have active business-owner access to business settings.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']], [], true, 'platform'); }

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
$weekdays = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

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
            $errors[] = 'Your security token expired. Reload the page and try again.';
        } elseif (!professional_is_public_id($postBusiness)) {
            $errors[] = 'Choose one of your businesses.';
        } else {
            try {
                $db->beginTransaction();
                professional_lock_active_owner($db, (int)$user['id']);
                $action = is_string($_POST['settings_action'] ?? null) ? $_POST['settings_action'] : '';
                if ($action === 'save_business') {
                    professional_save_business($db, (int)$user['id'], $postBusiness, $_POST);
                    $flash = 'Business details saved.';
                    $settingsAnchor = '#business-information';
                } elseif ($action === 'save_hours') {
                    professional_save_business_hours($db, (int)$user['id'], $postBusiness, $_POST);
                    $flash = 'Weekly opening hours saved.';
                    $settingsAnchor = '#opening-hours';
                } else {
                    throw new ProfessionalManagementException('That business settings action is not available.');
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
                $errors[] = 'The business settings could not be saved. Refresh and try again.';
                http_response_code(503);
            } catch (Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA business settings operation failed.');
                $errors[] = 'The business settings could not be saved. Refresh and try again.';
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
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8fb"><title>Business settings | SYNKRA professional workspace</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen2">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="account-body professional-body">
<header class="navbar auth-navbar professional-navbar"><a href="platform.php#main" class="logo">SYNKRA<span>.</span></a><nav class="account-top-links" aria-label="Main navigation"><a class="back-link" href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Professional workspace</a><a class="back-link" href="account.php?theme=platform">My account</a><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit">Log out</button></form></nav></header>
  <main class="professional-shell">
    <section class="professional-heading"><p class="eyebrow">BUSINESS MANAGEMENT</p><h1>Business settings</h1><p>Update customer-facing business details and the weekly schedule used to validate new reservations.</p></section>
    <nav class="professional-tabs" aria-label="Business management"><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#overview">Overview</a><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#reservations">Reservations</a><a href="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Resources</a><a class="active" aria-current="page" href="business-settings.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Business settings</a><a href="business-analytics.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Analytics</a></nav>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= professional_settings_escape($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= professional_settings_escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($loadError): ?><section class="professional-message professional-error" role="alert"><h2>Business settings are temporarily unavailable</h2><p>We could not load your business. Refresh in a moment.</p></section>
    <?php elseif (!$businesses): ?><section class="professional-message"><h2>No businesses are assigned to this account.</h2><p>Business information and opening hours appear here after a business is linked to your owner account.</p></section>
    <?php else: ?>
      <form class="professional-business-picker" method="get" action="business-settings.php"><label for="settings-business">Business</label><select id="settings-business" name="business"><?php foreach ($businesses as $business): ?><option value="<?= professional_settings_escape((string)$business['public_id']) ?>"<?= (string)$business['public_id'] === $selectedBusinessPublicId ? ' selected' : '' ?>><?= professional_settings_escape((string)$business['display_name']) ?></option><?php endforeach; ?></select><button class="button button-outline" type="submit">Choose business</button></form>
      <?php if (!$selectedBusiness): ?><section class="professional-message"><h2>Choose a business to manage.</h2><p>Select the business above before viewing or changing its settings.</p></section><?php else: ?>
      <section class="professional-management-section" id="business-information" aria-labelledby="business-information-title"><div class="professional-section-heading"><div><p class="eyebrow">PUBLIC BUSINESS INFORMATION</p><h2 id="business-information-title">Business information</h2><p>These details do not change ownership, category, verification, reviewer fields, operating status, or timezone.</p></div></div>
        <form class="professional-management-form" method="post" action="business-settings.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#business-information"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_settings_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="settings_action" value="save_business"><div class="professional-form-grid">
          <div><label for="business-display-name">Display name</label><input id="business-display-name" name="display_name" maxlength="150" required value="<?= professional_settings_escape((string)($formBusiness['display_name'] ?? '')) ?>"></div>
          <div><label for="business-legal-name">Legal name</label><input id="business-legal-name" name="legal_name" maxlength="190" required value="<?= professional_settings_escape((string)($formBusiness['legal_name'] ?? '')) ?>"></div>
          <div><label for="registration-number">Registration number (optional)</label><input id="registration-number" name="registration_number" maxlength="100" value="<?= professional_settings_escape((string)($formBusiness['registration_number'] ?? '')) ?>"></div>
          <div><label for="business-email">Contact email (optional)</label><input id="business-email" name="contact_email" type="email" maxlength="190" value="<?= professional_settings_escape((string)($formBusiness['contact_email'] ?? '')) ?>"></div>
          <div><label for="business-phone">Contact phone (optional)</label><input id="business-phone" name="contact_phone" type="tel" maxlength="30" value="<?= professional_settings_escape((string)($formBusiness['contact_phone'] ?? '')) ?>"></div>
          <div><label for="business-country">Country code</label><input id="business-country" name="country_code" minlength="2" maxlength="2" pattern="[A-Za-z]{2}" required value="<?= professional_settings_escape((string)($formBusiness['country_code'] ?? '')) ?>"></div>
          <div class="professional-form-wide"><label for="business-address-1">Address line 1 (optional)</label><input id="business-address-1" name="address_line_1" maxlength="190" value="<?= professional_settings_escape((string)($formBusiness['address_line_1'] ?? '')) ?>"></div>
          <div class="professional-form-wide"><label for="business-address-2">Address line 2 (optional)</label><input id="business-address-2" name="address_line_2" maxlength="190" value="<?= professional_settings_escape((string)($formBusiness['address_line_2'] ?? '')) ?>"></div>
          <div><label for="business-city">City (optional)</label><input id="business-city" name="city" maxlength="100" value="<?= professional_settings_escape((string)($formBusiness['city'] ?? '')) ?>"></div>
          <div><label for="business-postal">Postal code (optional)</label><input id="business-postal" name="postal_code" maxlength="30" value="<?= professional_settings_escape((string)($formBusiness['postal_code'] ?? '')) ?>"></div>
          <div><span class="professional-field-label">Category</span><p class="professional-readonly-value"><?= professional_settings_escape((string)$selectedBusiness['category']) ?></p></div>
          <div><span class="professional-field-label">Status</span><p class="professional-readonly-value"><?= professional_settings_escape(ucfirst((string)$selectedBusiness['operational_status'])) ?> · <?= professional_settings_escape(ucfirst((string)$selectedBusiness['verification_status'])) ?></p></div>
          <div><span class="professional-field-label">Time zone</span><p class="professional-readonly-value"><?= professional_settings_escape((string)$selectedBusiness['time_zone']) ?></p></div>
          <button class="button button-dark professional-form-wide" type="submit">Save business information</button>
        </div></form>
      </section>

      <section class="professional-management-section" id="opening-hours" aria-labelledby="opening-hours-title"><div class="professional-section-heading"><div><p class="eyebrow">RESERVATION SCHEDULE</p><h2 id="opening-hours-title">Weekly opening hours</h2><p>New reservations must fit within these hours. Changes are rejected if they conflict with future confirmed or active pending reservations.</p></div></div>
        <form class="professional-management-form" method="post" action="business-settings.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#opening-hours"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_settings_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="settings_action" value="save_hours"><div class="professional-hours-list">
          <?php foreach ($weekdays as $weekday => $label): $row = $hours[$weekday] ?? ['is_closed' => 0, 'opens_at' => null, 'closes_at' => null]; $closedPost = $submittedHours['closed'][$weekday] ?? null; $submittedClosed = is_scalar($closedPost) && (string)$closedPost === '1'; $openValue = $submittedHours !== null ? professional_settings_post_time($submittedHours['opens_at'][$weekday] ?? null) : ($row['opens_at'] === null ? '' : substr((string)$row['opens_at'], 0, 5)); $closeValue = $submittedHours !== null ? professional_settings_post_time($submittedHours['closes_at'][$weekday] ?? null) : ($row['closes_at'] === null ? '' : substr((string)$row['closes_at'], 0, 5)); $closedValue = $submittedHours !== null ? $submittedClosed : (int)$row['is_closed'] === 1; ?>
            <div class="professional-hours-row"><strong><?= $label ?></strong><label class="professional-closed-check"><input type="checkbox" name="closed[<?= $weekday ?>]" value="1"<?= $closedValue ? ' checked' : '' ?>> Closed</label><div><label for="opens-<?= $weekday ?>">Opens</label><input id="opens-<?= $weekday ?>" name="opens_at[<?= $weekday ?>]" type="time" value="<?= professional_settings_escape($openValue) ?>"<?= $closedValue ? ' disabled' : '' ?>></div><div><label for="closes-<?= $weekday ?>">Closes</label><input id="closes-<?= $weekday ?>" name="closes_at[<?= $weekday ?>]" type="time" value="<?= professional_settings_escape($closeValue) ?>"<?= $closedValue ? ' disabled' : '' ?>></div></div>
          <?php endforeach; ?>
          <p class="professional-form-note">For every open day, closing time must be later than opening time. Select Closed for a day off. Overnight opening hours are not supported in this version.</p><button class="button button-dark" type="submit">Save opening hours</button>
        </div></form>
      </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Back to professional workspace <span>↗</span></a></footer>
  <script>
    document.querySelectorAll('.professional-hours-row').forEach((row) => {
      const closed = row.querySelector('input[type="checkbox"]');
      const times = row.querySelectorAll('input[type="time"]');
      closed?.addEventListener('change', () => times.forEach((input) => { input.disabled = closed.checked; }));
    });
  </script>
</body></html>
