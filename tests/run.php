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
require $root . '/backend/document_check.php';
require $root . '/backend/business_details.php';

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

// ---------------------------------------------------------------------------
// Documents légaux : mots-clés marocains et numéros
// ---------------------------------------------------------------------------
test('documents légaux', static function (): void {
    $me = ['ice_identifier' => '001234567000089', 'registration_number' => 'RC 45872', 'legal_name' => 'Atlas Location SARL'];
    $day = new DateTimeImmutable('2026-12-22');
    $ok = static fn(string $type, string $text): bool => document_check_analyze($type, $text, $me, $day)['accepted'];
    $card = "ROYAUME DU MAROC\nCARTE NATIONALE D'IDENTITE\nPrénom YASSINE Né le 04.05.1990\nValable jusqu'au 12.03.2031 N° AB123456";
    $rc = "Royaume du Maroc\nTribunal de Commerce de Fès\nRegistre de Commerce modèle J\nRaison sociale Atlas Location SARL\nNuméro d'immatriculation : 45 872";
    $tax = "ROYAUME DU MAROC Direction Générale des Impôts\nAttestation d'inscription à la taxe professionnelle\nICE : 001234567000089";
    check('CIN acceptée', true, $ok('identity_card', $card));
    check('CIN expirée refusée', false, $ok('identity_card', str_replace('2031', '2020', $card)));
    check('RC accepté', true, $ok('commercial_registration', $rc));
    check('RC mal lu mais accepté', true, $ok('commercial_registration', str_replace(['Registre de Commerce', 'Tribunal de Commerce'], ['Reg1stre de Commerce', 'Tribunal de Cornmerce'], $rc)));
    check('RC d’une autre entreprise refusé', false, $ok('commercial_registration', str_replace('45 872', '99 113', $rc)));
    check('Fiscal accepté', true, $ok('tax_certificate', $tax));
    check('ICE avec espaces accepté', true, $ok('tax_certificate', str_replace('001234567000089', '001 234 567 000 089', $tax)));
    check('ICE différent refusé', false, $ok('tax_certificate', str_replace('001234567000089', '009998887000011', $tax)));
    check('Fiscal sans aucun numéro refusé', false, $ok('tax_certificate', str_replace('001234567000089', '', $tax)));
    check('Fiscal en arabe accepté', true, $ok('tax_certificate', 'المملكة المغربية المديرية العامة للضرائب شهادة التسجيل في الرسم المهني 001234567000089'));
    check('CIN dans la case RC refusée', true, str_contains(document_check_analyze('commercial_registration', $card, $me, $day)['reason'], 'ressemble plutôt'));
    check('Papier étranger refusé', false, $ok('commercial_registration', "République française Extrait Kbis Greffe du Tribunal de Commerce de Lyon registre du commerce 45872"));
    check('Photo sans texte refusée', false, $ok('identity_card', "~ | . ii"));
    check('Texte quelconque refusé', false, $ok('identity_card', 'Bonjour voici une photo de moi en vacances à la plage avec mes amis cet été'));
});

test('informations de l’entreprise', static function (): void {
    $cities = array_merge(...array_values(MOROCCO_REGIONS));
    check('12 régions', 12, count(MOROCCO_REGIONS));
    check('villes sans doublon', count($cities), count(array_unique($cities)));
    $v = ['display_name' => 'Atlas', 'legal_name' => 'Atlas SARL', 'description' => 'Location de voitures à Fès et environs.', 'city' => 'Fès', 'address_line_1' => '12 rue Atlas', 'contact_email' => 'a@b.ma', 'contact_phone' => '06 12 34 56 78'];
    check('fiche complète', [], business_details_errors($v));
    foreach (array_keys($v) as $key) check("{$key} vide refusé", [$key], array_keys(business_details_errors([$key => ''] + $v)));
    check('ville inventée refusée', ['city'], array_keys(business_details_errors(['city' => 'T'] + $v)));
    foreach (['A', 'AB', 'aaaa', '1234', 'A 12', '...', '  x  '] as $bad) check("nom « {$bad} » refusé", ['display_name', 'legal_name'], array_keys(business_details_errors(['display_name' => $bad, 'legal_name' => $bad] + $v)));
    foreach (['Dar Mima', 'Bab', 'دار ميمة', '3M Auto'] as $good) check("nom « {$good} » accepté", null, business_name_error($good));
    foreach (['+212 6 12 34 56 78' => true, '00212612345678' => true, '0522-33-44-55' => true, '+33612345678' => false, '0612' => false] as $phone => $valid) check("téléphone {$phone}", $valid, morocco_phone_is_valid((string)$phone));
});

