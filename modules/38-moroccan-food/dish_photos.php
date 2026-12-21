<?php
declare(strict_types=1);

/**
 * Vraies photos des plats marocains, pour le service de cuisine marocaine.
 */

/** Vraies photos des plats : assets/food/photos/<slug>.webp. Un plat sans photo reste en texte. */
const FOOD_PHOTOS = [
    'rfissa' => 'Rfissa', 'couscous-7' => 'Couscous aux sept légumes', 'tanjia' => 'Tanjia marrakchia',
    'tajine-pruneaux' => 'Tajine d’agneau aux pruneaux', 'bakoula' => 'Bakoula', 'harira' => 'Harira',
    'chebakia' => 'Chebakia', 'pastilla-poulet' => 'Pastilla au poulet et amandes',
    'briouates-miel' => 'Briouates au miel et amandes', 'cornes-gazelle' => 'Cornes de gazelle',
    'salade-marocaine' => 'Salade marocaine', 'zaalouk' => 'Zaalouk', 'briouates' => 'Briouates',
    'tajine-poulet-citron' => 'Tajine de poulet au citron confit', 'tajine-kefta' => 'Tajine de kefta aux œufs',
    'sellou' => 'Sellou', 'ghriba-amandes' => 'Ghriba aux amandes', 'mhencha' => 'M\'hencha',
    'taktouka' => 'Taktouka', 'fekkas' => 'Fekkas aux amandes et raisins', 'plateau-patisseries' => 'Plateau de pâtisseries marocaines', 'bissara' => 'Bissara', 'couscous-tfaya' => 'Couscous tfaya', 'mechoui' => 'Méchoui d\'épaule d\'agneau',
    // Nouveaux plats (photos envoyées en décembre 2026)
    'couscous-royal' => 'Couscous royal', 'tajine-agneau-coings' => 'Tajine d\'agneau aux coings',
    'tajine-boeuf-petits-pois' => 'Tajine de bœuf aux petits pois et artichauts', 'cigares-viande' => 'Cigares à la viande',
    'hssoua-belboula' => 'Hssoua belboula', 'briouates-crevettes' => 'Briouates aux crevettes',
    'tajine-calamars' => 'Tajine de calamars à la tomate', 'tajine-crevettes-tomate' => 'Tajine de crevettes à la tomate',
    'harira-place' => 'Harira de la place', 'tajine-berbere-legumes' => 'Tajine berbère aux légumes', 'cigares-poulet' => 'Cigares au poulet',
    'krichlat-sesame' => 'Krichlat au sésame', 'ghriba-bahla' => 'Ghriba bahla',
    'sellou-fassi' => 'Sellou fassi', 'chebakia-fassia' => 'Chebakia fassia', 'fekkas-chocolat' => 'Fekkas au chocolat et noisettes',
    'pastilla-poulet-fete' => 'Pastilla au poulet de fête', 'harira-fete' => 'Harira de fête',
    'tajine-agneau-artichauts' => 'Tajine d\'agneau aux artichauts et petits pois', 'cigares-briouates-assortis' => 'Cigares et briouates assortis',
    // Poissons d'Agadir (Dar Bahr)
    'tajine-poisson' => 'Tajine de poisson au citron', 'marmite-mer' => 'Marmite de la mer', 'sardines-grillees' => 'Sardines grillées',
    'pastilla-fruits-mer' => 'Pastilla aux fruits de mer', 'crevettes-pil-pil' => 'Crevettes pil-pil', 'calamars-frits' => 'Calamars frits',
    'soupe-poisson' => 'Soupe de poisson', 'plateau-fruits-mer' => 'Plateau de fruits de mer',
    // Pâtisserie fassie (Halwa Fassia)
    'cornes-gazelle-fassies' => 'Cornes de gazelle fassies', 'briouates-fassies' => 'Briouates fassies au miel', 'makrout' => 'Makrout aux dattes',
    'ghriba-sesame' => 'Ghriba au sésame', 'fekkas-fassi' => 'Fekkas fassi', 'mhencha-fassie' => 'M\'hencha fassie', 'plateau-mariage-fassi' => 'Plateau de mariage fassi',
    // Traiteur de mariage (Lila Traiteur, Marrakech)
    'traiteur-buffet' => 'Buffet de mariage', 'mechoui-mariage' => 'Méchoui de mariage', 'pastilla-royale' => 'Pastilla royale au poulet',
    'plateau-fruits-fete' => 'Plateau de fruits de fête', 'gateau-mariage' => 'Gâteau de mariage', 'service-the' => 'Service du thé à la marocaine',
    // Street food de Marrakech (Dar Mima)
    'mima-brochettes' => 'Brochettes grillées de Jemaa el-Fna', 'mima-harcha' => 'Harcha', 'mima-sfenj' => 'Sfenj',
    'mima-babbouche' => 'Babbouche', 'mima-tanjia' => 'Tanjia de la place', 'mima-sandwich-kefta' => 'Sandwich kefta',
    'mima-jus-orange' => 'Jus d\'orange de la place',
    // Pâtisserie moderne (Les Gazelles, Casablanca)
    'gazelles-cornes-chocolat' => 'Cornes de gazelle au chocolat', 'gazelles-tartelettes-amandes' => 'Tartelettes aux amandes',
    'gazelles-mini-gateau' => 'Mini-gâteau personnalisé', 'gazelles-mignardises' => 'Plateau de mignardises',
    'gazelles-macarons' => 'Macarons', 'gazelles-boite-cadeau' => 'Boîte cadeau de macarons',
    'gazelles-plateau-fiancailles' => 'Plateau de fiançailles', 'mima-maakouda' => 'Maakouda', 'mima-msemen-farci' => 'Msemen farci',
    // Dar Bahr : sucré et boissons
    'bahr-salade-oranges' => 'Salade d\'oranges à la cannelle', 'bahr-pastilla-lait' => 'Pastilla au lait', 'bahr-glace' => 'Glaces maison',
    'bahr-jus-orange' => 'Jus d\'orange pressé', 'bahr-jus-avocat' => 'Jus d\'avocat', 'bahr-limonade' => 'Limonade à la menthe',
    // Traiteur Al Farah (Casablanca)
    'farah-poulet-mhamer' => 'Poulet m\'hamer aux olives', 'farah-couscous-royal' => 'Couscous royal de fête', 'farah-tajine-veau' => 'Tajine de veau aux pruneaux et amandes',
    'farah-briouates' => 'Plateau de briouates salées', 'farah-fruits-secs' => 'Plateau de fruits secs', 'farah-jus' => 'Jus de fruits pour la fête',
    // Traiteur Nour Saïss (Fès)
    'nour-buffet-jardin' => 'Buffet de fête en plein air', 'nour-pastilla-or' => 'Pastilla de fête aux feuilles d’or', 'nour-epaule-paprika' => 'Épaule d’agneau rôtie au paprika', 'nour-gigot-romarin' => 'Gigot d’agneau rôti au romarin', 'nour-poulet-pruneaux' => 'Poulet aux pruneaux et amandes', 'nour-tajine-agneau-pruneaux' => 'Tajine d’agneau aux pruneaux et sésame', 'nour-poulet-citron-olives' => 'Poulet au citron confit et olives', 'nour-salade-crevettes' => 'Grande salade composée aux crevettes', 'nour-salade-riz' => 'Salade de fête au riz, crevettes et surimi', 'nour-fruits-exotiques' => 'Plateau de fruits exotiques', 'nour-fruits-fleuri' => 'Plateau de fruits fleuri', 'nour-petits-fours' => 'Boîte de petits fours au chocolat', 'nour-the-cuivre' => 'Service du thé en théière de cuivre',
    'nour-smoothie-carotte' => 'Smoothie carotte, orange et gingembre', 'nour-smoothie-orange-mangue' => 'Smoothie orange et mangue', 'nour-smoothie-mangue-myrtille' => 'Smoothie mangue et myrtille', 'nour-smoothie-avocat-mangue' => 'Smoothie avocat et mangue',
];

