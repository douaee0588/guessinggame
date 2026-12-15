# Module 10 — Factures et devis

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `invoice_sequences`, `invoices`, `invoice_lines`.

Colonnes ajoutées à : `businesses`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 10-invoices
```

## Prochaine étape : le PHP

Génération du numéro (verrou sur `invoice_sequences`), PDF de la facture, `invoices.php` (liste, envoi par e-mail), avoirs.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
