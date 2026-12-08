# Module 25 — Domaines personnalisés (www.monentreprise.ma)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `business_domains`.

Colonnes ajoutées à : `businesses`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 25-domains
```

## Prochaine étape : le PHP

`domains.php` (ajout, vérification DNS TXT), routage par nom de domaine dans `site.php`, certificat SSL côté serveur.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
