# Module 38 — Cuisine marocaine : plats traditionnels à commander

**État : complet (SQL + PHP), testé.**

Une cuisine (type d'entreprise `moroccan_kitchen`) publie sa carte ; le client commande en **livraison**, **à emporter** ou **pour un événement** (mariage, ftour de Ramadan, henné, aqiqa, anniversaire…).

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `food_kitchen_settings`, `food_dishes` (carte), `food_dish_catalog` (26 classiques marocains prêts à importer), `food_orders`, `food_order_items` |
| `moroccan_food.php` | Fonctions : carte, import des classiques, commande `food_place_order()`, tableau de suivi `food_board()` |
| `menu.php` | **Cuisine** — carte par catégorie (prix modifiable, « épuisé » en un clic), import des classiques, nouveau plat, réglages (frais, minimum, délais, zone de livraison, ouverture) |
| `orders.php` | **Cuisine** — tableau en colonnes : nouvelles → en cuisine → prêtes / en route → terminées |
| `order.php` | **Client** — liste des cuisines, puis carte avec boutons − / +, choix du mode, total en direct |
| `mine.php` | **Client** — mes commandes avec leur avancement, annulation tant qu'elle n'est pas acceptée |

## Le catalogue des classiques

Harira, bissara, salade marocaine, zaalouk, taktouka, briouates, tajine de poulet au citron confit, tajine de kefta,
tajine d'agneau aux pruneaux, couscous aux sept légumes, couscous tfaya, rfissa, tanjia marrakchia, méchoui,
brochettes, pastilla au poulet, pastilla aux fruits de mer, msemen, baghrir, chebakia, cornes de gazelle, sellou,
thé à la menthe, jus d'avocat, plateau ftour, plateau de fête. Chaque plat a une description, une région,
un prix suggéré, le nombre de personnes et, si besoin, un délai (24 h pour une pastilla, un méchoui ou une tanjia).

Dix classiques de plus servent aux **traiteurs de fêtes et mariages** et aux **pâtisseries sur commande** :
ghriba, fekkas, m'hencha, briouates au miel, plateau de pâtisseries, méchoui entier (30 pers.), couscous de fête (20 pers.),
tajine de fête (20 pers.), pastilla géante et buffet thé (50 pers.).

## Traiteurs et pâtisseries

Le module sert aussi les types d'entreprises `wedding_caterer` (traiteur de fêtes et mariages) et `pastry_orders`
(pâtisserie marocaine sur commande) : mêmes pages Menu et Commandes, même commande client.
La liste des cuisines côté client affiche le type de chaque entreprise.

## Règles

- L'heure demandée respecte le plus long des délais : préparation normale, délai « événement », délai de chaque plat.
- Événement : nombre minimum d'invités et adresse obligatoires.
- Commande minimum et livraison offerte à partir d'un montant, réglables.
- Plats verrouillés pendant la commande ; un plat épuisé entre-temps est refusé avec un message clair.
- Nom et prix des plats recopiés dans la commande : changer la carte ne modifie jamais une commande passée.
- La base vérifie que `total = sous-total + livraison`.

## Composition des plats et conseils de santé

- Chaque plat a ses **ingrédients**, ses **allergènes** (les 14 allergènes réglementaires) et des repères nutritionnels
  (sucre, féculents, sel, gras, épices, fèves, viande rouge, fruits de mer, caféine). Les 36 plats du catalogue sont déjà remplis ;
  le cuisinier les ajuste dans la page Menu.
- La fiche du plat (page de commande) affiche ce qu'il **contient**, ce qu'il **ne contient pas** (« Sans gluten », « Sans lait »…)
  et des **consignes** par maladie : diabète, hypertension, maladie rénale, cœur, maladie cœliaque, intolérance au lactose,
  favisme, goutte, estomac sensible — « à éviter » ou « avec modération » (`food_health.php`).
- Le client peut cocher ses maladies et allergies : les plats concernés sont signalés, ou masqués. Ce profil reste dans
  son navigateur (`localStorage`), il n'est jamais envoyé au serveur.
- Ce sont des repères généraux, qui ne remplacent pas l'avis d'un médecin : la page le dit.

## Photos et présentation de la carte
- Les vraies photos des plats sont dans `assets/food/photos/<slug>.webp` (slug du catalogue). `food_dish_photo()` retrouve la photo d'un plat d'après son nom ; un plat sans photo reste en texte.
- La carte est présentée en trois côtés : **plats salés**, **plats sucrés** (pâtisseries, plateaux de pâtisseries ou de thé) et **boissons** (`food_taste()`).
