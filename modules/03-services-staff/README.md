# Module 03 — Prestations et employés (salon, clinique, auto-école…)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `business_services`, `staff_members`, `staff_services`, `staff_working_hours`, `staff_time_off`, `business_closures`.

Colonnes ajoutées à : `reservations`.

Modules requis avant celui-ci : 02-team.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 03-services-staff
```

## Prochaine étape : le PHP

`services.php` (catalogue des prestations), `staff.php` (employés, horaires, congés), puis calcul des créneaux libres par employé dans le moteur de réservation.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
