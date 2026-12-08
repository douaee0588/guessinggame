<?php
declare(strict_types=1);

/**
 * Module 20 — Rappels automatiques avant les réservations (espace pro).
 * Le propriétaire ou un gérant choisit les canaux et les délais (ex. e-mail 24 h avant).
 * Les rappels sont créés par worker.php, à lancer régulièrement (cron / Planificateur Windows).
 */

require_once __DIR__ . '/../_core/bootstrap.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id']);

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $channel = module_choice($_POST, 'channel', ['email', 'sms', 'whatsapp'], '');
        $errors = [];
        $hours = module_int($_POST, 'hours_before', 'Délai', 1, 336, true, $errors);
        if ($errors !== []) throw new ModuleException(implode(' ', $errors));
        if (($_POST['action'] ?? '') === 'remove') {
            notifications_remove_reminder($db, $business['id'], $channel, (int)$hours);
            module_audit($db, (int)$user['id'], $business['id'], 'reminder.removed', 'business', $business['id'], ['channel' => $channel, 'hours_before' => $hours]);
            module_flash('notice', 'Rappel supprimé.');
        } else {
            module_transaction($db, static fn(PDO $db) => notifications_add_reminder($db, $business['id'], $channel, (int)$hours));
            module_audit($db, (int)$user['id'], $business['id'], 'reminder.added', 'business', $business['id'], ['channel' => $channel, 'hours_before' => $hours]);
            module_flash('notice', 'Rappel ajouté.');
        }
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('reminders.php?business=' . rawurlencode($business['public_id']));
}

module_page_start('Rappels automatiques', ['business' => $business, 'businesses' => $businesses,
    'subtitle' => 'Vos clients reçoivent un rappel avant leur réservation confirmée.']);

if (!$business): ?>
  <p class="module-card module-empty">Choisissez une entreprise.</p>
<?php else: $settings = notifications_reminder_settings($db, $business['id']); ?>
  <section class="module-card">
    <h2>Rappels actifs</h2>
    <?php if ($settings === []): ?>
      <p class="module-empty">Aucun rappel. Ajoutez-en un ci-dessous (24 h avant par e-mail est un bon début).</p>
    <?php else: ?>
      <ul class="module-list">
        <?php foreach ($settings as $setting): ?>
          <li class="module-actions" style="justify-content: space-between">
            <span><strong><?= module_h(notifications_channel_label($setting['channel'])) ?></strong> — <?= $setting['hours_before'] ?> heure(s) avant le début</span>
            <form method="post" class="module-inline"><?= module_form_tokens($business) ?>
              <input type="hidden" name="action" value="remove"><input type="hidden" name="channel" value="<?= module_h($setting['channel']) ?>"><input type="hidden" name="hours_before" value="<?= $setting['hours_before'] ?>">
              <button class="module-button module-button-small module-button-danger" type="submit">Supprimer</button></form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="module-card">
    <h2>Ajouter un rappel</h2>
    <form method="post" class="module-form"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="add">
      <div class="module-row">
        <div><label for="channel">Canal</label>
          <select id="channel" name="channel"><option value="email">E-mail</option><option value="sms">SMS</option><option value="whatsapp">WhatsApp</option></select></div>
        <div><label for="hours_before">Heures avant le début</label>
          <input id="hours_before" name="hours_before" type="number" min="1" max="336" value="24" required></div>
      </div>
      <p class="module-hint">Chaque client garde le choix : un rappel n’est envoyé que sur les canaux qu’il a acceptés.</p>
      <div class="module-actions"><button class="module-button" type="submit">Ajouter</button></div>
    </form>
  </section>
<?php endif;
module_page_end();
