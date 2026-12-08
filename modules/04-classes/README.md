# Module 04 — Cours collectifs / sessions à places limitées (yoga, ateliers…)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `class_sessions`, `class_bookings`.

Modules requis avant celui-ci : 03-services-staff.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 04-classes
```

## Prochaine étape : le PHP

`sessions.php` (planning des cours, places), `book.php` (inscription client), `attendance.php` (présences).

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
