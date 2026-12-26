<?php
declare(strict_types=1);

/** Documents PDF : facture d'une commande et rapport de l'administration. */

/** Le PDF n'a que l'alphabet latin : un caractère absent devient « ? ». */
function pdf_text(string $text): string
{
    return (string)iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', str_replace(["\u{202F}", "\u{2009}"], ' ', $text));
}

function pdf_new(string $title, string $subtitle): FPDF
{
    $pdf = new FPDF();
    $pdf->SetTitle(pdf_text($title));
    $pdf->SetMargins(18, 18);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->AddPage();
    $logo = public_path('assets/platform/brand/logo-3d-128.png');
    if (is_file($logo)) $pdf->Image($logo, 18, 14, 16);
    $pdf->SetTextColor(35, 52, 200);
    $pdf->SetFont('Helvetica', 'B', 20);
    $pdf->SetXY(38, 15);
    $pdf->Cell(0, 8, pdf_text($title), 0, 2);
    $pdf->SetTextColor(90, 95, 120);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->Cell(0, 6, pdf_text($subtitle), 0, 1);
    $pdf->SetTextColor(12, 16, 64);
    $pdf->Ln(8);
    return $pdf;
}

function pdf_heading(FPDF $pdf, string $text): void
{
    if ($pdf->GetY() > 250) $pdf->AddPage();
    $pdf->Ln(3);
    $pdf->SetFont('Helvetica', 'B', 13);
    $pdf->Cell(0, 9, pdf_text($text), 0, 1);
    $pdf->SetFont('Helvetica', '', 10);
}

/** Tableau : $widths en mm ; la première colonne est à gauche, les autres à droite. */
function pdf_table(FPDF $pdf, array $widths, array $head, array $rows): void
{
    $line = static function (array $cells, bool $fill) use ($pdf, $widths): void {
        foreach (array_values($cells) as $i => $cell) {
            $text = pdf_text((string)$cell);
            while (strlen($text) > 1 && $pdf->GetStringWidth($text) > $widths[$i] - 3) $text = rtrim(substr($text, 0, -2)) . '.';
            $pdf->Cell($widths[$i], 7.5, $text, 'B', 0, $i === 0 ? 'L' : 'R', $fill);
        }
        $pdf->Ln();
    };
    $pdf->SetDrawColor(215, 219, 240);
    $pdf->SetFillColor(238, 240, 253);
    $pdf->SetFont('Helvetica', 'B', 9);
    $line($head, true);
    $pdf->SetFont('Helvetica', '', 9);
    foreach ($rows as $row) $line($row, false);
}

function pdf_response(FPDF $pdf, string $file): Illuminate\Http\Response
{
    return response($pdf->Output('S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="' . $file . '"', 'Cache-Control' => 'private, no-store']);
}
