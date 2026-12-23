<?php
declare(strict_types=1);

namespace App\Http\Controllers;


class AnalyticsController extends Controller
{
    /**
    * Module 36 — Tableau de bord statistiques (espace pro).
    *
    *   dashboard.php?business=<uuid>&period=30d|90d|12m
    *
    * Indicateurs clés comparés à la période précédente, chiffre d'affaires sur 12 mois,
    * heures de pointe, classement des espaces, visites du site (si le suivi est branché).
    */
    public function dashboard()
    {
        $user = module_require_user();
        $db = auth_db();
        [$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'accountant']);
        $period = analytics_period(module_input(request()->query(), 'period') ?? '30d');

        $periodPicker = '';
        if ($business) {
            $periodPicker = '<form method="get" class="module-actions" aria-label="Période">'
                . '<input type="hidden" name="business" value="' . module_h($business['public_id']) . '">'
                . '<label class="module-sr-only" for="period">Période</label><select id="period" name="period" data-autosubmit>';
            foreach (ANALYTICS_PERIODS as $key => $label) {
                $periodPicker .= '<option value="' . module_h($key) . '"' . ($period['key'] === $key ? ' selected' : '') . '>' . module_h($label) . '</option>';
            }
            $periodPicker .= '</select><noscript><button class="module-button module-button-small" type="submit">Afficher</button></noscript>'
                . '<a class="module-button module-button-light" href="' . route('analytics.export') . '?' . module_h(http_build_query(['business' => $business['public_id'], 'period' => $period['key']])) . '">'
                . module_icon('download') . 'Exporter</a></form>';
        }

        return $this->page('analytics.dashboard', 'Statistiques', ['business' => $business, 'businesses' => $businesses, 'icon' => 'chart',
            'subtitle' => $business ? 'Votre activité en un coup d’œil.' : '', 'actions' => $periodPicker,
            'styles' => ['css/analytics.css']], compact('business', 'db', 'period'));
    }

    /**
    * Module 36 — Export CSV des statistiques (mois + espaces) pour Excel.
    *   export.php?business=<uuid>&period=30d|90d|12m
    */
    public function export()
    {
        $user = module_require_user();
        $db = auth_db();
        [, $business] = module_select_business($db, (int)$user['id'], ['manager', 'accountant']);
        if (!$business) return auth_redirect(route('analytics.dashboard'));

        $period = analytics_period(module_input(request()->query(), 'period') ?? '30d');
        $currency = analytics_currency($db, $business['id']);
        module_audit($db, (int)$user['id'], $business['id'], 'analytics.exported', 'business', $business['id'], ['period' => $period['key']]);

        return response()->streamDownload(static function () use ($db, $business, $period, $currency): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $cell = static fn($v): string => ($s = (string)$v) !== '' && in_array($s[0], ['=', '+', '-', '@'], true) ? "'" . $s : $s;

            fputcsv($out, ['Chiffre d’affaires confirmé par mois (' . $currency . ')'], ';');
            fputcsv($out, ['Mois', 'Réservations confirmées', 'Chiffre d’affaires'], ';');
            foreach (analytics_monthly($db, $business['id'], $currency) as $m) {
                fputcsv($out, [$m['month'], $m['reservations'], number_format($m['revenue'], 2, ',', '')], ';');
            }
            fputcsv($out, [], ';');
            fputcsv($out, ['Espaces — ' . $period['label']], ';');
            fputcsv($out, ['Espace', 'Réservations', 'Confirmées', 'Heures réservées', 'Chiffre d’affaires'], ';');
            foreach (analytics_top_resources($db, $business['id'], $period, $currency, 500) as $r) {
                fputcsv($out, [$cell($r['name']), $r['reservations'], $r['confirmed'], number_format((int)$r['booked_minutes'] / 60, 1, ',', ''),
                    number_format((float)$r['revenue'], 2, ',', '')], ';');
            }
            fclose($out);
        }, 'statistiques-' . gmdate('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=utf-8', 'Cache-Control' => 'private, no-store']);
    }
}
