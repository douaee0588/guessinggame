<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;

class CustomerController extends Controller
{
    /**
    * Module 21 — Fiche client (espace pro) : statistiques, historique,
    * notes privées (ajout, épingler, supprimer) et étiquettes.
    *
    * URL : customer.php?business=<uuid>&customer=<uuid du client>
    */
    public function customer()
    {
        $user = module_require_user();
        $db = auth_db();
        admin_ensure_schema($db);
        [$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'receptionist']);
        if (!$business) return auth_redirect(route('crm.customers'));

        $customerPublicId = module_input(request()->query(), 'customer') ?? module_input(request()->post(), 'customer') ?? '';
        try {
            $customer = crm_find_customer($db, $business['id'], $customerPublicId);
        } catch (ModuleException $e) {
            return synkra_render_status_page(404, 'Client introuvable', 'Ce client n’est pas lié à cette entreprise.',
                [['label' => 'Retour aux clients', 'href' => route('crm.customers') . '?business=' . rawurlencode($business['public_id'])]]);
        }
        $selfUrl = route('crm.customer') . '?' . http_build_query(['business' => $business['public_id'], 'customer' => $customer['public_id']]);

        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $action = module_choice(request()->post(), 'action', ['add_note', 'pin', 'unpin', 'delete', 'add_tag', 'remove_tag'], '');
                $id = filter_var(request()->post('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                switch ($action) {
                    case 'add_note':
                        crm_add_note($db, $business['id'], (int)$customer['id'], (int)$user['id'], module_input(request()->post(), 'body') ?? '', (request()->post('pinned') ?? '') === '1');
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
            return module_redirect_after_post($selfUrl);
        }

        $profile = crm_customer_profile($db, $business['id'], $customer);
        $stats = $profile['stats'];
        $currency = (string)($stats['currency'] ?? 'MAD');
        $assigned = array_column($profile['tags'], 'id');

        $customerName = $customer['first_name'] . ' ' . $customer['last_name'];
        $customer ??= null;
        $action ??= null;
        return $this->page('crm.customer', $customerName, ['business' => $business, 'icon' => 'user',
            'back' => ['Tous les clients', route('crm.customers') . '?business=' . rawurlencode($business['public_id'])],
            'subtitle' => $customer['email'] . ($customer['phone'] ? ' · ' . $customer['phone'] : ''),
            'actions' => module_avatar($customerName)], compact('assigned', 'business', 'currency', 'customer', 'db', 'profile', 'stats'));
    }

    /**
    * Module 21 — Fichier clients (espace pro) : recherche, filtre par étiquette,
    * tri, gestion des étiquettes et export CSV (?export=csv).
    */
    public function customers()
    {
        $user = module_require_user();
        $db = auth_db();
        admin_ensure_schema($db);
        [$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'receptionist']);

        if ($business && request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                $action = module_choice(request()->post(), 'action', ['create_tag', 'delete_tag'], '');
                if ($action === 'create_tag') {
                    $id = crm_create_tag($db, $business['id'], request()->post());
                    module_audit($db, (int)$user['id'], $business['id'], 'crm.tag_created', 'customer_tag', $id);
                    module_flash('notice', 'Étiquette créée.');
                } elseif ($action === 'delete_tag') {
                    $id = filter_var(request()->post('tag_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) throw new ModuleException('Étiquette introuvable.', 404);
                    crm_delete_tag($db, $business['id'], $id);
                    module_audit($db, (int)$user['id'], $business['id'], 'crm.tag_deleted', 'customer_tag', $id);
                    module_flash('notice', 'Étiquette supprimée (elle a été retirée de tous les clients).');
                }
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post(route('crm.customers') . '?business=' . rawurlencode($business['public_id']));
        }

        if ($business && (request()->query('export') ?? '') === 'csv') {
            module_audit($db, (int)$user['id'], $business['id'], 'crm.exported', 'business', $business['id']);
            return crm_export_csv($db, $business);
        }

        $search = trim(module_input(request()->query(), 'q') ?? '');
        $search = mb_substr($search, 0, 100);
        $tagFilter = filter_var(request()->query('tag'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $sort = module_choice(request()->query(), 'sort', ['last_order', 'spent', 'orders', 'name'], 'last_order');
        $group = module_choice(request()->query(), 'groupe', array_keys(CRM_GROUPS), '');
        $visitors = (request()->query('vue') ?? '') === 'visiteurs';
        $page = module_page_number(request()->query());

        $headerActions = $business ? '<a class="module-button module-button-light" href="?' . module_h(http_build_query(['business' => $business['public_id'], 'export' => 'csv'])) . '">' . module_icon('download') . 'Exporter (CSV)</a>' : '';
        return $this->page('crm.customers', 'Clients', ['business' => $business, 'businesses' => $businesses, 'icon' => 'users',
            'subtitle' => $business ? 'Qui a visité votre boutique, qui a acheté, et toutes les informations de vos clients.' : '', 'actions' => $headerActions], compact('business', 'db', 'group', 'page', 'search', 'sort', 'tagFilter', 'visitors'));
    }
}
