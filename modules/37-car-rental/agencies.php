<?php
declare(strict_types=1);

/**
 * Module 37 — Location de voitures (client) : les agences, chacune avec ses marques.
 * Le client choisit une agence, puis une marque, puis la voiture (agency.php).
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/car_rental.php';

$user = module_require_user('modules/37-car-rental/agencies.php');
$db = auth_db();
$city = mb_substr(trim(module_input($_GET, 'city') ?? ''), 0, 100);
$age = module_choice($_GET, 'age', array_keys(CAR_AGES), '');
$agencies = car_agencies($db, $city, $age);

module_page_start('Louer une voiture', ['area' => 'client', 'icon' => 'car', 'styles' => CAR_3D_STYLES,
    'subtitle' => 'Choisissez une agence, puis la marque et la voiture qui vous conviennent.',
    'actions' => '<a class="module-button module-button-light" href="search.php">' . module_icon('calendar') . 'Chercher par dates</a>']);
?>
<section class="module-card">
  <form method="get" class="module-form">
    <div class="module-row">
      <div><label for="city">Ville</label>
        <div class="module-input-icon"><?= module_icon('location') ?><input id="city" name="city" maxlength="100" value="<?= module_h($city) ?>" placeholder="Casablanca, Marrakech…"></div></div>
    </div>
    <?php if ($age !== ''): ?><input type="hidden" name="age" value="<?= module_h($age) ?>"><?php endif; ?>
    <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('search') ?>Voir les agences</button>
      <?php if ($city !== ''): ?><a class="module-button module-button-ghost" href="agencies.php">Toutes les villes</a><?php endif; ?></div>
  </form>
</section>

<?= module_segmented(['' => 'Toutes les voitures'] + CAR_AGES, $age, static fn(string $key): string => 'agencies.php' . (($q = http_build_query(array_filter(['city' => $city, 'age' => $key], 'strlen'))) !== '' ? '?' . $q : ''), 'Type de voiture') ?>
<?php if ($age === 'classic'): ?>
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Voitures anciennes de collection</h2>
    <p>Des voitures d’époque entretenues par les agences, pour un mariage, une cérémonie, un tournage, une séance photo ou une balade : Renault 4L, Citroën 2CV, Peugeot 404, Coccinelle, Mercedes 300 SL… Chaque voiture garde son caractère d’origine : vérifiez la boîte de vitesses et le nombre de places avant de réserver.</p>
  </section>
<?php endif; ?>

<?php if ($agencies === []): ?>
  <section class="module-card"><?= module_empty_state('car', 'Aucune agence pour le moment', $age === 'classic' ? 'Aucune agence ne propose encore de voiture ancienne' . ($city !== '' ? ' dans cette ville' : '') . '.' : ($city !== '' ? 'Aucune agence n’a de voiture disponible dans cette ville. Essayez une autre ville.' : 'Les agences de location apparaîtront ici dès qu’elles auront ajouté leurs voitures.')) ?></section>
<?php else: ?>
  <p class="module-meta"><?= count($agencies) ?> agence(s) de location</p>
  <div class="module-favorites">
    <?php foreach ($agencies as $i => $agency): $link = 'agency.php?' . http_build_query(array_filter(['agency' => $agency['public_id'], 'age' => $age], 'strlen')); ?>
      <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
        <?php if ($agency['cover'] !== null): ?><div class="module-favorite-art car-photo-art"><?= car_photo_html($agency['cover']) ?></div>
<?php else: ?><div class="module-favorite-art" aria-hidden="true"><?= module_icon('car') ?><i></i><i></i></div><?php endif; ?>
        <div class="module-favorite-body">
          <h2><?= module_h($agency['display_name']) ?></h2>
          <p class="module-meta"><?= module_h($agency['city']) ?> · <?= (int)$agency['cars'] ?> voiture(s)</p>
          <ul class="module-specs">
            <?php foreach ($agency['brands'] as $brand => $count): ?>
              <li><a href="<?= module_h($link . '&' . http_build_query(['brand' => $brand])) ?>"><?= module_h($brand) ?></a> <span class="module-meta">(<?= (int)$count ?>)</span></li>
            <?php endforeach; ?>
          </ul>
          <p class="module-favorite-price">À partir de <?= module_h(module_format_money($agency['min_price'], $agency['currency'])) ?> <span class="module-meta">/ jour</span></p>
          <div class="module-spread"><span></span>
            <a class="module-button module-button-small" href="<?= module_h($link) ?>">Voir les voitures<?= module_icon('arrow-right') ?></a></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php module_page_end();
