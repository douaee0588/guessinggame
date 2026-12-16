# Modules SYNKRA

Chaque service de la plateforme est un module indépendant, dans son propre dossier `modules/NN-nom/` :

```
modules/
├── _core/                  Noyau commun à tous les modules
│   ├── bootstrap.php       Charge le backend SYNKRA + les fichiers ci-dessous
│   ├── helpers.php         Validation des entrées, accès aux entreprises, transactions, audit, JSON
│   ├── layout.php          Barre latérale, en-tête animé, icônes, composants (indicateurs, états vides…)
│   ├── module.css          Design commun : couleurs, mode sombre, composants, animations (préfixe « module- »)
│   └── module.js           Animations et petits comportements (aucune dépendance)
├── tools/
│   ├── install.php         Installe le SQL des modules (avec leurs dépendances)
│   ├── build-schema.php    Régénère database/services_extension.sql
│   ├── schema_lib.php      Fonctions partagées par ces deux outils
│   └── split_schema.py     Script de découpage d'origine (conservé pour mémoire)
└── NN-nom/
    ├── schema.sql          Tables du module (source de vérité)
    ├── nom.php             Fonctions métier (aucun affichage)
    ├── *.php               Pages et API
    └── README.md           Documentation du module
```

## État des 42 modules

| Module | Service | SQL | PHP |
|---|---|---|---|
| [00-services](00-services/README.md) | **Tous les services** : une seule page qui liste tout ce qui est utilisable | — | ✅ complet |
| [01-business-types](01-business-types/README.md) | Nouveaux types d'entreprises | ✅ | ⏳ à faire |
| [02-team](02-team/README.md) | Équipe de l'entreprise | ✅ | ⏳ à faire |
| [03-services-staff](03-services-staff/README.md) | Prestations et employés | ✅ | ⏳ à faire |
| [04-classes](04-classes/README.md) | Cours collectifs / sessions à places limitées | ✅ | ⏳ à faire |
| [05-locations](05-locations/README.md) | Multi-sites : une entreprise avec plusieurs adresses | ✅ | ⏳ à faire |
| [06-media](06-media/README.md) | Photos et médias envoyés par les entreprises | ✅ | ⏳ à faire |
| [07-cancellation-policies](07-cancellation-policies/README.md) | Politiques d'annulation et acomptes | ✅ | ⏳ à faire |
| [08-dynamic-pricing](08-dynamic-pricing/README.md) | Tarification dynamique | ✅ | ⏳ à faire |
| [09-payments](09-payments/README.md) | Paiements, remboursements et commissions | ✅ | ⏳ à faire |
| [10-invoices](10-invoices/README.md) | Factures et devis | ✅ | ⏳ à faire |
| [11-subscriptions](11-subscriptions/README.md) | Abonnements des entreprises | ✅ | ⏳ à faire |
| [12-promo-codes](12-promo-codes/README.md) | Codes promo | ✅ | ✅ complet |
| [13-loyalty](13-loyalty/README.md) | Fidélité, packs de séances et cartes cadeaux | ✅ | ⏳ à faire |
| [14-reviews](14-reviews/README.md) | Avis et notes | ✅ | ✅ complet |
| [15-favorites](15-favorites/README.md) | Favoris | ✅ | ✅ complet |
| [16-waitlist](16-waitlist/README.md) | Liste d'attente | ✅ | ⏳ à faire |
| [17-recurring-group](17-recurring-group/README.md) | Réservations récurrentes et réservations de groupe | ✅ | ⏳ à faire |
| [18-access-codes](18-access-codes/README.md) | Accès sans clé | ✅ | ⏳ à faire |
| [19-messaging](19-messaging/README.md) | Messagerie client ↔ entreprise | ✅ | ⏳ à faire |
| [20-notifications](20-notifications/README.md) | Notifications (e-mail, SMS, WhatsApp, in-app) et rappels | ✅ | ✅ complet |
| [21-crm](21-crm/README.md) | CRM : notes et étiquettes sur les clients | ✅ | ✅ complet |
| [22-marketing](22-marketing/README.md) | Campagnes marketing | ✅ | ⏳ à faire |
| [23-products](23-products/README.md) | Produits, stock et options ajoutées à une réservation | ✅ | ⏳ à faire |
| [24-contracts](24-contracts/README.md) | Contrats et signature électronique | ✅ | ⏳ à faire |
| [25-domains](25-domains/README.md) | Domaines personnalisés | ✅ | ⏳ à faire |
| [26-calendars](26-calendars/README.md) | Synchronisation de calendriers | ✅ | ⏳ à faire |
| [27-marketplace](27-marketplace/README.md) | Marketplace publique et géolocalisation | ✅ | ⏳ à faire |
| [28-translations](28-translations/README.md) | Traductions du site | ✅ | ⏳ à faire |
| [29-two-factor](29-two-factor/README.md) | Double authentification | ✅ | ⏳ à faire |
| [30-referrals](30-referrals/README.md) | Parrainage | ✅ | ⏳ à faire |
| [31-reports](31-reports/README.md) | Signalements | ✅ | ⏳ à faire |
| [32-support](32-support/README.md) | Centre d'aide et tickets de support | ✅ | ⏳ à faire |
| [33-api-webhooks](33-api-webhooks/README.md) | API publique et webhooks | ✅ | ⏳ à faire |
| [34-ai-assistant](34-ai-assistant/README.md) | Assistant IA | ✅ | ⏳ à faire |
| [35-audit-log](35-audit-log/README.md) | Journal d'audit | ✅ | ⏳ à faire |
| [36-analytics](36-analytics/README.md) | Statistiques : table journalière + vues prêtes à l'emploi | ✅ | ✅ complet |
| [37-car-rental](37-car-rental/README.md) | Location de voitures | ✅ | ✅ complet |
| [38-moroccan-food](38-moroccan-food/README.md) | Cuisine marocaine : plats traditionnels à commander (livraison, à emporter, événements) | ✅ | ✅ complet |
| [39-private-chef](39-private-chef/README.md) | Chef à domicile | ✅ | ✅ complet |
| [40-item-rental](40-item-rental/README.md) | Location de caftans et tenues, de vélos et scooters | ✅ | ✅ complet |
| [41-experiences](41-experiences/README.md) | Cours de cuisine marocaine, excursions et guides | ✅ | ✅ complet |
| [42-appointments](42-appointments/README.md) | Hammam et spa, studio photo, chauffeur privé | ✅ | ✅ complet |

