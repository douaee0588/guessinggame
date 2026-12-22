<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/business_media.php';

/**
 * Vraies photos des établissements sur rendez-vous : hammam et spa, studio photo, chauffeur privé.
 * Photos gardées entières avec leur fond, dans assets/<dossier>/photos/<slug>.webp.
 *
 * Pour chaque type d'établissement :
 *   place     → photo de la carte de l'établissement ;
 *   services  → [slug, motif], … : la photo d'une prestation est choisie d'après son nom,
 *               puis sa description (texte sans accents, en minuscules). L'ordre compte ;
 *   galleries → titre => [[photo, nom, phrase], …], montrées sous la liste des prestations.
 * Un type absent garde ses icônes.
 */

const APPT_PLACE_PHOTOS = [
    'hammam_spa' => [
        'dir' => 'assets/spa/photos/',
        'place' => 'hammam',
        'services' => [
            ['salon-marocain', '/mariee/'],
            ['gommage', '/gommage|kessa/'],
            ['ghassoul', '/ghassoul|enveloppement/'],
            ['nila', '/nila/'],
            ['savon-noir', '/savon noir/'],
            ['massage', '/massage|argan|pierres/'],
            ['hammam', '/hammam/'],
        ],
        'galleries' => [
            'Les lieux' => [
                ['hammam', 'La salle chaude', 'Zellige, vapeur et banquettes de marbre : on se détend avant le gommage.'],
                ['salon-repos', 'Le salon de repos', 'Après le hammam, on se repose au calme avec un thé à la menthe.'],
                ['salon-marocain', 'Le salon marocain', 'Banquettes, lanternes et tapis pour prendre son temps.'],
                ['massage', 'La cabine de massage', 'Serviettes chaudes, bougies et huile d’argan.'],
            ],
            'Les produits du hammam' => [
                ['savon-noir', 'Savon noir (beldi)', 'Pâte d’olive qui ramollit la peau pendant la vapeur, avant le gommage.'],
                ['gommage', 'Gant kessa et huile d’argan', 'Le gant retire les peaux mortes ; l’huile d’argan nourrit la peau après.'],
                ['ghassoul', 'Ghassoul', 'Argile de l’Atlas mêlée d’eau de rose, en masque pour la peau et les cheveux.'],
                ['nila', 'Nila', 'Poudre bleue mêlée au savon noir pour un teint plus lumineux, surtout avant un mariage.'],
            ],
        ],
    ],
    'photo_studio' => [
        'dir' => 'assets/studio/photos/',
        'place' => 'plateau-blanc',
        'services' => [
            ['bebe', '/bebe|naissance|nouveau ne/'],
            ['tenue-traditionnelle', '/caftan|tenue traditionnelle|traditionnel|takchita|djellaba/'],
            ['freres-soeurs', '/freres|soeurs|fratrie|enfant/'],
            ['portraits-pro', '/professionnel|cv|linkedin|equipe|entreprise/'],
            ['portrait', '/portrait/'],
            ['podcast', '/podcast|enregistrement|voix|audio/'],
            ['tournage', '/video|tournage|film/'],
            ['album', '/album|tirage/'],
            ['enfants', '/famille/'],
        ],
        'galleries' => [
            'Le studio' => [
                ['plateau-blanc', 'Le plateau', 'Fond blanc, boîtes à lumière et projecteurs réglés pour chaque séance.'],
                ['plateau', 'La lumière', 'Softbox et parapluie pour une lumière douce, sans ombre dure.'],
                ['maquillage', 'Le coin maquillage', 'Miroirs éclairés et chaises : on se prépare avant la séance.'],
                ['micro', 'La cabine d’enregistrement', 'Micro, table de mixage et casque pour une voix off ou un podcast.'],
            ],
            'Ce que vous emportez' => [
                ['album', 'L’album de l’année', 'Vos plus belles photos réunies dans un livre imprimé.'],
                ['album-famille', 'L’album de famille', 'Couverture en tissu, photo encadrée sur le dessus.'],
                ['tournage', 'Le film de l’événement', 'Tournage stabilisé et montage pour un mariage ou une fête.'],
            ],
        ],
    ],
    'driver_service' => [
        'dir' => 'assets/driver/photos/',
        'place' => 'berline-van',
        'services' => [
            ['aeroport', '/aeroport|aerogare|vol|pancarte/'],
            ['van-chauffeur', '/van|groupe|famille|bagages/'],
            ['au-volant', '/heure|disposition|affaires|ville|journee/'],
            ['berline-van', '/./'],
        ],
        'galleries' => [
            'Nos voitures' => [
                ['berline-van', 'Berline ou van', 'Berline pour 1 à 3 personnes, van jusqu’à 7 avec les bagages.'],
                ['van-chauffeur', 'Le van', 'Grand coffre et sièges en cuir pour une famille ou un groupe.'],
            ],
            'Le service' => [
                ['aeroport', 'À l’aéroport', 'Le chauffeur vous attend à la sortie et porte vos bagages.'],
                ['au-volant', 'Un chauffeur à votre écoute', 'En costume, ponctuel, il connaît la ville et prend la route la plus simple.'],
            ],
        ],
    ],
];

