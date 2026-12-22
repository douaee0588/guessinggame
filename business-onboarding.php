<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/pro_page.php';
require_once __DIR__ . '/backend/business_details.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');
$userId = (int)$user['id'];

function business_onboarding_uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-'
        . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
}

function business_onboarding_fetch_draft(PDO $db, int $userId, string $publicId): array
{
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId)) {
        http_response_code(404);
        exit(t('Ce brouillon n’est pas disponible.'));
    }
    $query = $db->prepare('SELECT b.id,b.public_id,b.owner_user_id,b.business_type_id,b.display_name,b.legal_name,
            b.description,b.country_code,b.city,b.address_line_1,b.contact_email,b.contact_phone,b.time_zone,
            b.template_key,b.verification_status,b.operational_status,bt.name AS category,bt.type_key
        FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id
        WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1');
    $query->execute([strtolower($publicId), $userId]);
    $draft = $query->fetch(PDO::FETCH_ASSOC);
    if (!$draft) {
        http_response_code(404);
        exit(t('Ce brouillon n’est pas disponible.'));
    }
    return $draft;
}

try {
    $db = auth_db();
    if (!auth_user_can_access_professional($db, $userId)) auth_redirect('professional-enrollment.php');
    $categoryRows = $db->query("SELECT id,type_key,name FROM business_types WHERE is_active=1 ORDER BY sort_order,name,id")->fetchAll(PDO::FETCH_ASSOC);
    if (!$categoryRows) throw new RuntimeException('No active business categories are configured.');
} catch (Throwable $e) {
    error_log('SYNKRA onboarding initialization failed: ' . $e->getMessage());
    http_response_code(503);
    exit(t('La création d’entreprise est indisponible pour le moment. Réessayez dans un instant.'));
}
$categories = [];
foreach ($categoryRows as $row) $categories[(int)$row['id']] = $row;
$draftPublicIdInput = $_GET['draft'] ?? $_POST['draft'] ?? '';
$draftPublicId = is_string($draftPublicIdInput) ? trim($draftPublicIdInput) : '';
if ($draftPublicId !== '' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $draftPublicId) === 1) {
    $draftPublicId = strtolower($draftPublicId);
}
$draft = $draftPublicId !== '' ? business_onboarding_fetch_draft($db, $userId, $draftPublicId) : null;
$isDraftEditable = $draft !== null && in_array($draft['verification_status'], ['draft', 'rejected'], true) && $draft['operational_status'] === 'inactive';
if ($draft !== null && !$isDraftEditable) {
    http_response_code(409);
    exit(t('Ce dossier est en cours d’examen ou déjà décidé : il ne peut plus être modifié.'));
}
if ($draft !== null && $draft['template_key'] !== 'reservation') {
    http_response_code(409);
    exit(t('Ce brouillon n’est pas disponible.'));
}
$stepInput = $_GET['step'] ?? $_POST['step'] ?? 'template';
$step = is_string($stepInput) && in_array($stepInput, ['template', 'details'], true) ? $stepInput : 'template';
if ($draft === null && $step !== 'template') $step = 'template';
$errors = [];
$notice = '';

$tokens = $_SESSION['business_create_tokens'] ?? [];
if (!is_array($tokens)) $tokens = [];
foreach ($tokens as $key => $entry) {
    if (!is_array($entry) || (int)($entry['created_at'] ?? 0) < time() - 3600) unset($tokens[$key]);
}
$createRequestKey = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $draft === null) {
    $createRequestKey = business_onboarding_uuid_v4();
    $tokens[$createRequestKey] = ['created_at' => time(), 'public_id' => null];
    if (count($tokens) > 12) $tokens = array_slice($tokens, -12, null, true);
    $_SESSION['business_create_tokens'] = $tokens;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $candidateKey = $_POST['creation_request_key'] ?? '';
    if (is_string($candidateKey) && isset($tokens[$candidateKey])
        && (int)($tokens[$candidateKey]['created_at'] ?? 0) >= time() - 3600) $createRequestKey = $candidateKey;
}

