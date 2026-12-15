# Module 17 — Réservations récurrentes et réservations de groupe

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `reservation_series`, `reservation_participants`.

Colonnes ajoutées à : `reservations`.

Modules requis avant celui-ci : 09-payments.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 17-recurring-group
```

## Prochaine étape : le PHP

Création d'une série (génère des réservations normales), invitation de participants et paiement partagé.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
