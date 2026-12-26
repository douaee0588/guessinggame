<?php
declare(strict_types=1);

/**
 * Adresses avec des mots : « rendez-vous/reserver/hammam-dar-zitoun/journee-au-riad »,
 * jamais « ?place=25&service=64 ». Une adresse = la page, puis l'entreprise, puis les choix.
 *
 * Les pages gardent leurs paramètres internes (?place=<public_id>&service=…) :
 *   address_decode() : adresse du navigateur → page et paramètres (à l'arrivée) ;
 *   address_encode() : page et paramètres → adresse affichée (dans les liens et les redirections).
 * Les anciennes adresses continuent de marcher : ReadableAddresses envoie vers la nouvelle.
 */

/** Page => paramètres écrits dans l'adresse, dans l'ordre. « / » : la fiche qui termine l'adresse interne. */
const ADDRESS_PAGES = [
    'boutique' => ['business'], 'reservation' => ['business'], 'espaces' => ['business'], 'devenir-client' => ['business'],
    'connexion' => ['mode', 'next', 'business'], 'inscription-professionnelle' => ['mode', 'next', 'business'],
    'mot-de-passe-oublie' => ['next', 'business'], 'nouveau-mot-de-passe' => ['next', 'business', 'token'], 'verifier-email' => ['next', 'business', 'token'],
    'mon-compte' => ['business'], 'mes-reservations' => ['business', 'status', 'period', 'page'], 'services' => ['show'],
    'entreprise-statistiques' => ['business', 'period'], 'entreprise-apparence' => ['business'], 'entreprise-tableau-de-bord' => ['business', 'status', 'page'],
    'entreprise-annuler-modifications' => ['business'], 'entreprise-document' => ['business', 'document'], 'entreprise-etat' => ['business'],
    'entreprise-creation' => ['draft', 'type', 'step'], 'entreprise-photos' => ['business'], 'entreprise-publier-modifications' => ['business'],
    'entreprise-publier' => ['business'], 'entreprise-espaces' => ['business', 'resource'], 'entreprise-parametres' => ['business'], 'entreprise-apercu' => ['business'],
    'entreprise-site' => ['business'], 'entreprise-verification' => ['business'],
    'codes-promo/gerer' => ['business'], 'factures' => ['page'], 'factures/entreprise' => ['business', 'page'],
    'fidelite/programme' => ['business'], 'horaires' => ['business'], 'liste-attente' => ['business'],
    'avis/gerer' => ['business', 'filter', 'page'], 'avis/ecrire' => ['reservation'], 'offres/gerer' => ['business'],
    'notifications' => ['unread', 'page'], 'notifications/rappels' => ['business'],
    'clients/fiche' => ['business', 'customer'], 'clients/liste' => ['business', 'vue', 'q', 'groupe', 'tag', 'sort', 'export', 'page'],
    'statistiques/tableau-de-bord' => ['business', 'period'], 'statistiques/export' => ['business', 'period'],
    'vehicules/agences' => ['kind', 'age', 'city'], 'vehicules/agence' => ['agency', 'kind', 'age', 'brand'],
    'vehicules/recherche' => ['city', 'category', 'pickup_at', 'return_at'], 'vehicules/reserver' => ['vehicle', 'pickup_at', 'return_at'],
    'vehicules/ma-flotte' => ['business', 'edit'], 'vehicules/demandes' => ['business', 'show'],
    'cuisine/commander' => ['kitchen', 'type', 'city'], 'cuisine/ma-carte' => ['business', 'edit'], 'cuisine/demandes' => ['business', 'show'],
    'chef/reserver' => ['chef', 'city'], 'chef/mon-profil' => ['business', 'edit', 'dish'], 'chef/demandes' => ['business', 'show'],
    'location/articles' => ['type', 'shop', 'item', 'city', 'start_date', 'end_date'], 'location/gerer-articles' => ['business', 'edit'],
    'location/demandes' => ['business', 'show'],
    'activites/decouvrir' => ['type', 'host', 'session', 'city'], 'activites/gerer' => ['business', 'edit'], 'activites/participants' => ['business', 'show'],
    'rendez-vous/reserver' => ['type', 'place', 'service', 'city', 'date', 'time'], 'rendez-vous/agenda' => ['business', 'day', 'show'],
    'rendez-vous/prestations' => ['business', 'edit'], 'salles/reserver' => ['space', 'city'],
    'admin' => ['period', 'exemples'], 'admin/rapport' => ['period', 'exemples'], 'admin/export' => ['period', 'exemples'],
    'admin/entreprises' => ['/', 'q', 'service', 'etat', 'page'], 'admin/utilisateurs' => ['/', 'q', 'role', 'etat', 'page'],
    'admin/commandes' => ['q', 'service', 'etat', 'page'], 'admin/reclamations' => ['q', 'etat', 'page'], 'admin/demandes' => ['status'],
    'admin/journal' => ['page'], 'admin/document' => ['document', 'voir'],
];

