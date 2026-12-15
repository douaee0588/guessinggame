<?php
declare(strict_types=1);

/**
 * Module 36 — Tableau de bord statistiques (espace pro).
 *
 *   dashboard.php?business=<uuid>&period=30d|90d|12m
 *
 * Indicateurs clés comparés à la période précédente, chiffre d'affaires sur 12 mois,
 * heures de pointe, classement des espaces, visites du site (si le suivi est branché).
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/analytics.php';
require_once __DIR__ . '/charts.php';

$user = module_require_user();
$db = auth_db();
[$businesses, $business] = module_select_business($db, (int)$user['id'], ['manager', 'accountant']);
$period = analytics_period(module_input($_GET, 'period') ?? '30d');

/** Variation affichée avec flèche + texte (jamais la couleur seule). */
function analytics_delta_html(?float $change, bool $higherIsBetter = true, string $suffix = '%'): string
{
    if ($change === null) return 'Pas de comparaison possible';
    if ($change == 0.0) return 'Stable vs période précédente';
    $good = ($change > 0) === $higherIsBetter;
    return '<span class="analytics-delta ' . ($good ? 'analytics-delta-up' : 'analytics-delta-down') . '">'
        . ($change > 0 ? '▲ +' : '▼ ') . module_h(number_format($change, 1, ',', ' ')) . $suffix . '</span> vs période précédente';
}

$periodPicker = '';
if ($business) {
    $periodPicker = '<form method="get" class="module-actions" aria-label="Période">'
        . '<input type="hidden" name="business" value="' . module_h($business['public_id']) . '">'
        . '<label class="module-sr-only" for="period">Période</label><select id="period" name="period" data-autosubmit>';
    foreach (ANALYTICS_PERIODS as $key => $label) {
        $periodPicker .= '<option value="' . module_h($key) . '"' . ($period['key'] === $key ? ' selected' : '') . '>' . module_h($label) . '</option>';
    }
    $periodPicker .= '</select><noscript><button class="module-button module-button-small" type="submit">Afficher</button></noscript>'
        . '<a class="module-button module-button-light" href="export.php?' . module_h(http_build_query(['business' => $business['public_id'], 'period' => $period['key']])) . '">'
        . module_icon('download') . 'Exporter</a></form>';
}

module_page_start('Statistiques', ['business' => $business, 'businesses' => $businesses, 'icon' => 'chart',
    'subtitle' => $business ? 'Votre activité en un coup d’œil.' : '', 'actions' => $periodPicker,
    'styles' => ['modules/36-analytics/analytics.css']]);

if (!$business): ?>
  <section class="module-card"><?= module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise à analyser dans le menu.') ?></section>
<?php else:
    $timeZoneQuery = $db->prepare('SELECT time_zone FROM businesses WHERE id = ?');
    $timeZoneQuery->execute([$business['id']]);
    $timeZone = (string)($timeZoneQuery->fetchColumn() ?: 'UTC');
    $currency = analytics_currency($db, $business['id']);
    $kpis = analytics_kpis($db, $business['id'], $period, $currency);
    $monthly = analytics_monthly($db, $business['id'], $currency);
    $peaks = analytics_peak_hours($db, $business['id'], $timeZone, $period);
    $resources = analytics_top_resources($db, $business['id'], $period, $currency);
    $visits = analytics_site_visits($db, $business['id'], $period);
    $maxResourceRevenue = max(1.0, ...array_map(static fn($r) => (float)$r['revenue'], $resources ?: [['revenue' => 0]]));
