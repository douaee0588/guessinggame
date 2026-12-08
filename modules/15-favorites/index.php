<?php
declare(strict_types=1);

/**
 * Module 15 — Mes favoris (client).
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/favorites.php';

$user = module_require_user();
$favorites = favorites_list(auth_db(), (int)$user['id']);

module_page_start('Mes favoris', ['area' => 'client', 'icon' => 'heart', 'subtitle' => count($favorites) . ' élément(s) enregistré(s)']);
?>
<?php if ($favorites === []): ?>
  <section class="module-card"><?= module_empty_state('heart', 'Aucun favori pour l’instant', 'Sur le site d’une entreprise, touchez « ♡ Ajouter aux favoris » pour la retrouver ici.') ?></section>
<?php else: ?>
  <div class="module-favorites">
    <?php foreach ($favorites as $i => $favorite): $available = (int)$favorite['is_available'] === 1 && (int)$favorite['resource_available'] === 1;
        $name = (string)($favorite['resource_name'] ?? $favorite['display_name']); ?>
      <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
        <div class="module-favorite-art" aria-hidden="true"><span><?= module_h(module_initials($name)) ?></span><i></i><i></i></div>
        <div class="module-favorite-body">
          <h2><?= module_h($name) ?></h2>
          <p class="module-meta"><?php if ($favorite['resource_name']): ?><?= module_h($favorite['display_name']) ?> · <?php endif; ?><?= module_h($favorite['city'] ?? '') ?></p>
          <?php if ($favorite['price'] !== null): ?><p class="module-favorite-price"><?= module_h(module_format_money($favorite['price'], (string)$favorite['currency'])) ?> <span class="module-meta">/ <?= module_h($favorite['pricing_unit']) ?></span></p><?php endif; ?>
          <?php if (!$available): ?><?= module_status('Actuellement indisponible', 'off') ?><?php endif; ?>
          <div class="module-spread">
            <?php if ($available): ?><a class="module-button module-button-small" href="<?= module_h(module_url('site.php?business=' . rawurlencode($favorite['business_public_id']))) ?>">Voir<?= module_icon('arrow-right') ?></a><?php else: ?><span></span><?php endif; ?>
            <form method="post" action="toggle.php" class="module-inline"><?= module_form_tokens() ?>
              <input type="hidden" name="business" value="<?= module_h($favorite['business_public_id']) ?>">
              <?php if ($favorite['resource_public_id']): ?><input type="hidden" name="resource" value="<?= module_h($favorite['resource_public_id']) ?>"><?php endif; ?>
              <button class="module-heart is-on" type="submit" aria-pressed="true"><?= module_icon('heart') ?><span class="module-sr-only">Retirer des favoris</span></button></form>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif;
module_page_end();
