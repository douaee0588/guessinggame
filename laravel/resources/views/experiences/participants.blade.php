@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre entreprise dans le menu.') !!}</section>
@else
@php
    $tz = module_business_time_zone($db, $business['id']);
    $sessions = exp_pro_sessions($db, $business['id'], $show === 'past');
    $open = array_filter($sessions, static fn($s) => $s['status'] === 'open');
    $people = array_sum(array_map(static fn($s) => (int)$s['booked'], $open));
    $seats = array_sum(array_map(static fn($s) => (int)$s['capacity'], $open));
@endphp
  @if ($show === 'upcoming')
    <div class="module-grid">
      {!! module_kpi('Séances à venir', (string)count($open), 'calendar', '', (float)count($open)) !!}
      {!! module_kpi('Participants inscrits', (string)$people, 'users', '', (float)$people, 1) !!}
      {!! module_kpi('Taux de remplissage', $seats > 0 ? round($people * 100 / $seats) . ' %' : '—', 'gauge', '', null, 2) !!}
    </div>
  @endif
  <section class="module-card">
    <div class="module-card-head">
      {!! module_segmented(['upcoming' => 'À venir', 'past' => 'Passées'], $show, static fn($k) => '?' . http_build_query(['business' => $business['public_id'], 'show' => $k]), 'Filtrer les séances') !!}
      <a class="module-button module-button-small module-button-light" href="{{ route('experiences.manage') }}?business={{ $business['public_id'] }}">{!! module_icon('plus') !!}Ajouter une séance</a>
    </div>
    @if ($sessions === [])
      {!! module_empty_state('calendar', 'Aucune séance', $show === 'upcoming' ? 'Ouvrez des séances depuis « Activités et séances ».' : 'Les séances passées apparaîtront ici.') !!}
    @else
      <ul class="module-list">
        @foreach ($sessions as $i => $s)@php $booked = (int)$s['booked']; $cap = (int)$s['capacity']; $cancelled = $s['status'] === 'cancelled'; @endphp
          <li class="module-list-item">
            <span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon(EXP_KINDS[$s['kind']][1]) !!}</span>
            <div>
              <div class="module-spread"><strong>{{ $s['title'] }}</strong>
                {!! $cancelled ? module_status('Annulée', 'off') : ($booked >= $cap ? module_status('Complète', 'ok') : module_status($booked . ' / ' . $cap . ' places', $booked > 0 ? 'info' : 'warn')) !!}</div>
              <p class="module-meta">{!! module_icon('calendar') !!} {{ module_format_datetime($s['starts_at'], $tz) }} · {{ exp_duration((int)$s['duration_minutes']) }}{!! $s['meeting_point'] ? ' · ' . module_h($s['meeting_point']) : '' !!}</p>
              @if (!$cancelled)<span class="module-meter" aria-hidden="true"><span style="--value: {!! min(100, (int)round($booked * 100 / max(1, $cap))) !!}%"></span></span>@endif
              @if ($s['bookings'] !== [])
                <ul class="module-facts">
                  @foreach ($s['bookings'] as $b)
                    <li><strong>{{ $b['first_name'] . ' ' . $b['last_name'] }}</strong> · {{ (int)$b['participants'] }} pers. · {{ $b['contact_phone'] }}@if ($b['notes'])<br><span class="module-meta">{!! module_icon('message') !!}{{ $b['notes'] }}</span>@endif</li>
                  @endforeach
                </ul>
              @endif
              @if (!$cancelled && $show === 'upcoming')
                <form method="post" class="module-actions" data-confirm="Annuler cette séance et prévenir les {{ count($s['bookings']) }} inscrit(s) ?">{!! module_form_tokens($business) !!}<input type="hidden" name="session_id" value="{{ (int)$s['id'] }}">
                  <button class="module-button module-button-small module-button-danger" type="submit">{!! module_icon('ban') !!}Annuler la séance</button></form>
              @endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endif
@endsection
