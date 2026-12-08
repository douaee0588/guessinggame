# Module 33 — API publique et webhooks

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `api_keys`, `webhook_endpoints`, `webhook_deliveries`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 33-api-webhooks
```

## Prochaine étape : le PHP

Création de clés API (affichées une seule fois), API REST en lecture, webhooks signés avec réessais.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
