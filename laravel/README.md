# SYNKRA — version Laravel

Le même site que la version PHP (pages, nouveau design, services, français / anglais / arabe), avec Laravel 12.
Il fonctionne avec le PHP 8.2 de XAMPP. Composer et Node ne sont pas nécessaires si le dossier `vendor` est présent.

## Installer sur Windows (XAMPP)

1. Dans `C:\xampp\htdocs`, renommez l'ancien dossier `syynkra` en `syynkra-ancien` (ne le supprimez pas).
2. Extrayez le zip dans `C:\xampp\htdocs`. Vous devez obtenir `C:\xampp\htdocs\syynkra\installer.bat`.
3. Dans XAMPP, démarrez **Apache** et **MySQL**.
4. Double-cliquez sur `installer.bat`, puis sur `lancer.bat`.
5. Le site s'ouvre sur http://localhost/syynkra/

La base est `plateforme_saas_v3`. Si elle existe déjà, vos comptes, entreprises et commandes restent.
Si elle n'existe pas (sur l'ordinateur d'un collègue), elle est créée avec les exemples. Les photos de `syynkra-ancien` sont copiées.

XAMPP et le dossier peuvent être à un autre endroit : `installer.bat` cherche XAMPP sur tous les disques.
Si le dossier n'est pas dans `htdocs`, ou si Apache est arrêté, `lancer.bat` ouvre le site sur http://127.0.0.1:8000

**Pour partager le projet**, donnez le zip d'origine, jamais votre propre dossier : il contient votre `.env` et ses mots de passe.

## Comptes d'exemple (en local seulement)

Présents si la base a été créée avec les exemples.

Mot de passe : `SynkraDemo2026`

| Compte | Rôle |
|---|---|
| `client@synkra.test` | client |
| `pro33@synkra.test` | entreprise Dar Mima Cuisine |
| `douae@synkra.test`, `aya@synkra.test`, `haitam@synkra.test`, `aymane@synkra.test`, `yahya@synkra.test` | administrateurs (`/admin`) |
| `admin@synkra.test` | administrateur (`/admin`) |

Un administrateur en ajoute ou en retire un autre dans `/admin/equipe`.

## E-mails

Par défaut, les messages sont écrits dans `storage/logs/laravel.log`. Pour les envoyer vraiment, dans `.env` :
`MAIL_MAILER=smtp`, puis le mot de passe d'application Gmail dans `MAIL_PASSWORD`. Ne partagez jamais ce fichier.

## Où trouver le code

| Dossier | Contenu |
|---|---|
| `routes/web.php` | adresses du site |
| `app/Http/Controllers` | une classe par partie du site ; `Entreprise/` pour créer et gérer une entreprise |
| `app/Synkra` | règles du site, un dossier par service (voir dessous) |
| `app/Models` | tables de la base |
| `resources/views` | pages (Blade), un dossier par service |
| `lang/synkra` | traductions |
| `database/migrations`, `database/sql` | création de la base |
| `public` | styles, scripts, images, photos envoyées (`uploads`) |

### Dans `app/Synkra`

| Dossier | Contenu |
|---|---|
| `Voitures`, `Cuisine`, `Chef`, `Location`, `Activites`, `RendezVous`, `Salles` | un service chacun : prix, disponibilités, réservations |
| `Entreprise` | création, documents, photos, publication, clients, promotions, statistiques |
| `Compte` | connexion, sécurité, mentions légales |
| `Messages` | e-mails, notifications, rappels |
| `Admin` | administration : statistiques, fiches, réclamations, équipe |
| `Assistant` | aide SYNKRA |
| `Commun` | fonctions partagées par tous les services |
| `Donnees` | listes : modèles de voitures, photos des exemples |

Un nouveau fichier `.php` placé dans un de ces dossiers est chargé tout seul par `app/Synkra/charger.php`.

## Commandes utiles

```bash
php artisan migrate --seed            # base et exemples
php artisan synkra:admin mail@exemple # donne le rôle administrateur
php artisan synkra:rappels            # prépare les rappels et envoie les messages
```

## Avant une mise en ligne

`APP_ENV=production`, `APP_DEBUG=false`, vraies clés Turnstile, un utilisateur MySQL dédié, et le domaine dirigé vers le dossier `public`.
Lancez `php artisan migrate --force` sans `--seed` : les comptes d'exemple ont un mot de passe connu.
