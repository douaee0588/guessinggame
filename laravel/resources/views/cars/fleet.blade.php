@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre agence dans le menu.') !!}</section>
@else
@php
    $fleet = car_fleet($db, $business['id']);
    $stats = car_fleet_stats($db, $business['id']);
    $settings = car_settings($db, $business['id']);
    $currency = (string)$settings['currency'];
    $tz = module_business_time_zone($db, $business['id']);
@endphp
  <div class="module-grid">
    {!! module_kpi('Voitures', (string)(int)$stats['vehicles'], 'car', '', (float)$stats['vehicles'], 0) !!}
    {!! module_kpi('Sur la route', (string)(int)$stats['out_now'], 'key', '', (float)$stats['out_now'], 2) !!}
    {!! module_kpi('Demandes à traiter', (string)(int)$stats['pending'], 'inbox',
        (int)$stats['pending'] > 0 ? '<a href="' . route('cars.rentals') . '?business=' . module_h($business['public_id']) . '">Voir les demandes</a>' : '', (float)$stats['pending'], 1) !!}
    {!! module_kpi('Chiffre du mois', module_format_money((string)$stats['month_revenue'], $currency), 'chart', '', (float)$stats['month_revenue'], 3) !!}
  </div>

  <section class="module-card">
    <div class="module-card-head"><h2>{!! module_icon('car') !!}Vos voitures</h2><span class="module-meta">{{ count($fleet) }} voiture(s)</span></div>
    @if ($fleet === [])
      {!! module_empty_state('car', 'Aucune voiture pour l’instant', 'Ajoutez votre première voiture : elle apparaîtra dans les recherches des clients.', ['Ajouter une voiture', '#add']) !!}
    @else
      <div class="module-favorites">
        @foreach ($fleet as $i => $car)@php $available = $car['status'] === 'available'; @endphp
          <article class="module-favorite module-tone-{!! $i % 4 !!}{!! $available ? '' : ' is-off' !!}" data-reveal>
            @if (($photo = car_photo_html($car)) !== '')<div class="module-favorite-art car-photo-art">{!! $photo !!}</div>
