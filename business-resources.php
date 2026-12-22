<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/pro_page.php';
require_once __DIR__ . '/backend/professional.php';
require_once __DIR__ . '/backend/business_details.php';
require_once __DIR__ . '/backend/business_media.php';
require_once __DIR__ . '/backend/status_page.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=platform');
if (!auth_user_has_role('business_owner')) { synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>'professional-workspace.php']], [], true, 'platform'); }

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

    if ($selectedBusiness) professional_redirect_to_trade($selectedBusiness, 'catalog');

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
                $action = is_string($_POST['management_action'] ?? null) ? $_POST['management_action'] : '';
                if ($action === 'create_resource') {
                    $newPublicId = professional_create_resource($db, (int)$user['id'], $postBusiness, $_POST);
                    $flash = t('Prestation ajoutée.');
                } elseif ($action === 'update_resource') {
                    professional_update_resource($db, (int)$user['id'], $postBusiness,
                        is_string($_POST['resource_public_id'] ?? null) ? $_POST['resource_public_id'] : '', $_POST);
                    $flash = t('Prestation enregistrée. Le prix des réservations passées ne change pas.');
                } elseif ($action === 'change_status') {
                    $status = is_string($_POST['new_status'] ?? null) ? $_POST['new_status'] : '';
                    if (in_array($status, ['inactive', 'archived'], true)
                        && (!is_string($_POST['confirm_change'] ?? null) || $_POST['confirm_change'] !== '1')) {
                        throw new ProfessionalManagementException(t('Cochez la case pour confirmer.'));
                    }
                    professional_change_resource_status($db, (int)$user['id'], $postBusiness,
                        is_string($_POST['resource_public_id'] ?? null) ? $_POST['resource_public_id'] : '', $status);
                    $flash = $status === 'archived' ? t('Prestation archivée. Son historique est conservé.') : t('État mis à jour.');
                } else {
                    throw new ProfessionalManagementException(t('Cette action n’est pas disponible.'));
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
                $errors[] = t('La modification n’a pas pu être enregistrée. Vérifiez qu’elle n’existe pas déjà.');
                http_response_code(503);
            } catch (Throwable $error) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA resource management operation failed.');
                $errors[] = t('La modification n’a pas pu être enregistrée. Réessayez.');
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

$resourceTypes = ['coworking' => t('Espace de coworking'), 'meeting' => t('Salle de réunion')];
$images = [];
foreach (glob(__DIR__ . '/assets/images/*') ?: [] as $file) {
    if (!is_file($file) || preg_match('/\.(?:avif|gif|jpe?g|png|webp)$/i', $file) !== 1) continue;
    $images[] = 'assets/images/' . basename($file);
}
$panoramas = synkra_panorama_files();
// Seules les entreprises d'exemple utilisent la bibliothèque : un professionnel envoie ses photos dans « Mes photos ».
if (!business_media_uses_library((string)$business['public_id'])) $images = [];
$weekdays = [1 => t('Lundi'), 2 => t('Mardi'), 3 => t('Mercredi'), 4 => t('Jeudi'), 5 => t('Vendredi'), 6 => t('Samedi'), 7 => t('Dimanche')];
?>
<!doctype html>
<html lang="<?= synkra_lang() ?>" dir="<?= synkra_dir() ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8fb"><title><?= te('Prestations') ?> | SYNKRA</title>
  <link rel="stylesheet" href="css/style.css?v=chaouen4">
  <link rel="stylesheet" href="css/pro-manage.css?v=1">
