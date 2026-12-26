<?php
declare(strict_types=1);

/** Voitures : photo, tour à 360°, intérieur et vue 3D de chaque voiture. */

/** Chemin du vrai modèle 3D d'un modèle du catalogue, s'il a été déposé ; sinon null. */
function car_model_file(?string $catalogKey): ?string
{
    if ($catalogKey === null || !isset(CAR_CATALOG[$catalogKey])) return null;
    $path = 'assets/cars/' . $catalogKey . '.glb';
    return is_file(public_path() . '/' . $path) ? $path : null;
}

/**
 * Vraie photo de la voiture, dans sa teinte : assets/cars/photos/<clé>--<teinte>.(webp|jpg|jpeg|png).
 * Une photo n'est montrée que si elle est de la même teinte que la voiture louée, pour ne pas tromper le client.
 */
function car_photo_file(array $vehicle): ?string
{
    if (($own = business_media_offer('car', $vehicle['id'] ?? 0)) !== null) return $own;
    if (isset($vehicle['id']) && !car_uses_library((int)$vehicle['id'])) return null;
    $key = (string)($vehicle['catalog_key'] ?? '');
    $color = (string)($vehicle['color_name'] ?? '');
    if (!isset(CAR_CATALOG[$key]) || $color === '') return null;
    $base = 'assets/cars/photos/' . $key . '--' . car_color_slug($color);
    foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
        if (is_file(public_path() . '/' . $base . '.' . $ext)) return $base . '.' . $ext;
    }
    return null;
}

/** Photo de la voiture (balise img), ou chaîne vide. */
/** Photos gardées avec leur décor (dunes, forêt) : elles remplissent tout le cadre au lieu d'être posées sur le fond clair. */
const CAR_SCENE_PHOTOS = [
    'goes-terrox--gris', 'kawasaki-kfx-90--noir-et-vert', 'jeep-wrangler-tente--bright-white',
    'can-am-maverick-x3--blanc-et-orange', 'mercedes-classe-s--blanc-diamant', 'mercedes-amg-s-63--blanc-diamant',
];

function car_uses_library(int $vehicleId): bool
{
    static $owners = null;
    if ($owners === null) {
        try {
            $owners = auth_db()->query('SELECT v.id, b.public_id FROM car_rental_vehicles v INNER JOIN businesses b ON b.id = v.business_id')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable) {
            $owners = [];
        }
    }
    return business_media_uses_library($owners[$vehicleId] ?? null);
}

function car_photo_html(array $vehicle, string $class = 'car-photo'): string
{
    $file = car_photo_file($vehicle);
    if ($file === null) return '';
    if (in_array(pathinfo($file, PATHINFO_FILENAME), CAR_SCENE_PHOTOS, true)) $class .= ' is-scene';
    $alt = car_label($vehicle) . ' ' . (string)$vehicle['color_name'];
    // Fichier d'origine, sans retouche ; data-large sert à la vue agrandie (js/car-zoom.js).
    return '<img class="' . module_h($class) . '" src="' . module_h(module_url($file)) . '" data-large="' . module_h(module_url($file)) . '" alt="' . module_h($alt) . '" loading="lazy">';
}

/** Dossier des médias réels d'une voiture du catalogue, dans sa teinte : <clé>--<teinte>. */
function car_media_name(array $vehicle): ?string
{
    if (isset($vehicle['id']) && !car_uses_library((int)$vehicle['id'])) return null;
    $key = (string)($vehicle['catalog_key'] ?? '');
    $color = (string)($vehicle['color_name'] ?? '');
    return isset(CAR_CATALOG[$key]) && $color !== '' ? $key . '--' . car_color_slug($color) : null;
}

/**
 * Tour à 360° en vraies photos : assets/cars/360/<clé>--<teinte>/ contient les photos prises en
 * tournant autour de la voiture (24 à 36, dans l'ordre : 01.jpg, 02.jpg…). Moins de 8 : pas de tour.
 * @return list<string>
 */