## Installation

1. **Sauvegardez la base**, puis installez `database/install.sql` comme indiqué dans le README principal.
2. Installez les modules depuis la racine du projet, avec la même connexion que l'application (fichier `.env`) :

```bash
php modules/tools/install.php
```

Un seul module, avec ses dépendances : `php modules/tools/install.php 14-reviews`. Liste et dépendances : `php modules/tools/install.php --list`.

Le script vérifie que `users.id`, `businesses.id`, `resources.id` et `reservations.id` sont des `INT UNSIGNED`. Si ce sont des `BIGINT`, adaptez les colonnes qui y font référence.

3. Planifiez les tâches en ligne de commande :
   - `php modules/20-notifications/worker.php` toutes les 5 minutes (rappels et envois) ;
   - `php modules/36-analytics/cron.php` une fois par nuit (historique des statistiques).
4. Branchez l'envoi des e-mails (`synkra_mail_send()`, voir [20-notifications](20-notifications/README.md)).

## Modifier le SQL

Les fichiers `NN-nom/schema.sql` sont la source de vérité. Après une modification, régénérez le fichier complet :

```bash
php modules/tools/build-schema.php
```

## Nouvelles activités

Les modules 37 à 42 ajoutent douze **types d'entreprises** (dans `01-business-types`). Dans l'espace pro,
le groupe **Activité** du menu n'affiche que les pages du type de l'entreprise choisie. Côté client, le menu
propose **Réserver et commander** et **Mes commandes**.

| Type (`type_key`) | Activité | Module | Pages pro |
|---|---|---|---|
| `car_rental` | Location de voitures | 37 | Flotte, Locations |
| `moroccan_kitchen` | Cuisine marocaine | 38 | Menu, Commandes |
| `wedding_caterer` | Traiteur de fêtes et mariages | 38 | Menu, Commandes |
| `pastry_orders` | Pâtisserie marocaine sur commande | 38 | Menu, Commandes |
| `private_chef` | Chef à domicile | 39 | Profil et menus, Demandes |
| `outfit_rental` | Location de caftans et tenues | 40 | Articles et stock, Locations |
| `bike_scooter` | Location de vélos et scooters | 40 | Articles et stock, Locations |
| `cooking_class` | Cours de cuisine marocaine | 41 | Activités et séances, Participants |
| `desert_tours` | Excursions et guides | 41 | Activités et séances, Participants |
| `hammam_spa` | Hammam et spa | 42 | Prestations et horaires, Agenda |
| `photo_studio` | Studio photo et d'enregistrement | 42 | Prestations et horaires, Agenda |
| `driver_service` | Chauffeur privé et transferts aéroport | 42 | Prestations et horaires, Agenda |

