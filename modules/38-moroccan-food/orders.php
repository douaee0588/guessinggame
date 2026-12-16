<?php
declare(strict_types=1);

/**
 * Module 38 — Cuisine marocaine (cuisine) : tableau de suivi des commandes.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/moroccan_food.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'staff']);

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $action = module_choice($_POST, 'action', ['accept', 'refuse', 'next'], '');
        $id = module_post_id('order_id') ?? throw new ModuleException('Commande introuvable.', 404);
        $message = food_kitchen_update($db, $business['id'], $id, $action, $_POST);
        module_audit($db, (int)$user['id'], $business['id'], 'food.order_' . $action, 'food_order', $id);
        module_flash('notice', $message);
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('orders.php?business=' . rawurlencode($business['public_id']));
}

module_page_start('Commandes', ['business' => $business, 'businesses' => $businesses, 'icon' => 'cart',
    'subtitle' => 'Acceptez les commandes et faites-les avancer jusqu’à la livraison.',
    'actions' => $business ? '<a class="module-button module-button-light" href="orders.php?business=' . module_h($business['public_id']) . '">' . module_icon('clock') . 'Actualiser</a>' : '']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre cuisine dans le menu.') ?></section>
<?php else:
    $board = food_board($db, $business['id']);
    $tz = module_business_time_zone($db, $business['id']); ?>
  <div class="module-board">
    <?php foreach (FOOD_BOARD as $column => [$title, , $tone]): ?>
      <section class="module-board-col module-tone-<?= $tone ?>" aria-label="<?= module_h($title) ?>">
        <h2><?= module_h($title) ?> <span><?= count($board[$column]) ?></span></h2>
        <?php if ($board[$column] === []): ?><p class="module-board-empty">Aucune commande.</p><?php endif; ?>
        <?php foreach ($board[$column] as $order): [$statusLabel, $statusTone] = FOOD_STATUS[$order['status']];
            [$modeLabel, $modeIcon] = FOOD_FULFILLMENT[$order['fulfillment']]; ?>
          <article class="module-ticket" data-reveal>
            <h3><span><?= module_h(module_short_name($order['first_name'], $order['last_name'])) ?></span><?= module_status($statusLabel, $statusTone) ?></h3>
            <p class="module-meta"><?= module_icon($modeIcon) ?> <?= module_h($modeLabel) ?> · pour le <strong><?= module_h(module_format_datetime($order['requested_for'], $tz)) ?></strong></p>
            <?php if ($order['fulfillment'] === 'event'): ?><p class="module-meta"><?= module_h((string)$order['occasion']) ?> · <?= (int)$order['guests'] ?> invités</p><?php endif; ?>
            <ul><?php foreach ($order['items'] as $item): ?><li><?= (int)$item['quantity'] ?> × <?= module_h($item['dish_name']) ?></li><?php endforeach; ?></ul>
            <?php if ($order['delivery_address']): ?><p class="module-meta"><?= module_icon('location') ?> <?= module_h($order['delivery_address']) ?></p><?php endif; ?>
            <p class="module-meta"><?= module_h($order['contact_phone']) ?><?= $order['notes'] ? ' · « ' . module_h($order['notes']) . ' »' : '' ?></p>
            <p><strong><?= module_h(module_format_money((string)$order['total'], (string)$order['currency'])) ?></strong></p>
            <?php if ($order['status'] === 'pending'): ?>
              <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <label class="module-sr-only" for="kn-<?= (int)$order['id'] ?>">Message au client</label>
                <input id="kn-<?= (int)$order['id'] ?>" name="kitchen_note" maxlength="500" placeholder="Message au client (facultatif)">
                <div class="module-actions">
                  <button class="module-button module-button-small" name="action" value="accept" type="submit"><?= module_icon('check') ?>Accepter</button>
                  <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit">Refuser</button>
                </div>
              </form>
            <?php elseif (($next = food_next_label((string)$order['status'], (string)$order['fulfillment'])) !== ''): ?>
              <form method="post" class="module-actions"><?= module_form_tokens($business) ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <button class="module-button module-button-small" name="action" value="next" type="submit"><?= module_icon('arrow-right') ?><?= module_h($next) ?></button></form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif;
module_page_end();
