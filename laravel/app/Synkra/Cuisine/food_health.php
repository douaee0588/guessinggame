<?php
declare(strict_types=1);

/**
 * Module 38 — Composition des plats et conseils de santé.
 *
 * Chaque plat a :
 *  - ses ingrédients (texte) ;
 *  - ses allergènes (les 14 allergènes à déclarer : gluten, lait, œufs, fruits à coque…) ;
 *  - des repères nutritionnels (riche en sucre, en sel, en graisses, contient des fèves…).
 *
 * À partir de là, le client voit ce que le plat contient, ce qu'il ne contient pas, et pour quelles
 * maladies il est déconseillé ou à prendre avec modération. Ce sont des repères généraux : ils ne
 * remplacent pas l'avis d'un médecin ou d'un diététicien, et la cuisine reste responsable de
 * l'exactitude de la composition qu'elle publie.
 */

/** Allergènes à déclarer : clé => [libellé « contient », libellé « sans »]. */
const FOOD_ALLERGENS = [
    'gluten' => ['Gluten (blé, semoule, farine)', 'Sans gluten'],
    'milk' => ['Lait et produits laitiers (beurre, smen, fromage)', 'Sans produit laitier'],
    'eggs' => ['Œufs', 'Sans œufs'],
    'nuts' => ['Fruits à coque (amandes, noix)', 'Sans fruits à coque'],
    'peanuts' => ['Arachides (cacahuètes)', 'Sans arachides'],
    'sesame' => ['Sésame', 'Sans sésame'],
    'fish' => ['Poisson', 'Sans poisson'],
    'crustaceans' => ['Crustacés (crevettes)', 'Sans crustacés'],
    'molluscs' => ['Mollusques (calamars)', 'Sans mollusques'],
    'celery' => ['Céleri', 'Sans céleri'],
    'mustard' => ['Moutarde', 'Sans moutarde'],
    'soy' => ['Soja', 'Sans soja'],
    'sulphites' => ['Sulfites (fruits secs)', 'Sans sulfites'],
    'lupin' => ['Lupin', 'Sans lupin'],
];

/** Repères nutritionnels : clé => [libellé, raison affichée dans les conseils]. */
const FOOD_HEALTH_FLAGS = [
    'sugar' => ['Riche en sucre', 'riche en sucre (sucre, miel, fruits secs)'],
    'starch' => ['Riche en féculents', 'riche en féculents (semoule, farine, pain)'],
    'salt' => ['Riche en sel', 'riche en sel (olives, citron confit, viande séchée, bouillon)'],
    'fat' => ['Riche en graisses', 'riche en graisses (friture, beurre, smen)'],
    'spicy' => ['Relevé', 'relevé ou pimenté'],
    'fava' => ['Contient des fèves', 'contient des fèves'],
    'red_meat' => ['Viande rouge', 'à base de viande rouge'],
    'seafood' => ['Poissons ou fruits de mer', 'à base de poissons ou de fruits de mer'],
    'caffeine' => ['Contient de la théine', 'contient de la théine (thé)'],
];

/**
 * Maladies et régimes : clé => [libellé, repères à éviter, repères à limiter].
 * Les repères sont des clés de FOOD_HEALTH_FLAGS ou « allergen:<clé> ».
 */
const FOOD_CONDITIONS = [
    'diabetes' => ['Diabète', ['sugar'], ['starch']],
    'hypertension' => ['Hypertension', ['salt'], ['fat']],
    'kidney' => ['Maladie des reins', ['salt'], ['red_meat', 'seafood']],
    'heart' => ['Cholestérol, maladie du cœur', [], ['fat', 'red_meat', 'salt']],
    'celiac' => ['Maladie cœliaque (sans gluten)', ['allergen:gluten'], []],
    'lactose' => ['Intolérance au lactose', ['allergen:milk'], []],
    'favism' => ['Favisme (déficit en G6PD)', ['fava'], []],
    'gout' => ['Goutte, acide urique', [], ['red_meat', 'seafood']],
    'stomach' => ['Reflux, ulcère, estomac fragile', [], ['spicy', 'fat', 'caffeine']],
];

/** Allergies proposées au client (les plus fréquentes). */
const FOOD_ALLERGY_CHOICES = ['gluten', 'milk', 'eggs', 'nuts', 'peanuts', 'sesame', 'fish', 'crustaceans', 'molluscs'];

/** Liste d'un champ SET de MariaDB (« gluten,milk ») en tableau de clés connues. */
function food_set_values(?string $value, array $allowed): array
{
    $keys = array_filter(array_map('trim', explode(',', (string)$value)), static fn(string $k): bool => isset($allowed[$k]));
    return array_values(array_unique($keys));
}

