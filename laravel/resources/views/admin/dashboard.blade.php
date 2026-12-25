@extends('layouts.module')

@section('content')
@php
    $now = $overview['now']; $before = $overview['before'];
    $delta = static fn(string $key): string => analytics_delta_html(analytics_change($now[$key], $before[$key]));
    $lostRate = static fn(array $t): ?float => $t['orders'] > 0 ? round($t['lost'] * 100 / $t['orders'], 1) : null;
    $states = $overview['states'];
    $bars = static fn(string $key, callable $detail): array => array_map(static fn(array $m): array => ['label' => $m['label'], 'value' => (float)$m[$key], 'detail' => $detail($m)], $monthly);
    $maxService = max(1.0, ...array_map(static fn($s) => (float)$s['revenue'], $services ?: [['revenue' => 0]]));
    $maxCity = max(1, ...array_map(static fn($c) => (int)$c['businesses'], $cities ?: [['businesses' => 0]]));
@endphp

  @if (($states['pending'] ?? 0) > 0)
    <a class="module-card admin-todo" href="{{ route('admin.index') }}">{!! module_icon('inbox') !!}
      <span><strong>{{ $states['pending'] }} {{ $states['pending'] > 1 ? 'entreprises attendent' : 'entreprise attend' }} votre réponse</strong><small>Vérifiez les documents, puis approuvez ou demandez des corrections.</small></span>{!! module_icon('arrow-right') !!}</a>
  @endif

  @if (($complaints['new'] ?? 0) > 0)
    <a class="module-card admin-todo" href="{{ route('admin.complaints') }}">{!! module_icon('message') !!}
      <span><strong>{{ $complaints['new'] }} {{ $complaints['new'] > 1 ? 'nouvelles réclamations' : 'nouvelle réclamation' }}</strong><small>Lisez le problème et répondez.</small></span>{!! module_icon('arrow-right') !!}</a>
  @endif

  <section class="module-grid" aria-label="Indicateurs clés">
    {!! module_kpi('Montant des commandes confirmées', number_format($now['revenue'], 0, ',', ' ') . ' MAD', 'chart', $delta('revenue'), $now['revenue'], 0) !!}
    {!! module_kpi('Commandes reçues', (string)(int)$now['orders'], 'cart', $delta('orders') . '<br>' . (int)$now['done'] . ' confirmée(s)', $now['orders'], 3) !!}
    {!! module_kpi('Utilisateurs', (string)(int)$overview['users']['total'], 'users', '+' . (int)$overview['users']['recent'] . ' sur la période', $overview['users']['total'], 1) !!}
    {!! module_kpi('Taux d’utilisation', $usage['rate'] === null ? '—' : number_format($usage['rate'], 1, ',', '') . ' %', 'gauge', $usage['active'] . ' personne(s) active(s) sur ' . $usage['accounts'], $usage['rate'], 0) !!}
    {!! module_kpi('Visites', (string)$usage['visits'], 'eye', $usage['pages'] . ' page(s) vue(s)', (float)$usage['visits'], 3) !!}
    {!! module_kpi('Entreprises', (string)(int)$overview['businesses']['total'], 'building', ($states['online'] ?? 0) . ' en ligne · +' . (int)$overview['businesses']['recent'] . ' sur la période', $overview['businesses']['total'], 2) !!}
    {!! module_kpi('Clients qui ont commandé', (string)(int)$now['clients'], 'user', $delta('clients'), $now['clients'], 0) !!}
    {!! module_kpi('En attente de réponse', (string)$overview['waiting'], 'clock', 'commandes à confirmer par les entreprises', (float)$overview['waiting'], 3) !!}
    {!! module_kpi('Refusées ou annulées', $lostRate($now) === null ? '—' : number_format($lostRate($now), 1, ',', '') . ' %', 'alert',
        $lostRate($now) === null || $lostRate($before) === null ? 'Pas de comparaison possible' : analytics_delta_html(round($lostRate($now) - $lostRate($before), 1), false, ' pt'), $lostRate($now), 1) !!}
    {!! module_kpi('Réclamations', (string)array_sum($complaints), 'message', ($complaints['new'] ?? 0) . ' nouvelle(s) · ' . ($complaints['resolved'] ?? 0) . ' résolue(s)', (float)array_sum($complaints), 1) !!}
    {!! module_kpi('Note moyenne', $overview['reviews']['count'] > 0 ? number_format($overview['reviews']['average'], 1, ',', '') . ' / 5' : '—', 'star', $overview['reviews']['count'] > 0 ? (int)$overview['reviews']['count'] . ' avis' : 'Aucun avis', null, 2) !!}
  </section>

  <div class="module-two">
    @foreach ([['Inscription des entreprises', 'building', ADMIN_BUSINESS_STATES, $states, 'admin.businesses'], ['État des comptes', 'users', ADMIN_USER_STATES, $overview['accounts'], 'admin.users']] as [$heading, $headIcon, $labels, $totals, $target])
    <section class="module-card"><h2>{!! module_icon($headIcon) !!}{{ $heading }}</h2>
      <ul class="admin-states">@foreach ($labels as $key => $label)<li><a href="{{ route($target) }}?etat={{ $key }}">{!! admin_badge($labels, $key) !!}<strong>{{ $totals[$key] ?? 0 }}</strong></a></li>@endforeach</ul></section>
    @endforeach
  </div>

  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('chart') !!}Montant des commandes confirmées</h2><p class="module-meta">12 derniers mois, tous les services</p></div></div>
    @if (array_sum(array_column($monthly, 'orders')) === 0)
      {!! module_empty_state('chart', 'Pas encore de commande confirmée', 'Le graphique se remplira dès la première commande.') !!}
    @else
      {!! analytics_column_chart($bars('revenue', static fn($m) => module_format_money($m['revenue'], 'MAD') . ' · ' . $m['orders'] . ' commande(s)'), 'Montant des commandes confirmées par mois', 'Montants en dirhams, par mois de commande') !!}
    @endif
    <details><summary>Voir les données en tableau</summary>
      <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Mois</th><th class="num">Commandes confirmées</th><th class="num">Montant</th><th class="num">Nouveaux utilisateurs</th><th class="num">Nouvelles entreprises</th></tr></thead><tbody>
        @foreach ($monthly as $m)<tr><td>{{ $m['label'] }}</td><td class="num">{{ $m['orders'] }}</td><td class="num">{{ module_format_money($m['revenue'], 'MAD') }}</td><td class="num">{{ $m['users'] }}</td><td class="num">{{ $m['businesses'] }}</td></tr>@endforeach
      </tbody></table></div></details>
  </section>

  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('sparkle') !!}Chaque service</h2><p class="module-meta">{{ $period['label'] }}</p></div></div>
    <div class="module-table-wrap"><table class="module-table">
      <thead><tr><th>Service</th><th class="num">Entreprises</th><th class="num">Commandes</th><th class="num">Confirmées</th><th class="num">Montant</th></tr></thead>
      <tbody>@foreach ($services as $service)
        <tr><td><span class="analytics-resource"><a href="{{ route('admin.businesses') }}?service={{ $service['type_key'] }}"><strong>{{ $service['name'] }}</strong></a>{!! module_meter((float)$service['revenue'] * 100 / $maxService) !!}</span></td>
          <td class="num">{{ (int)$service['businesses'] }}</td><td class="num">{{ (int)$service['orders'] }}</td><td class="num">{{ (int)$service['done'] }}</td><td class="num">{{ module_format_money($service['revenue'], 'MAD') }}</td></tr>
      @endforeach</tbody></table></div>
  </section>

  <div class="module-two">
    <section class="module-card">
      <div class="module-card-head"><div><h2>{!! module_icon('star') !!}Entreprises les plus actives</h2><p class="module-meta">{{ $period['label'] }}</p></div></div>
      @if ($top === []){!! module_empty_state('building', 'Aucune commande confirmée', 'Choisissez une période plus longue.') !!}@else
      <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Entreprise</th><th class="num">Confirmées</th><th class="num">Montant</th></tr></thead><tbody>
        @foreach ($top as $b)<tr><td><strong>{{ $b['display_name'] }}</strong><br><span class="module-meta">{{ $b['service'] }} · {{ $b['city'] }}</span></td><td class="num">{{ (int)$b['done'] }}</td><td class="num">{{ module_format_money($b['revenue'], 'MAD') }}</td></tr>@endforeach
      </tbody></table></div>@endif
    </section>
    <section class="module-card">
      <div class="module-card-head"><div><h2>{!! module_icon('location') !!}Villes des entreprises</h2><p class="module-meta">Aujourd’hui</p></div></div>
      <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Ville</th><th class="num">Entreprises</th></tr></thead><tbody>
        @foreach ($cities as $c)<tr><td><span class="analytics-resource"><strong>{{ $c['city'] }}</strong>{!! module_meter((int)$c['businesses'] * 100 / $maxCity) !!}</span></td><td class="num">{{ (int)$c['businesses'] }}</td></tr>@endforeach
      </tbody></table></div>
    </section>
  </div>

  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('eye') !!}Utilisation de la plateforme</h2><p class="module-meta">Visites par jour, 30 derniers jours</p></div></div>
    @if (array_sum(array_column($daily, 'visits')) === 0){!! module_empty_state('eye', 'Pas encore de visite comptée', 'Le comptage commence avec cette version.') !!}@else
      {!! analytics_column_chart(array_map(static fn($d, $i) => ['label' => $i % 3 === 2 ? $d['label'] : '', 'value' => (float)$d['visits'],
          'detail' => $d['label'] . ' : ' . $d['visits'] . ' visite(s), ' . $d['users'] . ' personne(s) connectée(s), ' . $d['pages'] . ' page(s)'], $daily, array_keys($daily)), 'Visites par jour', 'Une visite = une personne dans une journée, connectée ou non') !!}
    @endif
  </section>

  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('clock') !!}Quand les clients commandent</h2><p class="module-meta">Heure du Maroc · {{ $period['label'] }}</p></div></div>
    {!! analytics_heatmap($peaks) !!}
  </section>

  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('users') !!}Nouveaux utilisateurs</h2><p class="module-meta">12 derniers mois</p></div></div>
    {!! analytics_column_chart($bars('users', static fn($m) => $m['users'] . ' inscription(s)'), 'Nouveaux utilisateurs par mois', 'Comptes créés par mois') !!}
  </section>

  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('cart') !!}Dernières commandes</h2></div><a class="module-button module-button-small module-button-light" href="{{ route('admin.orders') }}">Tout voir{!! module_icon('arrow-right') !!}</a></div>
    @include('admin.orders-table', ['rows' => $latest])
  </section>
@endsection
