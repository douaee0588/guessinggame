# Module 30 — Parrainage

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `referral_codes`, `referrals`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 30-referrals
```

## Prochaine étape : le PHP

Code de parrainage dans le compte, attribution à l'inscription, récompense après la première réservation.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
