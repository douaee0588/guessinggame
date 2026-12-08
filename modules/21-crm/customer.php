<?php
declare(strict_types=1);

/**
 * Module 21 — Fiche client (espace pro) : statistiques, historique,
 * notes privées (ajout, épingler, supprimer) et étiquettes.
 *
 * URL : customer.php?business=<uuid>&customer=<uuid du client>
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/crm.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'receptionist']);
if (!$business) auth_redirect('customers.php');

$customerPublicId = module_input($_GET, 'customer') ?? module_input($_POST, 'customer') ?? '';
try {
    $customer = crm_find_customer($db, $business['id'], $customerPublicId);
} catch (ModuleException $e) {
    synkra_render_status_page(404, 'Client introuvable', 'Ce client n’est pas lié à cette entreprise.',
        [['label' => 'Retour aux clients', 'href' => 'customers.php?business=' . rawurlencode($business['public_id'])]]);
}
$selfUrl = 'customer.php?' . http_build_query(['business' => $business['public_id'], 'customer' => $customer['public_id']]);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $action = module_choice($_POST, 'action', ['add_note', 'pin', 'unpin', 'delete', 'add_tag', 'remove_tag'], '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        switch ($action) {
            case 'add_note':
                crm_add_note($db, $business['id'], (int)$customer['id'], (int)$user['id'], module_input($_POST, 'body') ?? '', ($_POST['pinned'] ?? '') === '1');
                module_flash('notice', 'Note ajoutée.');
                break;
            case 'pin': case 'unpin': case 'delete':
                if ($id === false) throw new ModuleException('Note introuvable.', 404);
                crm_update_note($db, $business['id'], (int)$customer['id'], $id, $action);
                module_flash('notice', $action === 'delete' ? 'Note supprimée.' : 'Note mise à jour.');
                break;
            case 'add_tag': case 'remove_tag':
                if ($id === false) throw new ModuleException('Étiquette introuvable.', 404);
                crm_set_tag($db, $business['id'], (int)$customer['id'], $id, $action === 'add_tag');
                break;
            default:
                throw new ModuleException('Action inconnue.');
        }
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post($selfUrl);
}

$profile = crm_customer_profile($db, $business['id'], $customer);
$stats = $profile['stats'];
$currency = (string)($stats['currency'] ?? 'MAD');
$assigned = array_column($profile['tags'], 'id');
$statusLabels = ['pending' => 'En attente', 'confirmed' => 'Confirmée', 'cancelled' => 'Annulée', 'refused' => 'Refusée'];

$customerName = $customer['first_name'] . ' ' . $customer['last_name'];
module_page_start($customerName, ['business' => $business, 'icon' => 'user',
    'back' => ['Tous les clients', 'customers.php?business=' . rawurlencode($business['public_id'])],
    'subtitle' => $customer['email'] . ($customer['phone'] ? ' · ' . $customer['phone'] : ''),
    'actions' => module_avatar($customerName)]);
?>
<div class="module-grid">
  <?= module_kpi('Réservations confirmées', (string)(int)$stats['confirmed'], 'calendar', module_h((int)$stats['cancelled'] . ' annulation(s)'), (float)$stats['confirmed'], 0) ?>
  <?= module_kpi('Total dépensé', module_format_money((string)$stats['total_spent'], $currency), 'tag', '', (float)$stats['total_spent'], 1) ?>
  <?= module_kpi('Première visite', module_format_datetime($stats['first_visit'], 'Africa/Casablanca', false), 'sparkle',
      $stats['next_visit'] ? module_h('Prochaine : ' . module_format_datetime($stats['next_visit'])) : '', null, 2) ?>
  <?= module_kpi('Dernière visite', module_format_datetime($stats['last_visit'], 'Africa/Casablanca', false), 'clock',
      $profile['membership'] ? module_h('Inscrit(e) le ' . module_format_datetime($profile['membership']['registered_at'], 'Africa/Casablanca', false)) : '', null, 3) ?>
</div>

<div class="module-two">
  <section class="module-card">
    <h2><?= module_icon('message') ?>Notes privées</h2>
    <form method="post" class="module-form"><?= module_form_tokens($business) ?>
      <input type="hidden" name="customer" value="<?= module_h($customer['public_id']) ?>"><input type="hidden" name="action" value="add_note">
      <label for="note-body" class="module-sr-only">Nouvelle note</label>
      <textarea id="note-body" name="body" maxlength="<?= CRM_NOTE_MAX ?>" required placeholder="Préférences, demandes particulières… (visible seulement par votre équipe)"></textarea>
      <div class="module-spread"><label class="module-check"><input type="checkbox" name="pinned" value="1"> Épingler en haut</label>
        <button class="module-button module-button-small" type="submit"><?= module_icon('plus') ?>Ajouter la note</button></div>
    </form>
    <?php if ($profile['notes'] !== []): ?>
      <ul class="module-list module-form-spaced">
        <?php foreach ($profile['notes'] as $note): $pinned = (int)$note['is_pinned'] === 1; ?>
          <li class="module-note<?= $pinned ? ' is-pinned' : '' ?>">
            <?php if ($pinned): ?><?= module_status('Épinglée', 'info') ?><?php endif; ?>
            <p><?= nl2br(module_h($note['body'])) ?></p>
            <div class="module-spread"><span class="module-meta"><?= module_h($note['author_first_name']) ?> · <?= module_h(module_format_datetime($note['created_at'])) ?></span>
              <span class="module-actions">
              <?php foreach ([$pinned ? 'unpin' : 'pin' => $pinned ? 'Désépingler' : 'Épingler', 'delete' => 'Supprimer'] as $action => $label): ?>
                <form method="post" class="module-inline"><?= module_form_tokens($business) ?>
                  <input type="hidden" name="customer" value="<?= module_h($customer['public_id']) ?>"><input type="hidden" name="id" value="<?= (int)$note['id'] ?>"><input type="hidden" name="action" value="<?= $action ?>">
                  <button class="module-button module-button-small <?= $action === 'delete' ? 'module-button-danger' : 'module-button-ghost' ?>" type="submit"><?= module_icon($action === 'delete' ? 'trash' : 'pin') ?><?= $label ?></button></form>
              <?php endforeach; ?></span></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="module-card">
    <h2><?= module_icon('tag') ?>Étiquettes</h2>
    <p class="module-meta">Cliquez pour ajouter ou retirer.</p>
    <div class="module-actions">
      <?php $allTags = crm_tags($db, $business['id']); foreach ($allTags as $tag): $on = in_array($tag['id'], $assigned, true); ?>
        <form method="post" class="module-inline"><?= module_form_tokens($business) ?>
          <input type="hidden" name="customer" value="<?= module_h($customer['public_id']) ?>"><input type="hidden" name="id" value="<?= $tag['id'] ?>">
          <input type="hidden" name="action" value="<?= $on ? 'remove_tag' : 'add_tag' ?>">
          <button type="submit" class="module-tag" style="--tag-color: <?= module_h($tag['color']) ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>"><?= module_h($tag['name']) ?></button>
        </form>
      <?php endforeach; ?>
    </div>
    <?php if ($allTags === []): ?><p class="module-meta">Aucune étiquette pour l’instant.</p><?php endif; ?>
    <p><a class="module-meta" href="customers.php?business=<?= module_h(rawurlencode($business['public_id'])) ?>#tag-name">Gérer les étiquettes →</a></p>
  </section>
</div>

<section class="module-card">
  <h2><?= module_icon('calendar') ?>Historique des réservations</h2>
  <?php if ($profile['reservations'] === []): ?>
    <?= module_empty_state('calendar', 'Aucune réservation pour l’instant') ?>
  <?php else: ?>
    <ol class="module-timeline">
      <?php foreach ($profile['reservations'] as $reservation):
          $tone = ['confirmed' => 'ok', 'pending' => 'warn', 'cancelled' => 'off', 'refused' => 'off'][$reservation['status']] ?? 'info'; ?>
        <li class="module-timeline-<?= $tone ?>">
          <div class="module-spread">
            <span><strong><?= module_h($reservation['resource_name']) ?></strong><br><span class="module-meta"><?= module_h(module_format_datetime($reservation['starts_at'])) ?></span></span>
            <span class="module-actions"><?= module_status($statusLabels[$reservation['status']] ?? $reservation['status'], $tone) ?>
              <strong class="module-amount"><?= module_h(module_format_money((string)$reservation['total_price'], (string)$reservation['currency'])) ?></strong></span>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>
<?php
module_page_end();
