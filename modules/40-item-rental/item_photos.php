<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/business_media.php';

/**
 * Vraies photos des articles à louer : caftans et tenues, vélos et scooters.
 *
 * Photos dans assets/outfits/photos/ et assets/bikes/photos/, gardées entières avec leur fond.
 * Un article reçoit la photo de son type dont les mots se retrouvent dans son nom, sa couleur
 * ou sa description. Un article sans photo qui lui correspond garde son icône : on ne montre
 * jamais une tenue d'une autre couleur à la place de la vraie.
 */

/**
 * « dossier/slug » => [type d'article, motif (sur le texte sans accents, en minuscules), affichage].
 * Affichage : « contain », la photo entière telle qu'elle a été envoyée, avec son fond, sans recadrage
 * (« cover » pour une photo à recadrer).
 * L'ordre compte : la première photo qui convient est prise (les tenues de mariée et les djellabas
 * d'homme passent avant les autres). Un motif « /./ » sert de photo par défaut pour le type.
 */
const RENTAL_PHOTOS = [
    'outfits/mariee-fassia' => ['takchita', '/fassia|lebsa/', 'contain'],
    'outfits/mariee-amazighe' => ['takchita', '/amazigh|berbere/', 'contain'],
    'outfits/mariee-voile-dore' => ['takchita', '/voile/', 'contain'],
    'outfits/mariee-velours-vert' => ['takchita', '/mariee/', 'contain'],
    'outfits/takchita-velours-vert' => ['takchita', '/sapin|vert fonce|velours/', 'contain'],
    'outfits/takchita-emeraude' => ['takchita', '/emeraude|vert/', 'contain'],
    'outfits/caftan-vert-eau' => ['caftan', '/vert d eau|menthe|amande|vert clair/', 'contain'],
    'outfits/caftan-bordeaux' => ['caftan', '/bordeaux|grenat/', 'contain'],
    'outfits/djellaba-duo' => ['djellaba', '/\b(duo|couple)\b/', 'contain'],
    'outfits/djellaba-homme-gris' => ['djellaba', '/^(?=.*\bhomme\b)(?=.*\bgris\b)/', 'contain'],
    'outfits/djellaba-homme-anthracite' => ['djellaba', '/^(?=.*\bhomme\b)(?=.*\b(anthracite|noir|noire)\b)/', 'contain'],
    'outfits/djellaba-creme' => ['djellaba', '/^(?!.*\bhomme\b).*\b(creme|beige|ivoire)\b/', 'contain'],
    'outfits/djellaba-gris-bleu' => ['djellaba', '/^(?!.*\bhomme\b).*\b(gris|bleu)\b/', 'contain'],
    'outfits/parure-doree' => ['jewelry', '/\b(doree?|or|corail)\b/', 'contain'],
    'outfits/rabat-neggafa' => ['neggafa', '/rbatia/', 'contain'],
    'outfits/rabat-fillette-peche' => ['caftan', '/caftan de fillette peche et or/', 'contain'],
    'outfits/rabat-sac-noir-chaines' => ['accessory', '/sac noir a chaines dorees/', 'contain'],
    'outfits/rabat-pochette-anse-strass' => ['accessory', '/pochette doree a anse de strass/', 'contain'],
    'outfits/rabat-escarpins-cristal' => ['accessory', '/escarpins de cristal/', 'contain'],
    'outfits/rabat-jabador-garcon-blanc-or' => ['jabador', '/jabador de garcon blanc et or/', 'contain'],
    'outfits/rabat-escarpins-noeud-strass' => ['accessory', '/escarpins pailletes a noeud de strass/', 'contain'],
    'bikes/velos-plage' => ['bike', '/./', 'contain'],
    'bikes/velo-retro' => ['ebike', '/retro|marron|cuir/', 'contain'],
    'bikes/velo-grosses-roues' => ['ebike', '/grosses roues|moto|cross/', 'contain'],
    'bikes/velo-tout-terrain' => ['ebike', '/./', 'contain'],
    'bikes/scooter-compact' => ['scooter', '/compact|leger|petit/', 'contain'],
    'bikes/scooter-blanc' => ['scooter', '/blanc/', 'contain'],
    'bikes/scooter-rouge' => ['scooter', '/./', 'contain'],
    'bikes/casque-bleu' => ['accessory', '/^(?=.*\bcasque\b)(?=.*\bbleu)/', 'contain'],
    'bikes/casque-rouge' => ['accessory', '/\bcasque\b/', 'contain'],
];

