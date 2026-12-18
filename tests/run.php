<?php
declare(strict_types=1);

/**
 * Tests automatiques de SYNKRA (sans dépendance : php tests/run.php).
 *
 * Ils vérifient les règles délicates des services, sans serveur web ni MariaDB :
 * calcul des montants, fuseaux horaires, créneaux de rendez-vous, stock des locations.
 * Les requêtes SQL simples tournent sur une base SQLite en mémoire.
 * Code de sortie 0 si tout passe, 1 sinon (utilisé par GitHub Actions).
 */

error_reporting(E_ALL);
set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $level, $file, $line);
});

$root = dirname(__DIR__);
require $root . '/modules/_core/helpers.php';
require $root . '/modules/40-item-rental/item_rental.php';
require $root . '/modules/41-experiences/experiences.php';
require $root . '/modules/42-appointments/appointments.php';
require $root . '/modules/37-car-rental/car_rental.php';
require $root . '/modules/38-moroccan-food/moroccan_food.php';

$passed = 0;
$failed = [];
function check(string $name, mixed $expected, mixed $actual): void
{
    global $passed, $failed;
    if ($expected === $actual) { $passed++; return; }
    $failed[] = $name . "\n    attendu : " . var_export($expected, true) . "\n    obtenu  : " . var_export($actual, true);
}
function test(string $name, callable $body): void
{
    global $failed;
    try { $body(); } catch (Throwable $e) { $failed[] = $name . ' — exception : ' . $e->getMessage(); }
}
function memory_db(string $sql): PDO
{
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec($sql);
    return $db;
}

/* Montants ------------------------------------------------------------- */
test('montants', static function (): void {
    check('cents', 1234, module_cents('12.34'));
    check('cents arrondi', 1000, module_cents('9.999'));
    check('retour en texte', '18.30', module_from_cents(1830));
    check('format MAD insécable', "1\u{00A0}830,00\u{00A0}MAD", module_format_money('1830', 'MAD'));
    check('pas de flottant : 0,1 + 0,2', '0.30', module_from_cents(module_cents('0.1') + module_cents('0.2')));
});

/* Fuseaux horaires ------------------------------------------------------ */
test('fuseaux', static function (): void {
    check('Paris en été → UTC', '2026-07-01 08:00:00', module_local_to_utc('2026-07-01 10:00:00', 'Europe/Paris'));
    check('Paris en hiver → UTC', '2026-01-15 09:00:00', module_local_to_utc('2026-01-15 10:00:00', 'Europe/Paris'));
    check('UTC → champ local', '2026-07-01T10:00', module_utc_to_local_input('2026-07-01 08:00:00', 'Europe/Paris'));
    check('fuseau inconnu → UTC', '2026-01-15 10:00:00', module_local_to_utc('2026-01-15 10:00:00', 'Pas/Un_Fuseau'));
});

/* Expériences : durées --------------------------------------------------- */
test('durées', static function (): void {
    check('45 min', '45 min', exp_duration(45));
    check('2 h 30', '2 h 30', exp_duration(150));
    check('3 h', '3 h', exp_duration(180));
    check('1 jour', '1 jour', exp_duration(1440));
    check('2 jours', '2 jours', exp_duration(2880));
});

