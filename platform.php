<?php
require_once __DIR__ . '/backend/config/auth.php';
auth_start_session();
$platformUser = auth_user();
$platformNavLinks = [];
$platformCanUseWorkspace = false;
$platformBuildUrl = 'login.php?theme=platform&mode=signup&next=build';
if ($platformUser) {
    $platformDb = null;
    try {
        $platformDb = auth_db();
        $platformCanUseWorkspace = auth_user_can_access_professional($platformDb, (int)$platformUser['id']);
        if (auth_user_has_role('client')) {
            $platformNavLinks[] = ['Mon compte', 'account.php?theme=platform'];
            $platformNavLinks[] = ['Mes réservations', 'reservations.php?theme=platform'];
            if (!$platformCanUseWorkspace) $platformNavLinks[] = ['Devenir professionnel', 'professional-enrollment.php'];
        }
        if ($platformCanUseWorkspace) {
            $platformNavLinks[] = ['Espace professionnel', 'professional-workspace.php'];
        if (auth_user_has_role('business_owner')) $platformNavLinks[] = ['Mes entreprises', 'professional-workspace.php#businesses-title'];
        }
        if (auth_user_has_role('synkra_admin')) $platformNavLinks[] = ['Administration SYNKRA', 'admin/index.php'];
        $platformBuildUrl = $platformCanUseWorkspace ? 'professional-workspace.php' : 'professional-enrollment.php';
    } catch (Throwable $e) {
        error_log('SYNKRA professional entry lookup failed: ' . $e->getMessage());
        $platformBuildUrl = 'professional-enrollment.php';
    }
}
// Contenu de présentation. Les exemples de cette page sont illustratifs.
$services = [
    ['Salles et coworking', 'Vos salles se réservent pendant que vous dormez.', 'coworking.php'],
    ['Location de véhicules', 'Voitures, motos et quads : votre parc en vitrine, vos clés jamais au repos.', 'modules/37-car-rental/agencies.php?kind=car'],
    ['Cuisine marocaine', 'Votre tajine mérite plus de tables que votre salle n’en a.', 'modules/38-moroccan-food/order.php'],
    ['Chef à domicile', 'Un agenda plein, sans un seul appel manqué.', 'modules/39-private-chef/book.php'],
    ['Caftans et tenues', 'Chaque caftan loué, c’est une fête qui parle de vous.', 'modules/40-item-rental/browse.php?type=outfit_rental'],
    ['Vélos et scooters', 'Des vélos qui roulent, pas qui attendent.', 'modules/40-item-rental/browse.php?type=bike_scooter'],
    ['Cours de cuisine', 'Vos places se remplissent, votre savoir-faire se partage.', 'modules/41-experiences/browse.php?type=cooking_class'],
    ['Excursions et guides', 'Le désert se réserve avant même l’atterrissage.', 'modules/41-experiences/browse.php?type=desert_tours'],
    ['Hammam et spa', 'Des créneaux pleins, des clientes qui reviennent.', 'modules/42-appointments/browse.php?type=hammam_spa'],
    ['Studio photo', 'Le planning se remplit, vous gardez l’œil dans le viseur.', 'modules/42-appointments/browse.php?type=photo_studio'],
    ['Chauffeur privé', 'Le client réserve en vol, vous l’attendez à l’arrivée.', 'modules/42-appointments/browse.php?type=driver_service'],
];
$before = [
    '40 messages WhatsApp pour une seule réservation',
    'Un cahier pour le planning, et des doubles réservations',
    'Des clients qui oublient de venir',
    'Des promos postées sans savoir ce qu’elles rapportent',
    'Un bon avis perdu dans une conversation',
];
$after = [
    'Un lien : le client choisit, réserve, c’est enregistré',
    'Un agenda qui se remplit tout seul, sans doublon',
    'Des rappels automatiques avant chaque visite',
    'Des codes promo suivis en direct',
    'Des avis vérifiés, visibles par tous',
];
$steps = [
    ['Choisissez votre métier', 'Salles, cuisine, location, hammam… la page est déjà pensée pour vous.'],
    ['Mettez vos couleurs', 'Votre nom, votre style, vos prix. Ça vous ressemble, pas à un modèle.'],
    ['Publiez', 'Partagez votre lien. Les demandes arrivent dans votre espace pro.'],
];

function platform_brand(): void { ?>
<span class="brand-mark"><img src="assets/platform/brand/logo-3d-128.png" alt="" width="40" height="40"></span><span class="brand-word">SYNKRA</span>
<?php }
function platform_arrow(): string
{
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
} ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title>SYNKRA — Votre business mérite mieux qu’un numéro WhatsApp</title>
<meta name="description" content="Réservations, commandes, rendez-vous et clients réunis sur une seule page, à vos couleurs. 11 métiers marocains prêts à l’emploi.">
<link rel="icon" href="assets/platform/brand/logo-3d-128.png">
<link rel="stylesheet" href="css/synkra-platform.css?v=home1">
<link rel="stylesheet" href="css/assistant.css?v=chaouen4">
<script defer src="js/synkra-platform.js?v=home1"></script>
<script defer src="js/assistant.js"></script>
</head>
<body>
<a class="skip" href="#main">Aller au contenu</a>

