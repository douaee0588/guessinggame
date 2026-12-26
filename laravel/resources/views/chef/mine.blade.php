@extends('layouts.module')

@section('content')
@if ($bookings === [])
  <section class="module-card">{!! module_empty_state('chef', 'Aucune réservation', 'Offrez-vous un repas de fête sans passer la journée en cuisine.', ['Trouver un chef', route('chef.book')]) !!}</section>
@else
  <section class="module-card">
    <ul class="module-list">
      @foreach ($bookings as $i => $b)@php
[$label, $tone] = CHEF_STATUS[$b['status']];
          $canCancel = $b['status'] === 'pending' || ($b['status'] === 'confirmed' && $b['event_at'] > $cancelLimit);
@endphp
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon('chef') !!}</span>
          <div>
            <div class="module-spread"><strong>{{ $b['display_name'] }}</strong>{!! module_status($label, $tone) !!}</div>
            <p class="module-meta">{{ $b['menu_title'] }} · {{ (int)$b['guests'] }} invités · {{ CHEF_OCCASIONS[$b['occasion']] }}</p>
            <p class="module-meta">{!! module_icon('calendar') !!} {{ module_format_datetime($b['event_at'], (string)$b['time_zone']) }} · {{ $b['address'] }}, {{ $b['city'] }}</p>
            <p><strong>{{ module_format_money((string)$b['total_price'], (string)$b['currency']) }}</strong></p>
            @if ($b['chef_message'])<p class="module-note">{!! module_icon('message') !!}{{ $b['chef_message'] }}</p>@endif
            {!! invoice_button('chef_bookings', $b) !!}
            @if ($canCancel)
              <form method="post" class="module-actions">@csrf<input type="hidden" name="booking" value="{{ $b['public_id'] }}">
                <button class="module-button module-button-small module-button-light" type="submit">{!! module_icon('close') !!}Annuler</button></form>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  </section>
@endif
@endsection
