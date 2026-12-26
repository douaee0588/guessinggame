@extends('layouts.module')

@section('content')
@if ($list === [])
  <section class="module-card">{!! module_empty_state('clock', 'Aucun rendez-vous', 'Un hammam, une séance photo ou un transfert aéroport ?', ['Prendre rendez-vous', route('appointments.browse')]) !!}</section>
@else
  <section class="module-card">
    <ul class="module-list">
      @foreach ($list as $i => $a)@php
[$label, $tone] = APPT_STATUS[$a['status']]; $vocab = appt_vocab((string)$a['type_key']);
          $canCancel = in_array($a['status'], ['pending', 'confirmed'], true) && $a['starts_at'] >= $limit;
@endphp
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon($vocab['icon']) !!}</span>
          <div>
            <div class="module-spread"><strong>{{ $a['service_name'] }}</strong>{!! module_status($label, $tone) !!}</div>
            <p class="module-meta">{{ $a['display_name'] }} · {!! module_icon('calendar') !!} {{ module_format_datetime($a['starts_at'], (string)$a['time_zone']) }}</p>
            @if ($a['pickup_address'])<p class="module-meta">{!! module_icon('location') !!} {{ $a['pickup_address'] }} → {{ $a['destination'] }}</p>{!! trip_view(auth_db(), $a) !!}@endif
            <p><strong>{{ module_format_money((string)$a['price'], (string)$a['currency']) }}</strong> <span class="module-meta">· {{ (int)$a['people'] }} pers.</span></p>
            @if ($a['business_note'])<p class="module-note">{!! module_icon('message') !!}{{ $a['business_note'] }}</p>@endif
            {!! invoice_button('appointments', $a) !!}
            @if ($canCancel)
              <form method="post" class="module-actions" data-confirm="Annuler ce rendez-vous ?">@csrf<input type="hidden" name="appointment" value="{{ $a['public_id'] }}">
                <button class="module-button module-button-small module-button-light" type="submit">{!! module_icon('close') !!}Annuler</button></form>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  </section>
@endif
@endsection
