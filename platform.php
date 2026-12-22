<?php
declare(strict_types=1);
/**
 * SYNKRA — interface client : tous les services, présentés par famille.
 * L'interface entreprise est sur entreprises.php ; l'administration n'apparaît
 * que dans le menu d'un compte administrateur.
 */
require_once __DIR__ . '/backend/platform_page.php';
$ctx = platform_page_context();

/** [nom, phrase, photo, 'cover' ou 'contain', lien] par famille */
$families = [
    ['Réserver', 'une salle, un véhicule, un chef', [
        ['Salles et coworking', 'Un bureau pour la journée, une salle pour votre réunion de demain.', 'assets/images/salle-reunion-lumineuse.jpg', 'cover', 'modules/43-rooms/browse.php'],
        ['Location de voitures', 'Citadines, 4x4 et voitures anciennes de collection, par agence.', 'assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'contain', 'modules/37-car-rental/agencies.php?kind=car'],
        ['Motos et scooters', 'Le scooter pour la ville, la moto pour la route de l’Atlas.', 'assets/cars/photos/honda-cbr250rr--noir.webp', 'contain', 'modules/37-car-rental/agencies.php?kind=moto'],
        ['Quads', 'Désert, palmeraie, montagne : le quad qu’il vous faut.', 'assets/cars/photos/cfmoto-cforce-1000-touring--noir.webp', 'contain', 'modules/37-car-rental/agencies.php?kind=quad'],
        ['Chef à domicile', 'Un chef cuisine chez vous : dîner, ftour, henné, anniversaire.', 'assets/chef/photos/service.webp', 'cover', 'modules/39-private-chef/book.php'],
    ]],
    ['Commander', 'à table, à emporter, pour la fête', [
        ['Cuisine marocaine', 'Tajines, couscous, pastilla, harira, livrés ou à emporter.', 'assets/food/photos/couscous-7.webp', 'cover', 'modules/38-moroccan-food/order.php'],
        ['Traiteur et réceptions', 'Mariages, fiançailles, aqiqa : buffets et service pour tous vos invités.', 'assets/food/photos/nour-buffet-jardin.webp', 'cover', 'modules/38-moroccan-food/order.php?type=traiteur'],
        ['Pâtisserie marocaine', 'Cornes de gazelle, chebakia, ghriba et plateaux sur commande.', 'assets/food/photos/chebakia.webp', 'cover', 'modules/38-moroccan-food/order.php?type=patisserie'],
    ]],
    ['Louer', 'pour un grand jour ou une balade', [
        ['Caftans et tenues', 'Caftan, takchita, djellaba et parures pour les grands jours.', 'assets/outfits/photos/temara-caftan-blanc.webp', 'cover', 'modules/40-item-rental/browse.php?type=outfit_rental'],
        ['Vélos et scooters', 'Vélo de ville ou électrique, à la journée, le long de la mer.', 'assets/bikes/photos/velos-plage.webp', 'cover', 'modules/40-item-rental/browse.php?type=bike_scooter'],
    ]],
    ['Vivre', 'apprendre, explorer, prendre soin de soi', [
        ['Excursions et guides', 'Nuit sous les étoiles, Atlas, médina : votre place avec un guide.', 'assets/experiences/photos/desert-camp-feu.webp', 'cover', 'modules/41-experiences/browse.php?type=desert_tours'],
        ['Cours de cuisine', 'Le tajine, le pain et les pâtisseries, appris avec une cheffe.', 'assets/experiences/photos/cuisine-preparation.webp', 'cover', 'modules/41-experiences/browse.php?type=cooking_class'],
        ['Hammam et spa', 'Hammam, gommage au savon noir, massage à l’argan.', 'assets/spa/photos/hammam.webp', 'cover', 'modules/42-appointments/browse.php?type=hammam_spa'],
        ['Studio photo', 'Portrait, séance famille, photo professionnelle.', 'assets/studio/photos/plateau-blanc.webp', 'cover', 'modules/42-appointments/browse.php?type=photo_studio'],
        ['Chauffeur privé', 'Transfert aéroport ou chauffeur pour toute la journée.', 'assets/driver/photos/berline-van.webp', 'cover', 'modules/42-appointments/browse.php?type=driver_service'],
    ]],
];
$promises = [
    ['check', 'Confirmé par e-mail', 'Chaque demande est enregistrée, puis confirmée par le professionnel.'],
    ['tag', 'Prix affichés', 'Vous voyez le prix avant de réserver. Pas de surprise sur place.'],
    ['star', 'Avis vérifiés', 'Seuls les clients qui ont vraiment réservé peuvent laisser un avis.'],
    ['calendar', 'Tout dans un compte', 'Réservations, commandes, locations : tout se suit au même endroit.'],
];
$exploreUrl = $ctx['user'] ? 'modules/00-services/index.php' : 'login.php?theme=platform&mode=signup&next=platform';

platform_page_header($ctx, 'SYNKRA — Le Maroc qui vous fait envie, réservé en un clic',
    'Salles, voitures, tajines, caftans, hammam, excursions : réservez et commandez auprès des meilleurs professionnels marocains.',
    [['Services', '#services'], ['Pourquoi SYNKRA', '#confiance']], ['Vous êtes une entreprise ?', 'entreprises.php'],
    $ctx['user'] ? 'Tous les services' : 'Créer mon compte', $exploreUrl);
?>
<main id="main">
  <section class="hero" aria-labelledby="headline">
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <p class="eyebrow"><?= auth_h(t('Réservez au Maroc')) ?></p>
        <h1 id="headline"><?= auth_h(t('Une envie ce soir ?')) ?> <em><?= auth_h(t('Elle se réserve ici.')) ?></em></h1>
        <p class="lead"><?= auth_h(t('Une salle pour demain, un tajine ce soir, un caftan pour le mariage, une nuit sous les étoiles du désert. Choisissez, réservez, c’est confirmé.')) ?></p>
        <div class="actions">
          <a class="btn btn-primary" href="#services"><?= auth_h(t('Découvrir les services')) ?><?= platform_arrow() ?></a>
          <a class="btn btn-ghost" href="<?= auth_h($ctx['user'] ? 'reservations.php?theme=platform' : 'login.php?theme=platform&next=platform') ?>"><?= auth_h(t($ctx['user'] ? 'Mes réservations' : 'Se connecter')) ?></a>
        </div>
        <ul class="hero-points">
          <li><?= platform_icon('shield') ?><?= auth_h(t('Professionnels vérifiés')) ?></li>
          <li><?= platform_icon('tag') ?><?= auth_h(t('Prix clairs')) ?></li>
          <li><?= platform_icon('bell') ?><?= auth_h(t('Confirmation par e-mail')) ?></li>
        </ul>
      </div>
      <nav class="arches" aria-label="<?= auth_h(t('Quelques services')) ?>">
        <a class="arch" href="modules/42-appointments/browse.php?type=hammam_spa"><img src="assets/spa/photos/hammam.webp" alt=""><span><?= auth_h(t('Hammam et spa')) ?></span></a>
        <a class="arch" href="modules/38-moroccan-food/order.php"><img src="assets/food/photos/couscous-7.webp" alt=""><span><?= auth_h(t('Cuisine')) ?></span></a>
        <a class="arch" href="modules/41-experiences/browse.php?type=desert_tours"><img src="assets/platform/hero/caravane-dunes.webp" alt=""><span><?= auth_h(t('Excursions')) ?></span></a>
        <a class="arch" href="modules/40-item-rental/browse.php?type=outfit_rental"><img src="assets/platform/hero/caftan-salon.webp" alt=""><span><?= auth_h(t('Caftans')) ?></span></a>
        <a class="arch" href="modules/39-private-chef/book.php"><img src="assets/chef/photos/service.webp" alt=""><span><?= auth_h(t('Chef à domicile')) ?></span></a>
        <p class="mosaic-badge"><?= platform_icon('check') ?><?= auth_h(t('Réservation confirmée')) ?></p>
      </nav>
    </div>
  </section>

  <section id="services" class="section" aria-labelledby="services-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow"><?= auth_h(t('Tous les services')) ?></p><h2 id="services-title"><?= auth_h(t('Qu’est-ce qui vous ferait plaisir ?')) ?></h2><p><?= auth_h(t('Quatre familles et seize services, tenus par des professionnels marocains.')) ?></p></div>
      <?php foreach ($families as [$family, $hint, $items]): ?>
        <h3 class="group-title"><?= auth_h(t($family)) ?> <span><?= auth_h(t($hint)) ?></span></h3>
        <div class="cards cards-<?= count($items) ?>">
          <?php foreach ($items as [$name, $line, $photo, $fit, $href]): ?>
            <a class="card" href="<?= auth_h($href) ?>">
              <span class="card-photo<?= $fit === 'contain' ? ' is-contain' : '' ?>"><img src="<?= auth_h($photo) ?>" alt="" loading="lazy" width="600" height="412"><span class="card-tag"><?= auth_h(t($family)) ?></span></span>
              <span class="card-body"><h3><?= auth_h(t($name)) ?></h3><p><?= auth_h(t($line)) ?></p><span class="card-go"><?= auth_h(t('Voir')) ?><?= platform_arrow() ?></span></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section id="confiance" class="section studio" aria-labelledby="confiance-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow"><?= auth_h(t('Pourquoi SYNKRA')) ?></p><h2 id="confiance-title"><?= auth_h(t('Réserver en confiance.')) ?></h2></div>
      <ul class="features is-four">
        <?php foreach ($promises as [$icon, $title, $text]): ?>
          <li class="feature"><span class="feature-icon"><?= platform_icon($icon) ?></span><h3><?= auth_h(t($title)) ?></h3><p><?= auth_h(t($text)) ?></p></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <section class="finale" aria-labelledby="finale-title">
    <div class="wrap">
      <div class="finale-card">
        <div class="finale-copy">
          <p class="eyebrow"><?= auth_h(t('Pour les professionnels')) ?></p>
          <h2 id="finale-title"><?= auth_h(t('Vous avez un savoir-faire ?')) ?> <em><?= auth_h(t('Donnez-lui sa page.')) ?></em></h2>
          <p><?= auth_h(t('Hammam, cuisine, location, salles : créez la page de votre business et recevez vos réservations en ligne.')) ?></p>
          <div class="actions"><a class="btn btn-light" href="entreprises.php"><?= auth_h(t('Découvrir l’espace entreprise')) ?><?= platform_arrow() ?></a></div>
        </div>
        <div class="finale-photo"><img src="assets/platform/photos/marchand-epices.webp" alt="<?= auth_h(t('Un marchand d’épices dans sa boutique')) ?>" loading="lazy"></div>
      </div>
    </div>
  </section>
</main>
<?php platform_page_footer($ctx);
