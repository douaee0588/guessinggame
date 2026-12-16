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

## Règles

- L'heure demandée respecte le plus long des délais : préparation normale, délai « événement », délai de chaque plat.
- Événement : nombre minimum d'invités et adresse obligatoires.
- Commande minimum et livraison offerte à partir d'un montant, réglables.
- Plats verrouillés pendant la commande ; un plat épuisé entre-temps est refusé avec un message clair.
- Nom et prix des plats recopiés dans la commande : changer la carte ne modifie jamais une commande passée.
- La base vérifie que `total = sous-total + livraison`.
