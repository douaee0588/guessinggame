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

$readAll = $unreadCount > 0 ? '<form method="post" class="module-inline">' . module_form_tokens() . '<input type="hidden" name="action" value="read_all">'
    . '<button class="module-button" type="submit">' . module_icon('check') . 'Tout marquer comme lu</button></form>' : '';
module_page_start('Notifications', ['area' => 'auto', 'icon' => 'bell', 'eyebrow' => 'Boîte de réception',
    'subtitle' => $unreadCount > 0 ? "{$unreadCount} non lue(s)" : 'Tout est lu.', 'actions' => $readAll]);
?>
<section class="module-card">
  <div class="module-card-head">
    <?= module_segmented(['all' => 'Toutes', 'unread' => 'Non lues'], $unreadOnly ? 'unread' : 'all',
        static fn(string $key): string => $key === 'unread' ? 'index.php?unread=1' : 'index.php', 'Filtre') ?>
    <a class="module-button module-button-small module-button-ghost" href="preferences.php"><?= module_icon('sliders') ?>Préférences</a>
  </div>

  <?php if ($result['items'] === []): ?>
    <?= $unreadOnly ? module_empty_state('check', 'Tout est lu', 'Aucune notification non lue.') : module_empty_state('inbox', 'Rien pour l’instant', 'Vos notifications apparaîtront ici.') ?>
  <?php else: ?>
    <ul class="module-list">
      <?php foreach ($result['items'] as $item): $unread = $item['read_at'] === null; ?>
        <li class="module-list-item<?= $unread ? ' module-unread' : '' ?>">
          <span class="module-kpi-icon module-tone-<?= (int)$item['id'] % 4 ?>" aria-hidden="true"><?= module_icon('bell') ?></span>
          <div>
            <div class="module-spread"><strong><?= module_h($item['title']) ?></strong><span class="module-meta"><?= module_h(module_format_datetime($item['created_at'])) ?></span></div>
            <?php if ($unread): ?><span class="module-sr-only">(non lue)</span><?php endif; ?>
            <?php if ($item['body'] !== null && $item['body'] !== ''): ?><p><?= module_h($item['body']) ?></p><?php endif; ?>
            <div class="module-actions">
              <?php if ($item['link_url']): ?>
                <form method="post" class="module-inline"><?= module_form_tokens() ?><input type="hidden" name="action" value="open"><input type="hidden" name="notification_id" value="<?= (int)$item['id'] ?>">
                  <button class="module-button module-button-small module-button-light" type="submit">Ouvrir<?= module_icon('arrow-right') ?></button></form>
              <?php endif; ?>
              <?php if ($unread): ?>
                <form method="post" class="module-inline"><?= module_form_tokens() ?><input type="hidden" name="action" value="read"><input type="hidden" name="notification_id" value="<?= (int)$item['id'] ?>">
                  <button class="module-button module-button-small module-button-ghost" type="submit"><?= module_icon('check') ?>Marquer comme lue</button></form>
              <?php endif; ?>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php module_pagination($page, $result['total'], 20, $unreadOnly ? ['unread' => '1'] : []); ?>
  <?php endif; ?>
</section>
<?php
module_page_end();
