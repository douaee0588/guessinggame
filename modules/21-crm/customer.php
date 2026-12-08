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

module_page_start($customer['first_name'] . ' ' . $customer['last_name'], ['business' => $business,
    'subtitle' => $customer['email'] . ($customer['phone'] ? ' · ' . $customer['phone'] : '')]);
?>
<p><a href="customers.php?business=<?= module_h(rawurlencode($business['public_id'])) ?>">← Tous les clients</a></p>

<div class="module-grid" style="margin-bottom:1.25rem">
  <div class="module-kpi"><span>Réservations confirmées</span><strong><?= (int)$stats['confirmed'] ?></strong><small><?= (int)$stats['cancelled'] ?> annulation(s)</small></div>
  <div class="module-kpi"><span>Total dépensé</span><strong><?= module_h(module_format_money((string)$stats['total_spent'], $currency)) ?></strong></div>
  <div class="module-kpi"><span>Première visite</span><strong style="font-size:1.1rem"><?= module_h(module_format_datetime($stats['first_visit'], 'Africa/Casablanca', false)) ?></strong>
    <?php if ($stats['next_visit']): ?><small>Prochaine : <?= module_h(module_format_datetime($stats['next_visit'])) ?></small><?php endif; ?></div>
  <div class="module-kpi"><span>Dernière visite</span><strong style="font-size:1.1rem"><?= module_h(module_format_datetime($stats['last_visit'], 'Africa/Casablanca', false)) ?></strong>
    <?php if ($profile['membership']): ?><small>Inscrit(e) le <?= module_h(module_format_datetime($profile['membership']['registered_at'], 'Africa/Casablanca', false)) ?></small><?php endif; ?></div>
</div>

<section class="module-card">
  <h2>Étiquettes</h2>
  <div class="module-actions">
    <?php foreach (crm_tags($db, $business['id']) as $tag): $on = in_array($tag['id'], $assigned, true); ?>
      <form method="post" class="module-inline"><?= module_form_tokens($business) ?>
        <input type="hidden" name="customer" value="<?= module_h($customer['public_id']) ?>"><input type="hidden" name="id" value="<?= $tag['id'] ?>">
        <input type="hidden" name="action" value="<?= $on ? 'remove_tag' : 'add_tag' ?>">
        <button type="submit" class="module-tag" style="--tag-color: <?= module_h($tag['color']) ?>; cursor:pointer; border-top:0;border-right:0;border-bottom:0; <?= $on ? '' : 'opacity:.45' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>"><?= $on ? '✓ ' : '+ ' ?><?= module_h($tag['name']) ?></button>
      </form>
    <?php endforeach; ?>
    <a class="module-meta" href="customers.php?business=<?= module_h(rawurlencode($business['public_id'])) ?>#tag-name">Gérer les étiquettes</a>
  </div>
</section>

<section class="module-card">
  <h2>Notes privées</h2>
  <form method="post" class="module-form"><?= module_form_tokens($business) ?>
    <input type="hidden" name="customer" value="<?= module_h($customer['public_id']) ?>"><input type="hidden" name="action" value="add_note">
    <label for="note-body" class="module-sr-only">Nouvelle note</label>
    <textarea id="note-body" name="body" maxlength="<?= CRM_NOTE_MAX ?>" required placeholder="Préférences, demandes particulières… (visible seulement par votre équipe)"></textarea>
    <div class="module-actions"><label><input type="checkbox" name="pinned" value="1"> Épingler en haut</label><button class="module-button module-button-small" type="submit">Ajouter la note</button></div>
  </form>
  <?php if ($profile['notes'] !== []): ?>
    <ul class="module-list" style="margin-top:1rem">
      <?php foreach ($profile['notes'] as $note): ?>
        <li <?= (int)$note['is_pinned'] === 1 ? 'class="module-unread"' : '' ?>>
          <?php if ((int)$note['is_pinned'] === 1): ?><span class="module-status">📌 Épinglée</span><?php endif; ?>
          <p style="margin:.25rem 0"><?= nl2br(module_h($note['body'])) ?></p>
          <div class="module-actions"><span class="module-meta"><?= module_h($note['author_first_name']) ?> · <?= module_h(module_format_datetime($note['created_at'])) ?></span>
            <?php foreach ([(int)$note['is_pinned'] === 1 ? 'unpin' : 'pin' => (int)$note['is_pinned'] === 1 ? 'Désépingler' : 'Épingler', 'delete' => 'Supprimer'] as $action => $label): ?>
              <form method="post" class="module-inline"><?= module_form_tokens($business) ?>
                <input type="hidden" name="customer" value="<?= module_h($customer['public_id']) ?>"><input type="hidden" name="id" value="<?= (int)$note['id'] ?>"><input type="hidden" name="action" value="<?= $action ?>">
                <button class="module-button module-button-small <?= $action === 'delete' ? 'module-button-danger' : 'module-button-light' ?>" type="submit"><?= $label ?></button></form>
            <?php endforeach; ?></div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<section class="module-card">
  <h2>Historique des réservations</h2>
  <?php if ($profile['reservations'] === []): ?>
    <p class="module-empty">Aucune réservation pour l’instant.</p>
  <?php else: ?>
    <div class="module-table-wrap"><table class="module-table">
      <thead><tr><th>Date</th><th>Espace</th><th>Statut</th><th class="num">Montant</th></tr></thead>
      <tbody><?php foreach ($profile['reservations'] as $reservation): ?>
        <tr><td><?= module_h(module_format_datetime($reservation['starts_at'])) ?></td><td><?= module_h($reservation['resource_name']) ?></td>
          <td><span class="module-status module-status-<?= $reservation['status'] === 'confirmed' ? 'active' : 'inactive' ?>"><?= module_h($statusLabels[$reservation['status']] ?? $reservation['status']) ?></span></td>
          <td class="num"><?= module_h(module_format_money((string)$reservation['total_price'], (string)$reservation['currency'])) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</section>
<?php
module_page_end();
