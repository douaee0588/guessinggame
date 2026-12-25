@extends('layouts.module')

@section('content')
  @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
  <section class="module-grid" aria-label="Chiffres depuis l’inscription">
    {!! module_kpi('Montant confirmé', number_format((float)$totals['revenue'], 0, ',', ' ') . ' MAD', 'chart', 'depuis l’inscription', null, 0) !!}
    {!! module_kpi('Commandes', (string)$totals['orders'], 'cart', (int)$totals['done'] . ' confirmée(s) · ' . (int)$totals['lost'] . ' refusée(s) ou annulée(s)', null, 3) !!}
    {!! module_kpi('Clients', (string)$totals['clients'], 'users', 'personne(s) différente(s)', null, 1) !!}
  </section>
  <section class="module-card">
    <div class="module-card-head"><h2>{!! module_icon('building') !!}Informations légales</h2>{!! admin_badge(ADMIN_BUSINESS_STATES, $business['state']) !!}</div>
    <dl class="admin-details">
      <div><dt>Service</dt><dd>{{ $business['service'] }}</dd></div>
      <div><dt>Nom légal</dt><dd>{{ $business['legal_name'] ?: '—' }}</dd></div>
      <div><dt>Forme juridique</dt><dd>{{ $business['legal_structure'] === 'other' ? ($business['legal_structure_other'] ?: 'Autre') : (str_replace('_', ' ', (string)$business['legal_structure']) ?: '—') }}</dd></div>
      <div><dt>Registre de commerce</dt><dd>{{ $business['registration_number'] ?: '—' }}</dd></div>
      <div><dt>ICE</dt><dd>{{ $business['ice_identifier'] ?: '—' }}</dd></div>
      <div><dt>Adresse</dt><dd>{{ trim($business['address_line_1'] . ' ' . $business['city']) ?: '—' }}</dd></div>
      <div><dt>Contact</dt><dd>{{ trim($business['contact_email'] . ' ' . $business['contact_phone']) ?: '—' }}</dd></div>
      <div><dt>Propriétaire</dt><dd><a href="{{ route('admin.user', $business['owner_public_id']) }}">{{ $business['first_name'] . ' ' . $business['last_name'] }}</a><br>{{ $business['owner_email'] }}</dd></div>
      <div><dt>Inscrite le</dt><dd>{{ module_format_datetime($business['created_at'], 'Africa/Casablanca', false) }}</dd></div>
    </dl>
    <div class="module-actions">
      @php $public = $business['has_site'] ? route('site') . '?business=' . $business['public_id'] : pro_public_offers($business['type_key'], $business['public_id']); @endphp
      @if ($business['state'] === 'online' && $public)<a class="module-button module-button-small" href="{{ $public }}">{!! module_icon('external') !!}Voir sa page</a>@endif
      @if ($business['state'] === 'pending')<a class="module-button module-button-small" href="{{ route('admin.index') }}">Approuver ou demander des corrections</a>@endif
    </div>
  </section>
  @include('admin.steps')
  <section class="module-card"><h2>{!! module_icon('inbox') !!}Documents légaux</h2>@include('admin.documents', ['decide' => true])</section>
  @if ($reviews !== [])
  <section class="module-card"><h2>{!! module_icon('clock') !!}Historique du dossier</h2>
    @foreach ($reviews as $r)<p><strong>{{ ['submitted' => 'Dossier envoyé', 'approved' => 'Approuvée', 'rejected' => 'Corrections demandées'][$r['decision']] ?? $r['decision'] }}</strong> <span class="module-meta">{{ module_format_datetime($r['created_at']) }}{{ $r['first_name'] ? ' · ' . $r['first_name'] . ' ' . $r['last_name'] : '' }}</span>@if ($r['notes'])<br>{{ $r['notes'] }}@endif</p>@endforeach
  </section>
  @endif
  @include('admin.complaint-list')
  @include('admin.suspend', ['active' => $business['verification_status'] === 'approved', 'suspended' => $business['verification_status'] === 'suspended', 'effect' => 'Les clients ne verront plus cette entreprise et ne pourront plus commander.'])
@endsection
