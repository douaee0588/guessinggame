@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre activité dans le menu.') !!}</section>
@else
@php
    $bookings = chef_bookings($db, $business['id'], $filter);
    $tz = module_business_time_zone($db, $business['id']);
    $now = gmdate('Y-m-d H:i:s');
@endphp
  <section class="module-card">
    <div class="module-card-head">
      {!! module_segmented(CHEF_FILTERS, $filter, static fn($k) => '?' . http_build_query(['business' => $business['public_id'], 'show' => $k]), 'Filtrer les demandes') !!}
      <span class="module-meta">{{ count($bookings) }} réservation(s)</span>
    </div>
    @if ($bookings === [])
      {!! module_empty_state('chef', 'Rien ici pour le moment', $filter === 'todo' ? 'Les nouvelles demandes de vos clients arriveront ici.' : 'Aucune réservation dans cette liste.') !!}
    @else
      <ul class="module-list">
        @foreach ($bookings as $b)@php [$label, $tone] = CHEF_STATUS[$b['status']]; @endphp
          <li class="module-list-item">
            {!! module_avatar($b['first_name'] . ' ' . $b['last_name']) !!}
            <div>
              <div class="module-spread"><strong>{{ $b['menu_title'] }} · {{ (int)$b['guests'] }} invités</strong>{!! module_status($label, $tone) !!}</div>
              <p class="module-meta">{!! module_icon('calendar') !!} {{ module_format_datetime($b['event_at'], $tz) }} · {{ CHEF_OCCASIONS[$b['occasion']] }}</p>
              <p class="module-meta">{!! module_icon('location') !!} {{ $b['address'] }}, {{ $b['city'] }} · {{ $b['first_name'] . ' ' . $b['last_name'] }} · {{ $b['contact_phone'] }}</p>
              @if ($b['dietary_notes'])<p class="module-note">{!! module_icon('leaf') !!}{{ $b['dietary_notes'] }}</p>@endif
              <p><strong>{{ module_format_money((string)$b['total_price'], (string)$b['currency']) }}</strong>
                <span class="module-meta">· {{ module_format_money((string)$b['price_per_guest'], (string)$b['currency']) }} × {{ (int)$b['guests'] }} + déplacement {{ module_format_money((string)$b['travel_fee'], (string)$b['currency']) }}</span></p>
              @if ($b['status'] === 'pending')
                <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="booking_id" value="{{ (int)$b['id'] }}"><input type="hidden" name="show" value="{{ $filter }}">
                  <label for="msg-{{ (int)$b['id'] }}">Message au client <span class="module-optional">(facultatif)</span></label>
                  <input id="msg-{{ (int)$b['id'] }}" name="chef_message" maxlength="500" placeholder="J’arriverai à 17 h pour préparer la cuisine.">
                  <div class="module-actions">
                    <button class="module-button module-button-small" name="action" value="confirm" type="submit">{!! module_icon('check') !!}Confirmer</button>
                    <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit">{!! module_icon('close') !!}Refuser</button>
                  </div>
                </form>
              @elseif ($b['status'] === 'confirmed' && $b['event_at'] <= $now)
                <form method="post" class="module-actions">{!! module_form_tokens($business) !!}<input type="hidden" name="booking_id" value="{{ (int)$b['id'] }}"><input type="hidden" name="show" value="{{ $filter }}">
                  <button class="module-button module-button-small" name="action" value="complete" type="submit">{!! module_icon('check') !!}Marquer comme terminée</button></form>
              @endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endif
@endsection
