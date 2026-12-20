<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/config/auth.php';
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

function business_onboarding_text($value, string $label, int $max, bool $required, array &$errors): string
{
    if (!is_string($value)) {
        $errors[] = 'Enter a valid ' . $label . '.';
        return '';
    }
    $value = trim($value);
    $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    if (($required && $value === '') || $length > $max || str_contains($value, "\0")) {
        $errors[] = $required ? 'Enter a valid ' . $label . '.' : 'The ' . $label . ' is too long or invalid.';
        return '';
    }
    return $value;
}

/** Studio (reservation, food, commerce) qui regroupe un métier. Le site reste au modèle « reservation » pour tous. */
function business_onboarding_studio_for(string $typeKey): string
{
    if (in_array($typeKey, ['moroccan_kitchen', 'wedding_caterer', 'pastry_orders'], true)) return 'food';
    if (in_array($typeKey, ['car_rental', 'outfit_rental', 'bike_scooter'], true)) return 'commerce';
    return 'reservation';
}

function business_onboarding_fetch_draft(PDO $db, int $userId, string $publicId): array
{
    if (!preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId)) {
        http_response_code(404);
        exit('This business draft is not available.');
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
        exit('This business draft is not available.');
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
    exit('Business onboarding is temporarily unavailable. Please try again shortly.');
}
$categories = [];
$studioDefaults = [];
foreach ($categoryRows as $row) {
    $row['studio'] = business_onboarding_studio_for((string)$row['type_key']);
    $categories[(int)$row['id']] = $row;
    if ($row['type_key'] === 'coworking' || !isset($studioDefaults[$row['studio']])) $studioDefaults[$row['studio']] = (int)$row['id'];
}
$defaultCategoryId = (int)($studioDefaults['reservation'] ?? array_key_first($categories));
$draftPublicIdInput = $_GET['draft'] ?? $_POST['draft'] ?? '';
$draftPublicId = is_string($draftPublicIdInput) ? trim($draftPublicIdInput) : '';
if ($draftPublicId !== '' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $draftPublicId) === 1) {
    $draftPublicId = strtolower($draftPublicId);
}
$draft = $draftPublicId !== '' ? business_onboarding_fetch_draft($db, $userId, $draftPublicId) : null;
$isDraftEditable = $draft !== null && in_array($draft['verification_status'], ['draft', 'rejected'], true) && $draft['operational_status'] === 'inactive';
if ($draft !== null && !$isDraftEditable) {
    http_response_code(409);
    exit('This business is no longer an editable draft.');
}
if ($draft !== null && $draft['template_key'] !== 'reservation') {
    http_response_code(409);
    exit('The selected studio is not currently available.');
}
$studioInput = $_GET['studio'] ?? $_POST['studio'] ?? '';
$draftStudio = $draft !== null ? business_onboarding_studio_for((string)$draft['type_key']) : null;
if ($draft !== null && is_string($studioInput) && isset($studioDefaults[$studioInput])) $draftStudio = $studioInput;
$studioCategories = array_values(array_filter($categories, static fn(array $c): bool => $draftStudio === null || $c['studio'] === $draftStudio));
$stepInput = $_GET['step'] ?? $_POST['step'] ?? 'template';
$step = is_string($stepInput) && in_array($stepInput, ['template', 'details', 'review'], true) ? $stepInput : 'template';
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
    'business_type_id' => (string)($draft !== null && $draftStudio !== business_onboarding_studio_for((string)$draft['type_key'])
        ? $studioDefaults[$draftStudio] : ($draft['business_type_id'] ?? $defaultCategoryId)),
    'country_code' => (string)($draft['country_code'] ?? 'MA'),
    'city' => (string)($draft['city'] ?? ''),
    'address_line_1' => (string)($draft['address_line_1'] ?? ''),
    'contact_email' => (string)($draft['contact_email'] ?? ''),
    'contact_phone' => (string)($draft['contact_phone'] ?? ''),
    'time_zone' => (string)($draft['time_zone'] ?? 'Africa/Casablanca'),
];
if ($formValues['display_name'] === 'New business draft') $formValues['display_name'] = '';
if ($formValues['legal_name'] === 'New business draft') $formValues['legal_name'] = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf()) {
        $errors[] = 'Your security token expired. Reload this page and try again.';
    } elseif (!is_string($_POST['onboarding_action'] ?? null)) {
        $errors[] = 'That onboarding action is not available.';
    } elseif ($_POST['onboarding_action'] === 'create_draft') {
        $templateKey = is_string($_POST['template_key'] ?? null) ? (string)$_POST['template_key'] : '';
        if (!isset($studioDefaults[$templateKey])) $errors[] = 'That studio is not available for new businesses yet.';
        else $defaultCategoryId = $studioDefaults[$templateKey];
        if ($createRequestKey === '') $errors[] = 'This create request expired. Reload and try again.';
        if (!$errors) {
            try {
                $existing = $db->prepare('SELECT public_id FROM businesses WHERE creation_request_key=? AND owner_user_id=? LIMIT 1');
                $existing->execute([$createRequestKey, $userId]);
                $existingId = $existing->fetchColumn();
                if ($existingId) auth_redirect('business-onboarding.php?draft=' . rawurlencode((string)$existingId) . '&step=details');

                if (!auth_rate_allowed('business-draft-create-ip', auth_client_ip(), 10, 60)
                    || !auth_rate_allowed('business-draft-create-user', (string)$userId, 8, 60)) {
                    $errors[] = 'Too many business drafts were started. Wait before trying again.';
                } else {
                    $db->beginTransaction();
                    $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                        AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                    $eligible->execute([$userId]);
                    if (!$eligible->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
                        throw new DomainException('An active, verified professional account is required to create a business draft.');
                    }
                    $category = $categories[$defaultCategoryId] ?? null;
                    if (!$category || (int)$category['id'] < 1) throw new DomainException('Choose an active business category.');
                    $activeCategory = $db->prepare("SELECT id FROM business_types WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE");
                    $activeCategory->execute([$defaultCategoryId]);
                    if (!$activeCategory->fetchColumn()) throw new DomainException('That business category is no longer available.');
                    $publicId = business_onboarding_uuid_v4();
                    $insert = $db->prepare("INSERT INTO businesses
                        (public_id,business_type_id,owner_user_id,legal_name,display_name,country_code,time_zone,
                         verification_status,operational_status,template_key,creation_request_key)
                        VALUES (?,?,?,?,?,'MA','Africa/Casablanca','draft','inactive','reservation',?)");
                    $insert->execute([$publicId, $defaultCategoryId, $userId, 'New business draft', 'New business draft', $createRequestKey]);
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
                $errors[] = 'The business draft could not be created. Refresh and try again.';
            } catch (DomainException $e) {
                if ($db->inTransaction()) $db->rollBack();
                $errors[] = $e->getMessage();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA business draft creation failed: ' . $e->getMessage());
                $errors[] = 'The business draft could not be created. Please try again later.';
            }
        }
        $step = 'template';
    } elseif ($_POST['onboarding_action'] === 'save_details') {
        $step = 'details';
        if (!$draft || !$isDraftEditable) {
            http_response_code(404);
            exit('This business draft is not available.');
        }
        $formValues['display_name'] = business_onboarding_text($_POST['display_name'] ?? null, 'business name', 150, true, $errors);
        $formValues['legal_name'] = business_onboarding_text($_POST['legal_name'] ?? '', 'legal name', 190, false, $errors);
        $formValues['description'] = business_onboarding_text($_POST['description'] ?? '', 'description', 5000, false, $errors);
        $formValues['city'] = business_onboarding_text($_POST['city'] ?? null, 'city', 100, true, $errors);
        $formValues['address_line_1'] = business_onboarding_text($_POST['address_line_1'] ?? '', 'address', 190, false, $errors);
        $formValues['contact_email'] = business_onboarding_text($_POST['contact_email'] ?? '', 'contact email', 190, false, $errors);
        $formValues['contact_phone'] = business_onboarding_text($_POST['contact_phone'] ?? '', 'telephone number', 30, false, $errors);
        $formValues['country_code'] = is_string($_POST['country_code'] ?? null) ? strtoupper(trim((string)$_POST['country_code'])) : '';
        $formValues['time_zone'] = business_onboarding_text($_POST['time_zone'] ?? null, 'time zone', 64, true, $errors);
        $categoryId = filter_var($_POST['business_type_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$categoryId || !isset($categories[(int)$categoryId])) $errors[] = 'Choose an active business category.';
        if (preg_match('/\A[A-Z]{2}\z/D', $formValues['country_code']) !== 1) $errors[] = 'Enter a valid two-letter country code, for example MA.';
        if ($formValues['contact_email'] !== '' && !filter_var($formValues['contact_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid contact email address.';
        if ($formValues['contact_phone'] !== '' && preg_match('/\A[+0-9().\-\s]{1,30}\z/uD', $formValues['contact_phone']) !== 1) $errors[] = 'Enter a valid telephone number.';
        if ($formValues['time_zone'] !== '' && !in_array($formValues['time_zone'], DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            && $formValues['time_zone'] !== 'UTC') $errors[] = 'Choose a valid time zone such as Africa/Casablanca.';
        if (!$errors) {
            $legalName = $formValues['legal_name'] !== '' ? $formValues['legal_name'] : $formValues['display_name'];
            try {
                $db->beginTransaction();
                $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                    AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                $eligible->execute([$userId]);
                if (!$eligible->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
                    throw new DomainException('Professional access is no longer available. Sign in again and retry.');
                }
                $lock = $db->prepare("SELECT id FROM businesses WHERE public_id=? AND owner_user_id=?
                    AND verification_status IN ('draft','rejected') AND operational_status='inactive' AND template_key='reservation' LIMIT 1 FOR UPDATE");
                $lock->execute([$draftPublicId, $userId]);
                $businessId = $lock->fetchColumn();
                if (!$businessId) throw new DomainException('This business draft is no longer editable.');
                $activeCategory = $db->prepare("SELECT id FROM business_types WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE");
                $activeCategory->execute([(int)$categoryId]);
                if (!$activeCategory->fetchColumn()) throw new DomainException('That business category is no longer available.');
                $update = $db->prepare("UPDATE businesses SET business_type_id=?,display_name=?,legal_name=?,description=?,country_code=?,city=?,
                    address_line_1=?,contact_email=?,contact_phone=?,time_zone=?,updated_at=UTC_TIMESTAMP()
                    WHERE id=? AND public_id=? AND owner_user_id=? AND verification_status IN ('draft','rejected') AND operational_status='inactive'");
                $update->execute([
                    (int)$categoryId, $formValues['display_name'], $legalName,
                    $formValues['description'] !== '' ? $formValues['description'] : null,
                    $formValues['country_code'], $formValues['city'],
                    $formValues['address_line_1'] !== '' ? $formValues['address_line_1'] : null,
                    $formValues['contact_email'] !== '' ? strtolower($formValues['contact_email']) : null,
                    $formValues['contact_phone'] !== '' ? $formValues['contact_phone'] : null,
                    $formValues['time_zone'], (int)$businessId, $draftPublicId, $userId,
                ]);
                $db->commit();
                auth_redirect('business-onboarding.php?draft=' . rawurlencode($draftPublicId) . '&step=review');
            } catch (DomainException $e) {
                if ($db->inTransaction()) $db->rollBack();
                $errors[] = $e->getMessage();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                error_log('SYNKRA business draft save failed: ' . $e->getMessage());
                $errors[] = 'Your changes could not be saved. Please try again.';
            }
        }
    } else {
        $errors[] = 'That onboarding action is not available.';
    }
}

if ($draft !== null && $step === 'review' && $draft['display_name'] === 'New business draft') $step = 'details';
if ($draft !== null && $step === 'review') $draft = business_onboarding_fetch_draft($db, $userId, $draftPublicId);
$currentStepNumber = $step === 'template' ? 1 : ($step === 'details' ? 2 : 3);
$draftLabel = $draft && $draft['display_name'] !== 'New business draft' ? (string)$draft['display_name'] : 'Untitled business';
$templatePreviews = [
    'reservation' => ['Reservation Studio', 'Available', 'Rooms, hammam and spa, photo studio, private driver, private chef, cooking classes and excursions: customers book a time slot.', 'assets/platform/templates/reservation-preview.webp'],
    'commerce' => ['Commerce Studio', 'Available', 'Car, caftan and bike rental: a catalogue with photos, availability by date, deposit and contract.', 'assets/platform/templates/commerce-preview.webp'],
    'food' => ['Food Studio', 'Available', 'Moroccan cuisine, caterers and pastry shops: a menu with photos, prices and dish composition, delivery or pick-up.', 'assets/platform/templates/food-preview.webp'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#163a5e">
  <title><?= $step === 'template' ? 'Choose a studio' : ($step === 'details' ? 'Business information' : 'Review business draft') ?> | SYNKRA</title>
  <link rel="icon" href="assets/platform/brand/logo-3d-128.png"><link rel="stylesheet" href="css/professional-workspace.css?v=chaouen4">
  <script src="assets/platform/vendor/gsap.min.js" defer></script><script src="js/business-onboarding.js?v=522" defer></script>
  <link rel="stylesheet" href="css/loading.css?v=chaouen4">
</head>
<body class="professional-page onboarding-page" data-step="<?= auth_h($step) ?>">
<header class="professional-header"><a class="professional-brand" href="platform.php" aria-label="SYNKRA home"><img src="assets/platform/brand/logo-3d-128.png" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a><div class="professional-header-actions"><a href="professional-workspace.php">Workspace</a><form method="post" data-loading-form action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="logout-link" type="submit">Sign out</button></form></div></header>
  <main class="onboarding-main">
    <div class="onboarding-top"><a class="back-link" href="professional-workspace.php">← Workspace</a><?php if ($draft): ?><span class="saved-indicator"><i></i> Private draft · <?= auth_h($draftLabel) ?></span><?php endif; ?></div>
    <nav class="onboarding-progress" aria-label="Business setup progress"><ol><?php $steps=[['template','Choose a studio'],['details','Business details'],['review','Review & save']];foreach($steps as $i=>[$key,$label]):$number=$i+1;$active=$currentStepNumber===$number;$complete=$currentStepNumber>$number; ?><li class="<?= $active?'is-active':'' ?> <?= $complete?'is-complete':'' ?>" <?= $active?'aria-current="step"':'' ?>><span><?= $complete?'✓':$number ?></span><b><?= auth_h($label) ?></b></li><?php endforeach; ?></ol></nav>
    <section class="onboarding-panel" aria-labelledby="onboarding-title">
      <?php if ($errors): ?><div class="feedback error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <?php if ($step === 'template'): ?>
        <div class="onboarding-intro"><p class="eyebrow">STEP 01 · YOUR STARTING POINT</p><h1 id="onboarding-title">Choose a studio.</h1><p>Each studio shapes the tools available to your business. All three studios are ready to use: pick the one that fits your trade.</p></div>
        <div class="template-grid" role="group" aria-label="Business templates">
          <?php foreach ($templatePreviews as $key=>$template): $available=isset($studioDefaults[$key]); $selected=$draft && $draftStudio===$key; ?>
            <article class="template-card <?= $available?'is-available':'is-unavailable' ?> <?= $selected?'is-selected':'' ?>" data-template-card="<?= auth_h($key) ?>">
              <div class="template-preview"><img src="<?= auth_h($template[3]) ?>" alt="<?= auth_h($template[0]) ?> preview" width="1672" height="941" fetchpriority="<?= $key==='reservation'?'high':'auto' ?>"><span class="template-status"><?= auth_h($template[1]) ?></span></div>
              <div class="template-copy"><div><h2><?= auth_h($template[0]) ?></h2><p><?= auth_h($template[2]) ?></p></div>
                <?php if ($available && !$draft): ?><form method="post" data-loading-form data-loading-message="Building your business workspace…" action="business-onboarding.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="onboarding_action" value="create_draft"><input type="hidden" name="template_key" value="<?= auth_h($key) ?>"><input type="hidden" name="creation_request_key" value="<?= auth_h($createRequestKey) ?>"><button class="template-button" type="submit">Use this studio <span>→</span></button></form>
                <?php elseif ($available && $draft): ?><a class="template-button" href="business-onboarding.php?draft=<?= rawurlencode($draftPublicId) ?>&amp;step=details&amp;studio=<?= auth_h($key) ?>"><?= $selected ? 'Continue with this studio' : 'Switch to this studio' ?> <span>→</span></a>
                <?php else: ?><button class="template-button is-disabled" type="button" disabled aria-disabled="true">Coming soon</button><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <a class="wizard-back" href="professional-workspace.php">Cancel and return to workspace</a>
      <?php elseif ($step === 'details' && $draft): ?>
        <div class="onboarding-intro"><p class="eyebrow">STEP 02 · BUSINESS DETAILS</p><h1 id="onboarding-title">Tell us about it.</h1><p>Your information is saved to a private draft. It is not published or visible in the public catalogue.</p></div>
        <form class="business-details-form" method="post" data-loading-form data-loading-message="Saving your business details…" action="business-onboarding.php?draft=<?= rawurlencode($draftPublicId) ?>&amp;step=details">
          <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="onboarding_action" value="save_details"><input type="hidden" name="draft" value="<?= auth_h($draftPublicId) ?>"><input type="hidden" name="studio" value="<?= auth_h((string)$draftStudio) ?>">
          <div class="form-grid">
            <div class="field-block"><label for="display-name">Business display name <span>Required</span></label><input id="display-name" name="display_name" type="text" required maxlength="150" autocomplete="organization" value="<?= auth_h($formValues['display_name']) ?>" placeholder="How customers will see your business"></div>
            <div class="field-block"><label for="legal-name">Legal name <span>Optional</span></label><input id="legal-name" name="legal_name" type="text" maxlength="190" autocomplete="organization-title" value="<?= auth_h($formValues['legal_name']) ?>" placeholder="Defaults to the display name"></div>
            <div class="field-block field-wide"><label for="description">Description <span>Optional</span></label><textarea id="description" name="description" rows="4" maxlength="5000" placeholder="What should visitors know about your business?"><?= auth_h($formValues['description']) ?></textarea></div>
            <div class="field-block"><label for="business-type">Business category <span>Required</span></label><select id="business-type" name="business_type_id" required><?php foreach($studioCategories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)$formValues['business_type_id']===(int)$category['id']?'selected':'' ?>><?= auth_h((string)$category['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field-block"><label for="country-code">Country <span>ISO 2-letter code</span></label><input id="country-code" name="country_code" type="text" required maxlength="2" minlength="2" pattern="[A-Za-z]{2}" autocomplete="country" value="<?= auth_h($formValues['country_code']) ?>" placeholder="MA"><small>For example, MA for Morocco.</small></div>
            <div class="field-block"><label for="city">City <span>Required</span></label><input id="city" name="city" type="text" required maxlength="100" autocomplete="address-level2" value="<?= auth_h($formValues['city']) ?>" placeholder="City"></div>
            <div class="field-block"><label for="address">Street address <span>Optional</span></label><input id="address" name="address_line_1" type="text" maxlength="190" autocomplete="street-address" value="<?= auth_h($formValues['address_line_1']) ?>" placeholder="Street and number"></div>
            <div class="field-block"><label for="contact-email">Contact email <span>Optional</span></label><input id="contact-email" name="contact_email" type="email" maxlength="190" autocomplete="email" value="<?= auth_h($formValues['contact_email']) ?>" placeholder="hello@example.com"></div>
            <div class="field-block"><label for="contact-phone">Telephone <span>Optional</span></label><input id="contact-phone" name="contact_phone" type="tel" maxlength="30" autocomplete="tel" value="<?= auth_h($formValues['contact_phone']) ?>" placeholder="+212 …"></div>
            <div class="field-block"><label for="time-zone">Time zone <span>Required</span></label><input id="time-zone" name="time_zone" type="text" list="time-zones" required maxlength="64" value="<?= auth_h($formValues['time_zone']) ?>" placeholder="Africa/Casablanca"><datalist id="time-zones"><option value="Africa/Casablanca"><option value="Europe/Paris"><option value="Europe/London"><option value="America/New_York"><option value="Asia/Dubai"><option value="UTC"></datalist><small>Use an IANA time zone such as Africa/Casablanca.</small></div>
          </div>
          <div class="wizard-actions"><a class="secondary-action" href="business-onboarding.php?draft=<?= rawurlencode($draftPublicId) ?>&amp;step=template">← Back</a><button class="primary" type="submit">Save and continue <span>→</span></button></div>
        </form>
      <?php elseif ($step === 'review' && $draft): ?>
        <div class="onboarding-intro"><p class="eyebrow">STEP 03 · REVIEW &amp; SAVE</p><h1 id="onboarding-title">Your draft is saved.</h1><p>It remains private, inactive and unavailable to customers until a future approval and publishing flow.</p></div>
        <article class="review-card"><div class="review-head"><div><p class="eyebrow">RESERVATION STUDIO · <?= auth_h((string)$draft['category']) ?></p><h2><?= auth_h((string)$draft['display_name']) ?></h2></div><span class="status-pill"><?= auth_h(ucfirst((string)$draft['verification_status'])) ?> · Inactive</span></div>
          <?php if ((string)$draft['description'] !== ''): ?><p class="review-description"><?= nl2br(auth_h((string)$draft['description'])) ?></p><?php endif; ?>
          <dl class="review-details"><div><dt>Legal name</dt><dd><?= auth_h((string)$draft['legal_name']) ?></dd></div><div><dt>Location</dt><dd><?= auth_h((string)$draft['city']) ?> · <?= auth_h((string)$draft['country_code']) ?></dd></div><div><dt>Address</dt><dd><?= auth_h((string)($draft['address_line_1'] ?? 'Not provided')) ?></dd></div><div><dt>Contact</dt><dd><?= auth_h((string)($draft['contact_email'] ?? 'Not provided')) ?><?= $draft['contact_phone'] ? ' · ' . auth_h((string)$draft['contact_phone']) : '' ?></dd></div><div><dt>Time zone</dt><dd><?= auth_h((string)$draft['time_zone']) ?></dd></div></dl>
        </article>
        <div class="wizard-actions"><a class="secondary-action" href="business-onboarding.php?draft=<?= rawurlencode($draftPublicId) ?>&amp;step=details">← Edit business information</a><a class="primary" href="business-customization.php?business=<?= rawurlencode($draftPublicId) ?>">Continue to customization <span>→</span></a><a class="primary" href="business-verification.php?business=<?= rawurlencode($draftPublicId) ?>">Complete verification <span>→</span></a></div>
        <p class="coming-note">The site remains private and inactive. Complete the verification application when your information and website design are ready.</p>
      <?php else: ?>
        <?php http_response_code(404); ?><div class="onboarding-intro"><p class="eyebrow">DRAFT UNAVAILABLE</p><h1 id="onboarding-title">This draft isn’t available.</h1><p>It may have been removed or is no longer editable.</p><a class="primary" href="professional-workspace.php">Return to workspace <span>→</span></a></div>
      <?php endif; ?>
    </section>
  </main>
  <footer class="professional-footer"><span>SYNKRA · Your business stays private and inactive until it is approved.</span></footer>
  <script src="js/loading.js?v=1" defer></script>
</body>
</html>

