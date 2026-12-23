<?php
declare(strict_types=1);

/** Constantes et fonctions propres à ces pages. */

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

/** Une page n'est listée que si sa route existe. */
function services_available(string $path): bool
{
    return isset(config('legacy')[(string)strtok($path, '?')]);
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
