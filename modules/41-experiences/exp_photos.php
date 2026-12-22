<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/business_media.php';

/**
 * Vraies photos des cours de cuisine et des excursions.
 * Photos dans assets/experiences/photos/<slug>.webp, gardées entières avec leur fond.
 *
 * Pour chaque type d'activité :
 *   place      → photo de la carte de l'organisateur ;
 *   activities → [slug, motif], … : la photo d'une activité est choisie d'après son titre, puis
 *                sa description (texte sans accents, en minuscules). L'ordre compte ; « /./ » sert
 *                de photo par défaut ;
 *   galleries  → titre => [[slug, nom, phrase], …], montrées sous les activités.
 */

const EXP_PHOTOS = [
    'cooking_class' => [
        'place' => 'cuisine-atelier',
        'activities' => [
            ['cuisine-tajines', '/tajine/'],
            ['cuisine-preparation', '/couscous|pastilla|legume|marche|souk/'],
            ['cuisine-atelier', '/./'],
        ],
        'galleries' => [
            'L’atelier' => [
                ['cuisine-atelier', 'Tous autour de la table', 'Petit groupe, chacun à son poste, la cheffe passe de l’un à l’autre.'],
                ['cuisine-preparation', 'On coupe, on mélange, on goûte', 'Légumes, épices et herbes fraîches : vous préparez tout vous-même.'],
                ['cuisine-tajines', 'Chacun son tajine', 'Les tajines cuisent sur la table, puis on déjeune ensemble.'],
            ],
        ],
    ],
    'desert_tours' => [
        'place' => 'desert-camp-allee',
        'activities' => [
            ['desert-quads-dunes', '/quad/'],
            ['desert-diner-dunes', '/diner|romantique/'],
            ['desert-camp-feu', '/nuit|bivouac|camp/'],
            ['desert-dromadaires', '/dromadaire|chameau/'],
            ['desert-camp-allee', '/./'],
        ],
        'galleries' => [
            'Le bivouac' => [
                ['desert-camp-etoiles', 'Sous les étoiles', 'Le feu, les tentes éclairées et la voie lactée au-dessus du camp.'],
                ['desert-camp-aerien', 'Le camp au milieu des dunes', 'Des tentes blanches posées dans le sable, loin de tout.'],
                ['desert-camp-feu', 'La soirée autour du feu', 'Tapis, poufs et lanternes : on dîne et on discute dehors.'],
                ['desert-camp-salon', 'Le salon du camp', 'Un cercle de poufs autour du feu, au coucher du soleil.'],
            ],
            'Les tentes' => [
                ['desert-tente-rose', 'Tente avec lit double', 'Un vrai lit, des tapis berbères et une salle d’eau.'],
                ['desert-tente-chambre', 'Tente confort', 'Grand lit, coin salon et lavabo, au calme après la soirée.'],
                ['desert-the-dunes', 'Le thé dans les dunes', 'Un tapis, deux poufs et un plateau de thé au-dessus du camp.'],
            ],
            'Dans les dunes' => [
                ['desert-dromadaires', 'À dos de dromadaire', 'Le guide mène la caravane jusqu’au camp, au coucher du soleil.'],
                ['desert-quads-coucher', 'Les quads', 'Des quads prêts au départ, casques fournis.'],
                ['desert-quads-dunes', 'Balade en quad', 'Une heure dans les dunes avec un guide devant.'],
                ['desert-diner-dunes', 'Dîner sur les dunes', 'Une table pour deux entourée de bougies, face au soleil couchant.'],
            ],
        ],
    ],
];

/** Chemin depuis la racine d'une photo, si le fichier existe. */
/**
 * Photos propres à une entreprise (clé : public_id), à la place de celles de son type.
 * Tant qu'un fichier manque, l'activité n'a pas de photo : jamais celle d'une autre entreprise.
 */
