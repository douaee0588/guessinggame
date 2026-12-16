<?php
declare(strict_types=1);

/**
 * Module 41 — Expériences (professionnel) : séances et participants.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/experiences.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);
$show = module_choice($_GET, 'show', ['upcoming', 'past'], 'upcoming');

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $id = module_post_id('session_id') ?? throw new ModuleException('Séance introuvable.', 404);
        $count = exp_cancel_session($db, $business['id'], $id);
        module_audit($db, (int)$user['id'], $business['id'], 'experience.session_cancelled', 'experience_session', $id, ['bookings' => $count]);
        module_flash('notice', 'Séance annulée. ' . $count . ' inscription(s) annulée(s), les participants sont prévenus.');
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('participants.php?business=' . rawurlencode($business['public_id']));
}

module_page_start('Séances et participants', ['business' => $business, 'businesses' => $businesses, 'icon' => 'users',
    'subtitle' => 'Qui vient, combien de personnes, et ce qu’il faut prévoir.']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre entreprise dans le menu.') ?></section>
<?php else:
    $tz = module_business_time_zone($db, $business['id']);
    $sessions = exp_pro_sessions($db, $business['id'], $show === 'past');
    $open = array_filter($sessions, static fn($s) => $s['status'] === 'open');
    $people = array_sum(array_map(static fn($s) => (int)$s['booked'], $open));
    $seats = array_sum(array_map(static fn($s) => (int)$s['capacity'], $open)); ?>
  <?php if ($show === 'upcoming'): ?>
    <div class="module-grid">
      <?= module_kpi('Séances à venir', (string)count($open), 'calendar', '', (float)count($open)) ?>
      <?= module_kpi('Participants inscrits', (string)$people, 'users', '', (float)$people, 1) ?>
      <?= module_kpi('Taux de remplissage', $seats > 0 ? round($people * 100 / $seats) . ' %' : '—', 'gauge', '', null, 2) ?>
    </div>
  <?php endif; ?>
  <section class="module-card">
    <div class="module-card-head">
      <?= module_segmented(['upcoming' => 'À venir', 'past' => 'Passées'], $show, static fn($k) => '?' . http_build_query(['business' => $business['public_id'], 'show' => $k]), 'Filtrer les séances') ?>
      <a class="module-button module-button-small module-button-light" href="manage.php?business=<?= module_h($business['public_id']) ?>"><?= module_icon('plus') ?>Ajouter une séance</a>
    </div>
    <?php if ($sessions === []): ?>
      <?= module_empty_state('calendar', 'Aucune séance', $show === 'upcoming' ? 'Ouvrez des séances depuis « Activités et séances ».' : 'Les séances passées apparaîtront ici.') ?>
    <?php else: ?>
      <ul class="module-list">
        <?php foreach ($sessions as $i => $s): $booked = (int)$s['booked']; $cap = (int)$s['capacity']; $cancelled = $s['status'] === 'cancelled'; ?>
          <li class="module-list-item">
            <span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon(EXP_KINDS[$s['kind']][1]) ?></span>
            <div>
              <div class="module-spread"><strong><?= module_h($s['title']) ?></strong>
                <?= $cancelled ? module_status('Annulée', 'off') : ($booked >= $cap ? module_status('Complète', 'ok') : module_status($booked . ' / ' . $cap . ' places', $booked > 0 ? 'info' : 'warn')) ?></div>
              <p class="module-meta"><?= module_icon('calendar') ?> <?= module_h(module_format_datetime($s['starts_at'], $tz)) ?> · <?= module_h(exp_duration((int)$s['duration_minutes'])) ?><?= $s['meeting_point'] ? ' · ' . module_h($s['meeting_point']) : '' ?></p>
              <?php if (!$cancelled): ?><span class="module-meter" aria-hidden="true"><span style="--value: <?= min(100, (int)round($booked * 100 / max(1, $cap))) ?>%"></span></span><?php endif; ?>
              <?php if ($s['bookings'] !== []): ?>
                <ul class="module-facts">
                  <?php foreach ($s['bookings'] as $b): ?>
                    <li><strong><?= module_h($b['first_name'] . ' ' . $b['last_name']) ?></strong> · <?= (int)$b['participants'] ?> pers. · <?= module_h($b['contact_phone']) ?><?php if ($b['notes']): ?><br><span class="module-meta"><?= module_icon('message') ?><?= module_h($b['notes']) ?></span><?php endif; ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
              <?php if (!$cancelled && $show === 'upcoming'): ?>
                <form method="post" class="module-actions" data-confirm="Annuler cette séance et prévenir les <?= count($s['bookings']) ?> inscrit(s) ?"><?= module_form_tokens($business) ?><input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
                  <button class="module-button module-button-small module-button-danger" type="submit"><?= module_icon('ban') ?>Annuler la séance</button></form>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
