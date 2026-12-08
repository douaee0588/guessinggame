# Module 31 — Signalements (faux établissement, avis abusif, message…)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `content_reports`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 31-reports
```

## Prochaine étape : le PHP

Bouton « Signaler » (avis, entreprise, message), file de modération dans SYNKRA Control (`admin/`).

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
