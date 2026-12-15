# Module 23 — Produits, stock et options ajoutées à une réservation

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `products`, `stock_movements`, `reservation_addons`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 23-products
```

## Prochaine étape : le PHP

`products.php` (catalogue, stock), options proposées pendant la réservation, alerte stock bas.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