const EXP_BUSINESS_PHOTOS = [
    'eeeeeeee-0048-4eee-8eee-eeeeeeeeeeee' => [ // Mogador Cuisine de la Mer, Essaouira
        'place' => 'es-port',
        'activities' => [
            ['es-couscous-poisson', '/couscous/'],
            ['es-amlou', '/amlou|argan/'],
            ['es-poisson-grille', '/grille|sardine|port/'],
            ['es-marche', '/marche/'],
            ['es-terrasse', '/terrasse|tajine/'],
        ],
        'galleries' => [
            'Le port de Mogador' => [
                ['es-port', 'Les barques bleues', 'Le port, la skala et les remparts de la ville.'],
                ['es-port-remparts', 'Le retour des pêcheurs', 'Les barques rentrent, les mouettes tournent au-dessus.'],
                ['es-marche', 'Le marché au poisson', 'Dorades, rougets, sardines et crevettes, pêchés le matin.'],
            ],
            'Au menu' => [
                ['es-poisson-grille', 'Le poisson grillé', 'Sur la braise, avec citron et coriandre.'],
                ['es-couscous-poisson', 'Le couscous au poisson', 'La spécialité de la ville, avec pois chiches et piment.'],
                ['es-dorade-couscous', 'La dorade farcie', 'Herbes et citron confit, sur un lit de couscous.'],
                ['es-amlou', 'L’amlou', 'Amandes grillées, huile d’argan et miel, à tartiner sur le pain.'],
                ['es-terrasse', 'Sur la terrasse', 'On mange ensemble ce qu’on a préparé, face à la médina.'],
            ],
        ],
    ],
    'eeeeeeee-0047-4eee-8eee-eeeeeeeeeeee' => [ // Dar Lalla Fassia, Fès : pâtisserie et cuisine fassie
        'place' => 'fs-gateaux',
        'activities' => [
            ['fs-pastilla', '/pastilla/'],
            ['fs-cornes-gazelle', '/gazelle/'],
            ['fs-chebakia', '/chebakia|ramadan/'],
            ['fs-souk', '/souk|medina/'],
            ['fs-plateau-the', '/plateau|the /'],
        ],
        'galleries' => [
            'La pâtisserie fassie' => [
                ['fs-gateaux', 'Les gâteaux de fête', 'Ghriba, boules de coco et gâteaux aux amandes, servis avec le thé.'],
                ['fs-plateau-the', 'Le plateau des invités', 'Un peu de chaque gâteau, et le thé à la menthe à côté.'],
                ['fs-cornes-gazelle', 'Les cornes de gazelle', 'Pâte fine et pâte d’amande à la fleur d’oranger.'],
                ['fs-chebakia', 'La chebakia', 'Pliée à la main, frite puis trempée dans le miel et le sésame.'],
                ['fs-patissier', 'Le geste juste', 'On décore chaque gâteau avec soin, à la main.'],
            ],
            'La cuisine de Fès' => [
                ['fs-pastilla', 'La pastilla', 'Feuilles croustillantes, poulet, amandes et cannelle.'],
                ['fs-souk', 'Le souk de la médina', 'Olives, citrons confits et épices pour la cuisine du jour.'],
            ],
        ],
    ],
    'eeeeeeee-0022-4eee-8eee-eeeeeeeeeeee' => [ // Dar Tanja — Cuisine du Nord, Tanger
        'place' => 'tn-cuisine',
        'activities' => [
            ['tn-tajine-poisson', '/tajine/'],
            ['tn-crevettes', '/crevette|pil pil/'],
            ['tn-chermoula', '/chermoula/'],
            ['tn-pastilla', '/pastilla/'],
            ['tn-msemen', '/msemen|pain|khobz/'],
            ['tn-the', '/the /'],
        ],
        'galleries' => [
            'La maison de la médina' => [
                ['tn-cuisine', 'La cuisine', 'Zellige bleu et jaune, et le salon juste à côté pour manger.'],
                ['tn-the', 'Le thé à la menthe', 'Menthe fraîche, thé vert et théière en métal.'],
            ],
            'Le marché au poisson' => [
                ['tn-marche', 'Au marché', 'On choisit le poisson du jour avec la cheffe.'],
                ['tn-marche-etal', 'Le poisson du jour', 'Pageots, sardines, crevettes : tout vient du port.'],
            ],
            'Au menu' => [
                ['tn-tajine-poisson', 'Le tajine de poisson', 'Poisson blanc, poivrons, tomates et citron.'],
                ['tn-chermoula', 'La chermoula', 'Le poisson mariné avant la cuisson, avec les légumes.'],
                ['tn-pastilla', 'La pastilla aux fruits de mer', 'Feuilles croustillantes, crevettes et vermicelles.'],
                ['tn-crevettes', 'Les crevettes pil-pil', 'Ail, piment et persil : la recette du port.'],
                ['tn-msemen', 'Le msemen', 'La pâte étirée à la main, pliée puis cuite à la poêle.'],
            ],
        ],
    ],
    'eeeeeeee-0010-4eee-8eee-eeeeeeeeeeee' => [ // Atelier Tajine & Épices, Marrakech : cuisine dans un riad
        'place' => 'mc-terrasse',
        'activities' => [
            ['mc-famille', '/famille|enfant/'],
            ['mc-couple', '/couple/'],
            ['mc-souk', '/souk|epice/'],
            ['mc-couscous', '/couscous/'],
            ['mc-tanjia', '/tanjia/'],
            ['mc-pain-four', '/pain|khobz|four/'],
            ['mc-tajine', '/tajine/'],
        ],
        'galleries' => [
            'La cuisine du riad' => [
                ['mc-terrasse', 'La cuisine sur la terrasse', 'Zellige vert et rose, toit de roseaux et tapis berbère.'],
                ['mc-terrasse-plan', 'Le plan de travail', 'Chacun sa place pour couper, mélanger et goûter.'],
                ['mc-terrasse-detail', 'La table dressée', 'Assiettes, verres et bougies pour le repas après le cours.'],
            ],
            'Au menu' => [
                ['mc-souk', 'Le souk aux épices', 'Cumin, paprika, ras el hanout : on choisit ensemble au souk.'],
                ['mc-tajine', 'Le tajine', 'Poulet, légumes et fruits secs, cuits lentement.'],
                ['mc-couscous', 'Le couscous', 'La semoule roulée à la main, comme le vendredi à la maison.'],
                ['mc-couscous-mains', 'Entre les mains', 'On aère la semoule entre les paumes avant la cuisson à la vapeur.'],
                ['mc-tanjia', 'La tanjia', 'La viande et ses épices, avant de cuire toute la nuit.'],
                ['mc-pain-four', 'Le four en terre', 'Le pain cuit au feu de bois, à la sortie du four.'],
                ['mc-pain', 'Le khobz', 'Des pains ronds tout chauds, à partager.'],
            ],
        ],
    ],
    'eeeeeeee-0024-4eee-8eee-eeeeeeeeeeee' => [ // Chaouen Rif Aventures, Chefchaouen
        'place' => 'chaouen-panorama',
        'activities' => [
            ['chaouen-pont', '/pont/'],
            ['chaouen-akchour', '/akchour|cascade/'],
            ['chaouen-randonnee', '/randonnee|montagne|talassemtane/'],
            ['chaouen-medina', '/./'],
        ],
        'galleries' => [
            'La médina bleue' => [
                ['chaouen-medina', 'Les ruelles bleues', 'Escaliers, pots de fleurs et murs passés à la chaux bleue.'],
                ['chaouen-escalier-souk', 'Les souks', 'Tapis, bijoux et objets du Rif le long des escaliers.'],
                ['chaouen-panorama', 'La ville vue d’en haut', 'Chefchaouen accrochée à la montagne, depuis la mosquée espagnole.'],
            ],
            'Akchour et le Pont de Dieu' => [
                ['chaouen-akchour', 'Les cascades d’Akchour', 'Une eau turquoise au fond des gorges, à une heure de marche.'],
                ['chaouen-akchour-grotte', 'La petite cascade', 'Une chute d’eau dans une grotte de roche, sur le chemin.'],
                ['chaouen-akchour-bassins', 'Les bassins', 'Des bassins naturels et des chaises au bord de l’eau.'],
                ['chaouen-akchour-dejeuner', 'Le déjeuner au bord de l’eau', 'Tajine et salade face à la cascade, avant de rentrer.'],
                ['chaouen-pont', 'Le Pont de Dieu', 'Une arche de roche haute de 25 mètres au-dessus de la rivière.'],
            ],
            'Le Talassemtane' => [
                ['chaouen-randonnee', 'Dans les gorges', 'Le sentier suit la vallée entre les falaises du Rif.'],
                ['chaouen-foret-sapins', 'La forêt de sapins', 'Les sapins du Maroc, que l’on ne trouve que dans le Rif.'],
                ['chaouen-sommet-lakraa', 'Le sommet du Jbel Lakraa', 'Le plus haut sommet du parc, à 2 159 mètres.'],
                ['chaouen-crete', 'Sur les crêtes', 'Le retour par les crêtes, la vallée en contrebas.'],
            ],
        ],
    ],
    'eeeeeeee-0043-4eee-8eee-eeeeeeeeeeee' => [ // Marrakech Atlas Découvertes, Marrakech
        'place' => 'mk-montgolfiere',
        'activities' => [
            ['mk-montgolfiere', '/montgolfiere/'],
            ['mk-agafay-caravane', '/agafay|dromadaire/'],
            ['mk-quad-palmeraie', '/quad/'],
            ['mk-ourika-riviere', '/ourika/'],
            ['mk-ouzoud', '/ouzoud/'],
            ['mk-majorelle', '/majorelle|medina/'],
        ],
        'galleries' => [
            'En montgolfière' => [
                ['mk-montgolfiere-gonflage', 'Le gonflage', 'Avant l’aube, les brûleurs gonflent les ballons.'],
                ['mk-montgolfiere-sol', 'Prêts au départ', 'Les ballons s’allument sur la plaine, face à l’Atlas.'],
                ['mk-montgolfiere-damier', 'Au-dessus de la plaine', 'Les villages et les champs vus du ciel.'],
                ['mk-montgolfiere-ciel', 'Dans la brume du matin', 'Le soleil se lève, les ballons montent ensemble.'],
            ],
            'Agafay et la palmeraie' => [
                ['mk-agafay-caravane', 'La caravane', 'Les dromadaires dans les dunes de pierre, l’Atlas au fond.'],
                ['mk-agafay-coucher', 'Au coucher du soleil', 'La balade se termine face au soleil couchant.'],
                ['mk-agafay-pause', 'La pause', 'Les dromadaires se reposent avant le retour.'],
                ['mk-quad-palmeraie', 'En quad', 'Les pistes rouges entre les palmiers.'],
                ['mk-quad-groupe', 'En groupe', 'Un guide devant, chacun son quad.'],
            ],
            'L’Ourika et Ouzoud' => [
                ['mk-ourika-riviere', 'La rivière de l’Ourika', 'Des terrasses et des tapis posés au bord de l’eau.'],
                ['mk-ourika-pont', 'Setti Fatma', 'Le village, ses ponts et ses cafés sur la rivière.'],
                ['mk-ourika-terrasse', 'Le déjeuner les pieds dans l’eau', 'Tajine et thé à l’ombre des saules.'],
                ['mk-ouzoud', 'Les cascades d’Ouzoud', 'Une chute de 110 mètres au milieu des falaises rouges.'],
                ['mk-ouzoud-barques', 'En barque', 'La traversée du bassin jusqu’au pied des cascades.'],
            ],
            'Le jardin Majorelle' => [
                ['mk-majorelle', 'La villa bleue', 'Le bleu Majorelle, les cactus et le bassin.'],
                ['mk-majorelle-bassin', 'Le bassin', 'Les palmiers se reflètent dans l’eau.'],
                ['mk-majorelle-allee', 'Les allées', 'Bougainvilliers, cactus géants et pots jaunes.'],
            ],
        ],
    ],
    'eeeeeeee-0044-4eee-8eee-eeeeeeeeeeee' => [ // Souss Océan Excursions, Agadir
        'place' => 'ag-paradise-vallee',
        'activities' => [
            ['ag-paradise', '/paradise/'],
            ['ag-surf', '/surf/'],
            ['ag-dromadaires-plage', '/dromadaire/'],
            ['ag-souk-poteries', '/souk/'],
            ['ag-oufella', '/kasbah|oufella/'],
        ],
        'galleries' => [
            'Paradise Valley' => [
                ['ag-paradise-vallee', 'La vallée', 'Des bassins en cascade au fond des gorges de l’Atlas.'],
                ['ag-paradise-plongeon', 'Le plongeon', 'On saute des rochers dans l’eau turquoise.'],
                ['ag-paradise-gorge', 'Les gorges', 'L’eau verte entre les parois de roche rose.'],
                ['ag-paradise-bassin', 'La baignade', 'Un bassin profond et frais, à l’abri des falaises.'],
            ],
            'L’océan' => [
                ['ag-surf', 'Sur la vague', 'Les vagues de Taghazout, parmi les meilleures du Maroc.'],
                ['ag-surf-falaise', 'Au pied des falaises', 'Des spots calmes pour apprendre, loin de la foule.'],
                ['ag-surf-dromadaires', 'Surf et dromadaires', 'Le retour à la plage à dos de dromadaire, la planche sous le bras.'],
                ['ag-dromadaires-plage', 'La caravane', 'Les dromadaires le long de l’océan au coucher du soleil.'],
                ['ag-dromadaire-marche', 'Au bord de l’eau', 'Une balade tranquille sur le sable mouillé.'],
                ['ag-dromadaire-repos', 'La pause', 'Le dromadaire se repose avant le départ.'],
            ],
            'Le souk et la kasbah' => [
                ['ag-souk-poteries', 'Les poteries', 'Tajines, plats peints et lanternes de terre.'],
                ['ag-souk-allee', 'Les allées du souk', 'Céramiques, épices et artisanat le long des allées couvertes.'],
                ['ag-oufella', 'La kasbah', 'Les remparts blancs restaurés de la vieille kasbah.'],
                ['ag-oufella-nuit', 'Au coucher du soleil', 'Les remparts éclairés sous un ciel rose.'],
            ],
        ],
    ],
];

