<?php
declare(strict_types=1);

/**
 * Module 37 — Location de voitures (client) : une agence, ses marques, puis les voitures de la marque choisie.
 * Exemple : chez Atlas Cars, le client clique sur « Ford » et ne voit que les Ford de cette agence.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/car_rental.php';

$user = module_require_user('modules/37-car-rental/agencies.php');
$db = auth_db();
$agencyId = module_input($_GET, 'agency') ?? '';
$agency = car_public_agency($db, $agencyId);
$vehicles = $agency ? car_agency_vehicles($db, (int)$agency['id']) : [];
if (!$agency || $vehicles === []) {
    synkra_render_status_page(404, 'Agence introuvable', 'Cette agence ne propose pas de voiture pour le moment.',
        [['label' => 'Voir les agences', 'href' => 'agencies.php']]);
}

$ages = [];
foreach ($vehicles as $car) $ages[car_age($car)] = ($ages[car_age($car)] ?? 0) + 1;
$age = module_choice($_GET, 'age', array_keys(CAR_AGES), '');
if (!isset($ages[$age])) $age = '';
$inAge = $age === '' ? $vehicles : array_values(array_filter($vehicles, static fn(array $car): bool => car_age($car) === $age));
$brands = [];
foreach ($inAge as $car) $brands[(string)$car['brand']] = ($brands[(string)$car['brand']] ?? 0) + 1;
ksort($brands, SORT_NATURAL | SORT_FLAG_CASE);
$brand = (string)(module_input($_GET, 'brand') ?? '');
if (!isset($brands[$brand])) $brand = '';
$shown = $brand === '' ? $inAge : array_values(array_filter($inAge, static fn(array $car): bool => (string)$car['brand'] === $brand));

$base = array_filter(['agency' => $agency['public_id'], 'age' => $age], 'strlen');
$tabs = ['' => 'Toutes les marques (' . count($inAge) . ')'];
$ageTabs = ['' => 'Toutes (' . count($vehicles) . ')'];
foreach (CAR_AGES as $key => $label) if (isset($ages[$key])) $ageTabs[$key] = $label . ' (' . $ages[$key] . ')';
foreach ($brands as $name => $count) $tabs[$name] = $name . ' (' . $count . ')';

module_page_start($brand === '' ? (string)$agency['display_name'] : $brand . ' chez ' . $agency['display_name'], [
    'area' => 'client', 'icon' => 'car', 'styles' => CAR_3D_STYLES, 'scripts' => CAR_3D_SCRIPTS,
    'eyebrow' => 'Agence de location' . ($agency['city'] ? ' · ' . $agency['city'] : ''),
    'subtitle' => count($inAge) . ' ' . ($age === 'classic' ? 'voiture(s) ancienne(s)' : ($age === 'recent' ? 'voiture(s) récente(s)' : 'voiture(s)')) . ' de ' . count($brands) . ' marque(s). Choisissez une marque pour voir ses modèles.',
    'back' => ['Toutes les agences', 'agencies.php'],
]);
?>
<?php if (count($ageTabs) > 2): ?>
  <?= module_segmented($ageTabs, $age, static fn(string $key): string => 'agency.php?' . http_build_query(array_filter(['agency' => $agency['public_id'], 'age' => $key], 'strlen')), 'Type de voiture') ?>
  <div class="car-tabs-gap"></div>
<?php endif; ?>
<?= module_segmented($tabs, $brand, static fn(string $key): string => 'agency.php?' . http_build_query($key === '' ? $base : $base + ['brand' => $key]), 'Marques') ?>

<?php if ($brand !== ''): ?>
  <section class="module-card car-brand-intro" data-reveal>
    <h2><?= module_h($brand) ?></h2>
    <?php if (isset(CAR_BRAND_INFO[$brand])): ?><p><?= module_h(CAR_BRAND_INFO[$brand]) ?></p><?php endif; ?>
    <p class="module-meta"><?= count($shown) ?> voiture(s) <?= module_h($brand) ?> chez <?= module_h((string)$agency['display_name']) ?> :
      <?= module_h(implode(', ', array_unique(array_map(static fn(array $car): string => (string)$car['model'], $shown)))) ?></p>
  </section>
<?php endif; ?>

<div class="module-favorites">
  <?php foreach ($shown as $i => $car): $link = 'book.php?' . http_build_query(['vehicle' => $car['public_id']]); ?>
    <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
      <?php if (($photo = car_photo_html($car)) !== ''): ?><div class="module-favorite-art car-photo-art"><?= $photo ?></div>
<?php else: ?><div class="module-favorite-art" aria-hidden="true"><?= module_icon('car') ?><span class="module-art-label"><?= module_h(CAR_CATEGORIES[$car['category']] ?? '') ?></span><i></i><i></i></div><?php endif; ?>
      <div class="module-favorite-body">
        <h2><?= module_h(car_label($car)) ?><?= $car['model_year'] ? ' <span class="module-meta">' . (int)$car['model_year'] . '</span>' : '' ?></h2>
        <p class="module-meta"><?= module_h(CAR_CATEGORIES[$car['category']] ?? '') ?><?= car_age($car) === 'classic' && $car['model_year'] ? ' de ' . (int)$car['model_year'] : '' ?> · <?= module_h((string)($car['city'] ?? $agency['city'] ?? '')) ?></p>
        <div class="module-spread"><?= car_color_html($car) ?><?= car_viewer_html($car, true) ?></div>
        <ul class="module-specs">
          <li><?= module_icon('users') ?><?= (int)$car['seats'] ?> places</li>
          <li><?= module_icon('gauge') ?><?= module_h(CAR_TRANSMISSIONS[$car['transmission']]) ?></li>
          <li><?= module_icon('flame') ?><?= module_h(CAR_FUELS[$car['fuel']]) ?></li>
          <?php if ((int)$car['has_air_conditioning'] === 1): ?><li>Clim</li><?php endif; ?>
          <li><?= $car['included_km_per_day'] === null ? 'Km illimités' : (int)$car['included_km_per_day'] . ' km/jour' ?></li>
          <li>Conducteur <?= (int)$car['min_driver_age'] ?> ans min., permis <?= (int)$car['min_license_years'] ?> ans</li>
        </ul>
        <p class="module-favorite-price"><?= module_h(module_format_money((string)$car['daily_price'], (string)$car['currency'])) ?> <span class="module-meta">/ jour</span></p>
        <div class="module-spread"><span class="module-meta">Caution <?= module_h(module_format_money((string)$car['deposit_amount'], (string)$car['currency'])) ?></span>
          <a class="module-button module-button-small" href="<?= module_h($link) ?>">Choisir les dates<?= module_icon('arrow-right') ?></a></div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php module_page_end();
