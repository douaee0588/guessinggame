<?php
/**
 * Diaporama simple des pages de connexion : une vraie photo par service, qui change toute seule.
 * Seules des photos réelles sont utilisées. Les photos de véhicules (sur fond clair) sont montrées en entier.
 * Pour ajouter un service : ajoutez une ligne [photo, service, phrase, 'cover' ou 'contain'].
 */
$authSlides = [
    ['assets/images/salle-reunion-lumineuse.jpg', 'Salles de réunion', 'Une salle lumineuse pour vos réunions, à l’heure ou à la journée.', 'cover'],
    ['assets/images/salle-conseil-bois.jpg', 'Salles de conseil', 'De grandes tables pour vos comités et vos formations.', 'cover'],
    ['assets/images/salle-direction-vue.jpg', 'Bureaux de direction', 'Un bureau calme avec vue, pour vos rendez-vous importants.', 'cover'],
    ['assets/chef/photos/ftour-2.webp', 'Chef à domicile', 'Un chef cuisine chez vous pour un dîner, un ftour ou une fête.', 'cover'],
    ['assets/food/photos/couscous-7.webp', 'Cuisine marocaine', 'Couscous, tajines et rfissa, livrés ou à emporter.', 'cover'],
    ['assets/food/photos/chebakia.webp', 'Pâtisserie marocaine', 'Chebakia, cornes de gazelle et briouates au miel.', 'cover'],
    ['assets/outfits/photos/takchita-emeraude.webp', 'Caftans et tenues', 'Takchitas, caftans et djellabas à louer pour le mariage ou l’Aïd.', 'cover'],
    ['assets/spa/photos/hammam.webp', 'Hammam et spa', 'Vapeur, savon noir et gommage au kessa, puis un thé au salon de repos.', 'cover'],
    ['assets/studio/photos/enfants.webp', 'Studio photo', 'Séance en famille, portrait professionnel, photos de bébé ou podcast.', 'cover'],
    ['assets/driver/photos/aeroport.webp', 'Chauffeur privé', 'Un chauffeur vous attend à l’aéroport, en berline ou en van.', 'cover'],
    ['assets/bikes/photos/velos-plage.webp', 'Vélos et scooters', 'Vélo de ville, vélo électrique ou scooter, à la journée.', 'cover'],
    ['assets/experiences/photos/cuisine-preparation.webp', 'Cours de cuisine', 'Tajine, couscous et pain avec une cheffe, puis on déjeune ensemble.', 'cover'],
    ['assets/experiences/photos/desert-camp-feu.webp', 'Excursions', 'Une nuit au désert de Merzouga, dans un camp sous les étoiles.', 'cover'],
    ['assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'Location de voitures', 'Par agence et par marque, dans leur vraie couleur.', 'contain'],
    ['assets/cars/photos/mercedes-300sl--rouge.webp', 'Voitures anciennes', 'Pour un mariage, une cérémonie ou une séance photo.', 'contain'],
    ['assets/cars/photos/cfmoto-cforce-1000-touring--noir.webp', 'Location de quads', 'Pour le désert, la palmeraie et la montagne.', 'contain'],
    ['assets/cars/photos/kerox-mini-quad--noir.webp', 'Pour les enfants', 'Mini quads et mini motos bridés, sous la surveillance d’un adulte.', 'contain'],
];
?>
<div class="auth-slides" data-auth-slides aria-roledescription="diaporama" aria-label="Les services de SYNKRA">
  <?php foreach ($authSlides as $i => [$src, $name, $line, $fit]): ?>
    <figure class="auth-slide is-<?= $fit ?><?= $i === 0 ? ' is-active' : '' ?>"<?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
      <img src="<?= htmlspecialchars($src, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($name, ENT_QUOTES) ?>"<?= $i === 0 ? '' : ' loading="lazy"' ?>>
      <figcaption><strong><?= htmlspecialchars($name, ENT_QUOTES) ?></strong><span><?= htmlspecialchars($line, ENT_QUOTES) ?></span></figcaption>
    </figure>
  <?php endforeach; ?>
  <div class="auth-slide-dots" aria-hidden="true"><?php foreach ($authSlides as $i => $s): ?><i<?= $i === 0 ? ' class="is-active"' : '' ?>></i><?php endforeach; ?></div>
</div>
