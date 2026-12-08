<?php
declare(strict_types=1);

/**
 * Module 14 — Avis reçus (espace pro) : note moyenne, répartition,
 * réponse publique, masquer / republier un avis.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/reviews.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$filter = module_choice($_GET, 'filter', ['all', 'published', 'hidden', 'unanswered'], 'all');
$page = module_page_number($_GET);

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $reviewId = module_input($_POST, 'review_public_id') ?? '';
        $action = module_choice($_POST, 'action', ['reply', 'hide', 'publish'], '');
        module_transaction($db, static function (PDO $db) use ($action, $business, $reviewId, $user): void {
            if ($action === 'reply') {
                reviews_reply($db, $business, $reviewId, module_input($_POST, 'reply') ?? '');
            } elseif ($action === 'hide' || $action === 'publish') {
                reviews_set_visibility($db, $business['id'], $reviewId, $action === 'hide' ? 'hidden' : 'published');
                reviews_refresh_marketplace_rating($db, $business['id']);
            } else {
                throw new ModuleException('Action inconnue.');
            }
            module_audit($db, (int)$user['id'], $business['id'], 'review.' . $action, 'review', null, ['review' => $reviewId]);
        });
        module_flash('notice', ['reply' => 'Réponse enregistrée.', 'hide' => 'Avis masqué de votre page publique.', 'publish' => 'Avis de nouveau visible.'][$action]);
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('manage.php?' . http_build_query(['business' => $business['public_id'], 'filter' => $filter, 'page' => $page]));
}

module_page_start('Avis clients', ['business' => $business, 'businesses' => $businesses]);

if (!$business): ?>
  <p class="module-card module-empty">Choisissez une entreprise.</p>
<?php else:
    $summary = reviews_summary($db, $business['id']);
    $result = reviews_list_for_business($db, $business['id'], $filter, $page);
    $query = ['business' => $business['public_id'], 'filter' => $filter];
?>
  <div class="module-grid" style="margin-bottom:1.25rem">
    <div class="module-kpi"><span>Note moyenne</span><strong><?= $summary['average'] === null ? '—' : module_h(number_format($summary['average'], 1, ',', '')) ?></strong>
      <?= $summary['average'] === null ? '' : module_stars($summary['average']) ?></div>
    <div class="module-kpi"><span>Avis publiés</span><strong><?= $summary['count'] ?></strong></div>
    <div class="module-kpi"><span>Répartition</span>
      <?php foreach ($summary['distribution'] as $stars => $count): $pct = $summary['count'] > 0 ? round($count * 100 / $summary['count']) : 0; ?>
        <div class="module-meta" style="display:flex;gap:.5rem;align-items:center"><span style="width:2.5em"><?= $stars ?> ★</span>
          <span style="flex:1;height:.5rem;background:var(--module-line);border-radius:4px;overflow:hidden" aria-hidden="true"><span style="display:block;height:100%;width:<?= $pct ?>%;background:#e0a100"></span></span>
          <span style="width:2em;text-align:right"><?= $count ?></span></div>
      <?php endforeach; ?></div>
  </div>

  <section class="module-card">
    <nav class="module-actions" aria-label="Filtrer les avis" style="margin-bottom:.5rem">
      <?php foreach (['all' => 'Tous', 'unanswered' => 'Sans réponse', 'published' => 'Publiés', 'hidden' => 'Masqués'] as $key => $label): ?>
        <a class="module-button module-button-small <?= $filter === $key ? '' : 'module-button-light' ?>" href="?<?= module_h(http_build_query(['business' => $business['public_id'], 'filter' => $key])) ?>" <?= $filter === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($result['items'] === []): ?>
      <p class="module-empty">Aucun avis dans cette catégorie.</p>
    <?php else: ?>
      <ul class="module-list">
        <?php foreach ($result['items'] as $review): ?>
          <li>
            <div class="module-actions" style="justify-content: space-between">
              <span><?= module_stars((float)$review['rating']) ?> <strong><?= module_h($review['title'] ?? '') ?></strong></span>
              <span class="module-status module-status-<?= module_h($review['status']) ?>"><?= $review['status'] === 'hidden' ? 'Masqué' : 'Publié' ?></span>
            </div>
            <p class="module-meta"><?= module_h(module_short_name($review['first_name'], $review['last_name'])) ?> · <?= module_h($review['resource_name'] ?? '') ?> · <?= module_h(module_format_datetime($review['created_at'])) ?>
              <?php foreach (['rating_cleanliness' => 'Propreté', 'rating_comfort' => 'Confort', 'rating_value' => 'Qualité-prix'] as $key => $label): if ($review[$key] !== null): ?> · <?= $label ?> <?= (int)$review[$key] ?>/5<?php endif; endforeach; ?></p>
            <?php if ($review['body']): ?><p><?= nl2br(module_h($review['body'])) ?></p><?php endif; ?>

            <form method="post" class="module-form" style="margin-top:.5rem"><?= module_form_tokens($business) ?>
              <input type="hidden" name="review_public_id" value="<?= module_h($review['public_id']) ?>"><input type="hidden" name="action" value="reply">
              <label for="reply-<?= module_h($review['public_id']) ?>">Réponse publique</label>
              <textarea id="reply-<?= module_h($review['public_id']) ?>" name="reply" maxlength="<?= REVIEW_REPLY_MAX ?>" placeholder="Merci pour votre visite…"><?= module_h($review['owner_reply'] ?? '') ?></textarea>
              <div class="module-actions"><button class="module-button module-button-small" type="submit"><?= $review['owner_reply'] ? 'Modifier la réponse' : 'Répondre' ?></button>
                <?php if ($review['owner_reply']): ?><span class="module-meta">Laissez vide puis enregistrez pour supprimer la réponse.</span><?php endif; ?></div>
            </form>
            <form method="post" class="module-inline"><?= module_form_tokens($business) ?>
              <input type="hidden" name="review_public_id" value="<?= module_h($review['public_id']) ?>">
              <input type="hidden" name="action" value="<?= $review['status'] === 'hidden' ? 'publish' : 'hide' ?>">
              <button class="module-button module-button-small <?= $review['status'] === 'hidden' ? 'module-button-light' : 'module-button-danger' ?>" type="submit"><?= $review['status'] === 'hidden' ? 'Republier' : 'Masquer' ?></button></form>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php module_pagination($page, $result['total'], 20, $query); ?>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
