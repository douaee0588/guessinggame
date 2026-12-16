<?php
declare(strict_types=1);

/**
 * Module 40 — Location d'articles (client) : mes articles loués.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/item_rental.php';

$user = module_require_user('modules/40-item-rental/mine.php');
$db = auth_db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $bookingId = module_input($_POST, 'booking') ?? '';
        if (!module_is_uuid($bookingId)) throw new ModuleException('Location introuvable.', 404);
        rental_client_cancel($db, (int)$user['id'], $bookingId);
        module_audit($db, (int)$user['id'], null, 'rental.booking_cancelled', 'rental_item_booking', null, ['booking' => $bookingId]);
        module_flash('notice', 'Location annulée.');
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('mine.php');
}

$bookings = rental_client_bookings($db, (int)$user['id']);
$limit = (new DateTimeImmutable('today'))->modify('+2 days')->format('Y-m-d');

module_page_start('Mes articles loués', ['area' => 'client', 'icon' => 'key', 'subtitle' => count($bookings) . ' location(s)',
    'actions' => '<a class="module-button" href="browse.php">' . module_icon('dress') . 'Louer</a>']);
?>
<?php if ($bookings === []): ?>
  <section class="module-card"><?= module_empty_state('dress', 'Aucune location', 'Un caftan pour la fête ou un vélo pour le week-end ?', ['Voir les boutiques', 'browse.php']) ?></section>
<?php else: ?>
  <section class="module-card">
    <ul class="module-list">
      <?php foreach ($bookings as $i => $r): [$label, $tone] = RENTAL_STATUS[$r['status']];
          $canCancel = $r['status'] === 'pending' || ($r['status'] === 'confirmed' && $r['start_date'] >= $limit); ?>
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon(RENTAL_KINDS[$r['kind']][1]) ?></span>
          <div>
            <div class="module-spread"><strong><?= (int)$r['quantity'] ?> × <?= module_h($r['item_name']) ?></strong><?= module_status($label, $tone) ?></div>
            <p class="module-meta"><?= module_h($r['display_name']) ?> · du <?= module_h(module_format_datetime($r['start_date'] . ' 00:00:00', 'UTC', false)) ?> au <?= module_h(module_format_datetime($r['end_date'] . ' 00:00:00', 'UTC', false)) ?></p>
            <p><strong><?= module_h(module_format_money((string)$r['total_price'], (string)$r['currency'])) ?></strong> <span class="module-meta">· caution <?= module_h(module_format_money((string)$r['deposit_total'], (string)$r['currency'])) ?></span></p>
            <?php if ($r['shop_note']): ?><p class="module-note"><?= module_icon('message') ?><?= module_h($r['shop_note']) ?></p><?php endif; ?>
            <?= in_array($r['status'], ['cancelled', 'refused'], true) ? '' : module_steps(RENTAL_STEPS, (string)$r['status'], $r['status'] === 'returned') ?>
            <?php if ($canCancel): ?>
              <form method="post" class="module-actions"><?= module_form_tokens() ?><input type="hidden" name="booking" value="<?= module_h($r['public_id']) ?>">
                <button class="module-button module-button-small module-button-light" type="submit"><?= module_icon('close') ?>Annuler</button></form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif;
module_page_end();