/**
 * Boutiques qui ont leurs propres photos : public_id => [nom exact de l'article => « dossier/slug »].
 * Leurs articles ne prennent que ces photos, jamais celles d'une autre boutique.
 */
const RENTAL_BUSINESS_PHOTOS = [
    // Dar Caftan Fès : style fassi traditionnel.
    'eeeeeeee-0028-4eee-8eee-eeeeeeeeeeee' => [
        'Jabador de garçon vert émeraude' => 'outfits/fes-jabador-garcon-vert-emeraude',
        'Jabador fassi pour homme' => 'outfits/fes-jabador-fassi-homme',
        'Escarpins champagne brodés d’or' => 'outfits/fes-escarpins-champagne-brodes',
        'Escarpins blancs au talon feuilles d’or' => 'outfits/fes-escarpins-feuilles-or',
        'Caftan de fillette bleu ciel et pêche' => 'outfits/fes-fillette-bleu-peche',
        'Caftan de fillette fassi' => 'outfits/fes-fillette-fassi',
        'Boucles d’oreilles anciennes émail et émeraude' => 'outfits/fes-boucles-anciennes',
        'Parure complète fassia aux pierres vertes' => 'outfits/fes-parure-complete-emeraude',
        'Minaudière dorée à sequins' => 'outfits/fes-minaudiere-sequins',
        'Caftan en velours moutarde brodé' => 'outfits/fes-caftan-velours-moutarde',
        'Caftan rouge lamé or' => 'outfits/fes-caftan-rouge-lame',
        'Lebsa fassia au izar violet' => 'outfits/fes-lebsa-izar-violet',
        'Mariée fassia en rouge' => 'outfits/fes-mariee-rouge',
        'Neggafa fassia : 7 tenues, bijoux et amaria' => 'outfits/fes-neggafa',
        'Neggafa pour la soirée du henné' => 'outfits/fes-henne',
        'Mariée fassia en vert émeraude' => 'outfits/fes-mariee-vert',
        'Lebsa fassia brodée de perles' => 'outfits/fes-lebsa-perles',
        'Takchita en crêpe blanc' => 'outfits/fes-takchita-blanche',
        'Caftan blanc brodé d’or' => 'outfits/fes-caftan-blanc-or',
        'Caftan en satin gris perle' => 'outfits/fes-caftan-satin-gris',
        'Caftan doré à paillettes' => 'outfits/fes-caftan-paillettes',
        'Ceinture mdama ancienne' => 'outfits/fes-mdama-ancienne',
        'Parure taj et mdama émeraude' => 'outfits/fes-parure-emeraude',
        'Caftan en brocart vert et blanc' => 'outfits/fes-caftan-brocart-vert',
    ],
    // Dar Lebsa Tétouan (Tétouan).
    'eeeeeeee-0037-4eee-8eee-eeeeeeeeeeee' => [
        'Escarpins argentés à talon carré' => 'outfits/tetouan-escarpins-argentes-talon-carre',
        'Escarpins ivoire à nœud de perles' => 'outfits/tetouan-escarpins-noeud-perles',
        'Caftan de fillette en organza rose' => 'outfits/tetouan-fillette-organza-rose',
        'Broche et mdama émeraude et rubis' => 'outfits/tetouan-broche-mdama-emeraude',
        'Sac de soirée rose scintillant' => 'outfits/tetouan-sac-soiree-rose',
        'Caftan en velours aubergine et satin blanc' => 'outfits/tetouan-caftan-velours-aubergine',
        'Caftan vert sapin à sfifa bordeaux' => 'outfits/tetouan-caftan-vert-sapin',
        'Neggafa tétouanaise : 5 tenues et l\'amaria' => 'outfits/tetouan-neggafa',
        'Keswa el kbira' => 'outfits/tetouan-keswa-kbira',
        'Keswa el kbira lilas' => 'outfits/tetouan-keswa-lilas',
        'Caftan en velours vert brodé d’or' => 'outfits/tetouan-caftan-velours-vert',
        'Caftan en velours violet' => 'outfits/tetouan-caftan-velours-violet',
        'Caftan andalou au gilet brodé' => 'outfits/tetouan-caftan-gilet-brode',
        'Caftan bleu au manteau fleuri' => 'outfits/tetouan-caftan-manteau-fleuri',
        'Djellaba homme blanche' => 'outfits/tetouan-djellaba-homme-blanche',
        'Djellaba de garçon blanche' => 'outfits/tetouan-djellaba-garcon-blanche',
        'Djellaba homme rayée turquoise' => 'outfits/tetouan-djellaba-homme-turquoise',
        'Djellaba homme en laine beige' => 'outfits/tetouan-djellaba-homme-beige',
        'Babouches homme en cuir brun' => 'outfits/tetouan-babouches-brunes',
        'Babouches en cuir crème' => 'outfits/tetouan-babouches-creme',
    ],
    // Tadart Rif (Al Hoceima).
    'eeeeeeee-0038-4eee-8eee-eeeeeeeeeeee' => [
        'Pochette noire pailletée à chaîne de strass' => 'outfits/alhoceima-pochette-noire-strass',
        'Sandales blanches en dentelle fleurie' => 'outfits/alhoceima-sandales-dentelle',
        'Caftan de fillette rose et argent' => 'outfits/alhoceima-fillette-rose-argent',
        'Tenue rifaine de fillette' => 'outfits/alhoceima-fillette-rifaine',
        'Caftan blanc en satin brodé' => 'outfits/alhoceima-caftan-satin-blanc',
        'Caftan noir brodé d’or et corail' => 'outfits/alhoceima-caftan-noir-or',
        'Neggafa rifaine : tenues amazighes et bijoux en argent' => 'outfits/alhoceima-neggafa',
        'Mariée rifaine au bendir' => 'outfits/alhoceima-mariee-bendir',
        'Tenue de mariée rifaine rouge et blanche' => 'outfits/alhoceima-mariee-rouge-blanc',
        'Mariée amazighe aux colliers de corail' => 'outfits/alhoceima-mariee-corail',
        'Robe amazighe blanche et foulard rouge' => 'outfits/alhoceima-robe-foulard-rouge',
        'Voile de mariée en dentelle' => 'outfits/alhoceima-voile-dentelle',
        'Coiffe et voile rifains' => 'outfits/alhoceima-coiffe-blanche',
        'Fibules berbères en argent' => 'outfits/alhoceima-fibules-argent',
        'Collier amazigh en argent et corail' => 'outfits/alhoceima-collier-argent-corail',
        'Collier de pièces en argent' => 'outfits/alhoceima-collier-pieces',
        'Djellaba rifaine en laine noire' => 'outfits/alhoceima-djellaba-sacoche',
        'Djellaba homme à pompons' => 'outfits/alhoceima-djellaba-pompons',
        'Djellaba à capuche du Rif' => 'outfits/alhoceima-djellaba-capuche',
    ],
    // Maison Lina Témara (Témara).
    'eeeeeeee-0039-4eee-8eee-eeeeeeeeeeee' => [
        'Jabador de garçon beige' => 'outfits/temara-jabador-garcon-beige',
        'Jabador homme beige brodé' => 'outfits/temara-jabador-homme-beige-brode',
        'Caftan en satin orange à manches dentelle' => 'outfits/temara-caftan-satin-orange',
        'Neggafa : 4 tenues pour le henné et la soirée' => 'outfits/temara-neggafa',
        'Caftan vert sauge brodé' => 'outfits/temara-caftan-vert-sauge',
        'Takchita bordeaux en brocart' => 'outfits/temara-takchita-bordeaux',
        'Caftan de fiançailles en tulle mauve' => 'outfits/temara-caftan-tulle-mauve',
        'Caftan à basque en dentelle' => 'outfits/temara-caftan-basque',
        'Takchita vert d’eau' => 'outfits/temara-takchita-vert-eau',
        'Caftan bordeaux en mousseline' => 'outfits/temara-caftan-bordeaux-mousseline',
        'Caftan noir à ceinture rouge' => 'outfits/temara-caftan-noir-rouge',
        'Takchita beige en organza brodé' => 'outfits/temara-takchita-organza',
        'Caftan blanc brodé ton sur ton' => 'outfits/temara-caftan-blanc',
        'Robe de mariée en dentelle' => 'outfits/temara-robe-dentelle',
        'Robe de mariée en satin' => 'outfits/temara-robe-satin',
        'Robe de mariée à cape' => 'outfits/temara-robe-cape',
        'Robe de mariée voilée' => 'outfits/temara-robe-voilee',
        'Caftans de fillette assortis' => 'outfits/temara-enfant-duo-vert',
        'Robe de fillette brodée' => 'outfits/temara-enfant-vert',
        'Caftan de fillette en velours' => 'outfits/temara-enfant-velours',
        'Caftan bleu nuit à ceinture bleu ciel' => 'outfits/temara-caftan-bleu-nuit-ceinture',
        'Ceinture mdama argentée' => 'outfits/temara-mdama-argent',
        'Bracelet de perles noires' => 'outfits/temara-bracelet-noir',
        'Pochette rose brodée' => 'outfits/temara-sac-rose',
        'Pochette dorée tressée' => 'outfits/temara-sac-dore',
        'Minaudière à paillettes' => 'outfits/temara-sac-paillettes',
        'Escarpins à paillettes' => 'outfits/temara-chaussures-paillettes',
        'Sandales bleues à strass' => 'outfits/temara-sandales-bleues',
        'Escarpins blancs à perles' => 'outfits/temara-escarpins-perles',
    ],
    // Dar Amaria Marrakech (Marrakech).
    'eeeeeeee-0040-4eee-8eee-eeeeeeeeeeee' => [
        'Sandales à nœud de strass et perles' => 'outfits/marrakech-sandales-noeud-perles',
        'Escarpins dorés au talon fleuri' => 'outfits/marrakech-escarpins-talon-fleuri',
        'Boucles d’oreilles pendantes vertes' => 'outfits/marrakech-boucles-vertes',
        'Parure mdama aux pierres rouges et vertes' => 'outfits/marrakech-parure-mdama-rubis',
        'Sac de soirée doré scintillant' => 'outfits/marrakech-sac-soiree-dore',
        'Caftan en tulle brodé violet et argent' => 'outfits/marrakech-caftan-tulle-violet',
        'Caftan en velours prune brodé d’or' => 'outfits/marrakech-caftan-velours-prune',
        'Caftan lamé bronze à ceinture orange' => 'outfits/marrakech-caftan-lame-bronze',
        'Neggafa marrakchia : 6 tenues, amaria et mise en beauté' => 'outfits/marrakech-neggafa',
        'Neggafa pour la soirée du henné' => 'outfits/marrakech-henne',
        'Caftan brodé aux perles vertes' => 'outfits/marrakech-caftan-perles-vertes',
        'Takchita au manteau de velours' => 'outfits/marrakech-manteau-velours',
        'Caftan bleu nuit brodé de cristaux' => 'outfits/marrakech-caftan-nuit',
        'Caftan en brocart bleu et rouge' => 'outfits/marrakech-caftan-bleu-rouge',
        'Takchita de mariée au voile' => 'outfits/marrakech-takchita-voile',
        'Amaria dorée' => 'outfits/marrakech-amaria-doree',
        'Amaria blanche et argent' => 'outfits/marrakech-amaria-argent',
        'Jabador blanc brodé' => 'outfits/marrakech-jabador-blanc',
        'Jabador vert et or' => 'outfits/marrakech-jabador-vert-or',
        'Jabador de garçon vert et or' => 'outfits/marrakech-jabador-garcon-vert',
        'Caftan de fillette bleu nuit' => 'outfits/marrakech-fillette-bleu-nuit',
        'Jabador crème' => 'outfits/marrakech-jabador-creme',
        'Jabador en mousseline verte' => 'outfits/marrakech-jabador-vert-mousseline',
        'Jabador court taupe' => 'outfits/marrakech-jabador-court',
        'Gandoura blanche brodée' => 'outfits/marrakech-gandoura-blanche',
        'Gandoura bleu ciel' => 'outfits/marrakech-gandoura-bleue',
        'Gandoura homme bleu ciel' => 'outfits/marrakech-gandoura-homme',
        'Gandoura vert menthe' => 'outfits/marrakech-gandoura-menthe',
        'Babouches brodées lilas' => 'outfits/marrakech-babouches-lilas',
        'Babouches homme chocolat' => 'outfits/marrakech-babouches-chocolat',
        'Babouches homme bleu marine' => 'outfits/marrakech-babouches-marine',
        'Babouches homme blanches surpiquées' => 'outfits/marrakech-babouches-blanches',
        'Babouches homme en daim kaki' => 'outfits/marrakech-babouches-daim',
    ],
    // Palmeraie Vélo Marrakech.
    'eeeeeeee-0041-4eee-8eee-eeeeeeeeeeee' => [
        'Vélo de ville bleu canard' => 'bikes/marrakech-velo-bleu',
        'Vélo de ville homme noir' => 'bikes/marrakech-velo-homme-noir',
        'Vélo vintage à panier en osier' => 'bikes/marrakech-velo-vintage',
        'Vélo rose à panier fleuri' => 'bikes/marrakech-velo-rose',
        'Fat bike pour la palmeraie' => 'bikes/marrakech-fat-bike-rouge',
        'Vélo électrique compact blanc' => 'bikes/marrakech-velo-electrique-blanc',
        'Vélo électrique pliant jaune' => 'bikes/marrakech-velo-electrique-pliant',
        'Scooter électrique rétro bleu ciel' => 'bikes/marrakech-scooter-bleu',
        'Scooter électrique rétro vert et crème' => 'bikes/marrakech-scooter-vert',
        'Casque enfant rose' => 'bikes/marrakech-casque-enfant-rose',
        'Tandem noir à selles en cuir' => 'bikes/marrakech-tandem-noir',
        'Tandem gravel orange' => 'bikes/marrakech-tandem-orange',
        'Tandem gravel violet' => 'bikes/marrakech-tandem-violet',
        'VTT enduro argent' => 'bikes/marrakech-vtt-gris',
        'VTT tout-suspendu bronze' => 'bikes/marrakech-vtt-bronze',
        'VTT électrique gris' => 'bikes/marrakech-vtt-electrique-gris',
        'Casque intégral noir mat' => 'bikes/marrakech-casque-integral-noir',
        'Casque intégral blanc avec masque' => 'bikes/marrakech-casque-integral-blanc',
        'Casque modulable noir mat' => 'bikes/marrakech-casque-modulable',
    ],
    // Agadir Surf & Ride.
    'eeeeeeee-0042-4eee-8eee-eeeeeeeeeeee' => [
        'Trottinette électrique de plage' => 'bikes/agadir-trottinette',
        'Vélo avec porte-planche de surf' => 'bikes/agadir-velo-porte-planche',
        'Vélo de plage et planche de surf' => 'bikes/agadir-velo-planche-cote',
        'Vélo de plage orange' => 'bikes/agadir-velo-plage-orange',
        'Vélo électrique cargo porte-planche' => 'bikes/agadir-velo-electrique-surf',
        'Vélo électrique compact noir' => 'bikes/agadir-velo-electrique-compact',
        'Scooter vintage vert d’eau' => 'bikes/agadir-scooter-vert-eau',
        'Scooter vintage bleu ciel' => 'bikes/agadir-scooter-bleu-ciel',
        'Scooter 125 crème' => 'bikes/agadir-scooter-creme',
        'Vélo enfant rouge' => 'bikes/agadir-velo-enfant-rouge',
        'Vélo enfant violet à roulettes' => 'bikes/agadir-velo-enfant-violet',
        'Vélo enfant rose à panier' => 'bikes/agadir-velo-enfant-rose',
        'Siège enfant' => 'bikes/agadir-siege-enfant',
        'Tandem de route bleu' => 'bikes/agadir-tandem-bleu',
        'Tandem gravel noir' => 'bikes/agadir-tandem-noir',
        'VTT électrique rouge' => 'bikes/agadir-vtt-electrique-rouge',
        'Casque VTT blanc' => 'bikes/agadir-casque-vtt-blanc',
        'Casque VTT camouflage' => 'bikes/agadir-casque-camouflage',
    ],
    // Tétouan Bike & Scoot.
    'eeeeeeee-0021-4eee-8eee-eeeeeeeeeeee' => [
        'Vélo de ville bleu ciel à panier' => 'bikes/tetouan-velo-bleu-ciel',
        'Vélo de ville anthracite à panier' => 'bikes/tetouan-velo-anthracite',
        'VTT junior vert sauge' => 'bikes/tetouan-vtt-junior',
        'VTT tout-suspendu noir' => 'bikes/tetouan-vtt-noir',
        'Vélo électrique de ville bleu' => 'bikes/tetouan-ve-bleu',
        'Vélo électrique cadre bas crème' => 'bikes/tetouan-ve-creme',
        'Vélo électrique vert sauge' => 'bikes/tetouan-ve-sauge',
        'Fat bike électrique à dosseret' => 'bikes/tetouan-ve-fat-dosseret',
        'VTT électrique orange' => 'bikes/tetouan-vtt-electrique',
        'Scooter rétro rouge' => 'bikes/tetouan-scooter-rouge',
        'Scooter 125 bleu métallisé' => 'bikes/tetouan-scooter-bleu',
        'Trottinette électrique bleue' => 'bikes/tetouan-trottinette',
        'Casque jet noir mat' => 'bikes/tetouan-casque-jet',
        'Casque vélo à visière rose poudré' => 'bikes/tetouan-casque-rose',
        'Casque bol marron' => 'bikes/tetouan-casque-bol',
        'Casque urbain kaki à visière' => 'bikes/tetouan-casque-kaki',
        'Panier arrière en filet' => 'bikes/tetouan-panier-filet',
        'Panier avant à plateau en bambou' => 'bikes/tetouan-panier-bambou',
        'Panier avant noir' => 'bikes/tetouan-panier-avant',
        'Casque VTT noir mat' => 'bikes/tetouan-casque-vtt-noir',
        'Casque VTT turquoise' => 'bikes/tetouan-casque-vtt-turquoise',
        'VTT tout-suspendu rouge' => 'bikes/tetouan-vtt-rouge',
        'VTT électrique bronze' => 'bikes/tetouan-vtt-electrique-bronze',
        'VTT carbone turquoise' => 'bikes/tetouan-vtt-turquoise',
        'Casque VTT kaki' => 'bikes/tetouan-casque-vtt-kaki',
    ],
];

