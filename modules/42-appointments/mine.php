<?php
declare(strict_types=1);

/**
 * Module 42 — Rendez-vous (client) : mes rendez-vous.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/appointments.php';

$user = module_require_user('modules/42-appointments/mine.php');
$db = auth_db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $id = module_input($_POST, 'appointment') ?? '';
        if (!module_is_uuid($id)) throw new ModuleException('Rendez-vous introuvable.', 404);
        appt_client_cancel($db, (int)$user['id'], $id);
        module_audit($db, (int)$user['id'], null, 'appointment.cancelled', 'appointment', null, ['appointment' => $id]);
        module_flash('notice', 'Rendez-vous annulé.');
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('mine.php');
}

$list = appt_client_list($db, (int)$user['id']);
$limit = gmdate('Y-m-d H:i:s', time() + APPT_CANCEL_HOURS * 3600);

module_page_start('Mes rendez-vous', ['area' => 'client', 'icon' => 'clock', 'subtitle' => count($list) . ' rendez-vous',
    'actions' => '<a class="module-button" href="browse.php">' . module_icon('plus') . 'Prendre rendez-vous</a>']);
?>
<?php if ($list === []): ?>
  <section class="module-card"><?= module_empty_state('clock', 'Aucun rendez-vous', 'Un hammam, une séance photo ou un transfert aéroport ?', ['Prendre rendez-vous', 'browse.php']) ?></section>
<?php else: ?>
  <section class="module-card">
    <ul class="module-list">
      <?php foreach ($list as $i => $a): [$label, $tone] = APPT_STATUS[$a['status']]; $vocab = appt_vocab((string)$a['type_key']);
          $canCancel = in_array($a['status'], ['pending', 'confirmed'], true) && $a['starts_at'] >= $limit; ?>
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon($vocab['icon']) ?></span>
          <div>
            <div class="module-spread"><strong><?= module_h($a['service_name']) ?></strong><?= module_status($label, $tone) ?></div>
            <p class="module-meta"><?= module_h($a['display_name']) ?> · <?= module_icon('calendar') ?> <?= module_h(module_format_datetime($a['starts_at'], (string)$a['time_zone'])) ?></p>
            <?php if ($a['pickup_address']): ?><p class="module-meta"><?= module_icon('location') ?> <?= module_h($a['pickup_address']) ?> → <?= module_h((string)$a['destination']) ?></p><?php endif; ?>
            <p><strong><?= module_h(module_format_money((string)$a['price'], (string)$a['currency'])) ?></strong> <span class="module-meta">· <?= (int)$a['people'] ?> pers.</span></p>
            <?php if ($a['business_note']): ?><p class="module-note"><?= module_icon('message') ?><?= module_h($a['business_note']) ?></p><?php endif; ?>
            <?php if ($canCancel): ?>
              <form method="post" class="module-actions" data-confirm="Annuler ce rendez-vous ?"><?= module_form_tokens() ?><input type="hidden" name="appointment" value="<?= module_h($a['public_id']) ?>">
                <button class="module-button module-button-small module-button-light" type="submit"><?= module_icon('close') ?>Annuler</button></form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif;
module_page_end();
