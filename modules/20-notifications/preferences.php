<?php
declare(strict_types=1);

/**
 * Module 20 — Préférences de notification de l'utilisateur connecté.
 * Une case par événement et par canal. Les SMS et WhatsApp ne partent que
 * vers un numéro vérifié ; WhatsApp demande en plus un consentement explicite.
 */

require_once __DIR__ . '/../_core/bootstrap.php';

$user = module_require_user();
$db = auth_db();
$userId = (int)$user['id'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        module_transaction($db, static fn(PDO $db) => notifications_save_preferences($db, $userId, $_POST['prefs'] ?? []));
        module_flash('notice', 'Vos préférences sont enregistrées.');
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('preferences.php');
}

$preferences = notifications_preferences($db, $userId);
$contact = $db->prepare('SELECT phone, phone_verified_at FROM users WHERE id = ?');
$contact->execute([$userId]);
$contact = $contact->fetch(PDO::FETCH_ASSOC) ?: ['phone' => null, 'phone_verified_at' => null];
$isPro = auth_user_has_role('business_owner') || module_manageable_businesses($db, $userId) !== [];

module_page_start('Préférences de notification', ['area' => 'client', 'subtitle' => 'Choisissez comment SYNKRA vous prévient.']);
?>
<?php if ($contact['phone_verified_at'] === null): ?>
  <div class="module-flash module-flash-notice" role="status">Les SMS et messages WhatsApp ne seront envoyés qu’après la vérification de votre numéro de téléphone dans <a href="<?= module_h(module_url('account.php?theme=platform')) ?>">votre compte</a>.</div>
<?php endif; ?>
<form method="post" class="module-card">
  <?= module_form_tokens() ?>
  <div class="module-table-wrap">
    <table class="module-table">
      <caption class="module-sr-only">Canaux activés pour chaque type de notification</caption>
      <thead><tr><th scope="col">Événement</th><?php foreach (NOTIFICATION_CHANNELS as $channel): ?><th scope="col" class="num"><?= module_h(notifications_channel_label($channel)) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach (notifications_events() as $event => $definition): if ($definition['audience'] === 'pro' && !$isPro) continue; ?>
        <tr>
          <th scope="row"><?= module_h($definition['label']) ?><?php if ($definition['audience'] === 'pro'): ?> <span class="module-status">Pro</span><?php endif; ?></th>
          <?php foreach (NOTIFICATION_CHANNELS as $channel): ?>
            <td class="num">
              <?php if (in_array($channel, $definition['channels'], true)): $id = 'pref-' . $event . '-' . $channel; ?>
                <label class="module-sr-only" for="<?= module_h($id) ?>"><?= module_h($definition['label'] . ' — ' . notifications_channel_label($channel)) ?></label>
                <input id="<?= module_h($id) ?>" type="checkbox" name="prefs[<?= module_h($event) ?>][<?= module_h($channel) ?>]" value="1" <?= $preferences[$event][$channel] ? 'checked' : '' ?>>
              <?php else: ?><span aria-hidden="true">—</span><?php endif; ?>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="module-hint">En cochant WhatsApp, vous acceptez de recevoir ces messages sur WhatsApp. Vous pouvez décocher à tout moment.</p>
  <div class="module-actions"><button class="module-button" type="submit">Enregistrer</button></div>
</form>
<?php
module_page_end();