function car_spin_frames(array $vehicle): array
{
    $name = car_media_name($vehicle);
    if ($name === null) return [];
    $dir = public_path() . '/assets/cars/360/' . $name;
    $files = glob($dir . '/*.{webp,jpg,jpeg,png,WEBP,JPG,JPEG,PNG}', GLOB_BRACE) ?: [];
    natsort($files);
    $frames = array_map(static fn(string $f): string => 'assets/cars/360/' . $name . '/' . basename($f), array_values($files));
    return count($frames) >= 8 ? $frames : [];
}

/** Photo 360° de l'intérieur : assets/cars/interieur/<clé>--<teinte>.jpg (équirectangulaire, 2:1). */
function car_interior_file(array $vehicle): ?string
{
    $name = car_media_name($vehicle);
    if ($name === null) return null;
    foreach (['jpg', 'jpeg', 'webp', 'png'] as $ext) {
        $path = 'assets/cars/interieur/' . $name . '.' . $ext;
        if (is_file(public_path() . '/' . $path)) return $path;
    }
    return null;
}

/** La voiture a-t-elle une vue réelle (tour en photos, modèle 3D réel ou intérieur 360°) ? */
function car_has_real_view(array $vehicle): bool
{
    return car_spin_frames($vehicle) !== [] || car_interior_file($vehicle) !== null
        || car_model_file(isset($vehicle['catalog_key']) ? (string)$vehicle['catalog_key'] : null) !== null;
}

/** Pour l'agence : ce qui est déjà déposé pour cette voiture, et où déposer le reste. */
function car_media_status_html(array $vehicle): string
{
    $name = car_media_name($vehicle);
    if ($name === null) return '';
    $frames = count(car_spin_frames($vehicle));
    $items = [
        ['Photo', car_photo_file($vehicle) !== null, 'assets/cars/photos/' . $name . '.webp'],
        [$frames > 0 ? "Tour 360° ({$frames})" : 'Tour 360°', $frames > 0, 'assets/cars/360/' . $name . '/01.jpg, 02.jpg…'],
        ['Intérieur 360°', car_interior_file($vehicle) !== null, 'assets/cars/interieur/' . $name . '.jpg'],
    ];
    $chips = '';
    $missing = '';
    foreach ($items as [$label, $ok, $path]) {
        $chips .= '<li class="' . ($ok ? 'is-ok' : 'is-missing') . '">' . ($ok ? '✓ ' : '✗ ') . module_h($label) . '</li>';
        if (!$ok) $missing .= '<li>' . module_h($label) . ' : <code>' . module_h($path) . '</code></li>';
    }

    return '<div class="car-media-status"><ul>' . $chips . '</ul>'
        . ($missing !== '' ? '<details><summary>Où déposer les photos ?</summary><ul>' . $missing . '</ul>'
            . '<p class="module-hint">Tour 360° : 24 à 36 photos prises en tournant autour de la voiture, toujours à la même distance. '
            . 'Intérieur : une photo 360° prise depuis le siège conducteur (mode « Panorama 360° » du téléphone ou caméra 360°).</p></details>' : '')
        . '</div>';
}

/**
 * Vue réelle de la voiture : tour à 360° en vraies photos (ou vrai modèle 3D), et intérieur à 360°.
 * Rien de dessiné : sans média réel, aucune vue n'est proposée (chaîne vide).
 * $inDialog : bouton « Voir en 360° » qui ouvre une fenêtre (pour les listes).
 */