/** Repères nutritionnels d'un plat (le niveau d'épices compte aussi). */
function food_dish_flags(array $dish): array
{
    $flags = food_set_values($dish['health_flags'] ?? null, FOOD_HEALTH_FLAGS);
    if ((int)($dish['spice_level'] ?? 0) >= 2 && !in_array('spicy', $flags, true)) $flags[] = 'spicy';
    return $flags;
}

/**
 * Conseils pour un plat : [clé de la maladie => ['level' => 'avoid'|'limit', 'label' => …, 'reasons' => [...]]].
 * Les allergies du client sont des clés « allergy:<allergène> ».
 */
function food_health_advice(array $dish): array
{
    $allergens = food_set_values($dish['allergens'] ?? null, FOOD_ALLERGENS);
    $flags = food_dish_flags($dish);
    $has = static function (string $marker) use ($allergens, $flags): ?string {
        if (str_starts_with($marker, 'allergen:')) {
            $key = substr($marker, 9);
            return in_array($key, $allergens, true) ? 'contient ' . mb_strtolower(FOOD_ALLERGENS[$key][0]) : null;
        }
        return in_array($marker, $flags, true) ? FOOD_HEALTH_FLAGS[$marker][1] : null;
    };
    $advice = [];
    foreach (FOOD_CONDITIONS as $key => [$label, $avoid, $limit]) {
        $reasons = array_values(array_filter(array_map($has, $avoid)));
        if ($reasons !== []) { $advice[$key] = ['level' => 'avoid', 'label' => $label, 'reasons' => $reasons]; continue; }
        $reasons = array_values(array_filter(array_map($has, $limit)));
        if ($reasons !== []) $advice[$key] = ['level' => 'limit', 'label' => $label, 'reasons' => $reasons];
    }
    foreach ($allergens as $allergen) {
        $advice['allergy:' . $allergen] = ['level' => 'avoid', 'label' => 'Allergie : ' . mb_strtolower(FOOD_ALLERGENS[$allergen][0]),
            'reasons' => ['contient ' . mb_strtolower(FOOD_ALLERGENS[$allergen][0])]];
    }
    return $advice;
}

/** « Ne contient pas » : allergènes courants absents, si la cuisine a renseigné la composition. */
function food_free_from(array $dish): array
{
    if (trim((string)($dish['ingredients'] ?? '')) === '') return [];
    $allergens = food_set_values($dish['allergens'] ?? null, FOOD_ALLERGENS);
    $free = [];
    foreach (['gluten', 'milk', 'eggs', 'nuts', 'sesame', 'fish', 'crustaceans'] as $key) {
        if (!in_array($key, $allergens, true)) $free[] = FOOD_ALLERGENS[$key][1];
    }
    if ((int)($dish['is_vegetarian'] ?? 0) === 1) $free[] = 'Sans viande (végétarien)';
    return $free;
}

/** Lit la composition saisie par la cuisine. @return array{ingredients:?string,allergens:?string,health_flags:?string} */
function food_read_composition(array $input, array &$errors): array
{
    $ingredients = module_text($input, 'ingredients', 'Ingrédients', 600, false, $errors);
    $pick = static function (string $field, array $allowed) use ($input): ?string {
        $keys = array_values(array_intersect(array_keys($allowed), array_filter((array)($input[$field] ?? []), 'is_string')));
        return $keys === [] ? null : implode(',', $keys);
    };
    return ['ingredients' => $ingredients === '' ? null : $ingredients, 'allergens' => $pick('allergens', FOOD_ALLERGENS),
        'health_flags' => $pick('health_flags', FOOD_HEALTH_FLAGS)];
}

/** Champs de composition du formulaire de la cuisine. */
function food_composition_fields_html(array $dish, string $prefix): string
{
    $allergens = food_set_values($dish['allergens'] ?? null, FOOD_ALLERGENS);
    $flags = food_set_values($dish['health_flags'] ?? null, FOOD_HEALTH_FLAGS);
    $html = '<label for="' . module_h($prefix) . 'ingredients">Ingrédients <span class="module-optional">(dans l’ordre, du plus présent au moins présent)</span></label>'
        . '<textarea id="' . module_h($prefix) . 'ingredients" name="ingredients" rows="3" maxlength="600" placeholder="Poulet, citron confit, olives, oignons, safran, gingembre…">'
        . module_h((string)($dish['ingredients'] ?? '')) . '</textarea>';
    $html .= '<fieldset class="module-fieldset"><legend>Allergènes présents</legend><div class="food-checks">';
    foreach (FOOD_ALLERGENS as $key => [$label]) {
        $html .= '<label class="module-check"><input type="checkbox" name="allergens[]" value="' . $key . '"' . (in_array($key, $allergens, true) ? ' checked' : '') . '> ' . module_h($label) . '</label>';
    }
    $html .= '</div></fieldset><fieldset class="module-fieldset"><legend>Repères santé</legend><div class="food-checks">';
    foreach (FOOD_HEALTH_FLAGS as $key => [$label]) {
        $html .= '<label class="module-check"><input type="checkbox" name="health_flags[]" value="' . $key . '"' . (in_array($key, $flags, true) ? ' checked' : '') . '> ' . module_h($label) . '</label>';
    }
    return $html . '</div><p class="module-hint">Ces repères servent à prévenir les clients malades ou allergiques : soyez précis.</p></fieldset>';
}

