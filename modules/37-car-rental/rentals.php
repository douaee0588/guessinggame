<?php
declare(strict_types=1);

/**
 * Module 37 — Location de voitures (agence) : demandes, départs et retours.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/car_rental.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'staff']);
$filter = module_choice($_GET, 'show', array_keys(CAR_AGENCY_FILTERS), 'todo');

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $back = 'rentals.php?' . http_build_query(['business' => $business['public_id'], 'show' => module_choice($_POST, 'show', array_keys(CAR_AGENCY_FILTERS), 'todo')]);
    try {
        module_require_post_csrf();
        $action = module_choice($_POST, 'action', ['confirm', 'refuse', 'pickup', 'return'], '');
        $id = module_post_id('booking_id') ?? throw new ModuleException('Location introuvable.', 404);
        $message = car_agency_update($db, $business['id'], $id, $action, $_POST);
        module_audit($db, (int)$user['id'], $business['id'], 'car.booking_' . $action, 'car_rental_booking', $id);
        module_flash('notice', $message);
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post($back);
}

module_page_start('Locations', ['business' => $business, 'businesses' => $businesses, 'icon' => 'key',
    'subtitle' => 'Confirmez les demandes, remettez les clés et enregistrez les retours.']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre agence dans le menu.') ?></section>
<?php else:
    $bookings = car_agency_bookings($db, $business['id'], $filter);
    $tz = module_business_time_zone($db, $business['id']); ?>
  <section class="module-card">
    <div class="module-card-head">
      <?= module_segmented(CAR_AGENCY_FILTERS, $filter, static fn($k) => '?' . http_build_query(['business' => $business['public_id'], 'show' => $k]), 'Filtrer les locations') ?>
      <span class="module-meta"><?= count($bookings) ?> location(s)</span>
    </div>
    <?php if ($bookings === []): ?>
      <?= module_empty_state('key', 'Rien ici pour le moment', $filter === 'todo' ? 'Les nouvelles demandes de vos clients apparaîtront ici.' : 'Aucune location dans cette liste.') ?>
    <?php else: ?>
      <ul class="module-list">
        <?php foreach ($bookings as $r): [$statusLabel, $tone] = CAR_BOOKING_STATUS[$r['status']];
            $extras = $r['extras_json'] ? (json_decode((string)$r['extras_json'], true) ?: []) : []; ?>
          <li class="module-list-item">
            <?= module_avatar($r['first_name'] . ' ' . $r['last_name']) ?>
            <div>
              <div class="module-spread">
                <strong><?= module_h(car_label($r)) ?> · <?= module_h($r['plate_number']) ?></strong>
                <?= module_status($statusLabel, $tone) ?>
              </div>
              <p class="module-meta">
                <?= module_h(module_format_datetime($r['pickup_at'], $tz)) ?> → <?= module_h(module_format_datetime($r['return_at'], $tz)) ?>
                · <?= (int)$r['rental_days'] ?> jour(s) · <?= module_h(CAR_PLACES[$r['pickup_place']][0]) ?><?= $r['delivery_address'] ? ' : ' . module_h($r['delivery_address']) : '' ?>
              </p>
              <p class="module-meta">
                Client : <?= module_h($r['first_name'] . ' ' . $r['last_name']) ?> · conducteur <?= module_h($r['driver_name']) ?>
                · permis <?= module_h($r['license_number']) ?> (depuis <?= module_h(module_format_datetime($r['license_issued_on'], 'UTC', false)) ?>)
                · <?= module_h($r['contact_phone']) ?>
              </p>
              <?php if ($extras !== []): ?><ul class="module-specs"><?php foreach ($extras as $line): ?><li><?= module_h($line['label']) ?></li><?php endforeach; ?></ul><?php endif; ?>
              <p><strong><?= module_h(module_format_money((string)$r['total_price'], (string)$r['currency'])) ?></strong>
                <span class="module-meta">· caution <?= module_h(module_format_money((string)$r['deposit_amount'], (string)$r['currency'])) ?>
                <?= $r['mileage_out'] !== null ? ' · départ ' . (int)$r['mileage_out'] . ' km' : '' ?><?= $r['mileage_in'] !== null ? ' · retour ' . (int)$r['mileage_in'] . ' km' : '' ?></span></p>
              <?= car_steps_html((string)$r['status']) ?>

              <?php if (in_array($r['status'], ['pending', 'confirmed', 'picked_up'], true)): ?>
                <form method="post" class="module-form module-form-spaced"><?= module_form_tokens($business) ?>
                  <input type="hidden" name="booking_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="show" value="<?= module_h($filter) ?>">
                  <?php if ($r['status'] === 'pending'): ?>
                    <label for="note-<?= (int)$r['id'] ?>">Message au client <span class="module-optional">(facultatif)</span></label>
                    <input id="note-<?= (int)$r['id'] ?>" name="agency_note" maxlength="500" placeholder="Ex. : rendez-vous au comptoir B, terminal 1">
                    <div class="module-actions">
                      <button class="module-button module-button-small" name="action" value="confirm" type="submit"><?= module_icon('check') ?>Confirmer</button>
                      <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit"><?= module_icon('close') ?>Refuser</button>
                    </div>
                  <?php else: $isPickup = $r['status'] === 'confirmed'; ?>
                    <div class="module-row">
                      <div><label for="km-<?= (int)$r['id'] ?>"><?= $isPickup ? 'Kilométrage au départ' : 'Kilométrage au retour' ?></label>
                        <input id="km-<?= (int)$r['id'] ?>" name="mileage" type="number" min="<?= $isPickup ? 0 : (int)$r['mileage_out'] ?>" required value="<?= $isPickup ? (int)$r['mileage_km'] : '' ?>"></div>
                    </div>
                    <div class="module-actions"><button class="module-button module-button-small" name="action" value="<?= $isPickup ? 'pickup' : 'return' ?>" type="submit"><?= module_icon($isPickup ? 'key' : 'check') ?><?= $isPickup ? 'Remettre les clés' : 'Enregistrer le retour' ?></button></div>
                  <?php endif; ?>
                </form>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