/** Choix écrits avec un mot. */
const ADDRESS_WORDS = [
    'kind' => ['car' => 'voitures', 'moto' => 'motos-et-scooters', 'quad' => 'quads', 'kids' => 'enfants'],
    'age' => ['recent' => 'modeles-recents', 'classic' => 'modeles-anciens'],
    'category' => ['city' => 'citadine', 'sedan' => 'berline', 'suv' => 'suv', '4x4' => '4x4', 'van' => 'monospace', 'luxury' => 'luxe', 'utility' => 'utilitaire',
        'classic' => 'collection', 'scooter' => 'scooter', 'moto' => 'moto', 'quad' => 'quad'],
    'type' => ['coworking' => 'salles-et-coworking', 'car_rental' => 'location-de-voitures', 'moroccan_kitchen' => 'cuisine-marocaine', 'private_chef' => 'chef-a-domicile',
        'wedding_caterer' => 'traiteur-et-receptions', 'pastry_orders' => 'patisserie-marocaine', 'cooking_class' => 'cours-de-cuisine', 'hammam_spa' => 'hammam-et-spa',
        'outfit_rental' => 'caftans-et-tenues', 'bike_scooter' => 'velos-et-scooters', 'photo_studio' => 'studio-photo', 'driver_service' => 'chauffeur-prive',
        'desert_tours' => 'excursions', 'traiteur' => 'traiteurs', 'patisserie' => 'patisseries'],
    'show' => ['book' => 'reserver', 'order' => 'commander', 'rent' => 'louer', 'learn' => 'decouvrir', 'care' => 'bien-etre-et-transport', 'mine' => 'mon-espace',
        'todo' => 'a-traiter', 'upcoming' => 'a-venir', 'out' => 'en-cours', 'done' => 'terminees', 'past' => 'passees', 'all' => 'toutes'],
    'status' => ['pending' => 'en-attente', 'approved' => 'approuvees', 'rejected' => 'refusees', 'confirmed' => 'confirmees', 'refused' => 'refusees',
        'cancelled' => 'annulees', 'expired' => 'expirees'],
    'etat' => ['pending' => 'en-attente', 'done' => 'confirmees', 'lost' => 'refusees-ou-annulees', 'online' => 'en-ligne', 'offline' => 'pas-en-ligne',
        'rejected' => 'a-corriger', 'draft' => 'brouillons', 'suspended' => 'suspendus', 'archived' => 'archivees', 'active' => 'actifs', 'deleted' => 'supprimes',
        'new' => 'nouvelles', 'in_progress' => 'en-cours', 'resolved' => 'resolues'],
    'role' => ['client' => 'clients', 'business_owner' => 'professionnels', 'synkra_admin' => 'administrateurs'],
    'period' => ['30d' => '30-jours', '90d' => '90-jours', '12m' => '12-mois', 'upcoming' => 'a-venir', 'past' => 'passees'],
    'filter' => ['published' => 'publies', 'hidden' => 'masques', 'unanswered' => 'sans-reponse'],
    'groupe' => ['buyers' => 'ont-achete', 'loyal' => 'fideles', 'inactive' => 'a-relancer', 'none' => 'sans-achat'],
    'sort' => ['spent' => 'par-depenses', 'orders' => 'par-commandes', 'name' => 'par-nom'],
    'vue' => ['visiteurs' => 'visiteurs'], 'export' => ['csv' => 'telecharger'], 'exemples' => ['1' => 'avec-exemples'], 'unread' => ['1' => 'non-lues'],
    'voir' => ['1' => 'apercu'], 'step' => ['template' => 'metier', 'details' => 'informations'], 'mode' => ['signup' => 'inscription'],
    'next' => ['build' => 'creer-mon-entreprise', 'professional-workspace' => 'espace-professionnel', 'reservations' => 'mes-reservations', 'account' => 'mon-compte'],
];

