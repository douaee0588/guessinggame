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
    synkra_render_status_page(404, 'Agence introuvable', 'Cette agence ne propose pas de véhicule pour le moment.',
        [['label' => 'Voir les agences', 'href' => 'agencies.php']]);
}

$count = static function (array $list, callable $key): array {
    $counts = [];
    foreach ($list as $item) $counts[$key($item)] = ($counts[$key($item)] ?? 0) + 1;
    return $counts;
};
// 1. Voitures, motos et scooters, quads  2. modèles récents ou anciens  3. marque
$kinds = $count($vehicles, 'car_kind');
// Chaque type de véhicule reste dans sa propre catégorie.
$kind = module_choice($_GET, 'kind', array_keys(CAR_KINDS), 'car');
if (!isset($kinds[$kind])) $kind = (string)array_key_first($kinds);
$inKind = array_values(array_filter($vehicles, static fn(array $v): bool => car_kind($v) === $kind));
$ages = $count($inKind, 'car_age');
$age = module_choice($_GET, 'age', array_keys(CAR_AGES), '');
if (!isset($ages[$age])) $age = '';
$inAge = $age === '' ? $inKind : array_values(array_filter($inKind, static fn(array $v): bool => car_age($v) === $age));
$brands = $count($inAge, static fn(array $v): string => (string)$v['brand']);
ksort($brands, SORT_NATURAL | SORT_FLAG_CASE);
$brand = (string)(module_input($_GET, 'brand') ?? '');
if (!isset($brands[$brand])) $brand = '';
$shown = $brand === '' ? $inAge : array_values(array_filter($inAge, static fn(array $v): bool => (string)$v['brand'] === $brand));

$url = static fn(array $q): string => 'agency.php?' . http_build_query(array_filter(['agency' => $agency['public_id']] + $q, 'strlen'));
$ageTabs = ['' => 'Tous les modèles (' . count($inKind) . ')'];
foreach (CAR_AGES as $key => $label) if (isset($ages[$key])) $ageTabs[$key] = $label . ' (' . $ages[$key] . ')';
$tabs = ['' => 'Toutes les marques (' . count($inAge) . ')'];
foreach ($brands as $name => $n) $tabs[$name] = $name . ' (' . $n . ')';
$noun = ['car' => 'voiture(s)', 'moto' => 'moto(s) et scooter(s)', 'quad' => 'quad(s)', 'kids' => 'véhicule(s) pour enfants'][$kind] ?? 'véhicule(s)';

module_page_start($brand === '' ? (string)$agency['display_name'] : $brand . ' chez ' . $agency['display_name'], [
    'shop' => (string)$agency['public_id'],
    'area' => 'client', 'icon' => 'car', 'styles' => CAR_3D_STYLES, 'scripts' => CAR_3D_SCRIPTS,
    'eyebrow' => 'Agence de location' . ($agency['city'] ? ' · ' . $agency['city'] : ''),
    'subtitle' => count($inAge) . ' ' . $noun . ($age === 'classic' ? ' de collection' : '') . ' de ' . count($brands) . ' marque(s). Choisissez une marque pour voir ses modèles.',
    'back' => ['Toutes les agences', 'agencies.php?kind=' . $kind],
]);
?>
<?php if (count($ageTabs) > 2): ?>
  <?= module_segmented($ageTabs, $age, static fn(string $key): string => $url(['kind' => $kind, 'age' => $key]), 'Récents ou anciens') ?>
  <div class="car-tabs-gap"></div>
<?php endif; ?>
<?= module_segmented($tabs, $brand, static fn(string $key): string => $url(['kind' => $kind, 'age' => $age, 'brand' => $key]), 'Marques') ?>

<?php if ($brand !== ''): ?>
  <section class="module-card car-brand-intro" data-reveal>
    <h2><?= module_h($brand) ?></h2>
    <?php if (isset(CAR_BRAND_INFO[$brand])): ?><p><?= module_h(CAR_BRAND_INFO[$brand]) ?></p><?php endif; ?>
    <p class="module-meta"><?= count($shown) ?> <?= $noun ?> <?= module_h($brand) ?> chez <?= module_h((string)$agency['display_name']) ?> :
      <?= module_h(implode(', ', array_unique(array_map(static fn(array $car): string => (string)$car['model'], $shown)))) ?></p>
  </section>
<?php endif; ?>

<div class="module-favorites">
  <?php foreach ($shown as $i => $car): $link = 'book.php?' . http_build_query(['vehicle' => $car['public_id']]); ?>
    <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
      <?php if (($photo = car_photo_html($car)) !== ''): ?><div class="module-favorite-art car-photo-art"><?= $photo ?></div>
<?php else: ?><div class="module-favorite-art" aria-hidden="true"><?= module_icon('car') ?><span class="module-art-label"><?= module_h(CAR_CATEGORIES[$car['category']] ?? '') ?></span><i></i><i></i></div><?php endif; ?>
      <div class="module-favorite-body">
        <?= module_popular_badge($car) ?>
        <h2><?= module_h(car_label($car)) ?><?= $car['model_year'] ? ' <span class="module-meta">' . (int)$car['model_year'] . '</span>' : '' ?></h2>
        <p class="module-meta"><?= module_h(CAR_CATEGORIES[$car['category']] ?? '') ?><?= car_age($car) === 'classic' && $car['model_year'] ? ' de ' . (int)$car['model_year'] : '' ?> · <?= module_h((string)($car['city'] ?? $agency['city'] ?? '')) ?></p>
        <?php if (($info = car_model_info($car)) !== ''): ?><p class="car-model-info"><?= module_h($info) ?></p><?php endif; ?>
        <div class="module-spread"><?= car_color_html($car) ?><?= car_viewer_html($car, true) ?></div>
        <ul class="module-specs">
          <li><?= module_icon('users') ?><?= (int)$car['seats'] ?> place<?= (int)$car['seats'] > 1 ? 's' : '' ?></li>
          <li><?= module_icon('gauge') ?><?= module_h(CAR_TRANSMISSIONS[$car['transmission']]) ?></li>
          <li><?= module_icon('flame') ?><?= module_h(CAR_FUELS[$car['fuel']]) ?></li>
          <?php if (car_kind($car) === 'car' && (int)$car['has_air_conditioning'] === 1): ?><li>Clim</li><?php endif; ?>
          <li><?= $car['included_km_per_day'] === null ? 'Km illimités' : (int)$car['included_km_per_day'] . ' km/jour' ?></li>
          <?php foreach (car_model_specs($car) as [$specIcon, $specText]): ?><li><?= module_icon($specIcon) ?><?= module_h($specText) ?></li><?php endforeach; ?>
          <li><?= car_kind($car) === 'kids' ? 'À partir de ' . (int)$car['min_driver_age'] . ' ans' : 'Conducteur ' . (int)$car['min_driver_age'] . ' ans min.' . ((int)$car['min_license_years'] > 0 ? ', permis ' . (int)$car['min_license_years'] . ' an(s)' : '') ?></li>
        </ul>
        <?= offer_badge_html($car) ?>
        <p class="module-favorite-price"><?= offer_old_price_html($car, (string)$car['currency']) ?><?= module_h(module_format_money((string)$car['daily_price'], (string)$car['currency'])) ?> <span class="module-meta">/ jour</span></p>
        <div class="module-spread"><span class="module-meta">Caution <?= module_h(module_format_money((string)$car['deposit_amount'], (string)$car['currency'])) ?></span>
          <a class="module-button module-button-small" href="<?= module_h($link) ?>">Choisir les dates<?= module_icon('arrow-right') ?></a></div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php module_page_end();
