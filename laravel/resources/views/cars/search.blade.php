@extends('layouts.module')

@section('content')
<section class="module-card">
  <form method="get" class="module-form">
    <div class="module-row">
      <div><label for="city">Ville</label>
        <div class="module-input-icon">{!! module_icon('location') !!}<input id="city" name="city" maxlength="100" value="{{ $query['city'] }}" placeholder="Casablanca, Marrakech…"></div></div>
      <div><label for="pickup_at">Prise</label><input id="pickup_at" name="pickup_at" type="datetime-local" required value="{{ $query['pickup_at'] }}"></div>
      <div><label for="return_at">Retour</label><input id="return_at" name="return_at" type="datetime-local" required value="{{ $query['return_at'] }}"></div>
      <div><label for="category">Catégorie</label><select id="category" name="category">
        <option value="">Toutes</option>
        @foreach (CAR_CATEGORIES as $k => $l)<option value="{!! $k !!}" {!! $query['category'] === $k ? 'selected' : '' !!}>{!! $l !!}</option>@endforeach</select></div>
    </div>
    <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('search') !!}Chercher</button>
      <span class="module-meta">Heure du Maroc · {!! $days > 0 ? $days . ' jour(s) facturé(s)' : '' !!}</span></div>
  </form>
</section>

@if ($errors !== [])
  <ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>
@elseif ($results === [])
  <section class="module-card">{!! module_empty_state('car', 'Aucune voiture libre', 'Essayez d’autres dates, une autre ville ou toutes les catégories.') !!}</section>
@else
  <p class="module-meta">{{ count($results) }} voiture(s) libre(s) du {{ module_format_datetime($pickupUtc, CAR_SEARCH_TZ) }} au {{ module_format_datetime($returnUtc, CAR_SEARCH_TZ) }}</p>
  <div class="module-favorites">
    @foreach ($results as $i => $car)@php
$total = module_from_cents($days * module_cents($car['daily_price']));
        $link = route('cars.book') . '?' . http_build_query(['vehicle' => $car['public_id'], 'pickup_at' => $query['pickup_at'], 'return_at' => $query['return_at']]);
@endphp
      <article class="module-favorite module-tone-{!! $i % 4 !!}" data-reveal>
        @if (($photo = car_photo_html($car)) !== '')<div class="module-favorite-art car-photo-art">{!! $photo !!}</div>
@else<div class="module-favorite-art" aria-hidden="true">{!! module_icon('car') !!}<span class="module-art-label">{{ CAR_CATEGORIES[$car['category']] ?? '' }}</span><i></i><i></i></div>@endif
        <div class="module-favorite-body">
          <h2>{{ car_label($car) }}{!! $car['model_year'] ? ' <span class="module-meta">' . (int)$car['model_year'] . '</span>' : '' !!}</h2>
          <p class="module-meta">{{ $car['display_name'] }} · {{ $car['city'] ?? $car['business_city'] ?? '' }}</p>
          <div class="module-spread">{!! car_color_html($car) !!}{!! car_viewer_html($car, true) !!}</div>
          <ul class="module-specs">
            <li>{!! module_icon('users') !!}{{ (int)$car['seats'] }} places</li>
            <li>{!! module_icon('gauge') !!}{{ CAR_TRANSMISSIONS[$car['transmission']] }}</li>
            <li>{!! module_icon('flame') !!}{{ CAR_FUELS[$car['fuel']] }}</li>
            @if ((int)$car['has_air_conditioning'] === 1)<li>Clim</li>@endif
            <li>{!! $car['included_km_per_day'] === null ? 'Km illimités' : (int)$car['included_km_per_day'] . ' km/jour' !!}</li>
            @foreach (car_model_specs($car) as [$specIcon, $specText])<li>{!! module_icon($specIcon) !!}{{ $specText }}</li>@endforeach
          </ul>
          <p class="module-favorite-price">{{ module_format_money($total, (string)$car['currency']) }}
            <span class="module-meta">· {!! offer_old_price_html($car, (string)$car['currency']) !!}{{ module_format_money((string)$car['daily_price'], (string)$car['currency']) }} / jour</span></p>
          <div class="module-spread"><span class="module-meta">Caution {{ module_format_money((string)$car['deposit_amount'], (string)$car['currency']) }}</span>
            <a class="module-button module-button-small" href="{{ $link }}">Réserver{!! module_icon('arrow-right') !!}</a></div>
        </div>
      </article>
    @endforeach
  </div>
@endif
@endsection
