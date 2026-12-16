<?php
declare(strict_types=1);

/**
 * Module 42 — Rendez-vous (professionnel) : agenda du jour et demandes à confirmer.
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/appointments.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'staff']);
$tz = $business ? module_business_time_zone($db, $business['id']) : 'Africa/Casablanca';
$today = (new DateTimeImmutable('today', new DateTimeZone($tz)));
$day = (string)(module_input($_GET, 'day') ?? $today->format('Y-m-d'));
if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $day) !== 1 || !DateTimeImmutable::createFromFormat('!Y-m-d', $day)) $day = $today->format('Y-m-d');

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $backDay = (string)(module_input($_POST, 'day') ?? $day);
    try {
        module_require_post_csrf();
        $action = module_choice($_POST, 'action', ['confirm', 'refuse', 'complete', 'no_show'], '');
        $id = module_post_id('appointment_id') ?? throw new ModuleException('Rendez-vous introuvable.', 404);
        module_flash('notice', appt_update($db, $business['id'], $id, $action, $_POST));
        module_audit($db, (int)$user['id'], $business['id'], 'appointment.' . $action, 'appointment', $id);
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('agenda.php?' . http_build_query(['business' => $business['public_id'], 'day' => preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $backDay) ? $backDay : $day]));
}

$vocab = appt_vocab($business ? module_business_type_key($db, $business['id']) : '');
module_page_start('Agenda', ['business' => $business, 'businesses' => $businesses, 'icon' => 'calendar',
    'subtitle' => 'Les rendez-vous de la journée, et les demandes qui attendent votre réponse.']);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre entreprise dans le menu.') ?></section>
<?php else:
    $pending = appt_pending($db, $business['id']);
    $list = appt_day($db, $business['id'], $tz, $day);
    $settings = appt_settings($db, $business['id']);
    $revenue = array_sum(array_map(static fn($a) => in_array($a['status'], ['confirmed', 'completed'], true) ? module_cents($a['price']) : 0, $list));
    $base = ['business' => $business['public_id']];
    $row = static function (array $a, string $mode) use ($business, $tz, $day): string {
        [$label, $tone] = APPT_STATUS[$a['status']];
        $started = $a['starts_at'] <= gmdate('Y-m-d H:i:s');
        ob_start(); ?>
        <div class="module-ticket">
          <div class="module-spread"><strong><?= module_h($a['service_name']) ?></strong><?= module_status($label, $tone) ?></div>
          <p class="module-meta"><?= module_icon('clock') ?> <?= module_h($mode === 'pending' ? module_format_datetime($a['starts_at'], $tz) : module_format_datetime($a['starts_at'], $tz) . ' → ' . substr(module_format_datetime($a['ends_at'], $tz), -5)) ?> · <?= module_h(module_format_money((string)$a['price'], (string)$a['currency'])) ?></p>
          <p class="module-meta"><?= module_icon('user') ?> <?= module_h($a['first_name'] . ' ' . $a['last_name']) ?> · <?= module_h($a['contact_phone']) ?> · <?= (int)$a['people'] ?> pers.</p>
          <?php if ($a['pickup_address']): ?><p class="module-meta"><?= module_icon('location') ?> <?= module_h($a['pickup_address']) ?> → <?= module_h((string)$a['destination']) ?></p><?php endif; ?>
          <?php if ($a['notes']): ?><p class="module-note"><?= module_icon('message') ?><?= module_h($a['notes']) ?></p><?php endif; ?>
          <?php if ($a['status'] === 'pending' && $mode === 'pending'): ?>
            <form method="post" class="module-form module-form-spaced"><?= module_form_tokens($business) ?><input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="day" value="<?= module_h($day) ?>">
              <label class="module-sr-only" for="note-<?= (int)$a['id'] ?>">Message au client</label>
              <input id="note-<?= (int)$a['id'] ?>" name="business_note" maxlength="500" placeholder="Message au client (facultatif)">
              <div class="module-actions">
                <button class="module-button module-button-small" name="action" value="confirm" type="submit"><?= module_icon('check') ?>Confirmer</button>
                <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit"><?= module_icon('close') ?>Refuser</button>
              </div>
            </form>
          <?php elseif ($a['status'] === 'pending'): ?>
            <p class="module-hint">À confirmer dans « Demandes à confirmer » ci-dessus.</p>
          <?php elseif ($a['status'] === 'confirmed' && $started): ?>
            <form method="post" class="module-actions"><?= module_form_tokens($business) ?><input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="day" value="<?= module_h($day) ?>">
              <button class="module-button module-button-small" name="action" value="complete" type="submit"><?= module_icon('check') ?>Terminé</button>
              <button class="module-button module-button-small module-button-ghost" name="action" value="no_show" type="submit">Absent</button></form>
          <?php endif; ?>
        </div>
        <?php return (string)ob_get_clean();
    }; ?>
  <div class="module-grid">
    <?= module_kpi('À confirmer', (string)count($pending), 'bell', '', (float)count($pending)) ?>
    <?= module_kpi('Rendez-vous ce jour', (string)count($list), 'calendar', '', (float)count($list), 1) ?>
    <?= module_kpi('Chiffre du jour', module_format_money(module_from_cents($revenue), 'MAD'), 'tag', '', null, 2) ?>
    <?= module_kpi('En parallèle', (int)$settings['capacity'] . ' ' . $vocab['unit'], $vocab['icon'], '', null, 3) ?>
  </div>

  <?php if ($pending !== []): ?>
    <section class="module-card">
      <div class="module-card-head"><h2><?= module_icon('bell') ?>Demandes à confirmer</h2><span class="module-meta"><?= count($pending) ?></span></div>
      <div><?php foreach ($pending as $a) echo $row($a, 'pending'); ?></div>
    </section>
  <?php endif; ?>

  <section class="module-card">
    <nav class="module-day-tabs" aria-label="Choisir le jour">
      <?php for ($i = -1; $i < 13; $i++): $d = $today->modify(($i >= 0 ? '+' : '') . $i . ' day'); $key = $d->format('Y-m-d'); ?>
        <a href="?<?= module_h(http_build_query($base + ['day' => $key])) ?>" <?= $key === $day ? 'aria-current="date"' : '' ?>><span><?= APPT_DAYS[(int)$d->format('w')] ?></span><strong><?= $d->format('j') ?></strong></a>
      <?php endfor; ?>
    </nav>
    <h2><?= module_icon('calendar') ?><?= module_h(module_format_datetime($day . ' 12:00:00', 'UTC', false)) ?></h2>
    <?php if ($list === []): ?>
      <?= module_empty_state('calendar', 'Journée libre', in_array((int)(new DateTimeImmutable($day))->format('w'), appt_closed_days($settings), true) ? 'Vous êtes fermé ce jour-là.' : 'Aucun rendez-vous pour le moment.') ?>
    <?php else: ?>
      <ol class="module-timeline module-agenda">
        <?php foreach ($list as $a): ?>
          <li><time datetime="<?= module_h(str_replace(' ', 'T', $a['starts_at'])) ?>Z"><?= module_h(substr(module_format_datetime($a['starts_at'], $tz), -5)) ?></time><?= $row($a, 'day') ?></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
