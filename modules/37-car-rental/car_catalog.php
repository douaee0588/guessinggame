<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/business_media.php';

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

/** Présentation courte de chaque marque, montrée au client quand il choisit la marque chez une agence. */
const CAR_BRAND_INFO = [
    'Abarth' => 'Marque sportive italienne, qui prépare des petites Fiat 500 plus puissantes et plus vives.',
    'Cupra' => 'Marque sportive espagnole, née chez Seat. Des SUV au style affirmé, avec des détails couleur cuivre.',
    'Hymer' => 'Constructeur allemand de camping-cars. Ses fourgons aménagés sur base Fiat Ducato ont un toit relevable, une cuisine et un vrai lit.',
    'Audi' => 'Constructeur allemand haut de gamme. La petite A1 offre le confort et la finition d’une grande voiture dans un format de citadine.',
    'Mahindra' => 'Constructeur indien de 4×4 et de SUV robustes. Son Thar, petit 4×4 à toit dur, est fait pour les pistes et la plage.',
    'Geely' => 'Constructeur chinois, propriétaire de Volvo. Des SUV modernes et bien équipés, comme le Coolray.',
    'Kawasaki' => 'Constructeur japonais de motos, reconnaissable à sa couleur verte. Des motos sportives et des tout-terrain solides comme la KLX.',
    'Benelli' => 'Marque italienne de motos fondée en 1911. Sa petite TNT 125 a un cadre treillis rouge et un style de grande roadster.',
    'SYM' => 'Constructeur taïwanais de scooters, solides et économiques, très présents dans les villes du Maroc.',
    'Mitsubishi' => 'Constructeur japonais connu pour ses 4×4 solides, comme le Pajero, très présents sur les pistes du Sud marocain.',
    'Foton' => 'Constructeur chinois de pick-up et d’utilitaires. Son Tunland est un pick-up double cabine robuste et bien équipé.',
    'Changan' => 'Constructeur chinois. Sa gamme Kaicene propose des pick-up double cabine simples et solides.',
    'Hisun' => 'Constructeur de quads et de buggys. Ses quads à deux places, avec treuil et transmission intégrale, sont faits pour les balades en duo.',
    'GOES' => 'Marque de quads robustes, pensés pour les pistes, le sable et la randonnée.',
    'Jeep' => 'Marque américaine du 4×4. Le Wrangler, héritier de la Jeep militaire, passe partout : pistes, sable et montagne.',
    'Ram' => 'Marque américaine de gros pick-up et de 4×4, très puissants, faits pour les pistes et les longues routes.',
    'Dacia' => 'Marque roumaine du groupe Renault, fabriquée au Maroc à Tanger et à Casablanca. Des voitures simples, robustes et économiques, faciles à entretenir partout dans le pays.',
    'Renault' => 'Constructeur français, présent au Maroc depuis des décennies avec ses usines de Tanger et de Casablanca. Des citadines pratiques et des utilitaires spacieux.',
    'Peugeot' => 'Constructeur français du groupe Stellantis, qui produit aussi au Maroc, à Kénitra. Confort de suspension et bonne tenue de route, en ville comme sur autoroute. Sa 404 des années 1960 a longtemps roulé sur les routes marocaines.',
    'Hyundai' => 'Constructeur sud-coréen. Des voitures bien équipées, de la petite citadine au SUV familial.',
    'Kia' => 'Constructeur sud-coréen. Des petites voitures maniables, faciles à garer en médina et en centre-ville.',
    'Volkswagen' => 'Constructeur allemand. Finition soignée et conduite agréable, pour la ville comme pour les longs trajets.',
    'Ford' => 'Constructeur américain. Des pick-up et des 4×4 taillés pour les pistes, comme le Ranger et le Bronco, et le SUV urbain Puma.',
    'Toyota' => 'Constructeur japonais réputé pour sa fiabilité. Des 4×4 Land Cruiser et Hilux pour le désert et la montagne, et des hybrides sobres pour la ville.',
    'Land Rover' => 'Marque britannique de SUV haut de gamme. Le confort d’une berline de luxe et une vraie capacité tout-terrain.',
    'Tesla' => 'Constructeur américain de voitures 100 % électriques. Silencieuses, rapides, avec un grand écran central.',
    'Mercedes-Benz' => 'Constructeur allemand de voitures haut de gamme. Confort, sécurité et prestige pour les rendez-vous d’affaires. Parmi ses anciennes, la 300 SL des années 1950 et ses portes « papillon » qui s’ouvrent vers le haut.',
    'Citroën' => 'Constructeur français. Sa 2CV, produite de 1948 à 1990, reste l’une des voitures anciennes les plus aimées : simple, joyeuse et décapotable grâce à son toit en toile.',
    'Yamaha' => 'Constructeur japonais. Ses scooters NMAX et TMAX sont partout en ville, sa MT-07 est une moto routière vive et facile, et son quad Grizzly est fait pour les pistes.',
    'Honda' => 'Constructeur japonais, premier fabricant de motos au monde. Le scooter PCX pour la ville, l’Africa Twin pour les longues routes et les pistes, et la CB750 Four de 1969, devenue une moto de collection.',
    'BMW' => 'Constructeur allemand, connu pour ses grandes berlines de luxe comme la Série 7. Ses motos GS sont des références du voyage au long cours, sur route comme sur piste ; la R 75/5 des années 1970 est une ancienne recherchée.',
    'Vespa' => 'Marque italienne de scooters du groupe Piaggio, née en 1946. Ses scooters des années 1960 sont devenus des objets de collection.',
    'CFMOTO' => 'Constructeur chinois de motos et de quads, fondé en 1989. Son CFORCE 1000 Touring est un grand quad à deux places, avec dossier passager et direction assistée.',
    'Suzuki' => 'Constructeur japonais de motos, de quads et de voitures. Son KingQuad est un quad de travail solide, et le LT-Z50 un mini quad pour les enfants.',
    'Kerox' => 'Marque de quads et de motos pour enfants : des petits modèles bas, avec bridage de vitesse et coupe-circuit, pour apprendre à rouler en sécurité.',
    'Polaris' => 'Constructeur américain de quads et de véhicules tout-terrain. Le Sportsman est un quad robuste et confortable pour les pistes et le désert.',
    'Can-Am' => 'Marque canadienne de quads et de véhicules tout-terrain. L’Outlander est un quad puissant, à l’aise dans le sable et les cailloux.',
    'Nissan' => 'Constructeur japonais. Son Patrol est un grand 4×4 à sept places, confortable sur l’autoroute et solide sur les pistes du Sud.',
    'Isuzu' => 'Constructeur japonais spécialiste des moteurs diesel. Son pick-up D-Max est réputé increvable sur les pistes.',
    'Mazda' => 'Constructeur japonais. Sa MX-5 est le petit cabriolet deux places le plus vendu au monde, léger et agréable à conduire.',
    'Skoda' => 'Constructeur tchèque du groupe Volkswagen. Des berlines spacieuses avec un très grand coffre, comme l’Octavia.',
    'Fiat' => 'Constructeur italien du groupe Stellantis. Des citadines et des utilitaires pratiques, comme le Doblo à sept places et le Ducato, base de nombreux vans aménagés.',
    'Cadillac' => 'Constructeur américain de voitures de luxe. Ses grandes Eldorado des années 1950 à 1970 sont des voitures de mariage et de cérémonie très recherchées.',
];