/** Photos du repas chez le partenaire, d'après le titre de l'excursion. */
const EXP_MEAL_PHOTOS = [
    'Randonnée dans le Talassemtane' => ['repas-talassemtane-maison'],
    'Le Pont de Dieu' => ['repas-chaouen-terrasse', 'repas-chaouen-maison-hotes', 'repas-chaouen-buffet'],
    'Cascades d\'Akchour' => ['repas-akchour-tajine-riviere', 'repas-akchour-tajine', 'repas-akchour-table', 'repas-akchour-cascade'],
    'Cascades d\'Ouzoud' => ['repas-ouzoud-terrasse', 'repas-ouzoud-barques'],
    'Vallée de l\'Ourika' => ['repas-ourika-riviere', 'repas-ourika-restaurant'],
    'Désert d\'Agafay à dos de dromadaire' => ['repas-agafay-camp', 'repas-agafay-diner'],
    'Paradise Valley' => ['repas-paradise-valley'],
    'Vol en montgolfière au lever du soleil' => ['repas-montgolfiere-petit-dejeuner', 'repas-montgolfiere-terrasse'],
    'Dîner romantique sur les dunes' => ['repas-dunes-coeur'],
    'Nuit au désert de Merzouga' => ['repas-merzouga-camp', 'repas-merzouga-tente'],
];

