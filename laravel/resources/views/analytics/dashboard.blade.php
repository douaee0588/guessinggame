@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise à analyser dans le menu.') !!}</section>
@else
@php
    $timeZoneQuery = $db->prepare('SELECT time_zone FROM businesses WHERE id = ?');
    $timeZoneQuery->execute([$business['id']]);
    $timeZone = (string)($timeZoneQuery->fetchColumn() ?: 'UTC');
    $currency = analytics_currency($db, $business['id']);
    $kpis = analytics_kpis($db, $business['id'], $period, $currency);
    $monthly = analytics_monthly($db, $business['id'], $currency);
    $peaks = analytics_peak_hours($db, $business['id'], $timeZone, $period);
    $resources = analytics_top_resources($db, $business['id'], $period, $currency);
    $people = business_people($db, $business['id'], $period['from'], $period['to']);
    $before = business_people($db, $business['id'], $period['previous_from'], $period['from']);
    $daily = business_daily_visits($db, $business['id']);
    $hours = isset($resources[0]['booked_minutes']);
    $maxResourceRevenue = max(1.0, ...array_map(static fn($r) => (float)$r['revenue'], $resources ?: [['revenue' => 0]]));
@endphp
  <section class="module-grid" aria-label="Indicateurs clés">
    {!! module_kpi('Chiffre d’affaires confirmé', module_format_money($kpis['revenue'], $currency), 'chart',
        analytics_delta_html(analytics_change($kpis['revenue'], $kpis['revenue_previous'])), (float)$kpis['revenue'], 0) !!}
    {!! module_kpi('Commandes confirmées', (string)$kpis['confirmed'], 'calendar',
        analytics_delta_html(analytics_change($kpis['confirmed'], $kpis['confirmed_previous'])) . ($kpis['pending'] > 0 ? '<br>' . $kpis['pending'] . ' en attente de réponse' : ''),
        (float)$kpis['confirmed'], 3) !!}
    {!! module_kpi('Panier moyen', $kpis['average_basket'] === null ? '—' : module_format_money($kpis['average_basket'], $currency), 'tag',
        module_h($kpis['customers'] . ' client(s) dont ' . $kpis['new_customers'] . ' nouveau(x)'), $kpis['average_basket'] === null ? null : (float)$kpis['average_basket'], 2) !!}
    {!! module_kpi('Refusées ou annulées', $kpis['cancellation_rate'] === null ? '—' : number_format($kpis['cancellation_rate'], 1, ',', '') . ' %', 'alert',
        $kpis['cancellation_rate'] === null || $kpis['cancellation_rate_previous'] === null ? 'Pas de comparaison possible'
            : analytics_delta_html(round($kpis['cancellation_rate'] - $kpis['cancellation_rate_previous'], 1), false, ' pt'),
        $kpis['cancellation_rate'], 1) !!}
    @if ($kpis['rating'] !== null || $kpis['favorites'] !== null)
      {!! module_kpi('Note moyenne', $kpis['rating'] ? number_format($kpis['rating']['average'], 1, ',', '') . ' / 5' : '—', 'star',
          module_h(($kpis['rating'] ? $kpis['rating']['count'] . ' avis' : 'Aucun avis') . ($kpis['favorites'] !== null ? ' · ' . $kpis['favorites'] . ' en favori' : '')),
          $kpis['rating'] ? (float)$kpis['rating']['average'] : null, 0) !!}
    @endif
  </section>

  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('users') !!}Vos clients</h2><p class="module-meta">{{ $period['label'] }}</p></div>
      <a class="module-button module-button-small module-button-light" href="{{ route('crm.customers') }}?business={{ rawurlencode($business['public_id']) }}">Voir mes clients{!! module_icon('arrow') !!}</a></div>
    <div class="module-grid">
      {!! module_kpi('Ont visité', (string)$people['visitors'], 'eye', analytics_delta_html(analytics_change($people['visitors'], $before['visitors'])), (float)$people['visitors'], 0) !!}
      {!! module_kpi('Ont acheté', (string)$people['buyers'], 'cart', analytics_delta_html(analytics_change($people['buyers'], $before['buyers'])), (float)$people['buyers'], 3) !!}
      {!! module_kpi('Visiteurs devenus acheteurs', $people['rate'] === null ? '—' : number_format($people['rate'], 1, ',', '') . ' %', 'chart', 'acheteurs / visiteurs', $people['rate'], 1) !!}
      {!! module_kpi('Clients fidèles', (string)$people['loyal'], 'heart', '2 achats ou plus sur la période', (float)$people['loyal'], 2) !!}
    </div>
    <h3>État des commandes</h3>
    {!! analytics_donut([['label' => 'Confirmées', 'value' => $kpis['confirmed'], 'color' => 'state-good'], ['label' => 'En attente', 'value' => $kpis['pending'], 'color' => 'state-wait'], ['label' => 'Refusées ou annulées', 'value' => $kpis['cancelled'], 'color' => 'state-bad']], 'Commandes par état', 'commandes') !!}
    <h3>Visites par jour</h3>
    @if (array_sum(array_column($daily, 'visits')) === 0)
      {!! module_empty_state('eye', 'Pas encore de visite comptée', 'Le comptage commence avec cette version. Vos propres visites ne comptent pas.') !!}
    @else
      {!! analytics_column_chart(array_map(static fn($d, $i) => ['label' => $i % 3 === 2 ? $d['label'] : '', 'value' => (float)$d['visits'],
          'detail' => $d['label'] . ' : ' . $d['visits'] . ' visite(s), ' . $d['members'] . ' personne(s) connectée(s), ' . $d['pages'] . ' page(s)'], $daily, array_keys($daily)), 'Visites par jour', '30 derniers jours, une visite = une personne dans une journée') !!}
    @endif
  </section>

  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('chart') !!}Chiffre d’affaires confirmé</h2><p class="module-meta">12 derniers mois</p></div></div>
    @if (array_sum(array_column($monthly, 'revenue')) <= 0)
      {!! module_empty_state('chart', 'Pas encore de chiffre d’affaires', 'Le graphique se remplira dès la première commande confirmée.') !!}
    @else