/* Locations : stock jour par jour --------------------------------------- */
test('stock des locations', static function (): void {
    $db = memory_db("CREATE TABLE rental_item_bookings (item_id INT, status TEXT, start_date TEXT, end_date TEXT, quantity INT);
        INSERT INTO rental_item_bookings VALUES (1, 'confirmed', '2026-12-20', '2026-12-22', 1);
        INSERT INTO rental_item_bookings VALUES (1, 'pending',   '2026-12-22', '2026-12-23', 2);
        INSERT INTO rental_item_bookings VALUES (1, 'cancelled', '2026-12-20', '2026-12-23', 5);
        INSERT INTO rental_item_bookings VALUES (2, 'confirmed', '2026-12-20', '2026-12-23', 9);");
    check('pic le 22 (1 + 2)', 3, rental_max_reserved($db, 1, '2026-12-20', '2026-12-23'));
    check('avant le chevauchement', 1, rental_max_reserved($db, 1, '2026-12-20', '2026-12-21'));
    check('après', 0, rental_max_reserved($db, 1, '2026-12-24', '2026-12-26'));
    check('annulée ignorée, autre article ignoré', 2, rental_max_reserved($db, 1, '2026-12-23', '2026-12-23'));
});

test('période de location', static function (): void {
    $errors = [];
    $start = (new DateTimeImmutable('today', new DateTimeZone('UTC')))->modify('+3 days')->format('Y-m-d');
    $end = (new DateTimeImmutable($start))->modify('+2 days')->format('Y-m-d');
    [$s, $e, $days] = rental_read_period(['start_date' => $start, 'end_date' => $end], 'UTC', $errors);
    check('3 jours inclus', 3, $days);
    check('aucune erreur', [], $errors);
    $errors = [];
    rental_read_period(['start_date' => $end, 'end_date' => $start], 'UTC', $errors);
    check('retour avant retrait refusé', 1, count($errors));
});

/* Rendez-vous : créneaux et capacité ------------------------------------ */
test('créneaux de rendez-vous', static function (): void {
    $db = memory_db('CREATE TABLE appointments (business_id INT, status TEXT, starts_at TEXT, ends_at TEXT);');
    $day = (new DateTimeImmutable('today', new DateTimeZone('UTC')))->modify('+2 days');
    $date = $day->format('Y-m-d');
    $settings = ['business_id' => 1, 'capacity' => 1, 'slot_step_minutes' => 60, 'opens_at' => '10:00:00', 'closes_at' => '13:00:00',
        'closed_days' => '', 'min_notice_hours' => 0, 'booking_days_ahead' => 30];
    $service = ['duration_minutes' => 90];
    $times = static fn(array $slots, bool $onlyFree = false): array => array_values(array_map(static fn($s) => $s['time'],
        array_filter($slots, static fn($s) => !$onlyFree || $s['free'])));

    check('10 h et 11 h (12 h finirait après 13 h)', ['10:00', '11:00'], $times(appt_slots($db, $settings, 'UTC', $service, $date)));
    $db->exec("INSERT INTO appointments VALUES (1, 'pending', '{$date} 10:00:00', '{$date} 11:30:00')");
    check('une cabine : les deux créneaux chevauchent', [], $times(appt_slots($db, $settings, 'UTC', $service, $date), true));
    check('deux cabines : de nouveau libres', ['10:00', '11:00'], $times(appt_slots($db, ['capacity' => 2] + $settings, 'UTC', $service, $date), true));
    $db->exec("UPDATE appointments SET status = 'cancelled'");
    check('rendez-vous annulé : créneaux libres', ['10:00', '11:00'], $times(appt_slots($db, $settings, 'UTC', $service, $date), true));
    check('jour fermé', [], appt_slots($db, ['closed_days' => $day->format('w')] + $settings, 'UTC', $service, $date));
    check('date passée', [], appt_slots($db, $settings, 'UTC', $service, '2020-01-01'));
    check('date invalide', [], appt_slots($db, $settings, 'UTC', $service, '2026-02-31'));
    check('trop loin', [], appt_slots($db, ['booking_days_ahead' => 1] + $settings, 'UTC', $service, $date));
    check('jours fermés lus', [0, 5], appt_closed_days(['closed_days' => '0,5']));
});

/* Voitures : vrai modèle, vraie teinte ------------------------------------ */
test('voitures et teintes', static function (): void {
    check('teinte du modèle acceptée', ['Bleu Iron', '#2b4a6a'], car_resolve_color('dacia-duster', 'Bleu Iron'));
    $refused = false;
    try { car_resolve_color('dacia-logan', 'Deep Blue Metallic'); } catch (ModuleException) { $refused = true; }
    check('teinte d’un autre modèle refusée', true, $refused);
    check('autre modèle : famille de couleur', ['Gris', '#6b6f73'], car_resolve_color(null, 'Gris'));
    check('carrosserie du catalogue', 'fastback', car_catalog_model('tesla-model-3')['body_style']);
    check('carrosserie déduite de la catégorie', 'offroad', car_body_style(['category' => '4x4']));
    foreach (CAR_CATALOG as $key => $entry) {
        check("{$key} : carrosserie connue", true, isset(CAR_BODY_STYLES[$entry[2]]));
        check("{$key} : catégorie connue", true, isset(CAR_CATEGORIES[$entry[3]]));
        foreach ($entry[7] as $color) {
            [$name, $hex, $family] = $color;
            check("{$key} / {$name} : couleur valide", 1, preg_match('/\A#[0-9a-f]{6}\z/D', $hex));
            check("{$key} / {$name} : famille connue", true, isset(CAR_COLOR_FAMILIES[$family]));
            if (isset($color[3])) check("{$key} / {$name} : toit valide", 1, preg_match('/\A#[0-9a-f]{6}\z/D', $color[3]));
        }
    }
    check('toit bicolore', '#16171a', car_catalog_color('toyota-yaris-cross', 'Bronze, toit Noir')['roof']);
    check('nom de fichier d’une teinte', 'firenze-red-toit-fuji-white', car_color_slug('Firenze Red, toit Fuji White'));
    check('photo de la bonne teinte', 'assets/cars/photos/dacia-duster--gris-schiste.webp',
        car_photo_file(['catalog_key' => 'dacia-duster', 'color_name' => 'Gris Schiste']));
    check('pas de photo d’une autre teinte', null, car_photo_file(['catalog_key' => 'dacia-duster', 'color_name' => 'Bleu Iron']));
    $plain = ['catalog_key' => 'dacia-duster', 'color_name' => 'Bleu Iron', 'brand' => 'Dacia', 'model' => 'Duster'];
    check('rien de dessiné : sans photos réelles, pas de vue 360°', '', car_viewer_html($plain, true));
    check('dossier des médias d’une voiture', 'dacia-duster--bleu-iron', car_media_name($plain));
    check('voiture hors catalogue : pas de médias', null, car_media_name(['catalog_key' => null, 'color_name' => 'Gris']));
    // Chaque photo déposée correspond à un modèle et à une teinte du catalogue
    foreach (glob(dirname(__DIR__) . '/assets/cars/photos/*.*') ?: [] as $photo) {
        if (!preg_match('/\A(.+)--(.+)\.(webp|jpe?g|png)\z/D', basename($photo), $m)) continue;
        $slugs = isset(CAR_CATALOG[$m[1]]) ? array_map(static fn(array $c): string => car_color_slug($c[0]), CAR_CATALOG[$m[1]][7]) : [];
        check('photo ' . basename($photo) . ' : modèle et teinte du catalogue', true, in_array($m[2], $slugs, true));
    }
    // Chaque marque du catalogue a sa présentation pour le client
    foreach (array_keys(car_catalog_by_brand()) as $brand) check("présentation de la marque {$brand}", true, isset(CAR_BRAND_INFO[$brand]) && CAR_BRAND_INFO[$brand] !== '');
});

/* Plats : allergènes et conseils de santé --------------------------------- */
test('conseils santé', static function (): void {
    $bissara = ['ingredients' => 'Fèves sèches, ail, huile d’olive', 'allergens' => null, 'health_flags' => 'fava', 'spice_level' => 1, 'is_vegetarian' => 1];
    $advice = food_health_advice($bissara);
    check('bissara : déconseillée en cas de favisme', 'avoid', $advice['favism']['level'] ?? null);
    check('bissara : rien pour le diabète', false, isset($advice['diabetes']));
    check('bissara : sans gluten', true, in_array('Sans gluten', food_free_from($bissara), true));
    $pastilla = ['ingredients' => 'Warqa, poulet, amandes, sucre glace', 'allergens' => 'gluten,eggs,nuts,milk', 'health_flags' => 'sugar,fat,starch', 'spice_level' => 0];
    $advice = food_health_advice($pastilla);
    check('pastilla : déconseillée aux diabétiques', 'avoid', $advice['diabetes']['level'] ?? null);
    check('pastilla : déconseillée aux cœliaques', 'avoid', $advice['celiac']['level'] ?? null);
    check('pastilla : allergie aux fruits à coque', 'avoid', $advice['allergy:nuts']['level'] ?? null);
    check('pastilla : estomac fragile, avec modération', 'limit', $advice['stomach']['level'] ?? null);
    $kefta = ['allergens' => 'eggs', 'health_flags' => 'red_meat', 'spice_level' => 2];
    check('plat très relevé compté comme pimenté', true, in_array('spicy', food_dish_flags($kefta), true));
    check('valeur inconnue ignorée', ['gluten'], food_set_values('gluten,poison', FOOD_ALLERGENS));
    $errors = [];
    $c = food_read_composition(['ingredients' => 'Poulet', 'allergens' => ['milk', 'x'], 'health_flags' => ['salt']], $errors);
    check('composition lue', ['ingredients' => 'Poulet', 'allergens' => 'milk', 'health_flags' => 'salt'], $c);
});

/* Résultat -------------------------------------------------------------- */
foreach ($failed as $failure) echo "✗ {$failure}\n";
echo ($failed === [] ? '✓ ' : '') . "{$passed} vérification(s) réussie(s), " . count($failed) . " échec(s).\n";
exit($failed === [] ? 0 : 1);
