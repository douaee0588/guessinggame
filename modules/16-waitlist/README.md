# Module 16 — Liste d'attente

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `waitlist_entries`.

Modules requis avant celui-ci : 03-services-staff, 04-classes.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 16-waitlist
```

## Prochaine étape : le PHP

`join.php` (s'inscrire sur un créneau complet), traitement à chaque annulation : prévenir le premier inscrit (événement `waitlist_spot` du module 20).

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
