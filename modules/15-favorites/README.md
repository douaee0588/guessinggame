# Module 15 — Favoris

**État : complet (SQL + PHP), testé.**

Un client enregistre une entreprise entière ou un espace précis, puis retrouve ses favoris dans son compte.

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Table `user_favorites` (`resource_id = 0` pour l'entreprise entière) |
| `favorites.php` | Fonctions : `favorites_toggle()`, `favorites_list()`, `favorites_is_favorite()`, `favorites_button()` |
| `toggle.php` | Ajouter / retirer (POST + CSRF). Répond en JSON si `Accept: application/json`, sinon redirige |
| `index.php` | Page « Mes favoris » |

## Règles

- Seules les entreprises approuvées et les espaces actifs peuvent être ajoutés ; un espace doit appartenir à l'entreprise indiquée.
- 200 favoris maximum par compte.
- La redirection après l'action ne vise que deux pages internes (le site de l'entreprise ou la liste des favoris) : aucune redirection vers une URL libre.

## Ajouter le bouton sur le site d'une entreprise

Dans `templates/reservation-site.php` :

```php
<?php
require_once __DIR__ . '/../modules/_core/helpers.php';
require_once __DIR__ . '/../modules/15-favorites/favorites.php';
$isFavorite = $currentUser ? favorites_is_favorite($db, (int)$currentUser['id'], (int)$business['id']) : false;
echo favorites_button($isFavorite, $businessPublicId, null, 'modules/15-favorites/toggle.php');
?>
```

Pour revenir sur le site après le clic, ajoutez `<input type="hidden" name="return" value="site">` dans le formulaire.
