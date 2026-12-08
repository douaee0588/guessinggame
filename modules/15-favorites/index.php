<?php
declare(strict_types=1);

/**
 * Module 15 — Mes favoris (client).
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/favorites.php';

$user = module_require_user();
$favorites = favorites_list(auth_db(), (int)$user['id']);

module_page_start('Mes favoris', ['area' => 'client', 'subtitle' => count($favorites) . ' élément(s) enregistré(s)']);
?>
<section class="module-card">
  <?php if ($favorites === []): ?>
    <p class="module-empty">Aucun favori pour l’instant. Sur le site d’une entreprise, utilisez « ♡ Ajouter aux favoris ».</p>
  <?php else: ?>
    <ul class="module-list">
      <?php foreach ($favorites as $favorite): $available = (int)$favorite['is_available'] === 1 && (int)$favorite['resource_available'] === 1; ?>
        <li class="module-actions" style="justify-content: space-between">
          <span>
            <strong><?= module_h($favorite['resource_name'] ?? $favorite['display_name']) ?></strong>
            <?php if ($favorite['resource_name']): ?> · <?= module_h($favorite['display_name']) ?><?php endif; ?>
            <br><span class="module-meta"><?= module_h($favorite['city'] ?? '') ?>
              <?php if ($favorite['price'] !== null): ?> · <?= module_h(module_format_money($favorite['price'], (string)$favorite['currency'])) ?> / <?= module_h($favorite['pricing_unit']) ?><?php endif; ?></span>
            <?php if (!$available): ?><br><span class="module-status module-status-inactive">Actuellement indisponible</span><?php endif; ?>
          </span>
          <span class="module-actions">
            <?php if ($available): ?><a class="module-button module-button-small" href="<?= module_h(module_url('site.php?business=' . rawurlencode($favorite['business_public_id']))) ?>">Voir</a><?php endif; ?>
            <form method="post" action="toggle.php" class="module-inline"><?= module_form_tokens() ?>
              <input type="hidden" name="business" value="<?= module_h($favorite['business_public_id']) ?>">
              <?php if ($favorite['resource_public_id']): ?><input type="hidden" name="resource" value="<?= module_h($favorite['resource_public_id']) ?>"><?php endif; ?>
              <button class="module-button module-button-small module-button-light" type="submit">Retirer</button></form>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php
module_page_end();
