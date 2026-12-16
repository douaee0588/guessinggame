<?php
declare(strict_types=1);

/**
 * Module 41 — Expériences (client) : mes cours et excursions.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/experiences.php';

$user = module_require_user('modules/41-experiences/mine.php');
$db = auth_db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $bookingId = module_input($_POST, 'booking') ?? '';
        if (!module_is_uuid($bookingId)) throw new ModuleException('Réservation introuvable.', 404);
        exp_client_cancel($db, (int)$user['id'], $bookingId);
        module_audit($db, (int)$user['id'], null, 'experience.booking_cancelled', 'experience_booking', null, ['booking' => $bookingId]);
        module_flash('notice', 'Réservation annulée : votre place est libérée.');
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('mine.php');
}

$bookings = exp_client_bookings($db, (int)$user['id']);
$now = gmdate('Y-m-d H:i:s');
$limit = gmdate('Y-m-d H:i:s', time() + EXP_CANCEL_HOURS * 3600);

module_page_start('Mes activités', ['area' => 'client', 'icon' => 'compass', 'subtitle' => count($bookings) . ' réservation(s)',
    'actions' => '<a class="module-button" href="browse.php">' . module_icon('compass') . 'Découvrir</a>']);
?>
<?php if ($bookings === []): ?>
  <section class="module-card"><?= module_empty_state('compass', 'Aucune activité réservée', 'Un cours de tajine ou une nuit au désert ?', ['Cours et excursions', 'browse.php']) ?></section>
<?php else: ?>
  <section class="module-card">
    <ul class="module-list">
      <?php foreach ($bookings as $i => $r):
          $cancelled = $r['status'] === 'cancelled';
          [$label, $tone] = $cancelled ? [$r['cancelled_by'] === 'business' ? 'Séance annulée' : 'Annulée', 'off'] : ($r['starts_at'] > $now ? ['Confirmée', 'ok'] : ['Terminée', 'info']);
          $canCancel = !$cancelled && $r['starts_at'] >= $limit; ?>
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon(EXP_KINDS[$r['kind']][1]) ?></span>
          <div>
            <div class="module-spread"><strong><?= module_h($r['title']) ?></strong><?= module_status($label, $tone) ?></div>
            <p class="module-meta"><?= module_h($r['display_name']) ?> · <?= module_icon('calendar') ?> <?= module_h(module_format_datetime($r['starts_at'], (string)$r['time_zone'])) ?> · <?= module_h(exp_duration((int)$r['duration_minutes'])) ?></p>
            <?php if ($r['meeting_point'] && !$cancelled): ?><p class="module-meta"><?= module_icon('location') ?> Rendez-vous : <?= module_h($r['meeting_point']) ?></p><?php endif; ?>
            <p><strong><?= module_h(module_format_money((string)$r['total_price'], (string)$r['currency'])) ?></strong> <span class="module-meta">· <?= (int)$r['participants'] ?> pers.</span></p>
            <?php if ($canCancel): ?>
              <form method="post" class="module-actions" data-confirm="Annuler cette réservation ?"><?= module_form_tokens() ?><input type="hidden" name="booking" value="<?= module_h($r['public_id']) ?>">
                <button class="module-button module-button-small module-button-light" type="submit"><?= module_icon('close') ?>Annuler</button></form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif;
module_page_end();
