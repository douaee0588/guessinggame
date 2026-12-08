<?php
declare(strict_types=1);

/**
 * Module 12 — Codes promo (espace pro) : créer, suivre les utilisations, activer / désactiver.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/promo_codes.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$errors = [];
$values = ['discount_type' => 'percent', 'currency' => 'MAD', 'max_per_customer' => '1', 'applies_to' => 'all'];

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = module_choice($_POST, 'action', ['create', 'activate', 'deactivate'], '');
    try {
        module_require_post_csrf();
        if ($action === 'create') {
            $values = array_merge($values, array_filter($_POST, 'is_string'));
            $id = module_transaction($db, static fn(PDO $db) => promo_create($db, $business['id'], $_POST));
            module_audit($db, (int)$user['id'], $business['id'], 'promo.created', 'promo_code', $id);
            module_flash('notice', 'Code promo créé. Partagez-le avec vos clients !');
        } elseif ($action === 'activate' || $action === 'deactivate') {
            $id = filter_var($_POST['promo_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) throw new ModuleException('Code promo introuvable.', 404);
            promo_set_active($db, $business['id'], $id, $action === 'activate');
            module_audit($db, (int)$user['id'], $business['id'], 'promo.' . $action . 'd', 'promo_code', $id);
            module_flash('notice', $action === 'activate' ? 'Code réactivé.' : 'Code désactivé : il ne peut plus être utilisé.');
        } else {
            throw new ModuleException('Action inconnue.');
        }
        module_redirect_after_post('manage.php?business=' . rawurlencode($business['public_id']));
    } catch (ModuleException $e) {
        if ($action !== 'create') {
            module_flash('error', $e->getMessage());
            module_redirect_after_post('manage.php?business=' . rawurlencode($business['public_id']));
        }
        $errors[] = $e->getMessage();
    }
}
$value = static fn(string $key): string => (string)($values[$key] ?? '');

module_page_start('Codes promo', ['business' => $business, 'businesses' => $businesses,
    'subtitle' => 'Offrez une remise à vos clients au moment de la réservation.']);

if (!$business): ?>
  <p class="module-card module-empty">Choisissez une entreprise.</p>
<?php else: $promos = promo_list($db, $business['id']); ?>
  <section class="module-card">
    <h2>Vos codes</h2>
    <?php if ($promos === []): ?>
      <p class="module-empty">Aucun code promo. Créez le premier ci-dessous.</p>
    <?php else: ?>
      <div class="module-table-wrap"><table class="module-table">
        <thead><tr><th>Code</th><th>Remise</th><th>Conditions</th><th class="num">Utilisations</th><th class="num">Total offert</th><th>État</th><th><span class="module-sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($promos as $promo): ?>
          <tr>
            <td><strong><?= module_h($promo['code']) ?></strong><?php if ($promo['description']): ?><br><span class="module-meta"><?= module_h($promo['description']) ?></span><?php endif; ?></td>
            <td><?= module_h(promo_describe($promo)) ?></td>
            <td class="module-meta">
              <?= module_h(PROMO_APPLIES_TO[$promo['applies_to']] ?? $promo['applies_to']) ?>
              <?php if ($promo['min_order_amount'] !== null): ?><br>Dès <?= module_h(module_format_money((string)$promo['min_order_amount'], (string)$promo['currency'])) ?><?php endif; ?>
              <?php if ((int)$promo['first_booking_only'] === 1): ?><br>1ʳᵉ réservation seulement<?php endif; ?>
              <?php if ($promo['ends_at']): ?><br>Jusqu’au <?= module_h(module_format_datetime($promo['ends_at'], 'UTC')) ?> UTC<?php endif; ?>
            </td>
            <td class="num"><?= (int)$promo['redemptions'] ?><?= $promo['max_redemptions'] !== null ? ' / ' . (int)$promo['max_redemptions'] : '' ?></td>
            <td class="num"><?= module_h(module_format_money((string)$promo['total_discount'], (string)($promo['currency'] ?? 'MAD'))) ?></td>
            <td><span class="module-status module-status-<?= $promo['state'] === 'active' ? 'active' : 'inactive' ?>"><?= module_h(promo_state_label($promo['state'])) ?></span></td>
            <td><form method="post" class="module-inline"><?= module_form_tokens($business) ?>
              <input type="hidden" name="promo_id" value="<?= (int)$promo['id'] ?>">
              <input type="hidden" name="action" value="<?= (int)$promo['is_active'] === 1 ? 'deactivate' : 'activate' ?>">
              <button class="module-button module-button-small <?= (int)$promo['is_active'] === 1 ? 'module-button-danger' : 'module-button-light' ?>" type="submit"><?= (int)$promo['is_active'] === 1 ? 'Désactiver' : 'Réactiver' ?></button></form></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </section>

  <section class="module-card">
    <h2>Créer un code</h2>
    <?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="create">
      <div class="module-row">
        <div><label for="code">Code</label><input id="code" name="code" type="text" maxlength="40" required pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,39}" value="<?= module_h($value('code')) ?>" placeholder="BIENVENUE10" style="text-transform:uppercase"></div>
        <div><label for="description">Description <span class="module-meta">(facultatif)</span></label><input id="description" name="description" type="text" maxlength="190" value="<?= module_h($value('description')) ?>" placeholder="Offre de lancement"></div>
      </div>
      <div class="module-row">
        <div><label for="discount_type">Type de remise</label><select id="discount_type" name="discount_type">
          <option value="percent" <?= $value('discount_type') === 'percent' ? 'selected' : '' ?>>Pourcentage (%)</option>
          <option value="fixed_amount" <?= $value('discount_type') === 'fixed_amount' ? 'selected' : '' ?>>Montant fixe</option></select></div>
        <div><label for="discount_value">Valeur</label><input id="discount_value" name="discount_value" type="text" inputmode="decimal" required value="<?= module_h($value('discount_value')) ?>" placeholder="10"></div>
        <div><label for="currency">Devise</label><input id="currency" name="currency" type="text" maxlength="3" value="<?= module_h($value('currency')) ?>"></div>
        <div><label for="applies_to">S’applique à</label><select id="applies_to" name="applies_to">
          <?php foreach (PROMO_APPLIES_TO as $key => $label): ?><option value="<?= $key ?>" <?= $value('applies_to') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="module-row">
        <div><label for="min_order_amount">Montant minimum <span class="module-meta">(facultatif)</span></label><input id="min_order_amount" name="min_order_amount" type="text" inputmode="decimal" value="<?= module_h($value('min_order_amount')) ?>"></div>
        <div><label for="max_redemptions">Utilisations max. <span class="module-meta">(vide = illimité)</span></label><input id="max_redemptions" name="max_redemptions" type="number" min="1" value="<?= module_h($value('max_redemptions')) ?>"></div>
        <div><label for="max_per_customer">Par client</label><input id="max_per_customer" name="max_per_customer" type="number" min="1" max="100" value="<?= module_h($value('max_per_customer')) ?>"></div>
      </div>
      <div class="module-row">
        <div><label for="starts_at">Début (UTC) <span class="module-meta">(facultatif)</span></label><input id="starts_at" name="starts_at" type="datetime-local" value="<?= module_h($value('starts_at')) ?>"></div>
        <div><label for="ends_at">Fin (UTC) <span class="module-meta">(facultatif)</span></label><input id="ends_at" name="ends_at" type="datetime-local" value="<?= module_h($value('ends_at')) ?>"></div>
      </div>
      <label><input type="checkbox" name="first_booking_only" value="1" <?= $value('first_booking_only') === '1' ? 'checked' : '' ?>> Réservé à la première réservation d’un client</label>
      <div class="module-actions"><button class="module-button" type="submit">Créer le code</button></div>
    </form>
  </section>
<?php endif;
module_page_end();
