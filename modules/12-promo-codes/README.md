# Module 12 — Codes promo

**État : complet (SQL + PHP), testé. Reste à brancher dans le moteur de réservation** (fichier `backend/reservations.php`, absent du dépôt).

## Fichiers

| Fichier | Rôle |
|---|---|
| `schema.sql` | Tables `promo_codes`, `promo_code_redemptions` ; colonnes `discount_amount`, `promo_code_id` dans `reservations` |
| `promo_codes.php` | Fonctions métier : création, vérification, utilisation |
| `manage.php?business=<uuid>` | Espace pro : créer, suivre les utilisations, activer / désactiver |
| `check.php` | API JSON : aperçu de la remise avant de réserver (n'enregistre rien) |

## Règles vérifiées par `promo_quote()`

Code actif, dates de début et de fin, type de réservation, devise, montant minimum, limite totale, limite par client, réservé à la première réservation. Le calcul est fait en centimes entiers ; une remise ne peut jamais dépasser le montant.

Un code inexistant et un code désactivé donnent le même message : on ne révèle pas quels codes existent. `check.php` limite les essais (15 par client et 30 par adresse IP, toutes les 15 minutes).

## Branchement dans la création d'une réservation

`promo_redeem()` doit être appelée **dans la même transaction** que la création de la réservation : elle verrouille le code (`SELECT … FOR UPDATE`), donc deux clients ne peuvent pas dépasser la limite en même temps (testé). Dans `reservation_create_in_transaction()`, après l'`INSERT` de la réservation :

```php
require_once __DIR__ . '/../modules/12-promo-codes/promo_codes.php';
if (!empty($payload['promo_code'])) {
    $promo = promo_redeem($db, $businessId, $userId, (string)$payload['promo_code'], $totalPrice, $currency, $reservationId);
    $db->prepare('UPDATE reservations SET discount_amount = ?, promo_code_id = ?, total_price = ? WHERE id = ?')
       ->execute([$promo['discount_amount'], $promo['promo_id'], $promo['final_amount'], $reservationId]);
}
```

Si la réservation est annulée avant paiement, `promo_release_for_reservation($db, $reservationId)` rend le code au client.