$formValues = [
    'display_name' => (string)($draft['display_name'] ?? ''),
    'legal_name' => (string)($draft['legal_name'] ?? ''),
    'description' => (string)($draft['description'] ?? ''),
    'business_type_id' => (string)($draft['business_type_id'] ?? ''),
    'city' => (string)($draft['city'] ?? ''),
    'address_line_1' => (string)($draft['address_line_1'] ?? ''),
    'contact_email' => (string)($draft['contact_email'] ?? ''),
    'contact_phone' => (string)($draft['contact_phone'] ?? ''),
];
if ($formValues['display_name'] === BUSINESS_DRAFT_NAME) $formValues['display_name'] = '';
if ($formValues['legal_name'] === BUSINESS_DRAFT_NAME) $formValues['legal_name'] = '';
$typeInput = $_GET['type'] ?? '';
if ($draft !== null && is_string($typeInput) && isset($categories[(int)$typeInput])) $formValues['business_type_id'] = (string)(int)$typeInput;
$fieldErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
    } elseif (!is_string($_POST['onboarding_action'] ?? null)) {
        $errors[] = t('Cette action n’est pas disponible.');
    } elseif ($_POST['onboarding_action'] === 'create_draft') {
        $categoryId = (int)(is_string($_POST['business_type_id'] ?? null) ? $_POST['business_type_id'] : 0);
        if (!isset($categories[$categoryId])) $errors[] = t('Choisissez votre métier dans la liste.');
        if ($createRequestKey === '') $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
        if (!$errors) {
            try {
                $existing = $db->prepare('SELECT public_id FROM businesses WHERE creation_request_key=? AND owner_user_id=? LIMIT 1');
                $existing->execute([$createRequestKey, $userId]);
                $existingId = $existing->fetchColumn();
                if ($existingId) auth_redirect('business-onboarding.php?draft=' . rawurlencode((string)$existingId) . '&step=details');

                if (!auth_rate_allowed('business-draft-create-ip', auth_client_ip(), 10, 60)
                    || !auth_rate_allowed('business-draft-create-user', (string)$userId, 8, 60)) {
                    $errors[] = t('Trop de brouillons créés. Attendez un peu avant de réessayer.');
                } else {
                    $db->beginTransaction();
                    $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                        AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                    $eligible->execute([$userId]);
                    if (!$eligible->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
                        throw new DomainException(t('Un compte professionnel actif et vérifié est nécessaire.'));
                    }
                    $category = $categories[$categoryId] ?? null;
                    if (!$category || (int)$category['id'] < 1) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                    $activeCategory = $db->prepare("SELECT id FROM business_types WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE");
                    $activeCategory->execute([$categoryId]);
                    if (!$activeCategory->fetchColumn()) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                    $publicId = business_onboarding_uuid_v4();
                    $insert = $db->prepare("INSERT INTO businesses
                        (public_id,business_type_id,owner_user_id,legal_name,display_name,country_code,time_zone,
                         verification_status,operational_status,template_key,creation_request_key)
                        VALUES (?,?,?,?,?,'MA','Africa/Casablanca','draft','inactive','reservation',?)");
                    $insert->execute([$publicId, $categoryId, $userId, 'New business draft', 'New business draft', $createRequestKey]);
                    $db->commit();
                    $tokens[$createRequestKey]['public_id'] = $publicId;
                    $_SESSION['business_create_tokens'] = $tokens;
                    auth_redirect('business-onboarding.php?draft=' . rawurlencode($publicId) . '&step=details');
                }
            } catch (PDOException $e) {
                if ($db->inTransaction()) $db->rollBack();
                if ($e->getCode() === '23000') {
                    $existing = $db->prepare('SELECT public_id FROM businesses WHERE creation_request_key=? AND owner_user_id=? LIMIT 1');
                    $existing->execute([$createRequestKey, $userId]);
                    $existingId = $existing->fetchColumn();
                    if ($existingId) auth_redirect('business-onboarding.php?draft=' . rawurlencode((string)$existingId) . '&step=details');
                }
                error_log('SYNKRA business draft creation database operation failed.');
                $errors[] = t('Le brouillon n’a pas pu être créé. Réessayez.');
            } catch (DomainException $e) {
                if ($db->inTransaction()) $db->rollBack();
                $errors[] = $e->getMessage();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA business draft creation failed: ' . $e->getMessage());
                $errors[] = t('Le brouillon n’a pas pu être créé. Réessayez.');
            }
        }
        $step = 'template';
    } elseif ($_POST['onboarding_action'] === 'save_details') {
        $step = 'details';
        if (!$draft || !$isDraftEditable) {
            http_response_code(404);
            exit(t('Ce brouillon n’est pas disponible.'));
        }
        foreach (['display_name', 'legal_name', 'description', 'city', 'address_line_1', 'contact_email', 'contact_phone', 'business_type_id'] as $key) {
            $value = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
            $formValues[$key] = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
        }
        $fieldErrors = business_details_errors($formValues);
        $categoryId = (int)$formValues['business_type_id'];
        if (!isset($categories[$categoryId])) $fieldErrors['business_type_id'] = t('Choisissez votre métier dans la liste.');
        if ($fieldErrors) $errors[] = t('Il reste des champs à remplir ou à corriger. Ils sont signalés en rouge.');
        if (!$errors) {
            try {
                $db->beginTransaction();
                $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                    AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                $eligible->execute([$userId]);
                if (!$eligible->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
                    throw new DomainException(t('Un compte professionnel actif et vérifié est nécessaire.'));
                }
                $lock = $db->prepare("SELECT id FROM businesses WHERE public_id=? AND owner_user_id=?
                    AND verification_status IN ('draft','rejected') AND operational_status='inactive' AND template_key='reservation' LIMIT 1 FOR UPDATE");
                $lock->execute([$draftPublicId, $userId]);
                $businessId = $lock->fetchColumn();
                if (!$businessId) throw new DomainException(t('Ce dossier est en cours d’examen ou déjà décidé : il ne peut plus être modifié.'));
                $activeCategory = $db->prepare("SELECT id FROM business_types WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE");
                $activeCategory->execute([(int)$categoryId]);
                if (!$activeCategory->fetchColumn()) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                $update = $db->prepare("UPDATE businesses SET business_type_id=?,display_name=?,legal_name=?,description=?,country_code=?,city=?,
                    address_line_1=?,contact_email=?,contact_phone=?,time_zone=?,updated_at=UTC_TIMESTAMP()
                    WHERE id=? AND public_id=? AND owner_user_id=? AND verification_status IN ('draft','rejected') AND operational_status='inactive'");
                $update->execute([
                    $categoryId, $formValues['display_name'], $formValues['legal_name'], $formValues['description'], 'MA', $formValues['city'],
                    $formValues['address_line_1'], strtolower($formValues['contact_email']), $formValues['contact_phone'], 'Africa/Casablanca',
                    (int)$businessId, $draftPublicId, $userId,
                ]);
                $db->commit();
                auth_redirect('business-verification.php?business=' . rawurlencode($draftPublicId) . '#documents');
            } catch (DomainException $e) {
                if ($db->inTransaction()) $db->rollBack();
                $errors[] = $e->getMessage();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA business draft save failed: ' . $e->getMessage());
                $errors[] = t('Vos informations n’ont pas pu être enregistrées. Réessayez.');
            }
        }
    } else {
        $errors[] = t('Cette action n’est pas disponible.');
    }
}

/** Photo et phrase de chaque métier : tous les services du site sont ouverts aux professionnels. */
$tradeCards = [
    'coworking' => ['assets/images/salle-reunion-lumineuse.jpg', 'Bureaux, salles de réunion et postes à l’heure ou à la journée.'],
    'car_rental' => ['assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'Voitures, motos et quads, avec tarifs, caution et contrat.'],
    'moroccan_kitchen' => ['assets/food/photos/couscous-7.webp', 'Tajines, couscous et pastillas, en livraison ou à emporter.'],
    'private_chef' => ['assets/chef/photos/service.webp', 'Des menus par invité, cuisinés chez le client.'],
    'wedding_caterer' => ['assets/food/photos/nour-buffet-jardin.webp', 'Buffets et réceptions pour mariages, fiançailles et aqiqa.'],
    'pastry_orders' => ['assets/food/photos/chebakia.webp', 'Gâteaux marocains et plateaux sur commande.'],
    'cooking_class' => ['assets/experiences/photos/cuisine-preparation.webp', 'Des séances de cuisine à places limitées.'],
    'hammam_spa' => ['assets/spa/photos/hammam.webp', 'Hammam, gommage et massages sur rendez-vous.'],
    'outfit_rental' => ['assets/outfits/photos/temara-caftan-blanc.webp', 'Caftans, takchitas et tenues avec essayage et caution.'],
    'desert_tours' => ['assets/experiences/photos/desert-camp-feu.webp', 'Désert, Atlas et médinas, avec programme et guide.'],
    'bike_scooter' => ['assets/bikes/photos/velos-plage.webp', 'Vélos et scooters à la journée, avec livraison.'],
    'photo_studio' => ['assets/studio/photos/plateau-blanc.webp', 'Portraits, familles et enregistrements sur rendez-vous.'],
    'driver_service' => ['assets/driver/photos/berline-van.webp', 'Transferts aéroport et trajets à prix fixe.'],
];
$selectedRegion = morocco_region_of($formValues['city']) ?? '';
$postedRegion = is_string($_POST['region'] ?? null) ? $_POST['region'] : '';
if ($selectedRegion === '' && isset(MOROCCO_REGIONS[$postedRegion])) $selectedRegion = $postedRegion;
$draftLabel = $draft && $draft['display_name'] !== BUSINESS_DRAFT_NAME ? (string)$draft['display_name'] : t('Entreprise sans nom');
$fieldError = static fn(string $key): string => isset($fieldErrors[$key]) ? '<p class="field-error" id="error-' . $key . '">' . auth_h($fieldErrors[$key]) . '</p>' : '';
$aria = static fn(string $key): string => isset($fieldErrors[$key]) ? ' aria-invalid="true" aria-describedby="error-' . $key . '"' : '';
$csrf = auth_csrf_token();
pro_page_start($step === 'template' ? 'Choisissez votre métier' : 'Informations de l’entreprise', 'onboarding-page', ['css/loading.css?v=chaouen4'], ['js/business-onboarding.js?v=pro2', 'js/loading.js?v=2']);
?>
<main class="onboarding-main">
  <div class="onboarding-top"><a class="back-link" href="professional-workspace.php"><?= pro_arrow(true) ?> <?= te('Espace pro') ?></a><?php if ($draft): ?><span class="saved-indicator"><i></i> <?= te('Brouillon privé') ?> · <?= auth_h($draftLabel) ?></span><?php endif; ?></div>
  <?php pro_creation_steps($step === 'template' ? 'studio' : 'details', $draftPublicId, $draft ? ['studio'] : []); ?>
  <?php if ($errors): ?><div class="feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if ($step === 'template'): ?>
    <div class="onboarding-intro"><h1 id="onboarding-title"><?= te('Quel est votre métier ?') ?></h1><p><?= te('Tous les services de SYNKRA sont ouverts aux professionnels. Choisissez le vôtre : les outils s’adaptent.') ?></p></div>
    <div class="trade-grid">
      <?php foreach ($categories as $id => $category): [$photo, $text] = $tradeCards[$category['type_key']] ?? ['assets/images/hero-morocco.jpg', '']; $selected = $draft && (int)$draft['business_type_id'] === $id; ob_start(); ?>
        <img src="<?= auth_h($photo) ?>" alt="" width="480" height="300" loading="lazy"><span class="trade-body"><strong><?= te((string)$category['name']) ?></strong><span><?= $text !== '' ? te($text) : '' ?></span><b><?= te($selected ? 'Votre métier actuel' : 'Choisir') ?> <?= pro_arrow() ?></b></span>
      <?php $inner = ob_get_clean(); if ($draft): ?>
        <a class="trade-card <?= $selected ? 'is-selected' : '' ?>" href="business-onboarding.php?draft=<?= rawurlencode($draftPublicId) ?>&amp;step=details&amp;type=<?= $id ?>"><?= $inner ?></a>
      <?php else: ?>
        <form method="post" data-loading-form data-loading-message="<?= te('Préparation de votre espace') ?>" action="business-onboarding.php"><input type="hidden" name="csrf" value="<?= auth_h($csrf) ?>"><input type="hidden" name="onboarding_action" value="create_draft"><input type="hidden" name="business_type_id" value="<?= $id ?>"><input type="hidden" name="creation_request_key" value="<?= auth_h($createRequestKey) ?>"><button class="trade-card" type="submit"><?= $inner ?></button></form>
      <?php endif; endforeach; ?>
    </div>
  <?php else: ?>
    <div class="onboarding-intro"><h1 id="onboarding-title"><?= te('Présentez votre entreprise.') ?></h1><p><?= te('Tous les champs sont obligatoires : la page suivante s’ouvre quand tout est rempli. Rien n’est publié pour l’instant.') ?></p></div>
    <form class="business-details-form" method="post" data-loading-form data-loading-message="<?= te('Enregistrement') ?>" action="business-onboarding.php?draft=<?= rawurlencode($draftPublicId) ?>&amp;step=details">
      <input type="hidden" name="csrf" value="<?= auth_h($csrf) ?>"><input type="hidden" name="onboarding_action" value="save_details"><input type="hidden" name="draft" value="<?= auth_h($draftPublicId) ?>">
      <fieldset class="form-part"><legend><?= te('Votre activité') ?></legend><div class="form-grid">
        <div class="field-block"><label for="display-name"><?= te('Nom affiché aux clients') ?></label><input id="display-name" name="display_name" required minlength="3" maxlength="150" autocomplete="organization" value="<?= auth_h($formValues['display_name']) ?>"<?= $aria('display_name') ?>><small><?= te('Le nom que les clients verront sur votre page.') ?></small><?= $fieldError('display_name') ?></div>
        <div class="field-block"><label for="legal-name"><?= te('Nom légal') ?></label><input id="legal-name" name="legal_name" required minlength="3" maxlength="190" value="<?= auth_h($formValues['legal_name']) ?>"<?= $aria('legal_name') ?>><small><?= te('Le nom écrit sur vos papiers officiels : raison sociale, ou votre nom si vous êtes auto-entrepreneur.') ?></small><?= $fieldError('legal_name') ?></div>
        <div class="field-block field-wide"><label for="business-type"><?= te('Métier') ?></label><select id="business-type" name="business_type_id" required<?= $aria('business_type_id') ?>><option value=""><?= te('Choisissez votre métier') ?></option><?php foreach ($categories as $id => $category): ?><option value="<?= $id ?>"<?= (int)$formValues['business_type_id'] === $id ? ' selected' : '' ?>><?= te((string)$category['name']) ?></option><?php endforeach; ?></select><?= $fieldError('business_type_id') ?></div>
        <div class="field-block field-wide"><label for="description"><?= te('Présentation de votre activité') ?></label><textarea id="description" name="description" rows="4" required minlength="20" maxlength="5000" placeholder="<?= te('Exemple : nous louons des voitures récentes à Fès, avec livraison à l’aéroport et assistance 7 jours sur 7.') ?>"<?= $aria('description') ?>><?= auth_h($formValues['description']) ?></textarea><small><?= te('En quelques phrases : ce que vous proposez, pour qui, et ce qui vous distingue. Les clients la liront.') ?></small><?= $fieldError('description') ?></div>
      </div></fieldset>
      <fieldset class="form-part"><legend><?= te('Où vous trouver') ?></legend><div class="form-grid">
        <div class="field-block"><label for="region"><?= te('Région') ?></label><select id="region" name="region" required><option value=""><?= te('Choisissez une région') ?></option><?php foreach (array_keys(MOROCCO_REGIONS) as $region): ?><option value="<?= auth_h($region) ?>"<?= $region === $selectedRegion ? ' selected' : '' ?>><?= te($region) ?></option><?php endforeach; ?></select><small><?= te('Pays : Maroc') ?></small></div>
        <div class="field-block"><label for="city"><?= te('Ville') ?></label><select id="city" name="city" required<?= $aria('city') ?>><?= morocco_city_options($formValues['city']) ?></select><small data-city-help data-pick="<?= te('Choisissez d’abord la région : ses villes s’affichent ici.') ?>"></small><?= $fieldError('city') ?></div>
        <div class="field-block field-wide"><label for="address"><?= te('Adresse') ?></label><input id="address" name="address_line_1" required minlength="5" maxlength="190" autocomplete="street-address" value="<?= auth_h($formValues['address_line_1']) ?>" placeholder="<?= te('Numéro, rue, quartier') ?>"<?= $aria('address_line_1') ?>><?= $fieldError('address_line_1') ?></div>
      </div></fieldset>
      <fieldset class="form-part"><legend><?= te('Vos contacts') ?></legend><div class="form-grid">
        <div class="field-block"><label for="contact-email"><?= te('E-mail professionnel') ?></label><input id="contact-email" name="contact_email" type="email" dir="ltr" required maxlength="190" autocomplete="email" value="<?= auth_h($formValues['contact_email']) ?>" placeholder="contact@exemple.ma"<?= $aria('contact_email') ?>><?= $fieldError('contact_email') ?></div>
        <div class="field-block"><label for="contact-phone"><?= te('Téléphone professionnel') ?></label><input id="contact-phone" name="contact_phone" type="tel" dir="ltr" required maxlength="30" autocomplete="tel" pattern="(\+212|00212|0)[0-9 .\-]{9,16}" title="<?= te('Écrivez un numéro marocain, par exemple 06 12 34 56 78.') ?>" value="<?= auth_h($formValues['contact_phone']) ?>" placeholder="06 12 34 56 78"<?= $aria('contact_phone') ?>><?= $fieldError('contact_phone') ?></div>
      </div></fieldset>
      <div class="wizard-actions"><a class="secondary-action" href="business-onboarding.php?draft=<?= rawurlencode($draftPublicId) ?>&amp;step=template"><?= pro_arrow(true) ?> <?= te('Changer de métier') ?></a><button class="primary" type="submit"><?= te('Enregistrer et continuer vers les documents') ?> <?= pro_arrow() ?></button></div>
    </form>
  <?php endif; ?>
</main>
<?php pro_page_end();
