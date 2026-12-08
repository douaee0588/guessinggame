# Module 06 — Photos et médias envoyés par les entreprises

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `media_files`, `resource_media`.

Colonnes ajoutées à : `staff_members`.

Modules requis avant celui-ci : 03-services-staff.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 06-media
```

## Prochaine étape : le PHP

`upload.php` (envoi d'images : vérification du type réel avec Fileinfo, redimensionnement, nom aléatoire hors du dossier web), `media.php` (servir une image), galerie par ressource.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
