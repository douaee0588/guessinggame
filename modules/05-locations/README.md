# Module 05 — Multi-sites : une entreprise avec plusieurs adresses

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `business_locations`.

Colonnes ajoutées à : `resources`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 05-locations
```

## Prochaine étape : le PHP

`locations.php` (adresses, carte), sélection de l'adresse sur chaque ressource.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
