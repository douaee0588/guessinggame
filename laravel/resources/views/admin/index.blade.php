@extends('layouts.module')

@section('content')
  @if ($notice !== '')<div class="module-flash module-flash-notice" role="status">{!! module_icon('check') !!}<span>{{ $notice }}</span></div>@endif
  @if ($errors)<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
  @php $tabs = ['pending' => 'À vérifier', 'approved' => 'Approuvées', 'rejected' => 'À corriger']; foreach ($tabs as $key => $label) $tabs[$key] = $label . ' · ' . (int)($counts[$key] ?? 0); @endphp
  {!! module_segmented($tabs, $filter, static fn(string $key): string => route('admin.index') . '?status=' . $key, 'État des demandes') !!}
  @if (!$applications)
    <section class="module-card">{!! module_empty_state('check', $filter === 'pending' ? 'Aucune demande à vérifier' : 'Aucune entreprise dans cette liste') !!}</section>
  @endif
  @foreach ($applications as $app)@php $docsFor = $documents[(int)$app['id']] ?? []; @endphp
    <article class="module-card">
      <div class="module-card-head"><div><h2><a href="{{ route('admin.business', $app['public_id']) }}">{{ $app['display_name'] }}</a></h2><p class="module-meta">{{ $app['category'] }} · {{ $app['city'] }} · {{ $app['first_name'] . ' ' . $app['last_name'] }} · {{ $app['owner_email'] }}</p></div>{!! admin_badge(ADMIN_BUSINESS_STATES + ['approved' => 'Approuvée'], $app['verification_status']) !!}</div>
      <dl class="admin-details">
        <div><dt>Nom légal</dt><dd>{{ $app['legal_name'] ?: '—' }}</dd></div>
        <div><dt>Forme juridique</dt><dd>{{ $app['legal_structure'] === 'other' ? ($app['legal_structure_other'] ?: 'Autre') : (str_replace('_', ' ', (string)$app['legal_structure']) ?: '—') }}</dd></div>
        <div><dt>Registre de commerce</dt><dd>{{ $app['registration_number'] ?: '—' }}</dd></div>
        <div><dt>ICE</dt><dd>{{ $app['ice_identifier'] ?: '—' }}</dd></div>
        <div><dt>Contact</dt><dd>{{ trim(($app['contact_email'] ?? '') . ' ' . ($app['contact_phone'] ?? '')) ?: '—' }}</dd></div>
        <div><dt>Envoyée le</dt><dd>{{ $app['submitted_at'] ? module_format_datetime($app['submitted_at']) : '—' }}</dd></div>
      </dl>
      <h3>Documents</h3>
      @include('admin.documents', ['documents' => $docsFor, 'decide' => false])
      @if ($app['review_notes'])<div class="complaint-reply"><strong>Note envoyée au propriétaire</strong><p>{!! nl2br(e($app['review_notes'])) !!}</p></div>@endif
      @if ($app['verification_status'] === 'pending')
        <form class="module-form admin-decision" method="post" action="{{ route('admin.index') }}">@csrf
          <input type="hidden" name="business_public_id" value="{{ $app['public_id'] }}">
          <div><label for="notes-{{ (int)$app['id'] }}">Note pour le propriétaire <span class="module-optional">(obligatoire pour demander des corrections)</span></label><textarea id="notes-{{ (int)$app['id'] }}" name="review_notes" maxlength="2000" rows="3"></textarea></div>
          <div class="module-actions"><button class="module-button" type="submit" name="decision" value="approve">{!! module_icon('check') !!}Approuver l’entreprise</button><button class="module-button module-button-light" type="submit" name="decision" value="reject">Demander des corrections</button></div>
        </form>
      @endif
    </article>
  @endforeach
@endsection
