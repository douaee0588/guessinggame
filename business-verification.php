<?php
declare(strict_types=1);
/**
 * Documents légaux d'une entreprise : statut et numéros, papiers obligatoires, récapitulatif et envoi.
 * Sans les documents acceptés, l'entreprise n'est pas créée : ni page, ni envoi, ni publication.
 */
require_once __DIR__ . '/backend/pro_page.php';
require_once __DIR__ . '/backend/business_verification.php';
require_once __DIR__ . '/backend/transactional_email.php';
auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');
$userId = (int)$user['id'];
$publicId = $_GET['business'] ?? $_POST['business'] ?? '';
if (!is_string($publicId) || !synkra_is_uuid(strtolower($publicId))) { http_response_code(404); exit(te('Ce dossier n’est pas disponible.')); }
$publicId = strtolower($publicId);
header('Cache-Control: private, no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
$self = 'business-verification.php?business=' . rawurlencode($publicId);
$errors = [];
$errorSlot = '';
try {
    $db = auth_db();
    if (!auth_user_can_access_professional($db, $userId)) auth_redirect('professional-enrollment.php');
    document_check_ensure_schema($db);
    $business = business_verification_business_id($db, $userId, $publicId);
    $canEdit = static fn(array $b): bool => business_verification_is_editable_status((string)$b['verification_status']) && $b['operational_status'] === 'inactive' && $b['template_key'] === 'reservation';
    // Les informations d'abord : cette page reste fermée tant qu'il manque un champ.
    if ($canEdit($business) && !business_details_complete($business)) auth_redirect('business-onboarding.php?draft=' . rawurlencode($publicId) . '&step=details');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = is_string($_POST['verification_action'] ?? null) ? $_POST['verification_action'] : '';
        $anchor = '#documents';
        try {
            if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && $_POST === []) throw new BusinessVerificationException('Le fichier dépasse 5 Mo.');
            if (!auth_verify_csrf()) throw new BusinessVerificationException('Votre session a expiré. Rechargez la page et réessayez.', 403);
            if ($action === 'save_information') {
                $resend = business_verification_save_information($db, $userId, $publicId, $_POST);
                $_SESSION['business_verification_notice'] = $resend ? 'Numéros enregistrés. Renvoyez les documents qui portent l’ancien numéro.' : 'Statut et numéros enregistrés. Ajoutez maintenant vos documents.';
            } elseif ($action === 'upload_document') {
                $errorSlot = is_string($_POST['document_type'] ?? null) ? $_POST['document_type'] : '';
                if (!auth_rate_allowed('business-document-user', (string)$userId, 40, 60)) throw new BusinessVerificationException('Trop d’essais. Attendez un peu avant de renvoyer un document.', 429);
                $file = $_FILES['document'] ?? [];
                business_verification_store_document($db, $userId, $publicId, $_POST, is_array($file) ? $file : []);
                $_SESSION['business_verification_notice'] = $errorSlot === 'supporting_document' ? 'Photo ajoutée au dossier.' : 'Document reconnu et accepté.';
            } elseif ($action === 'delete_document') {
                business_verification_delete_document($db, $userId, $publicId, is_string($_POST['document'] ?? null) ? $_POST['document'] : '');
                $_SESSION['business_verification_notice'] = 'Document retiré du dossier.';
            } elseif ($action === 'submit_application') {
                $anchor = '#envoi';
                if (($_POST['confirm_accuracy'] ?? '') !== '1') throw new BusinessVerificationException('Confirmez que vos informations et vos documents sont exacts.');
                $submission = business_verification_submit($db, $userId, $publicId);
                synkra_email_after_commit($db, 'application_submitted', static fn(): bool => synkra_email_application_submitted($db, (int)$submission['business_id']));
                $_SESSION['business_verification_notice'] = 'Dossier envoyé. L’équipe SYNKRA l’examine et vous répond par e-mail.';
                $anchor = '';
            } else {
                throw new BusinessVerificationException('Cette action n’est pas disponible.');
            }
            auth_redirect($self . $anchor);
        } catch (BusinessVerificationException $e) {
            $errors[] = t($e->getMessage());
            http_response_code($e->httpStatus);
        } catch (Throwable $e) {
            error_log('SYNKRA business verification operation failed: ' . $e->getMessage());
            $errors[] = t('Cette action n’a pas pu être terminée. Réessayez.');
            http_response_code(503);
        }
        $business = business_verification_business_id($db, $userId, $publicId);
    }
    $query = $db->prepare('SELECT d.public_id, d.document_type, d.original_filename, d.status, c.keywords FROM business_documents d
        LEFT JOIN business_document_checks c ON c.document_id=d.id WHERE d.business_id=? ORDER BY d.uploaded_at DESC, d.id DESC');
    $query->execute([(int)$business['id']]);
    $documents = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $documents[$row['document_type']][] = $row;
    $typeQuery = $db->prepare('SELECT type_key FROM business_types WHERE id=?');
    $typeQuery->execute([(int)$business['business_type_id']]);
    $tradeHint = DOCUMENT_CHECK_TRADE_HINTS[(string)$typeQuery->fetchColumn()] ?? '';
    $checks = business_verification_completeness($db, $business);
    $documentsDone = business_verification_documents_complete($db, $business);
} catch (BusinessVerificationException $e) {
    http_response_code($e->httpStatus);
    exit(te($e->getMessage()));
} catch (Throwable $e) {
    error_log('SYNKRA business verification page could not load: ' . $e->getMessage());
    http_response_code(503);
    exit(te('Cette page est momentanément indisponible. Réessayez dans un instant.'));
}
$notice = (string)($_SESSION['business_verification_notice'] ?? '');
unset($_SESSION['business_verification_notice']);
$editable = $canEdit($business);
$legalDone = business_verification_legal_complete($business);
$status = (string)$business['verification_status'];
$done = count(array_filter($checks, static fn(array $c): bool => $c[1]));
$ready = $done === count($checks);
$pageDone = (bool)end($checks)[1];
$photosDone = business_media_count($db, (int)$business['id']) >= BUSINESS_MEDIA_MINIMUM;
$structures = ['individual_entrepreneur' => 'Auto-entrepreneur', 'sole_proprietorship' => 'Entreprise individuelle (personne physique)', 'sarl' => 'SARL', 'sarl_au' => 'SARL AU (associé unique)',
    'sa' => 'SA', 'partnership' => 'SNC ou société de personnes', 'association' => 'Association', 'cooperative' => 'Coopérative', 'other' => 'Autre'];
