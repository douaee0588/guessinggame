# Module 07 — Politiques d'annulation et acomptes

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `cancellation_policies`.

Colonnes ajoutées à : `business_services`, `reservations`, `resources`.

Modules requis avant celui-ci : 03-services-staff.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 07-cancellation-policies
```

## Prochaine étape : le PHP

`policies.php` (créer les politiques), calcul du remboursement à l'annulation dans `reservations.php`.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
