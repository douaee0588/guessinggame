# Module 26 — Synchronisation de calendriers (Google, Outlook, flux iCal)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `calendar_connections`, `calendar_event_links`, `external_busy_slots`.

Colonnes ajoutées à : `reservations`.

Modules requis avant celui-ci : 03-services-staff.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 26-calendars
```

## Prochaine étape : le PHP

Flux iCal privé (`feed.php?token=…`), puis connexion OAuth Google / Outlook.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