Pour donner une activité à une entreprise, changez son `business_type_id` :

```sql
UPDATE businesses SET business_type_id = (SELECT id FROM business_types WHERE type_key = 'hammam_spa')
 WHERE public_id = '<uuid de l''entreprise>';
```

## Design

Les pages des modules ont leur propre design, aux couleurs de la page d'accueil SYNKRA
(lilas `#c9adff`, abricot `#f4b69a`, menthe `#93d9ca`, ciel `#accdf7`, nuit `#0d0b1a`).
Elles ne chargent plus `css/style.css` : aucun conflit avec les styles existants.

**Structure d'une page** : barre latérale sombre (marque, entreprise, menu groupé avec icônes
et page active), puis un en-tête animé (titre, icône, actions) et le contenu.
Sur mobile, le menu s'ouvre avec le bouton ☰ (fermeture par Échap ou en touchant à côté).

**Composants** (dans `_core/layout.php`) :

| Fonction | Rôle |
|---|---|
| `module_page_start($titre, [...])` | Options : `icon`, `subtitle`, `eyebrow`, `back` (lien retour), `actions` (boutons dans l'en-tête), `area` (`pro`, `client` ou `auto`) |
| `module_kpi($libellé, $valeur, $icône, $pied, $nombre, $teinte)` | Tuile d'indicateur ; `$nombre` active le compteur animé |
| `module_empty_state($icône, $titre, $texte, [$libellé, $url])` | État vide illustré, avec une action |
| `module_segmented($items, $actif, $lien, $label)` | Filtre en pastilles |
| `module_status($texte, 'ok'\|'warn'\|'off'\|'info')` | Pastille d'état (texte + point, jamais la couleur seule) |
| `module_avatar($nom)`, `module_meter($pourcent)`, `module_stars($note)`, `module_icon($nom)` | Avatar à initiales, jauge, étoiles, icône |

**Mouvement** : apparition en cascade au défilement, compteurs qui défilent jusqu'à leur valeur,
halos de couleur qui dérivent lentement, barres du graphique qui montent, cases de la carte de
chaleur qui apparaissent en diagonale, coupons qui se soulèvent au survol, aperçu du coupon en
direct pendant la saisie, étoiles et interrupteurs animés. **Toutes les animations s'arrêtent**
si le système de l'utilisateur demande moins de mouvement (`prefers-reduced-motion`).

**Mode sombre** : automatique, selon le réglage du système. Les couleurs des graphiques sont
choisies séparément pour chaque mode (`36-analytics/analytics.css`).

**Sans JavaScript**, tout reste utilisable : le contenu est visible, les formulaires fonctionnent,
le menu s'affiche en haut de page.

## Conventions pour écrire un module

- Chaque page commence par `require_once __DIR__ . '/../_core/bootstrap.php';`.
- Les pages pro appellent `module_select_business()` : l'entreprise est toujours vérifiée côté serveur (propriétaire, ou membre de l'équipe avec un rôle autorisé). Aucun identifiant interne n'est exposé : les URL utilisent les `public_id` (UUID).
- Tout POST passe par `module_require_post_csrf()`, puis redirige (303) avec un message flash.
- Les écritures liées se font dans `module_transaction()`. Les entrées sont lues avec `module_text()`, `module_int()`, `module_money()`, etc., qui refusent les tableaux et limitent la longueur.
- L'affichage passe toujours par `module_h()`. Les erreurs techniques vont dans `error_log()` ; l'utilisateur ne voit que des messages sûrs (`ModuleException`).
- Les actions sensibles sont inscrites au journal avec `module_audit()`.

## Tests effectués

Les 6 modules PHP ont été testés sur MariaDB 10.11 et PHP 8.3, avec un faux `backend/` (votre dossier `backend/` n'est pas dans le dépôt) qui reprend les mêmes noms de fonctions. Ont été vérifiés : les pages, les droits d'accès (l'entreprise d'un autre propriétaire est refusée), le CSRF, l'échappement HTML, l'utilisation simultanée d'un code promo, la déduplication des rappels et le rendu visuel des pages principales. Un test sur votre vraie installation reste nécessaire.
