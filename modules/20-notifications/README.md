# Module 20 — Notifications et rappels

**État : complet (SQL + PHP), testé. Reste à brancher l'envoi des e-mails, SMS et WhatsApp** (voir ci-dessous).

## Fichiers

| Fichier | Rôle | Qui |
|---|---|---|
| `schema.sql` | Préférences, file d'envoi, notifications in-app, réglages des rappels | — |
| `notifications.php` | Fonctions métier. Les autres modules appellent seulement `notifications_notify()` | — |
| `channels.php` | Modèles de messages et expéditeurs par canal | — |
| `index.php` | Cloche : liste, marquer comme lu, ouvrir le lien | Tout utilisateur |
| `preferences.php` | Choisir les canaux par type d'événement | Tout utilisateur |
| `reminders.php?business=<uuid>` | Rappels automatiques avant les réservations (ex. e-mail 24 h avant) | Propriétaire, gérant |
| `worker.php` | Envoi de la file et création des rappels (ligne de commande uniquement) | Cron |

`modules/_core/bootstrap.php` charge ce module automatiquement : le compteur de notifications non lues apparaît dans le menu de toutes les pages de modules.

## Fonctionnement

1. Un module appelle `notifications_notify($db, $userId, $businessId, 'new_review', $titre, $texte, $lien)`.
2. La notification in-app est créée tout de suite. Les e-mails, SMS et WhatsApp sont ajoutés à `notification_queue`, selon les préférences de l'utilisateur.
3. `worker.php` (toutes les 5 minutes) crée les rappels dus et envoie la file. En cas d'échec, il réessaie après 2, 4, 8 et 16 minutes, puis marque le message `failed`. Une clé de déduplication empêche tout double envoi.

Les SMS et WhatsApp ne partent que vers un numéro vérifié (`users.phone_verified_at`). WhatsApp demande en plus un consentement explicite (`users.whatsapp_opt_in_at`, enregistré quand l'utilisateur coche la case). Les liens enregistrés sont uniquement des chemins internes, vérifiés.

## À brancher (une fois)

Dans `backend/config/mailer.php`, ajoutez une fonction qui utilise votre configuration SMTP existante :

```php
function synkra_mail_send(string $to, string $subject, string $textBody): bool { /* … votre envoi SMTP … */ }
```

Faites de même pour `synkra_sms_send()` et `synkra_whatsapp_send()` avec votre prestataire. Tant qu'une fonction est absente, le canal échoue proprement (« non configuré ») et rien n'est envoyé par un autre moyen.

## Planifier le worker

```bash
*/5 * * * * cd /chemin/vers/synkra && php modules/20-notifications/worker.php
```

Sous Windows (XAMPP) : Planificateur de tâches → programme `C:\xampp\php\php.exe`, argument `modules\20-notifications\worker.php`, dossier de départ = racine du projet, répéter toutes les 5 minutes.
