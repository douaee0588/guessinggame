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

## Modèle exact, teinte d'usine et vue 3D

- L'agence choisit le **modèle exact** dans le catalogue (`car_catalog.php`) et la **teinte réelle** de sa voiture,
  parmi les teintes d'usine de ce modèle (« Orange Arizona », « Bleu Outremer Métallisé »…). Les finitions bicolores
  (« Bronze, toit Noir ») ont un quatrième élément : la couleur du toit.
- Le client voit la voiture **dans cette teinte, sans pouvoir la changer** : c'est une location, pas un configurateur d'achat.
- **Vue 3D** (`js/synkra-3d.js`, three.js r128 dans `assets/platform/vendor/three/`) : on tourne à 360° autour de la voiture.
  - Vrai modèle 3D : déposez `assets/cars/<clé>.glb` (ex. `assets/cars/dacia-duster.glb`), avec une licence d'usage commercial.
    La carrosserie est repeinte dans la teinte de la voiture louée.
  - Sans fichier : silhouette 3D du type de voiture (citadine, SUV, 4×4, pick-up…), dans la bonne teinte.
- **Vraie photo** : `assets/cars/photos/<clé>--<teinte>.webp` (ex. `dacia-duster--gris-schiste.webp`). La photo n'est
  montrée que pour une voiture de **la même teinte** ; un test vérifie que chaque photo correspond au catalogue.
- Une voiture hors catalogue reste possible (« Autre modèle… ») : marque, modèle, silhouette et famille de couleur.
