# Module 40 — Location d'articles : caftans et tenues, vélos et scooters

**État : complet (SQL + PHP), testé.**

Deux activités qui louent des articles à la journée :

- **Location de caftans et tenues** (type `outfit_rental`) : caftans, takchitas, djellabas, jabadors, parures et bijoux, pour un mariage, des fiançailles ou un henné ;
- **Location de vélos et scooters** (type `bike_scooter`) : vélos, vélos électriques, scooters (permis demandé).

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `rental_items` (articles, stock, prix par jour, caution) et `rental_item_bookings` (locations) |
| `item_photos.php` | Vraies photos des tenues (`assets/outfits/photos/`) et des vélos et scooters (`assets/bikes/photos/`), choisies d'après le type, le nom et la couleur ; présentation courte de chaque type |
| `item_rental.php` | Fonctions : articles, disponibilité jour par jour, demande `rental_book()`, suivi boutique, annulation client |
| `items.php` | **Boutique** — articles avec taille, couleur, stock, prix, caution, durée minimum ; modifier le stock ; retirer / proposer |
| `rentals.php` | **Boutique** — demandes à confirmer ou refuser avec un message, remise au client, retour |
| `browse.php` | **Client** — boutiques, puis articles libres sur les dates choisies, puis demande de location |
| `mine.php` | **Client** — mes locations avec leur avancement, annulation |

## Règles

- Un article existe en plusieurs exemplaires identiques (`stock`). Pour chaque jour de la période, exemplaires déjà réservés + quantité demandée ≤ stock.
- Le contrôle se fait dans une transaction, l'article verrouillé (`FOR UPDATE`) : deux clients ne peuvent pas prendre le dernier exemplaire.
- La location se compte en jours, du retrait au retour inclus (60 jours au plus). Durée minimum par article.
- Total = jours × quantité × prix par jour ; caution = quantité × caution de l'article. Paiement et caution sur place.
- Scooter : numéro de permis obligatoire.
- Étapes : demande → confirmée → retiré → rendu (ou refusée / annulée).
- Annulation par le client : demande en attente, ou location confirmée au moins 2 jours avant le retrait.

## Photos des articles

- Chaque tenue reçoit la photo de son type dont les mots se retrouvent dans son nom, sa couleur ou sa description (`RENTAL_PHOTOS`). Exemples : un caftan « Vert d’eau » ou « Bordeaux », une takchita « émeraude » ou « velours », une djellaba « Gris (homme) » ou un « duo » homme et femme, une tenue de mariée « fassia » ou « amazighe », une parure « or ».
- Une tenue sans photo qui lui correspond garde son icône : on ne montre jamais une autre couleur à la place de la vraie.
- Les photos sont gardées telles qu'elles ont été envoyées : entières, avec leur fond naturel, sans détourage.
- Pas de filigrane ni de nom de boutique sur les photos.
- Côté client, les articles sont rangés par type (caftans, takchitas, djellabas, parures), chacun avec une courte présentation.
- Vélos et scooters : vélo de ville, vélos électriques (tout terrain, rétro, grosses roues), scooters électriques (rouge, blanc, compact) et casques. Chaque type a une photo par défaut, sauf les accessoires (casque seulement).

## Pages séparées

- `browse.php?type=outfit_rental` (caftans et tenues, par défaut) et `browse.php?type=bike_scooter` (vélos et scooters) sont deux pages distinctes : chacune ne montre que ses boutiques. Le menu a une entrée pour chacune.