@php
    echo analytics_column_chart(array_map(static fn(array $m): array => ['label' => $m['label'], 'value' => $m['revenue'],
            'detail' => module_format_money($m['revenue'], $currency) . ' · ' . $m['reservations'] . ' commande(s)'], $monthly),
            'Chiffre d’affaires confirmé par mois', 'Montants en ' . $currency . ', par mois de commande');
@endphp
      <details><summary>Voir les données en tableau</summary>
        <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Mois</th><th class="num">Commandes confirmées</th><th class="num">Chiffre d’affaires</th></tr></thead><tbody>
          @foreach ($monthly as $m)<tr><td>{{ $m['label'] }}</td><td class="num">{!! $m['reservations'] !!}</td><td class="num">{{ module_format_money($m['revenue'], $currency) }}</td></tr>@endforeach
        </tbody></table></div></details>
    @endif
  </section>

  <div class="module-two">
    <section class="module-card">
      <div class="module-card-head"><div><h2>{!! module_icon('clock') !!}Quand vos clients commandent</h2>
        <p class="module-meta">Heure de la commande ({{ $timeZone }}) · {{ $period['label'] }}</p></div></div>
      {!! analytics_heatmap($peaks) !!}
    </section>

    <section class="module-card">
      <div class="module-card-head"><div><h2>{!! module_icon('star') !!}Ce qui se vend le mieux</h2><p class="module-meta">{{ $period['label'] }}</p></div></div>
      @if ($resources === []){!! module_empty_state('star', 'Pas encore de vente', 'Vos meilleures ventes apparaîtront ici.') !!}@else
        <div class="module-table-wrap"><table class="module-table">
          <thead><tr><th>Nom</th><th class="num">Confirmées</th>@if ($hours)<th class="num">Heures</th>@endif<th class="num">CA</th></tr></thead>
          <tbody>@foreach ($resources as $resource)
            <tr><td><span class="analytics-resource"><strong>{{ $resource['name'] }}</strong>
                {!! module_meter((float)$resource['revenue'] * 100 / $maxResourceRevenue) !!}</span></td>
              <td class="num">{{ (int)$resource['confirmed'] }}</td>
              @if ($hours)<td class="num">{{ number_format((int)$resource['booked_minutes'] / 60, 1, ',', ' ') }}</td>@endif
              <td class="num">{{ module_format_money((string)$resource['revenue'], $currency) }}</td></tr>
          @endforeach</tbody>
        </table></div>
      @endif
    </section>
  </div>
@endif
@endsection
