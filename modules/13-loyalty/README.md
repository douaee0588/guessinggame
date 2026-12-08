# Module 13 — Fidélité, packs de séances et cartes cadeaux

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `loyalty_programs`, `loyalty_transactions`, `prepaid_packs`, `customer_packs`, `gift_cards`, `gift_card_transactions`.

Colonnes ajoutées à : `class_bookings`.

Modules requis avant celui-ci : 04-classes, 09-payments.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 13-loyalty
```

## Prochaine étape : le PHP

`loyalty.php` (programme de points), packs prépayés et cartes cadeaux (achat via le module 09).

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
