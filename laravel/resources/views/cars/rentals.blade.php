@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre agence dans le menu.') !!}</section>
@else
@php
    $bookings = car_agency_bookings($db, $business['id'], $filter);
    $tz = module_business_time_zone($db, $business['id']);
@endphp
  <section class="module-card">
    <div class="module-card-head">
      {!! module_segmented(CAR_AGENCY_FILTERS, $filter, static fn($k) => '?' . http_build_query(['business' => $business['public_id'], 'show' => $k]), 'Filtrer les locations') !!}
      <span class="module-meta">{{ count($bookings) }} location(s)</span>
    </div>
    @if ($bookings === [])
      {!! module_empty_state('key', 'Rien ici pour le moment', $filter === 'todo' ? 'Les nouvelles demandes de vos clients apparaîtront ici.' : 'Aucune location dans cette liste.') !!}
    @else
      <ul class="module-list">
        @foreach ($bookings as $r)@php
[$statusLabel, $tone] = CAR_BOOKING_STATUS[$r['status']];
            $extras = $r['extras_json'] ? (json_decode((string)$r['extras_json'], true) ?: []) : [];
@endphp
          <li class="module-list-item">
            {!! module_avatar($r['first_name'] . ' ' . $r['last_name']) !!}
            <div>
              <div class="module-spread">
                <strong>{{ car_label($r) }} · {{ $r['plate_number'] }}</strong>
                {!! module_status($statusLabel, $tone) !!}
              </div>
              <p class="module-meta">
                {{ module_format_datetime($r['pickup_at'], $tz) }} → {{ module_format_datetime($r['return_at'], $tz) }}
                · {{ (int)$r['rental_days'] }} jour(s) · {{ CAR_PLACES[$r['pickup_place']][0] }}{!! $r['delivery_address'] ? ' : ' . module_h($r['delivery_address']) : '' !!}
              </p>
              <p class="module-meta">
                Client : {{ $r['first_name'] . ' ' . $r['last_name'] }} · conducteur {{ $r['driver_name'] }}
                · permis {{ $r['license_number'] }} (depuis {{ module_format_datetime($r['license_issued_on'], 'UTC', false) }})
                · {{ $r['contact_phone'] }}
              </p>
              @if ($extras !== [])<ul class="module-specs">@foreach ($extras as $line)<li>{{ $line['label'] }}</li>@endforeach</ul>@endif
              <p><strong>{{ module_format_money((string)$r['total_price'], (string)$r['currency']) }}</strong>
                <span class="module-meta">· caution {{ module_format_money((string)$r['deposit_amount'], (string)$r['currency']) }}
                {!! $r['mileage_out'] !== null ? ' · départ ' . (int)$r['mileage_out'] . ' km' : '' !!}{!! $r['mileage_in'] !== null ? ' · retour ' . (int)$r['mileage_in'] . ' km' : '' !!}</span></p>
              {!! car_steps_html((string)$r['status']) !!}

              @if (in_array($r['status'], ['pending', 'confirmed', 'picked_up'], true))
                <form method="post" class="module-form module-form-spaced">{!! module_form_tokens($business) !!}
                  <input type="hidden" name="booking_id" value="{{ (int)$r['id'] }}"><input type="hidden" name="show" value="{{ $filter }}">
                  @if ($r['status'] === 'pending')
                    <label for="note-{{ (int)$r['id'] }}">Message au client <span class="module-optional">(facultatif)</span></label>
                    <input id="note-{{ (int)$r['id'] }}" name="agency_note" maxlength="500" placeholder="Ex. : rendez-vous au comptoir B, terminal 1">
                    <div class="module-actions">
                      <button class="module-button module-button-small" name="action" value="confirm" type="submit">{!! module_icon('check') !!}Confirmer</button>
                      <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit">{!! module_icon('close') !!}Refuser</button>
                    </div>
                  @else
@php $isPickup = $r['status'] === 'confirmed'; @endphp
                    <div class="module-row">
                      <div><label for="km-{{ (int)$r['id'] }}">{!! $isPickup ? 'Kilométrage au départ' : 'Kilométrage au retour' !!}</label>
                        <input id="km-{{ (int)$r['id'] }}" name="mileage" type="number" min="{!! $isPickup ? 0 : (int)$r['mileage_out'] !!}" required value="{!! $isPickup ? (int)$r['mileage_km'] : '' !!}"></div>
                    </div>
                    <div class="module-actions"><button class="module-button module-button-small" name="action" value="{!! $isPickup ? 'pickup' : 'return' !!}" type="submit">{!! module_icon($isPickup ? 'key' : 'check') !!}{!! $isPickup ? 'Remettre les clés' : 'Enregistrer le retour' !!}</button></div>
                  @endif
                </form>
              @endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endif
@endsection
