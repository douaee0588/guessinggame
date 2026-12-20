<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/professional.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=platform');
if (!auth_user_has_role('business_owner')) { synkra_render_status_page(403, 'Resource management is restricted', 'This account does not have active business-owner access to resources.', [['label'=>'Open professional workspace','href'=>'professional-workspace.php']], [], true, 'platform'); }

function professional_page_escape(string $value): string { return auth_h($value); }
$db = null;
$businesses = [];
$resources = [];
$selectedBusiness = null;
$selectedBusinessPublicId = is_string($_GET['business'] ?? null) ? $_GET['business'] : '';
$editingPublicId = is_string($_GET['resource'] ?? null) ? $_GET['resource'] : '';
$editingResource = null;
$errors = [];
$loadError = false;
$notice = (string)($_SESSION['professional_resource_notice'] ?? '');
unset($_SESSION['professional_resource_notice']);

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
                $action = is_string($_POST['management_action'] ?? null) ? $_POST['management_action'] : '';
                if ($action === 'create_resource') {
                    $newPublicId = professional_create_resource($db, (int)$user['id'], $postBusiness, $_POST);
                    $flash = 'Resource created. Its public listing follows its saved status.';
                } elseif ($action === 'update_resource') {
                    professional_update_resource($db, (int)$user['id'], $postBusiness,
                        is_string($_POST['resource_public_id'] ?? null) ? $_POST['resource_public_id'] : '', $_POST);
                    $flash = 'Resource details saved. Existing reservation price snapshots were preserved.';
                } elseif ($action === 'change_status') {
                    $status = is_string($_POST['new_status'] ?? null) ? $_POST['new_status'] : '';
                    if (in_array($status, ['inactive', 'archived'], true)
                        && (!is_string($_POST['confirm_change'] ?? null) || $_POST['confirm_change'] !== '1')) {
                        throw new ProfessionalManagementException('Confirm deactivation or archival before continuing.');
                    }
                    professional_change_resource_status($db, (int)$user['id'], $postBusiness,
                        is_string($_POST['resource_public_id'] ?? null) ? $_POST['resource_public_id'] : '', $status);
                    $flash = $status === 'archived' ? 'Resource archived. Its reservation history remains preserved.' : 'Resource status updated.';
                } else {
                    throw new ProfessionalManagementException('That resource action is not available.');
                }
                $db->commit();
                $_SESSION['professional_resource_notice'] = $flash;
                $resourceQuery = isset($newPublicId) ? '&resource=' . rawurlencode($newPublicId) : '';
                auth_redirect('business-resources.php?business=' . rawurlencode($postBusiness) . $resourceQuery);
            } catch (ProfessionalManagementException $error) {
                if ($db->inTransaction()) $db->rollBack();
                $errors[] = $error->getMessage();
                http_response_code($error->httpStatus);
            } catch (PDOException $error) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA resource management database operation failed.');
                $errors[] = 'The resource change could not be saved. Check for duplicate details and try again.';
                http_response_code(503);
            } catch (Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA resource management operation failed.');
                $errors[] = 'The resource change could not be saved. Refresh and try again.';
                http_response_code(503);
            }
        }
        if ($postBusiness !== '') {
            foreach ($businesses as $business) if ((string)$business['public_id'] === $postBusiness) $selectedBusiness = $business;
            if ($selectedBusiness) $selectedBusinessPublicId = $postBusiness;
        }
    }

    if ($selectedBusiness) {
        $query = $db->prepare('SELECT id, public_id, slug, resource_type, name, description, cover_image_path, panorama_image_path, city, country_code, capacity, pricing_unit, price, currency, status, created_at, updated_at FROM resources WHERE business_id=? ORDER BY CASE status WHEN "active" THEN 1 WHEN "draft" THEN 2 WHEN "inactive" THEN 3 ELSE 4 END, name, id');
        $query->execute([(int)$selectedBusiness['id']]);
        $resources = $query->fetchAll();
        $amenityOptions = professional_amenity_options($db);
        $monthPrices = [];
        try { $monthPrices = $db->query('SELECT id, month_price FROM resources WHERE business_id=' . (int)$selectedBusiness['id'])->fetchAll(PDO::FETCH_KEY_PAIR); } catch (PDOException) {}
        foreach ($resources as &$resourceRow) {
            $resourceRow['amenity_keys'] = professional_resource_amenities($db, (int)$resourceRow['id']);
            $resourceRow['month_price'] = $monthPrices[(int)$resourceRow['id']] ?? null;
        }
        unset($resourceRow);
        if ($editingPublicId !== '' && professional_is_uuid($editingPublicId)) {
            foreach ($resources as $resource) if ((string)$resource['public_id'] === $editingPublicId) $editingResource = $resource;
        }
    }
} catch (Throwable $error) {
    error_log('SYNKRA professional resources could not be loaded.');
    $loadError = true;
    http_response_code(503);
}

