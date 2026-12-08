# Module 32 — Centre d'aide et tickets de support

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `help_articles`, `support_tickets`, `support_ticket_messages`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 32-support
```

## Prochaine étape : le PHP

Centre d'aide public, formulaire de ticket, suivi des tickets côté client et côté administrateur.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