/** Photo du lieu d'une cuisine (clé : public_id de l'entreprise), montrée sur sa carte à la place du premier plat. */
/** Photo de la salle ou de la terrasse de chaque maison, montrée en haut de sa carte. */
const FOOD_KITCHEN_ROOMS = [
    'dddddddd-0006-4ddd-8ddd-dddddddddddd' => 'salle-dar-lalla-fatima',
    'eeeeeeee-0029-4eee-8eee-eeeeeeeeeeee' => 'salle-dar-bahr',
    'eeeeeeee-0033-4eee-8eee-eeeeeeeeeeee' => 'salle-dar-mima-terrasse',
    'eeeeeeee-0031-4eee-8eee-eeeeeeeeeeee' => 'salle-lila-terrasse',
    'eeeeeeee-0015-4eee-8eee-eeeeeeeeeeee' => 'salle-al-farah',
];

const FOOD_KITCHEN_COVERS = [
    'eeeeeeee-0029-4eee-8eee-eeeeeeeeeeee' => 'agadir-restaurant',
    'eeeeeeee-0030-4eee-8eee-eeeeeeeeeeee' => 'fes-patisserie-vitrine',
    'eeeeeeee-0031-4eee-8eee-eeeeeeeeeeee' => 'lila-traiteur-buffet-salle',
    'eeeeeeee-0033-4eee-8eee-eeeeeeeeeeee' => 'marrakech-dar-mima',
    'eeeeeeee-0034-4eee-8eee-eeeeeeeeeeee' => 'gazelles-vitrine',
    'eeeeeeee-0015-4eee-8eee-eeeeeeeeeeee' => 'farah-table',
    'eeeeeeee-0061-4eee-8eee-eeeeeeeeeeee' => 'nour-buffet-jardin',
];

/** Chemin de la photo d'un plat d'après son nom (« Chebakia (500 g) » donne la photo de la chebakia), ou null. */
function food_dish_photo(string $name): ?string
{
    $plain = static fn(string $s): string => trim((string)preg_replace('/[^a-z0-9]+/', ' ', strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ', $s)))));
    $name = $plain((string)preg_replace('/\s*\(.*\)\s*$/u', '', $name));
    foreach (FOOD_PHOTOS as $slug => $label) {
        if ($name === $plain($label) && is_file(__DIR__ . '/../../assets/food/photos/' . $slug . '.webp')) return 'assets/food/photos/' . $slug . '.webp';
    }
    return null;
}
