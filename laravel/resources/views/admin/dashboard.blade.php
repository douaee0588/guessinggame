@extends('layouts.module')

@section('content')
@php
    $now = $overview['now']; $before = $overview['before'];
    $delta = static fn(string $key): string => analytics_delta_html(analytics_change($now[$key], $before[$key]));
    $complaintTotal = array_sum($complaints);
    $slice = static fn(array $labels, array $totals, array $colors, ?string $target, string $key = 'etat'): array => array_map(static fn(string $k): array => ['label' => $labels[$k], 'value' => (int)($totals[$k] ?? 0), 'color' => $colors[$k]]
        + ($target ? ['href' => route($target) . '?' . $key . '=' . $k] : []), array_keys($labels));
    $orderTotals = ['done' => $now['done'], 'pending' => $now['pending'], 'lost' => $now['lost']];
    $states = $overview['states'];
    $online = (int)($states['online'] ?? 0);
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

  @if ($sampleCount > 0)
    <div class="module-flash module-flash-info" role="note">{!! module_icon('sparkle') !!}<span>
      @if ($samples)Les {{ $sampleCount }} commandes d’exemple créées à l’installation sont comptées. <a href="?period={{ $period['key'] }}">Voir seulement les vraies commandes</a>
      @else Seules les vraies commandes sont comptées. Les {{ $sampleCount }} commandes d’exemple créées à l’installation sont mises de côté. <a href="?period={{ $period['key'] }}&amp;exemples=1">Les ajouter</a>@endif</span></div>
  @endif

  <header class="stat-title"><h2>1. L’essentiel</h2><p class="module-meta">{{ $period['label'] }}, comparés à la période d’avant</p></header>
  <section class="module-grid" aria-label="Indicateurs clés">
    {!! module_kpi('Visiteurs', (string)$funnel['visitors'], 'eye', 'personnes différentes · ' . $usage['pages'] . ' page(s) vue(s)', (float)$funnel['visitors'], 3) !!}
    {!! module_kpi('Comptes', (string)(int)$overview['users']['total'], 'users', '+' . (int)$overview['users']['recent'] . ' sur la période', $overview['users']['total'], 1) !!}
    {!! module_kpi('Commandes reçues', (string)(int)$now['orders'], 'cart', $delta('orders'), $now['orders'], 0) !!}
    {!! module_kpi('Montant confirmé', number_format($now['revenue'], 0, ',', ' ') . ' MAD', 'chart', $delta('revenue'), $now['revenue'], 2) !!}
  </section>

  <header class="stat-title"><h2>2. Du visiteur à l’acheteur</h2><p class="module-meta">Des personnes différentes, {{ mb_strtolower($period['label']) }}. Chaque pourcentage = la ligne ÷ les {{ $funnel['visitors'] }} visiteurs.</p></header>
  <section class="module-card"><ol class="stat-steps">
    @foreach (['Ont visité la plateforme' => 'visitors', 'Étaient connectés à un compte' => 'members', 'Ont commandé ou réservé' => 'ordered', 'Ont une commande confirmée' => 'buyers'] as $label => $key)
      <li><div><span>{{ $label }}</span><span><strong>{{ $funnel[$key] }}</strong> · {{ analytics_percent($funnel[$key], $funnel['visitors']) }}</span></div>
        <span class="stat-bar"><i style="width:{{ $funnel['visitors'] > 0 ? round($funnel[$key] * 100 / $funnel['visitors'], 1) : 0 }}%"></i></span></li>
    @endforeach
  </ol></section>

  <header class="stat-title"><h2>3. Les pourcentages</h2><p class="module-meta">Le calcul est écrit sous chaque chiffre.</p></header>
  <section class="module-grid" aria-label="Pourcentages">
    {!! module_kpi('Taux d’utilisation', analytics_percent($usage['active'], $usage['accounts']), 'gauge', $usage['active'] . ' comptes actifs ÷ ' . $usage['accounts'] . ' comptes', null, 0) !!}
    {!! module_kpi('Commandes confirmées', analytics_percent($now['done'], $now['orders']), 'check', (int)$now['done'] . ' confirmées ÷ ' . (int)$now['orders'] . ' reçues', null, 2) !!}
    {!! module_kpi('Refusées ou annulées', analytics_percent($now['lost'], $now['orders']), 'alert', (int)$now['lost'] . ' perdues ÷ ' . (int)$now['orders'] . ' reçues', null, 3) !!}
    {!! module_kpi('Panier moyen', $now['done'] > 0 ? number_format($now['revenue'] / $now['done'], 0, ',', ' ') . ' MAD' : '—', 'tag', number_format($now['revenue'], 0, ',', ' ') . ' MAD ÷ ' . (int)$now['done'] . ' commandes confirmées', null, 1) !!}
    {!! module_kpi('Entreprises en ligne', analytics_percent($online, $overview['businesses']['total']), 'building', $online . ' en ligne ÷ ' . (int)$overview['businesses']['total'] . ' inscrites', null, 2) !!}
    {!! module_kpi('Réclamations résolues', analytics_percent($complaints['resolved'] ?? 0, $complaintTotal), 'message', ($complaints['resolved'] ?? 0) . ' résolue(s) ÷ ' . $complaintTotal . ' reçue(s)', null, 1) !!}
    {!! module_kpi('Note moyenne', $overview['reviews']['count'] > 0 ? number_format($overview['reviews']['average'], 1, ',', '') . ' / 5' : '—', 'star', $overview['reviews']['count'] > 0 ? 'moyenne de ' . (int)$overview['reviews']['count'] . ' avis' : 'aucun avis', null, 0) !!}
    {!! module_kpi('À confirmer', (string)$overview['waiting'], 'clock', 'commandes qui attendent une entreprise', null, 3) !!}
  </section>

  <header class="stat-title"><h2>4. La répartition</h2><p class="module-meta">Cliquez sur une ligne pour voir la liste.</p></header>
  <div class="module-two">
    <section class="module-card"><h2>{!! module_icon('cart') !!}Commandes</h2>
      {!! analytics_donut($slice(ADMIN_ORDER_STATES, $orderTotals, ['done' => 'state-good', 'pending' => 'state-wait', 'lost' => 'state-bad'], null), 'Commandes par état', 'commandes') !!}
      <p class="module-meta">{{ $period['label'] }}</p></section>
    <section class="module-card"><h2>{!! module_icon('users') !!}Qui utilise SYNKRA</h2>
      {!! analytics_donut($slice(ADMIN_USER_ROLES, $roles, ['client' => 'part-1', 'business_owner' => 'part-2', 'synkra_admin' => 'part-3'], null), 'Comptes par rôle', 'comptes') !!}
      <p class="module-meta">Une personne compte une seule fois.</p></section>
    <section class="module-card"><h2>{!! module_icon('building') !!}Inscription des entreprises</h2>
      {!! analytics_donut($slice(ADMIN_BUSINESS_STATES, $states, ['online' => 'state-good', 'offline' => 'part-1', 'pending' => 'state-wait', 'rejected' => 'part-2', 'draft' => 'state-idle', 'suspended' => 'state-bad', 'archived' => 'state-idle'], 'admin.businesses'), 'Entreprises par état', 'entreprises') !!}</section>
    <section class="module-card"><h2>{!! module_icon('user') !!}État des comptes</h2>
      {!! analytics_donut($slice(ADMIN_USER_STATES, $overview['accounts'], ['active' => 'state-good', 'pending' => 'state-wait', 'suspended' => 'state-bad', 'deleted' => 'state-idle'], 'admin.users'), 'Comptes par état', 'comptes') !!}</section>
  </div>

  <header class="stat-title"><h2>5. Les services et les villes</h2></header>
  <section class="module-card">
    <div class="module-card-head"><div><h2>{!! module_icon('sparkle') !!}Chaque service</h2><p class="module-meta">{{ $period['label'] }} · part = montant du service ÷ montant total</p></div></div>
    <div class="module-table-wrap"><table class="module-table">
      <thead><tr><th>Service</th><th class="num">Entreprises</th><th class="num">Commandes</th><th class="num">Confirmées</th><th class="num">Montant</th><th class="num">Part</th></tr></thead>
      <tbody>@foreach ($services as $service)
        <tr><td><span class="analytics-resource"><a href="{{ route('admin.businesses') }}?service={{ $service['type_key'] }}"><strong>{{ $service['name'] }}</strong></a>{!! module_meter((float)$service['revenue'] * 100 / $maxService) !!}</span></td>
          <td class="num">{{ (int)$service['businesses'] }}</td><td class="num">{{ (int)$service['orders'] }}</td><td class="num">{{ (int)$service['done'] }}</td><td class="num">{{ module_format_money($service['revenue'], 'MAD') }}</td><td class="num">{{ analytics_percent((float)$service['revenue'], $now['revenue']) }}</td></tr>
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
      <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Ville</th><th class="num">Entreprises</th><th class="num">Part</th></tr></thead><tbody>
        @foreach ($cities as $c)<tr><td><span class="analytics-resource"><strong>{{ $c['city'] }}</strong>{!! module_meter((int)$c['businesses'] * 100 / $maxCity) !!}</span></td><td class="num">{{ (int)$c['businesses'] }}</td><td class="num">{{ analytics_percent((int)$c['businesses'], $overview['businesses']['total']) }}</td></tr>@endforeach
      </tbody></table></div>
    </section>
  </div>

  <header class="stat-title"><h2>6. L’évolution</h2></header>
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
