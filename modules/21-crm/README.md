# Module 21 — CRM (fichier clients)

**État : complet (SQL + PHP), testé.**

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `customer_notes`, `customer_tags`, `customer_tag_assignments` |
| `crm.php` | Fonctions métier : liste, fiche, notes, étiquettes, export CSV |
| `customers.php?business=<uuid>` | Liste : recherche, filtre par étiquette, tri, gestion des étiquettes, export CSV (`&export=csv`) |
| `customer.php?business=<uuid>&customer=<uuid>` | Fiche : statistiques, prochaine visite, étiquettes, notes privées, historique |

Accès : propriétaire, gérant et réceptionniste (rôles du module 02).

## Règles

- Un « client » est un utilisateur inscrit chez l'entreprise (`business_customers`) **ou** qui y a déjà réservé. Une entreprise ne voit jamais les autres comptes : une fiche hors de ce périmètre renvoie 404 (testé), et ses statistiques ne comptent que ses propres réservations.
- « Dernière visite » ne compte que les réservations confirmées déjà commencées ; les réservations à venir apparaissent dans « Prochaine ».
- Les notes et étiquettes sont privées : le client ne les voit jamais. Une note supprimée est conservée en base (`deleted_at`).
- L'export CSV utilise le séparateur « ; » et l'UTF-8 avec BOM (ouverture directe dans Excel en français). Les cellules qui commencent par `=`, `+`, `-` ou `@` sont préfixées d'une apostrophe pour bloquer les formules ; les numéros de téléphone `+212…` s'affichent donc `'+212…`.
- L'export est inscrit au journal d'audit (module 35).
