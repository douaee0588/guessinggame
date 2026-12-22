<?php
declare(strict_types=1);

/**
 * Module 41 — Expériences (professionnel) : activités et séances.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/experiences.php';
require_once __DIR__ . '/exp_photos.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$errors = [];
$tour = $business ? exp_is_tour(module_business_type_key($db, $business['id'])) : false;
$tz = $business ? module_business_time_zone($db, $business['id']) : 'Africa/Casablanca';
$values = ['kind' => $tour ? 'tour' : 'cooking_class', 'duration_minutes' => $tour ? '1440' : '180', 'max_group' => $tour ? '12' : '8',
    'languages' => 'Français, Arabe'];

$editId = module_input($_POST, 'edit_id') ?? module_input($_GET, 'edit');
$editRow = $business ? module_edit_row($db, 'experiences', $business['id'], $editId) : null;
if ($editRow) $values = array_map('strval', $editRow);

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = module_choice($_POST, 'action', ['add', 'session', 'toggle'], '');
    $back = 'manage.php?business=' . rawurlencode($business['public_id']);
    try {
        module_require_post_csrf();
        if ($action === 'add') {
            $values = array_filter($_POST, 'is_string') + ($editRow ? [] : $values);
            $id = exp_add($db, $business['id'], $_POST, $editRow ? (int)$editRow['id'] : null);
            module_audit($db, (int)$user['id'], $business['id'], 'experience.added', 'experience', $id);
            module_save_photo($db, $business, 'experience', $id);
            module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Activité créée. Ajoutez maintenant ses séances.');
        } elseif ($action === 'session') {
            $id = exp_add_session($db, $business['id'], $tz, $_POST);
            module_audit($db, (int)$user['id'], $business['id'], 'experience.session_added', 'experience_session', $id);
            module_flash('notice', 'Séance ajoutée : les clients peuvent réserver.');
        } else {
            $id = module_post_id('experience_id') ?? throw new ModuleException('Activité introuvable.', 404);
            module_flash('notice', exp_toggle($db, $business['id'], $id));
            module_audit($db, (int)$user['id'], $business['id'], 'experience.toggled', 'experience', $id);
        }
        module_redirect_after_post($back);
    } catch (ModuleException $e) {
        if ($action !== 'add') { module_flash('error', $e->getMessage()); module_redirect_after_post($back); }
        $errors[] = $e->getMessage();
    }
}
$value = static fn(string $key): string => (string)($values[$key] ?? '');
$defaultStart = (new DateTimeImmutable('tomorrow ' . ($tour ? '08:00' : '10:00'), new DateTimeZone($tz)))->format('Y-m-d\TH:i');

module_page_start($tour ? 'Mes excursions' : 'Mes cours', ['business' => $business, 'businesses' => $businesses, 'icon' => $tour ? 'compass' : 'tajine',
    'subtitle' => 'Créez une activité, puis ouvrez des séances datées : les clients réservent leur place tout de suite.',
    'actions' => $business ? '<a class="module-button" href="#ajouter">' . module_icon('plus') . 'Nouvelle activité</a>' : '']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre entreprise dans le menu.') ?></section>
<?php else: $experiences = exp_list($db, $business['id'], false); ?>
  <?php if ($experiences === []): ?>
    <section class="module-card"><?= module_empty_state($tour ? 'compass' : 'tajine', 'Aucune activité', $tour ? 'Décrivez votre première excursion : durée, point de départ, ce qui est inclus.' : 'Décrivez votre premier cours : plats préparés, durée, taille du groupe.', ['Créer une activité', '#ajouter']) ?></section>
  <?php else: ?>
    <div class="module-favorites">
      <?php foreach ($experiences as $i => $e): $on = (int)$e['is_active'] === 1; [$kindLabel, $kindIcon] = EXP_KINDS[$e['kind']]; ?>
        <article class="module-favorite module-tone-<?= $i % 4 ?><?= $on ? '' : ' is-off' ?>" data-reveal>
          <?= module_offer_art(exp_activity_photo($tour ? 'desert_tours' : 'cooking_class', $e, $business['public_id']), $kindIcon, $kindLabel) ?>
          <div class="module-favorite-body">
            <div class="module-spread"><h2><?= module_h($e['title']) ?></h2><?= $on ? module_status((int)$e['upcoming'] . ' séance(s)', (int)$e['upcoming'] > 0 ? 'ok' : 'warn') : module_status('En pause', 'off') ?></div>
            <ul class="module-specs"><li><?= module_icon('clock') ?><?= module_h(exp_duration((int)$e['duration_minutes'])) ?></li><li><?= module_icon('users') ?><?= (int)$e['max_group'] ?> pers. max.</li><?php if ($e['languages']): ?><li><?= module_h($e['languages']) ?></li><?php endif; ?></ul>
            <p class="module-favorite-price"><?= module_h(module_format_money((string)$e['price_per_person'], (string)$e['currency'])) ?> <span class="module-meta">/ personne</span></p>
            <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="session"><input type="hidden" name="experience_id" value="<?= (int)$e['id'] ?>">
              <label class="module-sr-only" for="start-<?= (int)$e['id'] ?>">Date et heure de la séance</label>
              <input id="start-<?= (int)$e['id'] ?>" name="starts_at" type="datetime-local" required value="<?= module_h($defaultStart) ?>">
              <label class="module-sr-only" for="cap-<?= (int)$e['id'] ?>">Places</label>
              <input id="cap-<?= (int)$e['id'] ?>" name="capacity" type="number" min="1" max="200" value="<?= (int)$e['max_group'] ?>" class="module-input-narrow" title="Places">
              <button class="module-button module-button-small" type="submit"><?= module_icon('plus') ?>Séance</button></form>
            <form method="post" class="module-actions"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="experience_id" value="<?= (int)$e['id'] ?>">
              <?= module_edit_link($business, (int)$e['id']) ?>
              <button class="module-button module-button-small module-button-ghost" type="submit"><?= $on ? 'Mettre en pause' : 'Proposer de nouveau' ?></button></form>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <section class="module-card" id="ajouter">
    <h2><?= module_icon($editRow ? 'sliders' : 'plus') ?><?= $editRow ? 'Modifier la fiche' : 'Nouvelle activité' ?></h2>
    <?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="add"><?php if ($editRow): ?><input type="hidden" name="edit_id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
      <?= module_photo_field($editRow ? exp_activity_photo(module_business_type_key($db, $business['id']), $editRow, $business['public_id']) : null) ?>
      <div class="module-row">
        <div><label for="title">Titre</label><input id="title" name="title" maxlength="120" required value="<?= module_h($value('title')) ?>" placeholder="<?= $tour ? 'Nuit en bivouac à Merzouga' : 'Tajine, pain et thé à la menthe' ?>"></div>
        <div><label for="kind">Type</label><select id="kind" name="kind"><?php foreach (EXP_KINDS as $k => [$l]): ?><option value="<?= $k ?>" <?= $value('kind') === $k ? 'selected' : '' ?>><?= module_h($l) ?></option><?php endforeach; ?></select></div>
      </div>
      <label for="description">Description <span class="module-optional">(facultatif)</span></label>
      <textarea id="description" name="description" rows="3" maxlength="1000" placeholder="<?= $tour ? 'Départ en 4x4, balade à dos de dromadaire au coucher du soleil, dîner et nuit sous tente.' : 'Marché au souk avec la cheffe, préparation d’un tajine de poulet aux citrons confits, puis dégustation.' ?>"><?= module_h($value('description')) ?></textarea>
      <div class="module-row">
        <div><label for="duration_minutes">Durée (minutes)</label><input id="duration_minutes" name="duration_minutes" type="number" min="15" max="4320" step="15" required value="<?= module_h($value('duration_minutes')) ?>"></div>
        <div><label for="max_group">Personnes max. par séance</label><input id="max_group" name="max_group" type="number" min="1" max="200" required value="<?= module_h($value('max_group')) ?>"></div>
        <div><label for="price_per_person">Prix par personne (MAD)</label><input id="price_per_person" name="price_per_person" inputmode="decimal" required value="<?= module_h($value('price_per_person')) ?>" placeholder="<?= $tour ? '950' : '450' ?>"></div>
      </div>
      <div class="module-row">
        <div><label for="meeting_point">Point de rendez-vous</label><input id="meeting_point" name="meeting_point" maxlength="200" value="<?= module_h($value('meeting_point')) ?>" placeholder="<?= $tour ? 'Place centrale de Merzouga' : 'Riad, Derb Sidi Bouloukat, Marrakech' ?>"></div>
        <div><label for="languages">Langues</label><input id="languages" name="languages" maxlength="80" value="<?= module_h($value('languages')) ?>"></div>
      </div>
      <label for="includes">Inclus <span class="module-optional">(facultatif)</span></label>
      <input id="includes" name="includes" maxlength="500" value="<?= module_h($value('includes')) ?>" placeholder="<?= $tour ? 'Transport, dîner, nuit en tente, petit-déjeuner' : 'Ingrédients, tablier, recettes, repas' ?>">
      <label for="program">Programme heure par heure <span class="module-optional">(facultatif, une étape par ligne)</span></label>
      <textarea id="program" name="program" rows="6" maxlength="2000" placeholder="<?= $tour ? "08:00 — Départ de l’hôtel&#10;10:30 — Arrivée et visite avec le guide&#10;13:00 — Déjeuner au restaurant partenaire&#10;17:00 — Retour à l’hôtel" : "10:00 — Accueil et thé à la menthe&#10;10:30 — Courses au souk&#10;11:30 — Cuisine du plat&#10;13:30 — Repas tous ensemble" ?>"><?= module_h($value('program')) ?></textarea>
      <div class="module-row">
        <div><label for="partner_restaurant">Repas : restaurant partenaire <span class="module-optional">(facultatif)</span></label><input id="partner_restaurant" name="partner_restaurant" maxlength="200" value="<?= module_h($value('partner_restaurant')) ?>" placeholder="Restaurant berbère au bord de la rivière"></div>
        <div><label for="guide_info">Guide <span class="module-optional">(facultatif)</span></label><input id="guide_info" name="guide_info" maxlength="200" value="<?= module_h($value('guide_info')) ?>" placeholder="Guide local agréé, parle français et anglais"></div>
      </div>
      <?php if (!$tour): ?>
      <div class="module-row">
        <div><label for="level">Niveau <span class="module-optional">(facultatif)</span></label><input id="level" name="level" maxlength="40" list="levels" value="<?= module_h($value('level')) ?>" placeholder="Débutant"><datalist id="levels"><option value="Débutant"><option value="Tous niveaux"><option value="Confirmé"><option value="En famille, dès 6 ans"></datalist></div>
        <div><label for="recipes">Recettes apprises <span class="module-optional">(une par ligne)</span></label><textarea id="recipes" name="recipes" rows="3" maxlength="1000" placeholder="Tajine de poulet au citron&#10;Salade marocaine"><?= module_h($value('recipes')) ?></textarea></div>
      </div>
      <label class="module-check"><input type="checkbox" name="vegetarian_option" value="1" <?= $value('vegetarian_option') === '1' ? 'checked' : '' ?>> Une version végétarienne est possible</label>
      <?php endif; ?>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon($editRow ? 'check' : 'plus') ?><?= $editRow ? 'Enregistrer' : 'Créer l’activité' ?></button><?php if ($editRow): ?> <a class="module-button module-button-ghost" href="?business=<?= module_h($business['public_id']) ?>">Annuler</a><?php endif; ?></div>
    </form>
  </section>
<?php endif;
module_page_end();
