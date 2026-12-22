<?php
declare(strict_types=1);

/**
 * Tous les services — une seule liste de tout ce qu'on peut utiliser sur SYNKRA.
 *
 * Côté client : réserver, commander, louer, apprendre, prendre soin de soi, et suivre ses commandes.
 * Côté professionnel (si le compte gère une entreprise) : les outils de gestion par activité.
 * Un service n'apparaît que si sa page existe dans le projet ; le nombre d'entreprises
 * ouvertes est affiché quand on le connaît.
 */

require_once __DIR__ . '/../_core/bootstrap.php';

$user = module_require_user('modules/00-services/index.php');
$db = auth_db();

/** Vraie photo de chaque service, par titre (photo, 'cover' ou 'contain'). Un service sans photo garde son icône. */
const SERVICES_PHOTOS = [
    'Salles et coworking' => ['assets/images/salle-reunion-lumineuse.jpg', 'cover'],
    'Location de voitures' => ['assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'contain'],
    'Location de motos et scooters' => ['assets/cars/photos/honda-cbr250rr--noir.webp', 'contain'],
    'Location de quads' => ['assets/cars/photos/cfmoto-cforce-1000-touring--noir.webp', 'contain'],
    'Quads et motos pour enfants' => ['assets/cars/photos/kerox-mini-quad--noir.webp', 'contain'],
    'Chef à domicile' => ['assets/chef/photos/service.webp', 'cover'],
    'Cuisine marocaine' => ['assets/food/photos/couscous-7.webp', 'cover'],
    'Traiteur et réceptions' => ['assets/food/photos/nour-buffet-jardin.webp', 'cover'],
    'Pâtisserie marocaine' => ['assets/food/photos/chebakia.webp', 'cover'],
    'Caftans et tenues' => ['assets/outfits/photos/temara-caftan-blanc.webp', 'cover'],
    'Hammam et spa' => ['assets/spa/photos/hammam.webp', 'cover'],
    'Studio photo' => ['assets/studio/photos/plateau-blanc.webp', 'cover'],
    'Chauffeur privé' => ['assets/driver/photos/berline-van.webp', 'cover'],
    'Vélos et scooters' => ['assets/bikes/photos/velos-plage.webp', 'cover'],
    'Cours de cuisine marocaine' => ['assets/experiences/photos/cuisine-preparation.webp', 'cover'],
    'Excursions et guides' => ['assets/experiences/photos/desert-camp-feu.webp', 'cover'],
];

/** [catégorie, titre, description, icône, chemin depuis la racine, types d'entreprises (pour le compteur)] */
const SERVICES_CLIENT = [
    ['book', 'Salles et coworking', 'Réservez un bureau, une salle de réunion ou un poste de coworking à l’heure.', 'building', 'modules/43-rooms/browse.php', ['coworking']],
    ['book', 'Location de voitures', 'Voitures récentes ou anciennes de collection, présentées par agence et par marque.', 'car', 'modules/37-car-rental/agencies.php?kind=car', ['car_rental']],
    ['book', 'Location de motos et scooters', 'Scooters pour la ville, motos pour la route, et motos anciennes de collection.', 'bike', 'modules/37-car-rental/agencies.php?kind=moto', ['car_rental']],
    ['book', 'Location de quads', 'Quads pour le désert, la palmeraie et la montagne, présentés par agence et par marque.', 'compass', 'modules/37-car-rental/agencies.php?kind=quad', ['car_rental']],
    ['book', 'Quads et motos pour enfants', 'Mini quads et mini motos bridés, pour les enfants accompagnés d’un adulte.', 'sparkle', 'modules/37-car-rental/agencies.php?kind=kids', ['car_rental']],
    ['book', 'Chef à domicile', 'Un chef cuisine chez vous pour un dîner, un ftour, un henné ou un anniversaire.', 'chef', 'modules/39-private-chef/book.php', ['private_chef']],
    ['order', 'Cuisine marocaine', 'Tajines, couscous, pastilla, harira : en livraison ou à emporter.', 'tajine', 'modules/38-moroccan-food/order.php', ['moroccan_kitchen']],
    ['order', 'Traiteur et réceptions', 'Mariages, fiançailles, aqiqa : buffets, méchoui, pastilla et service pour tous vos invités.', 'utensils', 'modules/38-moroccan-food/order.php?type=traiteur', ['wedding_caterer']],
    ['order', 'Pâtisserie marocaine', 'Cornes de gazelle, ghriba, fekkas, chebakia et plateaux sur commande.', 'sparkle', 'modules/38-moroccan-food/order.php?type=patisserie', ['pastry_orders']],
    ['rent', 'Caftans et tenues', 'Caftan, takchita, djellaba, jabador et parures pour les grands jours.', 'dress', 'modules/40-item-rental/browse.php?type=outfit_rental', ['outfit_rental']],
    ['rent', 'Vélos et scooters', 'Vélo de ville, vélo électrique ou scooter, à la journée.', 'bike', 'modules/40-item-rental/browse.php?type=bike_scooter', ['bike_scooter']],
    ['learn', 'Cours de cuisine marocaine', 'Apprenez le tajine, le pain et les pâtisseries avec une cheffe.', 'tajine', 'modules/41-experiences/browse.php?type=cooking_class', ['cooking_class']],
    ['learn', 'Excursions et guides', 'Nuit au désert, Atlas, médina : réservez votre place avec un guide.', 'compass', 'modules/41-experiences/browse.php?type=desert_tours', ['desert_tours']],
    ['care', 'Hammam et spa', 'Hammam, gommage au savon noir, massage à l’argan : choisissez votre heure.', 'drop', 'modules/42-appointments/browse.php?type=hammam_spa', ['hammam_spa']],
    ['care', 'Studio photo', 'Séance famille, portrait professionnel, enregistrement.', 'camera', 'modules/42-appointments/browse.php?type=photo_studio', ['photo_studio']],
    ['care', 'Chauffeur privé', 'Transfert aéroport ou chauffeur à la journée.', 'car', 'modules/42-appointments/browse.php?type=driver_service', ['driver_service']],
    ['mine', 'Mes réservations', 'Vos réservations de salles et d’espaces.', 'calendar', 'reservations.php?theme=platform', []],
    ['mine', 'Mes locations de voitures', 'Suivi, contrat et annulation.', 'key', 'modules/37-car-rental/mine.php', []],
    ['mine', 'Mes repas', 'Avancement de vos commandes de cuisine, traiteur et pâtisserie.', 'cart', 'modules/38-moroccan-food/mine.php', []],
    ['mine', 'Mes chefs', 'Vos dîners réservés et les messages du chef.', 'chef', 'modules/39-private-chef/mine.php', []],
    ['mine', 'Mes articles loués', 'Caftans, vélos et scooters : retrait, retour, caution.', 'key', 'modules/40-item-rental/mine.php', []],
    ['mine', 'Mes activités', 'Cours et excursions réservés, point de rendez-vous.', 'compass', 'modules/41-experiences/mine.php', []],
    ['mine', 'Mes rendez-vous', 'Hammam, studio photo, chauffeur.', 'clock', 'modules/42-appointments/mine.php', []],
    ['mine', 'Favoris', 'Les entreprises que vous avez gardées.', 'heart', 'modules/15-favorites/index.php', []],
    ['mine', 'Mes avis', 'Les avis que vous avez laissés.', 'star', 'modules/14-reviews/mine.php', []],
    ['mine', 'Notifications', 'Confirmations, rappels et messages.', 'bell', 'modules/20-notifications/index.php', []],
    ['mine', 'Mon compte', 'Profil, mot de passe et préférences.', 'user', 'account.php?theme=platform', []],
];

/** [titre, description, icône, chemin, types concernés ([] = toutes les entreprises)] */
const SERVICES_PRO = [
    ['Espace professionnel', 'Vos entreprises, leur site et leur publication.', 'home', 'professional-workspace.php', []],
    ['Statistiques', 'Réservations, chiffre d’affaires et tendances.', 'chart', 'modules/36-analytics/dashboard.php', []],
    ['Clients', 'Votre fichier clients et leur historique.', 'users', 'modules/21-crm/customers.php', []],
    ['Avis', 'Lire les avis et y répondre.', 'star', 'modules/14-reviews/manage.php', []],
    ['Codes promo', 'Créer des réductions et suivre leur usage.', 'tag', 'modules/12-promo-codes/manage.php', []],
    ['Rappels', 'Rappels automatiques avant les rendez-vous.', 'clock', 'modules/20-notifications/reminders.php', []],
    ['Flotte et locations', 'Voitures, tarifs, départs et retours.', 'car', 'modules/37-car-rental/fleet.php', ['car_rental']],
    ['Menu et commandes', 'Carte, catalogue des classiques, tableau de cuisine.', 'tajine', 'modules/38-moroccan-food/menu.php', ['moroccan_kitchen', 'wedding_caterer', 'pastry_orders']],
    ['Profil de chef et demandes', 'Menus par invité, jours de repos, réservations.', 'chef', 'modules/39-private-chef/chef.php', ['private_chef']],
    ['Articles et locations', 'Caftans, vélos, scooters : stock, retraits, retours.', 'dress', 'modules/40-item-rental/items.php', ['outfit_rental', 'bike_scooter']],
    ['Activités et participants', 'Cours, excursions, séances et inscrits.', 'compass', 'modules/41-experiences/manage.php', ['cooking_class', 'desert_tours']],
    ['Prestations et agenda', 'Hammam, studio, chauffeur : horaires et rendez-vous.', 'calendar', 'modules/42-appointments/agenda.php', ['hammam_spa', 'photo_studio', 'driver_service']],
];

const SERVICES_CATEGORIES = [
    'all' => 'Tout', 'book' => 'Réserver', 'order' => 'Commander', 'rent' => 'Louer',
    'learn' => 'Découvrir', 'care' => 'Bien-être et transport', 'mine' => 'Mon espace',
];

/** Une page n'est listée que si son fichier existe dans le projet. */
function services_available(string $path): bool
{
    return is_file(SYNKRA_ROOT . '/' . (string)strtok($path, '?'));
}

/** Nombre d'entreprises ouvertes par type d'activité. @return array<string,int> */
function services_open_counts(PDO $db): array
{
    try {
        $rows = $db->query("SELECT t.type_key, COUNT(b.id) FROM business_types t
            INNER JOIN businesses b ON b.business_type_id = t.id
            WHERE b.verification_status = 'approved' AND b.operational_status = 'active' GROUP BY t.type_key")->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    } catch (Throwable) {
        return [];
    }
}

$category = module_choice($_GET, 'show', array_keys(SERVICES_CATEGORIES), 'all');
$counts = services_open_counts($db);
$client = array_values(array_filter(SERVICES_CLIENT, static fn($s) => services_available($s[4])));
$visible = array_values(array_filter($client, static fn($s) => $category === 'all' || $s[0] === $category));
$pro = module_user_is_pro() ? array_values(array_filter(SERVICES_PRO, static fn($s) => services_available($s[3]))) : [];
$activities = count(array_filter($client, static fn($s) => $s[0] !== 'mine'));

module_page_start('Tous les services', ['photo' => 'assets/platform/hero/caravane-dunes.webp', 'area' => 'client', 'icon' => 'sparkle',
    'subtitle' => $activities . ' services à réserver, commander ou louer, et tout votre suivi au même endroit.']);
?>
<section class="module-card">
  <div class="module-card-head">
    <?= module_segmented(SERVICES_CATEGORIES, $category, static fn($k) => '?' . http_build_query(['show' => $k]), 'Catégories de services') ?>
    <div class="module-input-icon"><?= module_icon('search') ?><label class="module-sr-only" for="service-search">Chercher un service</label>
      <input id="service-search" type="search" placeholder="Chercher : hammam, caftan, tajine…" data-filter-input="services"></div>
  </div>
</section>

<div class="module-favorites" data-filter-list="services">
  <?php foreach ($visible as $i => [$cat, $title, $text, $icon, $path, $types]):
      $open = array_sum(array_map(static fn($t) => $counts[$t] ?? 0, $types)); ?>
    <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal data-filter-item="<?= module_h(mb_strtolower($title . ' ' . $text . ' ' . SERVICES_CATEGORIES[$cat])) ?>">
      <?php $photo = SERVICES_PHOTOS[$title] ?? null; ?>
      <div class="module-favorite-art<?= $photo ? ' has-photo is-' . $photo[1] : '' ?>" aria-hidden="true"><?php if ($photo): ?><img src="<?= module_h(module_url($photo[0])) ?>" alt="" loading="lazy"><?php else: ?><?= module_icon($icon) ?><?php endif; ?><span class="module-art-label"><?= module_h(SERVICES_CATEGORIES[$cat]) ?></span></div>
      <div class="module-favorite-body">
        <div class="module-spread"><h2><?= module_h($title) ?></h2><?= $types !== [] ? ($open > 0 ? module_status($open . ' ouvert(s)', 'ok') : module_status('Bientôt', 'warn')) : '' ?></div>
        <p class="module-meta"><?= module_h($text) ?></p>
        <a class="module-button module-button-small" href="<?= module_h(module_url($path)) ?>"><?= $cat === 'mine' ? 'Ouvrir' : 'Découvrir' ?><?= module_icon('arrow-right') ?></a>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<section class="module-card" data-filter-empty="services" hidden><?= module_empty_state('search', 'Aucun service trouvé', 'Essayez un autre mot.') ?></section>

<?php if ($pro !== [] && $category === 'all'): ?>
  <section class="module-card" data-reveal>
    <div class="module-card-head"><h2><?= module_icon('building') ?>Pour les professionnels</h2><span class="module-meta">Les pages d’une activité s’affichent pour les entreprises de ce type</span></div>
    <ul class="module-list">
      <?php foreach ($pro as $i => [$title, $text, $icon, $path, $types]): ?>
        <li class="module-list-item" data-filter-item="<?= module_h(mb_strtolower($title . ' ' . $text)) ?>">
          <span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon($icon) ?></span>
          <div class="module-spread">
            <div><strong><?= module_h($title) ?></strong><p class="module-meta"><?= module_h($text) ?></p></div>
            <a class="module-button module-button-small module-button-light" href="<?= module_h(module_url($path)) ?>">Ouvrir<?= module_icon('arrow-right') ?></a>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif;
module_page_end();