/**
 * Établissements qui ont leurs propres photos (public_id => réglages, comme ci-dessus).
 * Ils ne prennent pas les photos de leur type.
 */
const APPT_BUSINESS_PHOTOS = [
    'eeeeeeee-0025-4eee-8eee-eeeeeeeeeeee' => [ // Hammam Dar Zitoun, Marrakech : hammam de riad
        'dir' => 'assets/spa/photos/',
        'place' => 'mk-patio-bassin',
        'services' => [
            ['mk-henne', '/mariee|henne/'],
            ['mk-massage-argan', '/massage|argan/'],
            ['mk-salon-the', '/the |salon|patisserie/'],
            ['mk-patio-fontaine', '/patio|bassin|journee/'],
            ['mk-savon-noir', '/savon noir|gommage/'],
            ['mk-hammam-zellige', '/hammam/'],
        ],
        'galleries' => [
            'Le riad' => [
                ['mk-patio-bassin', 'Le patio et son bassin', 'Zellige vert, palmiers et plantes : on se baigne au calme avant le hammam.'],
                ['mk-patio-fontaine', 'La fontaine', 'Un petit bassin bleu sous la fontaine en zellige.'],
                ['mk-patio-soir', 'Le patio le soir', 'Lanternes allumées, fauteuils et orangers.'],
                ['mk-hammam-zellige', 'La salle du hammam', 'Zellige rouge, voûte et seaux en cuivre.'],
            ],
            'Le rituel' => [
                ['mk-savon-noir', 'Le savon noir', 'Appliqué dans la vapeur, avant le gommage au gant kessa.'],
                ['mk-massage-argan', 'Le massage à l’argan', 'Huile d’argan chaude, à la lumière des bougies.'],
                ['mk-henne', 'Le henné de la mariée', 'Motifs fins dessinés à la main, pour la mariée et ses invitées.'],
                ['mk-salon-the', 'Le salon de thé', 'En peignoir, thé à la menthe et gâteaux marocains après le hammam.'],
            ],
        ],
    ],
    'eeeeeeee-0026-4eee-8eee-eeeeeeeeeeee' => [ // Spa Bahia Casa, Casablanca : spa moderne
        'dir' => 'assets/spa/photos/',
        'place' => 'cs-piscine',
        'services' => [
            ['cs-pierres', '/pierres/'],
            ['cs-pedicure', '/manucure|pedicure|ongles/'],
            ['cs-crane', '/crane|tete/'],
            ['cs-visage', '/visage/'],
            ['cs-piscine', '/piscine|jacuzzi/'],
            ['cs-hammam-marbre', '/hammam|gommage/'],
            ['cs-cabine', '/massage/'],
        ],
        'galleries' => [
            'Le spa' => [
                ['cs-accueil', 'L’accueil', 'On vous reçoit, on vous donne peignoir et chaussons.'],
                ['cs-piscine', 'La piscine intérieure', 'Eau chauffée, jacuzzi et transats sous un ciel étoilé.'],
                ['cs-bassin-voute', 'Le bassin sous la voûte', 'Un bassin calme sous les pierres, pour se détendre après le soin.'],
                ['cs-jacuzzi', 'Le jacuzzi', 'Bulles chaudes et cascade d’eau, au bord de la piscine.'],
                ['cs-hammam-marbre', 'Le hammam en marbre', 'Banquettes de marbre gris, vasque et seaux en métal.'],
                ['cs-hammam-etoiles', 'Le hammam aux étoiles', 'Mosaïque noire et petites lumières, dans la vapeur.'],
            ],
            'Les soins' => [
                ['cs-cabine', 'La cabine de massage', 'Lumière douce, bougies et serviettes chaudes.'],
                ['cs-visage-detente', 'Le soin du visage', 'Nettoyage, masque et massage du visage.'],
                ['cs-pierres-huile', 'Les pierres chaudes', 'Pierres de basalte chauffées et huile de massage.'],
                ['cs-pierres-pieds', 'Les pieds aussi', 'Petites pierres chaudes entre les orteils pendant le massage.'],
                ['cs-manucure', 'La manucure', 'Ongles limés, cuticules et vernis au choix.'],
                ['cs-huile', 'Les huiles', 'Huiles douces choisies avec vous avant le massage.'],
            ],
        ],
    ],
    'eeeeeeee-0045-4eee-8eee-eeeeeeeeeeee' => [ // Spa Argan Océan, Agadir : argan et vue sur la mer
        'dir' => 'assets/spa/photos/',
        'place' => 'ag-vue-mer',
        'services' => [
            ['ag-mariee-paniers', '/mariee/'],
            ['ag-vue-mer', '/duo|couple/'],
            ['ag-argan', '/enveloppement|miel/'],
            ['ag-sauna-seau', '/apres midi|detente/'],
            ['ag-sauna', '/sauna|hammam/'],
            ['ag-massage', '/massage|argan/'],
        ],
        'galleries' => [
            'Face à l’océan' => [
                ['ag-vue-mer', 'La terrasse de massage', 'Deux tables face à la mer, au coucher du soleil.'],
                ['ag-sauna', 'Le sauna', 'Bois chaud et vapeur, avant un plongeon dans la fraîcheur.'],
                ['ag-sauna-seau', 'Le coin sauna', 'Serviettes, seau et louche en bois.'],
            ],
            'L’argan du Souss' => [
                ['ag-argan', 'L’huile d’argan', 'Pressée à partir des noix d’argan de la région, pure et sans parfum ajouté.'],
                ['ag-massage', 'Le massage à l’argan', 'L’huile chauffée dans les mains, puis un massage lent.'],
            ],
        ],
    ],
    'eeeeeeee-0023-4eee-8eee-eeeeeeeeeeee' => [ // Studio Agdal Photo, Rabat : photos pro et entreprises
        'dir' => 'assets/studio/photos/',
        'place' => 'rb-studio',
        'services' => [
            ['rb-diplomee', '/diplome|toge|remise/'],
            ['rb-identite', '/identite|passeport|visa/'],
            ['rb-equipe', '/equipe|groupe/'],
            ['rb-portrait-femme', '/dirigeant|direction/'],
            ['rb-portrait-homme', '/portrait|cv|linkedin/'],
        ],
        'galleries' => [
            'Le studio' => [
                ['rb-studio', 'Le plateau', 'Fonds gris, blanc ou bleu, et quatre lumières réglées pour vous.'],
                ['rb-portrait-costume', 'Portrait sur fond clair', 'Bras croisés, regard droit : une photo sérieuse pour votre profil.'],
                ['rb-portrait-femme', 'Portrait sur fond gris', 'Une lumière douce qui reste naturelle.'],
            ],
            'Vos photos' => [
                ['rb-equipe', 'L’équipe au complet', 'Toute l’équipe réunie dans vos locaux.'],
                ['rb-equipe-bureau', 'L’équipe dans le hall', 'Une photo pour votre site, votre brochure ou LinkedIn.'],
                ['rb-diplomee', 'La remise des diplômes', 'Toge et chapeau, dans un jardin ou au studio.'],
                ['rb-diplome', 'Le grand jour', 'Un souvenir pour vous et pour la famille.'],
                ['rb-identite', 'Photos d’identité', 'Aux normes du passeport, de la carte nationale et des visas.'],
                ['rb-identite-enfant', 'Pour les enfants aussi', 'Une planche de photos prête à découper.'],
            ],
        ],
    ],
    'eeeeeeee-0027-4eee-8eee-eeeeeeeeeeee' => [ // Studio Majorelle Photo, Marrakech : couples et mariages
        'dir' => 'assets/studio/photos/',
        'place' => 'mj-mariage',
        'services' => [
            ['mj-album', '/album/'],
            ['mj-fiancailles', '/fiancailles|bague/'],
            ['mj-mariee-caftan', '/mariee|caftan|takchita/'],
            ['mj-mariage', '/mariage/'],
            ['mj-couple-riad', '/riad|jardin/'],
            ['mj-couple-studio', '/couple|studio/'],
        ],
        'galleries' => [
            'Couples et mariages' => [
                ['mj-mariage', 'Le mariage', 'Les mariés en tenue marocaine, la famille et la décoration de la fête.'],
                ['mj-mariee-caftan', 'La mariée en caftan', 'Portrait au studio, bijoux et ceinture dorée.'],
                ['mj-couple-riad', 'Le couple dans un riad', 'Une séance au jardin, entre grenadiers et portes sculptées.'],
                ['mj-couple-studio', 'Le couple au studio', 'Un portrait tendre, en noir et blanc ou en couleur.'],
            ],
            'Les souvenirs' => [
                ['mj-fiancailles', 'Les fiançailles', 'Les bagues, les mains : les petits détails du grand jour.'],
                ['mj-album', 'L’album de mariage', 'Vos plus belles photos dans un livre imprimé, à garder toute la vie.'],
            ],
        ],
    ],
    'eeeeeeee-0046-4eee-8eee-eeeeeeeeeeee' => [ // Tanja Plein Air Photo, Tanger : photos en extérieur
        'dir' => 'assets/studio/photos/',
        'place' => 'tg-plage-famille',
        'services' => [
            ['tg-demande', '/demande|fiancailles|spartel/'],
            ['tg-grossesse', '/grossesse|maman/'],
            ['tg-medina', '/medina|kasbah/'],
            ['tg-plage-famille', '/plage|mer/'],
            ['tg-famille', '/famille|plein air|jardin/'],
        ],
        'galleries' => [
            'En plein air' => [
                ['tg-plage-famille', 'La famille à la plage', 'Les pieds dans l’eau, tout le monde saute et rit.'],
                ['tg-plage-maman', 'Dans les dunes', 'Une maman et sa fille au coucher du soleil.'],
                ['tg-plage-bebe', 'Bébé sur le sable', 'Les premiers pas au bord de la mer.'],
                ['tg-medina', 'Dans la médina', 'Ruelles blanches, escaliers et portes anciennes de Tanger.'],
                ['tg-famille', 'La famille au parc', 'Sous les arbres, près de l’eau, dans la lumière du matin.'],
            ],
            'Les grands moments' => [
                ['tg-demande', 'La demande au cap Spartel', 'Là où la Méditerranée rencontre l’Atlantique.'],
                ['tg-coucher-soleil', 'Au coucher du soleil', 'Une silhouette, un genou à terre : le photographe saisit l’instant.'],
                ['tg-grossesse', 'La future maman', 'Une séance douce pour garder le souvenir du ventre rond.'],
                ['tg-grossesse-bebe', 'Bientôt grande sœur', 'Avec l’aîné, avant l’arrivée du bébé.'],
                ['tg-photographe', 'Votre photographe', 'Il vient avec son appareil et ses objectifs, où vous voulez.'],
            ],
        ],
    ],
    'eeeeeeee-0049-4eee-8eee-eeeeeeeeeeee' => [ // Atlas Route Privée, Marrakech : 4x4 et excursions avec chauffeur
        'dir' => 'assets/driver/photos/',
        'place' => 'mk-riad',
        'services' => [
            ['mk-4x4-atlas', '/tichka|ouarzazate/'],
            ['mk-4x4-piste', '/4x4|piste|desert|atlas/'],
            ['mk-valise', '/aeroport|gare|bagage/'],
            ['mk-porte', '/ville|heure|disposition|journee/'],
            ['mk-riad', '/./'],
        ],
        'galleries' => [
            'Dans la médina' => [
                ['mk-riad', 'Devant votre riad', 'Le chauffeur vous attend à la porte et vous ouvre la portière.'],
                ['mk-valise', 'Vos bagages', 'Il charge les valises pendant que vous montez.'],
                ['mk-porte', 'Bienvenue à bord', 'Un chauffeur en costume, ponctuel et souriant.'],
                ['mk-portiere', 'Une berline soignée', 'Propre, climatisée, prête pour la route.'],
                ['mk-sieges', 'À l’intérieur', 'Sièges en cuir et eau fraîche pour le trajet.'],
            ],
            'Sur les routes de l’Atlas' => [
                ['mk-4x4-atlas', 'En 4x4 dans l’Atlas', 'Villages en terre, montagnes rouges et pistes de poussière.'],
                ['mk-4x4-piste', 'Sur la piste', 'Un chauffeur qui connaît chaque virage de la montagne.'],
            ],
        ],
    ],
    'eeeeeeee-0050-4eee-8eee-eeeeeeeeeeee' => [ // Rabat Prestige Mariage, Rabat : voitures de mariage et d'événements
        'dir' => 'assets/driver/photos/',
        'place' => 'rb-mariee',
        'services' => [
            ['rb-limousine', '/limousine/'],
            ['rb-voiture-ancienne', '/ancienne|vintage|photo/'],
            ['rb-fleurs', '/mariage|mariee|fleur/'],
            ['rb-au-volant', '/soiree|evenement|gala/'],
            ['rb-chauffeur', '/./'],
        ],
        'galleries' => [
            'Le jour du mariage' => [
                ['rb-mariee', 'La mariée monte en voiture', 'Le chauffeur ouvre la portière et tient la traîne.'],
                ['rb-fleurs', 'La voiture fleurie', 'Roses et lys sur le capot, assortis au bouquet.'],
                ['rb-fleurs-blanches', 'Rubans et fleurs blanches', 'Une décoration classique, posée le matin même.'],
                ['rb-voiture-ancienne', 'La voiture ancienne', 'Pour des photos de mariage pleines de charme.'],
                ['rb-limousine', 'La limousine', 'Devant la salle de fête, pour une arrivée remarquée.'],
            ],
            'Nos chauffeurs' => [
                ['rb-chauffeur', 'En costume et gants blancs', 'Casquette, gants et sourire, du début à la fin.'],
                ['rb-au-volant', 'Une conduite douce', 'Pour arriver sans un pli sur la robe.'],
            ],
        ],
    ],
    'eeeeeeee-0051-4eee-8eee-eeeeeeeeeeee' => [ // Tanja Transferts, Tanger : port, gare et aéroport
        'dir' => 'assets/driver/photos/',
        'place' => 'tg-aeroport-van',
        'services' => [
            ['tg-aeroport-van', '/aeroport|battouta/'],
            ['tg-train', '/gare|train|boraq/'],
            ['tg-port', '/port|ferry/'],
            ['tg-van-route', '/chefchaouen|excursion|journee/'],
            ['tg-minibus', '/groupe|minibus|bus/'],
            ['tg-aeroport-van', '/./'],
        ],
        'galleries' => [
            'Vos transferts' => [
                ['tg-aeroport-van', 'À l’aéroport', 'Le chauffeur charge les valises de toute la famille.'],
                ['tg-train', 'À la gare Tanger Ville', 'On vous attend à la sortie du train Al Boraq.'],
                ['tg-port', 'Au port', 'Arrivée ou départ du ferry, on s’occupe des bagages.'],
                ['tg-valise', 'Vos valises', 'Le chauffeur les charge et les sort pour vous.'],
            ],
            'Nos véhicules' => [
                ['tg-van-medina', 'Le van', 'Jusqu’à 7 personnes, ici à Chefchaouen.'],
                ['tg-van-route', 'En route', 'Une pause pour la vue pendant le trajet.'],
                ['tg-sprinter', 'Le minibus', 'Jusqu’à 16 places, climatisé.'],
                ['tg-minibus', 'Minibus et autocar', 'Pour les groupes, les mariages et les séminaires.'],
            ],
        ],
    ],
];

