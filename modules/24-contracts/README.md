# Module 24 — Contrats et signature électronique (location de bureau au mois…)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `contract_templates`, `contracts`.

Modules requis avant celui-ci : 17-recurring-group.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 24-contracts
```

## Prochaine étape : le PHP

Modèles de contrat, envoi au client, page de signature (nom tapé + case d'accord), PDF signé.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