</head>
<body class="account-body professional-body">
<header class="navbar auth-navbar professional-navbar"><a href="platform.php#main" class="logo">SYNKRA<span>.</span></a><nav class="account-top-links" aria-label="<?= te('Navigation principale') ?>"><?= synkra_lang_switch() ?><a class="back-link" href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Espace professionnel') ?></a><a class="back-link" href="account.php?theme=platform"><?= te('Mon compte') ?></a><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit"><?= te('Se déconnecter') ?></button></form></nav></header>
  <main class="professional-shell">
    <section class="professional-heading"><div><p class="eyebrow"><?= te('Gestion de l’entreprise') ?></p><h1><?= te('Prestations') ?></h1><p><?= te('Ajoutez vos salles et vos postes. Ceux qui sont actifs sont visibles par les clients.') ?></p></div></section>
    <nav class="professional-tabs" aria-label="<?= te('Gestion de l’entreprise') ?>"><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#overview"><?= te('Vue d’ensemble') ?></a><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>#reservations"><?= te('Réservations') ?></a><a class="active" aria-current="page" href="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Prestations') ?></a><a href="business-settings.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Infos et horaires') ?></a><a href="business-analytics.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Statistiques') ?></a></nav>
    <?php if ($notice !== ''): ?><p class="auth-feedback success" role="status"><?= professional_page_escape($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?><div class="auth-feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= professional_page_escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($loadError): ?><section class="professional-message professional-error" role="alert"><h2><?= te('Vos prestations sont momentanément indisponibles') ?></h2><p><?= te('Nous n’avons pas pu charger vos entreprises. Rechargez la page dans un instant.') ?></p></section>
    <?php elseif (!$businesses): ?><section class="professional-message"><h2><?= te('Aucune entreprise sur ce compte.') ?></h2><p><?= te('Vous pourrez ajouter vos prestations après l’approbation de votre entreprise.') ?></p></section>
    <?php else: ?>
      <form class="professional-business-picker" method="get" action="business-resources.php"><label for="resource-business"><?= te('Entreprise') ?></label><select id="resource-business" name="business"><?php foreach ($businesses as $business): ?><option value="<?= professional_page_escape((string)$business['public_id']) ?>"<?= (string)$business['public_id'] === $selectedBusinessPublicId ? ' selected' : '' ?>><?= professional_page_escape((string)$business['display_name']) ?></option><?php endforeach; ?></select><button class="button button-outline" type="submit"><?= te('Afficher') ?></button></form>
      <?php if (!$selectedBusiness): ?><section class="professional-message"><h2><?= te('Choisissez une entreprise.') ?></h2><p><?= te('Choisissez l’entreprise ci-dessus pour voir ses prestations.') ?></p></section><?php else: ?>
      <section class="professional-management-section" aria-labelledby="resource-list-title"><div class="professional-section-heading"><div><p class="eyebrow"><?= te('Mon catalogue') ?></p><h2 id="resource-list-title"><?= professional_page_escape((string)$selectedBusiness['display_name']) ?> <?= te('prestations') ?></h2><p><?= te('Modifiez un espace sans changer son lien public.') ?></p></div></div>
        <?php if (!$resources): ?><div class="professional-message"><h3><?= te('Aucune prestation pour l’instant') ?></h3><p><?= te('Ajoutez la première avec le formulaire ci-dessous.') ?></p></div><?php else: ?><div class="professional-resource-grid">
          <?php foreach ($resources as $resource): $isArchived = $resource['status'] === 'archived'; $resourceImage = professional_local_image_path($resource['cover_image_path'] === null ? null : (string)$resource['cover_image_path']); ?>
            <article class="professional-resource-card">
              <?php if ($resourceImage !== null): ?><img class="professional-resource-image" src="<?= professional_page_escape($resourceImage) ?>" alt="" loading="lazy"><?php else: ?><div class="professional-resource-image professional-resource-no-image" aria-hidden="true">SYNKRA</div><?php endif; ?>
              <div class="professional-resource-content"><div class="professional-resource-title"><div><p class="owner-business-category"><?= te($resource['resource_type'] === 'meeting' ? 'Salle de réunion' : 'Espace de coworking') ?></p><h3><?= professional_page_escape((string)$resource['name']) ?></h3></div><span class="owner-operational-status status-<?= professional_page_escape((string)$resource['status']) ?>"><?= te(['active' => 'Active', 'inactive' => 'Désactivée', 'draft' => 'Brouillon', 'archived' => 'Archivée'][$resource['status']] ?? '—') ?></span></div>
                <p class="professional-resource-meta"><?= professional_page_escape((string)$resource['city']) ?> · <?= $resource['capacity'] === null ? t('Nombre de places non précisé') : te('%d places', (int)$resource['capacity']) ?></p>
                <p class="professional-resource-price"><?= professional_page_escape((string)$resource['price']) ?> <?= professional_page_escape((string)$resource['currency']) ?> / <?= te($resource['pricing_unit'] === 'day' ? 'jour' : 'heure') ?></p>
                <p class="professional-resource-slug"><?= te('Lien public') ?>: <code><?= professional_page_escape((string)$resource['slug']) ?></code></p>
                <?php if ($editingResource && (string)$editingResource['public_id'] === (string)$resource['public_id']): ?><details class="professional-inline-form" open><summary><?= te('Modifier') ?></summary><?php else: ?><details class="professional-inline-form"><summary<?= $isArchived ? ' class="disabled-summary"' : '' ?>><?= $isArchived ? t('Prestation archivée') : t('Modifier') ?></summary><?php endif; ?>
                  <?php if (!$isArchived): ?><form method="post" action="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>&resource=<?= rawurlencode((string)$resource['public_id']) ?>" class="professional-form-grid">
                    <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_page_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="management_action" value="update_resource"><input type="hidden" name="resource_public_id" value="<?= professional_page_escape((string)$resource['public_id']) ?>">
                    <div><label for="name-<?= (int)$resource['id'] ?>"><?= te('Nom') ?></label><input id="name-<?= (int)$resource['id'] ?>" name="name" maxlength="150" required value="<?= professional_page_escape((string)$resource['name']) ?>"></div>
                    <div><label for="type-<?= (int)$resource['id'] ?>"><?= te('Type') ?></label><select id="type-<?= (int)$resource['id'] ?>" name="resource_type"><?php foreach ($resourceTypes as $type => $label): ?><option value="<?= professional_page_escape($type) ?>"<?= (string)$resource['resource_type'] === $type ? ' selected' : '' ?>><?= professional_page_escape($label) ?></option><?php endforeach; ?></select></div>
                    <div class="professional-form-wide"><label for="description-<?= (int)$resource['id'] ?>"><?= te('Description') ?></label><textarea id="description-<?= (int)$resource['id'] ?>" name="description" rows="3" maxlength="60000"><?= professional_page_escape((string)($resource['description'] ?? '')) ?></textarea></div>
                    <div><label for="city-<?= (int)$resource['id'] ?>"><?= te('Ville') ?></label><select id="city-<?= (int)$resource['id'] ?>" name="city" required><?= morocco_city_options((string)$resource['city'], true) ?></select></div>
                    <input type="hidden" name="country_code" value="MA">
                    <div><label for="capacity-<?= (int)$resource['id'] ?>"><?= te('Nombre de places (facultatif)') ?></label><input id="capacity-<?= (int)$resource['id'] ?>" name="capacity" type="number" min="1" max="100000000" value="<?= $resource['capacity'] === null ? '' : (int)$resource['capacity'] ?>"></div>
                    <div><label for="unit-<?= (int)$resource['id'] ?>"><?= te('Tarif') ?></label><select id="unit-<?= (int)$resource['id'] ?>" name="pricing_unit"><option value="hour"<?= $resource['pricing_unit'] === 'hour' ? ' selected' : '' ?>><?= te('À l’heure') ?></option><option value="day"<?= $resource['pricing_unit'] === 'day' ? ' selected' : '' ?>><?= te('À la journée') ?></option></select></div>
                    <div><label for="price-<?= (int)$resource['id'] ?>"><?= te('Prix unitaire') ?></label><input id="price-<?= (int)$resource['id'] ?>" name="price" inputmode="decimal" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" required value="<?= professional_page_escape((string)$resource['price']) ?>"></div>
                    <div><label for="currency-<?= (int)$resource['id'] ?>"><?= te('Monnaie') ?></label><input id="currency-<?= (int)$resource['id'] ?>" name="currency" minlength="3" maxlength="3" pattern="[A-Za-z]{3}" required value="<?= professional_page_escape((string)$resource['currency']) ?>"></div>
                    <div><label for="month-<?= (int)$resource['id'] ?>"><?= te('Prix au mois (facultatif)') ?></label><input id="month-<?= (int)$resource['id'] ?>" name="month_price" inputmode="decimal" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" value="<?= professional_page_escape((string)($resource['month_price'] ?? '')) ?>"></div>
                    <?php if (!empty($amenityOptions)): ?><fieldset class="professional-form-wide"><legend><?= te('Équipements') ?></legend><?php foreach ($amenityOptions as $key => $label): ?><label><input type="checkbox" name="amenities[]" value="<?= professional_page_escape((string)$key) ?>"<?= in_array((string)$key, $resource['amenity_keys'] ?? [], true) ? ' checked' : '' ?>> <?= te((string)$label) ?></label> <?php endforeach; ?></fieldset><?php endif; ?>
                    <div class="professional-form-wide"><label for="image-<?= (int)$resource['id'] ?>"><?= te('Photo') ?></label><select id="image-<?= (int)$resource['id'] ?>" name="cover_image_path"><option value=""><?= te('Sans photo') ?></option><?php foreach ($images as $image): ?><option value="<?= professional_page_escape($image) ?>"<?= (string)$resource['cover_image_path'] === $image ? ' selected' : '' ?>><?= professional_page_escape($image) ?></option><?php endforeach; ?></select></div>
                    <div class="professional-form-wide"><label for="panorama-<?= (int)$resource['id'] ?>"><?= te('Photo de visite (360° ou normale)') ?></label><select id="panorama-<?= (int)$resource['id'] ?>" name="panorama_image_path"><option value=""><?= te('Sans visite') ?></option><?php foreach ($panoramas as $panorama): ?><option value="<?= professional_page_escape($panorama) ?>"<?= (string)($resource['panorama_image_path'] ?? '') === $panorama ? ' selected' : '' ?>><?= professional_page_escape($panorama) ?></option><?php endforeach; ?></select></div>
                    <p class="professional-form-note professional-form-wide"><?= te('Photos disponibles :') ?> <code>assets/images</code> <?= te('. Un nouveau prix s’applique seulement aux prochaines demandes.') ?></p>
                    <button class="button button-dark professional-form-wide" type="submit"><?= te('Enregistrer') ?></button>
                  </form><?php else: ?><p class="professional-form-note"><?= te('L’archivage est définitif et garde l’historique des réservations.') ?></p><?php endif; ?></details>
                <?php if (!$isArchived): ?><form class="professional-status-form" method="post" action="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_page_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="management_action" value="change_status"><input type="hidden" name="resource_public_id" value="<?= professional_page_escape((string)$resource['public_id']) ?>">
                  <?php if ($resource['status'] === 'active'): ?><input type="hidden" name="new_status" value="inactive"><label><input type="checkbox" name="confirm_change" value="1" required> <?= te('Je comprends que les clients ne pourront plus réserver cet espace.') ?></label><button class="button button-outline" type="submit"><?= te('Désactiver') ?></button>
                  <?php elseif ($resource['status'] === 'inactive'): ?><button class="button button-outline" name="new_status" value="active" type="submit"><?= te('Activer') ?></button><label><input type="checkbox" name="confirm_change" value="1"> <?= te('Je comprends que l’archivage est définitif.') ?></label><button class="button button-outline professional-archive-button" name="new_status" value="archived" type="submit"><?= te('Archiver') ?></button>
                  <?php else: ?><button class="button button-outline" name="new_status" value="active" type="submit"><?= te('Publier') ?></button><?php endif; ?>
                </form><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="professional-management-section" aria-labelledby="create-resource-title"><div class="professional-section-heading"><div><p class="eyebrow"><?= te('Ajouter au catalogue') ?></p><h2 id="create-resource-title"><?= te('Ajouter une prestation') ?></h2><p><?= te('Le lien public est créé automatiquement.') ?></p></div></div>
        <form method="post" action="business-resources.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>" class="professional-management-form"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business_public_id" value="<?= professional_page_escape($selectedBusinessPublicId) ?>"><input type="hidden" name="management_action" value="create_resource">
          <div class="professional-form-grid"><div><label for="new-name"><?= te('Nom') ?></label><input id="new-name" name="name" maxlength="150" required></div><div><label for="new-type"><?= te('Type') ?></label><select id="new-type" name="resource_type" required><?php foreach ($resourceTypes as $type => $label): ?><option value="<?= professional_page_escape($type) ?>"><?= professional_page_escape($label) ?></option><?php endforeach; ?></select></div>
            <div class="professional-form-wide"><label for="new-description"><?= te('Description') ?></label><textarea id="new-description" name="description" rows="4" maxlength="60000"></textarea></div><div><label for="new-city"><?= te('Ville') ?></label><select id="new-city" name="city" required><?= morocco_city_options((string)($selectedBusiness['city'] ?? ''), true) ?></select></div><input type="hidden" name="country_code" value="MA">
            <div><label for="new-capacity"><?= te('Nombre de places (facultatif)') ?></label><input id="new-capacity" name="capacity" type="number" min="1" max="100000000"></div><div><label for="new-unit"><?= te('Tarif') ?></label><select id="new-unit" name="pricing_unit"><option value="hour"><?= te('À l’heure') ?></option><option value="day"><?= te('À la journée') ?></option></select></div><div><label for="new-price"><?= te('Prix unitaire') ?></label><input id="new-price" name="price" inputmode="decimal" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" placeholder="0.00" required></div><div><label for="new-currency"><?= te('Monnaie') ?></label><input id="new-currency" name="currency" minlength="3" maxlength="3" pattern="[A-Za-z]{3}" value="MAD" required></div>
            <div><label for="new-month"><?= te('Prix au mois (facultatif)') ?></label><input id="new-month" name="month_price" inputmode="decimal" pattern="[0-9]{1,8}(\.[0-9]{1,2})?" placeholder="0.00"></div>
            <?php if (!empty($amenityOptions)): ?><fieldset class="professional-form-wide"><legend><?= te('Équipements') ?></legend><?php foreach ($amenityOptions as $key => $label): ?><label><input type="checkbox" name="amenities[]" value="<?= professional_page_escape((string)$key) ?>"> <?= te((string)$label) ?></label> <?php endforeach; ?></fieldset><?php endif; ?>
            <div class="professional-form-wide"><label for="new-image"><?= te('Photo') ?></label><select id="new-image" name="cover_image_path"><option value=""><?= te('Sans photo') ?></option><?php foreach ($images as $image): ?><option value="<?= professional_page_escape($image) ?>"><?= professional_page_escape($image) ?></option><?php endforeach; ?></select><p class="professional-form-note"><a href="business-photos.php?business=<?= rawurlencode((string)$business['public_id']) ?>#prestations"><?= te('Mettre ma propre photo') ?></a></p></div>
            <div class="professional-form-wide"><label for="new-panorama"><?= te('Photo de visite (360° ou normale)') ?></label><select id="new-panorama" name="panorama_image_path"><option value=""><?= te('Sans visite') ?></option><?php foreach ($panoramas as $panorama): ?><option value="<?= professional_page_escape($panorama) ?>"><?= professional_page_escape($panorama) ?></option><?php endforeach; ?></select><p class="professional-form-note"><?= te('Prenez une photo 360° de la salle, puis placez-la dans') ?> <code>assets/panoramas</code>, <?= te('et choisissez-la ici. Le client peut tourner dans la salle.') ?></p></div><button class="button button-dark professional-form-wide" type="submit"><?= te('Ajouter') ?></button>
          </div>
        </form>
      </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="business-dashboard.php?business=<?= rawurlencode($selectedBusinessPublicId) ?>"><?= te('Retour à l’espace pro') ?> <span>↗</span></a></footer>
</body></html>
