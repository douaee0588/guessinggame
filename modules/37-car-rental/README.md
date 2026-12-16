# Module 37 — Location de voitures

**État : complet (SQL + PHP), testé.**

Une agence de location (type d'entreprise `car_rental`) gère sa flotte ; le client cherche une voiture libre sur ses dates, voit le prix exact et envoie une demande.

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `car_rental_vehicles` (flotte), `car_rental_settings` (options et frais), `car_rental_bookings` (locations) |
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
