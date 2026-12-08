# Module 02 — Équipe de l'entreprise (plusieurs membres par entreprise)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `business_members`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 02-team
```

## Prochaine étape : le PHP

`invite.php` (le propriétaire invite par e-mail), `accept.php?token=…` (le membre accepte), `members.php` (liste, changer le rôle, retirer). `module_manageable_businesses()` lit déjà cette table.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
