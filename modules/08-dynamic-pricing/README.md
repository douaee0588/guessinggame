# Module 08 — Tarification dynamique (heures creuses, week-end, saison…)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `pricing_rules`.

Modules requis avant celui-ci : 03-services-staff.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 08-dynamic-pricing
```

## Prochaine étape : le PHP

`rules.php` (règles de prix), fonction `pricing_quote()` appelée par le moteur de réservation.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
