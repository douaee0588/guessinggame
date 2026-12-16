<?php
declare(strict_types=1);

/**
 * Module 39 — Chef à domicile (client) : mes réservations.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/private_chef.php';

$user = module_require_user('modules/39-private-chef/mine.php');
$db = auth_db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $bookingId = module_input($_POST, 'booking') ?? '';
        if (!module_is_uuid($bookingId)) throw new ModuleException('Réservation introuvable.', 404);
        chef_client_cancel($db, (int)$user['id'], $bookingId);
        module_audit($db, (int)$user['id'], null, 'chef.booking_cancelled', 'chef_booking', null, ['booking' => $bookingId]);
        module_flash('notice', 'Réservation annulée.');
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('mine.php');
}

$bookings = chef_client_bookings($db, (int)$user['id']);
$cancelLimit = gmdate('Y-m-d H:i:s', time() + 48 * 3600);

module_page_start('Mes chefs', ['area' => 'client', 'icon' => 'chef', 'subtitle' => count($bookings) . ' réservation(s)',
    'actions' => '<a class="module-button" href="book.php">' . module_icon('chef') . 'Réserver un chef</a>']);
?>
<?php if ($bookings === []): ?>
  <section class="module-card"><?= module_empty_state('chef', 'Aucune réservation', 'Offrez-vous un repas de fête sans passer la journée en cuisine.', ['Trouver un chef', 'book.php']) ?></section>
<?php else: ?>
  <section class="module-card">
    <ul class="module-list">
      <?php foreach ($bookings as $i => $b): [$label, $tone] = CHEF_STATUS[$b['status']];
          $canCancel = $b['status'] === 'pending' || ($b['status'] === 'confirmed' && $b['event_at'] > $cancelLimit); ?>
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon('chef') ?></span>
          <div>
            <div class="module-spread"><strong><?= module_h($b['display_name']) ?></strong><?= module_status($label, $tone) ?></div>
            <p class="module-meta"><?= module_h($b['menu_title']) ?> · <?= (int)$b['guests'] ?> invités · <?= module_h(CHEF_OCCASIONS[$b['occasion']]) ?></p>
            <p class="module-meta"><?= module_icon('calendar') ?> <?= module_h(module_format_datetime($b['event_at'], (string)$b['time_zone'])) ?> · <?= module_h($b['address']) ?>, <?= module_h($b['city']) ?></p>
            <p><strong><?= module_h(module_format_money((string)$b['total_price'], (string)$b['currency'])) ?></strong></p>
            <?php if ($b['chef_message']): ?><p class="module-note"><?= module_icon('message') ?><?= module_h($b['chef_message']) ?></p><?php endif; ?>
            <?php if ($canCancel): ?>
              <form method="post" class="module-actions"><?= module_form_tokens() ?><input type="hidden" name="booking" value="<?= module_h($b['public_id']) ?>">
                <button class="module-button module-button-small module-button-light" type="submit"><?= module_icon('close') ?>Annuler</button></form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif;
module_page_end();
