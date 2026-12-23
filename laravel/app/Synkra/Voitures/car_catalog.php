<?php
declare(strict_types=1);

/**
 * Module 37 — Catalogue des voitures de location : vraies marques, vrais modèles,
 * vraies teintes d'usine.
 *
 * L'agence choisit le modèle exact de sa voiture et la teinte qu'elle a réellement :
 * le client voit cette voiture, dans cette couleur, sans pouvoir la changer
 * (c'est une location, pas un configurateur d'achat).
 *
 * Tout est réel, rien n'est dessiné. Par voiture (clé du modèle + teinte, ex. dacia-duster--gris-schiste) :
 *  - photo :          assets/cars/photos/<clé>--<teinte>.webp
 *  - tour à 360° :    assets/cars/360/<clé>--<teinte>/01.jpg … 36.jpg (photos prises en tournant autour)
 *  - intérieur 360° : assets/cars/interieur/<clé>--<teinte>.jpg (photo équirectangulaire 2:1)
 *
 * Chaque teinte : [nom commercial du constructeur, couleur à l'écran (#rrggbb), famille, toit (#rrggbb, facultatif)].
 * Le quatrième élément sert aux finitions bicolores (toit et montants d'une autre couleur).
 * Le code couleur est une approximation à l'écran de la teinte d'usine ; seul le nom fait foi.
 *
 * Sans tour en photos, un vrai modèle 3D peut servir : assets/cars/<clé>.glb (licence d'usage
 * commercial), dont la carrosserie est repeinte dans la teinte de la voiture louée. Si la carrosserie n'est pas repeinte, indiquez le nom de son
 * matériau dans CAR_MODEL_PAINT_MATERIALS.
 * Ajoutez un modèle ou une teinte ici : la clé du modèle ne doit plus changer ensuite
 * (elle est enregistrée dans car_rental_vehicles.catalog_key).
 */

/** Teinte d'un modèle du catalogue, avec son éventuel toit d'une autre couleur ; null si elle n'existe pas. */
function car_catalog_color(?string $catalogKey, string $colorName): ?array
{
    if ($catalogKey === null || !isset(CAR_CATALOG[$catalogKey])) return null;
    foreach (CAR_CATALOG[$catalogKey][7] as $c) {
        if ($c[0] === $colorName) return ['name' => $c[0], 'hex' => $c[1], 'family' => $c[2], 'roof' => $c[3] ?? null];
    }
    return null;
}

/** Nom de fichier d'une teinte : « Firenze Red, toit Fuji White » → « firenze-red-toit-fuji-white ». */
function car_color_slug(string $colorName): string
{
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT', $colorName);
    return trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii !== false ? $ascii : $colorName)), '-');
}

/** Caractéristiques du modèle d'un véhicule ('' si le modèle n'est pas décrit). */
function car_model_info(array $vehicle): string
{
    return CAR_MODEL_INFO[(string)($vehicle['catalog_key'] ?? '')] ?? '';
}

/** Caractéristiques en plus : [[icône, texte], …] d'après le modèle exact. */
function car_model_specs(array $vehicle): array
{
    $spec = CAR_MODEL_SPECS[(string)($vehicle['catalog_key'] ?? '')] ?? null;
    if ($spec === null) return [];
    [$speed, $power, $doors, $bags] = $spec;
    $out = [['speed', 'Vitesse max ' . $speed . ' km/h'], ['bolt', $power . ' ch']];
    if ($doors > 0) $out[] = ['car', $doors . ' portes'];
    if ($bags > 0) $out[] = ['bag', $bags . ' valise' . ($bags > 1 ? 's' : '')];
    return $out;
}

/** Modèle du catalogue sous forme lisible, ou null. */
function car_catalog_model(?string $key): ?array
{
    if ($key === null || !isset(CAR_CATALOG[$key])) return null;
    [$brand, $model, $style, $category, $seats, $fuel, $transmission, $colors] = CAR_CATALOG[$key];
    return ['key' => $key, 'brand' => $brand, 'model' => $model, 'body_style' => $style, 'category' => $category,
        'seats' => $seats, 'fuel' => $fuel, 'transmission' => $transmission, 'colors' => $colors];
}

/** Modèles groupés par marque, pour les listes déroulantes. */
function car_catalog_by_brand(): array
{
    $brands = [];
    foreach (CAR_CATALOG as $key => $entry) $brands[$entry[0]][$key] = $entry[1];
    return $brands;
}

/**
 * Teinte demandée, vérifiée : une teinte du modèle (catalogue) ou une famille de couleur (autre modèle).
 * @return array{0:string,1:string} [nom, #rrggbb]
 */
function car_resolve_color(?string $catalogKey, string $colorName): array
{
    $model = car_catalog_model($catalogKey);
    if ($model !== null) {
        foreach ($model['colors'] as [$name, $hex]) if ($name === $colorName) return [$name, $hex];
        throw new ModuleException("Choisissez une teinte proposée pour la {$model['brand']} {$model['model']}.");
    }
    foreach (CAR_COLOR_FAMILIES as [$name, $hex]) if ($name === $colorName) return [$name, $hex];
    throw new ModuleException('Choisissez la couleur de la voiture.');
}