<header class="site-head">
  <a class="brand" href="platform.php" aria-label="SYNKRA, accueil"><?php platform_brand(); ?></a>
  <nav class="site-nav" aria-label="Navigation principale">
    <a href="#metiers">Métiers</a><a href="#studio">Votre identité</a><a href="#pourquoi">Pourquoi SYNKRA</a><a href="#etapes">Démarrer</a>
  </nav>
  <div class="head-actions">
    <?php if ($platformUser): ?>
      <details class="account-menu">
        <summary><span class="avatar" aria-hidden="true"><?= auth_h(mb_strtoupper(mb_substr((string)$platformUser['first_name'], 0, 1))) ?></span><?= auth_h((string)$platformUser['first_name']) ?></summary>
        <div class="account-menu__links">
          <?php foreach ($platformNavLinks as [$label, $href]): ?><a href="<?= auth_h($href) ?>"><?= auth_h($label) ?></a><?php endforeach; ?>
          <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button type="submit">Se déconnecter</button></form>
        </div>
      </details>
    <?php else: ?>
      <a class="link" href="login.php?theme=platform&amp;next=platform">Se connecter</a>
    <?php endif; ?>
    <a class="btn btn-primary btn-small" href="<?= auth_h($platformBuildUrl) ?>"><?= $platformUser && $platformCanUseWorkspace ? 'Mon espace pro' : 'Créer mon business' ?></a>
  </div>
</header>

