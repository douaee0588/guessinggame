# Module 28 — Traductions du site (français, arabe, anglais…)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `content_translations`.

Colonnes ajoutées à : `businesses`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 28-translations
```

## Prochaine étape : le PHP

Éditeur de traductions, choix de la langue sur le site public, traduction automatique facultative (module 34).

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
