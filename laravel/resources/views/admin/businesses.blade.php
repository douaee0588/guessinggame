@extends('layouts.module')

@section('content')
  <section class="module-card">
    @include('admin.filters', ['placeholder' => 'Entreprise, ville, propriétaire ou e-mail', 'one' => 'entreprise', 'many' => 'entreprises',
        'selects' => ['service' => ['Service', 'Tous les services', $services], 'etat' => ['État', 'Tous les états', ADMIN_BUSINESS_STATES]]])
    @if ($rows === []){!! module_empty_state('building', 'Aucune entreprise', 'Rien ne correspond à votre recherche.') !!}@else
    <div class="module-table-wrap"><table class="module-table">
      <thead><tr><th>Entreprise</th><th>Propriétaire</th><th>Inscrite le</th><th>État</th><th class="num">Commandes confirmées</th></tr></thead>
      <tbody>@foreach ($rows as $b)
        <tr><td><a href="{{ route('admin.business', $b['public_id']) }}"><strong>{{ $b['display_name'] }}</strong></a><br><span class="module-meta">{{ $b['service'] }}{{ $b['city'] ? ' · ' . $b['city'] : '' }}</span></td>
          <td>{{ $b['first_name'] . ' ' . $b['last_name'] }}<br><span class="module-meta">{{ $b['email'] }}</span></td>
          <td>{{ module_format_datetime($b['created_at'], 'Africa/Casablanca', false) }}</td>
          <td>{!! admin_badge(ADMIN_BUSINESS_STATES, $b['state']) !!}@if ($b['steps'])<br><span class="module-meta">Dossier : {{ $b['steps'] }}</span>@endif
@if ($b['state'] === 'pending')<br><a href="{{ route('admin.index') }}">Vérifier</a>@endif</td>
          <td class="num">{{ (int)$b['done'] }}</td></tr>
      @endforeach</tbody></table></div>
    @endif
    @php module_pagination($page, $total, 25, array_filter($filters)); @endphp
  </section>
@endsection
