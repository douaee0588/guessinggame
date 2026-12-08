# Module 11 — Abonnements des entreprises (modèle économique SYNKRA)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `platform_plans`, `business_subscriptions`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 11-subscriptions
```

## Prochaine étape : le PHP

`plans.php` (choix du plan), contrôle des limites (`max_resources`…) avant création, renouvellement via le prestataire de paiement.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
