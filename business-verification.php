<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/business_verification.php';
require_once __DIR__ . '/backend/transactional_email.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');
$userId = (int)$user['id'];
$publicId = $_GET['business'] ?? $_POST['business'] ?? '';
if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { http_response_code(404); exit('This business application is not available.'); }
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow, noarchive');
$errors = [];
$db = null;
try {
    $db = auth_db();
    if (!auth_user_can_access_professional($db, $userId)) auth_redirect('professional-enrollment.php');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!auth_verify_csrf()) {
            $errors[] = 'Your security token expired. Reload this page and try again.';
            http_response_code(403);
        } else {
            $action = is_string($_POST['verification_action'] ?? null) ? $_POST['verification_action'] : '';
            try {
                if ($action === 'save_information') {
                    business_verification_save_information($db, $userId, $publicId, $_POST);
                    $_SESSION['business_verification_notice'] = 'Your professional registration information has been saved privately.';
                } elseif ($action === 'upload_document') {
                    $file = $_FILES['supporting_document'] ?? [];
                    if (!is_array($file)) throw new BusinessVerificationException('Choose a valid document to upload.');
                    business_verification_store_document($db, $userId, $publicId, $_POST, $file);
                    $_SESSION['business_verification_notice'] = 'The document was stored privately and attached to this application.';
                } elseif ($action === 'submit_application') {
                    if (($_POST['confirm_accuracy'] ?? '') !== '1') throw new BusinessVerificationException('Confirm that you reviewed the information before submitting.');
                    $submission = business_verification_submit($db, $userId, $publicId);
                    synkra_email_after_commit($db, 'application_submitted', static fn(): bool => synkra_email_application_submitted($db, (int)$submission['business_id']));
                    $_SESSION['business_verification_notice'] = 'Application submitted for administrative review. The business is still inactive and is not published.';
                } else {
                    throw new BusinessVerificationException('That verification action is not available.');
                }
                auth_redirect('business-verification.php?business=' . rawurlencode(strtolower($publicId)) . '#application');
            } catch (BusinessVerificationException $e) {
                $errors[] = $e->getMessage();
                http_response_code($e->httpStatus);
            } catch (Throwable $e) {
                error_log('SYNKRA business verification operation failed.');
                $errors[] = 'This verification action could not be completed. Please try again.';
                http_response_code(503);
            }
        }
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET, POST');
        exit('This verification action is not available.');
    }
    $business = business_verification_business_id($db, $userId, $publicId);
    $documentsQuery = $db->prepare('SELECT public_id,document_type,original_filename,mime_type,file_size,status,uploaded_at FROM business_documents WHERE business_id=? ORDER BY uploaded_at DESC,id DESC');
    $documentsQuery->execute([(int)$business['id']]);
    $documents = $documentsQuery->fetchAll(PDO::FETCH_ASSOC);
    $checks = business_verification_completeness($db, $business);
    $completeCount = count(array_filter($checks, static fn(array $check): bool => $check[1]));
    $completePercent = (int)round(100 * $completeCount / max(1, count($checks)));
    $editable = business_verification_is_editable_status((string)$business['verification_status'])
        && $business['operational_status'] === 'inactive' && $business['template_key'] === 'reservation';
    $settingsQuery = $db->prepare('SELECT settings_json FROM business_site_settings WHERE business_id=? LIMIT 1');
    $settingsQuery->execute([(int)$business['id']]);
    $savedSettings = $settingsQuery->fetchColumn();
    $settingsValid = false;
    if (is_string($savedSettings)) { try { business_site_normalize_settings(json_decode($savedSettings, true, 32, JSON_THROW_ON_ERROR), (string)$business['display_name']); $settingsValid = true; } catch (Throwable $e) {} }
} catch (BusinessVerificationException $e) {
    http_response_code($e->httpStatus);
    exit(auth_h($e->getMessage()));
} catch (Throwable $e) {
    error_log('SYNKRA business verification page could not load.');
    http_response_code(503);
    exit('Business verification is temporarily unavailable.');
}
$notice = is_string($_SESSION['business_verification_notice'] ?? null) ? $_SESSION['business_verification_notice'] : '';
unset($_SESSION['business_verification_notice']);
$structureLabels = [
    'individual_entrepreneur' => 'Individual entrepreneur', 'sole_proprietorship' => 'Sole proprietorship',
    'sarl' => 'SARL', 'sarl_au' => 'SARL AU', 'sa' => 'SA', 'partnership' => 'Partnership',
    'association' => 'Association', 'other' => 'Other', 'not_registered_yet' => 'Not registered yet',
];
$documentLabels = ['commercial_registration' => 'Commercial registration', 'professional_certificate' => 'Professional registration certificate', 'supporting_document' => 'Real photo of your place, team or vehicles (JPEG or PNG), or other document'];
$statusLabel = ucfirst(str_replace('_', ' ', (string)$business['verification_status']));
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#163a5e"><meta name="robots" content="noindex,nofollow,noarchive"><title>Business verification · <?= auth_h((string)$business['display_name']) ?> · SYNKRA</title>
<link rel="icon" href="assets/platform/brand/logo-3d-128.png"><link rel="stylesheet" href="css/professional-workspace.css?v=chaouen4"><link rel="stylesheet" href="css/business-verification.css?v=chaouen4"><script defer src="assets/platform/vendor/gsap.min.js"></script><script defer src="js/business-verification.js?v=524"></script>  <link rel="stylesheet" href="css/loading.css?v=chaouen4">
</head>
<body class="professional-page verification-page">
<header class="professional-header"><a class="professional-brand" href="platform.php" aria-label="SYNKRA home"><img src="assets/platform/brand/logo-3d-128.png" alt=""><img src="assets/platform/brand/wordmark.svg" alt="SYNKRA"></a><div class="professional-header-actions"><a href="professional-workspace.php">Workspace</a><form method="post" data-loading-form action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="logout-link" type="submit">Sign out</button></form></div></header>
<main class="verification-main" id="application">
  <div class="verification-topline"><div><p class="eyebrow">PROFESSIONAL VERIFICATION · RESERVATION STUDIO</p><h1><?= auth_h((string)$business['display_name']) ?></h1><p class="verification-lead">Submit your business information and relevant supporting documents for review.</p></div><span class="verification-status status-<?= auth_h((string)$business['verification_status']) ?>"><?= auth_h($statusLabel) ?></span></div>
  <?php if ($notice !== ''): ?><p class="verification-feedback success" role="status"><?= auth_h($notice) ?></p><?php endif; ?>
  <?php if ($errors): ?><div class="verification-feedback error" role="alert"><strong>We couldn’t complete that action.</strong><ul><?php foreach ($errors as $error): ?><li><?= auth_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <?php if ($business['verification_status'] === 'pending'): ?><section class="verification-banner" role="status"><span class="banner-mark">✓</span><div><strong>Your application is awaiting review.</strong><p>Your submitted information and documents are locked. The business remains inactive, private and unpublished. No approval has been granted yet.</p></div></section>
  <?php elseif ($business['verification_status'] === 'approved'): ?><section class="verification-banner is-approved"><span class="banner-mark">✓</span><div><strong>This business is approved.</strong><p>Administrative review has marked this business approved. Its operational and publishing controls remain managed separately.</p></div></section>
  <?php elseif ($business['verification_status'] === 'rejected' && trim((string)($business['review_notes'] ?? '')) !== ''): ?><section class="verification-banner is-rejected"><span class="banner-mark">!</span><div><strong>Corrections are requested.</strong><p><?= nl2br(auth_h((string)$business['review_notes'])) ?></p><small>Update the requested information, replace supporting documents and resubmit when ready.</small></div></section><?php endif; ?>

  <section class="verification-card completeness-card" aria-labelledby="completeness-title"><div class="completeness-head"><div><p class="eyebrow">APPLICATION CHECKLIST</p><h2 id="completeness-title">Completeness</h2></div><strong><?= $completePercent ?>%</strong></div><progress max="100" value="<?= $completePercent ?>" aria-label="Application completeness: <?= $completePercent ?> percent"></progress>
    <ul class="completeness-list"><?php foreach ($checks as [$label, $passed]): ?><li class="<?= $passed ? 'is-complete' : 'is-incomplete' ?>"><span aria-hidden="true"><?= $passed ? '✓' : '○' ?></span><?= auth_h($label) ?><b><?= $passed ? 'Complete' : 'Needed' ?></b></li><?php endforeach; ?></ul>
  </section>

  <section class="verification-card business-summary"><div class="verification-section-head"><div><p class="eyebrow">BUSINESS SUMMARY</p><h2>What will be reviewed</h2></div><span class="summary-chip"><?= auth_h((string)$business['category']) ?> · Reservation Studio</span></div>
    <dl class="verification-summary"><div><dt>Business name</dt><dd><?= auth_h((string)$business['display_name']) ?></dd></div><div><dt>Legal name</dt><dd><?= auth_h((string)$business['legal_name']) ?></dd></div><div><dt>Location</dt><dd><?= auth_h(trim((string)($business['city'] ?? '') . ', ' . (string)$business['country_code'], ', ')) ?></dd></div><div><dt>Professional contact</dt><dd><?= auth_h((string)($business['contact_email'] ?: 'Not provided')) ?><?= $business['contact_phone'] ? ' · ' . auth_h((string)$business['contact_phone']) : '' ?></dd></div><div><dt>Saved website design</dt><dd><?= $settingsValid ? 'Saved and ready' : 'Save your design before submission' ?></dd></div><div><dt>Supporting documents</dt><dd><?= count($documents) ?> attached</dd></div></dl>
    <?php if ($editable): ?><div class="summary-actions"><a href="business-onboarding.php?draft=<?= rawurlencode((string)$business['public_id']) ?>&amp;step=details">Edit business details</a><?php if ($business['template_key'] === 'reservation'): ?><a href="business-customization.php?business=<?= rawurlencode((string)$business['public_id']) ?>">Continue customization</a><?php endif; ?></div><?php endif; ?>
  </section>

  <?php if ($editable): ?>
  <section class="verification-card" aria-labelledby="registration-title"><div class="verification-section-head"><div><p class="eyebrow">PROFESSIONAL INFORMATION</p><h2 id="registration-title">Registration details</h2></div><span class="step-number">01</span></div><p class="verification-help">Provide the information that applies to your business. The platform stores what you submit but does not officially verify identifiers automatically.</p>
    <form method="post" data-loading-form action="business-verification.php?business=<?= rawurlencode((string)$business['public_id']) ?>#registration-title" class="verification-form" data-verification-form>
      <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business" value="<?= auth_h((string)$business['public_id']) ?>"><input type="hidden" name="verification_action" value="save_information">
      <div class="verification-fields"><div class="verification-field"><label for="legal-name">Legal business name <span>Required</span></label><input id="legal-name" name="legal_name" maxlength="190" required value="<?= auth_h((string)$business['legal_name']) ?>"></div>
        <div class="verification-field"><label for="legal-structure">Legal structure <span>Required</span></label><select id="legal-structure" name="legal_structure" required><option value="">Choose what applies</option><?php foreach($structureLabels as $key=>$label): ?><option value="<?= auth_h($key) ?>"<?= (string)($business['legal_structure'] ?? '') === $key ? ' selected' : '' ?>><?= auth_h($label) ?></option><?php endforeach; ?></select></div>
        <div class="verification-field" id="other-structure-field"<?= ($business['legal_structure'] ?? '') !== 'other' ? ' hidden' : '' ?>><label for="legal-structure-other">Describe the structure</label><input id="legal-structure-other" name="legal_structure_other" maxlength="120" value="<?= auth_h((string)($business['legal_structure_other'] ?? '')) ?>"></div>
        <div class="verification-field"><label for="registration-number">Commercial registration number <span>Where applicable</span></label><input id="registration-number" name="registration_number" maxlength="100" value="<?= auth_h((string)($business['registration_number'] ?? '')) ?>"></div>
        <div class="verification-field"><label for="ice-identifier">ICE identifier <span>Where applicable</span></label><input id="ice-identifier" name="ice_identifier" maxlength="40" value="<?= auth_h((string)($business['ice_identifier'] ?? '')) ?>"></div>
        <div class="verification-field"><label for="professional-email">Professional contact email <span>Provide email or phone</span></label><input id="professional-email" name="contact_email" type="email" maxlength="190" autocomplete="organization" value="<?= auth_h((string)($business['contact_email'] ?? '')) ?>"></div>
        <div class="verification-field"><label for="professional-phone">Professional contact telephone</label><input id="professional-phone" name="contact_phone" type="tel" maxlength="30" autocomplete="tel" value="<?= auth_h((string)($business['contact_phone'] ?? '')) ?>"></div>
      </div><div class="verification-form-actions"><button class="verification-button secondary-button" type="submit">Save registration details</button></div>
    </form>
  </section>

  <section class="verification-card" aria-labelledby="documents-title"><div class="verification-section-head"><div><p class="eyebrow">SUPPORTING DOCUMENTS</p><h2 id="documents-title">Add relevant documents</h2></div><span class="step-number">02</span></div><p class="verification-help">To submit, add your registration document and at least one real photo of your place, team or vehicles, taken by you: it shows our team that the business really exists. A file already sent by another business is refused. Files are limited to PDF, JPEG or PNG and 5 MB each; they are stored privately and are not malware-scanned.</p>
    <form method="post" data-loading-form enctype="multipart/form-data" action="business-verification.php?business=<?= rawurlencode((string)$business['public_id']) ?>#documents-title" class="verification-upload" data-upload-form>
      <input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business" value="<?= auth_h((string)$business['public_id']) ?>"><input type="hidden" name="verification_action" value="upload_document"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
      <div class="verification-field"><label for="document-type">Document category</label><select id="document-type" name="document_type" required><?php foreach($documentLabels as $key=>$label): ?><option value="<?= auth_h($key) ?>"><?= auth_h($label) ?></option><?php endforeach; ?></select></div>
      <div class="verification-field upload-file-field"><label for="supporting-document">Choose a document</label><input id="supporting-document" type="file" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required><small id="selected-file-name">PDF, JPEG or PNG · maximum 5 MB</small></div>
      <button class="verification-button secondary-button" type="submit">Upload document</button>
    </form>
    <div class="document-list" aria-live="polite"><h3>Attached documents <span><?= count($documents) ?>/10</span></h3><?php if($documents): ?><ul><?php foreach($documents as $document): ?><li><div><strong><?= auth_h($documentLabels[(string)$document['document_type']] ?? 'Supporting document') ?></strong><span><?= auth_h((string)$document['original_filename']) ?> · <?= number_format((int)$document['file_size']/1024, 0) ?> KB · <?= auth_h((string)$document['status']) ?></span></div><a href="business-document.php?document=<?= rawurlencode((string)$document['public_id']) ?>">Download</a></li><?php endforeach; ?></ul><?php else: ?><p>No documents attached yet.</p><?php endif; ?></div>
  </section>

  <section class="verification-card final-review" aria-labelledby="review-title"><div class="verification-section-head"><div><p class="eyebrow">FINAL CHECK</p><h2 id="review-title">Review before submission</h2></div><span class="step-number">03</span></div><p class="verification-help">The application information and attached documents will be locked while administrators review them. You can still download your own documents. Submission does not publish the business or enable reservations.</p>
    <div class="submission-review"><strong><?= auth_h((string)$business['legal_name']) ?></strong><span><?= auth_h($structureLabels[(string)($business['legal_structure'] ?? '')] ?? 'Legal structure not selected') ?><?= ($business['legal_structure'] ?? '') === 'other' && $business['legal_structure_other'] ? ' · ' . auth_h((string)$business['legal_structure_other']) : '' ?></span><span><?= count($documents) ?> supporting document(s) · <?= $settingsValid ? 'saved design' : 'design not saved' ?></span></div>
    <?php if($editable): ?><form method="post" data-loading-form action="business-verification.php?business=<?= rawurlencode((string)$business['public_id']) ?>#review-title" class="verification-submit-form"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="business" value="<?= auth_h((string)$business['public_id']) ?>"><input type="hidden" name="verification_action" value="submit_application"><label class="verification-confirm"><input type="checkbox" name="confirm_accuracy" value="1" required><span>I have reviewed this information and the documents I attached.</span></label><button class="verification-button submit-button" type="submit" <?= $completePercent < 100 ? 'disabled aria-disabled="true"' : '' ?>>Submit for administrative review <span>→</span></button><?php if($completePercent<100): ?><small>Complete every checklist item to enable submission.</small><?php endif; ?></form><?php endif; ?>
  </section>
  <?php else: ?><section class="verification-card read-only-note"><p>This application is read-only in its current status. The business remains private unless a later, separate approval and publishing workflow changes that status.</p></section><?php endif; ?>
  <a class="verification-back" href="professional-workspace.php">← Return to professional workspace</a>
</main>
<footer class="professional-footer"><span>SYNKRA · Business applications are reviewed separately from account verification.</span></footer>
  <script src="js/loading.js?v=1" defer></script>
</body></html>