$resourceTypes = ['coworking' => 'Coworking space', 'meeting' => 'Meeting room'];
$images = [];
foreach (glob(__DIR__ . '/assets/images/*') ?: [] as $file) {
    if (!is_file($file) || preg_match('/\.(?:avif|gif|jpe?g|png|webp)$/i', $file) !== 1) continue;
    $images[] = 'assets/images/' . basename($file);
}
$panoramas = synkra_panorama_files();
$weekdays = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8fb"><title>Resources | SYNKRA professional workspace</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen4">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="account-body professional-body">
<header class="navbar auth-navbar professional-navbar"><a href="platform.php#main" class="logo">SYNKRA<span>.</span></a><nav class="account-top-links" aria-label="Main navigation"><a class="back-link" href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Professional workspace</a><a class="back-link" href="account.php?theme=platform">My account</a><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit">Log out</button></form></nav></header>
  <main class="professional-shell">
    <section class="professional-heading"><p class="eyebrow">BUSINESS MANAGEMENT</p><h1>Resources</h1><p>Create and update the spaces your business offers. Active resources from approved businesses appear in the public catalogue.</p></section>
    <nav class="professional-tabs" aria-label="Business management"><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#overview">Overview</a><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#reservations">Reservations</a><a class="active" aria-current="page" href="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Resources</a><a href="business-settings.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Business settings</a><a href="business-analytics.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Analytics</a></nav>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= professional_page_escape($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= professional_page_escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($loadError): ?><section class="professional-message professional-error" role="alert"><h2>Resources are temporarily unavailable</h2><p>We could not load your businesses. Refresh in a moment.</p></section>
    <?php elseif (!$businesses): ?><section class="professional-message"><h2>No businesses are assigned to this account.</h2><p>Resources can be managed after a business is linked to your owner account.</p></section>
    <?php else: ?>
      <form class="professional-business-picker" method="get" action="business-resources.php"><label for="resource-business">Business</label><select id="resource-business" name="business"><?php foreach ($businesses as $business): ?><option value="<?= professional_page_escape((string)$business['public_id']) ?>"<?= (string)$business['public_id'] === $selectedBusinessPublicId ? ' selected' : '' ?>><?= professional_page_escape((string)$business['display_name']) ?></option><?php endforeach; ?></select><button class="button button-outline" type="submit">Choose business</button></form>
      <?php if (!$selectedBusiness): ?><section class="professional-message"><h2>Choose a business to manage.</h2><p>Select the business above before viewing or changing its resources.</p></section><?php else: ?>
      <section class="professional-management-section" aria-labelledby="resource-list-title"><div class="professional-section-heading"><div><p class="eyebrow">CATALOGUE INVENTORY</p><h2 id="resource-list-title"><?= professional_page_escape((string)$selectedBusiness['display_name']) ?> resources</h2><p>Slugs and public identifiers stay stable when you edit a resource.</p></div></div>
        <?php if (!$resources): ?><div class="professional-message"><h3>No resources yet</h3><p>Use the form below to add the first resource for this business.</p></div><?php else: ?><div class="professional-resource-grid">
          <?php foreach ($resources as $resource): $isArchived = $resource['status'] === 'archived'; $resourceImage = professional_local_image_path($resource['cover_image_path'] === null ? null : (string)$resource['cover_image_path']); ?>
            <article class="professional-resource-card">
              <?php if ($resourceImage !== null): ?><img class="professional-resource-image" src="<?= professional_page_escape($resourceImage) ?>" alt="" loading="lazy"><?php else: ?><div class="professional-resource-image professional-resource-no-image" aria-hidden="true">SYNKRA</div><?php endif; ?>
              <div class="professional-resource-content"><div class="professional-resource-title"><div><p class="owner-business-category"><?= professional_page_escape(ucwords(str_replace('_', ' ', (string)$resource['resource_type']))) ?></p><h3><?= professional_page_escape((string)$resource['name']) ?></h3></div><span class="owner-operational-status status-<?= professional_page_escape((string)$resource['status']) ?>"><?= professional_page_escape(ucfirst((string)$resource['status'])) ?></span></div>
                <p class="professional-resource-meta"><?= professional_page_escape((string)$resource['city']) ?>, <?= professional_page_escape((string)$resource['country_code']) ?> · <?= $resource['capacity'] === null ? 'Capacity not specified' : 'Up to ' . (int)$resource['capacity'] . ' people' ?></p>
                <p class="professional-resource-price"><?= professional_page_escape((string)$resource['price']) ?> <?= professional_page_escape((string)$resource['currency']) ?> / <?= $resource['pricing_unit'] === 'day' ? 'day' : 'hour' ?></p>
                <p class="professional-resource-slug">Stable slug: <code><?= professional_page_escape((string)$resource['slug']) ?></code></p>
                <?php if ($editingResource && (string)$editingResource['public_id'] === (string)$resource['public_id']): ?><details class="professional-inline-form" open><summary>Edit resource</summary><?php else: ?><details class="professional-inline-form"><summary<?= $isArchived ? ' class="disabled-summary"' : '' ?>><?= $isArchived ? 'Archived resource' : 'Edit resource' ?></summary><?php endif; ?>
                  <?php if (!$isArchived): ?><form method="post" action="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>&resource=<?= rawurlencode((string)$resource['public_id']) ?>" class="professional-form-grid">
                    <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_page_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="management_action" value="update_resource"><input type="hidden" name="resource_public_id" value="<?= professional_page_escape((string)$resource['public_id']) ?>">
                    <div><label for="name-<?= (int)$resource['id'] ?>">Name</label><input id="name-<?= (int)$resource['id'] ?>" name="name" maxlength="150" required value="<?= professional_page_escape((string)$resource['name']) ?>"></div>
                    <div><label for="type-<?= (int)$resource['id'] ?>">Type</label><select id="type-<?= (int)$resource['id'] ?>" name="resource_type"><?php foreach ($resourceTypes as $type => $label): ?><option value="<?= professional_page_escape($type) ?>"<?= (string)$resource['resource_type'] === $type ? ' selected' : '' ?>><?= professional_page_escape($label) ?></option><?php endforeach; ?></select></div>
                    <div class="professional-form-wide"><label for="description-<?= (int)$resource['id'] ?>">Description</label><textarea id="description-<?= (int)$resource['id'] ?>" name="description" rows="3" maxlength="60000"><?= professional_page_escape((string)($resource['description'] ?? '')) ?></textarea></div>
                    <div><label for="city-<?= (int)$resource['id'] ?>">City</label><input id="city-<?= (int)$resource['id'] ?>" name="city" maxlength="100" required value="<?= professional_page_escape((string)$resource['city']) ?>"></div>
                    <div><label for="country-<?= (int)$resource['id'] ?>">Country code</label><input id="country-<?= (int)$resource['id'] ?>" name="country_code" maxlength="2" pattern="[A-Za-z]{2}" required value="<?= professional_page_escape((string)$resource['country_code']) ?>"></div>
                    <div><label for="capacity-<?= (int)$resource['id'] ?>">Capacity (optional)</label><input id="capacity-<?= (int)$resource['id'] ?>" name="capacity" type="number" min="1" max="100000000" value="<?= $resource['capacity'] === null ? '' : (int)$resource['capacity'] ?>"></div>
                    <div><label for="unit-<?= (int)$resource['id'] ?>">Pricing unit</label><select id="unit-<?= (int)$resource['id'] ?>" name="pricing_unit"><option value="hour"<?= $resource['pricing_unit'] === 'hour' ? ' selected' : '' ?>>Hourly</option><option value="day"<?= $resource['pricing_unit'] === 'day' ? ' selected' : '' ?>>Daily</option></select></div>
                    <div><label for="price-<?= (int)$resource['id'] ?>">Unit price</label><input id="price-<?= (int)$resource['id'] ?>" name="price" inputmode="decimal" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" required value="<?= professional_page_escape((string)$resource['price']) ?>"></div>
                    <div><label for="currency-<?= (int)$resource['id'] ?>">Currency</label><input id="currency-<?= (int)$resource['id'] ?>" name="currency" minlength="3" maxlength="3" pattern="[A-Za-z]{3}" required value="<?= professional_page_escape((string)$resource['currency']) ?>"></div>
                    <div><label for="month-<?= (int)$resource['id'] ?>">Monthly price (optional)</label><input id="month-<?= (int)$resource['id'] ?>" name="month_price" inputmode="decimal" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" value="<?= professional_page_escape((string)($resource['month_price'] ?? '')) ?>"></div>
                    <?php if (!empty($amenityOptions)): ?><fieldset class="professional-form-wide"><legend>Equipment</legend><?php foreach ($amenityOptions as $key => $label): ?><label><input type="checkbox" name="amenities[]" value="<?= professional_page_escape((string)$key) ?>"<?= in_array((string)$key, $resource['amenity_keys'] ?? [], true) ? ' checked' : '' ?>> <?= professional_page_escape((string)$label) ?></label> <?php endforeach; ?></fieldset><?php endif; ?>
                    <div class="professional-form-wide"><label for="image-<?= (int)$resource['id'] ?>">Existing local image</label><select id="image-<?= (int)$resource['id'] ?>" name="cover_image_path"><option value="">No image</option><?php foreach ($images as $image): ?><option value="<?= professional_page_escape($image) ?>"<?= (string)$resource['cover_image_path'] === $image ? ' selected' : '' ?>><?= professional_page_escape($image) ?></option><?php endforeach; ?></select></div>
                    <div class="professional-form-wide"><label for="panorama-<?= (int)$resource['id'] ?>">Room tour photo (360° or regular)</label><select id="panorama-<?= (int)$resource['id'] ?>" name="panorama_image_path"><option value="">No room tour</option><?php foreach ($panoramas as $panorama): ?><option value="<?= professional_page_escape($panorama) ?>"<?= (string)($resource['panorama_image_path'] ?? '') === $panorama ? ' selected' : '' ?>><?= professional_page_escape($panorama) ?></option><?php endforeach; ?></select></div>
                    <p class="professional-form-note professional-form-wide">Only existing files from <code>assets/images</code> are available. Direct uploads are disabled. Price edits affect future requests; saved reservation price snapshots do not change.</p>
                    <button class="button button-dark professional-form-wide" type="submit">Save resource</button>
                  </form><?php else: ?><p class="professional-form-note">Archival preserves this resource and its reservation history. Archived resources cannot be changed or reactivated.</p><?php endif; ?></details>
                <?php if (!$isArchived): ?><form class="professional-status-form" method="post" action="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_page_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="management_action" value="change_status"><input type="hidden" name="resource_public_id" value="<?= professional_page_escape((string)$resource['public_id']) ?>">
                  <?php if ($resource['status'] === 'active'): ?><input type="hidden" name="new_status" value="inactive"><label><input type="checkbox" name="confirm_change" value="1" required> I understand this will hide the resource from new reservations.</label><button class="button button-outline" type="submit">Deactivate</button>
                  <?php elseif ($resource['status'] === 'inactive'): ?><button class="button button-outline" name="new_status" value="active" type="submit">Activate</button><label><input type="checkbox" name="confirm_change" value="1"> I understand archival is permanent and keeps history.</label><button class="button button-outline professional-archive-button" name="new_status" value="archived" type="submit">Archive</button>
                  <?php else: ?><button class="button button-outline" name="new_status" value="active" type="submit">Publish resource</button><?php endif; ?>
                </form><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="professional-management-section" aria-labelledby="create-resource-title"><div class="professional-section-heading"><div><p class="eyebrow">ADD TO CATALOGUE</p><h2 id="create-resource-title">Create a resource</h2><p>New resources get a unique public ID and a generated stable slug.</p></div></div>
        <form method="post" action="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>" class="professional-management-form"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_page_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="management_action" value="create_resource">
          <div class="professional-form-grid"><div><label for="new-name">Name</label><input id="new-name" name="name" maxlength="150" required></div><div><label for="new-type">Type</label><select id="new-type" name="resource_type" required><?php foreach ($resourceTypes as $type => $label): ?><option value="<?= professional_page_escape($type) ?>"><?= professional_page_escape($label) ?></option><?php endforeach; ?></select></div>
            <div class="professional-form-wide"><label for="new-description">Description</label><textarea id="new-description" name="description" rows="4" maxlength="60000"></textarea></div><div><label for="new-city">City</label><input id="new-city" name="city" maxlength="100" required></div><div><label for="new-country">Country code</label><input id="new-country" name="country_code" maxlength="2" pattern="[A-Za-z]{2}" value="MA" required></div>
            <div><label for="new-capacity">Capacity (optional)</label><input id="new-capacity" name="capacity" type="number" min="1" max="100000000"></div><div><label for="new-unit">Pricing unit</label><select id="new-unit" name="pricing_unit"><option value="hour">Hourly</option><option value="day">Daily</option></select></div><div><label for="new-price">Unit price</label><input id="new-price" name="price" inputmode="decimal" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" placeholder="0.00" required></div><div><label for="new-currency">Currency</label><input id="new-currency" name="currency" minlength="3" maxlength="3" pattern="[A-Za-z]{3}" value="MAD" required></div>
            <div><label for="new-month">Monthly price (optional)</label><input id="new-month" name="month_price" inputmode="decimal" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" placeholder="0.00"></div>
            <?php if (!empty($amenityOptions)): ?><fieldset class="professional-form-wide"><legend>Equipment</legend><?php foreach ($amenityOptions as $key => $label): ?><label><input type="checkbox" name="amenities[]" value="<?= professional_page_escape((string)$key) ?>"> <?= professional_page_escape((string)$label) ?></label> <?php endforeach; ?></fieldset><?php endif; ?>
            <div class="professional-form-wide"><label for="new-image">Existing local image</label><select id="new-image" name="cover_image_path"><option value="">No image</option><?php foreach ($images as $image): ?><option value="<?= professional_page_escape($image) ?>"><?= professional_page_escape($image) ?></option><?php endforeach; ?></select><p class="professional-form-note">Only existing files from <code>assets/images</code> can be used; image uploads are not enabled.</p></div>
            <div class="professional-form-wide"><label for="new-panorama">Room tour photo (360° or regular)</label><select id="new-panorama" name="panorama_image_path"><option value="">No room tour</option><?php foreach ($panoramas as $panorama): ?><option value="<?= professional_page_escape($panorama) ?>"><?= professional_page_escape($panorama) ?></option><?php endforeach; ?></select><p class="professional-form-note">Take a 360° photo of the room with a 360° camera or your phone’s panorama mode (2:1 equirectangular JPEG), put it in <code>assets/panoramas</code>, then choose it here. Customers can then turn all around the room.</p></div><button class="button button-dark professional-form-wide" type="submit">Create resource</button>
          </div>
        </form>
      </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>">Back to professional workspace <span>↗</span></a></footer>
</body></html>
