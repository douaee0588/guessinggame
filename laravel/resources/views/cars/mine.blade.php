@extends('layouts.module')

@section('content')
@if ($bookings === [])
  <section class="module-card">{!! module_empty_state('car', 'Aucune location pour l’instant', 'Trouvez une voiture libre sur vos dates en quelques secondes.', ['Chercher une voiture', route('cars.search')]) !!}</section>
@else
  <section class="module-card">
    <ul class="module-list">
      @foreach ($bookings as $i => $r)@php
[$statusLabel, $tone] = CAR_BOOKING_STATUS[$r['status']];
          $canCancel = $r['status'] === 'pending' || ($r['status'] === 'confirmed' && $r['pickup_at'] > $limit);
@endphp
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon('car') !!}</span>
          <div>
            <div class="module-spread"><strong>{{ trim($r['brand'] . ' ' . $r['model']) }} {!! car_color_html($r) !!}</strong>{!! module_status($statusLabel, $tone) !!}</div>
            <p class="module-meta">{{ $r['display_name'] }} · {{ CAR_PLACES[$r['pickup_place']][0] }}</p>
            <p class="module-meta">{{ module_format_datetime($r['pickup_at'], (string)$r['time_zone']) }} → {{ module_format_datetime($r['return_at'], (string)$r['time_zone']) }} · {{ (int)$r['rental_days'] }} jour(s)</p>
            <p><strong>{{ module_format_money((string)$r['total_price'], (string)$r['currency']) }}</strong>
              <span class="module-meta">· caution {{ module_format_money((string)$r['deposit_amount'], (string)$r['currency']) }}</span></p>
            @if ($r['agency_note'])<p class="module-note">{!! module_icon('message') !!}{{ $r['agency_note'] }}</p>@endif
            {!! car_steps_html((string)$r['status']) !!}
            {!! invoice_button('car_rental_bookings', $r) !!}
            @if ($canCancel)
              <form method="post" class="module-actions">@csrf<input type="hidden" name="booking" value="{{ $r['public_id'] }}">
                <button class="module-button module-button-small module-button-light" type="submit">{!! module_icon('close') !!}Annuler</button></form>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  </section>
@endif
@endsection
