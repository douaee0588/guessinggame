<?php
declare(strict_types=1);

/** Chauffeur privé : trajet sur une vraie carte (OpenStreetMap). Les points choisis sont gardés avec le rendez-vous. */

/** Lieux connus, trouvés sans recherche en ligne. */
const TRIP_PLACES = [
    ['Aéroport Casablanca Mohammed V', 33.3675, -7.5898], ['Aéroport Marrakech-Menara', 31.6018, -8.0276], ['Aéroport Rabat-Salé', 34.0415, -6.7588],
    ['Aéroport Tanger Ibn Battouta', 35.7269, -5.9169], ['Aéroport Fès-Saïss', 33.9273, -4.9780], ['Aéroport Agadir Al Massira', 30.3250, -9.4131],
    ['Gare Casa-Voyageurs, Casablanca', 33.5898, -7.5908], ['Gare de Marrakech', 31.6306, -8.0170], ['Gare Rabat-Ville', 34.0165, -6.8358], ['Gare Tanger-Ville', 35.7717, -5.7867],
    ['Port Tanger Med', 35.8790, -5.5010], ['Place Jemaa el-Fna, Marrakech', 31.6258, -7.9891], ['Mosquée Hassan II, Casablanca', 33.6085, -7.6326],
    ['Tour Hassan, Rabat', 34.0241, -6.8229], ['Bab Boujloud, Fès', 34.0616, -4.9835], ['Chefchaouen', 35.1688, -5.2636], ['Essaouira', 31.5085, -9.7595], ['Ouarzazate', 30.9189, -6.8934],
];

/** « 33.589800,-7.590800 » au Maroc, ou null. @return array{0:string,1:string}|null */
function trip_point(?string $value): ?array
{
    if (preg_match('/\A(-?\d{1,2}(?:\.\d{1,8})?),(-?\d{1,2}(?:\.\d{1,8})?)\z/D', (string)$value, $m) !== 1) return null;
    return (float)$m[1] >= 20.5 && (float)$m[1] <= 36.1 && (float)$m[2] >= -17.5 && (float)$m[2] <= -0.9 ? [$m[1], $m[2]] : null;
}

function trip_save(PDO $db, string $appointmentPublicId, array $input): void
{
    [$from, $to] = [trip_point(module_input($input, 'trip_from')), trip_point(module_input($input, 'trip_to'))];
    if (!$from || !$to) return; // adresse écrite sans carte : la réservation reste valable
    $db->prepare('INSERT INTO appointment_routes (appointment_id, from_lat, from_lng, to_lat, to_lng) SELECT id, ?, ?, ?, ? FROM appointments WHERE public_id=? AND pickup_address IS NOT NULL')
        ->execute([...$from, ...$to, $appointmentPublicId]);
}

/** Feuilles et scripts de la carte, une seule fois par page. */
function trip_assets(): string
{
    static $done = false;
    if ($done) return '';
    $done = true;
    return '<link rel="stylesheet" href="' . module_h(asset('js/leaflet/leaflet.css')) . '"><link rel="stylesheet" href="' . module_h(asset('css/trajet.css?v=sombre1')) . '">'
        . '<script defer src="' . module_h(asset('js/leaflet/leaflet.js')) . '"></script><script defer src="' . module_h(asset('js/trajet.js?v=langues1')) . '"></script>';
}

/** Trajet d'un rendez-vous déjà pris, pour le client et le chauffeur. */
function trip_view(PDO $db, array $appointment): string
{
    if (empty($appointment['pickup_address'])) return '';
    $query = $db->prepare('SELECT * FROM appointment_routes WHERE appointment_id=?');
    $query->execute([(int)$appointment['id']]);
    $route = $query->fetch(PDO::FETCH_ASSOC);
    $link = 'https://www.google.com/maps/dir/?' . http_build_query(['api' => 1, 'origin' => $route ? $route['from_lat'] . ',' . $route['from_lng'] : $appointment['pickup_address'],
        'destination' => $route ? $route['to_lat'] . ',' . $route['to_lng'] : $appointment['destination'], 'travelmode' => 'driving']);
    $button = '<a class="module-button module-button-small module-button-light" href="' . module_h($link) . '" target="_blank" rel="noopener">' . module_icon('send') . 'Ouvrir dans Google Maps</a>';
    if (!$route) return '<p>' . $button . '</p>';
    return trip_assets() . '<details class="trip" data-trip="view" data-from="' . $route['from_lat'] . ',' . $route['from_lng'] . '" data-to="' . $route['to_lat'] . ',' . $route['to_lng'] . '"><summary>' . module_icon('location')
        . 'Voir le trajet sur la carte</summary><div class="trip-map"></div><p class="trip-info" role="status"></p>' . $button . '</details>';
}
