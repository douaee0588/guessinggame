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
    if ($change === null) return '<small>Pas de comparaison possible</small>';
    if ($change == 0.0) return '<small>Stable par rapport à la période précédente</small>';
    $good = ($change > 0) === $higherIsBetter;
    return '<small class="analytics-delta ' . ($good ? 'analytics-delta-up' : 'analytics-delta-down') . '">'
        . ($change > 0 ? '▲ +' : '▼ ') . module_h(number_format($change, 1, ',', ' ')) . $suffix . ' vs période précédente</small>';
}

module_page_start('Statistiques', ['business' => $business, 'businesses' => $businesses, 'styles' => ['modules/36-analytics/analytics.css']]);

if (!$business): ?>
  <p class="module-card module-empty">Choisissez une entreprise.</p>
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
    $exportQuery = ['business' => $business['public_id'], 'period' => $period['key']];
?>
  <form method="get" class="module-filters" aria-label="Période">
    <input type="hidden" name="business" value="<?= module_h($business['public_id']) ?>">
    <div><label class="module-label" for="period">Période</label>
      <select id="period" name="period" onchange="this.form.submit()">
        <?php foreach (ANALYTICS_PERIODS as $key => $label): ?><option value="<?= $key ?>" <?= $period['key'] === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
      </select></div>
    <noscript><button class="module-button" type="submit">Afficher</button></noscript>
    <div class="module-actions"><a class="module-button module-button-light" href="export.php?<?= module_h(http_build_query($exportQuery)) ?>">Exporter (CSV)</a></div>
  </form>

  <section class="module-grid" aria-label="Indicateurs clés" style="margin-bottom:1.25rem">
    <div class="module-kpi"><span>Chiffre d’affaires confirmé</span><strong><?= module_h(module_format_money($kpis['revenue'], $currency)) ?></strong>
      <?= analytics_delta_html(analytics_change($kpis['revenue'], $kpis['revenue_previous'])) ?></div>
    <div class="module-kpi"><span>Réservations confirmées</span><strong><?= $kpis['confirmed'] ?></strong>
      <?= analytics_delta_html(analytics_change($kpis['confirmed'], $kpis['confirmed_previous'])) ?>
      <?php if ($kpis['pending'] > 0): ?><small><br><?= $kpis['pending'] ?> en attente de réponse</small><?php endif; ?></div>
    <div class="module-kpi"><span>Panier moyen</span><strong><?= $kpis['average_basket'] === null ? '—' : module_h(module_format_money($kpis['average_basket'], $currency)) ?></strong>
      <small><?= $kpis['customers'] ?> client(s) dont <?= $kpis['new_customers'] ?> nouveau(x)</small></div>
    <div class="module-kpi"><span>Taux d’annulation</span><strong><?= $kpis['cancellation_rate'] === null ? '—' : module_h(number_format($kpis['cancellation_rate'], 1, ',', '')) . ' %' ?></strong>
      <?= $kpis['cancellation_rate'] === null || $kpis['cancellation_rate_previous'] === null ? '<small>Pas de comparaison possible</small>'
          : analytics_delta_html(round($kpis['cancellation_rate'] - $kpis['cancellation_rate_previous'], 1), false, ' pt') ?></div>
    <?php if ($kpis['rating'] !== null || $kpis['favorites'] !== null): ?>
      <div class="module-kpi"><span>Note moyenne</span><strong><?= $kpis['rating'] ? module_h(number_format($kpis['rating']['average'], 1, ',', '')) . ' / 5' : '—' ?></strong>
        <small><?= $kpis['rating'] ? $kpis['rating']['count'] . ' avis' : 'Aucun avis' ?><?= $kpis['favorites'] !== null ? ' · ' . $kpis['favorites'] . ' en favori' : '' ?></small></div>
    <?php endif; ?>
  </section>

  <section class="module-card">
    <h2>Chiffre d’affaires confirmé — 12 derniers mois</h2>
    <?php if (array_sum(array_column($monthly, 'revenue')) <= 0): ?>
      <p class="module-empty">Pas encore de chiffre d’affaires confirmé sur cette période.</p>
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

  <div class="analytics-two">
    <section class="module-card">
      <h2>Heures de pointe</h2>
      <p class="module-meta">Réservations en attente ou confirmées, par heure de début (<?= module_h($timeZone) ?>) · <?= module_h($period['label']) ?></p>
      <?= analytics_heatmap($peaks) ?>
    </section>

    <section class="module-card">
      <h2>Espaces les plus rentables</h2>
      <p class="module-meta"><?= module_h($period['label']) ?></p>
      <?php if ($resources === []): ?><p class="module-empty">Aucun espace.</p><?php else: ?>
        <div class="module-table-wrap"><table class="module-table">
          <thead><tr><th>Espace</th><th class="num">Confirmées</th><th class="num">Heures</th><th class="num">CA</th></tr></thead>
          <tbody><?php foreach ($resources as $resource): ?>
            <tr><td><?= module_h($resource['name']) ?>
                <span class="analytics-inline-bar" style="width: <?= round((float)$resource['revenue'] * 100 / $maxResourceRevenue, 1) ?>%" aria-hidden="true"></span></td>
              <td class="num"><?= (int)$resource['confirmed'] ?></td>
              <td class="num"><?= module_h(number_format((int)$resource['booked_minutes'] / 60, 1, ',', ' ')) ?></td>
              <td class="num"><?= module_h(module_format_money((string)$resource['revenue'], $currency)) ?></td></tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </section>
  </div>

  <section class="module-card">
    <h2>Visites du site</h2>
    <?php if ($visits === null): ?>
      <p class="module-meta">Aucune visite enregistrée sur cette période. Le suivi se branche en ajoutant un appel à
        <code>analytics_track_visit()</code> dans <code>site.php</code> (voir le README du module).</p>
    <?php else: ?>
      <div class="module-grid">
        <div class="module-kpi"><span>Visites</span><strong><?= $visits['visits'] ?></strong></div>
        <?php if ($visits['unique'] > 0): ?><div class="module-kpi"><span>Visiteurs uniques (par jour)</span><strong><?= $visits['unique'] ?></strong></div><?php endif; ?>
        <div class="module-kpi"><span>Sur mobile</span><strong><?= round($visits['mobile'] * 100 / $visits['visits']) ?> %</strong></div>
        <div class="module-kpi"><span>Taux de conversion</span><strong><?= module_h(number_format(($kpis['confirmed'] + $kpis['pending']) * 100 / $visits['visits'], 1, ',', '')) ?> %</strong><small>réservations / visites</small></div>
      </div>
    <?php endif; ?>
  </section>
<?php endif;
module_page_end();