/** Caractéristiques d'un modèle, montrées sur sa fiche (clé du catalogue => texte). */
const CAR_MODEL_INFO = [
    'renault-5-e-tech' => 'La célèbre R5 revient en citadine 100 % électrique, au style rétro, avec environ 400 km d’autonomie.',
    'renault-twingo' => 'Petite citadine à moteur arrière, très maniable : idéale pour les ruelles de Tétouan et la côte.',
    'citroen-e-c3' => 'Petit SUV 100 % électrique, confortable et haut perché, avec environ 300 km d’autonomie.',
    'kia-ev9' => 'Grand SUV 100 % électrique à 7 places, très spacieux et silencieux, pour les familles et les longs trajets.',
    'toyota-land-cruiser-250' => 'Le nouveau Land Cruiser, 4×4 à 7 places, solide et confortable : parfait pour les pistes de Ouarzazate, du Drâa et de Merzouga.',
    'mitsubishi-destinator' => 'SUV familial à 7 places, haut perché et moderne, pour les routes du Sud et les vallées.',
    'mitsubishi-pajero-sport' => 'SUV 4×4 à 7 places, robuste et réputé, fait pour les pistes et les longs trajets dans le désert.',
    'peugeot-landtrek' => 'Pick-up double cabine 4×4, solide, pour le matériel, les bagages et les pistes.',
    'foton-tunland' => 'Pick-up double cabine 4×4 robuste, avec une grande benne pour le matériel de bivouac.',
    'changan-kaicene-f70' => 'Pick-up double cabine 4×4, simple et solide, pour les pistes et le travail.',
    'jeep-wrangler-tente' => 'Wrangler équipé d’une tente de toit pour deux : on roule le jour et on dort sous les étoiles du désert.',
    'kawasaki-kfx-90' => 'Quad pour les jeunes de 10 à 14 ans, avec bridage de vitesse, pour une première balade dans les dunes, toujours avec un moniteur.',
    'hisun-tactic-550' => 'Quad à deux places avec dossier passager, treuil et transmission intégrale, pour une balade en duo dans les dunes.',
    'goes-terrox' => 'Quad robuste pour les dunes et les pistes autour de Ouarzazate.',
    'ford-ranger-raptor' => 'Pick-up sportif à suspensions renforcées, très à l’aise sur le sable et les pistes de la côte.',
    'toyota-hilux-raid' => 'Hilux préparé pour le raid : pneus tout-terrain, galerie de toit et protections, pour aller jusqu’aux spots les plus isolés.',
    'jeep-wrangler' => 'Wrangler hybride rechargeable, à l’aise sur la plage comme en ville.',
    'dacia-duster-4x4' => 'Duster à transmission intégrale, simple et économique, pour les pistes autour de la lagune.',
    'mercedes-sprinter-amenage' => 'Van aménagé avec toit relevable, coin cuisine et lit : idéal pour un séjour kitesurf au bord de la lagune.',
    'renault-trafic-spacenomad' => 'Petit van aménagé avec toit relevable, cuisine et lit, facile à conduire, pour deux à quatre voyageurs.',
    'hyundai-inster' => 'Petite citadine 100 % électrique, haute et pratique, avec environ 350 km d’autonomie : parfaite pour Tanger et la côte.',
    'honda-e' => 'Petite citadine électrique au style rétro, avec rétroviseurs à caméras : idéale pour la ville.',
    'renault-4-e-tech' => 'La 4L revient en petit SUV 100 % électrique, avec un grand coffre, pour la ville et les week-ends.',
    'toyota-urban-cruiser-ev' => 'SUV compact 100 % électrique, silencieux et confortable, pour les trajets entre Tanger et Tétouan.',
    'cupra-ateca' => 'SUV sportif de 300 ch à transmission intégrale, puissant et confortable.',
    'mercedes-classe-c-electrique' => 'Berline de luxe 100 % électrique, très silencieuse, pour les rendez-vous d’affaires et les invités.',
    'bmw-serie-3' => 'Berline sportive et élégante, très agréable sur l’autoroute Tanger–Rabat.',
    'hymer-sydney-gt60' => 'Fourgon aménagé avec toit relevable, cuisine et lit, avec porte-vélos : pour un road trip sur la côte méditerranéenne.',
    'fiat-ducato-toit-relevable' => 'Fourgon aménagé avec toit relevable, cuisine, lit et store extérieur, pour voyager à deux ou à quatre.',
    'audi-a1-sportback' => 'Petite citadine haut de gamme, vive et bien finie, pour Agadir et la corniche.',
    'citroen-c3' => 'Citadine très confortable, simple et économique, pour la ville et les petites routes.',
    'ford-bronco-sport' => 'SUV compact à quatre roues motrices, à l’aise sur les pistes de l’arrière-pays et vers Taghazout.',
    'mahindra-thar' => 'Petit 4×4 à toit dur, solide et amusant, pour les pistes et les plages autour d’Agadir.',
    'geely-coolray' => 'SUV compact moderne et bien équipé, avec un grand écran et un style sportif.',
    'jeep-wrangler-unlimited' => 'Wrangler 4 portes, spacieux, pour les pistes de la vallée du Paradis et la côte.',
    'jeep-wrangler-tj' => 'Wrangler des années 1990, 3 portes avec gros pneus : un vrai 4×4 de caractère pour la plage et la piste.',
    'bmw-i7' => 'Grande berline de luxe 100 % électrique, très silencieuse, pour les invités et les grandes occasions.',
    'mercedes-classe-a-berline' => 'Berline compacte élégante et confortable, pour les déplacements en ville et sur l’autoroute.',
    'jeep-wrangler-rubicon' => 'Vrai 4×4 tout-terrain, pour les pistes du Rif, la montagne et la plage.',
    'renault-espace' => 'Grand SUV hybride à 7 places, élégant et confortable, pour voyager en famille.',
    'peugeot-308' => 'Compacte moderne au grand écran numérique, confortable et sobre sur l’autoroute Fès–Rabat.',
    'renault-twingo-e-tech' => 'Petite citadine 100 % électrique, très facile à garer dans les rues étroites autour de la médina.',
    'abarth-595' => 'Petite sportive de 165 ch, vive et amusante, pour une journée de route vers Ifrane et le Moyen Atlas.',
    'renault-talisman' => 'Grande berline confortable, avec un grand coffre, pour les longs trajets en famille ou pour le travail.',
    'bmw-serie-7' => 'Grande berline de luxe, très silencieuse, avec sièges arrière spacieux : idéale pour un mariage ou un invité important.',
    'toyota-highlander' => 'Grand SUV hybride à 7 places, avec trois rangées de sièges, pour les familles nombreuses.',
    'toyota-crown-signia' => 'SUV hybride haut de gamme, silencieux et confortable, avec un grand coffre.',
    'renault-trafic' => 'Minibus de 9 places avec beaucoup de place pour les bagages, pour les familles, les groupes et les mariages.',
    'ford-vedette-cabriolet' => 'Cabriolet de collection des années 1950, décoré de fleurs et de rubans pour la sortie des mariés.',
    'mercedes-amg-gt-roadster' => 'Roadster sportif à moteur V8, capote en toile : pour une grande occasion ou une belle journée de route.',
    'peugeot-e-208' => 'Citadine 100 % électrique, silencieuse et vive, avec environ 400 km d’autonomie : idéale pour Rabat et ses environs.',
    'toyota-corolla-touring-sports' => 'Break hybride, très sobre en ville, avec un grand coffre pour les valises de toute la famille.',
    'citroen-spacetourer' => 'Grand van 8 places, confortable pour les familles et les groupes, avec de la place pour tous les bagages.',
    'hyundai-santa-fe' => 'Grand SUV hybride à 7 places, spacieux et très bien équipé, pour les voyages en famille.',
    'ram-1500-trx-mammoth' => '4×4 géant à 5 places et moteur V8 de plus de 1 000 ch, pour les pistes, la montagne et les grandes occasions.',
    'yamaha-nmax-125' => 'Scooter urbain de 125 cm³, sobre et maniable, avec un coffre sous la selle.',
    'honda-pcx-125' => 'Scooter urbain de 125 cm³, économique et confortable pour la ville.',
    'yamaha-tmax' => 'Maxi-scooter bicylindre de 562 cm³, à l’aise sur la route et l’autoroute.',
    'yamaha-mt-07' => 'Moto routière (roadster) bicylindre de 689 cm³, légère et vive.',
    'honda-africa-twin' => 'Trail bicylindre de 1 084 cm³, pour les longs voyages sur route et sur piste.',
    'bmw-r-1250-gs' => 'Trail à moteur boxer de 1 254 cm³, confortable pour voyager à deux, avec bagages.',
    'vespa-150-classic' => 'Scooter italien des années 1960, moteur deux-temps de 150 cm³ et boîte de vitesses à la poignée.',
    'honda-cb750-four' => 'Moto de 1969 à quatre cylindres (736 cm³), l’une des premières grandes motos japonaises.',
    'bmw-r-75-5' => 'Moto allemande de 1969 à 1973, moteur boxer de 745 cm³, connue pour sa solidité.',
    'cfmoto-cforce-1000-touring' => 'Quad à deux places de 963 cm³ (bicylindre en V), transmission intégrale et direction assistée, avec dossier passager pour les longues balades.',
    'peugeot-speedfight-125' => 'Le Speedfight, scooter sportif de 125 cm³, facile et économique, pour la ville et le bord de mer. Permis B (ou A1) suffisant.',
    'honda-monkey-125' => 'Petite moto de 125 cm³ au style rétro, basse et amusante, pour se balader en ville.',
    'benelli-tnt-125' => 'Petite roadster de 125 cm³, légère et maniable, pour la ville.',
    'kawasaki-klx-300' => 'Moto tout-terrain de 300 cm³ pour les pistes et le sable, avec un guide. Permis moto demandé.',
    'vespa-primavera' => 'Le scooter italien moderne, élégant et facile, pour la corniche et le centre-ville.',
    'sym-jet-x-125' => 'Scooter de 125 cm³ confortable, avec un grand coffre sous la selle, pour la ville.',
    'honda-gold-wing' => 'Grande moto de voyage à six cylindres, avec coffres et dossier passager : le grand confort à deux.',
    'yamaha-tracer-9-gt' => 'Moto routière de 890 cm³ avec valises latérales, pour les longues routes vers l’Atlas et le désert. Permis moto demandé.',
    'yamaha-yz450f' => 'Moto de cross de 450 cm³, pour pilotes expérimentés, sur circuit ou piste, avec un guide.',
    'honda-cbr250rr' => 'Moto sportive carénée de 250 cm³, pour la route : position sportive, freins à disque avant et arrière. Permis moto demandé.',
    'yamaha-yfz50' => 'Mini quad sport de 49 cm³ pour enfants, dès 6 ans environ : vitesse bridée, coupe-circuit au guidon. Avec casque et sous la surveillance d’un adulte.',
    'honda-crf50f' => 'Mini moto tout-terrain de 50 cm³ pour enfants, dès 7 ans environ : freins à disque, vitesse bridée. Avec casque, gants et sous la surveillance d’un adulte.',
    'kerox-mini-quad' => 'Mini quad pour enfants, à partir de 6 ans environ : vitesse bridée, coupe-circuit au guidon, porte-bagages avant et arrière. À utiliser avec casque et sous la surveillance d’un adulte.',
    'yamaha-grizzly-700' => 'Quad de 686 cm³ à transmission intégrale, pour les pistes, le sable et les cailloux.',
    'polaris-sportsman-570' => 'Quad de 567 cm³ à transmission intégrale, stable et confortable pour les balades.',
    'can-am-outlander-570' => 'Quad de 570 cm³ à transmission intégrale, puissant dans le sable.',
    'polaris-sportsman-110' => 'Petit quad utilitaire pour enfants dès 10 ans, avec porte-bagages et vitesse bridée. Avec casque et sous la surveillance d’un adulte.',
    'honda-trx90x' => 'Quad de 90 cm³ pour enfants dès 10 ans, facile à conduire, avec un moniteur et un casque.',
    'suzuki-lt-z50' => 'Mini quad de 49 cm³ pour les plus petits, dès 6 ans : vitesse bridée, coupe-circuit, toujours avec un adulte.',
    'yamaha-raptor-110' => 'Quad sportif de 110 cm³ pour les jeunes de 12 à 16 ans, avec un moniteur dans les dunes.',
    'kawasaki-klx110r' => 'Petite moto tout-terrain de 110 cm³ pour enfants dès 8 ans, avec casque, gants et un moniteur.',
    'polaris-rzr-170' => 'Buggy à deux places pour les jeunes dès 10 ans : arceau, ceintures, filets de protection et vitesse bridée. Toujours avec un adulte.',
    'kawasaki-kfx-450r' => 'Quad sportif de 449 cm³, léger et vif, pour pilotes habitués aux dunes, avec un guide.',
    'yamaha-raptor-700r' => 'Le grand quad sportif de Yamaha, 686 cm³, pour les dunes et les pistes rapides, avec un guide.',
    'cfmoto-cforce-450-touring' => 'Quad à deux places de 400 cm³ avec dossier passager, pour une balade en duo.',
    'suzuki-kingquad-400' => 'Quad 4x4 de 376 cm³, simple et robuste, pour les pistes et les palmeraies.',
    'cfmoto-cforce-1000' => 'Grand quad de 963 cm³ à transmission intégrale et direction assistée, pour les pistes difficiles.',
    'can-am-defender' => 'Véhicule tout-terrain à trois places côte à côte, avec benne arrière, pour les pistes et les oasis.',
    'polaris-ranger-ev' => 'Véhicule tout-terrain électrique à deux places, silencieux, avec benne arrière : idéal pour la lagune et les plages.',
    'can-am-maverick-x3' => 'Buggy de sport à deux places, 200 ch, longues suspensions : le roi des dunes, toujours avec un guide.',
    'mercedes-300sl' => 'Coupé des années 1950 à six cylindres de 3 litres, célèbre pour ses portes « papillon » qui s’ouvrent vers le haut.',
    'mercedes-280sl' => 'Cabriolet des années 1960 à six cylindres, surnommé « Pagode » pour la forme de son toit.',
    'mercedes-240d' => 'Berline diesel robuste des années 1970 et 1980, longtemps le grand taxi des routes marocaines.',
    'citroen-2cv' => 'Petite voiture populaire produite de 1948 à 1990, bicylindre refroidi par air et toit en toile qui s’ouvre.',
    'peugeot-404' => 'Berline des années 1960, moteur de 1 618 cm³, réputée increvable.',
    'peugeot-404-coupe' => 'Version coupé de la 404, dessinée par Pininfarina, plus rare et plus élégante.',
    'renault-4l' => 'Petite voiture familiale des années 1960 à 1990, avec un grand hayon arrière, simple et pratique.',
    'volkswagen-coccinelle' => 'Voiture populaire allemande, moteur à l’arrière refroidi par air, à la forme ronde reconnaissable.',
    'cadillac-eldorado' => 'Grande voiture de luxe américaine à moteur V8, très demandée pour les mariages.',
    'land-rover-series-iii' => 'Tout-terrain britannique des années 1970 et 1980, simple et robuste.',
    'toyota-yaris' => 'Citadine hybride qui consomme très peu, facile à garer, idéale pour la ville et les petits trajets.',
    'peugeot-traveller' => 'Grand monospace 9 places à portes coulissantes, pour les familles, les groupes et les transferts aéroport.',
    'bmw-serie-5' => 'Grande berline hybride rechargeable, confortable et silencieuse, pour les rendez-vous d’affaires et l’autoroute.',
    'audi-a6' => 'Grande berline élégante au long capot, très calme sur l’autoroute, pour les déplacements professionnels.',
    'mercedes-gle' => 'Grand SUV de luxe 7 places, spacieux et confortable, pour la famille et les longs voyages.',
    'mercedes-gle-coupe' => 'SUV coupé AMG sportif et puissant, à la ligne fuyante, pour arriver avec style.',
    'mercedes-classe-v' => 'Van de luxe 7 places, sièges en cuir face à face, pour les transferts VIP, les mariages et les familles.',
    'mercedes-classe-v-exclusive' => 'Classe V nouvelle génération, grande calandre chromée et salon arrière en cuir, pour les transferts VIP.',
    'mercedes-classe-s' => 'Grande limousine de prestige, la voiture de mariage par excellence. Livrée décorée de fleurs pour le cortège.',
    'mercedes-amg-s-63' => 'Classe S en version AMG, très puissante. Livrée décorée pour le mariage : bouquet de fleurs et nounours.',
];