test('photos et couleurs de la boutique', static function (): void {
    require_once dirname(__DIR__) . '/backend/business_media.php';
    $refused = static function (string $data): bool { try { business_media_clean_image($data); return false; } catch (BusinessMediaException) { return true; } };
    check('programme refusé', true, $refused('<?php echo 1;'));
    check('faux GIF refusé', true, $refused("GIF89a\x01\x00\x01\x00<?php echo 1;"));
    check('vraie photo acceptée', 'jpg', business_media_clean_image((string)file_get_contents(dirname(__DIR__) . '/assets/images/creative.jpg'))[1]);
    foreach (['#ffff00', '#ffffff', '#1f3a5f', '#e0a458'] as $color) check("texte lisible avec {$color}", true, business_color_contrast(business_color_readable($color, '#ffffff'), '#ffffff') >= 4.5);
    check('couleur piégée ignorée', '', business_shop_css(['primary' => '#fff;}body{', 'background' => '#ffffff', 'text' => '#000000']));
});

test('assistant gratuit', static function (): void {
    require_once dirname(__DIR__) . '/backend/assistant_ai.php';
    check('budget', 1300.0, assistant_budget('moins de 1 300 dh'));
    check('budget max', 200.0, assistant_budget('200 mad max'));
    check('pas de budget', null, assistant_budget('pour 6 personnes'));
    check('allergie comprise', 'allergy:gluten', assistant_health_topic('plats sans gluten'));
    check('allergène oublié par la cuisine', true, assistant_mentions('allergy:gluten', 'Harira : farine de blé, tomates'));
    check('mot sans rapport avec la santé', null, assistant_health_topic('voiture'));
    check('faute de frappe', ['couscous'], assistant_correct(['couscouss'], ['couscous' => 0]));
});

test('assistant : questions libres', static function (): void {
    require_once dirname(__DIR__) . '/backend/i18n.php';
    require_once dirname(__DIR__) . '/backend/assistant_ai.php';
    $offer = static fn(string $name, float $price): array => ['name' => $name, 'price' => $price, 'unit' => ''];
    $catalog = [
        ['type_key' => 'moroccan_kitchen', 'type_name' => 'Cuisine marocaine', 'display_name' => 'Dar Fès', 'city' => 'Fès', 'url' => 'site.php?business=1', 'offers' => [$offer('Couscous', 100)]],
        ['type_key' => 'moroccan_kitchen', 'type_name' => 'Cuisine marocaine', 'display_name' => 'Dar Rabat', 'city' => 'Rabat', 'url' => 'site.php?business=2', 'offers' => [$offer('Couscous <b>', 90)]],
        ['type_key' => 'car_rental', 'type_name' => 'Location de voitures', 'display_name' => 'Casa Cars', 'city' => 'Casablanca', 'url' => 'site.php?business=3', 'offers' => [$offer('Mercedes Coupé', 900)]],
    ];
    $links = static fn(string $q): array => array_column(assistant_local_answer($catalog, $q)['links'] ?? [], 0);
    check('plat et ville', ['Dar Fès'], $links('Où manger un couscous à Fès ?'));
    check('plat sans ville', ['Dar Rabat', 'Dar Fès'], $links('un couscous'));
    check('ville seule', ['Casa Cars'], $links('Casablanca'));
    foreach (['Qui a gagné la coupe du monde ?', 'Qui est le président ?', 'écris un programme python', '???'] as $q) check("hors sujet : {$q}", [], $links($q));
    check('catalogue sans balise', false, str_contains(assistant_catalog_text($catalog), '<'));
    $reply = static fn(string $stop, array $data): array => ['stop_reason' => $stop, 'content' => [['type' => 'text', 'text' => (string)json_encode($data)]]];
    check('liens inventés ignorés', [['Casa Cars', 'site.php?business=3']], assistant_ai_parse($reply('end_turn', ['answer' => 'Oui', 'businesses' => ['E2', 'E99', 'javascript:x']]), $catalog)['links']);
    foreach (['refusal', 'max_tokens', 'schema_enforcement_failed'] as $stop) check("réponse {$stop} ignorée", null, assistant_ai_parse($reply($stop, ['answer' => 'x', 'businesses' => []]), $catalog));
});