function car_viewer_html(array $vehicle, bool $inDialog, string $id = ''): string
{
    $label = car_label($vehicle) . (($vehicle['color_name'] ?? '') !== '' ? ' · ' . $vehicle['color_name'] : '');
    $key = isset($vehicle['catalog_key']) ? (string)$vehicle['catalog_key'] : null;
    $frames = car_spin_frames($vehicle);
    $model = $frames === [] ? car_model_file($key) : null;
    $interior = car_interior_file($vehicle);
    if ($frames === [] && $model === null && $interior === null) return '';

    $panes = '';
    if ($frames !== []) {
        $urls = array_map(static fn(string $f): string => module_url($f), $frames);
        $panes .= '<div class="car-pane" data-car-pane="ext"><div class="car-spin" data-car-spin data-frames="' . module_h(json_encode($urls, JSON_UNESCAPED_SLASHES)) . '"'
            . ' tabindex="0" role="img" aria-label="' . module_h('Tour à 360° de la ' . $label . ', en vraies photos. Faites glisser ou utilisez les flèches.') . '">'
            . '<img src="' . module_h($urls[0]) . '" alt="" draggable="false"></div></div>';
    } elseif ($model !== null) {
        $hex = preg_match('/\A#[0-9a-f]{6}\z/iD', (string)($vehicle['color_hex'] ?? '')) === 1 ? (string)$vehicle['color_hex'] : '#9aa0a6';
        $paint = implode(',', CAR_MODEL_PAINT_MATERIALS[$key] ?? []);
        $panes .= '<div class="car-pane" data-car-pane="ext"><div class="synkra-3d car-3d" data-car3d data-model="' . module_h(module_url($model)) . '" data-color="' . module_h($hex) . '"'
            . ($paint !== '' ? ' data-paint="' . module_h($paint) . '"' : '')
            . ' role="img" aria-label="' . module_h('Modèle 3D de la ' . $label . '. Faites glisser pour tourner autour.') . '"></div></div>';
    }
    if ($interior !== null) {
        $panes .= '<div class="car-pane" data-car-pane="int"' . ($panes !== '' ? ' hidden' : '') . '><div class="synkra-3d car-interior" data-panorama data-src="' . module_h(module_url($interior)) . '"'
            . ' role="img" aria-label="' . module_h('Intérieur de la ' . $label . ' à 360°. Faites glisser pour regarder autour.') . '"></div></div>';
    }
    $tabs = '';
    if (($frames !== [] || $model !== null) && $interior !== null) {
        $tabs = '<div class="car-view-tabs" role="group" aria-label="Vue">'
            . '<button type="button" class="module-button module-button-small" data-car-view="ext" aria-pressed="true">Extérieur 360°</button>'
            . '<button type="button" class="module-button module-button-small module-button-light" data-car-view="int" aria-pressed="false">' . module_icon('car') . 'Entrer dans la voiture</button></div>';
    }
    $viewer = '<div class="car-view" data-car-view-root>' . $tabs . $panes . '</div>';
    $note = '<p class="module-hint">Vraies photos de cette voiture. Faites glisser pour tourner autour, molette ou deux doigts pour zoomer.</p>';
    if (!$inDialog) return $viewer . $note;
    $id = $id !== '' ? $id : 'car3d-' . preg_replace('/[^a-z0-9]/', '', strtolower((string)($vehicle['public_id'] ?? uniqid())));
    return '<button type="button" class="module-button module-button-small module-button-light" data-open-3d="' . module_h($id) . '">'
        . module_icon('car') . 'Voir en 360°</button>'
        . '<dialog class="synkra-3d-dialog" id="' . module_h($id) . '" aria-label="' . module_h($label) . '">'
        . '<div class="synkra-3d-dialog-head"><strong>' . module_h($label) . '</strong>'
        . '<button type="button" class="module-button module-button-small module-button-light" data-close-3d>Fermer</button></div>'
        . $viewer . $note . '</dialog>';
}

/** Feuilles de style et scripts des pages qui montrent une voiture en 3D. */
const CAR_3D_STYLES = ['css/synkra-3d.css?v=sombre1'];
const CAR_3D_SCRIPTS = ['assets/platform/vendor/three/three.min.js', 'assets/platform/vendor/three/OrbitControls.js',
    'assets/platform/vendor/three/GLTFLoader.js', 'js/synkra-3d.js?v=langues1', 'js/car-360.js?v=chaouen4', 'js/car-fleet.js?v=chaouen4', 'js/car-zoom.js?v=langues1'];
