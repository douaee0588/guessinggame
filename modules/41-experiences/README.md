# Module 41 — Expériences : cours de cuisine marocaine, excursions et guides

**État : complet (SQL + PHP), testé.**

Deux activités qui vendent des places sur des séances datées :

- **Cours de cuisine marocaine** (type `cooking_class`) : tajine, pain, pâtisseries, avec ou sans passage au souk ;
- **Excursions et guides** (type `desert_tours`) : nuit au désert, Atlas, visite de médina.

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `experiences` (activité, durée, prix par personne, groupe max.), `experience_sessions` (dates et places), `experience_bookings` (inscriptions) |
| `experiences.php` | Fonctions : activités, séances, annulation d'une séance, catalogue client, réservation `exp_book()` |
| `manage.php` | **Professionnel** — activités (description, durée, point de rendez-vous, inclus, langues, prix) et ajout de séances |
| `participants.php` | **Professionnel** — séances à venir ou passées, remplissage, liste des inscrits ; annuler une séance prévient tous les inscrits |
| `browse.php` | **Client** — organisateurs, puis activités et prochaines dates avec les places restantes, puis réservation |
| `mine.php` | **Client** — mes activités, point de rendez-vous, annulation |

## Règles

- Réservation **immédiate** : pas de validation manuelle tant qu'il reste des places.
- Participants déjà inscrits + participants demandés ≤ places de la séance, vérifié dans une transaction, séance verrouillée (`FOR UPDATE`).
- Une seule inscription par client et par séance.
- Total = participants × prix par personne, figé dans l'inscription.
- Annulation par le client jusqu'à 24 h avant le début. Si l'organisateur annule la séance, toutes les inscriptions sont annulées et les clients prévenus.
- Une séance par activité et par heure (clé unique).

## Pages séparées et photos

- `browse.php?type=cooking_class` (cours de cuisine, par défaut) et `browse.php?type=desert_tours` (excursions) sont deux pages distinctes : chacune ne montre que ses organisateurs.
- `exp_photos.php` : vraies photos dans `assets/experiences/photos/`, gardées entières avec leur fond. Chaque activité reçoit sa photo d'après son titre, puis sa description ; la page d'un atelier de cuisine montre aussi « L’atelier », celle d'une agence d'excursions « Le bivouac », « Les tentes » et « Dans les dunes » (dromadaires, quads, dîner). Pas de logo ni de nom d'école sur les photos.