/** Chemins des photos du repas d'une excursion (vide s'il n'y en a pas). */
function exp_meal_photos(array $experience): array
{
    return array_values(array_filter(array_map('exp_photo_path', EXP_MEAL_PHOTOS[(string)$experience['title']] ?? [])));
}

/** Les photos à utiliser : celles de l'entreprise si elle en a, sinon celles du type. */
function exp_photo_set(string $typeKey, ?string $businessId = null): ?array
{
    if ($businessId !== null && isset(EXP_BUSINESS_PHOTOS[$businessId])) return EXP_BUSINESS_PHOTOS[$businessId];
    return EXP_PHOTOS[$typeKey] ?? null;
}

function exp_photo_path(string $slug): ?string
{
    $path = 'assets/experiences/photos/' . $slug . '.webp';
    return is_file(__DIR__ . '/../../' . $path) ? $path : null;
}

/** Photo de la carte de l'organisateur, ou null. */
function exp_place_photo(string $typeKey, ?string $businessId = null): ?string
{
    if (($sent = business_media_cover($businessId)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $set = exp_photo_set($typeKey, $businessId);
    return $set ? exp_photo_path($set['place']) : null;
}

/** Photo d'une activité d'après son titre, puis sa description, ou null. */
function exp_activity_photo(string $typeKey, array $experience, ?string $businessId = null): ?string
{
    if (($sent = business_media_offer('experience', $experience['id'] ?? 0)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $set = exp_photo_set($typeKey, $businessId);
    if (!$set) return null;
    $plain = static fn(string $s): string => trim((string)preg_replace('/[^a-z0-9]+/', ' ',
        strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ', $s)))));
    foreach ([$plain((string)$experience['title']), $plain((string)($experience['description'] ?? ''))] as $text) {
        foreach ($set['activities'] as [$slug, $pattern]) {
            if ($pattern !== '/./' && preg_match($pattern, $text) === 1) return exp_photo_path($slug);
        }
    }
    foreach ($set['activities'] as [$slug, $pattern]) {
        if ($pattern === '/./') return exp_photo_path($slug);
    }
    return null;
}

/** Les galeries du type, en HTML. */
function exp_galleries(string $typeKey, ?string $businessId = null): string
{
    if (!business_media_uses_library($businessId) || business_media_gallery($businessId) !== []) return ''; // sa propre galerie s'affiche en bas de page
    $html = '';
    foreach (exp_photo_set($typeKey, $businessId)['galleries'] ?? [] as $title => $rows) {
        $html .= '<section class="module-spa-gallery" aria-label="' . module_h($title) . '"><h2 class="module-spa-title">' . module_h($title) . '</h2><div class="module-occasions">';
        foreach ($rows as [$slug, $name, $line]) {
            if (!($path = exp_photo_path($slug))) continue;
            $html .= '<figure><img src="' . module_h(module_url($path)) . '" alt="" loading="lazy"><figcaption><strong>' . module_h($name) . '</strong><span>' . module_h($line) . '</span></figcaption></figure>';
        }
        $html .= '</div></section>';
    }
    return $html;
}