/** Types de carrosserie (voitures hors catalogue). */
const CAR_BODY_STYLES = [
    'mini' => 'Petite citadine', 'hatch' => 'Citadine 5 portes', 'sedan' => 'Berline', 'fastback' => 'Berline fastback',
    'suv' => 'SUV', 'mpv' => 'Monospace 7 places', 'utility' => 'Fourgonnette', 'pickup' => 'Pick-up', 'offroad' => '4×4',
    'scooter' => 'Scooter', 'motorcycle' => 'Moto', 'quad' => 'Quad',
    'cabrio' => 'Cabriolet', 'campervan' => 'Van aménagé', 'minibus' => 'Minibus 9 places',
];

/** Familles de couleurs, pour le filtre client et les voitures hors catalogue. */
const CAR_COLOR_FAMILIES = [
    'white' => ['Blanc', '#eeeeec'], 'black' => ['Noir', '#16171a'], 'grey' => ['Gris', '#6b6f73'], 'silver' => ['Argent', '#b5b7ba'],
    'blue' => ['Bleu', '#1f4f8f'], 'red' => ['Rouge', '#a3121c'], 'orange' => ['Orange', '#c75a1c'], 'yellow' => ['Jaune', '#e8b51f'],
    'green' => ['Vert', '#2f5d44'], 'brown' => ['Marron', '#7a4a33'], 'beige' => ['Beige', '#cdbb98'],
];

/* Palettes partagées par plusieurs modèles d'une même marque */
const CAR_PALETTE_DACIA = [
    ['Blanc Glacier', '#e9eaeb', 'white'], ['Gris Moonstone', '#b8b8b2', 'silver'], ['Gris Comète', '#6f7375', 'grey'],
    ['Noir Nacré', '#1a1b1e', 'black'], ['Bleu Iron', '#2b4a6a', 'blue'], ['Rouge Fusion', '#8d1a1d', 'red'],
];
const CAR_PALETTE_PEUGEOT = [
    ['Blanc Banquise', '#e8e8e6', 'white'], ['Gris Platinium', '#a9abac', 'silver'], ['Gris Artense', '#6d7174', 'grey'],
    ['Noir Perla Nera', '#17181a', 'black'], ['Bleu Vertigo', '#1d3f8a', 'blue'],
];
const CAR_PALETTE_TESLA = [
    ['Blanc Nacré Multicouche', '#eceeec', 'white'], ['Quicksilver', '#a9acae', 'silver'], ['Gris Stealth', '#3b3e42', 'grey'],
    ['Noir Diamant', '#0e0f11', 'black'], ['Bleu Outremer Métallisé', '#1f3c6e', 'blue'], ['Rouge Ultra Red', '#a3101c', 'red'],
];

/** Voitures anciennes : souvent repeintes, la couleur est donc décrite simplement. */
const CAR_PALETTE_CLASSIC = [
    ['Blanc', '#eeeeec', 'white'], ['Crème', '#e9dfc4', 'beige'], ['Noir', '#16171a', 'black'], ['Rouge', '#a3121c', 'red'],
    ['Bleu ciel', '#7fb0d6', 'blue'], ['Bleu marine', '#1f2f55', 'blue'], ['Vert d’eau', '#9cc7b1', 'green'],
    ['Vert anglais', '#28392f', 'green'], ['Jaune', '#e8b51f', 'yellow'], ['Beige sable', '#cdbb98', 'beige'],
    ['Gris', '#7d8085', 'grey'], ['Gris argent', '#b5b7ba', 'silver'], ['Bordeaux et noir', '#7a1f2b', 'red', '#16171a'],
    ['Bleu gris', '#5f8199', 'blue'],
];

/**
 * Modèles : clé => [marque, modèle, carrosserie, catégorie, places, carburant habituel, boîte habituelle, teintes].
 * Catégorie, places, carburant et boîte sont des valeurs proposées : l'agence les ajuste à sa voiture.
 */
