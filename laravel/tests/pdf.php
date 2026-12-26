<?php
declare(strict_types=1);

// Essai : php tests/pdf.php <dossier de SYNKRA>. Fait une facture PDF sans commande réelle.
$root = $argv[1] ?? dirname(__DIR__);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$pdf = invoice_pdf([
    'order_kind' => 'appointments', 'order_id' => 7, 'created_at' => '2026-12-26 10:00:00', 'planned_at' => '2026-12-28 10:00:00', 'time_zone' => 'Africa/Casablanca', 'currency' => 'MAD',
    'display_name' => 'Pâtisserie d’Été', 'legal_name' => 'Pâtisserie d’Été', 'address_line_1' => '1 rue de Fès', 'city' => 'Meknès', 'contact_phone' => '', 'contact_email' => '',
    'ice_identifier' => '001', 'registration_number' => null, 'tax_id' => null, 'first_name' => 'Zoé', 'last_name' => 'Test', 'email' => 'zoe@example.test',
    'lines' => [['label' => 'Gâteau مرحبا', 'quantity' => 1, 'unit_price' => 100, 'total' => 100]], 'discount' => 10.0, 'amount' => 90.0,
])->Output('S');
$accents = pdf_text('Été — prévu à 10 h, l’œuf') === mb_convert_encoding('Été — prévu à 10 h, l’œuf', 'Windows-1252', 'UTF-8');
if (!str_starts_with($pdf, '%PDF-') || strlen($pdf) < 3000 || !$accents) {
    fwrite(STDERR, "La facture PDF est incorrecte.\n");
    exit(1);
}
echo 'Facture PDF correcte (', strlen($pdf), ' octets, gd ', extension_loaded('gd') ? 'active' : 'absente', ").\n";