/** Photo de la carte des boutiques qui ont la leur (public_id => chemin). */
const RENTAL_BUSINESS_SHOP_PHOTOS = [
    'eeeeeeee-0021-4eee-8eee-eeeeeeeeeeee' => 'assets/bikes/photos/tetouan-boutique.webp',
    'eeeeeeee-0042-4eee-8eee-eeeeeeeeeeee' => 'assets/bikes/photos/agadir-boutique.webp',
    'eeeeeeee-0041-4eee-8eee-eeeeeeeeeeee' => 'assets/bikes/photos/marrakech-boutique.webp',
    'eeeeeeee-0028-4eee-8eee-eeeeeeeeeeee' => 'assets/outfits/photos/fes-boutique.webp',
    'eeeeeeee-0037-4eee-8eee-eeeeeeeeeeee' => 'assets/outfits/photos/tetouan-boutique.webp',
    'eeeeeeee-0038-4eee-8eee-eeeeeeeeeeee' => 'assets/outfits/photos/alhoceima-boutique.webp',
    'eeeeeeee-0039-4eee-8eee-eeeeeeeeeeee' => 'assets/outfits/photos/temara-boutique.webp',
    'eeeeeeee-0040-4eee-8eee-eeeeeeeeeeee' => 'assets/outfits/photos/marrakech-boutique.webp',
];

