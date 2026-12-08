<?php
declare(strict_types=1);

/**
 * Module 14 — Écrire ou modifier un avis (client).
 * URL : modules/14-reviews/write.php?reservation=<uuid de la réservation>
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/reviews.php';

$user = module_require_user();
$db = auth_db();
$userId = (int)$user['id'];
$reservationId = module_input($_GET, 'reservation') ?? module_input($_POST, 'reservation') ?? '';
$errors = [];
$values = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = $_POST;
    try {
        module_require_post_csrf();
        if (!auth_rate_allowed('review-write-user', (string)$userId, 20, 60)) throw new ModuleException('Trop de tentatives. Réessayez dans une heure.', 429);
        [, $created] = module_transaction($db, static function (PDO $db) use ($userId, $reservationId): array {
            $result = reviews_save($db, $userId, $reservationId, $_POST);
            $businessId = (int)$db->query('SELECT business_id FROM reviews WHERE public_id = ' . $db->quote($result[0]))->fetchColumn();
            reviews_refresh_marketplace_rating($db, $businessId);
            return $result;
        });
        module_flash('notice', $created ? 'Merci ! Votre avis est publié.' : 'Votre avis a été modifié.');
        module_redirect_after_post('mine.php');
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
}

// Vérifie l'éligibilité (sans verrou) pour afficher le bon message.
try {
    $reservation = module_transaction($db, static fn(PDO $db) => reviews_lock_eligible_reservation($db, $userId, $reservationId));
} catch (ModuleException $e) {
    synkra_render_status_page($e->httpStatus === 404 ? 404 : 422, 'Avis impossible', $e->getMessage(),
        [['label' => 'Mes avis', 'href' => 'mine.php']]);
}
$existing = reviews_for_reservation($db, $userId, $reservationId);
if ($existing && (int)$existing['editable'] !== 1) {
    synkra_render_status_page(422, 'Avis déjà publié', 'Cet avis ne peut plus être modifié.', [['label' => 'Mes avis', 'href' => 'mine.php']]);
}
if ($values === [] && $existing) $values = $existing;
$value = static fn(string $key): string => is_scalar($values[$key] ?? null) ? (string)$values[$key] : '';

module_page_start($existing ? 'Modifier mon avis' : 'Donner mon avis', ['area' => 'client', 'icon' => 'star',
    'back' => ['Mes avis', 'mine.php'], 'eyebrow' => $reservation['business_name'],
    'subtitle' => $reservation['resource_name'] . ' · ' . module_format_datetime($reservation['ends_at'] ?? null, 'Africa/Casablanca', false)]);
?>
<?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<form method="post" class="module-card module-form module-review-form">
  <?= module_form_tokens() ?>
  <input type="hidden" name="reservation" value="<?= module_h($reservation['public_id']) ?>">

  <fieldset class="module-fieldset module-rating-block">
    <legend class="module-label">Votre note <span aria-hidden="true">*</span></legend>
    <div class="module-rating">
      <?php for ($i = 5; $i >= 1; $i--): ?>
        <input type="radio" id="rating-<?= $i ?>" name="rating" value="<?= $i ?>" required <?= $value('rating') === (string)$i ? 'checked' : '' ?>>
        <label for="rating-<?= $i ?>" title="<?= $i ?> sur 5">★<span class="module-sr-only"><?= $i ?> sur 5</span></label>
      <?php endfor; ?>
    </div>
    <p class="module-rating-words" aria-hidden="true"><span>Décevant</span><span>Moyen</span><span>Bien</span><span>Très bien</span><span>Exceptionnel</span></p>
  </fieldset>

  <div class="module-row">
    <?php foreach (['rating_cleanliness' => 'Propreté', 'rating_comfort' => 'Confort', 'rating_value' => 'Rapport qualité-prix'] as $key => $label): ?>
      <div><label for="<?= $key ?>"><?= $label ?> <span class="module-optional">(facultatif)</span></label>
        <select id="<?= $key ?>" name="<?= $key ?>"><option value="">—</option>
          <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $value($key) === (string)$i ? 'selected' : '' ?>><?= str_repeat('★', $i) ?> (<?= $i ?>/5)</option><?php endfor; ?>
        </select></div>
    <?php endforeach; ?>
  </div>

  <div><label for="title">Titre <span class="module-optional">(facultatif)</span></label>
    <input id="title" name="title" type="text" maxlength="<?= REVIEW_TITLE_MAX ?>" value="<?= module_h($value('title')) ?>" placeholder="En une phrase…"></div>
  <div><label for="body">Votre expérience <span class="module-optional">(facultatif)</span></label>
    <textarea id="body" name="body" maxlength="<?= REVIEW_BODY_MAX ?>" data-counter placeholder="Ce que vous avez aimé, ce qui pourrait être amélioré…"><?= module_h($value('body')) ?></textarea>
    <p class="module-hint">Votre avis sera public avec votre prénom et l’initiale de votre nom. Vous pourrez le modifier pendant <?= REVIEW_EDIT_WINDOW_DAYS ?> jours.</p></div>

  <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('send') ?><?= $existing ? 'Enregistrer' : 'Publier mon avis' ?></button>
    <a class="module-button module-button-ghost" href="mine.php">Annuler</a></div>
</form>
<?php
module_page_end();
