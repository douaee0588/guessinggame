# Module 27 — Marketplace publique et géolocalisation

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `marketplace_listings`, `amenities`, `resource_amenities`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 27-marketplace
```

## Prochaine étape : le PHP

`explore.php` (annuaire public : ville, catégorie, équipements, note), fiche marketplace de l'entreprise.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
