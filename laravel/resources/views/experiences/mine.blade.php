@extends('layouts.module')

@section('content')
@if ($bookings === [])
  <section class="module-card">{!! module_empty_state('compass', 'Aucune activité réservée', 'Un cours de tajine ou une nuit au désert ?', ['Cours et excursions', route('experiences.browse')]) !!}</section>
@else
  <section class="module-card">
    <ul class="module-list">
      @foreach ($bookings as $i => $r)@php
$cancelled = $r['status'] === 'cancelled';
          [$label, $tone] = $cancelled ? [$r['cancelled_by'] === 'business' ? 'Séance annulée' : 'Annulée', 'off'] : ($r['starts_at'] > $now ? ['Confirmée', 'ok'] : ['Terminée', 'info']);
          $canCancel = !$cancelled && $r['starts_at'] >= $limit;
@endphp
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon(EXP_KINDS[$r['kind']][1]) !!}</span>
          <div>
            <div class="module-spread"><strong>{{ $r['title'] }}</strong>{!! module_status($label, $tone) !!}</div>
            <p class="module-meta">{{ $r['display_name'] }} · {!! module_icon('calendar') !!} {{ module_format_datetime($r['starts_at'], (string)$r['time_zone']) }} · {{ exp_duration((int)$r['duration_minutes']) }}</p>
            @if ($r['meeting_point'] && !$cancelled)<p class="module-meta">{!! module_icon('location') !!} Rendez-vous : {{ $r['meeting_point'] }}</p>@endif
            <p><strong>{{ module_format_money((string)$r['total_price'], (string)$r['currency']) }}</strong> <span class="module-meta">· {{ (int)$r['participants'] }} pers.</span></p>
            {!! invoice_button('experience_bookings', $r) !!}
            @if ($canCancel)
              <form method="post" class="module-actions" data-confirm="Annuler cette réservation ?">@csrf<input type="hidden" name="booking" value="{{ $r['public_id'] }}">
                <button class="module-button module-button-small module-button-light" type="submit">{!! module_icon('close') !!}Annuler</button></form>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  </section>
@endif
@endsection
