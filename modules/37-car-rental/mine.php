<?php
declare(strict_types=1);

/**
 * Module 37 — Location de voitures (client) : mes locations.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/car_rental.php';

$user = module_require_user('modules/37-car-rental/mine.php');
$db = auth_db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $bookingId = module_input($_POST, 'booking') ?? '';
        if (!module_is_uuid($bookingId)) throw new ModuleException('Location introuvable.', 404);
        car_client_cancel($db, (int)$user['id'], $bookingId);
        module_audit($db, (int)$user['id'], null, 'car.booking_cancelled', 'car_rental_booking', null, ['booking' => $bookingId]);
        module_flash('notice', 'Location annulée.');
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('mine.php');
}

$bookings = car_client_bookings($db, (int)$user['id']);
$limit = gmdate('Y-m-d H:i:s', time() + 86400);

module_page_start('Mes locations', ['area' => 'client', 'icon' => 'key', 'styles' => CAR_3D_STYLES, 'subtitle' => count($bookings) . ' location(s)',
    'actions' => '<a class="module-button" href="search.php">' . module_icon('car') . 'Louer une voiture</a>']);
?>
<?php if ($bookings === []): ?>
  <section class="module-card"><?= module_empty_state('car', 'Aucune location pour l’instant', 'Trouvez une voiture libre sur vos dates en quelques secondes.', ['Chercher une voiture', 'search.php']) ?></section>
<?php else: ?>
  <section class="module-card">
    <ul class="module-list">
      <?php foreach ($bookings as $i => $r): [$statusLabel, $tone] = CAR_BOOKING_STATUS[$r['status']];
          $canCancel = $r['status'] === 'pending' || ($r['status'] === 'confirmed' && $r['pickup_at'] > $limit); ?>
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon('car') ?></span>
          <div>
            <div class="module-spread"><strong><?= module_h(trim($r['brand'] . ' ' . $r['model'])) ?> <?= car_color_html($r) ?></strong><?= module_status($statusLabel, $tone) ?></div>
            <p class="module-meta"><?= module_h($r['display_name']) ?> · <?= module_h(CAR_PLACES[$r['pickup_place']][0]) ?></p>
            <p class="module-meta"><?= module_h(module_format_datetime($r['pickup_at'], (string)$r['time_zone'])) ?> → <?= module_h(module_format_datetime($r['return_at'], (string)$r['time_zone'])) ?> · <?= (int)$r['rental_days'] ?> jour(s)</p>
            <p><strong><?= module_h(module_format_money((string)$r['total_price'], (string)$r['currency'])) ?></strong>
              <span class="module-meta">· caution <?= module_h(module_format_money((string)$r['deposit_amount'], (string)$r['currency'])) ?></span></p>
            <?php if ($r['agency_note']): ?><p class="module-note"><?= module_icon('message') ?><?= module_h($r['agency_note']) ?></p><?php endif; ?>
            <?= car_steps_html((string)$r['status']) ?>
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
