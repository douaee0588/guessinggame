<?php
declare(strict_types=1);

/** Chef à domicile : quelle photo pour quel menu et quel chef d'exemple. */

/**
 * Vraies photos du chef à domicile (assets/chef/photos), choisies d'après le nom du menu :
 * ftour, fête (mariage, henné, aqiqa) ou dîner. Sans mot reconnu : la photo du service à table.
 */
const CHEF_PHOTOS = [
    'ftour' => ['assets/chef/photos/ftour-2.webp', '/ftour|ramadan|shour|s[ée]hour/iu'],
    'fete' => ['assets/chef/photos/fete.webp', '/mariage|henn[ée]|aqiqa|f[êe]te|r[ée]ception|buffet|fian[çc]ailles/iu'],
    'diner' => ['assets/chef/photos/diner.webp', '/d[îi]ner|d[ée]jeuner|anniversaire|entreprise|amis/iu'],
];
const CHEF_PHOTO_DEFAULT = 'assets/chef/photos/service.webp';

/** Photos propres à un chef (clé : public_id) : sa photo de carte et celle de chaque menu, d'après son nom. */
const CHEF_BUSINESS_PHOTOS = [
    'eeeeeeee-0032-4eee-8eee-eeeeeeeeeeee' => [ // Chef Yassir, Tanger : cuisine gastronomique moderne
        'cover' => 'assets/chef/photos/tanger-chef.webp',
        'menus' => [
            ['assets/chef/dishes/boeuf-wellington.webp', '/grande table/iu'],
            ['assets/chef/dishes/filet-boeuf-champignons.webp', '/gastronomique/iu'],
            ['assets/chef/dishes/brochettes-kefta-trois-sauces.webp', '/partager/iu'],
        ],
    ],
    'dddddddd-0007-4ddd-8ddd-dddddddddddd' => [ // Chef Amine, Casablanca : cuisine marocaine traditionnelle
        'cover' => 'assets/chef/photos/chef-amine.webp',
        'menus' => [
            ['assets/chef/photos/amine-diner-fassi.webp', '/d[îi]ner fassi/iu'],
            ['assets/chef/photos/amine-aqiqa.webp', '/aqiqa/iu'],
            ['assets/chef/photos/tanger-bissara.webp', '/bissara/iu'],
            ['assets/chef/photos/tanger-poisson.webp', '/poisson/iu'],
            ['assets/chef/photos/tanger-kefta.webp', '/kefta/iu'],
            ['assets/chef/photos/tanger-salade.webp', '/salade/iu'],
            ['assets/chef/photos/tanger-table.webp', '/^d[îi]ner du nord/iu'],
            ['assets/chef/photos/table-aid.webp', '/a[ïi]d/iu'],
            ['assets/chef/dishes/couscous-sept-legumes.webp', '/traditionnelle/iu'],
        ],
    ],
    'eeeeeeee-0054-4eee-8eee-eeeeeeeeeeee' => [ // Cheffe Nadia, Marrakech
        'cover' => 'assets/chef/photos/cheffe-nadia.webp',
        'menus' => [
            ['assets/chef/dishes/linguine-fruits-de-mer.webp', '/partager/iu'],
            ['assets/chef/photos/table-creative.webp', '/cr[ée]ati/iu'],
            ['assets/chef/photos/nadia-ftour.webp', '/ftour/iu'],
            ['assets/chef/photos/nadia-tajine.webp', '/tajine et tanjia/iu'],
            ['assets/chef/photos/nadia-aqiqa.webp', '/aqiqa/iu'],
            ['assets/chef/photos/nadia-aid-adha.webp', '/a[ïi]d al-adha/iu'],
            ['assets/chef/photos/nadia-fiancailles.webp', '/fian[çc]ailles/iu'],
            ['assets/chef/photos/nadia-anniversaire.webp', '/anniversaire/iu'],
            ['assets/chef/photos/nadia-vegetarien.webp', '/v[ée]g[ée]tarien/iu'],
        ],
    ],
    'eeeeeeee-0055-4eee-8eee-eeeeeeeeeeee' => [ // Cheffe Khadija, Rabat
        'cover' => 'assets/chef/photos/cheffe-khadija.webp',
        'menus' => [
            ['assets/chef/photos/table-raffinee.webp', '/raffin/iu'],
            ['assets/chef/photos/khadija-aid-fitr.webp', '/a[ïi]d el-fitr/iu'],
            ['assets/chef/photos/khadija-fiancailles.webp', '/fian[çc]ailles/iu'],
            ['assets/chef/photos/khadija-aqiqa.webp', '/aqiqa/iu'],
            ['assets/chef/photos/khadija-anniversaire-enfants.webp', '/anniversaire/iu'],
            ['assets/chef/photos/khadija-couscous.webp', '/couscous/iu'],
            ['assets/chef/photos/khadija-rfissa.webp', '/rfissa/iu'],
            ['assets/chef/dishes/pastilla-fruits-de-mer.webp', '/pastilla aux fruits de mer/iu'],
        ],
    ],
];

/** Les occasions présentées en photos sur la page des chefs. */
const CHEF_OCCASION_PHOTOS = [
    ['assets/chef/photos/diner-2.webp', 'Dîner à la maison', 'Une belle table pour vos invités, le chef s’occupe de tout.'],
    ['assets/chef/photos/ftour.webp', 'Ftour de Ramadan', 'Harira, msemen, dattes et chebakia, servis à l’heure.'],
    ['assets/chef/photos/fete.webp', 'Mariage, henné, aqiqa', 'Plateaux de pâtisseries et buffet pour vos fêtes.'],
    ['assets/chef/photos/ftour-3.webp', 'Réception', 'Soupes, briouates et feuilletés pour un grand nombre d’invités.'],
];