$csrf = auth_csrf_token();
$hidden = static fn(string $action): string => '<input type="hidden" name="csrf" value="' . auth_h($csrf) . '"><input type="hidden" name="business" value="' . auth_h($publicId) . '"><input type="hidden" name="verification_action" value="' . $action . '">';
$posted = static fn(string $key): string => (string)(is_string($_POST[$key] ?? null) ? $_POST[$key] : ($business[$key] ?? ''));
$slots = DOCUMENT_CHECK_TYPES + ['supporting_document' => ['title' => 'Vraie photo de votre lieu, équipe ou véhicules', 'required' => true,
    'help' => 'Une photo prise par vous. Elle montre à l’équipe SYNKRA que l’entreprise existe vraiment.', 'examples' => ['Façade, salle, cuisine, véhicules ou équipe au travail']]];
$missing = array_values(array_filter($checks, static fn(array $c): bool => !$c[1]));

pro_page_start('Documents légaux', 'verification-page', ['css/loading.css?v=chaouen4'], ['js/business-verification.js?v=pro2', 'js/document-reader.js?v=pro2', 'js/loading.js?v=2']);
?>
<main class="onboarding-main verification-main" id="application">
  <div class="onboarding-top"><a class="back-link" href="professional-workspace.php"><?= pro_arrow(true) ?> <?= te('Espace pro') ?></a><span class="status-pill status-<?= auth_h($status) ?>"><?= te(['draft' => 'Création non terminée', 'pending' => 'En vérification', 'approved' => 'Approuvée', 'rejected' => 'À corriger', 'suspended' => 'Suspendue'][$status] ?? $status) ?></span></div>
  <?php if ($editable) pro_creation_steps($documentsDone ? ($pageDone ? 'send' : 'page') : 'documents', $publicId, array_merge(['studio', 'details'], $documentsDone ? ['documents'] : [], $pageDone ? ['page'] : [])); ?>
  <div class="onboarding-intro"><h1><?= te('Vos documents légaux') ?></h1><p><?= te('Ils sont obligatoires. Sans eux, « %s » n’est pas créée et reste invisible pour les clients.', (string)$business['display_name']) ?></p></div>
  <?php if ($notice !== ''): ?><p class="feedback success" role="status"><?= te($notice) ?></p><?php endif; ?>
  <?php if ($errors && $errorSlot === ''): ?><div class="feedback error" role="alert"><?= auth_h(implode(' ', $errors)) ?></div><?php endif; ?>

  <?php if ($status === 'pending'): ?><section class="pro-banner is-wait" role="status"><strong><?= te('Votre dossier est en cours d’examen.') ?></strong><p><?= te('Vos documents sont verrouillés pendant l’examen. Vous recevrez la réponse par e-mail.') ?></p></section>
  <?php elseif ($status === 'approved'): ?><section class="pro-banner is-ok"><strong><?= te('Votre entreprise est approuvée.') ?></strong><p><?= te('Vous pouvez maintenant ajouter vos prestations et publier votre page.') ?></p></section>
  <?php elseif ($status === 'rejected' && trim((string)($business['review_notes'] ?? '')) !== ''): ?><section class="pro-banner is-bad"><strong><?= te('SYNKRA vous demande une correction.') ?></strong><p><?= nl2br(auth_h((string)$business['review_notes'])) ?></p></section><?php endif; ?>

  <?php if ($editable): ?>
  <section class="pro-card" id="statut" aria-labelledby="legal-title">
    <h2 id="legal-title"><?= te('1. Statut et numéros officiels') ?></h2><p class="pro-help"><?= te('Copiez les numéros écrits sur vos papiers : ils sont comparés aux documents que vous envoyez.') ?></p>
    <form method="post" action="<?= auth_h($self) ?>#statut" data-loading-form data-loading-message="<?= te('Enregistrement') ?>"><?= $hidden('save_information') ?>
      <div class="form-grid">
        <div class="field-block"><label for="legal-structure"><?= te('Statut juridique') ?></label><select id="legal-structure" name="legal_structure" required><option value=""><?= te('Choisissez votre statut') ?></option><?php foreach ($structures as $key => $label): ?><option value="<?= $key ?>"<?= $posted('legal_structure') === $key ? ' selected' : '' ?>><?= te($label) ?></option><?php endforeach; ?></select><small><?= te('Pas encore enregistré ? Le statut d’auto-entrepreneur se demande en ligne au Registre national de l’auto-entrepreneur.') ?></small></div>
        <div class="field-block" id="other-structure-field"<?= $posted('legal_structure') !== 'other' ? ' hidden' : '' ?>><label for="legal-structure-other"><?= te('Précisez votre statut') ?></label><input id="legal-structure-other" name="legal_structure_other" maxlength="120" value="<?= auth_h($posted('legal_structure_other')) ?>"></div>
        <div class="field-block"><label for="registration-number"><?= te('Numéro d’enregistrement') ?></label><input id="registration-number" name="registration_number" dir="ltr" required maxlength="80" value="<?= auth_h($posted('registration_number')) ?>"><small><?= te('Registre de commerce, numéro d’auto-entrepreneur ou numéro de récépissé.') ?></small></div>
        <div class="field-block"><label for="ice-identifier"><?= te('Numéro ICE') ?></label><input id="ice-identifier" name="ice_identifier" dir="ltr" required inputmode="numeric" minlength="15" maxlength="20" value="<?= auth_h($posted('ice_identifier')) ?>"><small><?= te('15 chiffres. Il est sur votre attestation ICE et sur vos factures.') ?></small></div>
      </div>
      <div class="wizard-actions"><button class="primary" type="submit"><?= te($legalDone ? 'Mettre à jour' : 'Enregistrer et ouvrir les documents') ?></button></div>
    </form>
  </section>
  <?php endif; ?>

  <section class="pro-card" id="documents" aria-labelledby="documents-title">
    <h2 id="documents-title"><?= te('2. Documents') ?></h2>
    <p class="pro-help"><?= te('Chaque papier est lu dès que vous le choisissez. Si les mots officiels sont trouvés, il est accepté ; sinon il est refusé et on vous dit pourquoi. PDF, JPEG ou PNG, 5 Mo au maximum.') ?></p>
    <?php if ($editable && !$legalDone): ?><p class="pro-lock"><?= te('Enregistrez d’abord votre statut et vos numéros ci-dessus pour ouvrir cette partie.') ?></p><?php endif; ?>
    <div class="document-slots">
      <?php foreach ($slots as $type => $slot): $files = $documents[$type] ?? []; $isPhoto = $type === 'supporting_document';
          $accepted = $files !== [] && ($isPhoto || $files[0]['keywords'] !== null); $refused = $errorSlot === $type && $errors; ?>
      <article class="document-slot <?= $refused ? 'is-refused' : ($accepted ? 'is-accepted' : '') ?>" data-slot="<?= $type ?>">
        <header><h3><?= te($slot['title']) ?></h3><span class="slot-state"><?= te($accepted ? 'Accepté' : ($slot['required'] ? 'Obligatoire' : 'Conseillé')) ?></span></header>
        <p><?= te($slot['help']) ?><?php if ($type === 'professional_certificate' && $tradeHint !== ''): ?> <strong><?= te($tradeHint) ?></strong><?php endif; ?></p>
        <?php if (!$accepted): ?><ul class="slot-examples"><?php foreach ($slot['examples'] as $example): ?><li><?= te($example) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if ($refused): ?><p class="slot-refusal" role="alert"><strong><?= te('Refusé.') ?></strong> <?= auth_h(implode(' ', $errors)) ?></p><?php endif; ?>
        <?php foreach ($files as $file): ?><div class="slot-file"><a href="business-document.php?document=<?= rawurlencode((string)$file['public_id']) ?>"><?= auth_h((string)$file['original_filename']) ?></a>
          <?php if ($editable): ?><form method="post" action="<?= auth_h($self) ?>#documents"><?= $hidden('delete_document') ?><input type="hidden" name="document" value="<?= auth_h((string)$file['public_id']) ?>"><button type="submit"><?= te('Retirer') ?></button></form><?php endif; ?>
          <?php if ($file['keywords']): ?><p><?= te('Mots trouvés') ?> : <?= auth_h(implode(', ', array_map('t', explode(' | ', (string)$file['keywords'])))) ?></p><?php endif; ?></div><?php endforeach; ?>
        <?php if ($editable && ($legalDone || $isPhoto)): ?>
        <form method="post" enctype="multipart/form-data" action="<?= auth_h($self) ?>#documents" data-document-form="<?= $type ?>"><?= $hidden('upload_document') ?>
          <input type="hidden" name="document_type" value="<?= $type ?>"><input type="hidden" name="document_text" value=""><input type="hidden" name="document_reader" value="">
          <label class="slot-button"><input type="file" name="document" accept="<?= $isPhoto ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png' ?>"><span><?= te($isPhoto ? 'Ajouter une photo' : ($files ? 'Remplacer le document' : 'Choisir le document')) ?></span></label>
          <progress max="1" hidden></progress><p class="reader-status" data-reader-status role="status"></p>
        </form><?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div>
    <noscript><p class="feedback error"><?= te('Activez JavaScript dans votre navigateur : il est nécessaire pour lire vos documents.') ?></p></noscript>
    <p class="pro-help"><?= te('La lecture se fait dans votre navigateur : vos papiers ne passent par aucun service extérieur. L’équipe SYNKRA vérifie ensuite le dossier avant de l’approuver.') ?></p>
  </section>

  <?php if ($editable): ?>
  <section class="pro-card" id="envoi" aria-labelledby="send-title">
    <h2 id="send-title"><?= te('3. Récapitulatif et envoi') ?></h2>
    <dl class="review-details">
      <div><dt><?= te('Entreprise') ?></dt><dd><?= auth_h((string)$business['display_name']) ?></dd></div><div><dt><?= te('Nom légal') ?></dt><dd><?= auth_h((string)$business['legal_name']) ?></dd></div>
      <div><dt><?= te('Métier') ?></dt><dd><?= te((string)$business['category']) ?></dd></div><div><dt><?= te('Adresse') ?></dt><dd><?= auth_h($business['address_line_1'] . ', ' . $business['city']) ?>, <?= te('Maroc') ?></dd></div>
      <div><dt><?= te('Contact') ?></dt><dd><bdi><?= auth_h((string)$business['contact_email']) ?></bdi><br><bdi><?= auth_h((string)$business['contact_phone']) ?></bdi></dd></div><div><dt><?= te('Numéro ICE') ?></dt><dd><bdi><?= $legalDone ? auth_h((string)$business['ice_identifier']) : '—' ?></bdi></dd></div>
    </dl>
    <ul class="pro-checklist"><?php foreach ($checks as [$label, $passed]): ?><li class="<?= $passed ? 'is-done' : '' ?>"><span aria-hidden="true"><?= $passed ? '✓' : '' ?></span><?= te($label) ?><b><?= te($passed ? 'Fait' : 'À faire') ?></b></li><?php endforeach; ?></ul>
    <div class="wizard-actions"><a class="secondary-action" href="business-onboarding.php?draft=<?= rawurlencode($publicId) ?>&amp;step=details"><?= te('Modifier les informations') ?></a>
      <?php if ($documentsDone): ?><a class="<?= $photosDone ? 'secondary-action' : 'primary' ?>" href="business-photos.php?business=<?= rawurlencode($publicId) ?>"><?= te('Mes photos') ?></a><?php endif; ?>
      <?php if ($documentsDone): ?><a class="<?= $pageDone ? 'secondary-action' : 'primary' ?>" href="business-customization.php?business=<?= rawurlencode($publicId) ?>"><?= te($pageDone ? 'Modifier ma page' : 'Créer ma page') ?></a><?php endif; ?></div>
    <?php if ($ready): ?>
    <form method="post" action="<?= auth_h($self) ?>#envoi" class="pro-submit" data-loading-form data-loading-message="<?= te('Envoi du dossier') ?>"><?= $hidden('submit_application') ?>
      <label><input type="checkbox" name="confirm_accuracy" value="1" required><span><?= te('Je confirme que ces informations et ces documents sont exacts et m’appartiennent.') ?></span></label>
      <button class="primary" type="submit"><?= te('Créer mon entreprise et envoyer le dossier') ?> <?= pro_arrow() ?></button></form>
    <?php else: ?><p class="pro-lock"><?= te('L’envoi s’ouvre quand tout est fait. Prochaine étape : %s.', t($missing[0][0])) ?></p><?php endif; ?>
  </section>
  <?php endif; ?>
</main>
<script type="application/json" id="document-words"><?= json_encode(array_map('t', [
    'preparing' => 'Préparation de la lecture…', 'reading' => 'Lecture du document…', 'checking' => 'Recherche des mots officiels…', 'sending' => 'Envoi de la photo…',
    'format' => 'Choisissez un fichier PDF, JPEG ou PNG.', 'photo' => 'Envoyez une photo JPEG ou PNG.', 'size' => 'Le fichier dépasse 5 Mo.',
    'failed' => 'Ce fichier n’a pas pu être lu. Essayez une autre photo ou le PDF d’origine.',
]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php pro_page_end();