/** Fiches écrites avec leur nom : paramètre => [table, nom, paramètre de l'entreprise déjà lue ou null]. */
const ADDRESS_NAMES = [
    'business' => ['businesses', 'display_name', null], 'shop' => ['businesses', 'display_name', null], 'kitchen' => ['businesses', 'display_name', null],
    'chef' => ['businesses', 'display_name', null], 'host' => ['businesses', 'display_name', null], 'place' => ['businesses', 'display_name', null],
    'agency' => ['businesses', 'display_name', null], 'draft' => ['businesses', 'display_name', null],
    'space' => ['resources', 'name', null], 'resource' => ['resources', 'name', 'business'], 'vehicle' => ['car_rental_vehicles', "CONCAT(brand,' ',model)", null],
    'item' => ['rental_items', 'name', 'shop'], 'service' => ['appointment_services', 'name', 'place'],
    'session' => ['experience_sessions', "CONCAT((SELECT e.title FROM experiences e WHERE e.id=experience_id), DATE_FORMAT(starts_at,' %Y-%m-%d %Hh%i'))", 'host'],
    'dish' => ['chef_dishes', 'name', 'business'], 'tag' => ['customer_tags', 'name', 'business'],
];

/** Fiche à modifier dans chaque page de l'entreprise. */
const ADDRESS_EDIT = [
    'vehicules/ma-flotte' => ['car_rental_vehicles', "CONCAT(brand,' ',model)", 'business'], 'cuisine/ma-carte' => ['food_dishes', 'name', 'business'],
    'chef/mon-profil' => ['chef_menus', 'title', 'business'], 'location/gerer-articles' => ['rental_items', 'name', 'business'],
    'activites/gerer' => ['experiences', 'title', 'business'], 'rendez-vous/prestations' => ['appointment_services', 'name', 'business'],
];

/** Paramètres qui portent le numéro interne de la fiche, et non son identifiant. */
const ADDRESS_BY_NUMBER = ['edit', 'dish', 'tag'];

/** Dates : début du mot écrit dans l'adresse. */
const ADDRESS_DATES = ['date' => '', 'day' => '', 'start_date' => 'du-', 'end_date' => 'au-', 'pickup_at' => 'du-', 'return_at' => 'au-'];

/** Forme d'un numéro dans une adresse (ou ancien identifiant). */
const ADDRESS_ID = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f-]{22}|[1-9][0-9]{0,9}(?:-[a-z0-9-]*)?';
const ADDRESS_UUID = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}';

/** Commandes dans une adresse : « factures/repas/commande-17 ». */
const ADDRESS_ORDERS = ['reservations' => 'espace', 'car_rental_bookings' => 'vehicule', 'food_orders' => 'repas', 'chef_bookings' => 'chef',
    'rental_item_bookings' => 'article', 'experience_bookings' => 'activite', 'appointments' => 'rendez-vous'];

const ADDRESS_LANGS = ['fr' => 'en-francais', 'en' => 'en-anglais', 'ar' => 'en-arabe'];

/** Pages de réponse automatique (pas affichées) : leur adresse ne change pas. */
const ADDRESS_SKIP = ['up', 'avis/api', 'favoris/toggle', 'codes-promo/check', 'liste-attente/ajouter', 'factures/entreprise/paiement-recu'];

/* ---------------------------------------------------------------------
 * Pages
 * ------------------------------------------------------------------- */

/** Paramètres de la page dans l'adresse, ou null si ce n'est pas une page de SYNKRA. */
function address_page(string $path): ?array
{
    static $pages = null;
    if ($pages === null) {
        $pages = [];
        foreach (Illuminate\Support\Facades\Route::getRoutes()->getRoutes() as $route) {
            $uri = trim($route->uri(), '/');
            if ($uri !== '' && !str_contains($uri, '{') && !in_array($uri, ADDRESS_SKIP, true) && in_array('GET', $route->methods(), true)) $pages[$uri] = [];
        }
        $pages = ADDRESS_PAGES + $pages;
        foreach (ADDRESS_ORDERS as $kind) $pages['factures/' . $kind] = $pages['paiement/' . $kind] = ['/'];
    }
    return $pages[$path] ?? null;
}

