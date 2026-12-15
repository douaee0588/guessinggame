# Module 14 — Avis et notes

**État : complet (SQL + PHP), testé.**

Les clients notent une réservation terminée (1 à 5 étoiles, plus 3 notes détaillées facultatives et un commentaire). L'entreprise répond publiquement ou masque un avis. Une API JSON publique affiche les avis sur le site de l'entreprise.

## Fichiers

| Fichier | Rôle | Qui |
|---|---|---|
| `schema.sql` | Table `reviews` | — |
| `reviews.php` | Fonctions métier (aucun affichage) | — |
| `write.php?reservation=<uuid>` | Écrire ou modifier son avis | Client |
| `mine.php` | Réservations à évaluer et avis écrits | Client |
| `manage.php?business=<uuid>` | Note moyenne, répartition, réponse, masquer / republier | Propriétaire, gérant |
| `api.php?business=<uuid>&page=1` | Avis publiés en JSON (prénom + initiale seulement) | Public |

## Règles appliquées

- Seul le client d'une réservation **confirmée et terminée** depuis moins de 180 jours peut laisser un avis.
- Un seul avis par réservation (contrainte `UNIQUE`). Modification possible pendant 14 jours.
- Un avis masqué disparaît de la page publique et de la moyenne, mais reste en base.
- Notifications (module 20) : `new_review` au propriétaire, `review_reply` au client lors de la première réponse.
- Chaque action de l'entreprise est inscrite au journal d'audit (module 35).

## Afficher les avis sur le site public

Dans `templates/reservation-site.php`, ajoutez un bloc qui appelle l'API :

```html
<section id="avis" data-business="<?= auth_h($businessPublicId) ?>"></section>
<script>
fetch('modules/14-reviews/api.php?business=' + encodeURIComponent(document.getElementById('avis').dataset.business))
  .then(r => r.json())
  .then(data => { /* afficher data.summary.average et data.reviews (utiliser textContent, jamais innerHTML) */ });
</script>
```

Ajoutez aussi un lien « Donner mon avis » vers `modules/14-reviews/mine.php` dans `reservations.php`.
