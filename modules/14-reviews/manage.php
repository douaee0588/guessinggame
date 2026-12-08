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

module_page_start('Avis clients', ['business' => $business, 'businesses' => $businesses, 'icon' => 'star',
    'subtitle' => 'Répondez à vos clients : chaque réponse est publique.']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') ?></section>
<?php else:
    $summary = reviews_summary($db, $business['id']);
    $result = reviews_list_for_business($db, $business['id'], $filter, $page);
    $query = ['business' => $business['public_id'], 'filter' => $filter];
    $distribution = '<span class="module-distribution">';
    foreach ($summary['distribution'] as $stars => $count) {
        $pct = $summary['count'] > 0 ? $count * 100 / $summary['count'] : 0;
        $distribution .= '<span>' . (int)$stars . ' ★</span>' . module_meter($pct, 'module-meter-star') . '<span>' . (int)$count . '</span>';
    }
    $distribution .= '</span>';
?>
  <div class="module-grid">
    <?= module_kpi('Note moyenne', $summary['average'] === null ? '—' : number_format($summary['average'], 1, ',', '') . ' / 5', 'star',
        $summary['average'] === null ? 'Pas encore d’avis' : module_stars($summary['average']), $summary['average'], 0) ?>
    <?= module_kpi('Avis publiés', (string)$summary['count'], 'message', '', (float)$summary['count'], 2) ?>
    <?= module_kpi('Répartition', '', 'chart', $distribution, null, 1) ?>
  </div>

  <section class="module-card">
    <div class="module-card-head">
      <h2><?= module_icon('message') ?>Avis</h2>
      <?= module_segmented(['all' => 'Tous', 'unanswered' => 'Sans réponse', 'published' => 'Publiés', 'hidden' => 'Masqués'], $filter,
          static fn(string $key): string => '?' . http_build_query(['business' => $business['public_id'], 'filter' => $key]), 'Filtrer les avis') ?>
    </div>
    <?php if ($result['items'] === []): ?>
      <?= module_empty_state('star', 'Aucun avis dans cette catégorie', 'Les avis arrivent après les réservations terminées.') ?>
    <?php else: ?>
      <ul class="module-list">
        <?php foreach ($result['items'] as $review): $author = module_short_name($review['first_name'], $review['last_name']); ?>
          <li class="module-list-item module-review">
            <?= module_avatar($review['first_name'] . ' ' . $review['last_name']) ?>
            <div>
              <div class="module-spread">
                <span><strong><?= module_h($author) ?></strong> <span class="module-meta">· <?= module_h($review['resource_name'] ?? '') ?> · <?= module_h(module_format_datetime($review['created_at'])) ?></span></span>
                <?= module_status($review['status'] === 'hidden' ? 'Masqué' : 'Publié', $review['status'] === 'hidden' ? 'off' : 'ok') ?>
              </div>
              <p><?= module_stars((float)$review['rating']) ?> <strong><?= module_h($review['title'] ?? '') ?></strong></p>
              <?php if ($review['body']): ?><p><?= nl2br(module_h($review['body'])) ?></p><?php endif; ?>
              <p class="module-coupon-rules">
                <?php foreach (['rating_cleanliness' => 'Propreté', 'rating_comfort' => 'Confort', 'rating_value' => 'Qualité-prix'] as $key => $label): if ($review[$key] !== null): ?>
                  <span class="module-chip"><?= $label ?> <?= (int)$review[$key] ?>/5</span>
                <?php endif; endforeach; ?></p>
              <?php if ($review['owner_reply']): ?><div class="module-quote"><strong>Votre réponse</strong><?= nl2br(module_h($review['owner_reply'])) ?></div><?php endif; ?>

              <details class="module-reply" <?= $review['owner_reply'] ? '' : 'open' ?>>
                <summary><?= $review['owner_reply'] ? 'Modifier la réponse' : 'Répondre' ?></summary>
                <form method="post" class="module-form"><?= module_form_tokens($business) ?>
                  <input type="hidden" name="review_public_id" value="<?= module_h($review['public_id']) ?>"><input type="hidden" name="action" value="reply">
                  <label class="module-sr-only" for="reply-<?= module_h($review['public_id']) ?>">Réponse publique</label>
                  <textarea id="reply-<?= module_h($review['public_id']) ?>" name="reply" maxlength="<?= REVIEW_REPLY_MAX ?>" placeholder="Merci pour votre visite…"><?= module_h($review['owner_reply'] ?? '') ?></textarea>
                  <div class="module-spread"><button class="module-button module-button-small" type="submit"><?= module_icon('send') ?>Publier la réponse</button>
                    <?php if ($review['owner_reply']): ?><span class="module-meta">Laissez vide puis publiez pour supprimer la réponse.</span><?php endif; ?></div>
                </form>
              </details>
              <form method="post" class="module-inline"><?= module_form_tokens($business) ?>
                <input type="hidden" name="review_public_id" value="<?= module_h($review['public_id']) ?>">
                <input type="hidden" name="action" value="<?= $review['status'] === 'hidden' ? 'publish' : 'hide' ?>">
                <button class="module-button module-button-small <?= $review['status'] === 'hidden' ? 'module-button-light' : 'module-button-ghost' ?>" type="submit">
                  <?= module_icon($review['status'] === 'hidden' ? 'eye' : 'eye-off') ?><?= $review['status'] === 'hidden' ? 'Republier' : 'Masquer de ma page' ?></button></form>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php module_pagination($page, $result['total'], 20, $query); ?>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
