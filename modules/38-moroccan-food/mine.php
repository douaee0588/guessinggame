<?php
declare(strict_types=1);

/**
 * Module 38 — Cuisine marocaine (client) : mes commandes et leur avancement.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/moroccan_food.php';

$user = module_require_user('modules/38-moroccan-food/mine.php');
$db = auth_db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $orderId = module_input($_POST, 'order') ?? '';
        if (!module_is_uuid($orderId)) throw new ModuleException('Commande introuvable.', 404);
        food_client_cancel($db, (int)$user['id'], $orderId);
        module_audit($db, (int)$user['id'], null, 'food.order_cancelled', 'food_order', null, ['order' => $orderId]);
        module_flash('notice', 'Commande annulée.');
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('mine.php');
}

$orders = food_client_orders($db, (int)$user['id']);

module_page_start('Mes repas', ['area' => 'client', 'icon' => 'cart', 'subtitle' => count($orders) . ' commande(s)',
    'actions' => '<a class="module-button" href="order.php">' . module_icon('tajine') . 'Commander</a>']);
?>
<?php if ($orders === []): ?>
  <section class="module-card"><?= module_empty_state('tajine', 'Pas encore de commande', 'Un tajine ce soir ? Un couscous vendredi ? Une pastilla pour la fête ?', ['Voir les cuisines', 'order.php']) ?></section>
<?php else: ?>
  <section class="module-card">
    <ul class="module-list">
      <?php foreach ($orders as $i => $o): [$statusLabel, $tone] = FOOD_STATUS[$o['status']]; [$modeLabel, $modeIcon] = FOOD_FULFILLMENT[$o['fulfillment']]; ?>
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon($modeIcon) ?></span>
          <div>
            <div class="module-spread"><strong><?= module_h($o['display_name']) ?></strong><?= module_status($statusLabel, $tone) ?></div>
            <p class="module-meta"><?= module_h($modeLabel) ?><?= $o['occasion'] ? ' · ' . module_h($o['occasion']) . ' · ' . (int)$o['guests'] . ' invités' : '' ?> · pour le <?= module_h(module_format_datetime($o['requested_for'], (string)$o['time_zone'])) ?></p>
            <p class="module-meta"><?= module_h(implode(' · ', array_map(static fn($it) => (int)$it['quantity'] . ' × ' . $it['dish_name'], $o['items']))) ?></p>
            <p><strong><?= module_h(module_format_money((string)$o['total'], (string)$o['currency'])) ?></strong>
              <?= module_cents($o['delivery_fee']) > 0 ? '<span class="module-meta">· dont livraison ' . module_h(module_format_money((string)$o['delivery_fee'], (string)$o['currency'])) . '</span>' : '' ?></p>
            <?php if ($o['kitchen_note']): ?><p class="module-note"><?= module_icon('message') ?><?= module_h($o['kitchen_note']) ?></p><?php endif; ?>
            <?= food_steps_html((string)$o['status'], (string)$o['fulfillment']) ?>
            <?php if ($o['status'] === 'pending'): ?>
              <form method="post" class="module-actions"><?= module_form_tokens() ?><input type="hidden" name="order" value="<?= module_h($o['public_id']) ?>">
                <button class="module-button module-button-small module-button-light" type="submit"><?= module_icon('close') ?>Annuler</button></form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif;
module_page_end();
