<?php
declare(strict_types=1);

/** Facture PDF d'une commande confirmée, pour le client et pour l'entreprise. */

const INVOICE_LETTERS = ['reservations' => 'S', 'car_rental_bookings' => 'V', 'food_orders' => 'R', 'chef_bookings' => 'C', 'rental_item_bookings' => 'L', 'experience_bookings' => 'A', 'appointments' => 'H'];

/** « H-2026-000042 » : toujours le même numéro pour la même commande. */
function invoice_number(string $kind, int $id, string $createdAt): string
{
    return INVOICE_LETTERS[$kind] . '-' . substr($createdAt, 0, 4) . '-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

/** Bouton « Facture » d'une commande confirmée ; rien pour les autres. */
function invoice_button(string $kind, array $order): string
{
    if (!in_array($order['status'], ADMIN_ORDER_TABLES[$kind][2], true)) return '';
    return '<p class="module-actions"><a class="module-button module-button-small module-button-light" href="' . module_h(route('invoices.show', [ADDRESS_ORDERS[$kind], $order['public_id']])) . '">' . module_icon('download') . 'Facture</a>
        <a class="module-button module-button-small module-button-light" href="' . module_h(route('payments.show', [ADDRESS_ORDERS[$kind], $order['public_id']])) . '">Paiement</a></p>';
}

/** Commandes confirmées d'un client ou d'une entreprise. @return array{0:int,1:list<array>} */
function invoice_list(PDO $db, ?int $userId, ?int $businessId, int $page): array
{
    return admin_list($db, 'o.*, ' . CLIENT_SHOP_NAME . ' AS display_name, u.first_name, u.last_name', admin_orders_sql($db, $businessId) . ' o INNER JOIN businesses b ON b.id=o.business_id INNER JOIN users u ON u.id=o.client_user_id',
        $userId ? ["o.state='done'", 'o.client_user_id=?'] : ["o.state='done'"], $userId ? [$userId] : [], 'o.created_at DESC, o.order_id DESC', $page, 20);
}

/** Tout ce qu'il faut pour la facture, ou null si la commande n'est pas à cette personne ou pas confirmée. */
function invoice_load(PDO $db, int $userId, string $kind, string $publicId): ?array
{
    if (!isset(INVOICE_LETTERS[$kind]) || !module_is_uuid($publicId) || !module_table_exists($db, $kind)) return null;
    $query = $db->prepare("SELECT * FROM {$kind} WHERE public_id=?");
    $query->execute([$publicId]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    $businessId = (int)$row['business_id'];
    if ((int)$row['client_user_id'] !== $userId && !in_array($businessId, array_column(module_manageable_businesses($db, $userId), 'id'), true)) return null;
    $query = $db->prepare('SELECT o.*, u.first_name, u.last_name, u.email, b.display_name, ' . CLIENT_SHOP_NAME . ' AS client_name, b.legal_name, b.ice_identifier, b.registration_number, b.tax_id, b.address_line_1, b.city, b.contact_phone, b.contact_email, b.time_zone
        FROM ' . admin_orders_sql($db, $businessId) . " o INNER JOIN users u ON u.id=o.client_user_id INNER JOIN businesses b ON b.id=o.business_id WHERE o.order_kind=? AND o.order_id=? AND o.state='done'");
    $query->execute([$kind, $row['id']]);
    $order = $query->fetch(PDO::FETCH_ASSOC);
    if (!$order) return null;
    $discount = $db->prepare("SELECT COALESCE(SUM(discount_amount),0) FROM promo_code_redemptions WHERE COALESCE(order_kind,'reservations')=? AND COALESCE(order_id,reservation_id)=?");
    $discount->execute([$kind, $row['id']]);
    $order['discount'] = (float)$discount->fetchColumn();
    $order['delivery'] = ($row['fulfillment'] ?? '') === 'delivery';
    $order['payment'] = payment_for($db, $order);
    if ($kind === 'food_orders') {
        $lines = $db->prepare('SELECT dish_name AS label, quantity, unit_price, line_total AS total FROM food_order_items WHERE order_id=? ORDER BY id');
        $lines->execute([$row['id']]);
        $order['lines'] = $lines->fetchAll(PDO::FETCH_ASSOC);
        if ((float)$row['delivery_fee'] > 0) $order['lines'][] = ['label' => 'Livraison', 'quantity' => 1, 'unit_price' => $row['delivery_fee'], 'total' => $row['delivery_fee']];
    } else {
        $total = (float)$order['amount'] + $order['discount'];
        $order['lines'] = [['label' => (string)$order['title'], 'quantity' => 1, 'unit_price' => $total, 'total' => $total]];
    }
    return $order;
}

function invoice_pdf(array $o): FPDF
{
    $money = static fn($v): string => module_format_money(number_format((float)$v, 2, '.', ''), (string)$o['currency']);
    $local = $o['order_kind'] === 'rental_item_bookings' ? substr((string)$o['planned_at'], 8, 2) . '/' . substr((string)$o['planned_at'], 5, 2) . '/' . substr((string)$o['planned_at'], 0, 4) : module_format_datetime($o['planned_at'], (string)$o['time_zone']);
    $pdf = pdf_new('Facture ' . invoice_number($o['order_kind'], (int)$o['order_id'], (string)$o['created_at']), 'Commande du ' . module_format_datetime($o['created_at'], (string)$o['time_zone'], false));
    $top = $pdf->GetY();
    $block = static function (float $x, string $title, array $lines) use ($pdf, $top): float {
        $pdf->SetXY($x, $top);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(84, 7, pdf_text($title), 0, 2);
        $pdf->SetFont('Helvetica', '', 10);
        foreach (array_filter($lines) as $line) {
            $pdf->SetX($x);
            $pdf->MultiCell(84, 5.5, pdf_text($line), 0, 'L');
        }
        return $pdf->GetY();
    };
    $legal = static fn(string $label, ?string $value): string => trim((string)$value) === '' ? '' : "{$label} : {$value}";
    $left = $block(18, 'Entreprise', [(string)$o['display_name'], $o['legal_name'] !== $o['display_name'] ? (string)$o['legal_name'] : '', trim($o['address_line_1'] . ' ' . $o['city']),
        (string)$o['contact_phone'], (string)$o['contact_email'], $legal('ICE', $o['ice_identifier']), $legal('RC', $o['registration_number']), $legal('IF', $o['tax_id'])]);
    $right = $block(108, 'Client', [trim($o['first_name'] . ' ' . $o['last_name']), (string)$o['email'], 'Prévu le ' . $local, 'Paiement : ' . payment_label($o['payment'] ?? null, !empty($o['delivery']))[0]]);
    $pdf->SetXY(18, max($left, $right) + 6);
    pdf_table($pdf, [90, 20, 32, 32], ['Prestation', 'Qté', 'Prix', 'Total'], array_map(static fn(array $l): array => [$l['label'], $l['quantity'], $money($l['unit_price']), $money($l['total'])], $o['lines']));
    if ($o['discount'] > 0) pdf_total($pdf, 'Remise (code promo)', '- ' . $money($o['discount']), false);
    pdf_total($pdf, 'Total', $money($o['amount']), true);
    $pdf->Ln(10);
    $pdf->SetFont('Helvetica', '', 9);
    $pdf->SetTextColor(90, 95, 120);
    $pdf->MultiCell(0, 5, pdf_text((($o['payment']['method'] ?? '') === 'online_demo' ? 'Paiement de démonstration (' . $o['payment']['reference'] . ') : aucun argent n’a été versé. '
        : (empty($o['delivery']) ? 'Le paiement se fait sur place, directement à l’entreprise. ' : 'Le paiement se fait à la livraison, à la personne qui livre. ')) . 'Pour une facture fiscale avec le détail de la TVA, demandez-la à l’entreprise.'));
    return $pdf;
}

function pdf_total(FPDF $pdf, string $label, string $value, bool $strong): void
{
    $pdf->SetFont('Helvetica', $strong ? 'B' : '', $strong ? 12 : 10);
    $pdf->Cell(130, 9, pdf_text($label), 0, 0, 'R');
    $pdf->Cell(44, 9, pdf_text($value), 0, 1, 'R');
}