/** Réglages ajoutés à l'arrivée et jamais écrits dans l'adresse. */
function address_defaults(string $path, array $query): array
{
    $defaults = match ($path) {
        'mes-reservations' => ['status' => 'all', 'period' => 'all'],
        'entreprise-tableau-de-bord' => ['status' => 'all', 'business' => 'all'],
        'services' => ['show' => 'all'], 'avis/gerer' => ['filter' => 'all'], 'clients/liste' => ['sort' => 'last_order'],
        'statistiques/tableau-de-bord', 'statistiques/export', 'admin', 'admin/rapport', 'admin/export' => ['period' => '30d'],
        'connexion' => ['mode' => 'login'], 'inscription-professionnelle' => ['mode' => 'signup'], default => [],
    } + ['page' => '1'];
    // Une seule présentation pour la connexion et le compte : celle de SYNKRA.
    if (($query['business'] ?? '') === '') {
        if (in_array($path, ['mon-compte', 'mes-reservations'], true)) $defaults['theme'] = 'platform';
        if (in_array($path, ['connexion', 'inscription-professionnelle', 'mot-de-passe-oublie', 'nouveau-mot-de-passe', 'verifier-email'], true)) {
            $defaults += ['theme' => 'platform', 'next' => 'platform'];
        }
    }
    return $defaults;
}

/* ---------------------------------------------------------------------
 * Noms des fiches
 * ------------------------------------------------------------------- */

function address_slug(string $text): string
{
    return trim(substr(Illuminate\Support\Str::slug(str_replace(['’', "'"], ' ', $text)), 0, 60), '-');
}

/** Mots déjà utilisés par un choix : une entreprise du même nom reçoit sa ville en plus. */
function address_reserved(string $slug): bool
{
    static $words = null;
    if ($words === null) {
        $words = array_fill_keys(['recherche', 'ville', 'lien', ...array_values(ADDRESS_LANGS)], true);
        foreach (ADDRESS_WORDS as $list) $words += array_fill_keys($list, true);
        $words += address_cities();
    }
    return isset($words[$slug]) || preg_match('/\A(?:(?:page|client|compte|commande|document)-\d+|(?:du-|au-)?\d{4}-\d{2}-\d{2}.*|\d{2}h\d{2})\z/D', $slug) === 1;
}

/** @return array<string,string> « fes » => « Fès » */
function address_cities(): array
{
    static $cities = null;
    if ($cities === null) {
        $cities = [];
        foreach (MOROCCO_REGIONS as $list) foreach ($list as $city) $cities[address_slug($city)] ??= $city;
    }
    return $cities;
}

/**
 * Toutes les fiches d'une table avec un nom unique : « dacia-logan », puis « dacia-logan-atlas-cars » si le nom est déjà pris.
 * @return array{0:array<string,string>,1:array<string,string>} [nom => identifiant, identifiant => nom]
 */
function address_names(string $table, string $name, ?string $scope, bool $number, bool $fresh = false): array
{
    static $known = [];
    $key = $table . '|' . $scope . '|' . (int)$number;
    if (isset($known[$key]) && !$fresh) return $known[$key];
    $id = $number ? 't.id' : 't.public_id';
    $more = $table === 'businesses' ? 't.city' : 'b.display_name';
    // Dans l'expression du nom, les colonnes simples sont celles de la fiche.
    $label = preg_replace('/\b(brand|model|experience_id|starts_at)\b/', 't.$1', preg_match('/\A[a-z_]+\z/', $name) === 1 ? 't.' . $name : $name);
    $sql = "SELECT {$id} AS id, {$label} AS name, {$more} AS more FROM {$table} t"
        . ($table === 'businesses' ? '' : ' INNER JOIN businesses b ON b.id=t.business_id') . ($scope === null ? '' : ' WHERE b.public_id=?') . ' ORDER BY t.id';
    $query = auth_db()->prepare($sql);
    $query->execute($scope === null ? [] : [$scope]);
    $names = $ids = [];
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $slug = address_slug((string)$row['name']) ?: 'sans-nom';
        $taken = static fn(string $s): bool => isset($names[$s]) || address_reserved($s);
        if ($taken($slug) && ($extra = address_slug((string)$row['more'])) !== '') $slug .= '-' . $extra;
        for ($n = 2, $base = $slug; $taken($slug); $n++) $slug = $base . '-' . $n;
        $names[$slug] = (string)$row['id'];
        $ids[(string)$row['id']] = $slug;
    }
    return $known[$key] = [$names, $ids];
}

