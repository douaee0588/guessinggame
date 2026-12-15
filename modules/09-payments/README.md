# Module 09 — Paiements, remboursements et commissions

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `business_payment_accounts`, `payments`, `refunds`, `payouts`.

Modules requis avant celui-ci : 04-classes.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 09-payments
```

## Prochaine étape : le PHP

Intégration d'un prestataire (Stripe ou CMI) : création du paiement, page de retour, webhook signé, remboursements. Nécessite des clés API du prestataire.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
