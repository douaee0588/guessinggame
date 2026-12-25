@extends('layouts.module')

@section('content')
  @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
  <section class="module-card">
    <div class="module-card-head"><h2>{!! module_icon('user') !!}Compte</h2>{!! admin_badge(ADMIN_USER_STATES, $person['status']) !!}</div>
    <dl class="admin-details">
      <div><dt>E-mail</dt><dd>{{ $person['email'] }}</dd></div>
      <div><dt>E-mail vérifié</dt><dd>{{ $person['email_verified_at'] ? 'Oui, le ' . module_format_datetime($person['email_verified_at'], 'Africa/Casablanca', false) : 'Non' }}</dd></div>
      <div><dt>Téléphone</dt><dd>{{ $person['phone'] ?: '—' }}</dd></div>
      <div><dt>Rôle</dt><dd>{{ implode(', ', array_map(static fn($r) => ADMIN_USER_ROLES[$r] ?? $r, $roles)) ?: '—' }}</dd></div>
      <div><dt>Inscription</dt><dd>{{ module_format_datetime($person['created_at'], 'Africa/Casablanca', false) }}</dd></div>
      <div><dt>Dernière connexion</dt><dd>{{ $person['last_login_at'] ? module_format_datetime($person['last_login_at']) : 'Jamais' }}</dd></div>
    </dl>
  </section>
  @include('admin.steps')
  @if ($businesses !== [])
  <section class="module-card"><h2>{!! module_icon('building') !!}Ses entreprises</h2>
    <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Entreprise</th><th>État</th><th class="num">Documents</th></tr></thead><tbody>
      @foreach ($businesses as $b)<tr><td><a href="{{ route('admin.business', $b['public_id']) }}"><strong>{{ $b['display_name'] }}</strong></a><br><span class="module-meta">{{ $b['service'] }} · {{ $b['city'] }}</span></td><td>{!! admin_badge(ADMIN_BUSINESS_STATES, $b['state']) !!}</td><td class="num">{{ (int)$b['documents'] }}</td></tr>@endforeach
    </tbody></table></div></section>
  @endif
  @if ($licenses !== [])
  <section class="module-card"><h2>{!! module_icon('car') !!}Permis de conduire donnés</h2>
    <div class="module-table-wrap"><table class="module-table"><thead><tr><th>Conducteur</th><th>Numéro du permis</th><th>Délivré le</th><th>Loueur</th></tr></thead><tbody>
      @foreach ($licenses as $l)<tr><td>{{ $l['driver_name'] }}</td><td>{{ $l['license_number'] ?: '—' }}</td><td>{{ $l['license_issued_on'] ? date('d/m/Y', strtotime($l['license_issued_on'])) : '—' }}</td><td>{{ $l['display_name'] }}</td></tr>@endforeach
    </tbody></table></div></section>
  @endif
  <section class="module-card"><h2>{!! module_icon('cart') !!}Ses dernières commandes</h2>@include('admin.orders-table', ['rows' => $orders])</section>
  @include('admin.complaint-list')
  @include('admin.suspend', ['active' => $person['status'] === 'active' && !in_array('synkra_admin', $roles, true), 'suspended' => $person['status'] === 'suspended', 'effect' => 'Cette personne ne pourra plus se connecter.'])
@endsection
