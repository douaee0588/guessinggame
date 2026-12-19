# Module 42 — Rendez-vous : hammam et spa, studio photo, chauffeur privé

**État : complet (SQL + PHP), testé.**

Trois activités qui se réservent à l'heure :

- **Hammam et spa** (type `hammam_spa`) : hammam, gommage au savon noir, rituel de la mariée, massage à l'argan ;
- **Studio photo et d'enregistrement** (type `photo_studio`) : séance famille, portrait professionnel ;
- **Chauffeur privé et transferts aéroport** (type `driver_service`) : transferts, chauffeur à la journée (adresse de départ et destination demandées).

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `appointment_settings` (horaires, capacité), `appointment_services` (prestations) et `appointments` (rendez-vous) |
| `appointments.php` | Fonctions : réglages, prestations, calcul des créneaux `appt_slots()`, réservation `appt_book()`, agenda |
| `services.php` | **Professionnel** — prestations (durée, prix, adresse demandée), horaires, jours fermés, capacité, pas des créneaux, délai, confirmation automatique |
| `agenda.php` | **Professionnel** — demandes à confirmer, agenda jour par jour, « terminé » ou « absent » une fois l'heure passée |
| `browse.php` | **Client** — établissements, puis prestation, puis jour et heure, puis coordonnées |
| `mine.php` | **Client** — mes rendez-vous, message de l'établissement, annulation |

## Règles

- Les créneaux sont calculés à partir des horaires (heure locale de l'entreprise), du pas et de la durée : un rendez-vous doit finir avant la fermeture.
- Un créneau est libre tant que les rendez-vous qui le chevauchent sont moins nombreux que la capacité (cabines, plateaux, véhicules).
- La réservation verrouille la ligne de réglages (`FOR UPDATE`) puis recalcule le créneau : pas de double réservation.
- Jours fermés, délai minimum (en heures) et réservation jusqu'à N jours à l'avance.
- Confirmation manuelle par défaut, ou automatique si l'entreprise le choisit.
- Annulation par le client jusqu'à 6 h avant le rendez-vous.

## Photos du hammam et spa, du studio photo et du chauffeur privé

- `place_photos.php` : vraies photos dans `assets/spa/photos/`, `assets/studio/photos/` et `assets/driver/photos/`, gardées entières avec leur fond.
- Chaque soin reçoit sa photo d'après son nom, puis sa description : gommage ou kessa, ghassoul ou mariée, nila, savon noir, massage ou argan, sinon hammam. Un soin sans photo garde son icône.
- La page d'un hammam montre aussi « Les lieux » (salle chaude, salon de repos, salon marocain, cabine de massage) et « Les produits du hammam » (savon noir, gant kessa et huile d'argan, ghassoul, nila), chacun avec une phrase.
- Pas de signature, de logo ni de nom de spa sur les photos.
- Studio photo : chaque séance reçoit sa photo (bébé, tenue traditionnelle, frères et sœurs, enfants, portrait professionnel, portrait, podcast ou enregistrement, vidéo, album, famille). La page montre « Le studio » (plateau, lumière, coin maquillage, cabine d'enregistrement) et « Ce que vous emportez » (albums, film).
- Chauffeur privé : transfert aéroport, van pour un groupe, chauffeur à l'heure ; sinon la berline et le van. La page montre « Nos voitures » et « Le service ». Les plaques sont floutées.

## Pages séparées

- `browse.php?type=hammam_spa` (par défaut), `?type=photo_studio` et `?type=driver_service` sont trois pages distinctes : chacune ne montre que ses établissements. Le menu a une entrée pour chacune.