/** Photo de la carte d'une boutique : la sienne, sinon celle de son activité. */
function rental_shop_photo(string $typeKey, ?string $businessId = null): ?string
{
    if (($sent = business_media_cover($businessId)) !== null) return $sent;
    if (!business_media_uses_library($businessId)) return null;
    $own = RENTAL_BUSINESS_SHOP_PHOTOS[strtolower((string)$businessId)] ?? null;
    if ($own !== null && is_file(__DIR__ . '/../../' . $own)) return $own;
    return RENTAL_SHOP_PHOTOS[$typeKey] ?? null;
}

/** Photo de la carte de chaque boutique, selon son activité. */
const RENTAL_SHOP_PHOTOS = [
    'outfit_rental' => 'assets/outfits/photos/boutique.webp',
    'bike_scooter' => 'assets/bikes/photos/velos-plage.webp',
];

/** Présentation courte de chaque type d'article, au-dessus de ses articles. */
const RENTAL_KIND_INFO = [
    'takchita' => 'Deux pièces : une robe de dessous et une robe ouverte par-dessus, brodée de fil d’or, serrée par la ceinture. La tenue des mariages et du henné.',
    'caftan' => 'Une seule pièce en velours, en satin ou en mousseline, fermée par des boutons tissés et serrée par une ceinture. Pour les fiançailles et les fêtes.',
    'djellaba' => 'Djellabas à capuche et gandouras légères, pour les femmes et pour les hommes : l’Aïd, le vendredi, une visite à la famille.',
    'jabador' => 'Ensemble pour homme : une tunique brodée à l’encolure et son pantalon assorti.',
    'jewelry' => 'Couronne, ceinture, collier et boucles d’oreilles assortis à la tenue.',
    'bike' => 'Vélo de ville avec panier : pour une balade en ville, dans les jardins ou au bord de la mer.',
    'ebike' => 'Assistance électrique jusqu’à 25 km/h : on monte les côtes sans effort. Batterie chargée au retrait.',
    'scooter' => 'Scooter électrique pour la ville : silencieux, facile à garer. Permis demandé.',
    'accessory' => 'Casque, antivol et siège enfant, à ajouter à votre location.',
];