/** [table, nom, entreprise] d'un paramètre de cette page, ou null. */
function address_source(string $path, string $param): ?array
{
    if ($param === '/') return $path === 'admin/entreprises' ? ADDRESS_NAMES['business'] : null;
    if ($param === 'edit') return ADDRESS_EDIT[$path] ?? null;
    return $param === 'service' && str_starts_with($path, 'admin') ? null : (ADDRESS_NAMES[$param] ?? null);
}

/** Fiches écrites avec un numéro, sans nom : une personne n'est jamais nommée dans une adresse. */
function address_numbered(string $path, string $param): ?array
{
    if ($param === 'customer') return ['users', 'client'];
    if ($param === 'document') return ['business_documents', 'document'];
    if ($param !== '/') return null;
    if ($path === 'admin/utilisateurs') return ['users', 'compte'];
    $table = array_search(preg_replace('~\A(?:factures|paiement)/~', '', $path), ADDRESS_ORDERS, true);
    return $table === false ? null : [$table, 'commande'];
}

/** Numéro => public_id, ou l'inverse. */
function address_lookup(string $table, string $value): ?string
{
    static $known = [];
    $number = ctype_digit($value);
    if (isset($known[$table . $value])) return $known[$table . $value];
    if (!module_table_exists(auth_db(), $table)) return null;
    $query = auth_db()->prepare($number ? "SELECT public_id FROM {$table} WHERE id=?" : "SELECT id FROM {$table} WHERE public_id=?");
    $query->execute([$value]);
    $found = $query->fetchColumn();
    return $found === false ? null : ($known[$table . $value] = (string)$found);
}

/* ---------------------------------------------------------------------
 * Un paramètre <=> un ou deux mots de l'adresse
 * ------------------------------------------------------------------- */

/** Texte libre : « mohamed ali » <=> « mohamed-ali » ; un tiret du texte devient « ~ ». */
function address_text_encode(string $text): string { return strtr($text, [' ' => '-', '-' => '~']); }
function address_text_decode(string $text): string { return strtr($text, ['-' => ' ', '~' => '-']); }

/** Valeur interne propre ; '' si elle n'a pas de sens pour ce choix (la page prend alors sa valeur habituelle). */
function address_clean(string $path, string $param, string $value): string
{
    $value = trim($value);
    if ($param === '/' || $param === 'reservation' || isset(ADDRESS_NAMES[$param]) || in_array($param, ['customer', 'document'], true)) {
        $source = address_source($path, $param);
        if ($param === 'service' && $source === null) return isset(ADDRESS_WORDS['type'][$value]) ? $value : '';
        if (preg_match('/\A' . ADDRESS_UUID . '\z/iD', $value) === 1) return strtolower($value);
        if (in_array($param, ADDRESS_BY_NUMBER, true)) return $value;
        // Ancienne forme : « 33-dar-mima », « repas-17 ».
        if ($param === 'reservation') {
            if (preg_match('/\A([a-z-]+)-([1-9]\d*)\z/D', $value, $m) !== 1 || ($table = array_search($m[1], ADDRESS_ORDERS, true)) === false) return $value;
            return address_lookup($table, $m[2]) ?? $value;
        }
        $table = $source[0] ?? address_numbered($path, $param)[0] ?? null;
        return $table !== null && preg_match('/\A([1-9]\d{0,9})(?:-[a-z0-9-]*)?\z/D', $value, $m) === 1 ? (address_lookup($table, $m[1]) ?? $value) : $value;
    }
    if (isset(ADDRESS_WORDS[$param])) return isset(ADDRESS_WORDS[$param][$value]) ? $value : '';
    if (isset(ADDRESS_DATES[$param])) return preg_match(str_ends_with($param, '_at') ? '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/D' : '/\A\d{4}-\d{2}-\d{2}\z/D', $value) === 1 ? $value : '';
    return match ($param) {
        'time' => preg_match('/\A\d{2}:\d{2}\z/D', $value) === 1 ? $value : '',
        'page' => ctype_digit($value) && (int)$value > 1 ? (string)(int)$value : '',
        'city' => address_cities()[address_slug($value)] ?? preg_replace('/\s+/u', ' ', $value),
        'q' => (string)preg_replace('/\s+/u', ' ', $value),
        default => $value,
    };
}