/** Carrosserie d'une voiture enregistrée (les voitures d'avant le catalogue n'en ont pas). */
function car_body_style(array $vehicle): string
{
    $style = (string)($vehicle['body_style'] ?? '');
    if (isset(CAR_BODY_STYLES[$style])) return $style;
    return match ((string)($vehicle['category'] ?? '')) {
        'suv' => 'suv', '4x4' => 'offroad', 'van' => 'mpv', 'utility' => 'utility', 'sedan', 'luxury' => 'sedan',
        'scooter' => 'scooter', 'motorcycle' => 'motorcycle', 'quad' => 'quad', default => 'hatch',
    };
}

/** Pastille et nom de la teinte. */
function car_color_html(array $vehicle): string
{
    $name = (string)($vehicle['color_name'] ?? '');
    $hex = (string)($vehicle['color_hex'] ?? '');
    if ($name === '' || preg_match('/\A#[0-9a-f]{6}\z/iD', $hex) !== 1) return '';
    $roof = car_catalog_color(isset($vehicle['catalog_key']) ? (string)$vehicle['catalog_key'] : null, $name)['roof'] ?? null;
    return '<span class="car-color"><i style="' . car_swatch_style($hex, $roof) . '" aria-hidden="true"></i>' . module_h($name) . '</span>';
}

/** Pastille unie, ou coupée en deux pour une finition bicolore (toit en haut). */
function car_swatch_style(string $hex, ?string $roof): string
{
    return $roof !== null ? 'background:linear-gradient(180deg,' . $roof . ' 50%,' . $hex . ' 50%)' : 'background:' . $hex;
}

/**
 * Champs « modèle exact + teinte d'usine » du formulaire de l'agence.
 * $values : catalog_key, brand, model, body_style, color_name. $prefix rend les id uniques sur la page.
 */
function car_look_fields_html(array $values, string $prefix): string
{
    $key = (string)($values['catalog_key'] ?? '');
    $color = (string)($values['color_name'] ?? '');
    $h = static fn(string $v): string => module_h($v);
    $html = '<div class="module-form" data-car-look>';
    $html .= '<label for="' . $h($prefix) . 'catalog_key">Modèle exact</label><select id="' . $h($prefix) . 'catalog_key" name="catalog_key" data-car-model>';
    foreach (car_catalog_by_brand() as $brand => $models) {
        $html .= '<optgroup label="' . $h($brand) . '">';
        foreach ($models as $modelKey => $modelName) {
            $m = car_catalog_model($modelKey);
            $html .= '<option value="' . $h($modelKey) . '"' . ($key === $modelKey ? ' selected' : '')
                . ' data-category="' . $h($m['category']) . '" data-seats="' . (int)$m['seats'] . '" data-fuel="' . $h($m['fuel']) . '"'
                . ' data-transmission="' . $h($m['transmission']) . '">' . $h($brand . ' ' . $modelName) . '</option>';
        }
        $html .= '</optgroup>';
    }
    $html .= '<option value=""' . ($key === '' ? ' selected' : '') . '>Autre modèle…</option></select>';
    $html .= '<div class="module-row" data-other-model' . ($key === '' ? '' : ' hidden') . '>'
        . '<div><label for="' . $h($prefix) . 'brand">Marque</label><input id="' . $h($prefix) . 'brand" name="brand" maxlength="60" value="' . $h((string)($values['brand'] ?? '')) . '" placeholder="Fiat"></div>'
        . '<div><label for="' . $h($prefix) . 'model">Modèle</label><input id="' . $h($prefix) . 'model" name="model" maxlength="60" value="' . $h((string)($values['model'] ?? '')) . '" placeholder="Tipo"></div>'
        . '<div><label for="' . $h($prefix) . 'body_style">Carrosserie</label><select id="' . $h($prefix) . 'body_style" name="body_style">';
    foreach (CAR_BODY_STYLES as $style => $label) {
        $html .= '<option value="' . $h($style) . '"' . (($values['body_style'] ?? 'sedan') === $style ? ' selected' : '') . '>' . $h($label) . '</option>';
    }
    $html .= '</select></div></div>';
    $html .= '<fieldset class="module-fieldset"><legend>Teinte d’usine de cette voiture</legend>'
        . '<p class="module-hint">La vraie couleur de la voiture : le client la verra en 3D dans cette teinte et ne pourra pas la changer.</p>';
    $groups = [];
    foreach (CAR_CATALOG as $modelKey => $entry) $groups[$modelKey] = $entry[7];
    $groups[''] = array_map(static fn(array $f): array => [$f[0], $f[1], ''], CAR_COLOR_FAMILIES);
    foreach ($groups as $modelKey => $colors) {
        $active = $modelKey === $key;
        $html .= '<div class="car-swatches" data-colors-for="' . $h($modelKey) . '"' . ($active ? '' : ' hidden') . '>';
        foreach ($colors as $c) {
            [$name, $hex] = $c;
            $html .= '<label><input type="radio" name="color_name" value="' . $h($name) . '"' . ($active && $color === $name ? ' checked' : '')
                . ($active ? '' : ' disabled') . '><i style="' . $h(car_swatch_style($hex, $c[3] ?? null)) . '"></i>' . $h($name) . '</label>';
        }
        $html .= '</div>';
    }
    return $html . '</fieldset></div>';
}
