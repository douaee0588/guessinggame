# SYNKRA — version Laravel

Le même site que la version PHP (pages, nouveau design, services, français / anglais / arabe), avec Laravel 12.
Il fonctionne avec le PHP 8.2 de XAMPP. Composer et Node ne sont pas nécessaires si le dossier `vendor` est présent.

## Installer sur Windows (XAMPP)

1. Extrayez tout le zip, par exemple dans `C:\xampp\synkra-laravel`.
2. Dans XAMPP, démarrez **MySQL**.
3. Double-cliquez sur `installer-laravel.bat`.
4. Double-cliquez sur `lancer-laravel.bat` : le site s'ouvre sur http://127.0.0.1:8000

L'installation crée une base à part, `synkra_laravel`. L'ancien site et sa base `plateforme_saas_v3` ne changent pas.

## Comptes d'exemple (en local seulement)

Mot de passe : `SynkraDemo2026`

| Compte | Rôle |
|---|---|
| `client@synkra.test` | client |
| `pro33@synkra.test` | entreprise Dar Mima Cuisine |
| `admin@synkra.test` | administrateur (`/admin`) |

## E-mails

Par défaut, les messages sont écrits dans `storage/logs/laravel.log`. Pour les envoyer vraiment, dans `.env` :
`MAIL_MAILER=smtp`, puis le mot de passe d'application Gmail dans `MAIL_PASSWORD`. Ne partagez jamais ce fichier.

## Où trouver le code

| Dossier | Contenu |
|---|---|
| `routes/web.php` | adresses du site |
| `app/Http/Controllers` | une classe par partie du site |
| `app/Synkra` | règles des métiers (réservations, prix, photos, documents, assistant) |
| `app/Models` | tables de la base |
| `resources/views` | pages (Blade) |
| `lang/synkra` | traductions |
| `database/migrations`, `database/sql` | création de la base |
| `public` | styles, scripts, images, photos envoyées (`uploads`) |

## Commandes utiles

```bash
php artisan migrate --seed            # base et exemples
php artisan synkra:admin mail@exemple # donne le rôle administrateur
php artisan synkra:rappels            # rappels des réservations de demain
```

## Avant une mise en ligne

`APP_ENV=production`, `APP_DEBUG=false`, vraies clés Turnstile, un utilisateur MySQL dédié, et le domaine dirigé vers le dossier `public`.
Lancez `php artisan migrate --force` sans `--seed` : les comptes d'exemple ont un mot de passe connu.
