# SYNKRA : problèmes à éviter et améliorations

Analyse du projet de départ, c'est-à-dire les pages PHP à la racine du dépôt (commit « Add files via upload »).
Chaque point indique **où** se trouve le problème, **pourquoi** il est gênant et **comment** le corriger.

> Ce document ne concerne pas le dossier `modules/`, ajouté ensuite. Il est documenté dans `modules/README.md`.

---

## Sommaire

1. [Résumé](#1-résumé)
2. [Ce qui est déjà bien fait](#2-ce-qui-est-déjà-bien-fait-à-garder)
3. [Problèmes à corriger](#3-problèmes-à-corriger)
4. [Erreurs à ne pas refaire](#4-erreurs-à-ne-pas-refaire)
5. [Améliorations de la plateforme](#5-améliorations-de-la-plateforme)
6. [Plan d'action conseillé](#6-plan-daction-conseillé)

---

## État des corrections (17 décembre 2026)

| Point | État |
|---|---|
| 3.1 Dépôt incomplet (`backend/`, `templates/`, `assets/`, `admin/`, `install.sql`) | ✅ reconstruits : nouveau backend, `install.sql`, données de démo, modèles, CSS, JS, images et console d'administration ; le parcours complet est testé |
| 3.2 `makefile` et `guessinggame.sh` | ✅ supprimés |
| 3.3 Connexion qui révèle les e-mails | ✅ corrigé dans `login.php` (mot de passe toujours vérifié) |
| 3.4 Pages légales | ✅ `legal/terms.php`, `privacy.php`, `cookies.php`, `notice.php` — informations de la société à compléter |
| 3.5 Compte `root` | ✅ `database/create_app_user.sql` et avertissement dans `.env.example` |
| 3.6 Protection des dossiers | ✅ `.htaccess` renforcé (marche aussi sans `mod_rewrite`), règles Nginx dans `docs/DEPLOIEMENT.md` ; dossier `public/` séparé à faire |
| 3.7 Paramètres d'URL | ✅ 32 lectures vérifiées dans 7 pages |
| 3.8 Tests automatiques | ✅ `tests/run.php` (30 vérifications) et `.github/workflows/tests.yml` |
| 3.9 Lignes trop longues | ⏳ à faire avec `templates/` |
| 3.10 JavaScript dans le HTML | ⏳ à faire (pages légales et modules : déjà sans script en ligne) |
| 3.11 Site en anglais | ⏳ à faire |
| 3.12 « Coming soon » | ✅ Food et Services disponibles sur `platform.php` ; les modèles de site Commerce et Food restent annoncés « bientôt » dans `business-onboarding.php` |

## 1. Résumé

| Priorité | Problème | Fichier(s) |
|---|---|---|
| 🔴 Bloquant | Le dépôt est incomplet : le site ne démarre pas après un `git clone` | tout le projet |
| 🔴 Bloquant | `make` efface la documentation SYNKRA | `makefile`, `guessinggame.sh` |
| 🟠 Sécurité | La connexion répond plus vite quand l'e-mail n'existe pas | `login.php` |
| 🟠 Sécurité | Liens « Terms » et « Privacy Policy » vides (RGPD) | `login.php` |
| 🟠 Sécurité | Base de données en `root` sans mot de passe dans l'exemple | `.env.example` |
| 🟠 Sécurité | La protection des dossiers ne fonctionne que sous Apache | `.htaccess` |
| 🟡 Robustesse | Paramètres d'URL convertis sans vérification | `login.php`, `business-onboarding.php` |
| 🟡 Robustesse | Aucun test automatique | tout le projet |
| 🟡 Qualité | Lignes de plus de 1 000 caractères | 8 pages |
| 🟡 Qualité | JavaScript écrit directement dans le HTML | 6 pages |
| 🟡 Produit | Site uniquement en anglais | 19 pages |
| 🟡 Produit | Fonctions affichées « Coming soon » ou « Planned » | `platform.php`, `business-onboarding.php` |

---

## 2. Ce qui est déjà bien fait (à garder)

Le code de départ est sérieux. Ces bonnes habitudes doivent rester dans chaque nouvelle page :

- **Requêtes préparées partout** (`prepare()` puis `execute([...])`). Aucune requête SQL n'est construite en collant du texte : c'est la meilleure protection contre l'injection SQL.
- **Jeton CSRF sur les formulaires** (`auth_csrf_token()`, `auth_verify_csrf()`). Personne ne peut envoyer un formulaire à la place de l'utilisateur.
- **Échappement de l'affichage** avec `auth_h()`. Le HTML tapé par un utilisateur ne s'exécute pas.
- **Mots de passe hachés** (`password_hash`, `password_verify`, `password_needs_rehash`).
- **Limite de tentatives** à la connexion (`auth_rate_allowed`, par adresse IP et par compte).
- **Redirection 303 après un POST** : recharger la page ne renvoie pas le formulaire.
- **Documents des entreprises hors du dossier web** (`PRIVATE_DOCUMENTS_PATH`).
- **Fichiers sensibles exclus de Git** (`.env`, sauvegardes SQL, clés) grâce au `.gitignore`.
- **Erreurs techniques masquées** (`display_errors = 0` dans `reservation.php` et `resources.php`).

---

## 3. Problèmes à corriger

### 3.1 🔴 Le dépôt est incomplet

**Où :** tout le projet. Les pages chargent des dossiers qui n'ont jamais été envoyés sur GitHub :

| Dossier manquant | Rôle | Utilisé par |
|---|---|---|
| `backend/` | connexion, base de données, e-mails, réservations | une vingtaine de pages |
| `database/install.sql` | création des tables | installation |
| `templates/` | site de réservation public, widget assistant | `site.php`, `platform.php` |
| `css/`, `js/`, `assets/` | styles, animations, images, logo | toutes les pages |
| `admin/` | console « SYNKRA Control » | menu administrateur |

**Pourquoi c'est grave :** une personne qui clone le dépôt (un collègue, un jury, toi sur un autre ordinateur) obtient une erreur fatale sur toutes les pages. Si ton ordinateur tombe en panne, ces fichiers sont perdus.

**Comment corriger :**

1. Copie ces dossiers dans le dépôt.
2. Vérifie qu'aucun secret n'est envoyé :
   ```bash
   git status
   ```
   ```bash
   git check-ignore -v .env
   ```
   La seconde commande doit afficher la règle du `.gitignore` qui ignore `.env`.
3. N'envoie **jamais** le vrai `.env`, les documents des entreprises (`business-documents/`) ni une copie de la base.

### 3.2 🔴 Deux projets mélangés : `make` efface la documentation

**Où :** `makefile` et `guessinggame.sh`, restes d'un ancien exercice (« Guessing Game »).

**Pourquoi c'est gênant :** la commande `make` réécrit `README.md` avec le titre « # Guessing Game ». Toute la documentation SYNKRA disparaît. Le nom du dépôt (`guessinggame`) ne correspond pas non plus au projet.

**Comment corriger :**

- Supprime ces deux fichiers, ou range-les dans un autre dépôt :
  ```bash
  git rm makefile guessinggame.sh
  ```
- Renomme le dépôt en `synkra` dans GitHub : Settings → General → Repository name. GitHub redirige automatiquement les anciens liens.

### 3.3 🟠 La connexion révèle quels e-mails ont un compte

**Où :** `login.php`, ligne 141 :

```php
if (!$account || !password_verify($password, $account['password_hash'])) {
```

**Pourquoi c'est gênant :** quand l'e-mail n'existe pas, `password_verify()` n'est pas appelé. La réponse arrive donc plus vite, d'environ 50 à 100 ms. En mesurant ce temps, quelqu'un peut deviner quelles adresses ont un compte SYNKRA, puis les cibler (hameçonnage, mots de passe volés ailleurs).

**Comment corriger :** vérifie toujours un mot de passe, même quand le compte n'existe pas :

```php
// Hash factice (généré une fois avec password_hash) : même coût de calcul qu’un vrai mot de passe.
$dummyHash = '$2y$10$8eUzJmqJM04KI7yOHMlpL.BNfJI/TXLCPAAUwkyTm5WUSyXW3ItWK';
$passwordOk = password_verify($password, $account['password_hash'] ?? $dummyHash);
if (!$account || !$passwordOk) {
    $errors[] = 'Email address or password is incorrect.';
}
```

Le message d'erreur est déjà identique dans les deux cas, ce qui est très bien. Il faut le garder.

### 3.4 🟠 Pages légales absentes

**Où :** `login.php`, lignes 243 et 252 :

```html
I agree to the <a href="#terms">Terms</a> and <a href="#privacy">Privacy Policy</a>.
```

**Pourquoi c'est gênant :** l'utilisateur coche « J'accepte les conditions », mais les liens ne mènent nulle part. Dès que la plateforme collecte des noms, e-mails, téléphones et documents d'entreprise, une politique de confidentialité est **obligatoire** (RGPD en Europe, loi 09-08 au Maroc). Le consentement donné sans texte n'a pas de valeur.

**Comment corriger :** crée `terms.php`, `privacy.php` et `cookies.php`, puis fais pointer les liens vers ces pages. La politique de confidentialité doit indiquer :
- les données collectées ;
- leur usage et leur durée de conservation ;
- comment demander leur suppression ;
- l'adresse e-mail de contact.

### 3.5 🟠 Compte `root` sans mot de passe

**Où :** `.env.example`

```ini
DB_USER=root
DB_PASSWORD=
```

**Pourquoi c'est gênant :** c'est acceptable sur XAMPP en local. Mais si ce réglage est recopié sur un serveur, une faille dans n'importe quelle page donne accès à **toutes** les bases du serveur, avec le droit de les supprimer.

**Comment corriger :** crée un utilisateur dédié qui n'a accès qu'à la base SYNKRA :

```sql
CREATE USER 'synkra_app'@'localhost' IDENTIFIED BY 'un-mot-de-passe-long-et-aleatoire';
GRANT SELECT, INSERT, UPDATE, DELETE ON plateforme_saas_v3.* TO 'synkra_app'@'localhost';
```

Ajoute ensuite une phrase dans `.env.example`, par exemple « Ne jamais utiliser root en production ».

### 3.6 🟠 Protection des dossiers seulement sous Apache

**Où :** `.htaccess`

**Pourquoi c'est gênant :** les règles qui bloquent `backend/config`, `database` ou `.env` ne marchent que sous Apache avec `mod_rewrite` activé. Avec Nginx, le serveur intégré de PHP ou un hébergeur mal réglé, ces fichiers deviennent téléchargeables. Le bloc `<IfModule mod_rewrite.c>` échoue **sans aucune alerte** si le module est désactivé.

**Comment corriger (le plus sûr) :** sépare le code public du code privé.

```
synkra/
├── public/          ← seul dossier visible sur le web (pages, css, js, assets)
├── backend/         ← jamais accessible par une URL
├── database/
└── .env
```

Le serveur web pointe vers `public/`. Les pages chargent le backend avec `require __DIR__ . '/../backend/...'`. Ainsi, aucune règle ne peut être oubliée.

### 3.7 🟡 Paramètres d'URL non vérifiés

**Où :** `login.php`, lignes 17 et 35 à 43, et `business-onboarding.php`. Exemple :

```php
$mode = (string)($_GET['mode'] ?? 'login');
```

**Pourquoi c'est gênant :** dans l'adresse `login.php?mode[]=x`, PHP reçoit un **tableau**. La conversion `(string)` produit un avertissement « Array to string conversion » dans les journaux, et la valeur devient le texte `"Array"`. Ce n'est pas une faille ici, mais cela pollue les journaux et peut casser une logique ailleurs.

**Comment corriger :** vérifie le type avant de convertir. C'est déjà ce que fait le reste du projet :

```php
$mode = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : 'login';
```

### 3.8 🟡 Aucun test automatique

**Pourquoi c'est gênant :** une plateforme de réservation a des règles délicates :
- deux clients sur le même créneau ;
- réservation en attente qui expire ;
- annulation, fuseaux horaires, heures d'ouverture.

Sans tests, chaque modification risque de casser une règle sans que personne ne s'en aperçoive.

**Comment corriger :**

1. Installe PHPUnit :
   ```bash
   composer require --dev phpunit/phpunit
   ```
2. Commence par tester les fonctions de `backend/reservations.php` : créneau libre, créneau déjà pris, réservation qui dépasse la fermeture.
3. Ajoute un fichier `.github/workflows/tests.yml` pour lancer `php -l` et les tests à chaque envoi sur GitHub.

### 3.9 🟡 Lignes de plus de 1 000 caractères

**Où :** les pages dont la ligne la plus longue dépasse 900 caractères :

| Fichier | Ligne la plus longue |
|---|---|
| `business-customer-enroll.php` | 1 531 caractères |
| `account.php` | 1 524 caractères |
| `reset-password.php` | 1 314 caractères |
| `login.php` | 1 030 caractères |
| `platform.php` | 1 021 caractères |
| `business-dashboard.php` | 1 000 caractères |
| `forgot-password.php` | 994 caractères |
| `verify-email.php` | 985 caractères |

**Pourquoi c'est gênant :** tout le HTML d'un bloc tient sur une seule ligne. C'est très difficile à relire. Un oubli d'échappement passe inaperçu, et sur GitHub une modification d'un seul mot affiche la ligne entière comme changée.

**Comment corriger :**
- un élément HTML par ligne, avec une indentation ;
- les morceaux répétés (en-tête, menu, pied de page) dans `templates/` ;
- un formateur automatique (extension PHP Intelephense dans VS Code, ou `php-cs-fixer`).

### 3.10 🟡 JavaScript mélangé au HTML

**Où :** `business-dashboard.php`, `business-settings.php`, `login.php`, `platform.php`, `professional-workspace.php`, `reservations.php`. Ces pages contiennent des blocs `<script>` écrits dans la page, ou des attributs `onclick=` / `onchange=`.

**Pourquoi c'est gênant :** cela empêche d'activer une **Content-Security-Policy** (CSP), la meilleure protection du navigateur contre l'injection de scripts. Le code est aussi dupliqué d'une page à l'autre.

**Comment corriger :** déplace ce code dans des fichiers `js/*.js` et remplace `onchange="..."` par un attribut `data-...` lu par le script. Les nouveaux modules utilisent déjà cette méthode (`modules/_core/module.js`, attribut `data-autosubmit`). Une fois tout le code déplacé, ajoute cet en-tête :

```php
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");
```

### 3.11 🟡 Site uniquement en anglais

**Où :** 19 pages déclarent `lang="en"`, et tous les textes sont en anglais (« Sign in », « Email address or password is incorrect »…).

**Pourquoi c'est gênant :** les clients et les professionnels visés sont probablement francophones (Maroc, France). Une plateforme dans leur langue inspire plus confiance et convertit mieux.

**Comment corriger :** rassemble les textes dans des fichiers `lang/fr.php` et `lang/en.php`, puis affiche-les avec une fonction `t('login.error')`. Le module `28-translations` prévoit déjà les tables pour traduire le contenu des entreprises.

### 3.12 🟡 Fonctions annoncées mais absentes

**Où :**
- `platform.php` : modèles « Commerce » et « Food » marqués « Coming soon » (lignes 32-33), « Future analytics / Planned » (lignes 40 et 76) ;
- `business-onboarding.php` : trois choix marqués « Coming soon » (lignes 257, 258, 286) ;
- `business-resources.php` : on ne peut choisir qu'une image déjà présente dans `assets/images/` (ligne 105). Il n'y a pas d'envoi de photo ;
- `login.php` : clés Cloudflare Turnstile de démonstration (`your_cloudflare_site_key`) dans `.env.example`.

**Pourquoi c'est gênant :** un visiteur qui voit beaucoup de « bientôt disponible » doute du sérieux de la plateforme. Avec des clés Turnstile de démonstration, la protection anti-robots ne fonctionne pas.

**Comment corriger :** cache les blocs non terminés plutôt que de les afficher, remplace « Future analytics » par le vrai tableau de bord (module `36-analytics`, déjà fait), et crée de vraies clés Turnstile avant la mise en ligne.

---

## 4. Erreurs à ne pas refaire

| ❌ À éviter | ✅ À faire à la place |
|---|---|
| Envoyer des fichiers sur GitHub par « Add files via upload » sans vérifier ce qui manque | Utiliser `git add` + `git status` : on voit exactement ce qui part et ce qui reste |
| Envoyer `.env`, des sauvegardes `.sql` ou des documents clients | Garder le `.gitignore` actuel et ne jamais forcer avec `git add -f` |
| Mettre plusieurs projets dans le même dépôt | Un dépôt par projet, avec un nom clair (`synkra`) |
| Écrire `(string)$_GET['x']` directement | Vérifier avec `is_string()`, ou utiliser une fonction de lecture commune |
| Construire une requête SQL avec `.` et une variable | Toujours `prepare()` + `execute([...])` |
| Afficher une variable sans `auth_h()` | Échapper **chaque** valeur affichée, même celles qui viennent de la base |
| Mettre des messages différents pour « e-mail inconnu » et « mauvais mot de passe » | Un seul message : « E-mail ou mot de passe incorrect » |
| Laisser un lien `href="#"` ou une case « J'accepte » sans texte réel | Créer la page avant d'afficher le lien |
| Tout écrire sur une seule ligne | Un élément par ligne, et des gabarits réutilisables |
| Écrire `onclick="..."` dans le HTML | Un fichier `.js` séparé et des attributs `data-*` |
| Tester seulement en cliquant | Des tests automatiques pour les règles de réservation |
| Utiliser `root` pour la base | Un utilisateur MariaDB avec des droits limités |
| Modifier directement la base de production | Des fichiers de migration SQL versionnés (comme `modules/NN-nom/schema.sql`) |
| Afficher les erreurs PHP aux visiteurs | `display_errors = 0` en production, et les erreurs dans `error_log()` |
| Promettre des fonctions « Coming soon » partout | N'afficher que ce qui fonctionne |
| Animer sans limite | Respecter `prefers-reduced-motion` (fait dans les nouveaux modules) |

---

## 5. Améliorations de la plateforme

Légende : ✅ déjà fait dans `modules/` · 🧩 tables SQL prêtes (PHP à écrire) · 💡 idée nouvelle

### Pour les clients

| Amélioration | État |
|---|---|
| Avis et notes sur les espaces | ✅ module 14 |
| Liste de favoris | ✅ module 15 |
| Rappels avant la réservation (e-mail, SMS, WhatsApp) | ✅ module 20 (envoi d'e-mail à brancher) |
| Codes promo | ✅ module 12 (à brancher dans la réservation) |
| Paiement en ligne (Stripe, CMI pour le Maroc) | 🧩 module 09 |
| Factures PDF | 🧩 module 10 |
| Liste d'attente quand un créneau est complet | 🧩 module 16 |
| Messagerie avec l'entreprise | 🧩 module 19 |
| Ajout au calendrier (Google, Outlook, fichier `.ics`) | 🧩 module 26 |
| Carte des espaces | 💡 |
| Calendrier visuel des disponibilités | 💡 |
| Application installable sur téléphone (PWA) | 💡 |

### Pour les professionnels

| Amélioration | État |
|---|---|
| Vraies statistiques (chiffre d'affaires, heures de pointe, espaces rentables) | ✅ module 36 |
| Fichier clients avec notes et étiquettes | ✅ module 21 |
| Plusieurs membres d'équipe (gérant, réceptionniste) | 🧩 module 02 |
| Envoi de photos pour les espaces | 🧩 module 06 |
| Tarifs dynamiques (heures creuses, week-end) | 🧩 module 08 |
| Abonnements et forfaits | 🧩 module 11 |
| Politique d'annulation | 🧩 module 07 |
| Campagnes marketing | 🧩 module 22 |

### Pour la plateforme

| Amélioration | État |
|---|---|
| Double authentification (2FA) pour les propriétaires et les administrateurs | 🧩 module 29 |
| Journal d'audit des actions sensibles | 🧩 module 35 (déjà utilisé par les modules faits) |
| Assistant IA réellement branché | 🧩 module 34 |
| Modèles « Commerce » et « Food » terminés | 💡 |
| Version française et multilingue | 🧩 module 28 + fichiers de langue |
| Installation en une commande avec Docker | 💡 |
| Pages légales (conditions, confidentialité, cookies) | 💡 **obligatoire** |
| Design unifié avec les nouveaux modules (mode sombre, animations) | 💡 besoin des dossiers `css/` et `js/` |

---

## 6. Plan d'action conseillé

**Étape 1 : rendre le projet complet et sûr (1 à 2 jours)**
1. Envoyer `backend/`, `templates/`, `database/install.sql`, `css/`, `js/`, `assets/`, `admin/` (sans secrets).
2. Supprimer `makefile` et `guessinggame.sh`, puis renommer le dépôt en `synkra`.
3. Corriger la connexion (point 3.3) et les paramètres d'URL (point 3.7).
4. Créer les pages légales (point 3.4).

**Étape 2 : brancher ce qui est déjà prêt (2 à 3 jours)**
5. Brancher l'envoi d'e-mails (`synkra_mail_send()`), les codes promo dans la réservation et les liens vers les nouveaux modules.
6. Lancer les tâches planifiées : `modules/20-notifications/worker.php` toutes les 5 minutes et `modules/36-analytics/cron.php` chaque nuit.

**Étape 3 : qualité (en continu)**
7. Ajouter PHPUnit et une vérification GitHub Actions.
8. Sortir le JavaScript du HTML, puis activer la Content-Security-Policy.
9. Découper les longues lignes et utiliser `templates/`.

**Étape 4 : nouvelles fonctions**
10. Traduire en français.
11. Ajouter le paiement en ligne, puis l'équipe, puis les photos.
12. Mettre en ligne avec le dossier `public/` séparé (point 3.6) et un utilisateur MariaDB limité (point 3.5).
