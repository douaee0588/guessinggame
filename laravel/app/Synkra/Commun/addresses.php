<?php
declare(strict_types=1);

/**
 * Adresses faciles à lire : « boutique?business=33-dar-mima » au lieu d'un long code.
 * Les pages travaillent toujours avec l'identifiant interne (public_id) ; seule l'adresse affichée change.
 */

/** Paramètre d'adresse => [table, colonne du nom affiché ou null (numéro seul)]. */
const ADDRESS_PARAMS = [
    'business' => ['businesses', 'display_name'], 'shop' => ['businesses', 'display_name'], 'kitchen' => ['businesses', 'display_name'],
    'chef' => ['businesses', 'display_name'], 'host' => ['businesses', 'display_name'], 'place' => ['businesses', 'display_name'],
    'agency' => ['businesses', 'display_name'], 'draft' => ['businesses', 'display_name'],
    'resource' => ['resources', 'name'], 'space' => ['resources', 'name'], 'item' => ['rental_items', 'name'], 'service' => ['appointment_services', 'name'],
    'vehicle' => ['car_rental_vehicles', "CONCAT(brand,' ',model)"], 'session' => ['experience_sessions', null],
    'customer' => ['users', null], 'document' => ['business_documents', null], // jamais le nom d'une personne dans une adresse
];

/** Forme d'un numéro dans une adresse (ou ancien identifiant). */
const ADDRESS_ID = '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f-]{22}|[1-9][0-9]{0,9}(?:-[a-z0-9-]*)?';

/** Commandes dans une adresse : « factures/repas/17 ». */
const ADDRESS_ORDERS = ['reservations' => 'espace', 'car_rental_bookings' => 'vehicule', 'food_orders' => 'repas', 'chef_bookings' => 'chef',
    'rental_item_bookings' => 'article', 'experience_bookings' => 'activite', 'appointments' => 'rendez-vous'];

/** « 33-dar-mima » ou « 33 » => public_id ; null si rien ne correspond. */
function address_to_public_id(string $table, string $value): ?string
{
    if (preg_match('/\A([1-9][0-9]{0,9})(?:-[a-z0-9-]*)?\z/D', $value, $m) !== 1 || !module_table_exists(auth_db(), $table)) return null;
    $query = auth_db()->prepare("SELECT public_id FROM {$table} WHERE id=?");
    $query->execute([$m[1]]);
    return $query->fetchColumn() ?: null;
}

/** public_id => « 33-dar-mima » ; null si l'identifiant n'existe pas. */
function address_from_public_id(string $table, ?string $name, string $publicId): ?string
{
    static $known = [];
    $publicId = strtolower($publicId);
    if (array_key_exists($table . $publicId, $known)) return $known[$table . $publicId];
    if (!module_table_exists(auth_db(), $table)) return $known[$table . $publicId] = null;
    $query = auth_db()->prepare('SELECT id, ' . ($name ?? "''") . " AS name FROM {$table} WHERE public_id=?");
    $query->execute([$publicId]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row) return $known[$table . $publicId] = null;
    $slug = trim(substr(Illuminate\Support\Str::slug(str_replace(['’', "'"], ' ', (string)$row['name'])), 0, 50), '-');
    return $known[$table . $publicId] = $row['id'] . ($slug === '' ? '' : '-' . $slug);
}

/** Commande d'un avis : « repas-17 ». */
function address_order_public_id(string $value): ?string
{
    if (preg_match('/\A([a-z-]+)-([1-9][0-9]*)\z/D', $value, $m) !== 1) return null;
    $table = array_search($m[1], ADDRESS_ORDERS, true);
    return $table === false ? null : address_to_public_id($table, $m[2]);
}

function address_order_label(string $publicId): ?string
{
    foreach (ADDRESS_ORDERS as $table => $label) {
        $id = address_from_public_id($table, null, $publicId);
        if ($id !== null) return $label . '-' . $id;
    }
    return null;
}

/** Remplace les identifiants internes d'une adresse de SYNKRA. Une adresse extérieure n'est pas touchée. */
function address_readable(string $url): string
{
    if (preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-/i', $url) !== 1 || str_contains($url, '/uploads/')) return $url;
    if (preg_match('~\A(?:[a-z][a-z0-9+.-]*:|//)~i', $url) === 1 && !str_starts_with($url, url('/'))) return $url;
    $uuid = '([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})';
    $url = (string)preg_replace_callback("~([?&;])([a-z_]+)={$uuid}(?=[&#]|\\z)~i", static function (array $m): string {
        $new = $m[2] === 'reservation' ? address_order_label($m[3])
            : (isset(ADDRESS_PARAMS[$m[2]]) ? address_from_public_id(ADDRESS_PARAMS[$m[2]][0], ADDRESS_PARAMS[$m[2]][1], $m[3]) : null);
        return $m[1] . $m[2] . '=' . ($new ?? $m[3]);
    }, $url);
    return (string)preg_replace_callback("~/(entreprises|utilisateurs|" . implode('|', ADDRESS_ORDERS) . ")/{$uuid}(?=[?#]|\\z)~i", static function (array $m): string {
        $new = match ($m[1]) {
            'entreprises' => address_from_public_id('businesses', 'display_name', $m[2]),
            'utilisateurs' => address_from_public_id('users', null, $m[2]),
            default => address_from_public_id((string)array_search($m[1], ADDRESS_ORDERS, true), null, $m[2]),
        };
        return '/' . $m[1] . '/' . ($new ?? $m[2]);
    }, $url);
}
