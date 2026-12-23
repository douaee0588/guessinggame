<?php
declare(strict_types=1);

/** Constantes et fonctions propres à ces pages. */

/** Variation affichée avec flèche + texte (jamais la couleur seule). */
function analytics_delta_html(?float $change, bool $higherIsBetter = true, string $suffix = '%'): string
{
    if ($change === null) return 'Pas de comparaison possible';
    if ($change == 0.0) return 'Stable vs période précédente';
    $good = ($change > 0) === $higherIsBetter;
    return '<span class="analytics-delta ' . ($good ? 'analytics-delta-up' : 'analytics-delta-down') . '">'
        . ($change > 0 ? '▲ +' : '▼ ') . module_h(number_format($change, 1, ',', ' ')) . $suffix . '</span> vs période précédente';
}