/** Bloc « Composition et conseils » montré au client sous chaque plat. */
function food_composition_html(array $dish): string
{
    $ingredients = trim((string)($dish['ingredients'] ?? ''));
    $advice = food_health_advice($dish);
    $avoid = array_keys(array_filter($advice, static fn(array $a): bool => $a['level'] === 'avoid'));
    $limit = array_keys(array_filter($advice, static fn(array $a): bool => $a['level'] === 'limit'));
    $attrs = ' data-avoid="' . module_h(implode(' ', $avoid)) . '" data-limit="' . module_h(implode(' ', $limit)) . '"';
    if ($ingredients === '') {
        return '<div class="food-health"' . $attrs . '><p class="module-hint">Composition non renseignée par la cuisine : demandez-la avant de commander en cas d’allergie ou de maladie.</p></div>';
    }
    $allergens = food_set_values($dish['allergens'] ?? null, FOOD_ALLERGENS);
    $html = '<div class="food-health"' . $attrs . '><p class="food-health-alert" data-health-alert hidden></p>'
        . '<details><summary>Composition et conseils santé</summary>'
        . '<p><strong>Ingrédients :</strong> ' . module_h($ingredients) . '</p>';
    $html .= '<p><strong>Contient :</strong> ' . ($allergens === [] ? 'aucun des 14 allergènes à déclarer'
        : module_h(implode(', ', array_map(static fn(string $k): string => FOOD_ALLERGENS[$k][0], $allergens)))) . '</p>';
    $free = food_free_from($dish);
    if ($free !== []) $html .= '<p><strong>Ne contient pas :</strong> ' . module_h(implode(' · ', $free)) . '</p>';
    $conditions = array_filter($advice, static fn(string $k): bool => !str_starts_with($k, 'allergy:'), ARRAY_FILTER_USE_KEY);
    if ($conditions === []) {
        $html .= '<p class="food-ok">Aucune mise en garde particulière pour les maladies listées.</p>';
    } else {
        $html .= '<ul class="food-advice">';
        foreach ($conditions as $a) {
            $html .= '<li class="is-' . $a['level'] . '"><strong>' . ($a['level'] === 'avoid' ? 'Déconseillé' : 'Avec modération') . ' — '
                . module_h($a['label']) . '</strong> : ' . module_h(implode(', ', array_map('t', $a['reasons']))) . '.</li>';
        }
        $html .= '</ul>';
    }
    return $html . '<p class="module-hint">Repères généraux, qui ne remplacent pas l’avis de votre médecin.</p></details></div>';
}

/** Panneau « Mon profil santé » du client (reste dans son navigateur, n'est jamais envoyé). */
function food_health_profile_html(): string
{
    $html = '<section class="module-card food-profile" data-health-profile><h2>' . module_icon('heart') . 'Ma santé</h2>'
        . '<p class="module-meta">Cochez ce qui vous concerne : les plats déconseillés pour vous sont signalés sur la carte. '
        . 'Ces choix restent sur votre appareil et ne sont pas envoyés à la cuisine.</p><div class="food-checks">';
    foreach (FOOD_CONDITIONS as $key => [$label]) {
        $html .= '<label class="module-check"><input type="checkbox" value="' . $key . '" data-health-choice data-label="' . module_h($label) . '"> ' . module_h($label) . '</label>';
    }
    $html .= '</div><p class="module-meta food-profile-sub">Allergies</p><div class="food-checks">';
    foreach (FOOD_ALLERGY_CHOICES as $key) {
        $label = FOOD_ALLERGENS[$key][0];
        $html .= '<label class="module-check"><input type="checkbox" value="allergy:' . $key . '" data-health-choice data-label="' . module_h('allergie : ' . mb_strtolower($label)) . '"> ' . module_h($label) . '</label>';
    }
    return $html . '</div><label class="module-check"><input type="checkbox" data-health-hide> Masquer les plats déconseillés</label></section>';
}
