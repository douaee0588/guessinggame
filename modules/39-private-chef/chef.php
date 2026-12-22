<?php
declare(strict_types=1);

/**
 * Module 39 — Chef à domicile (chef) : profil, menus et jours de repos.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/private_chef.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$errors = [];
$values = ['cuisine' => 'moroccan', 'min_guests' => '2', 'includes_groceries' => '1'];

$editId = module_input($_POST, 'edit_id') ?? module_input($_GET, 'edit');
$editRow = $business ? module_edit_row($db, 'chef_menus', $business['id'], $editId) : null;
$dishRow = $business ? module_edit_row($db, 'chef_dishes', $business['id'], module_input($_POST, 'dish_edit_id') ?? module_input($_GET, 'dish')) : null;
if ($editRow) $values = array_map('strval', $editRow);

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = module_choice($_POST, 'action', ['profile', 'add_menu', 'toggle_menu', 'block', 'unblock', 'add_dish', 'toggle_dish'], '');
    $back = 'chef.php?business=' . rawurlencode($business['public_id']);
    try {
        module_require_post_csrf();
        if ($action === 'add_menu') {
            $values = array_filter($_POST, 'is_string') + ($editRow ? [] : $values);
            $id = chef_add_menu($db, $business['id'], $_POST, $editRow ? (int)$editRow['id'] : null);
            module_audit($db, (int)$user['id'], $business['id'], 'chef.menu_added', 'chef_menu', $id);
            module_save_photo($db, $business, 'menu', $id);
            module_flash('notice', $editRow ? 'Fiche modifiée : les clients voient le changement tout de suite.' : 'Menu ajouté : il est visible par les clients.');
            $back .= '#menus';
        } elseif ($action === 'toggle_menu') {
            $id = module_post_id('menu_id') ?? throw new ModuleException('Menu introuvable.', 404);
            $active = chef_toggle_menu($db, $business['id'], $id);
            module_flash('notice', $active ? 'Menu de nouveau proposé.' : 'Menu masqué aux clients.');
            $back .= '#menus';
        } elseif ($action === 'add_dish') {
            $id = chef_add_dish($db, $business['id'], $_POST, $dishRow ? (int)$dishRow['id'] : null);
            module_save_photo($db, $business, 'chef_dish', $id);
            module_flash('notice', $dishRow ? 'Plat modifié.' : 'Plat ajouté : il s’affiche avec sa photo et sa composition.');
            $back .= '#plats';
        } elseif ($action === 'toggle_dish') {
            chef_toggle_dish($db, $business['id'], module_post_id('dish_id') ?? throw new ModuleException('Plat introuvable.', 404));
            module_flash('notice', 'Plat mis à jour.');
            $back .= '#plats';
        } elseif ($action === 'profile') {
            chef_save_profile($db, $business['id'], $_POST);
            module_audit($db, (int)$user['id'], $business['id'], 'chef.profile_saved', 'business', $business['id']);
            module_flash('notice', 'Profil enregistré.');
        } elseif ($action === 'block') {
            chef_block_day($db, $business['id'], $_POST);
            module_flash('notice', 'Jour bloqué : personne ne pourra réserver ce jour-là.');
            $back .= '#repos';
        } elseif ($action === 'unblock') {
            chef_unblock_day($db, $business['id'], module_input($_POST, 'day') ?? '');
            module_flash('notice', 'Jour de nouveau disponible.');
            $back .= '#repos';
        } else {
            throw new ModuleException('Action inconnue.');
        }
        module_redirect_after_post($back);
    } catch (ModuleException $e) {
        if ($action !== 'add_menu') { module_flash('error', $e->getMessage()); module_redirect_after_post($back); }
        $errors[] = $e->getMessage();
    }
}
$value = static fn(string $key): string => (string)($values[$key] ?? '');

module_page_start('Mon activité de chef', ['business' => $business, 'businesses' => $businesses, 'icon' => 'chef',
    'subtitle' => 'Votre présentation, vos menus et vos disponibilités.',
    'actions' => $business ? '<a class="module-button" href="#nouveau-menu">' . module_icon('plus') . 'Nouveau menu</a>' : '']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre activité dans le menu.') ?></section>
<?php else:
    $profile = chef_profile($db, $business['id']);
    $menus = chef_menus($db, $business['id'], false);
    $menuPhotos = chef_menu_photo_map($db);
    $blocked = chef_blocked_days($db, $business['id']);
    $currency = (string)$profile['currency']; ?>

  <section class="module-card" id="menus">
    <div class="module-card-head"><h2><?= module_icon('utensils') ?>Vos menus</h2><span class="module-meta"><?= count($menus) ?> menu(s)</span></div>
    <?php if ($menus === []): ?>
      <?= module_empty_state('chef', 'Aucun menu', 'Créez votre premier menu : les clients réservent un menu, une date et un nombre d’invités.', ['Créer un menu', '#nouveau-menu']) ?>
    <?php else: ?>
      <div class="module-favorites">
        <?php foreach ($menus as $i => $menu): $on = (int)$menu['is_active'] === 1; ?>
          <article class="module-favorite module-tone-<?= $i % 4 ?><?= $on ? '' : ' is-off' ?>" data-reveal>
            <?= module_offer_art($menuPhotos[$menu['public_id']] ?? business_media_offer('menu', $menu['id']), 'chef', CHEF_CUISINES[$menu['cuisine']]) ?>
            <div class="module-favorite-body">
              <div class="module-spread"><h2><?= module_h($menu['title']) ?></h2><?= $on ? module_status('Proposé', 'ok') : module_status('Masqué', 'off') ?></div>
              <?php if ($menu['description']): ?><p class="module-meta"><?= module_h($menu['description']) ?></p><?php endif; ?>
              <ol class="module-courses"><?php foreach (explode("\n", (string)$menu['courses']) as $course): ?><li><?= module_h($course) ?></li><?php endforeach; ?></ol>
              <ul class="module-specs">
                <li><?= module_icon('users') ?>dès <?= (int)$menu['min_guests'] ?> invités</li>
                <?php if ((int)$menu['includes_groceries'] === 1): ?><li><?= module_icon('cart') ?>Courses comprises</li><?php endif; ?>
                <?php if ((int)$menu['includes_service'] === 1): ?><li><?= module_icon('sparkle') ?>Service à table</li><?php endif; ?>
              </ul>
              <div class="module-spread">
                <span class="module-favorite-price"><?= module_h(module_format_money((string)$menu['price_per_guest'], $currency)) ?> <span class="module-meta">/ invité</span></span>
                <?= module_edit_link($business, (int)$menu['id'], 'nouveau-menu') ?>
                <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="toggle_menu"><input type="hidden" name="menu_id" value="<?= (int)$menu['id'] ?>">
                  <button class="module-button module-button-small module-button-light" type="submit"><?= $on ? 'Masquer' : 'Proposer' ?></button></form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <div class="module-two">
    <section class="module-card" id="nouveau-menu">
      <h2><?= module_icon($editRow ? 'sliders' : 'plus') ?><?= $editRow ? 'Modifier la fiche' : 'Nouveau menu' ?></h2>
      <?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="add_menu"><?php if ($editRow): ?><input type="hidden" name="edit_id" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
      <?= module_photo_field($editRow ? business_media_offer('menu', $editRow['id']) : null) ?>
        <div class="module-row">
          <div><label for="title">Nom du menu</label><input id="title" name="title" maxlength="120" required value="<?= module_h($value('title')) ?>" placeholder="Dîner fassi"></div>
          <div><label for="cuisine">Cuisine</label><select id="cuisine" name="cuisine"><?php foreach (CHEF_CUISINES as $k => $l): ?><option value="<?= $k ?>" <?= $value('cuisine') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        </div>
        <label for="description">En quelques mots <span class="module-optional">(facultatif)</span></label>
        <input id="description" name="description" maxlength="500" value="<?= module_h($value('description')) ?>" placeholder="Les recettes de la médina, servies comme à la maison">
        <label for="courses">Plats (un par ligne)</label>
        <textarea id="courses" name="courses" rows="5" required maxlength="3000" placeholder="Assortiment de salades marocaines&#10;Pastilla au pigeon&#10;Tajine d’agneau aux coings&#10;Orange à la cannelle et cornes de gazelle"><?= module_h($value('courses')) ?></textarea>
        <div class="module-row">
          <div><label for="price_per_guest">Prix par invité (<?= module_h($currency) ?>)</label><input id="price_per_guest" name="price_per_guest" inputmode="decimal" required value="<?= module_h($value('price_per_guest')) ?>" placeholder="350"></div>
          <div><label for="min_guests_menu">Invités minimum</label><input id="min_guests_menu" name="min_guests" type="number" min="1" max="1000" value="<?= module_h($value('min_guests')) ?>"></div>
        </div>
        <label class="module-check"><input type="checkbox" name="includes_groceries" value="1" <?= $value('includes_groceries') === '1' ? 'checked' : '' ?>> Courses comprises</label>
        <label class="module-check"><input type="checkbox" name="includes_service" value="1" <?= $value('includes_service') === '1' ? 'checked' : '' ?>> Service à table et vaisselle</label>
        <label class="module-check"><input type="checkbox" name="includes_cleanup" value="1" <?= $value('includes_cleanup') === '1' ? 'checked' : '' ?>> Rangement de la cuisine après le repas</label>
        <div class="module-actions"><button class="module-button" type="submit"><?= module_icon($editRow ? 'check' : 'plus') ?><?= $editRow ? 'Enregistrer' : 'Ajouter le menu' ?></button><?php if ($editRow): ?> <a class="module-button module-button-ghost" href="?business=<?= module_h($business['public_id']) ?>">Annuler</a><?php endif; ?></div>
      </form>
    </section>

    <section class="module-card">
      <h2><?= module_icon('chef') ?>Votre profil</h2>
      <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="profile">
        <label class="module-check"><input type="checkbox" name="is_accepting" value="1" <?= (int)$profile['is_accepting'] === 1 ? 'checked' : '' ?>> J’accepte de nouvelles réservations</label>
        <label for="headline">Accroche</label>
        <input id="headline" name="headline" maxlength="160" value="<?= module_h((string)$profile['headline']) ?>" placeholder="Cuisine marocaine de fête, 12 ans en riad">
        <label for="bio">Présentation</label>
        <textarea id="bio" name="bio" rows="4" maxlength="2000" data-counter><?= module_h((string)$profile['bio']) ?></textarea>
        <div class="module-row">
          <div><label for="specialties">Spécialités</label><input id="specialties" name="specialties" maxlength="255" value="<?= module_h((string)$profile['specialties']) ?>" placeholder="Pastilla, méchoui, pâtisserie fine"></div>
          <div><label for="cities_served">Villes</label><input id="cities_served" name="cities_served" maxlength="255" value="<?= module_h((string)$profile['cities_served']) ?>" placeholder="Casablanca, Rabat, Mohammedia"></div>
        </div>
        <div class="module-row">
          <div><label for="diets">Régimes acceptés <span class="module-optional">(séparés par des virgules)</span></label><input id="diets" name="diets" maxlength="255" value="<?= module_h((string)($profile['diets'] ?? '')) ?>" placeholder="Végétarien, sans gluten, spécial diabétique"></div>
          <div><label for="tasting">Dégustation <span class="module-optional">(facultatif)</span></label><input id="tasting" name="tasting" maxlength="255" value="<?= module_h((string)($profile['tasting'] ?? '')) ?>" placeholder="Avant un mariage : dégustation pour 2 — 400 MAD, déduite"></div>
        </div>
        <label for="extras">Options en plus <span class="module-optional">(une par ligne, avec le prix)</span></label>
        <textarea id="extras" name="extras" rows="4" maxlength="1500" placeholder="Serveur en tenue traditionnelle — 300 MAD&#10;Vaisselle traditionnelle — 400 MAD&#10;Décoration de la table — 500 MAD"><?= module_h((string)($profile['extras'] ?? '')) ?></textarea>
        <div class="module-row">
          <div><label for="min_guests">Invités min.</label><input id="min_guests" name="min_guests" type="number" min="1" max="1000" required value="<?= (int)$profile['min_guests'] ?>"></div>
          <div><label for="max_guests">Invités max.</label><input id="max_guests" name="max_guests" type="number" min="1" max="1000" required value="<?= (int)$profile['max_guests'] ?>"></div>
          <div><label for="travel_fee">Déplacement</label><input id="travel_fee" name="travel_fee" inputmode="decimal" value="<?= module_h((string)$profile['travel_fee']) ?>"></div>
        </div>
        <div class="module-row">
          <div><label for="min_notice_days">Réserver au moins (jours avant)</label><input id="min_notice_days" name="min_notice_days" type="number" min="0" max="60" required value="<?= (int)$profile['min_notice_days'] ?>"></div>
          <div><label for="max_events_per_day">Prestations par jour</label><input id="max_events_per_day" name="max_events_per_day" type="number" min="1" max="5" required value="<?= (int)$profile['max_events_per_day'] ?>"></div>
        </div>
        <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('check') ?>Enregistrer</button></div>
      </form>
    </section>
  </div>

  <section class="module-card" id="plats">
    <h2><?= module_icon('utensils') ?>Mes plats</h2>
    <p class="module-hint">Vos plats avec leur photo et leur composition. Écrivez le nom du plat au début d’une ligne de menu : sa photo s’y affiche.</p>
    <?php $myDishes = chef_dishes($db, $business['id'], false); ?>
    <?php if ($myDishes !== []): ?><ul class="module-chef-dishes is-manage">
      <?php foreach ($myDishes as $dish): ?><li class="<?= (int)$dish['is_active'] === 1 ? '' : 'is-off' ?>"><?php if ($dish['photo_path']): ?><img src="<?= module_h(module_url((string)$dish['photo_path'])) ?>" alt="" loading="lazy"><?php endif; ?>
        <div><strong><?= module_h((string)$dish['name']) ?></strong><?php if ($dish['composition']): ?><span class="module-meta"><?= module_h((string)$dish['composition']) ?></span><?php endif; ?>
          <?= module_edit_link($business, (int)$dish['id'], 'plat', 'dish') ?>
          <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="toggle_dish"><input type="hidden" name="dish_id" value="<?= (int)$dish['id'] ?>"><button class="module-button module-button-small module-button-ghost" type="submit"><?= (int)$dish['is_active'] === 1 ? 'Masquer' : 'Afficher' ?></button></form></div></li>
      <?php endforeach; ?></ul><?php endif; ?>
    <form method="post" enctype="multipart/form-data" id="plat" class="module-form module-form-spaced"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="add_dish"><?php if ($dishRow): ?><input type="hidden" name="dish_edit_id" value="<?= (int)$dishRow['id'] ?>"><?php endif; ?>
      <h3><?= $dishRow ? 'Modifier le plat' : 'Ajouter un plat' ?></h3>
      <?= module_photo_field($dishRow ? business_media_offer('chef_dish', $dishRow['id']) ?? $dishRow['photo_path'] : null, 'dish-photo') ?>
      <div class="module-row">
        <div><label for="dish_name">Nom du plat</label><input id="dish_name" name="dish_name" maxlength="120" required value="<?= module_h((string)($dishRow['name'] ?? '')) ?>" placeholder="Pastilla au poulet et aux amandes"></div>
        <?php if (business_media_uses_library($business['public_id'])): ?><div><label for="photo_path">Ou une photo de SYNKRA</label><select id="photo_path" name="photo_path"><option value="">Sans photo</option><?php foreach (chef_dish_photo_options() as $ph): ?><option value="<?= module_h($ph) ?>"<?= ($dishRow['photo_path'] ?? '') === $ph ? ' selected' : '' ?>><?= module_h(basename($ph, '.webp')) ?></option><?php endforeach; ?></select></div><?php endif; ?>
      </div>
      <label for="composition">Composition</label>
      <input id="composition" name="composition" maxlength="500" value="<?= module_h((string)($dishRow['composition'] ?? '')) ?>" placeholder="Feuilles croustillantes, poulet, amandes, cannelle">
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('check') ?><?= $dishRow ? 'Enregistrer' : 'Ajouter le plat' ?></button></div>
    </form>
  </section>

  <section class="module-card" id="repos">
    <h2><?= module_icon('calendar') ?>Jours de repos</h2>
    <form method="post" class="module-filters"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="block">
      <div><label for="day">Date</label><input id="day" name="day" type="date" required min="<?= gmdate('Y-m-d') ?>"></div>
      <div><label for="reason">Motif <span class="module-optional">(privé)</span></label><input id="reason" name="reason" maxlength="120" placeholder="Congés"></div>
      <button class="module-button module-button-light" type="submit"><?= module_icon('ban') ?>Bloquer ce jour</button>
    </form>
    <?php if ($blocked !== []): ?>
      <div class="module-form-spaced">
        <?php foreach ($blocked as $day): ?>
          <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="unblock"><input type="hidden" name="day" value="<?= module_h($day['day']) ?>">
            <button class="module-tag" type="submit" title="Débloquer"><?= module_h(module_format_datetime($day['day'] . ' 00:00:00', 'UTC', false)) ?><?= $day['reason'] ? ' · ' . module_h($day['reason']) : '' ?> <?= module_icon('close') ?></button></form>
        <?php endforeach; ?>
      </div>
    <?php else: ?><p class="module-meta">Aucun jour bloqué.</p><?php endif; ?>
  </section>
<?php endif;
module_page_end();
