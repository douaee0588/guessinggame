<?php
declare(strict_types=1);

/**
 * Module 37 — Location de voitures (client) : détail du prix et demande de réservation.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/car_rental.php';

$user = module_require_user('modules/37-car-rental/search.php');
$db = auth_db();
$vehiclePublicId = module_input($_GET, 'vehicle') ?? module_input($_POST, 'vehicle') ?? '';
$vehicle = car_public_vehicle($db, $vehiclePublicId);
if (!$vehicle) {
    synkra_render_status_page(404, 'Voiture introuvable', 'Cette voiture n’est plus proposée à la location.',
        [['label' => 'Chercher une autre voiture', 'href' => 'search.php']]);
}
$settings = car_settings($db, (int)$vehicle['business_id']);
$tz = (string)$vehicle['time_zone'];
$errors = [];
$values = [
    'pickup_at' => module_input($_GET, 'pickup_at') ?? '',
    'return_at' => module_input($_GET, 'return_at') ?? '',
    'driver_name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
    'contact_phone' => (string)($user['phone'] ?? ''),
    'pickup_place' => 'agency',
];
$chosenExtras = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = array_merge($values, array_filter($_POST, 'is_string'));
    $chosenExtras = array_values(array_filter((array)($_POST['extras'] ?? []), 'is_string'));
    try {
        module_require_post_csrf();
        if (!auth_rate_allowed('car-book', (string)$user['id'], 10, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
        $publicId = car_book($db, (int)$user['id'], $vehiclePublicId, $_POST);
        module_audit($db, (int)$user['id'], (int)$vehicle['business_id'], 'car.booking_requested', 'car_rental_booking', null, ['booking' => $publicId]);
        module_flash('notice', 'Demande envoyée à ' . $vehicle['display_name'] . ' ! Vous serez prévenu dès que l’agence aura répondu.');
        module_redirect_after_post('mine.php');
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
}

// Aperçu du prix (le serveur recalcule tout au moment de l'envoi)
$periodErrors = [];
[$pickupUtc, $returnUtc, $days] = car_read_period($values, $tz, $periodErrors);
$quote = car_quote($vehicle, $settings, max(1, $days), $chosenExtras, (string)$values['pickup_place']);
$extras = car_available_extras($settings);
$places = car_available_places($settings);
$currency = (string)$vehicle['currency'];
$value = static fn(string $key): string => (string)($values[$key] ?? '');

module_page_start(car_label($vehicle), ['area' => 'client', 'icon' => 'car', 'eyebrow' => $vehicle['display_name'],
    'styles' => CAR_3D_STYLES, 'scripts' => CAR_3D_SCRIPTS,
    'subtitle' => (CAR_CATEGORIES[$vehicle['category']] ?? '') . ' · ' . (int)$vehicle['seats'] . ' places · ' . CAR_TRANSMISSIONS[$vehicle['transmission']] . ' · ' . CAR_FUELS[$vehicle['fuel']],
    'back' => ['Retour à la recherche', 'search.php?' . http_build_query(['pickup_at' => $value('pickup_at'), 'return_at' => $value('return_at')])]]);
?>
<?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>

<form method="post" id="car-booking" class="module-checkout" data-quote="car" data-daily="<?= module_h((string)$vehicle['daily_price']) ?>" data-currency="<?= module_h($currency) ?>">
  <div>
    <section class="module-card">
      <?= module_form_tokens() ?><input type="hidden" name="vehicle" value="<?= module_h($vehicle['public_id']) ?>">
      <h2><?= module_icon('calendar') ?>Vos dates</h2>
      <div class="module-row">
        <div><label for="pickup_at">Prise du véhicule</label><input id="pickup_at" name="pickup_at" type="datetime-local" required value="<?= module_h($value('pickup_at')) ?>"></div>
        <div><label for="return_at">Retour</label><input id="return_at" name="return_at" type="datetime-local" required value="<?= module_h($value('return_at')) ?>"></div>
      </div>
      <p class="module-hint">Heure locale de l’agence. Chaque tranche de 24 h entamée compte pour un jour.</p>

      <h2 class="module-form-spaced"><?= module_icon('location') ?>Où récupérer la voiture ?</h2>
      <div class="module-choice-cards">
        <?php foreach ($places as $key => [$label, $fee]): ?>
          <label><input type="radio" name="pickup_place" value="<?= $key ?>" data-fee="<?= module_h($fee) ?>" <?= $value('pickup_place') === $key ? 'checked' : '' ?>>
            <span><?= module_icon($key === 'agency' ? 'building' : ($key === 'airport' ? 'send' : 'home')) ?><?= module_h($label) ?>
              <small class="module-meta"><?= module_cents($fee) > 0 ? '+ ' . module_h(module_format_money($fee, $currency)) : 'Gratuit' ?></small></span></label>
        <?php endforeach; ?>
      </div>
      <?php if (count($places) > 1): ?>
        <div class="module-form-spaced"><label for="delivery_address">Hôtel, adresse ou numéro de vol <span class="module-optional">(si livraison)</span></label>
          <input id="delivery_address" name="delivery_address" maxlength="255" value="<?= module_h($value('delivery_address')) ?>" placeholder="Vol AT 205, arrivée 14 h 30"></div>
      <?php endif; ?>
    </section>

    <?php if ($extras !== []): ?>
    <section class="module-card">
      <h2><?= module_icon('sparkle') ?>Options</h2>
      <?php foreach ($extras as $key => [$label, $perDay]): ?>
        <label class="module-check"><input type="checkbox" name="extras[]" value="<?= $key ?>" data-per-day="<?= module_h($perDay) ?>" <?= in_array($key, $chosenExtras, true) ? 'checked' : '' ?>>
          <?= module_h($label) ?> <span class="module-meta">· <?= module_h(module_format_money($perDay, $currency)) ?> / jour</span></label><br>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="module-card">
      <h2><?= module_icon('user') ?>Conducteur principal</h2>
      <div class="module-row">
        <div><label for="driver_name">Nom complet</label><input id="driver_name" name="driver_name" maxlength="150" required autocomplete="name" value="<?= module_h($value('driver_name')) ?>"></div>
        <div><label for="driver_birth_date">Date de naissance</label><input id="driver_birth_date" name="driver_birth_date" type="date" required autocomplete="bday" value="<?= module_h($value('driver_birth_date')) ?>"></div>
      </div>
      <div class="module-row">
        <div><label for="license_number">Numéro de permis</label><input id="license_number" class="module-upper" name="license_number" maxlength="40" required value="<?= module_h($value('license_number')) ?>"></div>
        <div><label for="license_issued_on">Permis obtenu le</label><input id="license_issued_on" name="license_issued_on" type="date" required value="<?= module_h($value('license_issued_on')) ?>"></div>
        <div><label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="<?= module_h($value('contact_phone')) ?>"></div>
      </div>
      <p class="module-hint">Conditions : <?= (int)$vehicle['min_driver_age'] ?> ans minimum et <?= (int)$vehicle['min_license_years'] ?> an(s) de permis. Pièce d’identité et permis à présenter à l’agence.</p>
    </section>
  </div>

  <aside>
    <section class="module-card">
      <h2><?= module_icon('car') ?>Votre voiture</h2>
      <?= car_photo_html($vehicle, 'car-photo car-photo-wide') ?>
      <?= car_viewer_html($vehicle, false) ?>
      <p><?= car_color_html($vehicle) ?></p>
    </section>
    <section class="module-card">
      <h2><?= module_icon('tag') ?>Votre prix</h2>
      <dl class="module-summary">
        <div><dt>Durée</dt><dd data-out="days"><?= $days > 0 ? $days . ($days > 1 ? ' jours' : ' jour') : '—' ?></dd></div>
        <div><dt>Location (<?= offer_old_price_html($vehicle, $currency) ?><?= module_h(module_format_money((string)$vehicle['daily_price'], $currency)) ?> / jour)<?= offer_badge_html($vehicle) ?></dt><dd data-out="rent"><?= module_h(module_format_money($quote['rent'], $currency)) ?></dd></div>
        <div><dt>Options et livraison</dt><dd data-out="extras"><?= module_h(module_format_money($quote['extras'], $currency)) ?></dd></div>
        <div class="is-total"><dt>Total</dt><dd data-out="total"><?= module_h(module_format_money($quote['total'], $currency)) ?></dd></div>
      </dl>
      <ul class="module-specs">
        <li>Caution : <?= module_h(module_format_money((string)$vehicle['deposit_amount'], $currency)) ?></li>
        <li><?= $vehicle['included_km_per_day'] === null ? 'Kilométrage illimité' : (int)$vehicle['included_km_per_day'] . ' km inclus / jour' ?></li>
        <li><?= module_icon('users') ?><?= (int)$vehicle['seats'] ?> place<?= (int)$vehicle['seats'] > 1 ? 's' : '' ?></li>
        <li><?= module_icon('gauge') ?><?= module_h(CAR_TRANSMISSIONS[$vehicle['transmission']]) ?></li>
        <?php if ((int)$vehicle['has_air_conditioning'] === 1): ?><li>Clim</li><?php endif; ?>
        <?php foreach (car_model_specs($vehicle) as [$specIcon, $specText]): ?><li><?= module_icon($specIcon) ?><?= module_h($specText) ?></li><?php endforeach; ?>
      </ul>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('send') ?>Envoyer la demande</button></div>
      <p class="module-hint">Rien n’est débité maintenant : l’agence confirme d’abord la disponibilité.</p>
    </section>
  </aside>
</form>
<?php
module_page_end();
