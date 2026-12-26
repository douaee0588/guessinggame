<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use ModuleException;

/** Paiement d'une commande confirmée, côté client et côté entreprise. */
class PaymentController extends Controller
{
    /** Le client choisit : en ligne (démonstration) ou sur place. */
    public function show(string $kind, string $publicId)
    {
        $user = module_require_user();
        $db = auth_db();
        $order = invoice_load($db, (int)$user['id'], (string)array_search($kind, ADDRESS_ORDERS, true), strtolower($publicId));
        if (!$order || (int)$order['client_user_id'] !== (int)$user['id']) abort(404);
        $here = route('payments.show', [$kind, $publicId]);
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                module_flash('notice', payment_choose($db, $order, module_input(request()->post(), 'method') ?? ''));
            } catch (ModuleException $e) {
                module_flash('error', $e->getMessage());
            }
            return module_redirect_after_post($here);
        }
        return $this->page('invoices.payment', 'Paiement', ['area' => 'client', 'icon' => 'tag', 'subtitle' => 'Choisissez comment payer votre commande.'],
            ['o' => $order, 'payment' => payment_for($db, $order), 'here' => $here]);
    }

    /** L'entreprise a reçu l'argent sur place ou à la livraison. */
    public function received()
    {
        $user = module_require_user();
        $db = auth_db();
        $input = request()->post();
        $kind = module_input($input, 'kind') ?? '';
        $order = null;
        try {
            module_require_post_csrf();
            $order = invoice_load($db, (int)$user['id'], $kind, strtolower(module_input($input, 'order') ?? ''));
            // Le client ne peut pas confirmer lui-même que l'entreprise a reçu l'argent.
            if (!$order || !in_array((int)$order['business_id'], array_column(module_manageable_businesses($db, (int)$user['id']), 'id'), true)) throw new ModuleException('Commande introuvable.', 404);
            payment_received($db, (int)$user['id'], $order);
            module_flash('notice', 'Paiement reçu : le client est prévenu.');
        } catch (ModuleException $e) {
            module_flash('error', $e->getMessage());
        }
        return module_redirect_after_post(route('invoices.business') . (module_is_uuid($input['business'] ?? null) ? '?business=' . $input['business'] : ''));
    }
}
