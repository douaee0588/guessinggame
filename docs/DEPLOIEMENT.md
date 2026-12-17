# Mettre SYNKRA en ligne

Ce guide complète `docs/PROBLEMES-ET-AMELIORATIONS.md`. Suivez les étapes dans l'ordre.

## 1. Avant tout

- [ ] Le dépôt contient bien `backend/`, `templates/`, `assets/`, `admin/` et `database/install.sql` (sans `.env`, ni `business-documents/`, ni copie de la base).
- [ ] Les vérifications GitHub (onglet **Actions**) sont vertes.
- [ ] Les pages légales (`legal/`) sont complétées : remplacez les valeurs entre crochets dans `legal/_layout.php` (raison sociale, adresse, RC/ICE, e-mail, hébergeur, déclaration CNDP).

## 2. Base de données

1. Installez la base : `database/install.sql`, puis les services :
   ```bash
   php modules/tools/install.php
   ```
2. Créez l'utilisateur limité de l'application : modifiez puis exécutez `database/create_app_user.sql`.
3. Dans `.env` : `DB_USER=synkra_app` et son mot de passe. **Jamais `root` en production.**
4. N'importez **pas** `database/demo_data.sql` en ligne : il contient des comptes de démonstration au mot de passe connu.
5. Créez votre compte sur le site, validez l'e-mail, puis donnez-lui le rôle administrateur :
   ```bash
   php tools/grant-admin.php votre@adresse.ma
   ```

## 3. Secrets (`.env`)

- `APP_ENV=production` et `APP_URL=https://votre-domaine`.
- SMTP : un mot de passe d'application (Gmail) ou votre fournisseur d'e-mails.
- Cloudflare Turnstile : créez un widget sur dash.cloudflare.com et remplacez les clés de test.
- Le fichier `.env` ne doit jamais être envoyé sur GitHub (déjà ignoré par `.gitignore`).

## 4. Serveur web

**Apache** : le fichier `.htaccess` bloque les secrets, les dossiers privés et ajoute des en-têtes de sécurité,
avec ou sans `mod_rewrite`. Activez aussi `mod_headers`.

**Nginx** : `.htaccess` n'est pas lu. Ajoutez ces règles dans le bloc `server` :

```nginx
location ~ /\.(?!well-known) { deny all; }
location ~* \.(sql|sql\.gz|dump|bak|log|pem|key|md|sh|yml)$ { deny all; }
location ~ ^/(database|docs|tests|backend|tools|private|business-documents|modules/tools)(/|$) { deny all; }
add_header X-Content-Type-Options nosniff always;
add_header Referrer-Policy strict-origin-when-cross-origin always;
add_header X-Frame-Options SAMEORIGIN always;
```

**Le plus sûr (étape suivante)** : un dossier `public/` qui contient seulement les pages, `css/`, `js/` et `assets/`,
et vers lequel pointe le serveur. `backend/`, `database/` et `.env` restent au-dessus, jamais accessibles par une URL.

Toujours en **HTTPS** (Let's Encrypt est gratuit).

## 5. Tâches planifiées

| Tâche | Fréquence | Commande |
|---|---|---|
| Envoi des notifications et rappels | toutes les 5 minutes | `php modules/20-notifications/worker.php` |
| Historique des statistiques | chaque nuit | `php modules/36-analytics/cron.php` |

Linux (cron) :
```bash
*/5 * * * * cd /chemin/synkra && php modules/20-notifications/worker.php
```
Windows (XAMPP) : Planificateur de tâches → programme `C:\xampp\php\php.exe`, argument : chemin complet du script.

## 6. E-mails des services

Les notifications des services (location confirmée, nouvelle commande…) sont mises en file par le module 20.
Elles partent avec la même configuration SMTP que les e-mails de vérification (`synkra_mail_send()` dans `backend/config/mailer.php`) : il suffit que `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` et `MAIL_FROM` soient remplis dans `.env`.

## 7. Après la mise en ligne

- Sauvegarde automatique de la base chaque nuit, gardée hors du serveur.
- Surveillez les journaux d'erreurs PHP la première semaine.
- Testez une réservation de chaque type avec un vrai compte client.