/** @return list<string>|null mots de l'adresse, ou null si cette valeur ne peut pas s'écrire ainsi. */
function address_param_encode(string $path, string $param, string $value, array $all): ?array
{
    if (($numbered = address_numbered($path, $param)) !== null) {
        $id = address_lookup($numbered[0], $value);
        return $id === null || ctype_digit($value) ? null : [$numbered[1] . '-' . $id];
    }
    if (($source = address_source($path, $param)) !== null) {
        [$table, $name, $parent] = $source;
        $scope = $parent === null ? null : ($all[$parent] ?? '');
        if ($scope === '') return null;
        $number = in_array($param, ADDRESS_BY_NUMBER, true);
        $slug = address_names($table, $name, $scope, $number)[1][$value] ?? address_names($table, $name, $scope, $number, true)[1][$value] ?? null;
        return $slug === null ? null : [$slug];
    }
    if ($param === 'service') return [ADDRESS_WORDS['type'][$value]];
    if (isset(ADDRESS_WORDS[$param])) return [ADDRESS_WORDS[$param][$value]];
    if (isset(ADDRESS_DATES[$param])) return [ADDRESS_DATES[$param] . str_replace(['T', ':'], ['-', 'h'], $value)];
    switch ($param) {
        case 'time': return [str_replace(':', 'h', $value)];
        case 'page': return ['page-' . $value];
        case 'token': return preg_match('/\A[A-Za-z0-9_-]{16,200}\z/D', $value) === 1 ? ['lien', $value] : null;
        case 'reservation':
            foreach (ADDRESS_ORDERS as $table => $label) if (($id = address_lookup($table, $value)) !== null) return [$label . '-' . $id];
            return null;
        case 'brand': return isset(address_brands()[address_slug($value)]) ? [address_slug($value)] : null;
        case 'city': if (isset(address_cities()[address_slug($value)])) return [address_slug($value)]; // sinon : texte libre
        case 'q': return preg_match('/\A[\p{L}\p{M}\p{N}@_\'’+ -]+(?:\.[\p{L}\p{M}\p{N}@_\'’+ -]+)*\z/uD', $value) === 1 ? [$param === 'q' ? 'recherche' : 'ville', address_text_encode($value)] : null;
    }
    return null;
}

/** @return array<string,string> marques de véhicules : « citroen » => « Citroën » */
function address_brands(): array
{
    static $brands = null;
    if ($brands === null) {
        $brands = [];
        foreach (auth_db()->query('SELECT DISTINCT brand FROM car_rental_vehicles ORDER BY brand') as $row) {
            if (!address_reserved($slug = address_slug((string)$row['brand']))) $brands[$slug] ??= (string)$row['brand'];
        }
    }
    return $brands;
}

