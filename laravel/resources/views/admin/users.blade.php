@extends('layouts.module')

@section('content')
  <section class="module-card">
    @include('admin.filters', ['placeholder' => 'Nom, e-mail ou téléphone', 'one' => 'utilisateur', 'many' => 'utilisateurs',
        'selects' => ['role' => ['Rôle', 'Tous les rôles', ADMIN_USER_ROLES], 'etat' => ['État', 'Tous les états', ADMIN_USER_STATES]]])
    @if ($rows === []){!! module_empty_state('users', 'Aucun utilisateur', 'Rien ne correspond à votre recherche.') !!}@else
    <div class="module-table-wrap"><table class="module-table">
      <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Inscription</th><th>Dernière connexion</th><th>État</th><th class="num">Commandes</th></tr></thead>
      <tbody>@foreach ($rows as $u)
        <tr><td><a href="{{ route('admin.user', $u['public_id']) }}"><strong>{{ $u['first_name'] . ' ' . $u['last_name'] }}</strong></a><br><span class="module-meta">{{ $u['email'] }}{{ $u['phone'] ? ' · ' . $u['phone'] : '' }}</span></td>
          <td>{{ implode(', ', array_map(static fn($r) => ['client' => 'Client', 'business_owner' => 'Professionnel', 'synkra_admin' => 'Administrateur'][$r] ?? $r, array_filter(explode(',', (string)$u['roles'])))) ?: '—' }}</td>
          <td>{{ module_format_datetime($u['created_at'], 'Africa/Casablanca', false) }}</td>
          <td>{{ $u['last_login_at'] ? module_format_datetime($u['last_login_at']) : 'Jamais' }}</td>
          <td>{!! admin_badge(ADMIN_USER_STATES, $u['status']) !!}</td><td class="num">{{ (int)$u['orders'] }}</td></tr>
      @endforeach</tbody></table></div>
    @endif
    @php module_pagination($page, $total, 25, array_filter($filters)); @endphp
  </section>
@endsection