?>
  <section class="module-grid" aria-label="Indicateurs clés">
    <?= module_kpi('Chiffre d’affaires confirmé', module_format_money($kpis['revenue'], $currency), 'chart',
        analytics_delta_html(analytics_change($kpis['revenue'], $kpis['revenue_previous'])), (float)$kpis['revenue'], 0) ?>
    <?= module_kpi('Réservations confirmées', (string)$kpis['confirmed'], 'calendar',
        analytics_delta_html(analytics_change($kpis['confirmed'], $kpis['confirmed_previous'])) . ($kpis['pending'] > 0 ? '<br>' . $kpis['pending'] . ' en attente de réponse' : ''),
        (float)$kpis['confirmed'], 3) ?>
    <?= module_kpi('Panier moyen', $kpis['average_basket'] === null ? '—' : module_format_money($kpis['average_basket'], $currency), 'tag',
        module_h($kpis['customers'] . ' client(s) dont ' . $kpis['new_customers'] . ' nouveau(x)'), $kpis['average_basket'] === null ? null : (float)$kpis['average_basket'], 2) ?>
    <?= module_kpi('Taux d’annulation', $kpis['cancellation_rate'] === null ? '—' : number_format($kpis['cancellation_rate'], 1, ',', '') . ' %', 'alert',
        $kpis['cancellation_rate'] === null || $kpis['cancellation_rate_previous'] === null ? 'Pas de comparaison possible'
            : analytics_delta_html(round($kpis['cancellation_rate'] - $kpis['cancellation_rate_previous'], 1), false, ' pt'),
        $kpis['cancellation_rate'], 1) ?>
    <?php if ($kpis['rating'] !== null || $kpis['favorites'] !== null): ?>
      <?= module_kpi('Note moyenne', $kpis['rating'] ? number_format($kpis['rating']['average'], 1, ',', '') . ' / 5' : '—', 'star',
          module_h(($kpis['rating'] ? $kpis['rating']['count'] . ' avis' : 'Aucun avis') . ($kpis['favorites'] !== null ? ' · ' . $kpis['favorites'] . ' en favori' : '')),
          $kpis['rating'] ? (float)$kpis['rating']['average'] : null, 0) ?>
    <?php endif; ?>
  </section>

  <section class="module-card">
    <div class="module-card-head"><div><h2><?= module_icon('chart') ?>Chiffre d’affaires confirmé</h2><p class="module-meta">12 derniers mois</p></div></div>
    <?php if (array_sum(array_column($monthly, 'revenue')) <= 0): ?>
      <?= module_empty_state('chart', 'Pas encore de chiffre d’affaires', 'Le graphique se remplira dès la première réservation confirmée.') ?>
    <?php else:
        echo analytics_column_chart(array_map(static fn(array $m): array => ['label' => $m['label'], 'value' => $m['revenue'],
            'detail' => module_format_money($m['revenue'], $currency) . ' · ' . $m['reservations'] . ' réservation(s)'], $monthly),
            'Chiffre d’affaires confirmé par mois', 'Montants en ' . $currency . ', réservations rattachées à leur mois de début'); ?>
      <details><summary>Voir les données en tableau</summary>
        <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Mois</th><th class="num">Réservations confirmées</th><th class="num">Chiffre d’affaires</th></tr></thead><tbody>
          <?php foreach ($monthly as $m): ?><tr><td><?= module_h($m['label']) ?></td><td class="num"><?= $m['reservations'] ?></td><td class="num"><?= module_h(module_format_money($m['revenue'], $currency)) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></details>
    <?php endif; ?>
  </section>

  <div class="module-two">
    <section class="module-card">
      <div class="module-card-head"><div><h2><?= module_icon('clock') ?>Heures de pointe</h2>
        <p class="module-meta">Réservations en attente ou confirmées, par heure de début (<?= module_h($timeZone) ?>) · <?= module_h($period['label']) ?></p></div></div>
      <?= analytics_heatmap($peaks) ?>
    </section>

    <section class="module-card">
      <div class="module-card-head"><div><h2><?= module_icon('building') ?>Espaces les plus rentables</h2><p class="module-meta"><?= module_h($period['label']) ?></p></div></div>
      <?php if ($resources === []): ?><?= module_empty_state('building', 'Aucun espace', 'Ajoutez vos espaces dans l’espace pro.') ?><?php else: ?>
        <div class="module-table-wrap"><table class="module-table">
          <thead><tr><th>Espace</th><th class="num">Confirmées</th><th class="num">Heures</th><th class="num">CA</th></tr></thead>
          <tbody><?php foreach ($resources as $resource): ?>
            <tr><td><span class="analytics-resource"><strong><?= module_h($resource['name']) ?></strong>
                <?= module_meter((float)$resource['revenue'] * 100 / $maxResourceRevenue) ?></span></td>
              <td class="num"><?= (int)$resource['confirmed'] ?></td>
              <td class="num"><?= module_h(number_format((int)$resource['booked_minutes'] / 60, 1, ',', ' ')) ?></td>
              <td class="num"><?= module_h(module_format_money((string)$resource['revenue'], $currency)) ?></td></tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </section>
  </div>

  <section class="module-card">
    <div class="module-card-head"><div><h2><?= module_icon('eye') ?>Visites du site</h2><p class="module-meta"><?= module_h($period['label']) ?></p></div></div>
    <?php if ($visits === null): ?>
      <div class="module-flash module-flash-info" role="note"><?= module_icon('sparkle') ?><span>Aucune visite enregistrée sur cette période. Le suivi se branche en ajoutant un appel à
        <code>analytics_track_visit()</code> dans <code>site.php</code> (voir le README du module).</span></div>
    <?php else: ?>
      <div class="module-grid">
        <?= module_kpi('Visites', (string)$visits['visits'], 'eye', '', (float)$visits['visits'], 3) ?>
        <?php if ($visits['unique'] > 0): ?><?= module_kpi('Visiteurs uniques (par jour)', (string)$visits['unique'], 'users', '', (float)$visits['unique'], 0) ?><?php endif; ?>
        <?= module_kpi('Sur mobile', round($visits['mobile'] * 100 / $visits['visits']) . ' %', 'menu', '', (float)round($visits['mobile'] * 100 / $visits['visits']), 2) ?>
        <?php $conversion = ($kpis['confirmed'] + $kpis['pending']) * 100 / $visits['visits']; ?>
        <?= module_kpi('Taux de conversion', number_format($conversion, 1, ',', '') . ' %', 'sparkle', 'réservations / visites', round($conversion, 1), 1) ?>
      </div>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
