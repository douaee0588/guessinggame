<?php
declare(strict_types=1);

/**
 * Module 39 — Chef à domicile (chef) : demandes et prestations à venir.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/private_chef.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$filter = module_choice($_GET, 'show', array_keys(CHEF_FILTERS), 'todo');

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $show = module_choice($_POST, 'show', array_keys(CHEF_FILTERS), 'todo');
    try {
        module_require_post_csrf();
        $action = module_choice($_POST, 'action', ['confirm', 'refuse', 'complete'], '');
        $id = module_post_id('booking_id') ?? throw new ModuleException('Réservation introuvable.', 404);
        $message = chef_update_booking($db, $business['id'], $id, $action, $_POST);
        module_audit($db, (int)$user['id'], $business['id'], 'chef.booking_' . $action, 'chef_booking', $id);
        module_flash('notice', $message);
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('bookings.php?' . http_build_query(['business' => $business['public_id'], 'show' => $show]));
}

module_page_start('Demandes', ['business' => $business, 'businesses' => $businesses, 'icon' => 'calendar',
    'subtitle' => 'Les repas que vos clients veulent vous confier.']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre activité dans le menu.') ?></section>
<?php else:
    $bookings = chef_bookings($db, $business['id'], $filter);
    $tz = module_business_time_zone($db, $business['id']);
    $now = gmdate('Y-m-d H:i:s'); ?>
  <section class="module-card">
    <div class="module-card-head">
      <?= module_segmented(CHEF_FILTERS, $filter, static fn($k) => '?' . http_build_query(['business' => $business['public_id'], 'show' => $k]), 'Filtrer les demandes') ?>
      <span class="module-meta"><?= count($bookings) ?> réservation(s)</span>
    </div>
    <?php if ($bookings === []): ?>
      <?= module_empty_state('chef', 'Rien ici pour le moment', $filter === 'todo' ? 'Les nouvelles demandes de vos clients arriveront ici.' : 'Aucune réservation dans cette liste.') ?>
    <?php else: ?>
      <ul class="module-list">
        <?php foreach ($bookings as $b): [$label, $tone] = CHEF_STATUS[$b['status']]; ?>
          <li class="module-list-item">
            <?= module_avatar($b['first_name'] . ' ' . $b['last_name']) ?>
            <div>
              <div class="module-spread"><strong><?= module_h($b['menu_title']) ?> · <?= (int)$b['guests'] ?> invités</strong><?= module_status($label, $tone) ?></div>
              <p class="module-meta"><?= module_icon('calendar') ?> <?= module_h(module_format_datetime($b['event_at'], $tz)) ?> · <?= module_h(CHEF_OCCASIONS[$b['occasion']]) ?></p>
              <p class="module-meta"><?= module_icon('location') ?> <?= module_h($b['address']) ?>, <?= module_h($b['city']) ?> · <?= module_h($b['first_name'] . ' ' . $b['last_name']) ?> · <?= module_h($b['contact_phone']) ?></p>
              <?php if ($b['dietary_notes']): ?><p class="module-note"><?= module_icon('leaf') ?><?= module_h($b['dietary_notes']) ?></p><?php endif; ?>
              <p><strong><?= module_h(module_format_money((string)$b['total_price'], (string)$b['currency'])) ?></strong>
                <span class="module-meta">· <?= module_h(module_format_money((string)$b['price_per_guest'], (string)$b['currency'])) ?> × <?= (int)$b['guests'] ?> + déplacement <?= module_h(module_format_money((string)$b['travel_fee'], (string)$b['currency'])) ?></span></p>
              <?php if ($b['status'] === 'pending'): ?>
                <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="show" value="<?= module_h($filter) ?>">
                  <label for="msg-<?= (int)$b['id'] ?>">Message au client <span class="module-optional">(facultatif)</span></label>
                  <input id="msg-<?= (int)$b['id'] ?>" name="chef_message" maxlength="500" placeholder="J’arriverai à 17 h pour préparer la cuisine.">
                  <div class="module-actions">
                    <button class="module-button module-button-small" name="action" value="confirm" type="submit"><?= module_icon('check') ?>Confirmer</button>
                    <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit"><?= module_icon('close') ?>Refuser</button>
                  </div>
                </form>
              <?php elseif ($b['status'] === 'confirmed' && $b['event_at'] <= $now): ?>
                <form method="post" class="module-actions"><?= module_form_tokens($business) ?><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="show" value="<?= module_h($filter) ?>">
                  <button class="module-button module-button-small" name="action" value="complete" type="submit"><?= module_icon('check') ?>Marquer comme terminée</button></form>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
