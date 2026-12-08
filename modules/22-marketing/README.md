# Module 22 — Campagnes marketing (e-mail / SMS / WhatsApp)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `marketing_consents`, `marketing_campaigns`, `campaign_recipients`.

Modules requis avant celui-ci : 12-promo-codes, 20-notifications.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 22-marketing
```

## Prochaine étape : le PHP

`campaigns.php` (créer, cibler par étiquette CRM, programmer), envoi via la file du module 20, lien de désinscription.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