@else<div class="module-favorite-art" aria-hidden="true">{!! module_icon('car') !!}<span class="module-art-label">{{ CAR_CATEGORIES[$car['category']] ?? '' }}</span><i></i><i></i></div>@endif
            <div class="module-favorite-body">
              <div class="module-spread">
                <h2>{{ car_label($car) }}{!! $car['model_year'] ? ' <span class="module-meta">' . (int)$car['model_year'] . '</span>' : '' !!}</h2>
                @if ($car['out_until']){!! module_status('En location', 'info') !!}
                @else{!! module_status(CAR_VEHICLE_STATUS[$car['status']], $available ? 'ok' : 'warn') !!}@endif
              </div>
              <p class="module-meta">{{ $car['plate_number'] }} · {!! number_format((int)$car['mileage_km'], 0, ',', ' ') !!} km{!! $car['city'] ? ' · ' . module_h($car['city']) : '' !!}</p>
              <ul class="module-specs">
                <li>{!! module_icon('users') !!}{{ (int)$car['seats'] }} places</li>
                <li>{!! module_icon('gauge') !!}{{ CAR_TRANSMISSIONS[$car['transmission']] }}</li>
                <li>{!! module_icon('flame') !!}{{ CAR_FUELS[$car['fuel']] }}</li>
              </ul>
              <div class="module-spread">{!! car_color_html($car) ?: '<span class="module-meta">Teinte à préciser</span>' !!}{!! car_viewer_html($car, true) !!}</div>
              {!! car_media_status_html($car) !!}
              <p class="module-favorite-price">{{ module_format_money((string)$car['daily_price'], (string)$car['currency']) }} <span class="module-meta">/ jour · caution {{ module_format_money((string)$car['deposit_amount'], (string)$car['currency']) }}</span></p>
              @if ($car['out_until'])<p class="module-meta">Retour prévu le {{ module_format_datetime($car['out_until'], $tz) }}</p>
              @elseif ($car['next_pickup'])<p class="module-meta">Prochain départ le {{ module_format_datetime($car['next_pickup'], $tz) }}</p>@endif
              <details class="module-form-spaced"{!! $car['color_name'] ? '' : ' open' !!}><summary>Modèle exact et teinte</summary>
                <form method="post">{!! module_form_tokens($business) !!}
                  <input type="hidden" name="action" value="set_look"><input type="hidden" name="vehicle_id" value="{{ (int)$car['id'] }}">
                  {!! car_look_fields_html($car, 'v' . (int)$car['id'] . '-') !!}
                  <div class="module-actions"><button class="module-button module-button-small" type="submit">{!! module_icon('check') !!}Enregistrer</button></div>
                </form>
              </details>
              {!! module_edit_link($business, (int)$car['id'], 'add') !!}
              <form method="post" class="module-inline">{!! module_form_tokens($business) !!}
                <input type="hidden" name="action" value="set_status"><input type="hidden" name="vehicle_id" value="{{ (int)$car['id'] }}">
                <input type="hidden" name="status" value="{!! $available ? 'maintenance' : 'available' !!}">
                <button class="module-button module-button-small module-button-light" type="submit">{!! $available ? 'Mettre en entretien' : 'Remettre en location' !!}</button>
              </form>
            </div>
          </article>
        @endforeach
      </div>
    @endif
  </section>

  <div class="module-two">
    <section class="module-card" id="add">
      <h2>{!! module_icon($editRow ? 'sliders' : 'plus') !!}{!! $editRow ? 'Modifier la fiche' : 'Ajouter une voiture' !!}</h2>
      @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
      <form method="post" enctype="multipart/form-data" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="add_vehicle">@if ($editRow)<input type="hidden" name="edit_id" value="{{ (int)$editRow['id'] }}">@endif
      {!! module_photo_field($editRow ? car_photo_file($editRow) : null) !!}
        {!! car_look_fields_html($values, 'new-') !!}
        <div class="module-row">
          <div><label for="model_year">Année</label><input id="model_year" name="model_year" type="number" min="1990" max="{{ (int)gmdate('Y') + 1 }}" value="{{ $value('model_year') }}"></div>
        </div>
        <div class="module-row">
          <div><label for="category">Catégorie</label><select id="category" name="category">@foreach (CAR_CATEGORIES as $k => $l)<option value="{!! $k !!}" {!! $value('category') === $k ? 'selected' : '' !!}>{!! $l !!}</option>@endforeach</select></div>
          <div><label for="transmission">Boîte</label><select id="transmission" name="transmission">@foreach (CAR_TRANSMISSIONS as $k => $l)<option value="{!! $k !!}" {!! $value('transmission') === $k ? 'selected' : '' !!}>{!! $l !!}</option>@endforeach</select></div>
          <div><label for="fuel">Carburant</label><select id="fuel" name="fuel">@foreach (CAR_FUELS as $k => $l)<option value="{!! $k !!}" {!! $value('fuel') === $k ? 'selected' : '' !!}>{!! $l !!}</option>@endforeach</select></div>
        </div>
        <div class="module-row">
          <div><label for="plate_number">Immatriculation</label><input id="plate_number" class="module-upper" name="plate_number" maxlength="20" required value="{{ $value('plate_number') }}" placeholder="12345-A-6"></div>
          <div><label for="seats">Places</label><input id="seats" name="seats" type="number" min="1" max="30" required value="{{ $value('seats') }}"></div>
          <div><label for="mileage_km">Kilométrage</label><input id="mileage_km" name="mileage_km" type="number" min="0" value="{{ $value('mileage_km') }}"></div>
        </div>
        <div class="module-row">
          <div><label for="daily_price">Prix par jour ({{ $currency }})</label><input id="daily_price" name="daily_price" inputmode="decimal" required value="{{ $value('daily_price') }}" placeholder="300"></div>
          <div><label for="deposit_amount">Caution</label><input id="deposit_amount" name="deposit_amount" inputmode="decimal" value="{{ $value('deposit_amount') }}" placeholder="5000"></div>
          <div><label for="included_km_per_day">Km inclus / jour <span class="module-optional">(vide = illimité)</span></label><input id="included_km_per_day" name="included_km_per_day" type="number" min="50" max="2000" value="{{ $value('included_km_per_day') }}"></div>
        </div>
        <div class="module-row">
          <div><label for="min_driver_age">Âge minimum</label><input id="min_driver_age" name="min_driver_age" type="number" min="18" max="30" value="{{ $value('min_driver_age') }}"></div>
          <div><label for="min_license_years">Années de permis</label><input id="min_license_years" name="min_license_years" type="number" min="0" max="10" value="{{ $value('min_license_years') }}"></div>
          <div><label for="city">Ville <span class="module-optional">(si autre que l’agence)</span></label><input id="city" name="city" maxlength="100" value="{{ $value('city') }}" placeholder="{{ $business['display_name'] }}"></div>
        </div>
        <label class="module-check"><input type="checkbox" name="has_air_conditioning" value="1" {!! $value('has_air_conditioning') === '1' ? 'checked' : '' !!}> Climatisation</label>
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon($editRow ? 'check' : 'plus') !!}{!! $editRow ? 'Enregistrer' : 'Ajouter à la flotte' !!}</button>@if ($editRow) <a class="module-button module-button-ghost" href="?business={{ $business['public_id'] }}">Annuler</a>@endif</div>
      </form>
    </section>

    <section class="module-card">
      <h2>{!! module_icon('sliders') !!}Options et frais</h2>
      <p class="module-meta">Laissez vide une option que vous ne proposez pas : elle n’apparaîtra pas aux clients.</p>
      <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="settings">
        <fieldset class="module-fieldset"><legend class="module-meta">Prix par jour ({{ $currency }})</legend>
          <div class="module-row">
            @foreach (CAR_EXTRAS as [$label, $column])
              <div><label for="{!! $column !!}">{{ $label }}</label><input id="{!! $column !!}" name="{!! $column !!}" inputmode="decimal" value="{{ (string)($settings[$column] ?? '') }}"></div>
            @endforeach
          </div>
        </fieldset>
        <div class="module-row">
          <div><label for="airport_fee">Remise à l’aéroport</label><input id="airport_fee" name="airport_fee" inputmode="decimal" value="{{ (string)($settings['airport_fee'] ?? '') }}"></div>
          <div><label for="hotel_delivery_fee">Livraison hôtel / domicile</label><input id="hotel_delivery_fee" name="hotel_delivery_fee" inputmode="decimal" value="{{ (string)($settings['hotel_delivery_fee'] ?? '') }}"></div>
        </div>
        <div class="module-row">
          <div><label for="min_rental_days">Durée minimum (jours)</label><input id="min_rental_days" name="min_rental_days" type="number" min="1" max="30" required value="{{ (int)$settings['min_rental_days'] }}"></div>
          <div><label for="min_notice_hours">Délai avant la prise (heures)</label><input id="min_notice_hours" name="min_notice_hours" type="number" min="0" max="720" required value="{{ (int)$settings['min_notice_hours'] }}"></div>
        </div>
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('check') !!}Enregistrer</button></div>
      </form>
    </section>
  </div>
@endif
@endsection
