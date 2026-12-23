<?php
declare(strict_types=1);

/**
 * Module 36 — Graphiques en SVG / HTML, sans bibliothèque JavaScript.
 *
 * Règles suivies : une seule teinte (bleu) pour une seule série, barres de 24 px
 * maximum avec un bout arrondi de 4 px, grille fine et discrète, étiquettes de
 * valeur seulement sur le maximum et le dernier mois, info-bulle au survol
 * et au clavier (élément <title> + tabindex), tableau de données pour chaque graphique.
 */

/**
 * Couleurs : définies dans analytics.css (--analytics-series, --analytics-s1 … s7),
 * avec des teintes choisies séparément pour le mode clair et le mode sombre.
 * Ici, seulement le nombre de paliers de l'échelle séquentielle.
 */
const ANALYTICS_SEQUENTIAL_STEPS = 7;
const ANALYTICS_WEEKDAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

/** Graduation « propre » (1, 2, 2.5, 5 × 10^n) pour l'axe vertical. @return array{max:float, step:float} */
function analytics_nice_scale(float $max, int $ticks = 4): array
{
    if ($max <= 0) return ['max' => 1.0, 'step' => 0.25];
    $raw = $max / $ticks;
    $magnitude = 10 ** floor(log10($raw));
    foreach ([1, 2, 2.5, 5, 10] as $factor) {
        $step = $factor * $magnitude;
        if ($step >= $raw) break;
    }
    return ['max' => $step * ceil($max / $step), 'step' => $step];
}

/** 1 234 / 12,5 k / 1,2 M — format court pour les axes. */
function analytics_short_number(float $value): string
{
    if ($value >= 1000000) return rtrim(rtrim(number_format($value / 1000000, 1, ',', ''), '0'), ',') . ' M';
    if ($value >= 10000) return rtrim(rtrim(number_format($value / 1000, 1, ',', ''), '0'), ',') . ' k';
    return number_format($value, 0, ',', ' ');
}

/**
 * Histogramme vertical d'une série mensuelle.
 * @param list<array{label:string, value:float, detail:string}> $points
 */
function analytics_column_chart(array $points, string $title, string $unit): string
{
    // Dimensions proches de la taille réelle à l'écran, pour que les barres restent fines (≤ 24 px).
    $width = 1040; $height = 300;
    $left = 56; $right = 12; $top = 24; $bottom = 32;
    $plotW = $width - $left - $right; $plotH = $height - $top - $bottom;
    $count = max(1, count($points));
    $values = array_column($points, 'value');
    $scale = analytics_nice_scale($values === [] ? 0 : max($values));
    $band = $plotW / $count;
    $barW = min(24, $band * 0.6);
    $y = static fn(float $v): float => $top + $plotH - ($v / $scale['max']) * $plotH;
    $maxIndex = $values === [] || max($values) <= 0 ? -1 : array_search(max($values), $values, true);

    $svg = '<svg class="analytics-chart" viewBox="0 0 ' . $width . ' ' . $height . '" role="group" aria-label="' . module_h($title) . '">';
    // Grille horizontale et graduations
    for ($tick = 0.0; $tick <= $scale['max'] + 1e-9; $tick += $scale['step']) {
        $ty = round($y($tick), 1);
        $svg .= '<line x1="' . $left . '" x2="' . ($width - $right) . '" y1="' . $ty . '" y2="' . $ty . '" class="' . ($tick == 0.0 ? 'analytics-baseline' : 'analytics-grid') . '"/>';
        $svg .= '<text x="' . ($left - 8) . '" y="' . ($ty + 4) . '" class="analytics-tick" text-anchor="end">' . module_h(analytics_short_number($tick)) . '</text>';
    }
    foreach ($points as $i => $point) {
        $cx = $left + $band * $i + $band / 2;
        $x = round($cx - $barW / 2, 1);
        $topY = $y($point['value']);
        $h = $top + $plotH - $topY;
        $svg .= '<g class="analytics-bar" tabindex="0" role="img" aria-label="' . module_h($point['label'] . ' : ' . $point['detail']) . '">';
        $svg .= '<title>' . module_h($point['label'] . ' — ' . $point['detail']) . '</title>';
        $svg .= '<rect class="analytics-hit" x="' . round($left + $band * $i, 1) . '" y="' . $top . '" width="' . round($band, 1) . '" height="' . $plotH . '"/>';
        if ($h >= 0.5) {
            $r = min(4, $h, $barW / 2);
            // Bout arrondi en haut, coins carrés sur la ligne de base.
            $svg .= '<path class="analytics-bar-fill" style="--n: ' . $i . '" d="M' . $x . ' ' . round($top + $plotH, 1)
                . ' V' . round($topY + $r, 1) . ' Q' . $x . ' ' . round($topY, 1) . ' ' . round($x + $r, 1) . ' ' . round($topY, 1)
                . ' H' . round($x + $barW - $r, 1) . ' Q' . round($x + $barW, 1) . ' ' . round($topY, 1) . ' ' . round($x + $barW, 1) . ' ' . round($topY + $r, 1)
                . ' V' . round($top + $plotH, 1) . ' Z"/>';
        }
        if ($i === $maxIndex || ($i === $count - 1 && $point['value'] > 0)) {
            $svg .= '<text x="' . round($cx, 1) . '" y="' . round($topY - 6, 1) . '" class="analytics-value" text-anchor="middle">' . module_h(analytics_short_number($point['value'])) . '</text>';
        }
        $svg .= '<text x="' . round($cx, 1) . '" y="' . ($height - 10) . '" class="analytics-tick" text-anchor="middle">' . module_h($point['label']) . '</text>';
        $svg .= '</g>';
    }
    $svg .= '</svg>';
    return '<figure class="analytics-figure">' . $svg . '<figcaption class="module-meta">' . module_h($unit) . ' · survolez ou tabulez sur une barre pour le détail.</figcaption></figure>';
}

