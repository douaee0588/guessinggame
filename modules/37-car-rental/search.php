<?php
declare(strict_types=1);

/**
 * Module 37 — Location de voitures (client) : chercher une voiture libre entre deux dates.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/car_rental.php';

$user = module_require_user('modules/37-car-rental/search.php');
$db = auth_db();

// Les dates de recherche sont saisies à l'heure du Maroc ; chaque agence recalcule
// ensuite avec son propre fuseau au moment de la réservation.
const CAR_SEARCH_TZ = 'Africa/Casablanca';
$tz = new DateTimeZone(CAR_SEARCH_TZ);
$defaultPickup = (new DateTimeImmutable('tomorrow 10:00', $tz))->format('Y-m-d\TH:i');
$defaultReturn = (new DateTimeImmutable('tomorrow 10:00', $tz))->modify('+3 days')->format('Y-m-d\TH:i');

$query = [
    'city' => mb_substr(trim(module_input($_GET, 'city') ?? ''), 0, 100),
    'category' => module_choice($_GET, 'category', array_keys(CAR_CATEGORIES), ''),
    'pickup_at' => module_input($_GET, 'pickup_at') ?? $defaultPickup,
    'return_at' => module_input($_GET, 'return_at') ?? $defaultReturn,
];
$errors = [];
[$pickupUtc, $returnUtc, $days] = car_read_period($query, CAR_SEARCH_TZ, $errors);
if ($pickupUtc !== null && $pickupUtc < gmdate('Y-m-d H:i:s')) $errors[] = 'La date de prise est déjà passée.';
$results = $errors === [] ? car_search($db, $query['city'], $query['category'], $pickupUtc, $returnUtc) : [];

module_page_start('Louer une voiture', ['area' => 'client', 'icon' => 'car', 'styles' => CAR_3D_STYLES, 'scripts' => CAR_3D_SCRIPTS,
    'subtitle' => 'Des agences de confiance, une voiture libre sur toutes vos dates, le prix exact avant de réserver.',
    'actions' => '<a class="module-button module-button-light" href="agencies.php">' . module_icon('building') . 'Voir par agence et par marque</a>']);
?>
<section class="module-card">
  <form method="get" class="module-form">
    <div class="module-row">
      <div><label for="city">Ville</label>
        <div class="module-input-icon"><?= module_icon('location') ?><input id="city" name="city" maxlength="100" value="<?= module_h($query['city']) ?>" placeholder="Casablanca, Marrakech…"></div></div>
      <div><label for="pickup_at">Prise</label><input id="pickup_at" name="pickup_at" type="datetime-local" required value="<?= module_h($query['pickup_at']) ?>"></div>
      <div><label for="return_at">Retour</label><input id="return_at" name="return_at" type="datetime-local" required value="<?= module_h($query['return_at']) ?>"></div>
      <div><label for="category">Catégorie</label><select id="category" name="category">
        <option value="">Toutes</option>
        <?php foreach (CAR_CATEGORIES as $k => $l): ?><option value="<?= $k ?>" <?= $query['category'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('search') ?>Chercher</button>
      <span class="module-meta">Heure du Maroc · <?= $days > 0 ? $days . ' jour(s) facturé(s)' : '' ?></span></div>
  </form>
</section>

<?php if ($errors !== []): ?>
  <ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul>
<?php elseif ($results === []): ?>
  <section class="module-card"><?= module_empty_state('car', 'Aucune voiture libre', 'Essayez d’autres dates, une autre ville ou toutes les catégories.') ?></section>
<?php else: ?>
  <p class="module-meta"><?= count($results) ?> voiture(s) libre(s) du <?= module_h(module_format_datetime($pickupUtc, CAR_SEARCH_TZ)) ?> au <?= module_h(module_format_datetime($returnUtc, CAR_SEARCH_TZ)) ?></p>
  <div class="module-favorites">
    <?php foreach ($results as $i => $car):
        $total = module_from_cents($days * module_cents($car['daily_price']));
        $link = 'book.php?' . http_build_query(['vehicle' => $car['public_id'], 'pickup_at' => $query['pickup_at'], 'return_at' => $query['return_at']]); ?>
      <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
        <?php if (($photo = car_photo_html($car)) !== ''): ?><div class="module-favorite-art car-photo-art"><?= $photo ?></div>
<?php else: ?><div class="module-favorite-art" aria-hidden="true"><?= module_icon('car') ?><span class="module-art-label"><?= module_h(CAR_CATEGORIES[$car['category']] ?? '') ?></span><i></i><i></i></div><?php endif; ?>
        <div class="module-favorite-body">
          <h2><?= module_h(car_label($car)) ?><?= $car['model_year'] ? ' <span class="module-meta">' . (int)$car['model_year'] . '</span>' : '' ?></h2>
          <p class="module-meta"><?= module_h($car['display_name']) ?> · <?= module_h($car['city'] ?? $car['business_city'] ?? '') ?></p>
          <div class="module-spread"><?= car_color_html($car) ?><?= car_viewer_html($car, true) ?></div>
          <ul class="module-specs">
            <li><?= module_icon('users') ?><?= (int)$car['seats'] ?> places</li>
            <li><?= module_icon('gauge') ?><?= module_h(CAR_TRANSMISSIONS[$car['transmission']]) ?></li>
            <li><?= module_icon('flame') ?><?= module_h(CAR_FUELS[$car['fuel']]) ?></li>
            <?php if ((int)$car['has_air_conditioning'] === 1): ?><li>Clim</li><?php endif; ?>
            <li><?= $car['included_km_per_day'] === null ? 'Km illimités' : (int)$car['included_km_per_day'] . ' km/jour' ?></li>
            <?php foreach (car_model_specs($car) as [$specIcon, $specText]): ?><li><?= module_icon($specIcon) ?><?= module_h($specText) ?></li><?php endforeach; ?>
          </ul>
          <p class="module-favorite-price"><?= module_h(module_format_money($total, (string)$car['currency'])) ?>
            <span class="module-meta">· <?= offer_old_price_html($car, (string)$car['currency']) ?><?= module_h(module_format_money((string)$car['daily_price'], (string)$car['currency'])) ?> / jour</span></p>
          <div class="module-spread"><span class="module-meta">Caution <?= module_h(module_format_money((string)$car['deposit_amount'], (string)$car['currency'])) ?></span>
            <a class="module-button module-button-small" href="<?= module_h($link) ?>">Réserver<?= module_icon('arrow-right') ?></a></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif;
module_page_end();