/** Valeur d'un paramètre lue dans l'adresse, ou null. $used : nombre de mots lus. */
function address_param_decode(string $path, string $param, array $segments, array $all, ?int &$used): ?string
{
    $used = 1;
    $word = $segments[0];
    if (($numbered = address_numbered($path, $param)) !== null) {
        return preg_match('/\A' . $numbered[1] . '-([1-9]\d{0,9})\z/D', $word, $m) === 1 ? address_lookup($numbered[0], $m[1]) : null;
    }
    if (($source = address_source($path, $param)) !== null) {
        if (address_reserved($word)) return null;
        [$table, $name, $parent] = $source;
        $scope = $parent === null ? null : ($all[$parent] ?? '');
        return $scope === '' ? null : (address_names($table, $name, $scope, in_array($param, ADDRESS_BY_NUMBER, true))[0][$word] ?? null);
    }
    if ($param === 'service') $param = 'type';
    if (isset(ADDRESS_WORDS[$param])) {
        // Un même mot peut servir à deux états : la page décide lequel elle connaît.
        $value = array_search($word, $param === 'status' && $path !== 'admin/demandes' ? array_diff_key(ADDRESS_WORDS['status'], ['approved' => 0, 'rejected' => 0]) : ADDRESS_WORDS[$param], true);
        return $value === false ? null : (string)$value;
    }
    if (isset(ADDRESS_DATES[$param])) {
        $time = str_ends_with($param, '_at');
        if (preg_match('/\A' . ADDRESS_DATES[$param] . '(\d{4}-\d{2}-\d{2})' . ($time ? '-(\d{2})h(\d{2})' : '') . '\z/D', $word, $m) !== 1) return null;
        return $time ? "{$m[1]}T{$m[2]}:{$m[3]}" : $m[1];
    }
    switch ($param) {
        case 'time': return preg_match('/\A(\d{2})h(\d{2})\z/D', $word, $m) === 1 ? "{$m[1]}:{$m[2]}" : null;
        case 'page': return preg_match('/\Apage-([1-9]\d{0,5})\z/D', $word, $m) === 1 ? $m[1] : null;
        case 'token': $used = 2; return $word === 'lien' ? ($segments[1] ?? null) : null;
        case 'reservation':
            if (preg_match('/\A([a-z-]+)-([1-9]\d{0,9})\z/D', $word, $m) !== 1 || ($table = array_search($m[1], ADDRESS_ORDERS, true)) === false) return null;
            return address_lookup($table, $m[2]);
        case 'brand': return address_brands()[$word] ?? null;
        case 'city':
            if (isset(address_cities()[$word])) return address_cities()[$word];
        case 'q':
            $used = 2;
            return $word === ($param === 'q' ? 'recherche' : 'ville') && isset($segments[1]) ? address_text_decode($segments[1]) : null;
    }
    return null;
}

/* ---------------------------------------------------------------------
 * Adresse complète
 * ------------------------------------------------------------------- */

/** « admin/entreprises/<id> » => ['admin/entreprises', '<id>'] ; [page, null] sinon. */
function address_split(string $path): array
{
    $parent = (string)strstr(strrev($path), '/');
    $parent = strrev(substr($parent, 1));
    $last = substr($path, strlen($parent) + 1);
    if ($parent !== '' && in_array('/', address_page($parent) ?? [], true) && preg_match('/\A(?:' . ADDRESS_ID . ')\z/iD', $last) === 1) return [$parent, $last];
    return [$path, null];
}

/**
 * Adresse du navigateur → [page interne, paramètres]. Une adresse inconnue ressort inchangée.
 * Un paramètre envoyé par un formulaire (?ville=…) remplace celui de l'adresse.
 */
function address_decode(string $path, array $query): array
{
    $path = trim($path, '/');
    [$page, $id] = address_split($path);
    $found = [];
    if ($id !== null) {
        $found['/'] = address_clean($page, '/', $id);
    } elseif (address_page($path) === null) {
        $segments = explode('/', $path);
        for ($n = count($segments) - 1; $n > 0 && address_page($page = implode('/', array_slice($segments, 0, $n))) === null; $n--);
        if ($n < 1) return [$path, $query];
        $left = array_slice($segments, $n);
        $params = address_page($page);
        while ($left !== []) {
            if (($lang = array_search($left[0], ADDRESS_LANGS, true)) !== false) { $found['lang'] = $lang; array_shift($left); continue; }
            foreach ($params as $i => $param) {
                $value = address_param_decode($page, $param, $left, $found, $used);
                if ($value === null) continue;
                $found[$param] = $value;
                unset($params[$i]);
                array_splice($left, 0, $used);
                continue 2;
            }
            return [$path, $query]; // un mot inconnu : la page n'existe pas
        }
    }
    $query += array_diff_key($found, ['/' => 0]);
    foreach ($query as $param => $value) {
        if (is_string($value) && (isset(ADDRESS_NAMES[$param]) || in_array($param, ['customer', 'document', 'reservation'], true)) && in_array($param, address_page($page), true)
            && ($clean = address_clean($page, $param, $value)) !== '') $query[$param] = $clean;
    }
    foreach (address_defaults($page, $query) as $param => $value) if (in_array($param, ['theme', 'next', 'mode'], true)) $query += [$param => $value];
    return [$page . (isset($found['/']) ? '/' . $found['/'] : ''), $query];
}