/** Carte de chaleur jour × heure (heures 6 h – 23 h, plus « nuit » si des réservations y tombent). */
function analytics_heatmap(array $grid): string
{
    $max = 0;
    foreach ($grid as $hours) $max = max($max, ...$hours);
    $hasNight = false;
    foreach ($grid as $hours) for ($h = 0; $h < 6; $h++) if ($hours[$h] > 0) $hasNight = true;
    $hours = range($hasNight ? 0 : 6, 23);
    // Palier 1 à 7 (0 = aucune réservation).
    $step = static function (int $value) use ($max): int {
        if ($value === 0 || $max === 0) return 0;
        return 1 + (int)min(ANALYTICS_SEQUENTIAL_STEPS - 1, floor(($value / $max) * (ANALYTICS_SEQUENTIAL_STEPS - 1) + 0.0001));
    };

    $html = '<div class="module-table-wrap"><table class="analytics-heatmap"><caption class="module-sr-only">Nombre de réservations par jour et par heure de début</caption>';
    $html .= '<thead><tr><th scope="col"><span class="module-sr-only">Jour</span></th>';
    foreach ($hours as $h) $html .= '<th scope="col">' . ($h % 3 === 0 && $h <= 21 ? $h . 'h' : '<span class="module-sr-only">' . $h . 'h</span>') . '</th>';
    $html .= '</tr></thead><tbody>';
    foreach (ANALYTICS_WEEKDAYS as $day => $dayName) {
        $html .= '<tr><th scope="row">' . module_h(mb_substr($dayName, 0, 3)) . '</th>';
        foreach ($hours as $h) {
            $value = $grid[$day][$h] ?? 0;
            $level = $step($value);
            $label = $dayName . ' ' . $h . 'h : ' . $value . ' réservation' . ($value > 1 ? 's' : '');
            $html .= '<td tabindex="0" title="' . module_h($label) . '" class="analytics-s' . $level . '">'
                . '<span class="module-sr-only">' . module_h($label) . '</span></td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table></div>';
    $html .= '<div class="analytics-legend" aria-hidden="true"><span>0</span><i class="analytics-s0"></i>';
    for ($level = 1; $level <= ANALYTICS_SEQUENTIAL_STEPS; $level++) $html .= '<i class="analytics-s' . $level . '"></i>';
    $html .= '<span>' . $max . ' réservation' . ($max > 1 ? 's' : '') . '</span></div>';
    return $html;
}

/** Variation affichée avec flèche + texte (jamais la couleur seule). */
function analytics_delta_html(?float $change, bool $higherIsBetter = true, string $suffix = '%'): string
{
    if ($change === null) return 'Pas de comparaison possible';
    if ($change == 0.0) return 'Stable vs période précédente';
    $good = ($change > 0) === $higherIsBetter;
    return '<span class="analytics-delta ' . ($good ? 'analytics-delta-up' : 'analytics-delta-down') . '">'
        . ($change > 0 ? '▲ +' : '▼ ') . module_h(number_format($change, 1, ',', ' ')) . $suffix . '</span> vs période précédente';
}
