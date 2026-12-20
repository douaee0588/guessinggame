<?php
declare(strict_types=1);

/**
 * Module 40 — Location d'articles (boutique) : articles, tailles et stock.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/item_rental.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$errors = [];
$outfit = $business ? rental_is_outfit_shop(module_business_type_key($db, $business['id'])) : true;
$values = ['kind' => $outfit ? 'caftan' : 'bike', 'stock' => '1', 'min_days' => '1'];

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = module_choice($_POST, 'action', ['add', 'stock', 'toggle'], '');
    $back = 'items.php?business=' . rawurlencode($business['public_id']);
    try {
        module_require_post_csrf();
        if ($action === 'add') {
            $values = array_merge($values, array_filter($_POST, 'is_string'));
            $id = rental_add_item($db, $business['id'], $_POST);
            module_audit($db, (int)$user['id'], $business['id'], 'rental.item_added', 'rental_item', $id);
            module_flash('notice', 'Article ajouté : vos clients peuvent le réserver.');
        } else {
            $id = module_post_id('item_id') ?? throw new ModuleException('Article introuvable.', 404);
            module_flash('notice', rental_update_item($db, $business['id'], $id, $action, $_POST));
            module_audit($db, (int)$user['id'], $business['id'], 'rental.item_' . $action, 'rental_item', $id);
        }
        module_redirect_after_post($back);
    } catch (ModuleException $e) {
        if ($action !== 'add') { module_flash('error', $e->getMessage()); module_redirect_after_post($back); }
        $errors[] = $e->getMessage();
    }
}
$value = static fn(string $key): string => (string)($values[$key] ?? '');
$kinds = array_filter(rental_kinds($outfit), static fn($k) => $outfit ? !in_array($k, ['bike', 'ebike', 'scooter'], true) : in_array($k, ['bike', 'ebike', 'scooter', 'accessory', 'other'], true), ARRAY_FILTER_USE_KEY);

module_page_start($outfit ? 'Ma collection' : 'Mes vélos et scooters', ['business' => $business, 'businesses' => $businesses, 'icon' => $outfit ? 'dress' : 'bike',
    'subtitle' => $outfit ? 'Caftans, takchitas et tenues à louer pour les grands jours.' : 'Votre parc, vos prix et le nombre d’exemplaires disponibles.',
    'actions' => $business ? '<a class="module-button" href="#ajouter">' . module_icon('plus') . 'Nouvel article</a>' : '']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre boutique dans le menu.') ?></section>
<?php else: $items = rental_items($db, $business['id'], false); ?>
  <section class="module-card">
    <div class="module-card-head"><h2><?= module_icon($outfit ? 'dress' : 'bike') ?>Articles</h2><span class="module-meta"><?= count($items) ?> article(s)</span></div>
    <?php if ($items === []): ?>
      <?= module_empty_state($outfit ? 'dress' : 'bike', 'Aucun article', 'Ajoutez votre premier article avec sa taille, son prix et son stock.', ['Ajouter un article', '#ajouter']) ?>
    <?php else: ?>
      <div class="module-favorites">
        <?php foreach ($items as $i => $item): $on = (int)$item['is_active'] === 1; [$kindLabel, $kindIcon] = rental_kinds($outfit)[$item['kind']]; ?>
          <article class="module-favorite module-tone-<?= $i % 4 ?><?= $on ? '' : ' is-off' ?>" data-reveal>
            <div class="module-favorite-art" aria-hidden="true"><?= module_icon($kindIcon) ?><span class="module-art-label"><?= module_h($kindLabel) ?></span><i></i><i></i></div>
            <div class="module-favorite-body">
              <div class="module-spread"><h2><?= module_h($item['name']) ?></h2><?= $on ? module_status('Proposé', 'ok') : module_status('Retiré', 'off') ?></div>
              <?php if ($item['description']): ?><p class="module-meta"><?= module_h($item['description']) ?></p><?php endif; ?>
              <ul class="module-specs">
                <?php if ($item['size']): ?><li>Taille <?= module_h($item['size']) ?></li><?php endif; ?>
                <?php if ($item['color']): ?><li><?= module_h($item['color']) ?></li><?php endif; ?>
                <li><?= (int)$item['out_now'] ?> / <?= (int)$item['stock'] ?> chez des clients</li>
                <?php if ((int)$item['pending'] > 0): ?><li><?= (int)$item['pending'] ?> demande(s)</li><?php endif; ?>
                <?php if ((int)$item['needs_license'] === 1): ?><li>Permis demandé</li><?php endif; ?>
              </ul>
              <p class="module-favorite-price"><?= module_h(module_format_money((string)$item['daily_price'], (string)$item['currency'])) ?> <span class="module-meta"><?= $item['kind'] === 'neggafa' ? '/ soirée' : '/ jour' ?> · caution <?= module_h(module_format_money((string)$item['deposit'], (string)$item['currency'])) ?></span></p>
              <div class="module-spread">
                <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="stock"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                  <label class="module-sr-only" for="stock-<?= (int)$item['id'] ?>">Exemplaires</label>
                  <input id="stock-<?= (int)$item['id'] ?>" name="stock" type="number" min="1" max="500" value="<?= (int)$item['stock'] ?>" class="module-input-narrow">
                  <button class="module-button module-button-small module-button-light" type="submit">Stock</button></form>
                <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                  <button class="module-button module-button-small module-button-ghost" type="submit"><?= $on ? 'Retirer' : 'Proposer' ?></button></form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="module-card" id="ajouter">
    <h2><?= module_icon('plus') ?>Nouvel article</h2>
    <?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="add">
      <div class="module-row">
        <div><label for="name">Nom</label><input id="name" name="name" maxlength="120" required value="<?= module_h($value('name')) ?>" placeholder="<?= $outfit ? 'Caftan brodé « Fassi »' : 'Vélo de ville Gazelle' ?>"></div>
        <div><label for="kind">Type</label><select id="kind" name="kind"><?php foreach ($kinds as $k => [$l]): ?><option value="<?= $k ?>" <?= $value('kind') === $k ? 'selected' : '' ?>><?= module_h($l) ?></option><?php endforeach; ?></select></div>
      </div>
      <label for="description">Description <span class="module-optional">(facultatif)</span></label>
      <input id="description" name="description" maxlength="500" value="<?= module_h($value('description')) ?>" placeholder="<?= $outfit ? 'Velours vert émeraude, broderie sfifa dorée, ceinture incluse' : 'Cadre aluminium, 7 vitesses, panier et antivol inclus' ?>">
      <div class="module-row">
        <div><label for="size"><?= $outfit ? 'Taille' : 'Taille du cadre' ?> <span class="module-optional">(facultatif)</span></label><input id="size" name="size" maxlength="20" value="<?= module_h($value('size')) ?>" placeholder="<?= $outfit ? '38-40' : 'M' ?>"></div>
        <div><label for="color">Couleur</label><input id="color" name="color" maxlength="40" value="<?= module_h($value('color')) ?>"></div>
        <div><label for="stock">Exemplaires identiques</label><input id="stock" name="stock" type="number" min="1" max="500" required value="<?= module_h($value('stock')) ?>"></div>
      </div>
      <div class="module-row">
        <div><label for="daily_price">Prix par jour (MAD)</label><input id="daily_price" name="daily_price" inputmode="decimal" required value="<?= module_h($value('daily_price')) ?>" placeholder="<?= $outfit ? '600' : '80' ?>"></div>
        <div><label for="deposit">Caution</label><input id="deposit" name="deposit" inputmode="decimal" value="<?= module_h($value('deposit')) ?>" placeholder="<?= $outfit ? '2000' : '500' ?>"></div>
        <div><label for="min_days">Jours minimum</label><input id="min_days" name="min_days" type="number" min="1" max="30" value="<?= module_h($value('min_days')) ?>"></div>
      </div>
      <?php if (!$outfit): ?><label class="module-check"><input type="checkbox" name="needs_license" value="1" <?= $value('needs_license') === '1' ? 'checked' : '' ?>> Permis de conduire demandé (toujours le cas pour un scooter)</label><?php endif; ?>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('plus') ?>Ajouter</button></div>
    </form>
  </section>
<?php endif;
module_page_end();