const CAR_CATALOG = [
    // Marques les plus louées au Maroc
    'dacia-sandero' => ['Dacia', 'Sandero', 'hatch', 'city', 5, 'diesel', 'manual', CAR_PALETTE_DACIA],
    'dacia-sandero-stepway' => ['Dacia', 'Sandero Stepway', 'hatch', 'city', 5, 'diesel', 'manual',
        [['Orange Arizona', '#c2581a', 'orange'], ...CAR_PALETTE_DACIA]],
    'dacia-logan' => ['Dacia', 'Logan', 'sedan', 'sedan', 5, 'diesel', 'manual', CAR_PALETTE_DACIA],
    'dacia-duster' => ['Dacia', 'Duster', 'suv', 'suv', 5, 'diesel', 'manual',
        [['Blanc Glacier', '#e9eaeb', 'white'], ['Gris Platine', '#a8aaab', 'silver'], ['Gris Comète', '#6f7375', 'grey'],
         ['Gris Highland', '#5a5e5b', 'grey'], ['Noir Nacré', '#1a1b1e', 'black'], ['Bleu Iron', '#2b4a6a', 'blue'],
         ['Orange Arizona', '#c2581a', 'orange'], ['Gris Schiste', '#b4afa3', 'beige'], ['Vert Kaki', '#5c6450', 'green']]],
    'dacia-jogger' => ['Dacia', 'Jogger', 'mpv', 'van', 7, 'diesel', 'manual',
        [['Brun Terracotta', '#8b4b33', 'brown'], ...CAR_PALETTE_DACIA]],
    'renault-clio' => ['Renault', 'Clio', 'hatch', 'city', 5, 'diesel', 'manual',
        [['Blanc Glacier', '#e9eaeb', 'white'], ['Gris Platine', '#a8aaab', 'silver'], ['Gris Titanium', '#5f6366', 'grey'],
         ['Noir Étoilé', '#16171a', 'black'], ['Bleu Iron', '#2b4a6a', 'blue'], ['Rouge Flamme', '#a3121c', 'red'],
         ['Orange Valencia', '#d0601e', 'orange'], ['Bleu Céladon', '#5fb3c6', 'blue'], ['Gris Cassiopée', '#a59f97', 'silver']]],
    'renault-kangoo-van' => ['Renault', 'Kangoo Van', 'utility', 'utility', 2, 'diesel', 'manual',
        [['Blanc Glacier', '#e9eaeb', 'white'], ['Gris Urban', '#8c9093', 'grey'], ['Gris Highland', '#5a5e5b', 'grey'],
         ['Noir Étoilé', '#16171a', 'black']]],
    'peugeot-208' => ['Peugeot', '208', 'hatch', 'city', 5, 'petrol', 'manual',
        [...CAR_PALETTE_PEUGEOT, ['Jaune Faro', '#e9b520', 'yellow'], ['Rouge Elixir', '#8a0d1c', 'red']]],
    'peugeot-2008' => ['Peugeot', '2008', 'suv', 'suv', 5, 'diesel', 'automatic',
        [...CAR_PALETTE_PEUGEOT, ['Orange Fusion', '#c2501d', 'orange'], ['Rouge Elixir', '#8a0d1c', 'red']]],
    'hyundai-i10' => ['Hyundai', 'i10', 'mini', 'city', 4, 'petrol', 'manual',
        [['Polar White', '#f2f2f0', 'white'], ['Sleek Silver', '#b7b9bb', 'silver'], ['Phantom Black', '#18191b', 'black'],
         ['Dragon Red', '#a3141c', 'red'], ['Aqua Turquoise', '#2a9fa6', 'blue']]],
    'hyundai-accent' => ['Hyundai', 'Accent', 'sedan', 'sedan', 5, 'diesel', 'manual',
        [['Polar White', '#f2f2f0', 'white'], ['Typhoon Silver', '#b8babc', 'silver'], ['Phantom Black', '#18191b', 'black'],
         ['Fiery Red', '#b0151b', 'red']]],
    'hyundai-tucson' => ['Hyundai', 'Tucson', 'suv', 'suv', 5, 'diesel', 'automatic',
        [['Polar White', '#f2f2f0', 'white'], ['Shimmering Silver', '#b3b5b7', 'silver'], ['Amazon Grey', '#5b6064', 'grey'],
         ['Phantom Black', '#18191b', 'black'], ['Intense Blue', '#1c3561', 'blue'], ['Engine Red', '#8b1a1f', 'red'],
         ['Ecotronic Grey', '#5c6a60', 'green']]],
    'hyundai-santa-fe' => ['Hyundai', 'Santa Fe', 'suv', 'suv', 7, 'hybrid', 'automatic',
        [['Creamy White', '#efeee9', 'white'], ['Phantom Black', '#18191b', 'black']]],
    'peugeot-308' => ['Peugeot', '308', 'hatch', 'sedan', 5, 'hybrid', 'automatic',
        [['Vert Avatar', '#0e6f6c', 'green'], ...CAR_PALETTE_PEUGEOT]],
    'renault-twingo-e-tech' => ['Renault', 'Twingo E-Tech électrique', 'mini', 'city', 4, 'electric', 'automatic',
        [['Vert Émeraude', '#1d7a3f', 'green'], ['Blanc Glacier', '#e9eaeb', 'white']]],
    'abarth-595' => ['Abarth', '595', 'mini', 'city', 4, 'petrol', 'manual',
        [['Gris Campovolo', '#a9adb0', 'grey'], ['Rouge Abarth', '#b3121e', 'red']]],
    'renault-talisman' => ['Renault', 'Talisman', 'sedan', 'sedan', 5, 'diesel', 'automatic',
        [['Gris Titanium', '#5f6366', 'grey'], ['Noir Étoilé', '#16171a', 'black']]],
    'bmw-serie-7' => ['BMW', 'Série 7', 'sedan', 'luxury', 5, 'petrol', 'automatic',
        [['Gris Bernina', '#8a8c8e', 'grey'], ['Noir Saphir', '#141518', 'black']]],
    'toyota-highlander' => ['Toyota', 'Highlander', 'suv', 'suv', 7, 'hybrid', 'automatic',
        [['Cypress Green', '#2f4a3c', 'green'], ['Blanc Pur', '#f3f3f1', 'white']]],
    'toyota-crown-signia' => ['Toyota', 'Crown Signia', 'suv', 'suv', 5, 'hybrid', 'automatic',
        [['Heavy Metal', '#4b5663', 'grey']]],
    'renault-trafic' => ['Renault', 'Trafic', 'minibus', 'van', 9, 'diesel', 'manual',
        [['Noir Étoilé', '#16171a', 'black'], ['Blanc Glacier', '#e9eaeb', 'white']]],
    'ford-vedette-cabriolet' => ['Ford', 'Vedette cabriolet', 'cabrio', 'classic', 4, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'mercedes-amg-gt-roadster' => ['Mercedes-Benz', 'AMG GT Roadster', 'cabrio', 'luxury', 2, 'petrol', 'automatic',
        [['Blanc Diamant', '#f1f0ec', 'white']]],
    'peugeot-e-208' => ['Peugeot', 'e-208', 'hatch', 'city', 5, 'electric', 'automatic',
        [['Vert Agueda', '#b5c51e', 'green'], ...CAR_PALETTE_PEUGEOT]],
    'toyota-corolla-touring-sports' => ['Toyota', 'Corolla Touring Sports', 'hatch', 'sedan', 5, 'hybrid', 'automatic',
        [['Rouge Carmin, toit Noir', '#7d0f1d', 'red', '#16171a'], ['Blanc Pur', '#f3f3f1', 'white']]],
    'citroen-spacetourer' => ['Citroën', 'SpaceTourer', 'minibus', 'van', 8, 'diesel', 'automatic',
        [['Gris Platinium', '#9b9da0', 'silver'], ['Noir Perla Nera', '#17181a', 'black'], ['Gris Acier', '#8a8985', 'grey']]],
    'renault-5-e-tech' => ['Renault', '5 E-Tech électrique', 'hatch', 'city', 5, 'electric', 'automatic',
        [['Jaune Pop', '#f2c418', 'yellow', '#16171a']]],
    'renault-twingo' => ['Renault', 'Twingo', 'mini', 'city', 4, 'petrol', 'manual',
        [['Orange Valencia', '#e08a1e', 'orange']]],
    'citroen-e-c3' => ['Citroën', 'ë-C3 électrique', 'suv', 'city', 5, 'electric', 'automatic',
        [['Bleu Calvi, toit Blanc', '#8fb3cf', 'blue', '#f2f2f0']]],
    'kia-ev9' => ['Kia', 'EV9', 'suv', 'suv', 7, 'electric', 'automatic',
        [['Pebble Gray', '#b9b8b2', 'silver']]],
    'jeep-wrangler-rubicon' => ['Jeep', 'Wrangler Rubicon', 'offroad', '4x4', 5, 'petrol', 'automatic',
        [['Sting-Gray', '#5d6062', 'grey']]],
    'renault-espace' => ['Renault', 'Espace', 'suv', 'suv', 7, 'hybrid', 'automatic',
        [['Bleu Nocturne', '#1e2a5e', 'blue']]],
    'toyota-land-cruiser-250' => ['Toyota', 'Land Cruiser 250', 'offroad', '4x4', 7, 'diesel', 'automatic',
        [['Ice Cap', '#eeeeea', 'white'], ['Meteor Shower', '#8d8f8f', 'silver'], ['Underground', '#3a3c3f', 'grey']]],
    'mitsubishi-destinator' => ['Mitsubishi', 'Destinator', 'suv', 'suv', 7, 'petrol', 'automatic',
        [['Bronze Cuivré', '#7a4a33', 'brown']]],
    'mitsubishi-pajero-sport' => ['Mitsubishi', 'Pajero Sport', 'offroad', '4x4', 7, 'diesel', 'automatic',
        [['Sterling Silver', '#a9abad', 'silver'], ['Red Diamond', '#a3141c', 'red']]],
    'peugeot-landtrek' => ['Peugeot', 'Landtrek', 'pickup', '4x4', 5, 'diesel', 'manual',
        [['Vert Olive', '#5e6a1f', 'green'], ['Vert Kaki', '#5b5d22', 'green']]],
    'foton-tunland' => ['Foton', 'Tunland', 'pickup', '4x4', 5, 'diesel', 'automatic',
        [['Bleu Électrique', '#1f5fd0', 'blue']]],
    'changan-kaicene-f70' => ['Changan', 'Kaicene F70', 'pickup', '4x4', 5, 'diesel', 'manual',
        [['Bleu Acier', '#5a6f8c', 'blue']]],
    'jeep-wrangler-tente' => ['Jeep', 'Wrangler avec tente de toit', 'offroad', '4x4', 4, 'petrol', 'automatic',
        [['Bright White', '#f1f1ef', 'white']]],
    'ford-ranger-raptor' => ['Ford', 'Ranger Raptor', 'pickup', '4x4', 5, 'petrol', 'automatic',
        [['Shadow Black', '#16171a', 'black']]],
    'toyota-hilux-raid' => ['Toyota', 'Hilux préparé raid', 'pickup', '4x4', 5, 'diesel', 'automatic',
        [['Attitude Black', '#1a1a1b', 'black']]],
    'jeep-wrangler' => ['Jeep', 'Wrangler Sahara', 'offroad', '4x4', 5, 'hybrid', 'automatic',
        [['Sarge Green', '#4b5a3c', 'green']]],
    'dacia-duster-4x4' => ['Dacia', 'Duster 4×4', 'suv', 'suv', 5, 'diesel', 'manual',
        [['Gris Schiste', '#b4afa3', 'beige']]],
    'mercedes-sprinter-amenage' => ['Mercedes-Benz', 'Sprinter aménagé', 'campervan', 'van', 4, 'diesel', 'automatic',
        [['Gris Sélénite', '#6e7880', 'grey']]],
    'renault-trafic-spacenomad' => ['Renault', 'Trafic SpaceNomad', 'campervan', 'van', 4, 'diesel', 'manual',
        [['Gris Platine', '#a8aaab', 'silver']]],
    'hyundai-inster' => ['Hyundai', 'Inster électrique', 'suv', 'city', 4, 'electric', 'automatic',
        [['Tomboy Khaki', '#9aa48a', 'green']]],
    'honda-e' => ['Honda', 'e', 'hatch', 'city', 4, 'electric', 'automatic',
        [['Crystal Blue', '#1f5bbf', 'blue', '#16171a']]],
    'renault-4-e-tech' => ['Renault', '4 E-Tech électrique', 'suv', 'city', 5, 'electric', 'automatic',
        [['Bleu Pastel', '#a9c3d9', 'blue', '#16171a']]],
    'toyota-urban-cruiser-ev' => ['Toyota', 'Urban Cruiser électrique', 'suv', 'suv', 5, 'electric', 'automatic',
        [['Platinum White', '#eeeeec', 'white', '#16171a']]],
    'cupra-ateca' => ['Cupra', 'Ateca', 'suv', 'suv', 5, 'petrol', 'automatic',
        [['Midnight Black', '#121314', 'black']]],
    'mercedes-classe-c-electrique' => ['Mercedes-Benz', 'Classe C électrique', 'sedan', 'luxury', 5, 'electric', 'automatic',
        [['Blanc Polaire', '#f1f1ef', 'white']]],
    'bmw-serie-3' => ['BMW', 'Série 3', 'sedan', 'luxury', 5, 'petrol', 'automatic',
        [['Gris Dravit', '#5b5e60', 'grey']]],
    'hymer-sydney-gt60' => ['Hymer', 'Sydney GT60 (Fiat Ducato)', 'campervan', 'van', 4, 'diesel', 'manual',
        [['Argent', '#c3c5c6', 'silver']]],
    'fiat-ducato-toit-relevable' => ['Fiat', 'Ducato aménagé à toit relevable', 'campervan', 'van', 4, 'diesel', 'manual',
        [['Gris Alu', '#c8cbcd', 'silver']]],
    'audi-a1-sportback' => ['Audi', 'A1 Sportback', 'hatch', 'city', 5, 'petrol', 'automatic',
        [['Gris Chronos', '#6e6c68', 'grey']]],
    'citroen-c3' => ['Citroën', 'C3', 'hatch', 'city', 5, 'petrol', 'manual',
        [['Gris Platinium', '#9b9da0', 'silver', '#16171a']]],
    'ford-bronco-sport' => ['Ford', 'Bronco Sport', 'suv', '4x4', 5, 'petrol', 'automatic',
        [['Oxford White', '#f1f1ef', 'white', '#16171a']]],
    'mahindra-thar' => ['Mahindra', 'Thar', 'offroad', '4x4', 4, 'diesel', 'manual',
        [['Red Rage', '#8d1520', 'red', '#16171a']]],
    'geely-coolray' => ['Geely', 'Coolray', 'suv', 'suv', 5, 'petrol', 'automatic',
        [['Gris Galaxie', '#c4c6c7', 'silver']]],
    'jeep-wrangler-unlimited' => ['Jeep', 'Wrangler Unlimited', 'offroad', '4x4', 5, 'diesel', 'automatic',
        [['Bright White', '#f1f1ef', 'white']]],
    'jeep-wrangler-tj' => ['Jeep', 'Wrangler TJ', 'offroad', 'classic', 4, 'petrol', 'manual',
        [['Noir', '#16171a', 'black']]],
    'bmw-i7' => ['BMW', 'i7', 'sedan', 'luxury', 5, 'electric', 'automatic',
        [['Oxide Grey', '#7d7f78', 'grey']]],
    'mercedes-classe-a-berline' => ['Mercedes-Benz', 'Classe A berline', 'sedan', 'sedan', 5, 'petrol', 'automatic',
        [['Argent Iridium', '#b8babc', 'silver']]],
    'ram-1500-trx-mammoth' => ['Ram', '1500 TRX Mammoth', 'offroad', '4x4', 5, 'petrol', 'automatic',
        [['Hydro Blue', '#1f7fc4', 'blue']]],
    'kia-picanto' => ['Kia', 'Picanto', 'mini', 'city', 4, 'petrol', 'manual',
        [['Clear White', '#f3f3f1', 'white'], ['Sparkling Silver', '#b5b7b9', 'silver'], ['Aurora Black', '#16171a', 'black'],
         ['Signal Red', '#b5141b', 'red'], ['Adventurous Green', '#7d9089', 'green']]],
    'volkswagen-polo' => ['Volkswagen', 'Polo', 'hatch', 'city', 5, 'petrol', 'manual',
        [['Pure White', '#f2f2f0', 'white'], ['Reflex Silver', '#b4b6b8', 'silver'], ['Smoke Grey', '#5c6164', 'grey'],
         ['Deep Black Pearl', '#16171a', 'black'], ['Reef Blue', '#2a62a0', 'blue'], ['Kings Red', '#a00f1a', 'red']]],
    // Marques internationales
    'ford-puma' => ['Ford', 'Puma', 'suv', 'suv', 5, 'petrol', 'automatic',
        [['Frozen White', '#eef0ef', 'white'], ['Solar Silver', '#b6b8ba', 'silver'], ['Magnetic Grey', '#4e5357', 'grey'],
         ['Agate Black', '#15171a', 'black'], ['Desert Island Blue', '#2b5d86', 'blue'], ['Lucid Red', '#8e1622', 'red']]],
    'ford-ranger' => ['Ford', 'Ranger', 'pickup', '4x4', 5, 'diesel', 'automatic',
        [['Frozen White', '#eef0ef', 'white'], ['Conquer Grey', '#6d6e69', 'grey'], ['Meteor Grey', '#4b4f53', 'grey'],
         ['Agate Black', '#15171a', 'black'], ['Blue Lightning', '#1e5aa8', 'blue']]],
    'toyota-hilux' => ['Toyota', 'Hilux', 'pickup', '4x4', 5, 'diesel', 'manual',
        [['Super White', '#f2f2f0', 'white'], ['Silver Metallic', '#b8b9bb', 'silver'], ['Grey Metallic', '#616568', 'grey'],
         ['Attitude Black', '#1a1a1b', 'black'], ['Emotional Red', '#8d1218', 'red']]],
    'toyota-land-cruiser-prado' => ['Toyota', 'Land Cruiser Prado', 'offroad', '4x4', 7, 'diesel', 'automatic',
        [['White Pearl', '#eeece6', 'white'], ['Silver Metallic', '#b8b9bb', 'silver'], ['Sand', '#9d978b', 'beige'],
         ['Attitude Black', '#1a1a1b', 'black'], ['Heritage Blue', '#6d8aa0', 'blue']]],
    'toyota-yaris-cross' => ['Toyota', 'Yaris Cross', 'suv', 'suv', 5, 'hybrid', 'automatic',
        [['Pure White', '#f0f0ee', 'white'], ['Silver Metallic', '#b8b9bb', 'silver'], ['Grey Metallic', '#616568', 'grey'],
         ['Bronze, toit Noir', '#8a5a3c', 'brown', '#16171a'], ['Juniper Blue, toit Noir', '#2f4a5c', 'blue', '#16171a'],
         ['Rouge Tokyo, toit Noir', '#9e1520', 'red', '#16171a']]],
    'ford-bronco' => ['Ford', 'Bronco', 'offroad', '4x4', 5, 'petrol', 'automatic',
        [['Oxford White', '#efefec', 'white'], ['Cactus Gray', '#7d8279', 'grey'], ['Shadow Black', '#141518', 'black'],
         ['Velocity Blue', '#1f5aa0', 'blue'], ['Hot Pepper Red', '#8f3b26', 'red'], ['Eruption Green', '#3e5546', 'green']]],
    'land-rover-range-rover-evoque' => ['Land Rover', 'Range Rover Evoque', 'suv', 'luxury', 5, 'diesel', 'automatic',
        [['Fuji White', '#eeeeeb', 'white'], ['Fuji White, toit Santorini Black', '#eeeeeb', 'white', '#15161a'],
         ['Firenze Red, toit Fuji White', '#a5101b', 'red', '#eeeeeb'], ['Indus Silver', '#a9abad', 'silver'],
         ['Santorini Black', '#15161a', 'black'], ['Bleu Tribeca', '#3f5d72', 'blue'], ['Carpathian Grey', '#4e5256', 'grey'],
         ['Firenze Red, toit Noir', '#b3121e', 'red', '#15161a'], ['Bleu Byron', '#6d8296', 'blue']]],
    'land-rover-range-rover' => ['Land Rover', 'Range Rover', 'suv', 'luxury', 5, 'diesel', 'automatic',
        [['Fuji White', '#eeeeeb', 'white'], ['Batumi Gold', '#b39a7a', 'beige'], ['Carpathian Grey', '#4e5256', 'grey'],
         ['Santorini Black', '#15161a', 'black'], ['Belgravia Green', '#28392f', 'green']]],
    'tesla-model-3' => ['Tesla', 'Model 3', 'fastback', 'luxury', 5, 'electric', 'automatic', CAR_PALETTE_TESLA],
    'tesla-model-y' => ['Tesla', 'Model Y', 'suv', 'luxury', 5, 'electric', 'automatic', CAR_PALETTE_TESLA],
    'mercedes-classe-c' => ['Mercedes-Benz', 'Classe C', 'sedan', 'luxury', 5, 'diesel', 'automatic',
        [['Blanc Polaire', '#f2f2f1', 'white'], ['Argent Iridium', '#a7a9ab', 'silver'], ['Gris Graphite', '#4d5154', 'grey'],
         ['Noir Obsidienne', '#141517', 'black'], ['Bleu Spectral', '#1e3a69', 'blue']]],    // Voitures anciennes, de collection : mariages, tournages, séances photo, balades
    'renault-4l' => ['Renault', '4L', 'hatch', 'classic', 4, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'citroen-2cv' => ['Citroën', '2CV', 'hatch', 'classic', 4, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'volkswagen-coccinelle' => ['Volkswagen', 'Coccinelle', 'mini', 'classic', 4, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'mercedes-240d' => ['Mercedes-Benz', '240 D', 'sedan', 'classic', 5, 'diesel', 'manual', CAR_PALETTE_CLASSIC],
    'mercedes-280sl' => ['Mercedes-Benz', '280 SL Pagode', 'sedan', 'classic', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'mercedes-300sl' => ['Mercedes-Benz', '300 SL « Papillon »', 'fastback', 'classic', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'peugeot-404' => ['Peugeot', '404', 'sedan', 'classic', 5, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'peugeot-404-coupe' => ['Peugeot', '404 Coupé', 'sedan', 'classic', 4, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    // Motos et scooters
    'yamaha-nmax-125' => ['Yamaha', 'NMAX 125', 'scooter', 'scooter', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'honda-pcx-125' => ['Honda', 'PCX 125', 'scooter', 'scooter', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'yamaha-tmax' => ['Yamaha', 'TMAX 560', 'scooter', 'scooter', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'yamaha-mt-07' => ['Yamaha', 'MT-07', 'motorcycle', 'motorcycle', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'honda-africa-twin' => ['Honda', 'Africa Twin', 'motorcycle', 'motorcycle', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'bmw-r-1250-gs' => ['BMW', 'R 1250 GS', 'motorcycle', 'motorcycle', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    // Motos et scooters anciens, de collection
    'vespa-150-classic' => ['Vespa', '150 (années 1960)', 'scooter', 'classic', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'honda-cb750-four' => ['Honda', 'CB750 Four', 'motorcycle', 'classic', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'bmw-r-75-5' => ['BMW', 'R 75/5', 'motorcycle', 'classic', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    // Quads
    'cfmoto-cforce-1000-touring' => ['CFMOTO', 'CFORCE 1000 Touring', 'quad', 'quad', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'honda-cbr250rr' => ['Honda', 'CBR250RR', 'motorcycle', 'motorcycle', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'peugeot-speedfight-125' => ['Peugeot', 'Speedfight 125', 'scooter', 'scooter', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'honda-monkey-125' => ['Honda', 'Monkey 125', 'motorcycle', 'motorcycle', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'benelli-tnt-125' => ['Benelli', 'TNT 125', 'motorcycle', 'motorcycle', 2, 'petrol', 'manual', [['Blanc et rouge', '#eeeeec', 'white', '#a3121c']]],
    'kawasaki-klx-300' => ['Kawasaki', 'KLX 300', 'motorcycle', 'motorcycle', 1, 'petrol', 'manual', [['Noir et vert', '#1d1f1f', 'black', '#9bd31c']]],
    'vespa-primavera' => ['Vespa', 'Primavera 125', 'scooter', 'scooter', 2, 'petrol', 'automatic', [['Bleu Énergie', '#1f3a8a', 'blue']]],
    'sym-jet-x-125' => ['SYM', 'Jet X 125', 'scooter', 'scooter', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'honda-gold-wing' => ['Honda', 'Gold Wing Tour', 'motorcycle', 'motorcycle', 2, 'petrol', 'automatic', [['Or Champagne', '#c9b27c', 'beige']]],
    'yamaha-tracer-9-gt' => ['Yamaha', 'Tracer 9 GT', 'motorcycle', 'motorcycle', 2, 'petrol', 'manual', CAR_PALETTE_CLASSIC],
    'yamaha-yz450f' => ['Yamaha', 'YZ450F', 'motorcycle', 'motorcycle', 1, 'petrol', 'manual', [['Bleu Yamaha', '#1f3fa3', 'blue']]],
    'yamaha-yfz50' => ['Yamaha', 'YFZ50', 'quad', 'kids', 1, 'petrol', 'automatic', [['Bleu roi', '#1f4fa3', 'blue'], ['Bleu et turquoise', '#1f3fa3', 'blue', '#2cc6e0'], ['Rose', '#e0569a', 'red'], ...CAR_PALETTE_CLASSIC]],
    'honda-crf50f' => ['Honda', 'CRF50F', 'motorcycle', 'kids', 1, 'petrol', 'automatic', [...CAR_PALETTE_CLASSIC, ['Rose', '#e0569a', 'red'], ['Violet', '#7a3fb0', 'blue']]],
    'kerox-mini-quad' => ['Kerox', 'Mini quad enfant', 'quad', 'kids', 1, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'yamaha-grizzly-700' => ['Yamaha', 'Grizzly 700', 'quad', 'quad', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'polaris-sportsman-570' => ['Polaris', 'Sportsman 570', 'quad', 'quad', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'kawasaki-kfx-90' => ['Kawasaki', 'KFX 90', 'quad', 'kids', 1, 'petrol', 'automatic',
        [['Rose', '#e0569a', 'red'], ['Noir et vert', '#1d1f1f', 'black', '#7cc531']]],
    'hisun-tactic-550' => ['Hisun', 'Tactic 550 (2 places)', 'quad', 'quad', 2, 'petrol', 'automatic',
        [['Bleu', '#1f5aa8', 'blue']]],
    'goes-terrox' => ['GOES', 'Terrox', 'quad', 'quad', 2, 'petrol', 'automatic', [...CAR_PALETTE_CLASSIC, ['Noir et orange', '#1d1f1f', 'black', '#d4611f']]],
    'can-am-outlander-570' => ['Can-Am', 'Outlander 570', 'quad', 'quad', 2, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    // Quads, buggys et motos pour enfants
    'polaris-sportsman-110' => ['Polaris', 'Sportsman 110', 'quad', 'kids', 1, 'petrol', 'automatic', [['Noir et bleu ciel', '#1d1f1f', 'black', '#4fb3e0'], ['Noir et bleu', '#1d1f1f', 'black', '#1f8fc9']]],
    'honda-trx90x' => ['Honda', 'TRX90X', 'quad', 'kids', 1, 'petrol', 'automatic', [['Orange', '#e8711f', 'orange']]],
    'suzuki-lt-z50' => ['Suzuki', 'QuadSport LT-Z50', 'quad', 'kids', 1, 'petrol', 'automatic', [['Jaune et noir', '#f2c81c', 'yellow', '#16171a']]],
    'yamaha-raptor-110' => ['Yamaha', 'Raptor 110', 'quad', 'kids', 1, 'petrol', 'automatic', [['Rouge et noir', '#c8202a', 'red', '#16171a']]],
    'kawasaki-klx110r' => ['Kawasaki', 'KLX110R', 'motorcycle', 'kids', 1, 'petrol', 'manual', [['Vert Kawasaki', '#4fb32c', 'green']]],
    'polaris-rzr-170' => ['Polaris', 'RZR 170 (buggy enfant)', 'quad', 'kids', 2, 'petrol', 'automatic',
        [['Bleu', '#1f4fa3', 'blue'], ['Jaune', '#e8b51c', 'yellow'], ['Rouge', '#c8202a', 'red']]],
    // Quads et buggys adultes
    'kawasaki-kfx-450r' => ['Kawasaki', 'KFX 450R', 'quad', 'quad', 1, 'petrol', 'manual', [['Gris et turquoise', '#b9bcbc', 'silver', '#3cc8c0']]],
    'yamaha-raptor-700r' => ['Yamaha', 'Raptor 700R', 'quad', 'quad', 1, 'petrol', 'manual', [['Bleu Yamaha', '#1f3fa3', 'blue']]],
    'cfmoto-cforce-450-touring' => ['CFMOTO', 'CFORCE 450 Touring', 'quad', 'quad', 2, 'petrol', 'automatic', [['Rouge Lave', '#c8202a', 'red']]],
    'suzuki-kingquad-400' => ['Suzuki', 'KingQuad 400', 'quad', 'quad', 2, 'petrol', 'automatic', [['Rouge', '#c8202a', 'red']]],
    'cfmoto-cforce-1000' => ['CFMOTO', 'CFORCE 1000', 'quad', 'quad', 2, 'petrol', 'automatic', [['Gris Zéphyr', '#8ea3b5', 'grey']]],
    'can-am-defender' => ['Can-Am', 'Defender (3 places)', 'quad', 'quad', 3, 'petrol', 'automatic', [['Vert Tundra', '#33473a', 'green']]],
    'polaris-ranger-ev' => ['Polaris', 'Ranger EV', 'quad', 'quad', 2, 'electric', 'automatic', [['Noir', '#16171a', 'black']]],
    'can-am-maverick-x3' => ['Can-Am', 'Maverick X3 X rc (buggy)', 'quad', 'quad', 2, 'petrol', 'automatic', [['Blanc et orange', '#eeeeec', 'white', '#e8601c']]],
    // Agadir Sun Drive et Tanger Airport Cars
    'nissan-patrol' => ['Nissan', 'Patrol', 'offroad', '4x4', 7, 'petrol', 'automatic',
        [['Blanc', '#eeeeec', 'white'], ['Argent', '#b9bbbd', 'silver'], ['Noir', '#16171a', 'black']]],
    'isuzu-d-max' => ['Isuzu', 'D-Max', 'pickup', '4x4', 5, 'diesel', 'manual',
        [['Blanc', '#eeeeec', 'white'], ['Gris Obsidienne', '#4a4d50', 'grey'], ['Noir', '#16171a', 'black']]],
    'fiat-ducato-amenage' => ['Fiat', 'Ducato aménagé', 'campervan', 'van', 4, 'diesel', 'manual',
        [['Blanc', '#eeeeec', 'white'], ['Gris anthracite', '#55585b', 'grey'], ['Gris Artense', '#b9bcbc', 'silver']]],
    'toyota-proace-verso' => ['Toyota', 'Proace Verso', 'minibus', 'van', 9, 'diesel', 'manual',
        [['Blanc', '#eeeeec', 'white'], ['Gris', '#5e5c66', 'grey'], ['Noir', '#16171a', 'black']]],
    'mazda-mx-5' => ['Mazda', 'MX-5', 'cabrio', 'luxury', 2, 'petrol', 'manual',
        [['Rouge Soul', '#9b1420', 'red'], ['Orange Racing', '#d4611f', 'orange'], ['Blanc', '#eeeeec', 'white']]],
    'cfmoto-zforce-1000' => ['CFMOTO', 'ZFORCE 1000 Sport (buggy)', 'quad', 'quad', 4, 'petrol', 'automatic',
        [['Noir', '#16171a', 'black'], ['Rouge', '#a3121c', 'red']]],
    'kia-carnival' => ['Kia', 'Carnival', 'mpv', 'van', 8, 'diesel', 'automatic',
        [['Clear White', '#f3f3f1', 'white'], ['Astra Blue', '#25344f', 'blue'], ['Aurora Black', '#16171a', 'black']]],
    'skoda-octavia' => ['Skoda', 'Octavia', 'sedan', 'sedan', 5, 'diesel', 'automatic',
        [['Blanc Lune', '#eeeeec', 'white'], ['Vert Mamba', '#b7d42a', 'green'], ['Noir Magique', '#16171a', 'black']]],
    'volkswagen-golf' => ['Volkswagen', 'Golf', 'hatch', 'city', 5, 'diesel', 'manual',
        [['Pure White', '#f2f2f0', 'white'], ['Reflex Silver', '#b4b6b8', 'silver'], ['Deep Black Pearl', '#16171a', 'black']]],
    'peugeot-3008' => ['Peugeot', '3008', 'suv', 'suv', 5, 'hybrid', 'automatic',
        [...CAR_PALETTE_PEUGEOT, ['Bleu turquoise', '#137a85', 'blue']]],
    'fiat-doblo' => ['Fiat', 'Doblo', 'mpv', 'van', 7, 'diesel', 'manual',
        [['Blanc', '#eeeeec', 'white'], ['Bleu pétrole', '#2c7a90', 'blue'], ['Gris', '#6b6f73', 'grey']]],
    'cadillac-eldorado' => ['Cadillac', 'Eldorado', 'sedan', 'classic', 5, 'petrol', 'automatic', CAR_PALETTE_CLASSIC],
    'land-rover-series-iii' => ['Land Rover', 'Series III', 'offroad', 'classic', 7, 'diesel', 'manual', CAR_PALETTE_CLASSIC],
    // Citadines, berlines, SUV et vans de luxe : Marrakech et Casablanca
    'toyota-yaris' => ['Toyota', 'Yaris', 'hatch', 'city', 5, 'hybrid', 'automatic',
        [['Pure White', '#f0f0ee', 'white'], ['Bleu Électrique', '#1f5fc4', 'blue'], ['Vert Jade, toit Noir', '#34443f', 'green', '#16171a'],
         ['Rouge Tokyo', '#9e1520', 'red'], ['Grey Metallic', '#616568', 'grey']]],
    'peugeot-traveller' => ['Peugeot', 'Traveller', 'minibus', 'van', 9, 'diesel', 'automatic',
        [['Blanc Banquise', '#eeeeec', 'white'], ['Marron Moka', '#5e4130', 'brown'], ['Noir Perla Nera', '#16171a', 'black'],
         ['Gris Platinium', '#8a8d90', 'grey']]],
    'bmw-serie-5' => ['BMW', 'Série 5 (530e)', 'sedan', 'luxury', 5, 'hybrid', 'automatic',
        [['Blanc Alpin', '#eeeeec', 'white'], ['Gris Bernina', '#9a9896', 'grey'], ['Noir Saphir', '#16171a', 'black'],
         ['Bleu Phytonic', '#1f3c6e', 'blue']]],
    'audi-a6' => ['Audi', 'A6', 'sedan', 'luxury', 5, 'diesel', 'automatic',
        [['Blanc Glacier', '#eeeeec', 'white'], ['Bleu Firmament', '#1d2a44', 'blue'], ['Gris Daytona', '#4a4d50', 'grey'],
         ['Noir Mythic', '#16171a', 'black']]],
    'mercedes-gle' => ['Mercedes-Benz', 'GLE', 'suv', 'luxury', 7, 'diesel', 'automatic',
        [['Blanc Polaire', '#f2f2f1', 'white'], ['Gris Sélénite', '#5c5f62', 'grey'], ['Noir Obsidienne', '#141517', 'black']]],
    'mercedes-gle-coupe' => ['Mercedes-Benz', 'GLE Coupé AMG 53', 'suv', 'luxury', 5, 'petrol', 'automatic',
        [['Blanc Polaire', '#f2f2f1', 'white'], ['Gris Sélénite', '#5c5f62', 'grey'], ['Noir Obsidienne', '#141517', 'black']]],
    'mercedes-classe-v' => ['Mercedes-Benz', 'Classe V', 'mpv', 'van', 7, 'diesel', 'automatic',
        [['Blanc Polaire', '#f2f2f1', 'white'], ['Gris Sélénite', '#5c5f62', 'grey'], ['Noir Obsidienne', '#141517', 'black']]],
    'mercedes-classe-v-exclusive' => ['Mercedes-Benz', 'Classe V Exclusive', 'mpv', 'van', 7, 'diesel', 'automatic',
        [['Blanc Polaire', '#f2f2f1', 'white'], ['Gris Sélénite', '#5c5f62', 'grey'], ['Noir Obsidienne', '#141517', 'black']]],
    'mercedes-classe-s' => ['Mercedes-Benz', 'Classe S', 'sedan', 'luxury', 5, 'diesel', 'automatic',
        [['Blanc Diamant', '#f1f1ee', 'white'], ['Argent Iridium', '#a7a9ab', 'silver'], ['Noir Obsidienne', '#141517', 'black']]],
    'mercedes-amg-s-63' => ['Mercedes-Benz', 'AMG S 63', 'sedan', 'luxury', 5, 'petrol', 'automatic',
        [['Blanc Diamant', '#f1f1ee', 'white'], ['Argent Iridium', '#a7a9ab', 'silver'], ['Noir Obsidienne', '#141517', 'black']]],
];

/** Noms des matériaux de carrosserie d'un fichier .glb, quand ils ne contiennent pas « paint » ou « body ». */
const CAR_MODEL_PAINT_MATERIALS = [
    // 'dacia-duster' => ['Material.012'],
];

/** Chemin du vrai modèle 3D d'un modèle du catalogue, s'il a été déposé ; sinon null. */
function car_model_file(?string $catalogKey): ?string
{
    if ($catalogKey === null || !isset(CAR_CATALOG[$catalogKey])) return null;
    $path = 'assets/cars/' . $catalogKey . '.glb';
    return is_file(dirname(__DIR__, 2) . '/' . $path) ? $path : null;
}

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
        if (is_file(dirname(__DIR__, 2) . '/' . $base . '.' . $ext)) return $base . '.' . $ext;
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

/** Caractéristiques du modèle d'un véhicule ('' si le modèle n'est pas décrit). */
function car_model_info(array $vehicle): string
{
    return CAR_MODEL_INFO[(string)($vehicle['catalog_key'] ?? '')] ?? '';
}

/** Fiche technique du modèle : [vitesse max (km/h), puissance (ch), portes, valises]. 0 = sans objet (moto, quad, scooter). */
const CAR_MODEL_SPECS = [
    'dacia-sandero' => [175, 90, 5, 2],
    'dacia-sandero-stepway' => [170, 90, 5, 2],
    'dacia-logan' => [175, 90, 4, 3],
    'dacia-duster' => [180, 130, 5, 3],
    'dacia-jogger' => [183, 110, 5, 3],
    'renault-clio' => [187, 100, 5, 2],
    'renault-kangoo-van' => [170, 95, 4, 4],
    'peugeot-208' => [188, 100, 5, 2],
    'peugeot-2008' => [190, 130, 5, 3],
    'hyundai-i10' => [156, 67, 5, 1],
    'hyundai-accent' => [180, 100, 4, 3],
    'hyundai-tucson' => [190, 150, 5, 4],
    'hyundai-santa-fe' => [180, 215, 5, 4],
    'peugeot-e-208' => [150, 156, 5, 2],
    'peugeot-308' => [210, 180, 5, 3],
    'renault-twingo-e-tech' => [130, 82, 5, 1],
    'abarth-595' => [225, 165, 3, 1],
    'renault-talisman' => [215, 160, 4, 3],
    'bmw-serie-7' => [250, 340, 4, 4],
    'toyota-highlander' => [180, 248, 5, 4],
    'toyota-crown-signia' => [180, 240, 5, 4],
    'renault-trafic' => [170, 150, 4, 6],
    'ford-vedette-cabriolet' => [120, 66, 2, 1],
    'mercedes-amg-gt-roadster' => [302, 557, 2, 1],
    'toyota-corolla-touring-sports' => [180, 140, 5, 4],
    'citroen-spacetourer' => [170, 145, 4, 5],
    'renault-5-e-tech' => [150, 150, 5, 2],
    'audi-a1-sportback' => [210, 150, 5, 2],
    'citroen-c3' => [180, 110, 5, 2],
    'ford-bronco-sport' => [180, 250, 5, 3],
    'mahindra-thar' => [155, 130, 3, 1],
    'geely-coolray' => [190, 177, 5, 2],
    'jeep-wrangler-unlimited' => [170, 200, 5, 2],
    'jeep-wrangler-tj' => [150, 181, 3, 1],
    'bmw-i7' => [240, 544, 4, 3],
    'mercedes-classe-a-berline' => [230, 163, 4, 3],
    'hyundai-inster' => [150, 115, 5, 1],
    'honda-e' => [145, 154, 5, 1],
    'renault-4-e-tech' => [150, 150, 5, 3],
    'toyota-urban-cruiser-ev' => [160, 174, 5, 2],
    'cupra-ateca' => [247, 300, 5, 3],
    'mercedes-classe-c-electrique' => [210, 360, 4, 3],
    'bmw-serie-3' => [250, 374, 4, 3],
    'hymer-sydney-gt60' => [150, 140, 3, 3],
    'fiat-ducato-toit-relevable' => [150, 140, 3, 3],
    'ford-ranger-raptor' => [180, 292, 4, 3],
    'toyota-hilux-raid' => [160, 204, 4, 3],
    'jeep-wrangler' => [160, 380, 5, 2],
    'dacia-duster-4x4' => [170, 130, 5, 3],
    'mercedes-sprinter-amenage' => [150, 170, 3, 4],
    'renault-trafic-spacenomad' => [170, 150, 4, 4],
    'toyota-land-cruiser-250' => [175, 204, 5, 4],
    'mitsubishi-destinator' => [180, 163, 5, 3],
    'mitsubishi-pajero-sport' => [180, 181, 5, 3],
    'peugeot-landtrek' => [170, 150, 4, 3],
    'foton-tunland' => [170, 161, 4, 3],
    'changan-kaicene-f70' => [165, 150, 4, 3],
    'jeep-wrangler-tente' => [160, 272, 5, 2],
    'renault-twingo' => [151, 65, 5, 1],
    'citroen-e-c3' => [132, 113, 5, 2],
    'kia-ev9' => [200, 384, 5, 4],
    'jeep-wrangler-rubicon' => [160, 272, 5, 2],
    'renault-espace' => [175, 200, 5, 4],
    'ram-1500-trx-mammoth' => [190, 1012, 4, 4],
    'kia-picanto' => [161, 67, 5, 1],
    'volkswagen-polo' => [187, 95, 5, 2],
    'ford-puma' => [191, 125, 5, 3],
    'ford-ranger' => [180, 170, 4, 4],
    'toyota-hilux' => [170, 150, 4, 4],
    'toyota-land-cruiser-prado' => [175, 204, 5, 4],
    'toyota-yaris-cross' => [170, 116, 5, 2],
    'ford-bronco' => [180, 330, 4, 3],
    'land-rover-range-rover-evoque' => [213, 200, 5, 3],
    'land-rover-range-rover' => [234, 350, 5, 4],
    'tesla-model-3' => [201, 283, 4, 3],
    'tesla-model-y' => [217, 299, 5, 4],
    'mercedes-classe-c' => [240, 204, 4, 3],
    'renault-4l' => [115, 34, 5, 1],
    'citroen-2cv' => [115, 29, 4, 1],
    'volkswagen-coccinelle' => [125, 44, 2, 1],
    'mercedes-240d' => [130, 72, 4, 2],
    'mercedes-280sl' => [200, 170, 2, 1],
    'mercedes-300sl' => [250, 215, 2, 1],
    'peugeot-404' => [145, 72, 4, 2],
    'peugeot-404-coupe' => [160, 88, 2, 1],
    'yamaha-nmax-125' => [110, 12, 0, 0],
    'honda-pcx-125' => [110, 12, 0, 0],
    'yamaha-tmax' => [160, 47, 0, 0],
    'yamaha-mt-07' => [210, 73, 0, 0],
    'honda-africa-twin' => [200, 102, 0, 0],
    'bmw-r-1250-gs' => [220, 136, 0, 0],
    'vespa-150-classic' => [85, 6, 0, 0],
    'honda-cb750-four' => [200, 67, 0, 0],
    'bmw-r-75-5' => [175, 50, 0, 0],
    'cfmoto-cforce-1000-touring' => [120, 82, 0, 0],
    'honda-cbr250rr' => [160, 41, 0, 0],
    'peugeot-speedfight-125' => [90, 9, 0, 0],
    'honda-monkey-125' => [85, 9, 0, 0],
    'benelli-tnt-125' => [95, 11, 0, 0],
    'kawasaki-klx-300' => [120, 27, 0, 0],
    'vespa-primavera' => [95, 11, 0, 0],
    'sym-jet-x-125' => [100, 12, 0, 0],
    'honda-gold-wing' => [200, 126, 0, 0],
    'yamaha-tracer-9-gt' => [220, 119, 0, 0],
    'yamaha-yz450f' => [150, 60, 0, 0],
    'yamaha-yfz50' => [25, 3, 0, 0],
    'honda-crf50f' => [30, 4, 0, 0],
    'kerox-mini-quad' => [20, 2, 0, 0],
    'yamaha-grizzly-700' => [100, 46, 0, 0],
    'goes-terrox' => [90, 38, 0, 0],
    'hisun-tactic-550' => [90, 38, 0, 0],
    'kawasaki-kfx-90' => [50, 8, 0, 0],
    'polaris-sportsman-570' => [95, 44, 0, 0],
    'can-am-outlander-570' => [105, 48, 0, 0],
    'polaris-sportsman-110' => [40, 7, 0, 0],
    'honda-trx90x' => [50, 7, 0, 0],
    'suzuki-lt-z50' => [25, 3, 0, 0],
    'yamaha-raptor-110' => [55, 8, 0, 0],
    'kawasaki-klx110r' => [60, 7, 0, 0],
    'polaris-rzr-170' => [50, 11, 0, 0],
    'kawasaki-kfx-450r' => [110, 45, 0, 0],
    'yamaha-raptor-700r' => [110, 50, 0, 0],
    'cfmoto-cforce-450-touring' => [90, 30, 0, 0],
    'suzuki-kingquad-400' => [85, 28, 0, 0],
    'cfmoto-cforce-1000' => [120, 82, 0, 0],
    'can-am-defender' => [90, 82, 0, 0],
    'polaris-ranger-ev' => [40, 30, 0, 0],
    'can-am-maverick-x3' => [140, 200, 0, 0],
    'nissan-patrol' => [200, 400, 5, 4],
    'isuzu-d-max' => [180, 164, 4, 4],
    'fiat-ducato-amenage' => [150, 140, 3, 4],
    'toyota-proace-verso' => [170, 150, 4, 5],
    'toyota-yaris' => [175, 116, 5, 2],
    'peugeot-traveller' => [170, 150, 4, 5],
    'bmw-serie-5' => [230, 292, 4, 3],
    'audi-a6' => [246, 204, 4, 3],
    'mercedes-gle' => [230, 272, 5, 4],
    'mercedes-gle-coupe' => [250, 435, 5, 3],
    'mercedes-classe-v' => [195, 190, 4, 5],
    'mercedes-classe-v-exclusive' => [210, 237, 4, 5],
    'mercedes-classe-s' => [250, 286, 4, 3],
    'mercedes-amg-s-63' => [250, 612, 4, 3],
    'mazda-mx-5' => [204, 132, 2, 1],
    'cfmoto-zforce-1000' => [110, 80, 0, 0],
    'kia-carnival' => [200, 200, 5, 5],
    'skoda-octavia' => [220, 150, 5, 4],
    'volkswagen-golf' => [210, 130, 5, 2],
    'peugeot-3008' => [200, 130, 5, 3],
    'fiat-doblo' => [170, 100, 5, 4],
    'cadillac-eldorado' => [190, 365, 2, 3],
    'land-rover-series-iii' => [105, 70, 3, 2],
];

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
    $dir = dirname(__DIR__, 2) . '/assets/cars/360/' . $name;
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
        if (is_file(dirname(__DIR__, 2) . '/' . $path)) return $path;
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
const CAR_3D_STYLES = ['css/synkra-3d.css?v=scene1'];
const CAR_3D_SCRIPTS = ['assets/platform/vendor/three/three.min.js', 'assets/platform/vendor/three/OrbitControls.js',
    'assets/platform/vendor/three/GLTFLoader.js', 'js/synkra-3d.js?v=chaouen4', 'js/car-360.js?v=chaouen4', 'js/car-fleet.js?v=chaouen4', 'js/car-zoom.js?v=2'];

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
