# Module 39 — Chef à domicile

**État : complet (SQL + PHP), testé.**

Un chef (type d'entreprise `private_chef`) propose des menus au prix par invité ; le client réserve une date pour un dîner, un anniversaire, un ftour, un henné, une aqiqa ou un repas d'entreprise.

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `chef_profiles`, `chef_menus`, `chef_unavailable_days`, `chef_bookings` |
| `private_chef.php` | Fonctions : profil, menus, jours bloqués, annuaire, réservation `chef_book()`, réponses du chef |
| `chef.php` | **Chef** — ses menus (plats, prix par invité, courses et service compris), son profil (accroche, spécialités, villes, invités min./max., frais de déplacement, délai, prestations par jour), ses jours de repos |
| `bookings.php` | **Chef** — demandes à confirmer ou refuser avec un message, prestations à venir, marquer « terminée » après le repas |
| `book.php` | **Client** — annuaire des chefs, puis profil, choix du menu et formulaire ; total en direct |
| `mine.php` | **Client** — mes réservations, message du chef, annulation |

## Règles

- Délai minimum de réservation (en jours) et nombre de prestations par jour : contrôlés dans une transaction, profil du chef verrouillé.
- Les jours de repos bloquent toute réservation.
- Nombre d'invités entre le minimum du menu, le minimum et le maximum du chef.
- Total = prix par invité × invités + frais de déplacement, figé dans la réservation.
- Annulation par le client : demande en attente, ou plus de 48 h avant le repas.

## Photos
Vraies photos dans `assets/chef/photos`. Chaque menu montre la photo de son occasion d'après son nom (`chef_menu_photo()` : ftour, fête, dîner ; sinon le service à table). La page des chefs présente les occasions en photos (`CHEF_OCCASION_PHOTOS`).
