# Module 29 — Double authentification (2FA)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `user_two_factor`, `user_recovery_codes`, `user_trusted_devices`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 29-two-factor
```

## Prochaine étape : le PHP

Activation TOTP (QR code), codes de secours, étape 2FA après `login.php`, appareils de confiance.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
