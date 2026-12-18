# Module 37 — Location de voitures

**État : complet (SQL + PHP), testé.**

Une agence de location (type d'entreprise `car_rental`) gère sa flotte ; le client cherche une voiture libre sur ses dates, voit le prix exact et envoie une demande.

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `car_rental_vehicles` (flotte), `car_rental_settings` (options et frais), `car_rental_bookings` (locations) |
| `car_catalog.php` | Catalogue des vraies marques (Dacia, Renault, Peugeot, Hyundai, Kia, Volkswagen, Ford, Toyota, Tesla, Land Rover, Mercedes-Benz), modèles et teintes d'usine ; visionneuse 3D, photos |
| `car_rental.php` | Fonctions : flotte, calcul du prix `car_quote()`, recherche `car_search()`, réservation `car_book()`, suivi `car_agency_update()` |
| `fleet.php` | **Agence** — indicateurs, cartes des voitures, ajout d'une voiture, options (GPS, siège enfant, conducteur supplémentaire, assurance tous risques) et frais de livraison (aéroport, hôtel) |
| `rentals.php` | **Agence** — demandes à confirmer ou refuser, remise des clés (kilométrage de départ), retour (kilométrage d'arrivée) |
| `agencies.php` | **Client** — page d'entrée : les agences, chacune avec ses marques et son prix de départ ; filtre « voitures récentes / voitures anciennes » |
| `agency.php` | **Client** — une agence : ses marques en onglets ; un clic sur « Ford » montre la présentation de Ford et seulement les Ford de l'agence |
| `search.php` | **Client** — recherche par ville, dates et catégorie (citadine, SUV, 4×4, luxe…) |
| `book.php` | **Client** — choix du lieu de remise, options, conducteur ; total recalculé en direct |
| `mine.php` | **Client** — mes locations, avancement, annulation |

## Règles

- Une voiture n'est jamais réservée deux fois sur la même période : contrôle dans une transaction, voiture verrouillée (`FOR UPDATE`).
- Chaque tranche de 24 h entamée compte pour un jour (prise 10 h, retour 3 jours plus tard à 12 h = 4 jours).
- Âge minimum et ancienneté du permis vérifiés à la date de prise, par voiture.
- Délai minimum avant la prise et durée minimum, réglables par l'agence.
- Le prix est calculé en centimes côté serveur et figé dans la réservation (les options choisies sont gardées dans `extras_json`).
- Le client peut annuler une demande en attente, ou une location confirmée plus de 24 h avant la prise.
- La plaque d'immatriculation et le permis du client ne sont visibles que par l'agence.

## Modèle exact, teinte d'usine et vue à 360° en vraies photos

- L'agence choisit le **modèle exact** dans le catalogue (`car_catalog.php`) et la **teinte réelle** de sa voiture,
  parmi les teintes d'usine de ce modèle (« Orange Arizona », « Bleu Outremer Métallisé »…). Les finitions bicolores
  (« Bronze, toit Noir ») ont un quatrième élément : la couleur du toit.
- Le client voit la voiture **dans cette teinte, sans pouvoir la changer** : c'est une location, pas un configurateur d'achat.
- **Tout est réel, rien n'est dessiné.** Médias d'une voiture, nommés `<clé>--<teinte>` (ex. `dacia-duster--gris-schiste`) :

| Média | Fichier | Ce que voit le client |
|---|---|---|
| Photo | `assets/cars/photos/<clé>--<teinte>.webp` | La photo sur la fiche et sur la page de réservation |
| Tour à 360° | `assets/cars/360/<clé>--<teinte>/01.jpg … 36.jpg` | Bouton « Voir en 360° » : la voiture tourne quand on fait glisser (24 à 36 photos prises en tournant autour, au moins 8) |
| Intérieur 360° | `assets/cars/interieur/<clé>--<teinte>.jpg` | « Entrer dans la voiture » : photo 360° (équirectangulaire 2:1) prise depuis le siège conducteur |

- À l'ouverture, **animation d'entrée** : la voiture fait un tour complet. « Entrer dans la voiture » zoome dans la voiture
  puis ouvre l'intérieur. Zoom : boutons + et −, molette, ou deux doigts (`js/car-360.js`).
- Sans tour en photos, un vrai modèle 3D peut servir : `assets/cars/<clé>.glb` (licence d'usage commercial), repeint
  dans la teinte de la voiture (`js/synkra-3d.js`, three.js r128 dans `assets/platform/vendor/three/`).
- Sans aucun média réel, le bouton « Voir en 360° » n'apparaît pas. La page Flotte montre à l'agence ce qui est déposé
  pour chaque voiture et où déposer le reste.
- Une photo n'est montrée que pour une voiture de **la même teinte** ; un test vérifie que chaque photo correspond au catalogue.
- Une voiture hors catalogue reste possible (« Autre modèle… ») : marque, modèle, carrosserie et famille de couleur.

## Voitures anciennes de collection

Catégorie `classic` (« Voiture ancienne ») : 4L, 2CV, Coccinelle, Mercedes 240 D et 280 SL, Cadillac Eldorado, Land Rover Series III.
Le client filtre les voitures récentes ou anciennes sur `agencies.php` et chez chaque agence.
Photo d'une voiture ancienne : `assets/cars/photos/<clé>--<couleur>.webp`, par exemple `renault-4l--bleu-ciel.webp`.
