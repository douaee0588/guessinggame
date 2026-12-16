<?php
declare(strict_types=1);

/**
 * Module 40 — Location d'articles (boutique) : demandes, retraits et retours.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/item_rental.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'staff']);
$filter = module_choice($_GET, 'show', array_keys(RENTAL_FILTERS), 'todo');

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $show = module_choice($_POST, 'show', array_keys(RENTAL_FILTERS), 'todo');
    try {
        module_require_post_csrf();
        $action = module_choice($_POST, 'action', ['confirm', 'refuse', 'pickup', 'return'], '');
        $id = module_post_id('booking_id') ?? throw new ModuleException('Location introuvable.', 404);
        module_flash('notice', rental_shop_update($db, $business['id'], $id, $action, $_POST));
        module_audit($db, (int)$user['id'], $business['id'], 'rental.booking_' . $action, 'rental_item_booking', $id);
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('rentals.php?' . http_build_query(['business' => $business['public_id'], 'show' => $show]));
}

module_page_start('Locations', ['business' => $business, 'businesses' => $businesses, 'icon' => 'key',
    'subtitle' => 'Confirmez les demandes, remettez les articles et enregistrez les retours.']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre boutique dans le menu.') ?></section>
<?php else: $bookings = rental_shop_bookings($db, $business['id'], $filter); ?>
  <section class="module-card">
    <div class="module-card-head">
      <?= module_segmented(RENTAL_FILTERS, $filter, static fn($k) => '?' . http_build_query(['business' => $business['public_id'], 'show' => $k]), 'Filtrer les locations') ?>
      <span class="module-meta"><?= count($bookings) ?> location(s)</span>
    </div>
    <?php if ($bookings === []): ?>
      <?= module_empty_state('key', 'Rien ici pour le moment', $filter === 'todo' ? 'Les nouvelles demandes apparaîtront ici.' : 'Aucune location dans cette liste.') ?>
    <?php else: ?>
      <ul class="module-list">
        <?php foreach ($bookings as $r): [$label, $tone] = RENTAL_STATUS[$r['status']];
            $next = ['pending' => null, 'confirmed' => ['pickup', 'Remettre au client', 'key'], 'picked_up' => ['return', 'Enregistrer le retour', 'check']][$r['status']] ?? null; ?>
          <li class="module-list-item">
            <?= module_avatar($r['first_name'] . ' ' . $r['last_name']) ?>
            <div>
              <div class="module-spread"><strong><?= (int)$r['quantity'] ?> × <?= module_h($r['item_name']) ?><?= $r['size'] ? ' · taille ' . module_h($r['size']) : '' ?></strong><?= module_status($label, $tone) ?></div>
              <p class="module-meta"><?= module_icon('calendar') ?> du <?= module_h(module_format_datetime($r['start_date'] . ' 00:00:00', 'UTC', false)) ?> au <?= module_h(module_format_datetime($r['end_date'] . ' 00:00:00', 'UTC', false)) ?> · <?= (int)$r['days'] ?> jour(s)</p>
              <p class="module-meta"><?= module_h($r['first_name'] . ' ' . $r['last_name']) ?> · <?= module_h($r['contact_phone']) ?><?= $r['license_number'] ? ' · permis ' . module_h($r['license_number']) : '' ?></p>
              <?php if ($r['notes']): ?><p class="module-note"><?= module_icon('message') ?><?= module_h($r['notes']) ?></p><?php endif; ?>
              <p><strong><?= module_h(module_format_money((string)$r['total_price'], (string)$r['currency'])) ?></strong> <span class="module-meta">· caution <?= module_h(module_format_money((string)$r['deposit_total'], (string)$r['currency'])) ?></span></p>
              <?= in_array($r['status'], ['cancelled', 'refused'], true) ? '' : module_steps(RENTAL_STEPS, (string)$r['status'], $r['status'] === 'returned') ?>
              <?php if ($r['status'] === 'pending'): ?>
                <form method="post" class="module-form module-form-spaced"><?= module_form_tokens($business) ?><input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="show" value="<?= module_h($filter) ?>">
                  <label for="note-<?= (int)$r['id'] ?>">Message au client <span class="module-optional">(facultatif)</span></label>
                  <input id="note-<?= (int)$r['id'] ?>" name="shop_note" maxlength="500" placeholder="Essayage possible la veille à partir de 16 h">
                  <div class="module-actions">
                    <button class="module-button module-button-small" name="action" value="confirm" type="submit"><?= module_icon('check') ?>Confirmer</button>
                    <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit"><?= module_icon('close') ?>Refuser</button>
                  </div>
                </form>
              <?php elseif ($next): ?>
                <form method="post" class="module-actions"><?= module_form_tokens($business) ?><input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="show" value="<?= module_h($filter) ?>">
                  <button class="module-button module-button-small" name="action" value="<?= $next[0] ?>" type="submit"><?= module_icon($next[2]) ?><?= $next[1] ?></button></form>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
