# Module 18 — Accès sans clé (QR code / code de porte)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `reservation_access_codes`, `check_ins`.

Modules requis avant celui-ci : 04-classes.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 18-access-codes
```

## Prochaine étape : le PHP

Génération du QR code à la confirmation, `scan.php` (réception : vérifier un code), historique des entrées.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