/** Réglages des photos : ceux de l'établissement s'il a les siens, sinon ceux de son type, ou null. */
function appt_photo_set(string $typeKey, string $businessId = ''): ?array
{
    return APPT_BUSINESS_PHOTOS[strtolower($businessId)] ?? APPT_PLACE_PHOTOS[$typeKey] ?? null;
}

/** Chemin depuis la racine d'une photo du type, si le fichier existe. */
function appt_photo_path(array $set, string $slug): ?string
{
    $path = $set['dir'] . $slug . '.webp';
    return is_file(__DIR__ . '/../../' . $path) ? $path : null;
}

/** Photo de la carte de l'établissement, ou null. */
function appt_place_photo(string $typeKey, string $businessId = ''): ?string
{
    if (($sent = business_media_cover($businessId)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $set = appt_photo_set($typeKey, $businessId);
    return $set ? appt_photo_path($set, $set['place']) : null;
}

/** Photo d'une prestation d'après son nom, puis sa description, ou null. */
function appt_service_photo(string $typeKey, array $service, string $businessId = ''): ?string
{
    if (($sent = business_media_offer('service', $service['id'] ?? 0)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $set = appt_photo_set($typeKey, $businessId);
    if (!$set) return null;
    $plain = static fn(string $s): string => trim((string)preg_replace('/[^a-z0-9]+/', ' ',
        strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ', $s)))));
    foreach ([$plain((string)$service['name']), $plain((string)($service['description'] ?? ''))] as $text) {
        foreach ($set['services'] as [$slug, $pattern]) {
            if (preg_match($pattern, $text) === 1 && ($path = appt_photo_path($set, $slug))) return $path;
        }
    }
    return null;
}

/** Les galeries du type (lieux, produits…), en HTML. */
function appt_galleries(string $typeKey, string $businessId = ''): string
{
    if (!business_media_uses_library($businessId) || business_media_gallery($businessId) !== []) return ''; // sa propre galerie s'affiche en bas de page
    $set = appt_photo_set($typeKey, $businessId);
    if (!$set) return '';
    $html = '';
    foreach ($set['galleries'] as $title => $rows) {
        $html .= '<section class="module-spa-gallery" aria-label="' . module_h($title) . '"><h2 class="module-spa-title">' . module_h($title) . '</h2><div class="module-occasions">';
        foreach ($rows as [$slug, $name, $line]) {
            if (!($path = appt_photo_path($set, $slug))) continue;
            $html .= '<figure><img src="' . module_h(module_url($path)) . '" alt="" loading="lazy"><figcaption><strong>' . module_h($name) . '</strong><span>' . module_h($line) . '</span></figcaption></figure>';
        }
        $html .= '</div></section>';
    }
    return $html;
}
