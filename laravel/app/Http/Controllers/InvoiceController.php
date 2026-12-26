<?php
declare(strict_types=1);

namespace App\Http\Controllers;

/** Factures PDF des commandes confirmées. */
class InvoiceController extends Controller
{
    /** Factures du client. */
    public function mine()
    {
        $user = module_require_user();
        [$total, $rows] = invoice_list(auth_db(), (int)$user['id'], null, $page = $this->number());
        return $this->page('invoices.index', 'Mes factures', ['area' => 'client', 'icon' => 'download', 'subtitle' => 'Une facture PDF pour chaque commande confirmée.'], compact('total', 'rows', 'page') + ['business' => null, 'payments' => payment_map(auth_db(), $rows)]);
    }

    /** Factures d'une entreprise. */
    public function business()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id']);
        [$total, $rows] = $business ? invoice_list($db, null, $business['id'], $page = $this->number()) : [0, []];
        $page ??= 1;
        return $this->page('invoices.index', 'Factures', ['business' => $business, 'businesses' => $businesses, 'icon' => 'download', 'subtitle' => 'Une facture PDF pour chaque commande confirmée.'], compact('total', 'rows', 'page', 'business') + ['payments' => payment_map($db, $rows)]);
    }

    public function show(string $kind, string $publicId)
    {
        $user = module_require_user();
        $kind = (string)array_search($kind, ADDRESS_ORDERS, true);
        $order = invoice_load(auth_db(), (int)$user['id'], $kind, strtolower($publicId));
        if (!$order) abort(404);
        return pdf_response(invoice_pdf($order), 'facture-' . strtolower(invoice_number($kind, (int)$order['order_id'], (string)$order['created_at'])) . '.pdf');
    }

    private function number(): int
    {
        return max(1, min(100000, (int)(module_input(request()->query(), 'page') ?? '1')));
    }
}
