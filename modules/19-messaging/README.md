# Module 19 — Messagerie client ↔ entreprise

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `conversations`, `messages`.

Modules requis avant celui-ci : 06-media.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 19-messaging
```

## Prochaine étape : le PHP

`inbox.php` (client et entreprise), `conversation.php`, notification `new_message`.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
