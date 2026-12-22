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
$kind = module_choice($_GET, 'kind', array_keys(CAR_KINDS), 'car');
$kindTitle = ['car' => 'Location de voitures', 'moto' => 'Location de motos et scooters', 'quad' => 'Location de quads', 'kids' => 'Quads et motos pour enfants'][$kind];
$age = module_choice($_GET, 'age', array_keys(CAR_AGES), '');
$agencies = car_agencies($db, $city, $age, $kind);
$url = static fn(array $q): string => 'agencies.php' . (($query = http_build_query(array_filter($q, 'strlen'))) !== '' ? '?' . $query : '');

module_page_start($kindTitle, ['area' => 'client', 'icon' => 'car', 'styles' => CAR_3D_STYLES,
    'subtitle' => 'Choisissez une agence, puis la marque et le véhicule qui vous conviennent.',
    'actions' => '<a class="module-button module-button-light" href="search.php">' . module_icon('calendar') . 'Chercher par dates</a>']);
?>
<section class="module-card">
  <form method="get" class="module-form">
    <div class="module-row">
      <div><label for="city">Ville</label>
        <div class="module-input-icon"><?= module_icon('location') ?><input id="city" name="city" maxlength="100" value="<?= module_h($city) ?>" placeholder="Casablanca, Marrakech…"></div></div>
    </div>
    <?php if ($age !== ''): ?><input type="hidden" name="age" value="<?= module_h($age) ?>"><?php endif; ?>
    <input type="hidden" name="kind" value="<?= module_h($kind) ?>">
    <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('search') ?>Voir les agences</button>
      <?php if ($city !== ''): ?><a class="module-button module-button-ghost" href="agencies.php">Toutes les villes</a><?php endif; ?></div>
  </form>
</section>

<?php if (!in_array($kind, ['quad', 'kids'], true)): ?><?= module_segmented(['' => 'Tous les modèles'] + CAR_AGES, $age, static fn(string $key): string => $url(['city' => $city, 'kind' => $kind, 'age' => $key]), 'Récents ou anciens') ?><?php endif; ?>
<?php if ($kind === 'quad'): ?>
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Quads</h2>
    <p>Des quads à transmission intégrale pour les pistes, le sable et les cailloux : balade dans le désert, la palmeraie ou la montagne. Vérifiez auprès de l’agence le permis demandé, l’équipement fourni (casque, lunettes) et si un guide accompagne la sortie.</p>
  </section>
<?php elseif ($kind === 'kids'): ?>
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Quads et motos pour enfants</h2>
    <p>Des mini quads et des mini motos à vitesse bridée, avec coupe-circuit, pour que les enfants apprennent à rouler en sécurité. Toujours avec un casque et sous la surveillance d’un adulte ; vérifiez auprès de l’agence l’âge conseillé et l’équipement fourni.</p>
  </section>
<?php elseif ($kind === 'moto'): ?>
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Motos et scooters</h2>
    <p>Des scooters pour circuler en ville et des motos pour la route et les voyages. Vérifiez auprès de l’agence le permis demandé selon la cylindrée et l’équipement fourni (casque, gants).</p>
  </section>
<?php endif; ?>
<?php if ($age === 'classic' && $kind !== 'quad'): ?>
  <section class="module-card car-brand-intro" data-reveal>
    <h2>Modèles anciens de collection</h2>
    <p>Des voitures et des motos d’époque entretenues par les agences, pour un mariage, une cérémonie, un tournage, une séance photo ou une balade : Renault 4L, Citroën 2CV, Peugeot 404, Coccinelle, Mercedes 300 SL… Chacune garde son caractère d’origine : vérifiez la boîte de vitesses et le nombre de places avant de réserver.</p>
  </section>
<?php endif; ?>

<?php if ($agencies === []): ?>
  <section class="module-card"><?= module_empty_state('car', 'Aucune agence pour le moment', 'Aucune agence ne propose encore de ' . ['car' => 'voiture', 'moto' => 'moto ou de scooter', 'quad' => 'quad', 'kids' => 'quad ou de moto pour enfants'][$kind] . ($age === 'classic' ? ' ancien(ne) de collection' : '') . ($city !== '' ? ' dans cette ville. Essayez une autre ville.' : '. Les agences apparaîtront ici dès qu’elles en auront ajouté.')) ?></section>
<?php else: ?>
  <p class="module-meta"><?= count($agencies) ?> agence(s) de location</p>
  <div class="module-favorites">
    <?php foreach ($agencies as $i => $agency): $link = 'agency.php?' . http_build_query(array_filter(['agency' => $agency['public_id'], 'kind' => $kind, 'age' => $age], 'strlen')); ?>
      <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
        <?php if (($cover = business_media_cover((string)$agency['public_id']) ?? CAR_AGENCY_COVERS[$agency['public_id']] ?? null) !== null): ?><div class="module-favorite-art has-photo is-cover" aria-hidden="true"><img src="<?= module_h(module_url($cover)) ?>" alt="" loading="lazy"></div>
<?php elseif ($agency['cover'] !== null): ?><div class="module-favorite-art car-photo-art"><?= car_photo_html($agency['cover']) ?></div>
<?php else: ?><div class="module-favorite-art" aria-hidden="true"><?= module_icon('car') ?><i></i><i></i></div><?php endif; ?>
        <div class="module-favorite-body">
          <h2><?= module_h($agency['display_name']) ?></h2>
          <p class="module-meta"><?= module_h($agency['city']) ?> · <?= (int)$agency['cars'] ?> véhicule(s)</p>
          <ul class="module-specs">
            <?php foreach ($agency['brands'] as $brand => $count): ?>
              <li><a href="<?= module_h($link . '&' . http_build_query(['brand' => $brand])) ?>"><?= module_h($brand) ?></a> <span class="module-meta">(<?= (int)$count ?>)</span></li>
            <?php endforeach; ?>
          </ul>
          <p class="module-favorite-price">À partir de <?= module_h(module_format_money($agency['min_price'], $agency['currency'])) ?> <span class="module-meta">/ jour</span></p>
          <div class="module-spread"><span></span>
            <a class="module-button module-button-small" href="<?= module_h($link) ?>">Voir les véhicules<?= module_icon('arrow-right') ?></a></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php module_page_end();
