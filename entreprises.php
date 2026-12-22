<?php
declare(strict_types=1);
/**
 * SYNKRA — interface entreprise : créer son business sur la plateforme.
 * Les métiers, le studio d'identité (aperçu en direct, rien n'est enregistré),
 * les outils inclus et les trois modèles de page.
 */
require_once __DIR__ . '/backend/platform_page.php';
$ctx = platform_page_context();
$build = $ctx['build'];
$mine = $ctx['mine'];

/** clé => [métier, phrase, photo, 'cover'|'contain', nom d'exemple, phrase d'exemple, 3 prestations [nom, prix]] */
$trades = [
    'salles' => ['Salles et coworking', 'Vos salles se réservent même pendant que vous dormez.', 'assets/images/salle-reunion-lumineuse.jpg', 'cover', 'Atlas Business Center', 'Des salles lumineuses, réservées en un clic.', [['Salle de réunion', '150 MAD / h'], ['Poste coworking', '90 MAD / jour'], ['Bureau privé', '400 MAD / jour']]],
    'vehicules' => ['Location de véhicules', 'Voitures, motos et quads : votre parc en vitrine, vos clés jamais au repos.', 'assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'contain', 'Sahara Cars', 'La route est à vous, la voiture est prête.', [['Citadine', '300 MAD / jour'], ['4x4', '900 MAD / jour'], ['Quad 2 h', '600 MAD']]],
    'cuisine' => ['Cuisine marocaine', 'Votre tajine mérite plus de tables que votre salle n’en a.', 'assets/food/photos/couscous-7.webp', 'cover', 'Dar Zitoun', 'La cuisine de la maison, livrée chez vous.', [['Couscous royal', '120 MAD'], ['Tajine kefta', '85 MAD'], ['Pastilla', '140 MAD']]],
    'traiteur' => ['Traiteur et pâtisserie', 'Mariages, fiançailles, Aïd : vos commandes arrivent déjà organisées.', 'assets/food/photos/chebakia.webp', 'cover', 'Délices de Fès', 'Les douceurs de nos fêtes, sur commande.', [['Plateau 1 kg', '260 MAD'], ['Méchoui', '1 800 MAD'], ['Buffet thé', 'sur devis']]],
    'chef' => ['Chef à domicile', 'Un agenda plein, sans un seul appel manqué.', 'assets/chef/photos/service.webp', 'cover', 'Chef Salma', 'Un dîner marocain, chez vous.', [['Dîner 6 pers.', '1 500 MAD'], ['Ftour', '900 MAD'], ['Atelier', '600 MAD']]],
    'caftans' => ['Caftans et tenues', 'Chaque caftan loué, c’est une fête qui parle de vous.', 'assets/outfits/photos/temara-caftan-blanc.webp', 'cover', 'Lalla Couture', 'Le caftan de votre grand jour, en location.', [['Takchita', '800 MAD'], ['Caftan', '500 MAD'], ['Parure', '300 MAD']]],
    'velos' => ['Vélos et scooters', 'Des vélos qui roulent, pas qui attendent.', 'assets/bikes/photos/velos-plage.webp', 'cover', 'Corniche Bike', 'La ville à vélo, à votre rythme.', [['Vélo de ville', '80 MAD / jour'], ['Vélo électrique', '150 MAD / jour'], ['Scooter', '250 MAD / jour']]],
    'excursions' => ['Excursions et guides', 'Le désert se réserve avant même l’atterrissage.', 'assets/experiences/photos/desert-camp-feu.webp', 'cover', 'Merzouga Nights', 'Une nuit sous les étoiles, réservée d’avance.', [['Nuit au désert', '950 MAD'], ['Balade dromadaire', '250 MAD'], ['Atlas 1 jour', '600 MAD']]],
    'cours' => ['Cours de cuisine', 'Vos places se remplissent, votre savoir-faire se partage.', 'assets/experiences/photos/cuisine-preparation.webp', 'cover', 'L’Atelier de Lalla', 'Apprenez le tajine avec nous.', [['Cours tajine', '450 MAD'], ['Pâtisseries', '400 MAD'], ['Pain et msemen', '300 MAD']]],
    'hammam' => ['Hammam et spa', 'Des créneaux pleins, des clientes qui reviennent.', 'assets/spa/photos/hammam.webp', 'cover', 'Hammam Nour', 'Le rituel du hammam, à votre heure.', [['Hammam + gommage', '250 MAD'], ['Massage argan', '400 MAD'], ['Rituel mariée', '1 200 MAD']]],
    'studio' => ['Studio photo', 'Le planning se remplit, vous gardez l’œil dans le viseur.', 'assets/studio/photos/plateau-blanc.webp', 'cover', 'Studio Lumière', 'Votre portrait, en pleine lumière.', [['Portrait', '500 MAD'], ['Famille', '900 MAD'], ['Pro 1 h', '700 MAD']]],
    'chauffeur' => ['Chauffeur privé', 'Le client réserve en vol, vous l’attendez à l’arrivée.', 'assets/driver/photos/berline-van.webp', 'cover', 'Atlas Transfer', 'Votre chauffeur vous attend à l’arrivée.', [['Aéroport', '300 MAD'], ['Journée', '1 200 MAD'], ['Van 7 places', '1 600 MAD']]],
];
$studioData = [];
foreach ($trades as $key => $t) $studioData[$key] = ['name' => $t[4], 'tag' => t($t[5]), 'photo' => $t[2], 'cards' => array_map(static fn(array $c): array => [t($c[0]), t($c[1])], $t[6])];
$tools = [
    ['Recevoir', 'link', 'Un lien pour réserver', 'Vos clients choisissent, réservent ou commandent eux-mêmes, de jour comme de nuit.'],
    ['Recevoir', 'calendar', 'Un agenda sans doublon', 'Chaque réservation prend sa place. Deux clients ne tombent jamais sur le même créneau.'],
    ['Fidéliser', 'bell', 'Des rappels automatiques', 'Un e-mail avant chaque visite : moins d’oublis, moins de chaises vides.'],
    ['Fidéliser', 'tag', 'Promos et fidélité', 'Codes promo, points de fidélité, parrainage : vous savez ce que chaque offre rapporte.'],
    ['Piloter', 'star', 'Des avis vérifiés', 'Seuls vos vrais clients notent. Vous répondez, tout le monde le voit.'],
    ['Piloter', 'chart', 'Vos chiffres du mois', 'Revenus, heures de pointe, services qui marchent : tout en un coup d’œil.'],
];
$models = [
    ['reservation', 'calendar', 'Réservation', 'Salles, hammam, studio, chauffeur, excursions', 'assets/platform/templates/reservation-preview.webp', ['Créneaux à l’heure ou à la journée', 'Horaires d’ouverture et capacité', 'Confirmation par e-mail']],
    ['food', 'card', 'Commande', 'Cuisine, traiteur, pâtisserie', 'assets/platform/templates/food-preview.webp', ['Menu avec photos et prix', 'Livraison, à emporter ou événement', 'Suivi de chaque commande']],
    ['commerce', 'tag', 'Location', 'Véhicules, caftans, vélos', 'assets/platform/templates/commerce-preview.webp', ['Catalogue par catégorie', 'Disponibilités par dates', 'Caution et contrat']],
];

platform_page_header($ctx, 'SYNKRA Entreprises — Votre business mérite mieux qu’un numéro WhatsApp',
    'Réservations, commandes, rendez-vous et clients réunis sur une seule page, à vos couleurs. Créez votre business sur SYNKRA.',
    [['Métiers', '#metiers'], ['Studio', '#studio'], ['Outils', '#outils'], ['Modèles', '#modeles']], ['Vous êtes client ?', 'platform.php'],
    $mine ? 'Gérer mon business' : ($ctx['user'] && $ctx['pro'] ? 'Mon espace pro' : 'Créer mon business'), $build);
?>
<main id="main">
  <section class="hero" aria-labelledby="headline">
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <p class="eyebrow"><?= auth_h(t('SYNKRA pour les entreprises')) ?></p>
        <h1 id="headline"><?= auth_h(t('Votre business mérite mieux qu’un')) ?> <span class="strike"><?= auth_h(t('numéro WhatsApp')) ?></span>.</h1>
        <p class="lead"><?= auth_h(t('Réservations, commandes, rendez-vous et clients réunis sur une seule page, à vos couleurs. Vous ouvrez vos portes, SYNKRA s’occupe du reste.')) ?></p>
        <?php if ($mine): // Le business existe déjà : on montre le sien, avec le bouton pour le gérer. ?>
        <ul class="my-businesses">
          <?php foreach (array_slice($mine, 0, 3) as $b): $draftB = $b['verification_status'] === 'draft';
            $state = $draftB ? 'Création non terminée' : (['pending' => 'En vérification', 'rejected' => 'À corriger', 'suspended' => 'Suspendue'][$b['verification_status']] ?? (empty($b['published_at']) ? 'Page à publier' : ($b['operational_status'] === 'active' ? 'En ligne' : 'Hors ligne'))); ?>
          <li><div><strong><?= auth_h($b['display_name'] === 'New business draft' ? t('Entreprise sans nom') : (string)$b['display_name']) ?></strong><span><?= auth_h(t((string)$b['category'])) ?><?= $b['city'] ? ' · ' . auth_h((string)$b['city']) : '' ?></span></div><b class="<?= $state === 'En ligne' ? 'is-online' : '' ?>"><?= auth_h(t($state)) ?></b></li>
          <?php endforeach; ?>
        </ul>
        <div class="actions">
          <a class="btn btn-primary" href="professional-workspace.php"><?= auth_h(t(count($mine) > 1 ? 'Gérer mes entreprises' : 'Gérer mon business')) ?><?= platform_arrow() ?></a>
          <a class="btn btn-ghost" href="business-onboarding.php"><?= auth_h(t('Créer une autre entreprise')) ?></a>
        </div>
        <?php else: ?>
        <div class="actions">
          <a class="btn btn-primary" href="<?= auth_h($build) ?>"><?= auth_h(t('Créer mon business')) ?><?= platform_arrow() ?></a>
          <a class="btn btn-ghost" href="#studio"><?= auth_h(t('Essayer le studio')) ?></a>
        </div>
        <?php endif; ?>
        <ul class="hero-points">
          <li><?= platform_icon('link') ?><?= auth_h(t('Votre page en ligne')) ?></li>
          <li><?= platform_icon('calendar') ?><?= auth_h(t('Réservations organisées')) ?></li>
          <li><?= platform_icon('palette') ?><?= auth_h(t('À votre image')) ?></li>
        </ul>
      </div>
      <nav class="arches" aria-label="<?= auth_h(t('Des métiers sur SYNKRA')) ?>">
        <a class="arch" href="#metiers"><img src="assets/chef/photos/service.webp" alt=""><span><?= auth_h(t('Chef à domicile')) ?></span></a>
        <a class="arch" href="#metiers"><img src="assets/platform/photos/marchand-epices.webp" alt=""><span><?= auth_h(t('Cuisine')) ?></span></a>
        <a class="arch" href="#metiers"><img src="assets/spa/photos/mk-patio-fontaine.webp" alt=""><span><?= auth_h(t('Hammam et spa')) ?></span></a>
        <a class="arch" href="#metiers"><img src="assets/outfits/photos/temara-caftan-vert-sauge.webp" alt=""><span><?= auth_h(t('Caftans')) ?></span></a>
        <a class="arch" href="#metiers"><img src="assets/platform/hero/salle-reunion.webp" alt=""><span><?= auth_h(t('Salles')) ?></span></a>
        <p class="mosaic-badge"><?= platform_icon('bell') ?><?= auth_h(t('Nouvelle réservation')) ?></p>
      </nav>
    </div>
  </section>

  <section id="metiers" class="section" aria-labelledby="metiers-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow"><?= auth_h(t('Les métiers')) ?></p><h2 id="metiers-title"><?= auth_h(t('Votre métier a déjà sa page.')) ?></h2><p><?= auth_h(t('Choisissez le vôtre : la page, les prix et la réservation sont pensés pour lui.')) ?></p></div>
      <div class="cards">
        <?php foreach ($trades as $key => [$name, $line, $photo, $fit]): ?>
          <a class="card" href="<?= auth_h($build) ?>" data-trade-link="<?= auth_h($key) ?>">
            <span class="card-photo<?= $fit === 'contain' ? ' is-contain' : '' ?>"><img src="<?= auth_h($photo) ?>" alt="" loading="lazy" width="600" height="412"></span>
            <span class="card-body"><h3><?= auth_h(t($name)) ?></h3><p><?= auth_h(t($line)) ?></p><span class="card-go"><?= auth_h(t('Créer ma page')) ?><?= platform_arrow() ?></span></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="studio" class="section studio" aria-labelledby="studio-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow"><?= auth_h(t('SYNKRA Studio')) ?></p><h2 id="studio-title"><?= auth_h(t('Dessinez votre page, en direct.')) ?></h2><p><?= auth_h(t('Métier, photo, couleurs, police, formes, mode sombre, logo, mise en page : voyez le résultat avant même de vous inscrire. Rien n’est enregistré.')) ?></p></div>
      <div class="workbench">
        <form id="controls" class="controls" autocomplete="off">
          <label for="trade"><?= auth_h(t('Votre métier')) ?></label>
          <select id="trade" name="trade"><?php foreach ($trades as $key => $t): ?><option value="<?= auth_h($key) ?>"><?= auth_h(t($t[0])) ?></option><?php endforeach; ?></select>
          <label for="business-name"><?= auth_h(t('Nom de votre business')) ?></label><input id="business-name" name="business-name" maxlength="42" value="<?= auth_h($trades['salles'][4]) ?>">
          <label for="tagline"><?= auth_h(t('Votre phrase')) ?></label><input id="tagline" name="tagline" maxlength="85" value="<?= auth_h(t($trades['salles'][5])) ?>">
          <fieldset><legend><?= auth_h(t('Couleur')) ?></legend><div class="swatches">
            <?php foreach (['Terre cuite' => '#c4673f', 'Chefchaouen' => '#2f6ea5', 'Menthe' => '#2f8f7a', 'Safran' => '#c98a12', 'Rose de Kelaa' => '#b5476b', 'Nuit d’Atlas' => '#1f2a44'] as $color => $hex): ?>
              <label style="--swatch:<?= $hex ?>"><input type="radio" name="accent" aria-label="<?= auth_h(t($color)) ?>" value="<?= $hex ?>" <?= $color === 'Terre cuite' ? 'checked' : '' ?>><span></span></label>
            <?php endforeach; ?>
            <label class="swatch-custom" title="<?= auth_h(t('Votre couleur')) ?>"><input type="color" name="custom" value="#7a4fd0" aria-label="<?= auth_h(t('Choisir votre propre couleur')) ?>"></label>
          </div></fieldset>
          <fieldset><legend><?= auth_h(t('Police')) ?></legend><div class="chips">
            <?php foreach (['modern' => 'Moderne', 'elegant' => 'Élégante', 'classic' => 'Traditionnelle'] as $v => $l): ?><label><input type="radio" name="font" value="<?= $v ?>" <?= $v === 'modern' ? 'checked' : '' ?>><span><?= auth_h(t($l)) ?></span></label><?php endforeach; ?>
          </div></fieldset>
          <fieldset><legend><?= auth_h(t('Mise en page')) ?></legend><div class="chips">
            <?php foreach (['editorial' => 'Éditorial', 'gallery' => 'Galerie', 'split' => 'Plein écran', 'bold' => 'Audacieux'] as $v => $l): ?><label><input type="radio" name="style" value="<?= $v ?>" <?= $v === 'editorial' ? 'checked' : '' ?>><span><?= auth_h(t($l)) ?></span></label><?php endforeach; ?>
          </div></fieldset>
          <div class="row2">
            <fieldset><legend><?= auth_h(t('Formes')) ?></legend><div class="chips">
              <label><input type="radio" name="shape" value="round" checked><span><?= auth_h(t('Arrondies')) ?></span></label><label><input type="radio" name="shape" value="square"><span><?= auth_h(t('Carrées')) ?></span></label>
            </div></fieldset>
            <fieldset><legend><?= auth_h(t('Mode')) ?></legend><div class="chips">
              <label><input type="radio" name="mode" value="light" checked><span><?= auth_h(t('Clair')) ?></span></label><label><input type="radio" name="mode" value="dark"><span><?= auth_h(t('Sombre')) ?></span></label>
            </div></fieldset>
          </div>
          <fieldset><legend><?= auth_h(t('Logo')) ?></legend><div class="chips">
            <label><input type="radio" name="logo" value="round" checked><span><?= auth_h(t('Initiale ronde')) ?></span></label><label><input type="radio" name="logo" value="square"><span><?= auth_h(t('Initiale carrée')) ?></span></label><label><input type="radio" name="logo" value="name"><span><?= auth_h(t('Nom seul')) ?></span></label>
          </div></fieldset>
          <button class="btn btn-ghost btn-small" type="reset"><?= auth_h(t('Revenir au départ')) ?></button>
        </form>
        <div class="canvas-stage">
          <div class="device-picker" role="group" aria-label="<?= auth_h(t('Taille de l’aperçu')) ?>">
            <button type="button" data-device="desktop" aria-pressed="true"><?= auth_h(t('Ordinateur')) ?></button><button type="button" data-device="mobile" aria-pressed="false"><?= auth_h(t('Mobile')) ?></button>
          </div>
          <div class="mini" data-style="editorial" data-device="desktop" data-font="modern" data-shape="round" data-mode="light" data-logo="round" style="--accent:#c4673f">
            <div class="mini-head"><b class="mini-logo"><span class="mini-logo-mark" id="mini-initial">A</span><span id="mini-name"><?= auth_h($trades['salles'][4]) ?></span></b><span aria-hidden="true"><i></i><i></i><i></i></span></div>
            <div class="mini-layout">
              <div class="mini-copy"><h3 id="mini-tag"><?= auth_h(t($trades['salles'][5])) ?></h3><span class="mini-cta"><?= auth_h(t('Réserver')) ?></span></div>
              <div class="mini-photo"><img id="mini-photo" src="<?= auth_h($trades['salles'][2]) ?>" alt=""></div>
            </div>
            <div class="mini-cards" id="mini-cards"><?php foreach ($trades['salles'][6] as [$n, $p]): ?><span><small><?= auth_h(t($n)) ?></small><b><?= auth_h(t($p)) ?></b></span><?php endforeach; ?></div>
          </div>
          <a class="btn btn-primary" href="<?= auth_h($build) ?>"><?= auth_h(t('Créer ma page avec ce style')) ?><?= platform_arrow() ?></a>
        </div>
      </div>
      <script type="application/json" id="studio-data"><?= json_encode($studioData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    </div>
  </section>

  <section id="outils" class="section" aria-labelledby="outils-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow"><?= auth_h(t('Les outils inclus')) ?></p><h2 id="outils-title"><?= auth_h(t('Recevoir. Fidéliser. Piloter.')) ?></h2><p><?= auth_h(t('Tout ce qu’il faut pour tenir votre business, rangé au même endroit.')) ?></p></div>
      <ul class="features">
        <?php foreach ($tools as [$kicker, $icon, $title, $text]): ?>
          <li class="feature"><span class="feature-icon"><?= platform_icon($icon) ?></span><span class="feature-kicker"><?= auth_h(t($kicker)) ?></span><h3><?= auth_h(t($title)) ?></h3><p><?= auth_h(t($text)) ?></p></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <section id="modeles" class="section" aria-labelledby="modeles-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow"><?= auth_h(t('Les modèles de page')) ?></p><h2 id="modeles-title"><?= auth_h(t('Trois façons de vendre, une seule plateforme.')) ?></h2><p><?= auth_h(t('Votre page part d’un modèle conçu pour votre façon de travailler. Vous l’habillez ensuite à vos couleurs.')) ?></p></div>
      <div class="journey">
        <div class="journey-tabs" role="tablist" aria-label="<?= auth_h(t('Modèles de page')) ?>">
          <?php foreach ($models as $i => [$key, $icon, $title]): ?><button type="button" role="tab" id="tab-<?= $key ?>" aria-controls="panel-<?= $key ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>"><?= platform_icon($icon) ?><?= auth_h(t($title)) ?></button><?php endforeach; ?>
        </div>
        <?php foreach ($models as $i => [$key, $icon, $title, $for, $shot, $points]): ?>
          <div class="journey-panel" role="tabpanel" id="panel-<?= $key ?>" aria-labelledby="tab-<?= $key ?>"<?= $i === 0 ? '' : ' hidden' ?>>
            <div>
              <p class="eyebrow"><?= auth_h(t('Modèle')) ?> <?= auth_h(t($title)) ?></p>
              <h3><?= auth_h(t($for)) ?></h3>
              <ul class="journey-list"><?php foreach ($points as $point): ?><li><?= platform_icon('check') ?><span><?= auth_h(t($point)) ?></span></li><?php endforeach; ?></ul>
              <a class="btn btn-primary btn-small" href="<?= auth_h($build) ?>"><?= auth_h(t('Commencer avec ce modèle')) ?><?= platform_arrow() ?></a>
            </div>
            <div class="browser"><div class="browser-bar" aria-hidden="true"><i></i><i></i><i></i><span>synkra.ma/votre-business</span></div><img src="<?= auth_h($shot) ?>" alt="<?= auth_h(t('Exemple de page : modèle')) ?> <?= auth_h(t($title)) ?>" width="1672" height="941"></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="finale" aria-labelledby="finale-title">
    <div class="wrap">
      <div class="finale-card">
        <div class="finale-copy">
          <p class="eyebrow"><?= auth_h(t('Prêt ?')) ?></p>
          <h2 id="finale-title"><?= auth_h(t('Vos clients vous cherchent déjà.')) ?> <em><?= auth_h(t('Ouvrez-leur votre porte.')) ?></em></h2>
          <p><?= auth_h(t('Créez votre compte, choisissez votre métier, habillez votre page. Les premières demandes arrivent dans votre espace pro.')) ?></p>
          <div class="actions"><a class="btn btn-light" href="<?= auth_h($build) ?>"><?= auth_h(t($mine ? 'Gérer mon business' : 'Créer mon business')) ?><?= platform_arrow() ?></a></div>
        </div>
        <div class="finale-photo"><img src="assets/platform/photos/commercante-poterie.webp" alt="<?= auth_h(t('Une commerçante dans sa boutique de poterie')) ?>" loading="lazy"></div>
      </div>
    </div>
  </section>
</main>
<?php platform_page_footer($ctx);