/** Page interne et paramètres → adresse avec des mots. Ce qui ne peut pas s'écrire en mots reste après « ? ». */
function address_encode(string $path, array $query): string
{
    $path = trim($path, '/');
    [$page, $id] = address_split($path);
    $params = address_page($page);
    $plain = implode('/', array_map('rawurlencode', explode('/', $path))) . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    if ($params === null) return $plain;
    if ($id !== null) $query = ['/' => $id] + $query;

    $values = $rest = [];
    $defaults = address_defaults($page, $query);
    foreach ($query as $param => $value) {
        if ($param === 'lang' && isset(ADDRESS_LANGS[$value])) { $values['lang'] = $value; continue; }
        if (!is_string($value) && !is_int($value)) { $rest[$param] = $value; continue; }
        if (isset($defaults[$param]) && (string)$value === $defaults[$param]) continue;
        if (!in_array((string)$param, $params, true)) { $rest[$param] = $value; continue; }
        $value = address_clean($page, (string)$param, (string)$value);
        if ($value !== '') $values[$param] = $value;
    }
    $words = [];
    foreach ([...$params, 'lang'] as $param) {
        if (!isset($values[$param])) continue;
        $new = $param === 'lang' ? [ADDRESS_LANGS[$values['lang']]] : address_param_encode($page, $param, $values[$param], $values);
        if ($new === null) {
            if ($param === '/') return $plain;
            $rest[$param] = $values[$param];
            continue;
        }
        array_push($words, ...$new);
    }
    // Vérification : l'adresse écrite doit redonner exactement la même page et les mêmes choix.
    $clear = $page . ($words === [] ? '' : '/' . implode('/', $words));
    [$back, $again] = address_decode($clear, $rest);
    $expected = array_diff_key($values, ['/' => 0]) + $rest;
    $again = array_diff_key($again, array_diff_key($defaults, $expected));
    ksort($expected);
    ksort($again);
    if ($back !== $page . (isset($values['/']) ? '/' . $values['/'] : '') || array_map('strval', array_filter($expected, 'is_scalar')) !== array_map('strval', array_filter($again, 'is_scalar'))) return $plain;
    return implode('/', array_map('rawurlencode', explode('/', $clear))) . ($rest === [] ? '' : '?' . http_build_query($rest, '', '&', PHP_QUERY_RFC3986));
}

/** Lien de SYNKRA → adresse avec des mots. Une adresse extérieure, une image ou un fichier n'est pas touché. */
function address_readable(string $url): string
{
    static $known = [];
    if (isset($known[$url])) return $known[$url];
    $root = rtrim(url('/'), '/');
    $base = request()->getBaseUrl();
    if (str_starts_with($url, '?')) {
        $target = trim(request()->getPathInfo(), '/') . $url; // lien vers la même page
        $front = $root . '/';
    } elseif (str_starts_with($url, $root . '/')) {
        [$front, $target] = [$root . '/', substr($url, strlen($root) + 1)];
    } elseif (str_starts_with($url, $base . '/') && !str_starts_with($url, '//')) {
        [$front, $target] = [$base . '/', substr($url, strlen($base) + 1)];
    } else {
        return $url;
    }
    if (preg_match('~\A([^?#]*)(?:\?([^#]*))?(#.*)?\z~s', $target, $m) !== 1 || preg_match('~\A(?:assets|css|js|uploads)/~', $m[1]) === 1) return $url;
    parse_str($m[2] ?? '', $query);
    [$path, $query] = address_decode(rawurldecode($m[1]), $query);
    return $known[$url] = address_page(address_split($path)[0]) === null ? $url : $front . address_encode($path, $query) . ($m[3] ?? '');
}

/** Toutes les adresses de SYNKRA dans un texte (e-mails). */
function address_readable_text(string $text): string
{
    return (string)preg_replace_callback('~' . preg_quote(rtrim(url('/'), '/'), '~') . '/[^\s"\'<>]+~', static function (array $m): string {
        $url = html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clear = address_readable($url);
        return $clear === $url ? $m[0] : $clear;
    }, $text);
}
