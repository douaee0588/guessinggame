# Module 01 — Nouveaux types d'entreprises (modèles)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)


Colonnes ajoutées à : `business_types`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 01-business-types
```

## Prochaine étape : le PHP

Adapter `site.php` (aujourd'hui limité à `type_key='coworking'`) puis créer un modèle de site par `booking_mode` ; activer chaque type (`is_active=1`) quand son modèle est prêt.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
