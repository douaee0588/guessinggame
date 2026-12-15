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

module_page_start('Codes promo', ['business' => $business, 'businesses' => $businesses, 'icon' => 'tag',
    'subtitle' => 'Offrez une remise à vos clients au moment de la réservation.',
    'actions' => $business ? '<a class="module-button" href="#create">' . module_icon('plus') . 'Nouveau code</a>' : '']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') ?></section>
<?php else: $promos = promo_list($db, $business['id']); ?>
  <section class="module-card">
    <div class="module-card-head"><h2><?= module_icon('tag') ?>Vos codes</h2><span class="module-meta"><?= count($promos) ?> code(s)</span></div>
    <?php if ($promos === []): ?>
      <?= module_empty_state('tag', 'Aucun code promo', 'Créez votre premier code : il sera proposé à vos clients au moment de réserver.', ['Créer un code', '#create']) ?>
    <?php else: ?>
      <div class="module-coupons">
        <?php foreach ($promos as $i => $promo):
            $active = $promo['state'] === 'active';
            $used = (int)$promo['redemptions'];
            $max = $promo['max_redemptions'] !== null ? (int)$promo['max_redemptions'] : null; ?>
          <article class="module-coupon module-tone-<?= $i % 4 ?><?= $active ? '' : ' is-off' ?>" data-reveal>
            <div class="module-coupon-main">
              <div class="module-spread">
                <?= module_status(promo_state_label($promo['state']), $active ? 'ok' : ($promo['state'] === 'scheduled' ? 'warn' : 'off')) ?>
                <button type="button" class="module-button module-button-ghost module-button-small" data-copy="<?= module_h($promo['code']) ?>"><?= module_icon('check', 'module-copy-done') ?><span>Copier</span></button>
              </div>
              <p class="module-coupon-code"><?= module_h($promo['code']) ?></p>
              <?php if ($promo['description']): ?><p class="module-meta"><?= module_h($promo['description']) ?></p><?php endif; ?>
              <ul class="module-coupon-rules">
                <li><?= module_h(PROMO_APPLIES_TO[$promo['applies_to']] ?? $promo['applies_to']) ?></li>
                <?php if ($promo['min_order_amount'] !== null): ?><li>Dès <?= module_h(module_format_money((string)$promo['min_order_amount'], (string)$promo['currency'])) ?></li><?php endif; ?>
                <?php if ((int)$promo['first_booking_only'] === 1): ?><li>1ʳᵉ réservation seulement</li><?php endif; ?>
                <?php if ($promo['ends_at']): ?><li>Jusqu’au <?= module_h(module_format_datetime($promo['ends_at'], 'UTC')) ?> UTC</li><?php endif; ?>
              </ul>
              <div class="module-coupon-usage">
                <span class="module-meta"><?= $used ?><?= $max !== null ? ' / ' . $max : '' ?> utilisation(s) · <?= module_h(module_format_money((string)$promo['total_discount'], (string)($promo['currency'] ?? 'MAD'))) ?> offerts</span>
                <?php if ($max !== null): ?><?= module_meter($used * 100 / max(1, $max)) ?><?php endif; ?>
              </div>
            </div>
            <div class="module-coupon-stub">
              <strong><?= module_h(promo_describe($promo)) ?></strong>
              <form method="post" class="module-inline"><?= module_form_tokens($business) ?>
                <input type="hidden" name="promo_id" value="<?= (int)$promo['id'] ?>">
                <input type="hidden" name="action" value="<?= (int)$promo['is_active'] === 1 ? 'deactivate' : 'activate' ?>">
                <button class="module-button module-button-small module-button-light" type="submit"><?= (int)$promo['is_active'] === 1 ? 'Désactiver' : 'Réactiver' ?></button></form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="module-card" id="create">
    <h2><?= module_icon('plus') ?>Créer un code</h2>
    <?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <div class="module-create-layout">
    <form method="post" class="module-form" data-coupon-form><?= module_form_tokens($business) ?><input type="hidden" name="action" value="create">
      <div class="module-row">
        <div><label for="code">Code</label><input class="module-upper" id="code" name="code" type="text" maxlength="40" required pattern="[A-Za-z0-9][A-Za-z0-9_\-]{2,39}" value="<?= module_h($value('code')) ?>" placeholder="BIENVENUE10"></div>
        <div><label for="description">Description <span class="module-optional">(facultatif)</span></label><input id="description" name="description" type="text" maxlength="190" value="<?= module_h($value('description')) ?>" placeholder="Offre de lancement"></div>
      </div>
      <div class="module-row">
        <div><label for="discount_type">Type de remise</label><select id="discount_type" name="discount_type">
          <option value="percent" <?= $value('discount_type') === 'percent' ? 'selected' : '' ?>>Pourcentage (%)</option>
          <option value="fixed_amount" <?= $value('discount_type') === 'fixed_amount' ? 'selected' : '' ?>>Montant fixe</option></select></div>
        <div><label for="discount_value">Valeur</label><input id="discount_value" name="discount_value" type="text" inputmode="decimal" required value="<?= module_h($value('discount_value')) ?>" placeholder="10"></div>
        <div><label for="currency">Devise</label><input class="module-upper" id="currency" name="currency" type="text" maxlength="3" value="<?= module_h($value('currency')) ?>"></div>
      </div>
      <div class="module-row">
        <div><label for="applies_to">S’applique à</label><select id="applies_to" name="applies_to">
          <?php foreach (PROMO_APPLIES_TO as $key => $label): ?><option value="<?= $key ?>" <?= $value('applies_to') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div>
        <div><label for="min_order_amount">Montant minimum <span class="module-optional">(facultatif)</span></label><input id="min_order_amount" name="min_order_amount" type="text" inputmode="decimal" value="<?= module_h($value('min_order_amount')) ?>"></div>
      </div>
      <div class="module-row">
        <div><label for="max_redemptions">Utilisations max. <span class="module-optional">(vide = illimité)</span></label><input id="max_redemptions" name="max_redemptions" type="number" min="1" value="<?= module_h($value('max_redemptions')) ?>"></div>
        <div><label for="max_per_customer">Par client</label><input id="max_per_customer" name="max_per_customer" type="number" min="1" max="100" value="<?= module_h($value('max_per_customer')) ?>"></div>
      </div>
      <div class="module-row">
        <div><label for="starts_at">Début (UTC) <span class="module-optional">(facultatif)</span></label><input id="starts_at" name="starts_at" type="datetime-local" value="<?= module_h($value('starts_at')) ?>"></div>
        <div><label for="ends_at">Fin (UTC) <span class="module-optional">(facultatif)</span></label><input id="ends_at" name="ends_at" type="datetime-local" value="<?= module_h($value('ends_at')) ?>"></div>
      </div>
      <label class="module-check"><input type="checkbox" name="first_booking_only" value="1" <?= $value('first_booking_only') === '1' ? 'checked' : '' ?>> Réservé à la première réservation d’un client</label>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('sparkle') ?>Créer le code</button></div>
    </form>

    <aside class="module-coupon-preview" aria-label="Aperçu" aria-hidden="true">
      <p class="module-meta">Aperçu en direct</p>
      <article class="module-coupon module-tone-0">
        <div class="module-coupon-main">
          <?= module_status('Actif', 'ok') ?>
          <p class="module-coupon-code" data-preview="code" data-fallback="BIENVENUE10"><?= module_h($value('code') ?: 'BIENVENUE10') ?></p>
          <p class="module-meta" data-preview="description" data-fallback="Offre de lancement"><?= module_h($value('description') ?: 'Offre de lancement') ?></p>
        </div>
        <div class="module-coupon-stub"><strong data-preview="discount">-10 %</strong></div>
      </article>
    </aside>
    </div>
  </section>
<?php endif;
module_page_end();
