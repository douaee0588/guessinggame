<?php
declare(strict_types=1);

/**
 * Module 14 — Mes avis (client) : réservations à évaluer + avis déjà écrits.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/reviews.php';

$user = module_require_user();
$db = auth_db();
$pending = reviews_pending_for_user($db, (int)$user['id']);
$written = reviews_by_author($db, (int)$user['id']);

module_page_start('Mes avis', ['area' => 'client']);
?>
<section class="module-card">
  <h2>À évaluer</h2>
  <?php if ($pending === []): ?>
    <p class="module-empty">Aucune réservation terminée en attente d’avis.</p>
  <?php else: ?>
    <ul class="module-list">
      <?php foreach ($pending as $reservation): ?>
        <li class="module-actions" style="justify-content: space-between">
          <span><strong><?= module_h($reservation['resource_name']) ?></strong> · <?= module_h($reservation['business_name']) ?><br>
            <span class="module-meta"><?= module_h(module_format_datetime($reservation['starts_at'], (string)$reservation['time_zone'])) ?></span></span>
          <a class="module-button module-button-small" href="write.php?reservation=<?= module_h(rawurlencode($reservation['public_id'])) ?>">Donner mon avis</a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<section class="module-card">
  <h2>Avis publiés</h2>
  <?php if ($written === []): ?>
    <p class="module-empty">Vous n’avez encore écrit aucun avis.</p>
  <?php else: ?>
    <ul class="module-list">
      <?php foreach ($written as $review): ?>
        <li>
          <div class="module-actions" style="justify-content: space-between">
            <span><?= module_stars((float)$review['rating']) ?> <strong><?= module_h($review['title'] ?? $review['resource_name'] ?? '') ?></strong></span>
            <?php if ($review['status'] === 'hidden'): ?><span class="module-status module-status-hidden">Masqué par l’entreprise</span><?php endif; ?>
          </div>
          <p class="module-meta"><?= module_h($review['business_name']) ?> · <?= module_h(module_format_datetime($review['created_at'], 'Africa/Casablanca', false)) ?></p>
          <?php if ($review['body']): ?><p><?= nl2br(module_h($review['body'])) ?></p><?php endif; ?>
          <?php if ($review['owner_reply']): ?>
            <blockquote class="module-card" style="margin:.5rem 0 0"><strong>Réponse de <?= module_h($review['business_name']) ?></strong><br><?= nl2br(module_h($review['owner_reply'])) ?></blockquote>
          <?php endif; ?>
          <?php if ((int)$review['editable'] === 1 && $review['status'] !== 'removed'): ?>
            <a class="module-button module-button-small module-button-light" href="write.php?reservation=<?= module_h(rawurlencode($review['reservation_public_id'])) ?>">Modifier</a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php
module_page_end();