/** Présentation des types propres aux boutiques de tenues. */
const RENTAL_OUTFIT_KIND_INFO = [
    'accessory' => 'Babouches, chaussures de soirée, sacs et voiles, assortis à la tenue.',
    'other' => 'Robes de mariée et amaria, le siège sur lequel on porte la mariée.',
    'neggafa' => 'La neggafa et ses assistantes habillent la mariée toute la soirée : changements de tenues, bijoux, coiffure et entrée sur l’amaria.',
];

/** Présentation d'un type d'article, selon la boutique. */
function rental_kind_info(string $kind, bool $outfit): ?string
{
    return ($outfit ? RENTAL_OUTFIT_KIND_INFO[$kind] ?? null : null) ?? RENTAL_KIND_INFO[$kind] ?? null;
}

/** [chemin depuis la racine, affichage] de la photo d'un article, ou null. */
function rental_item_photo(array $item, ?string $businessId = null): ?array
{
    if (($sent = business_media_offer('item', $item['id'] ?? 0)) !== null) return [$sent, 'cover'];
    if (!business_media_uses_library($businessId)) return null;
    $own = RENTAL_BUSINESS_PHOTOS[strtolower((string)$businessId)] ?? null;
    if ($own !== null) {
        $path = isset($own[$item['name']]) ? 'assets/' . str_replace('/', '/photos/', $own[$item['name']]) . '.webp' : null;
        return $path !== null && is_file(__DIR__ . '/../../' . $path) ? [$path, 'contain'] : null;
    }
    $text = strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(['’', "'"], ' ',
        $item['name'] . ' ' . ($item['color'] ?? '') . ' ' . ($item['description'] ?? ''))));
    $text = trim((string)preg_replace('/[^a-z0-9]+/', ' ', $text));
    foreach (RENTAL_PHOTOS as $key => [$kind, $pattern, $fit]) {
        [$dir, $slug] = explode('/', $key, 2);
        $path = 'assets/' . $dir . '/photos/' . $slug . '.webp';
        if ($kind === $item['kind'] && preg_match($pattern, $text) === 1 && is_file(__DIR__ . '/../../' . $path)) {
            return [$path, $fit];
        }
    }
    return null;
}

/** Articles rangés par type, dans l'ordre de RENTAL_KINDS. */
function rental_items_by_kind(array $items): array
{
    $groups = array_fill_keys(array_keys(RENTAL_KINDS), []);
    foreach ($items as $item) $groups[$item['kind']][] = $item;
    return array_filter($groups);
}
