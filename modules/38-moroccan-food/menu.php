<?php
declare(strict_types=1);

/**
 * Module 38 — Cuisine marocaine (cuisine) : carte, import des classiques et réglages.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/moroccan_food.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$errors = [];
$values = ['category' => 'tajine', 'serves' => '1', 'spice_level' => '0', 'min_notice_hours' => '0'];

$editId = module_input($_POST, 'edit_id') ?? module_input($_GET, 'edit');
$editRow = $business ? module_edit_row($db, 'food_dishes', $business['id'], $editId) : null;
if ($editRow) $values = array_map('strval', $editRow);

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = module_choice($_POST, 'action', ['add_dish', 'import', 'toggle', 'price', 'composition', 'settings'], '');
    $back = 'menu.php?business=' . rawurlencode($business['public_id']);
    try {
        module_require_post_csrf();
        if ($action === 'add_dish') {
            $values = array_filter($_POST, 'is_string') + ($editRow ? [] : $values);
            foreach (['allergens', 'health_flags'] as $set) $values[$set] = implode(',', array_filter((array)($_POST[$set] ?? []), 'is_string'));
            $id = module_transaction($db, static fn(PDO $db) => food_add_dish($db, $business['id'], $_POST, $editRow ? (int)$editRow['id'] : null));
            module_save_photo($db, $business, 'dish', $id);
            module_audit($db, (int)$user['id'], $business['id'], 'food.dish_added', 'food_dish', $id);
            module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Plat ajouté à votre carte.');
            $back .= '#carte';
        } elseif ($action === 'import') {
            $count = module_transaction($db, static fn(PDO $db) => food_import_catalog($db, $business['id'], (array)($_POST['slugs'] ?? [])));
            module_audit($db, (int)$user['id'], $business['id'], 'food.catalog_imported', 'business', $business['id'], ['count' => $count]);
            module_flash('notice', $count . ' plat(s) ajouté(s). Ajustez les prix si besoin.');
            $back .= '#carte';
        } elseif ($action === 'toggle' || $action === 'price') {
            $id = module_post_id('dish_id') ?? throw new ModuleException('Plat introuvable.', 404);
            $message = food_update_dish($db, $business['id'], $id, $action === 'price' ? ['price' => module_input($_POST, 'price') ?? ''] : []);
            module_audit($db, (int)$user['id'], $business['id'], 'food.dish_' . $action, 'food_dish', $id);
            module_flash('notice', $message);
            $back .= '#carte';
        } elseif ($action === 'composition') {
            $id = module_post_id('dish_id') ?? throw new ModuleException('Plat introuvable.', 404);
            food_update_composition($db, $business['id'], $id, $_POST);
            module_audit($db, (int)$user['id'], $business['id'], 'food.dish_composition', 'food_dish', $id);
            module_flash('notice', 'Composition enregistrée : les clients voient les allergènes et les conseils santé de ce plat.');
            $back .= '#carte';
        } elseif ($action === 'settings') {
            food_save_settings($db, $business['id'], $_POST);
            module_audit($db, (int)$user['id'], $business['id'], 'food.settings_saved', 'business', $business['id']);
            module_flash('notice', 'Réglages enregistrés.');
        } else {
            throw new ModuleException('Action inconnue.');
        }
        module_redirect_after_post($back);
    } catch (ModuleException $e) {
        if ($action !== 'add_dish') { module_flash('error', $e->getMessage()); module_redirect_after_post($back); }
        $errors[] = $e->getMessage();
    }
}
$value = static fn(string $key): string => (string)($values[$key] ?? '');

module_page_start('Ma carte', ['business' => $business, 'businesses' => $businesses, 'icon' => 'tajine', 'styles' => ['css/food-health.css?v=chaouen4'],
    'subtitle' => 'Vos plats traditionnels, vos prix et la façon dont vos clients commandent.',
    'actions' => $business ? '<a class="module-button" href="#ajouter">' . module_icon('plus') . 'Nouveau plat</a>' : '']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre cuisine dans le menu.') ?></section>
<?php else:
    $menu = food_menu($db, $business['id'], false);
    $settings = food_settings($db, $business['id']);
    $missing = food_catalog_missing($db, $business['id']);
    $currency = (string)$settings['currency'];
    $count = array_sum(array_map('count', $menu)); ?>

  <?php if ((int)$settings['is_open'] !== 1): ?>
    <p class="module-flash module-flash-error" role="status"><?= module_icon('ban') ?>Les commandes sont suspendues : vos clients voient la carte mais ne peuvent pas commander.</p>
  <?php endif; ?>

  <section class="module-card" id="carte">
    <div class="module-card-head"><h2><?= module_icon('utensils') ?>Votre carte</h2><span class="module-meta"><?= $count ?> plat(s)</span></div>
    <?php if ($menu === []): ?>
      <?= module_empty_state('tajine', 'Votre carte est vide', 'Ajoutez vos plats, ou importez les grands classiques marocains en un clic juste en dessous.', ['Importer les classiques', '#classiques']) ?>
    <?php else: foreach ($menu as $category => $dishes): ?>
      <div class="module-menu-section">
        <h3><?= module_h(FOOD_CATEGORIES[$category]) ?> <span class="module-chip"><?= count($dishes) ?></span></h3>
        <ul class="module-dishes">
          <?php foreach ($dishes as $dish): $on = (int)$dish['is_available'] === 1; ?>
            <?php $photo = business_media_offer('dish', $dish['id']) ?? food_dish_photo((string)$dish['name'], $business['public_id']); ?>
            <li class="module-dish<?= $photo ? ' has-photo' : '' ?>">
              <?php if ($photo): ?><img class="module-dish-photo" src="<?= module_h(module_url($photo)) ?>" alt="" loading="lazy" width="96" height="96"><?php endif; ?>
              <div>
                <h4><?= module_h($dish['name']) ?> <?= $on ? '' : module_status('Épuisé', 'off') ?></h4>
                <?php if ($dish['description']): ?><p class="module-meta"><?= module_h($dish['description']) ?></p><?php endif; ?>
                <?= food_badges($dish) ?>
                <details class="food-edit"<?= trim((string)$dish['ingredients']) === '' ? ' open' : '' ?>>
                  <summary><?= trim((string)$dish['ingredients']) === '' ? 'Composition à renseigner' : 'Composition, allergènes et repères santé' ?></summary>
                  <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="composition"><input type="hidden" name="dish_id" value="<?= (int)$dish['id'] ?>">
                    <?= food_composition_fields_html($dish, 'd' . (int)$dish['id'] . '-') ?>
                    <div class="module-actions"><button class="module-button module-button-small" type="submit"><?= module_icon('check') ?>Enregistrer</button></div>
                  </form>
                </details>
              </div>
              <div class="module-stack">
                <?= module_edit_link($business, (int)$dish['id']) ?>
                <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="price"><input type="hidden" name="dish_id" value="<?= (int)$dish['id'] ?>">
                  <label class="module-sr-only" for="price-<?= (int)$dish['id'] ?>">Prix de <?= module_h($dish['name']) ?></label>
                  <input id="price-<?= (int)$dish['id'] ?>" name="price" inputmode="decimal" size="6" value="<?= module_h(number_format((float)$dish['price'], 2, '.', '')) ?>">
                  <button class="module-button module-button-small module-button-light" type="submit">OK</button></form>
                <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="dish_id" value="<?= (int)$dish['id'] ?>">
                  <button class="module-button module-button-small module-button-ghost" type="submit"><?= $on ? 'Marquer épuisé' : 'Remettre en vente' ?></button></form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; endif; ?>
  </section>

  <?php if ($missing !== []): ?>
  <section class="module-card" id="classiques">
    <h2><?= module_icon('sparkle') ?>Importer les classiques marocains</h2>
    <p class="module-meta">Des recettes déjà décrites, avec un prix suggéré en MAD. Cochez celles que vous cuisinez : vous pourrez changer les prix ensuite.</p>
    <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="import">
      <ul class="module-dishes">
        <?php foreach ($missing as $dish): ?>
          <li class="module-dish">
            <label class="module-check"><input type="checkbox" name="slugs[]" value="<?= module_h($dish['slug']) ?>">
              <span><strong><?= module_h($dish['name']) ?></strong> <span class="module-meta">· <?= module_h(FOOD_CATEGORIES[$dish['category']]) ?></span><br>
              <span class="module-meta"><?= module_h($dish['description']) ?></span></span></label>
            <span class="module-dish-price"><?= module_h(module_format_money((string)$dish['suggested_price'], 'MAD')) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('plus') ?>Ajouter à ma carte</button></div>
    </form>
  </section>
  <?php endif; ?>

  <div class="module-two">
    <section class="module-card" id="ajouter">
      <h2><?= module_icon($editRow ? 'sliders' : 'plus') ?><?= $editRow ? 'Modifier la fiche' : 'Nouveau plat' ?></h2>
      <?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="add_dish"><?php if ($editRow): ?><input type="hidden" name="edit_id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
      <?= module_photo_field($editRow ? (business_media_offer('dish', $editRow['id']) ?? food_dish_photo((string)$editRow['name'], $business['public_id'])) : null) ?>
        <div class="module-row">
          <div><label for="name">Nom</label><input id="name" name="name" maxlength="120" required value="<?= module_h($value('name')) ?>" placeholder="Tajine de poisson à la chermoula"></div>
          <div><label for="category">Catégorie</label><select id="category" name="category"><?php foreach (FOOD_CATEGORIES as $k => $l): ?><option value="<?= $k ?>" <?= $value('category') === $k ? 'selected' : '' ?>><?= module_h($l) ?></option><?php endforeach; ?></select></div>
        </div>
        <label for="description">Description <span class="module-optional">(facultatif)</span></label>
        <textarea id="description" name="description" rows="2" maxlength="500" data-counter><?= module_h($value('description')) ?></textarea>
        <div class="module-row">
          <div><label for="price">Prix (<?= module_h($currency) ?>)</label><input id="price" name="price" inputmode="decimal" required value="<?= module_h($value('price')) ?>"></div>
          <div><label for="serves">Pour combien de personnes</label><input id="serves" name="serves" type="number" min="1" max="100" value="<?= module_h($value('serves')) ?>"></div>
          <div><label for="region">Région <span class="module-optional">(facultatif)</span></label><input id="region" name="region" maxlength="60" value="<?= module_h($value('region')) ?>" placeholder="Essaouira"></div>
        </div>
        <div class="module-row">
          <div><label for="spice_level">Épices</label><select id="spice_level" name="spice_level"><?php foreach (FOOD_SPICE as $k => $l): ?><option value="<?= $k ?>" <?= $value('spice_level') === (string)$k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
          <div><label for="min_notice_hours">À commander à l’avance (heures)</label><input id="min_notice_hours" name="min_notice_hours" type="number" min="0" max="168" value="<?= module_h($value('min_notice_hours')) ?>"></div>
        </div>
        <label class="module-check"><input type="checkbox" name="is_vegetarian" value="1" <?= $value('is_vegetarian') === '1' ? 'checked' : '' ?>> Végétarien</label>
        <div class="module-row">
          <div><label for="day_of_week">Plat du jour <span class="module-optional">(facultatif)</span></label><select id="day_of_week" name="day_of_week"><option value="">Tous les jours</option><?php foreach (FOOD_DAYS as $k => $l): ?><option value="<?= $k ?>" <?= $value('day_of_week') === (string)$k ? 'selected' : '' ?>>Le <?= $l ?></option><?php endforeach; ?></select></div>
        </div>
        <label class="module-check"><input type="checkbox" name="is_formula" value="1" <?= $value('is_formula') === '1' ? 'checked' : '' ?>> Formule complète (entrée, plat, dessert, boisson : détaillez-la dans la description)</label>
        <?= food_composition_fields_html($values, 'new-') ?>
        <div class="module-actions"><button class="module-button" type="submit"><?= module_icon($editRow ? 'check' : 'plus') ?><?= $editRow ? 'Enregistrer' : 'Ajouter' ?></button><?php if ($editRow): ?> <a class="module-button module-button-ghost" href="?business=<?= module_h($business['public_id']) ?>">Annuler</a><?php endif; ?></div>
      </form>
    </section>

    <section class="module-card">
      <h2><?= module_icon('sliders') ?>Réglages des commandes</h2>
      <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="settings">
        <label class="module-check"><input type="checkbox" name="is_open" value="1" <?= (int)$settings['is_open'] === 1 ? 'checked' : '' ?>> J’accepte les commandes en ce moment</label>
        <fieldset class="module-fieldset module-form-spaced"><legend class="module-meta">Façons de commander</legend>
          <label class="module-check"><input type="checkbox" name="accepts_delivery" value="1" <?= (int)$settings['accepts_delivery'] === 1 ? 'checked' : '' ?>> Livraison</label>
          <label class="module-check"><input type="checkbox" name="accepts_pickup" value="1" <?= (int)$settings['accepts_pickup'] === 1 ? 'checked' : '' ?>> À emporter</label>
          <label class="module-check"><input type="checkbox" name="accepts_events" value="1" <?= (int)$settings['accepts_events'] === 1 ? 'checked' : '' ?>> Événements (fêtes, mariages, ftour…)</label>
        </fieldset>
        <div class="module-row">
          <div><label for="delivery_fee">Frais de livraison</label><input id="delivery_fee" name="delivery_fee" inputmode="decimal" value="<?= module_h((string)$settings['delivery_fee']) ?>"></div>
          <div><label for="free_delivery_from">Offerte dès <span class="module-optional">(facultatif)</span></label><input id="free_delivery_from" name="free_delivery_from" inputmode="decimal" value="<?= module_h((string)($settings['free_delivery_from'] ?? '')) ?>"></div>
          <div><label for="min_order_amount">Commande minimum</label><input id="min_order_amount" name="min_order_amount" inputmode="decimal" value="<?= module_h((string)$settings['min_order_amount']) ?>"></div>
        </div>
        <div class="module-row">
          <div><label for="prep_minutes">Préparation (minutes)</label><input id="prep_minutes" name="prep_minutes" type="number" min="10" max="600" required value="<?= (int)$settings['prep_minutes'] ?>"></div>
          <div><label for="delivery_minutes">Livraison (minutes, en moyenne)</label><input id="delivery_minutes" name="delivery_minutes" type="number" min="5" max="240" value="<?= module_h((string)($settings['delivery_minutes'] ?? '')) ?>"></div>
          <div><label for="event_min_notice_hours">Événement : délai (heures)</label><input id="event_min_notice_hours" name="event_min_notice_hours" type="number" min="0" max="720" required value="<?= (int)$settings['event_min_notice_hours'] ?>"></div>
          <div><label for="event_min_guests">Événement : invités min.</label><input id="event_min_guests" name="event_min_guests" type="number" min="1" max="2000" required value="<?= (int)$settings['event_min_guests'] ?>"></div>
        </div>
        <label for="delivery_area">Zone de livraison <span class="module-optional">(affichée aux clients)</span></label>
        <input id="delivery_area" name="delivery_area" maxlength="255" value="<?= module_h((string)($settings['delivery_area'] ?? '')) ?>" placeholder="Fès médina, Ville nouvelle, Agdal">
        <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('check') ?>Enregistrer</button></div>
      </form>
    </section>
  </div>
<?php endif;
module_page_end();
