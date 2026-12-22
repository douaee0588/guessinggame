<?php
declare(strict_types=1);

/**
 * Mes photos : couverture, galerie avec descriptions, et une photo par prestation.
 * Deux photos au minimum sont obligatoires avant l'envoi du dossier et la première publication.
 */

require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/pro_page.php';
require_once __DIR__ . '/backend/pro_overview.php';
require_once __DIR__ . '/backend/business_media.php';
require_once __DIR__ . '/backend/business_site_settings.php';
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/business_verification.php';

auth_start_session();
$user = auth_user();
if (!$user) auth_redirect('login.php?theme=platform&next=build');
header('Cache-Control: private, no-store, max-age=0');
$publicId = strtolower(is_string($_GET['business'] ?? null) ? $_GET['business'] : '');
$self = 'business-photos.php?business=' . rawurlencode($publicId);
$back = ['cover' => '#couverture', 'gallery' => '#galerie'];
try {
    $db = auth_db();
    business_media_ensure_schema($db);
    if (!business_publication_valid_id($publicId)) throw new BusinessPublicationException(t('Cette page n’est pas disponible.'), 404);
    $db->beginTransaction();
    business_site_lock_editor_account($db, (int)$user['id'], false);
    $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
    $db->commit();
    if (business_verification_is_editable_status((string)$business['verification_status']) && !business_verification_documents_complete($db, $business)) {
        $_SESSION['business_verification_notice'] = 'Terminez d’abord vos documents légaux : votre page s’ouvre juste après.';
        auth_redirect('business-verification.php?business=' . rawurlencode($publicId) . '#documents');
    }
    $businessId = (int)$business['id'];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $kind = is_string($_POST['kind'] ?? null) ? $_POST['kind'] : '';
        $anchor = $back[$kind] ?? '#prestations';
        try {
            if (!auth_verify_csrf()) throw new BusinessMediaException(t('Votre session a expiré. Rechargez la page et réessayez.'));
            $photoId = (int)(is_string($_POST['photo_id'] ?? null) ? $_POST['photo_id'] : 0);
            $caption = is_string($_POST['caption'] ?? null) ? $_POST['caption'] : '';
            switch ($_POST['photo_action'] ?? '') {
                case 'save':
                    business_media_save($db, $businessId, $publicId, $kind, (int)(is_string($_POST['offer_id'] ?? null) ? $_POST['offer_id'] : 0), is_array($_FILES['photo'] ?? null) ? $_FILES['photo'] : [], $caption);
                    $flash = ['ok', 'Photo enregistrée.'];
                    break;
                case 'caption':
                    business_media_set_caption($db, $businessId, $photoId, $caption);
                    $flash = ['ok', 'Description enregistrée.'];
                    break;
                case 'delete':
                    business_media_delete($db, $businessId, $photoId);
                    $flash = ['ok', 'Photo supprimée.'];
                    break;
                default:
                    throw new BusinessMediaException(t('Cette action n’est pas disponible.'));
            }
        } catch (BusinessMediaException $e) {
            $flash = ['error', $e->getMessage()];
        }
        $_SESSION['business_photos_flash'] = $flash;
        header('Location: ' . $self . $anchor, true, 303);
        exit;
    }
    $coverQuery = $db->prepare("SELECT id, path FROM business_photos WHERE business_id=? AND kind='cover' ORDER BY id DESC LIMIT 1");
    $coverQuery->execute([$businessId]);
    $cover = $coverQuery->fetch(PDO::FETCH_ASSOC) ?: null;
    $gallery = business_media_gallery($publicId);
    $offers = business_media_offers($db, $businessId, (string)$business['type_key']);
    $count = business_media_count($db, $businessId);
} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
    $status = $e instanceof BusinessPublicationException ? $e->httpStatus : 503;
    if ($status === 503) error_log('SYNKRA photos page failed: ' . $e->getMessage());
    http_response_code($status);
    exit(te($status === 503 ? 'Cette page est momentanément indisponible. Réessayez dans un instant.' : 'Cette page n’est pas disponible.'));
}
$flash = $_SESSION['business_photos_flash'] ?? null;
unset($_SESSION['business_photos_flash']);
$trade = pro_trade((string)$business['type_key']);
$id = rawurlencode($publicId);
$csrf = auth_csrf_token();
$hidden = static function (string $action, string $kind, array $more = []) use ($csrf): string {
    $html = '';
    foreach (['csrf' => $csrf, 'photo_action' => $action, 'kind' => $kind] + $more as $name => $value) $html .= '<input type="hidden" name="' . $name . '" value="' . auth_h((string)$value) . '">';
    return $html;
};
$picker = static fn(string $label): string => '<span class="slot-button">' . te($label) . '<input type="file" name="photo" required accept="image/jpeg,image/png,image/webp" data-photo-input data-photo-auto aria-label="' . te($label) . '"></span><noscript><button type="submit">OK</button></noscript>';
$remove = static fn(string $kind, int $photo): string => '<form method="post" action="' . auth_h($self) . '">' . $hidden('delete', $kind, ['photo_id' => $photo]) . '<button class="photo-remove" type="submit">' . te('Supprimer') . '</button></form>';
pro_page_start('Mes photos', 'photos-page', [], ['js/photo-upload.js?v=1']);
?>
<main class="onboarding-main">
  <div class="onboarding-top"><a class="back-link" href="professional-workspace.php"><?= pro_arrow(true) ?> <?= te('Espace pro') ?></a><a class="back-link" href="business-customization.php?business=<?= $id ?>"><?= te('Couleurs et textes de ma page') ?> <?= pro_arrow() ?></a></div>
  <div class="onboarding-intro"><h1><?= te('Mes photos') ?></h1><p><?= te('Mettez vos propres images : votre lieu, votre travail et chaque prestation. Les clients les voient sur votre page.') ?></p></div>
  <?php if (is_array($flash)): ?><div class="pro-banner <?= $flash[0] === 'ok' ? 'is-ok' : 'is-bad' ?>" role="<?= $flash[0] === 'ok' ? 'status' : 'alert' ?>"><?= te((string)$flash[1]) ?></div><?php endif; ?>
  <div class="pro-banner <?= $count >= BUSINESS_MEDIA_MINIMUM ? 'is-ok' : 'is-wait' ?>"><strong><?= te('%d photo(s) envoyée(s), %d au minimum.', $count, BUSINESS_MEDIA_MINIMUM) ?></strong> <?= $count >= BUSINESS_MEDIA_MINIMUM ? '' : te('Sans ces photos, votre page ne peut pas être publiée.') ?></div>

  <section class="pro-card" id="couverture"><h2><?= te('Grande photo') ?></h2><p class="pro-help"><?= te('C’est la première image que les clients voient. Une photo large et lumineuse est idéale.') ?></p>
    <div class="photo-cover"><?php if ($cover): ?><img src="<?= auth_h($cover['path']) ?>" alt="<?= te('Grande photo') ?>"><?php else: ?><span><?= te('Pas encore de photo') ?></span><?php endif; ?></div>
    <div class="photo-actions"><form method="post" enctype="multipart/form-data" action="<?= auth_h($self) ?>"><?= $hidden('save', 'cover') . $picker($cover ? 'Changer la photo' : 'Choisir une photo') ?></form><?= $cover ? $remove('cover', (int)$cover['id']) : '' ?></div>
  </section>

  <section class="pro-card" id="galerie"><h2><?= te('Ma galerie') ?> <small><?= count($gallery) ?> / <?= BUSINESS_MEDIA_GALLERY_MAX ?></small></h2><p class="pro-help"><?= te('Montrez votre lieu, votre équipe et votre travail. Écrivez une description sous chaque photo.') ?></p>
    <div class="photo-grid">
      <?php foreach ($gallery as $shot): ?><article class="photo-item"><img src="<?= auth_h($shot['path']) ?>" alt="<?= auth_h($shot['caption']) ?>" loading="lazy">
        <form method="post" action="<?= auth_h($self) ?>" class="photo-caption"><?= $hidden('caption', 'gallery', ['photo_id' => $shot['id']]) ?><label for="caption-<?= (int)$shot['id'] ?>"><?= te('Description') ?></label><input id="caption-<?= (int)$shot['id'] ?>" name="caption" maxlength="120" value="<?= auth_h($shot['caption']) ?>"><button type="submit"><?= te('Enregistrer') ?></button></form>
        <?= $remove('gallery', (int)$shot['id']) ?></article><?php endforeach; ?>
      <?php if (count($gallery) < BUSINESS_MEDIA_GALLERY_MAX): ?><form class="photo-item photo-new" method="post" enctype="multipart/form-data" action="<?= auth_h($self) ?>"><?= $hidden('save', 'gallery') ?><label for="new-caption"><?= te('Description') ?></label><input id="new-caption" name="caption" maxlength="120" placeholder="<?= te('Exemple : notre salle') ?>"><?= $picker('Ajouter une photo') ?></form><?php endif; ?>
    </div>
  </section>

  <section class="pro-card" id="prestations"><h2><?= te('Photos de mes prestations') ?></h2>
    <?php if ($offers === []): ?><p class="pro-help"><?= te('Ajoutez d’abord vos prestations : chacune aura ici sa photo.') ?></p>
    <?php else: ?><div class="photo-grid"><?php foreach ($offers as $offer): ?><article class="photo-item"><?php if ($offer['path']): ?><img src="<?= auth_h($offer['path']) ?>" alt="" loading="lazy"><?php else: ?><div class="photo-empty"><?= te('Pas encore de photo') ?></div><?php endif; ?>
      <strong><?= auth_h((string)$offer['name']) ?></strong>
      <form method="post" enctype="multipart/form-data" action="<?= auth_h($self) ?>"><?= $hidden('save', $offer['kind'], ['offer_id' => $offer['id']]) . $picker($offer['path'] ? 'Changer la photo' : 'Choisir une photo') ?></form>
      <?= $offer['photo_id'] ? $remove($offer['kind'], (int)$offer['photo_id']) : '' ?></article><?php endforeach; ?></div><?php endif; ?>
    <p><a class="photo-link" href="<?= auth_h($trade['catalog']) ?>?business=<?= $id ?>"><?= te($trade['catalog_label']) ?> <?= pro_arrow() ?></a></p>
  </section>
</main>
<?php pro_page_end();
