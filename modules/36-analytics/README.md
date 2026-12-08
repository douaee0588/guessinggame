# Module 36 — Statistiques

**État : complet (SQL + PHP), testé.** Il remplace la section « Future analytics » annoncée sur `platform.php`.

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `business_daily_stats`, `site_visits` et 5 vues SQL |
| `analytics.php` | Calculs : indicateurs, série mensuelle, heures de pointe, classement des espaces, historique, visites |
| `charts.php` | Graphiques SVG / HTML sans bibliothèque externe |
| `analytics.css` | Styles des graphiques |
| `dashboard.php?business=<uuid>&period=30d\|90d\|12m` | Tableau de bord |
| `export.php` | Export CSV (mois + espaces) |
| `cron.php` | Historique journalier (ligne de commande) |

Accès : propriétaire, gérant et comptable.

## Contenu du tableau de bord

- **Indicateurs** : chiffre d'affaires confirmé, réservations confirmées et en attente, panier moyen, nouveaux clients, taux d'annulation, note moyenne, favoris. Chaque indicateur est comparé à la période précédente de même durée, avec une flèche et un texte (jamais la couleur seule).
- **Chiffre d'affaires sur 12 mois** : histogramme, détail au survol et au clavier, tableau de données.
- **Heures de pointe** : carte de chaleur jour × heure, dans le fuseau de l'entreprise.
- **Espaces les plus rentables** : réservations, heures et chiffre d'affaires.
- **Visites du site** : visites, visiteurs uniques, part mobile, taux de conversion (si le suivi est branché).

Les réservations sont rattachées à leur date de **début**. Le chiffre d'affaires ne compte que les réservations confirmées, dans la devise principale de l'entreprise.

## Brancher le suivi des visites

Dans `site.php`, juste avant `require $templateFile;` :

```php
require_once __DIR__ . '/modules/_core/helpers.php';
require_once __DIR__ . '/modules/36-analytics/analytics.php';
analytics_track_visit($db, (int)$business['id'], 'home');
```

Aucune adresse IP n'est stockée. Pour compter les visiteurs uniques, définissez `SYNKRA_ANALYTICS_SALT` (au moins 16 caractères aléatoires) dans l'environnement : un hash journalier non réversible est alors enregistré.

## Planifier l'historique

```bash
15 3 * * * cd /chemin/vers/synkra && php modules/36-analytics/cron.php
```
