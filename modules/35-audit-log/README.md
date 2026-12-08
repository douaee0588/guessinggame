# Module 35 — Journal d'audit (qui a fait quoi, quand)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `audit_logs`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 35-audit-log
```

## Prochaine étape : le PHP

Déjà utilisé par les modules 12, 14, 20, 21 et 36 via `module_audit()`. Reste : page de consultation du journal.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
