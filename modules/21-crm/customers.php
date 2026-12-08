<?php
declare(strict_types=1);

/**
 * Module 21 — Fichier clients (espace pro) : recherche, filtre par étiquette,
 * tri, gestion des étiquettes et export CSV (?export=csv).
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/crm.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'receptionist']);

if ($business && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        module_require_post_csrf();
        $action = module_choice($_POST, 'action', ['create_tag', 'delete_tag'], '');
        if ($action === 'create_tag') {
            $id = crm_create_tag($db, $business['id'], $_POST);
            module_audit($db, (int)$user['id'], $business['id'], 'crm.tag_created', 'customer_tag', $id);
            module_flash('notice', 'Étiquette créée.');
        } elseif ($action === 'delete_tag') {
            $id = filter_var($_POST['tag_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) throw new ModuleException('Étiquette introuvable.', 404);
            crm_delete_tag($db, $business['id'], $id);
            module_audit($db, (int)$user['id'], $business['id'], 'crm.tag_deleted', 'customer_tag', $id);
            module_flash('notice', 'Étiquette supprimée (elle a été retirée de tous les clients).');
        }
    } catch (ModuleException $e) {
        module_flash('error', $e->getMessage());
    }
    module_redirect_after_post('customers.php?business=' . rawurlencode($business['public_id']));
}

if ($business && ($_GET['export'] ?? '') === 'csv') {
    module_audit($db, (int)$user['id'], $business['id'], 'crm.exported', 'business', $business['id']);
    crm_export_csv($db, $business);
}

$search = trim(module_input($_GET, 'q') ?? '');
$search = mb_substr($search, 0, 100);
$tagFilter = filter_var($_GET['tag'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$sort = module_choice($_GET, 'sort', ['last_visit', 'spent', 'visits', 'name'], 'last_visit');
$page = module_page_number($_GET);

$headerActions = $business ? '<a class="module-button module-button-light" href="?' . module_h(http_build_query(['business' => $business['public_id'], 'export' => 'csv'])) . '">' . module_icon('download') . 'Exporter (CSV)</a>' : '';
module_page_start('Clients', ['business' => $business, 'businesses' => $businesses, 'icon' => 'users',
    'subtitle' => $business ? 'Votre fichier clients, enrichi de notes et d’étiquettes.' : '', 'actions' => $headerActions]);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') ?></section>
<?php else:
    $tags = crm_tags($db, $business['id']);
    $result = crm_customers($db, $business['id'], $search, $tagFilter, $page, 25, $sort);
    $query = array_filter(['business' => $business['public_id'], 'q' => $search, 'tag' => $tagFilter, 'sort' => $sort], static fn($v) => $v !== null && $v !== '');
?>
  <section class="module-card">
    <form method="get" class="module-filters">
      <input type="hidden" name="business" value="<?= module_h($business['public_id']) ?>">
      <div class="module-grow"><label class="module-label" for="q">Rechercher</label>
        <div class="module-input-icon"><?= module_icon('search') ?><input id="q" type="search" name="q" value="<?= module_h($search) ?>" placeholder="Nom, e-mail ou téléphone"></div></div>
      <div><label class="module-label" for="tag">Étiquette</label><select id="tag" name="tag" data-autosubmit><option value="">Toutes</option>
        <?php foreach ($tags as $tag): ?><option value="<?= $tag['id'] ?>" <?= $tagFilter === $tag['id'] ? 'selected' : '' ?>><?= module_h($tag['name']) ?> (<?= $tag['customers'] ?>)</option><?php endforeach; ?></select></div>
      <div><label class="module-label" for="sort">Trier par</label><select id="sort" name="sort" data-autosubmit>
        <?php foreach (['last_visit' => 'Dernière visite', 'spent' => 'Total dépensé', 'visits' => 'Nombre de visites', 'name' => 'Nom'] as $key => $label): ?><option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('filter') ?>Filtrer</button></div>
    </form>

    <p class="module-meta"><?= $result['total'] ?> client(s)</p>
    <?php if ($result['items'] === []): ?>
      <?= $search !== '' || $tagFilter
          ? module_empty_state('search', 'Aucun résultat', 'Aucun client ne correspond à ces critères.', ['Effacer les filtres', '?business=' . rawurlencode($business['public_id'])])
          : module_empty_state('users', 'Pas encore de clients', 'Vos clients apparaîtront ici après leur inscription ou leur première réservation.') ?>
    <?php else: ?>
      <div class="module-table-wrap"><table class="module-table">
        <thead><tr><th>Client</th><th class="num">Confirmées</th><th class="num">Total dépensé</th><th>Dernière visite</th><th>Étiquettes</th></tr></thead>
        <tbody>
          <?php foreach ($result['items'] as $customer): $name = $customer['first_name'] . ' ' . $customer['last_name']; ?>
            <tr>
              <td><a class="module-person" href="customer.php?<?= module_h(http_build_query(['business' => $business['public_id'], 'customer' => $customer['public_id']])) ?>">
                <?= module_avatar($name) ?><span><strong><?= module_h($name) ?></strong>
                <small><?= module_h($customer['email']) ?><?php if ($customer['phone']): ?> · <?= module_h($customer['phone']) ?><?php endif; ?></small></span></a></td>
              <td class="num"><?= (int)$customer['confirmed_reservations'] ?></td>
              <td class="num"><?= module_h(number_format((float)$customer['total_spent'], 2, ',', ' ')) ?></td>
              <td><?= module_h(module_format_datetime($customer['last_visit'], 'Africa/Casablanca', false)) ?></td>
              <td><?php foreach ($customer['tags'] as $tag): ?><span class="module-tag" style="--tag-color: <?= module_h($tag['color']) ?>"><?= module_h($tag['name']) ?></span><?php endforeach; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php module_pagination($page, $result['total'], 25, $query); ?>
    <?php endif; ?>
  </section>

  <section class="module-card">
    <h2><?= module_icon('tag') ?>Étiquettes</h2>
    <?php if ($tags !== []): ?>
      <ul class="module-list">
        <?php foreach ($tags as $tag): ?>
          <li class="module-spread">
            <span><span class="module-tag" style="--tag-color: <?= module_h($tag['color']) ?>"><?= module_h($tag['name']) ?></span> <span class="module-meta"><?= $tag['customers'] ?> client(s)</span></span>
            <form method="post" class="module-inline"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="delete_tag"><input type="hidden" name="tag_id" value="<?= $tag['id'] ?>">
              <button class="module-button module-button-small module-button-danger" type="submit"><?= module_icon('trash') ?>Supprimer</button></form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <form method="post" class="module-form module-form-spaced"><?= module_form_tokens($business) ?><input type="hidden" name="action" value="create_tag">
      <div class="module-row">
        <div><label for="tag-name">Nouvelle étiquette</label><input id="tag-name" name="name" type="text" maxlength="60" required placeholder="VIP, Entreprise, Étudiant…"></div>
        <div><span class="module-label" id="tag-color-label">Couleur</span>
          <div class="module-swatches" role="radiogroup" aria-labelledby="tag-color-label">
            <?php $first = true; foreach (CRM_TAG_COLORS as $hex => $label): ?>
              <label style="--swatch: <?= module_h($hex) ?>"><input type="radio" name="color" value="<?= module_h($hex) ?>" <?= $first ? 'checked' : '' ?>><span></span><span class="module-sr-only"><?= module_h($label) ?></span></label>
            <?php $first = false; endforeach; ?>
          </div></div>
      </div>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('plus') ?>Créer l’étiquette</button></div>
    </form>
  </section>
<?php endif;
module_page_end();