<main id="main">
  <section class="hero" aria-labelledby="headline">
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <p class="eyebrow">La plateforme des business marocains</p>
        <h1 id="headline">Votre business mérite mieux qu’un <span class="strike">numéro WhatsApp</span>.</h1>
        <p class="lead">Réservations, commandes, rendez-vous et clients réunis sur une seule page, à vos couleurs. Vous ouvrez vos portes, SYNKRA s’occupe du reste.</p>
        <div class="actions">
          <a class="btn btn-primary" href="<?= auth_h($platformBuildUrl) ?>">Créer mon business<?= platform_arrow() ?></a>
          <a class="btn btn-ghost" href="modules/00-services/index.php">Voir les services</a>
        </div>
        <dl class="proof">
          <div><dt>11</dt><dd>métiers prêts à l’emploi</dd></div>
          <div><dt>1</dt><dd>espace pour tout gérer</dd></div>
          <div><dt>0</dt><dd>ligne de code</dd></div>
        </dl>
      </div>
      <figure class="hero-logo">
        <picture>
          <source media="(prefers-reduced-motion: reduce)" srcset="assets/platform/brand/logo-3d.webp">
          <img src="assets/platform/brand/logo-3d-360.webp" alt="Le logo SYNKRA en 3D : deux fils qui tournent ensemble" width="520" height="520">
        </picture>
        <figcaption><strong>Deux fils, un seul lien.</strong> Le terre cuite, c’est votre business. Le bleu, ce sont vos clients. Ils tournent ensemble, sans jamais se lâcher : c’est ça, être synchronisé.</figcaption>
      </figure>
    </div>
  </section>

  <section id="metiers" class="section" aria-labelledby="metiers-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">Les métiers</p><h2 id="metiers-title">Un métier, une page.<br>Le vôtre est déjà prêt.</h2></div>
      <ol class="index">
        <?php foreach ($services as $i => [$name, $line, $href]): ?>
          <li><a href="<?= auth_h($href) ?>"><span class="index-num"><?= sprintf('%02d', $i + 1) ?></span><span class="index-name"><?= auth_h($name) ?></span><span class="index-line"><?= auth_h($line) ?></span><span class="index-go" aria-hidden="true"><?= platform_arrow() ?></span></a></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>

  <section id="studio" class="section studio" aria-labelledby="studio-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">SYNKRA Studio</p><h2 id="studio-title">Essayez votre identité visuelle.</h2><p>Votre nom, vos couleurs, votre style : voyez le résultat avant même de vous inscrire. Rien n’est enregistré.</p></div>
      <div class="workbench">
        <form id="controls" class="controls" autocomplete="off">
          <label for="business-name">Nom de votre business</label><input id="business-name" maxlength="42" value="Dar Atlas">
          <label for="tagline">Votre phrase</label><input id="tagline" maxlength="85" value="L’hospitalité marocaine, réservée en un clic.">
          <fieldset><legend>Couleur</legend><div class="swatches">
            <?php foreach (['Terre cuite' => '#c4673f', 'Chefchaouen' => '#2f6ea5', 'Menthe' => '#2f8f7a', 'Safran' => '#c98a12'] as $color => $hex): ?>
              <label style="--swatch:<?= $hex ?>"><input type="radio" name="accent" aria-label="<?= $color ?>" value="<?= $hex ?>" <?= $color === 'Terre cuite' ? 'checked' : '' ?>><span></span></label>
            <?php endforeach; ?></div></fieldset>
          <label for="style">Style</label>
          <select id="style"><option value="editorial">Éditorial</option><option value="gallery">Galerie</option><option value="bold">Audacieux</option></select>
          <button class="btn btn-ghost btn-small" type="reset">Revenir au départ</button>
        </form>
        <div class="canvas-stage">
          <div class="device-picker" role="group" aria-label="Taille de l’aperçu">
            <button type="button" data-device="desktop" aria-pressed="true">Ordinateur</button><button type="button" data-device="mobile" aria-pressed="false">Mobile</button>
          </div>
          <div class="mini" data-style="editorial" data-device="desktop" style="--accent:#c4673f">
            <div class="mini-head"><b id="mini-name">Dar Atlas</b><span aria-hidden="true"><i></i><i></i><i></i></span></div>
            <div class="mini-layout">
              <div class="mini-copy"><h3 id="mini-tag">L’hospitalité marocaine, réservée en un clic.</h3><span class="mini-cta">Réserver</span></div>
              <div class="mini-art"><i></i><i></i><i></i></div>
            </div>
            <div class="mini-cards"><span>Salle de réunion<b>150 MAD / h</b></span><span>Hammam<b>250 MAD</b></span><span>Dîner marocain<b>180 MAD</b></span></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section id="pourquoi" class="section" aria-labelledby="pourquoi-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">Pourquoi SYNKRA</p><h2 id="pourquoi-title">Moins de messages.<br>Plus de clients.</h2></div>
      <div class="versus">
        <div class="versus-col is-before"><h3>Aujourd’hui</h3><ul><?php foreach ($before as $item): ?><li><?= auth_h($item) ?></li><?php endforeach; ?></ul></div>
        <div class="versus-col is-after"><h3>Avec SYNKRA</h3><ul><?php foreach ($after as $item): ?><li><?= auth_h($item) ?></li><?php endforeach; ?></ul><p class="versus-note">Et chaque mois, vos chiffres en un coup d’œil : revenus, heures de pointe, services qui marchent le mieux.</p></div>
      </div>
    </div>
  </section>

  <section id="etapes" class="section" aria-labelledby="etapes-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">Démarrer</p><h2 id="etapes-title">Trois étapes. Zéro développeur.</h2></div>
      <ol class="steps">
        <?php foreach ($steps as $i => [$title, $text]): ?><li><span class="step-num"><?= $i + 1 ?></span><h3><?= auth_h($title) ?></h3><p><?= auth_h($text) ?></p></li><?php endforeach; ?>
      </ol>
    </div>
  </section>

  <section class="closing" aria-labelledby="closing-title">
    <div class="wrap closing-inner">
      <h2 id="closing-title">Vos clients cherchent déjà en ligne.<br><em>Soyez là quand ils vous cherchent.</em></h2>
      <div class="actions"><a class="btn btn-light" href="<?= auth_h($platformBuildUrl) ?>">Créer mon business<?= platform_arrow() ?></a><a class="btn btn-outline-light" href="modules/00-services/index.php">Voir les services</a></div>
    </div>
  </section>
</main>

<footer class="site-foot">
  <div class="wrap foot-grid">
    <div><a class="brand" href="platform.php" aria-label="SYNKRA, accueil"><?php platform_brand(); ?></a><p>Votre business, en ligne et à votre image.</p><p><a href="mailto:synkra7@gmail.com">synkra7@gmail.com</a></p></div>
    <nav aria-label="Pied de page"><a href="#metiers">Métiers</a><a href="#studio">Votre identité</a><a href="#pourquoi">Pourquoi SYNKRA</a><a href="modules/00-services/index.php">Tous les services</a><a href="legal/terms.php">Conditions</a><a href="legal/privacy.php">Confidentialité</a><a href="legal/notice.php">Mentions légales</a></nav>
    <div><?php if ($platformUser): ?><a class="btn btn-ghost btn-small" href="account.php?theme=platform">Mon compte</a><?php else: ?><a class="btn btn-ghost btn-small" href="login.php?theme=platform&amp;next=platform">Se connecter</a><?php endif; ?></div>
  </div>
</footer>
<?php $assistantContext = 'platform'; $assistantBusinessPublicId = ''; $assistantBusinessName = ''; $assistantAccent = '#c4673f'; $assistantCsrf = auth_csrf_token(); require __DIR__ . '/templates/assistant-widget.php'; ?>
</body>
</html>
