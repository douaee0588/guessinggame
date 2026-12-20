<?php
declare(strict_types=1);

/**
 * Module 44 — Offres spéciales (espace pro) : choisir quelques articles et leur donner une réduction
 * pour une occasion (Nouvel an, Ramadan, Aïd…).
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/special_offers.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$type = $business ? offer_type_for_business($db, $business['id']) : null;
$errors = [];
$today = offer_today();
$values = ['occasion' => 'new_year', 'percent_off' => '15', 'starts_on' => $today, 'ends_on' => '2027-01-10'];

if ($business && $type && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = module_choice($_POST, 'action', ['create', 'delete'], '');
    try {
        module_require_post_csrf();
        if ($action === 'create') {
            $values = array_merge($values, array_filter($_POST, 'is_string'));
            $id = offer_create($db, $business['id'], $type, $_POST);
            module_audit($db, (int)$user['id'], $business['id'], 'offer.created', 'special_offer', $id);
            module_flash('notice', 'Offre créée : vos clients voient le prix réduit pendant les dates choisies.');
        } elseif ($action === 'delete') {
            $id = filter_var($_POST['offer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) throw new ModuleException('Offre introuvable.', 404);
            offer_delete($db, $business['id'], $id);
            module_flash('notice', 'Offre retirée.');
        } else {
            throw new ModuleException('Action inconnue.');
        }
        module_redirect_after_post('manage.php?business=' . rawurlencode($business['public_id']));
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
}
$value = static fn(string $key): string => (string)($values[$key] ?? '');

module_page_start('Offres spéciales', ['business' => $business, 'businesses' => $businesses, 'icon' => 'sparkle',
    'subtitle' => 'Une réduction sur quelques articles choisis, pour le Nouvel an, le Ramadan ou l’Aïd.']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') ?></section>
<?php elseif (!$type): ?>
  <section class="module-card"><?= module_empty_state('sparkle', 'Pas encore pour ce métier', 'Les offres spéciales concernent les voitures, les caftans et vélos, les prestations et les plats.') ?></section>
<?php else: $items = offer_items($db, $business['id'], $type); $offers = offer_list($db, $business['id']); ?>
  <section class="module-card">
    <div class="module-card-head"><h2><?= module_icon('sparkle') ?>Vos offres</h2><span class="module-meta"><?= count($offers) ?> offre(s)</span></div>
    <p class="module-meta">Conseil : ne mettez pas tout en promotion. Choisissez quelques articles : le client les repère grâce au badge.</p>
    <?php if ($offers === []): ?>
      <?= module_empty_state('sparkle', 'Aucune offre', 'Créez une offre ci-dessous, par exemple −15 % pour le Nouvel an sur deux articles.') ?>
    <?php else: ?>
      <ul class="module-list">
        <?php foreach ($offers as $offer): $item = $items[(int)$offer['item_id']] ?? null; if (!$item) continue;
            $state = $offer['ends_on'] < $today ? ['Terminée', 'off'] : ($offer['starts_on'] > $today ? ['À venir', 'warn'] : ['En cours', 'ok']);
            $new = module_from_cents((int)round(module_cents($item['price']) * (100 - (int)$offer['percent_off']) / 100)); ?>
          <li class="module-spread">
            <div><strong><?= module_h($item['label']) ?></strong>
              <p class="module-meta"><?= module_h(OFFER_OCCASIONS[$offer['occasion']]) ?> · −<?= (int)$offer['percent_off'] ?> % · du <?= module_h(date('d/m/Y', strtotime($offer['starts_on']))) ?> au <?= module_h(date('d/m/Y', strtotime($offer['ends_on']))) ?></p>
              <p class="module-meta"><s><?= module_h(module_format_money((string)$item['price'], (string)$item['currency'])) ?></s> → <strong><?= module_h(module_format_money($new, (string)$item['currency'])) ?></strong></p></div>
            <div class="module-inline"><?= module_status($state[0], $state[1]) ?>
              <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="delete"><input type="hidden" name="offer_id" value="<?= (int)$offer['id'] ?>">
                <button class="module-button module-button-small module-button-light" type="submit">Retirer</button></form></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="module-card" id="create">
    <h2><?= module_icon('plus') ?>Nouvelle offre</h2>
    <?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="create">
      <label for="item"><?= module_h(OFFER_ITEM_TYPES[$type][3]) ?> en offre</label>
      <select id="item" name="item" required><option value="">Choisir…</option>
        <?php foreach ($items as $id => $item): ?><option value="<?= $id ?>" <?= $value('item') === (string)$id ? 'selected' : '' ?>><?= module_h($item['label']) ?> · <?= module_h(module_format_money((string)$item['price'], (string)$item['currency'])) ?></option><?php endforeach; ?></select>
      <div class="module-row">
        <div><label for="occasion">Occasion</label><select id="occasion" name="occasion">
          <?php foreach (OFFER_OCCASIONS as $key => $label): ?><option value="<?= $key ?>" <?= $value('occasion') === $key ? 'selected' : '' ?>><?= module_h($label) ?></option><?php endforeach; ?></select></div>
        <div><label for="percent_off">Réduction (%)</label><input id="percent_off" name="percent_off" type="number" min="5" max="50" required value="<?= module_h($value('percent_off')) ?>"></div>
      </div>
      <div class="module-row">
        <div><label for="starts_on">Du</label><input id="starts_on" name="starts_on" type="date" required value="<?= module_h($value('starts_on')) ?>"></div>
        <div><label for="ends_on">Au (inclus)</label><input id="ends_on" name="ends_on" type="date" required value="<?= module_h($value('ends_on')) ?>"></div>
      </div>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('sparkle') ?>Créer l’offre</button></div>
    </form>
  </section>
<?php endif;
module_page_end();
