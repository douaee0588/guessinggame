<?php
declare(strict_types=1);

/**
 * Module 20 — Mes notifications (cloche).
 * GET  : liste paginée, filtre « non lues »
 * POST : action=read (une notification) ou action=read_all
 */

require_once __DIR__ . '/../_core/bootstrap.php';

$user = module_require_user();
$db = auth_db();
$userId = (int)$user['id'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $action = module_choice($_POST, 'action', ['read', 'read_all', 'open'], '');
        if ($action === 'read_all') {
            $count = notifications_mark_read($db, $userId, null);
            module_flash('notice', $count > 0 ? "{$count} notification(s) marquée(s) comme lue(s)." : 'Tout était déjà lu.');
        } elseif ($action === 'read' || $action === 'open') {
            $id = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) throw new ModuleException('Notification introuvable.');
            notifications_mark_read($db, $userId, $id);
            if ($action === 'open') {
                // Le lien est relu en base (jamais depuis le formulaire) : pas de redirection ouverte possible.
                $query = $db->prepare('SELECT link_url FROM in_app_notifications WHERE id = ? AND user_id = ?');
                $query->execute([$id, $userId]);
                $link = (string)($query->fetchColumn() ?: '');
                if ($link !== '' && notifications_is_internal_link($link)) module_redirect_after_post(module_url($link));
            }
        }
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('index.php' . (isset($_GET['unread']) ? '?unread=1' : ''));
}

$unreadOnly = ($_GET['unread'] ?? '') === '1';
$page = module_page_number($_GET);
$result = notifications_list($db, $userId, $page, 20, $unreadOnly);
$unreadCount = notifications_unread_count($db, $userId);

module_page_start('Notifications', ['area' => 'client', 'subtitle' => $unreadCount > 0 ? "{$unreadCount} non lue(s)" : 'Tout est lu.']);
?>
<section class="module-card">
  <div class="module-actions" style="justify-content: space-between; margin-bottom: .5rem">
    <nav class="module-actions" aria-label="Filtre">
      <a class="module-button module-button-small <?= $unreadOnly ? 'module-button-light' : '' ?>" href="index.php" <?= $unreadOnly ? '' : 'aria-current="page"' ?>>Toutes</a>
      <a class="module-button module-button-small <?= $unreadOnly ? '' : 'module-button-light' ?>" href="index.php?unread=1" <?= $unreadOnly ? 'aria-current="page"' : '' ?>>Non lues</a>
    </nav>
    <div class="module-actions">
      <a class="module-button module-button-small module-button-light" href="preferences.php">Préférences</a>
      <?php if ($unreadCount > 0): ?>
        <form method="post" class="module-inline"><?= module_form_tokens() ?><input type="hidden" name="action" value="read_all">
          <button class="module-button module-button-small" type="submit">Tout marquer comme lu</button></form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($result['items'] === []): ?>
    <p class="module-empty"><?= $unreadOnly ? 'Aucune notification non lue.' : 'Vous n’avez encore reçu aucune notification.' ?></p>
  <?php else: ?>
    <ul class="module-list">
      <?php foreach ($result['items'] as $item): $unread = $item['read_at'] === null; ?>
        <li class="<?= $unread ? 'module-unread' : '' ?>">
          <strong><?= module_h($item['title']) ?></strong><?php if ($unread): ?> <span class="module-sr-only">(non lue)</span><?php endif; ?>
          <?php if ($item['body'] !== null && $item['body'] !== ''): ?><p style="margin:.25rem 0"><?= module_h($item['body']) ?></p><?php endif; ?>
          <div class="module-actions">
            <span class="module-meta"><?= module_h(module_format_datetime($item['created_at'])) ?></span>
            <?php if ($item['link_url']): ?>
              <form method="post" class="module-inline"><?= module_form_tokens() ?><input type="hidden" name="action" value="open"><input type="hidden" name="notification_id" value="<?= (int)$item['id'] ?>">
                <button class="module-button module-button-small module-button-light" type="submit">Ouvrir</button></form>
            <?php endif; ?>
            <?php if ($unread): ?>
              <form method="post" class="module-inline"><?= module_form_tokens() ?><input type="hidden" name="action" value="read"><input type="hidden" name="notification_id" value="<?= (int)$item['id'] ?>">
                <button class="module-button module-button-small module-button-light" type="submit">Marquer comme lue</button></form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php module_pagination($page, $result['total'], 20, $unreadOnly ? ['unread' => '1'] : []); ?>
  <?php endif; ?>
</section>
<?php
module_page_end();
