@extends('layouts.module')

@section('content')
@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif

<form method="post" id="car-booking" class="module-checkout" data-quote="car" data-daily="{{ $vehicle['daily_price'] }}" data-currency="{{ $currency }}">
  <div>
    <section class="module-card">
      @csrf<input type="hidden" name="vehicle" value="{{ $vehicle['public_id'] }}">
      <h2>{!! module_icon('calendar') !!}Vos dates</h2>
      <div class="module-row">
        <div><label for="pickup_at">Prise du véhicule</label><input id="pickup_at" name="pickup_at" type="datetime-local" required value="{{ $value('pickup_at') }}"></div>
        <div><label for="return_at">Retour</label><input id="return_at" name="return_at" type="datetime-local" required value="{{ $value('return_at') }}"></div>
      </div>
      {!! booked_card(auth_db(), 'car', (int)$vehicle['id'], (string)$vehicle['time_zone']) !!}
      <p class="module-hint">Heure locale de l’agence. Chaque tranche de 24 h entamée compte pour un jour.</p>

      <h2 class="module-form-spaced">{!! module_icon('location') !!}Où récupérer la voiture ?</h2>
      <div class="module-choice-cards">
        @foreach ($places as $key => [$label, $fee])
          <label><input type="radio" name="pickup_place" value="{!! $key !!}" data-fee="{{ $fee }}" {!! $value('pickup_place') === $key ? 'checked' : '' !!}>
            <span>{!! module_icon($key === 'agency' ? 'building' : ($key === 'airport' ? 'send' : 'home')) !!}{{ $label }}
              <small class="module-meta">{!! module_cents($fee) > 0 ? '+ ' . module_h(module_format_money($fee, $currency)) : 'Gratuit' !!}</small></span></label>
        @endforeach
      </div>
      @if (count($places) > 1)
        <div class="module-form-spaced"><label for="delivery_address">Hôtel, adresse ou numéro de vol <span class="module-optional">(si livraison)</span></label>
          <input id="delivery_address" name="delivery_address" maxlength="255" value="{{ $value('delivery_address') }}" placeholder="Vol AT 205, arrivée 14 h 30"></div>
      @endif
    </section>

    @if ($extras !== [])
    <section class="module-card">
      <h2>{!! module_icon('sparkle') !!}Options</h2>
      @foreach ($extras as $key => [$label, $perDay])
        <label class="module-check"><input type="checkbox" name="extras[]" value="{!! $key !!}" data-per-day="{{ $perDay }}" {!! in_array($key, $chosenExtras, true) ? 'checked' : '' !!}>
          {{ $label }} <span class="module-meta">· {{ module_format_money($perDay, $currency) }} / jour</span></label><br>
      @endforeach
    </section>
    @endif

    <section class="module-card">
      <h2>{!! module_icon('user') !!}Conducteur principal</h2>
      <div class="module-row">
        <div><label for="driver_name">Nom complet</label><input id="driver_name" name="driver_name" maxlength="150" required autocomplete="name" value="{{ $value('driver_name') }}"></div>
        <div><label for="driver_birth_date">Date de naissance</label><input id="driver_birth_date" name="driver_birth_date" type="date" required autocomplete="bday" value="{{ $value('driver_birth_date') }}"></div>
      </div>
      <div class="module-row">
        <div><label for="license_number">Numéro de permis</label><input id="license_number" class="module-upper" name="license_number" maxlength="40" required value="{{ $value('license_number') }}"></div>
        <div><label for="license_issued_on">Permis obtenu le</label><input id="license_issued_on" name="license_issued_on" type="date" required value="{{ $value('license_issued_on') }}"></div>
        <div><label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="{{ $value('contact_phone') }}"></div>
      </div>
      <p class="module-hint">Conditions : {{ (int)$vehicle['min_driver_age'] }} ans minimum et {{ (int)$vehicle['min_license_years'] }} an(s) de permis. Pièce d’identité et permis à présenter à l’agence.</p>
    </section>
  </div>

  <aside>
    <section class="module-card">
      <h2>{!! module_icon('car') !!}Votre voiture</h2>
      {!! car_photo_html($vehicle, 'car-photo car-photo-wide') !!}
      {!! car_viewer_html($vehicle, false) !!}
      <p>{!! car_color_html($vehicle) !!}</p>
    </section>
    <section class="module-card">
      <h2>{!! module_icon('tag') !!}Votre prix</h2>
      <dl class="module-summary">
        <div><dt>Durée</dt><dd data-out="days">{!! $days > 0 ? $days . ($days > 1 ? ' jours' : ' jour') : '—' !!}</dd></div>
        <div><dt>Location ({!! offer_old_price_html($vehicle, $currency) !!}{{ module_format_money((string)$vehicle['daily_price'], $currency) }} / jour){!! offer_badge_html($vehicle) !!}</dt><dd data-out="rent">{{ module_format_money($quote['rent'], $currency) }}</dd></div>
        <div><dt>Options et livraison</dt><dd data-out="extras">{{ module_format_money($quote['extras'], $currency) }}</dd></div>
        <div class="is-total"><dt>Total</dt><dd data-out="total">{{ module_format_money($quote['total'], $currency) }}</dd></div>
      </dl>
      <ul class="module-specs">
        <li>Caution : {{ module_format_money((string)$vehicle['deposit_amount'], $currency) }}</li>
        <li>{!! $vehicle['included_km_per_day'] === null ? 'Kilométrage illimité' : (int)$vehicle['included_km_per_day'] . ' km inclus / jour' !!}</li>
        <li>{!! module_icon('users') !!}{{ (int)$vehicle['seats'] }} place{{ (int)$vehicle['seats'] > 1 ? 's' : '' }}</li>
        <li>{!! module_icon('gauge') !!}{{ CAR_TRANSMISSIONS[$vehicle['transmission']] }}</li>
        @if ((int)$vehicle['has_air_conditioning'] === 1)<li>Clim</li>@endif
        @foreach (car_model_specs($vehicle) as [$specIcon, $specText])<li>{!! module_icon($specIcon) !!}{{ $specText }}</li>@endforeach
      </ul>
      @include('partials.promo-field')
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('send') !!}Envoyer la demande</button></div>
      <p class="module-hint">Rien n’est débité maintenant : l’agence confirme d’abord la disponibilité.</p>
    </section>
  </aside>
</form>
@endsection