test('photos : une nouvelle entreprise montre seulement les siennes', static function (): void {
    $root = dirname(__DIR__);
    require_once $root . '/backend/business_media.php';
    foreach (['38-moroccan-food/dish_photos.php', '40-item-rental/item_photos.php', '41-experiences/exp_photos.php', '42-appointments/place_photos.php'] as $file) require_once $root . '/modules/' . $file;
    $mine = '01be53dc-6e80-4f3f-9d65-1a80c0b6932f';
    check('exemple : photo de la bibliothèque', true, food_dish_photo('Harira', 'dddddddd-0006-4ddd-8ddd-dddddddddddd') !== null);
    check('plat', null, food_dish_photo('Harira', $mine));
    foreach (['outfit_rental', 'bike_scooter'] as $type) check("boutique {$type}", null, rental_shop_photo($type, $mine));
    foreach (['cooking_class', 'desert_tours'] as $type) check("activité {$type}", [null, null], [exp_place_photo($type, $mine), exp_activity_photo($type, ['title' => 'Désert et tajine'], $mine)]);
    foreach (['hammam_spa', 'photo_studio', 'driver_service'] as $type) check("lieu {$type}", [null, null], [appt_place_photo($type, $mine), appt_service_photo($type, ['name' => 'Hammam, photo et transfert aéroport'], $mine)]);
});

test('rappel de la veille', static function (): void {
    require_once dirname(__DIR__) . '/modules/20-notifications/day_before.php';
    $now = new DateTimeImmutable('2026-12-22 17:00:00', new DateTimeZone('UTC'));
    $tz = 'Africa/Casablanca';
    check('commande de demain', '2026-12-23', day_before_match('2026-12-23 12:00:00', false, $tz, $now)['day'] ?? null);
    check('commande d’aujourd’hui', null, day_before_match('2026-12-22 19:00:00', false, $tz, $now));
    check('commande dans deux jours', null, day_before_match('2026-12-24 12:00:00', false, $tz, $now));
    check('minuit : heure locale de l’entreprise', '2026-12-23', day_before_match('2026-12-22 23:30:00', false, 'Europe/Paris', $now)['day'] ?? null);
    check('location au jour', '23/12/2026', day_before_match('2026-12-23', true, $tz, $now)['label'] ?? null);
    check('pas la nuit', null, day_before_match('2026-12-23 12:00:00', false, $tz, $now->setTime(3, 0)));
    check('message', 'N’oubliez pas : votre commande chez Dar Douae est demain, le 23/12/2026 à 13:00.', day_before_message('food', '', 'Dar Douae', '23/12/2026 à 13:00')['body']);
});

/* Résultat -------------------------------------------------------------- */
foreach ($failed as $failure) echo "✗ {$failure}\n";
echo ($failed === [] ? '✓ ' : '') . "{$passed} vérification(s) réussie(s), " . count($failed) . " échec(s).\n";
exit($failed === [] ? 0 : 1);
