@extends('layouts.module')

@section('content')
@if (count($ageTabs) > 2)
  {!! module_segmented($ageTabs, $age, static fn(string $key): string => $url(['kind' => $kind, 'age' => $key]), 'Récents ou anciens') !!}
  <div class="car-tabs-gap"></div>
@endif
{!! module_segmented($tabs, $brand, static fn(string $key): string => $url(['kind' => $kind, 'age' => $age, 'brand' => $key]), 'Marques') !!}

@if ($brand !== '')
  <section class="module-card car-brand-intro" data-reveal>
    <h2>{{ $brand }}</h2>
    @if (isset(CAR_BRAND_INFO[$brand]))<p>{{ CAR_BRAND_INFO[$brand] }}</p>@endif
    <p class="module-meta">{{ count($shown) }} {{ t($noun) }} {{ $brand }} {{ t('chez') }} {{ $agency['display_name'] }} :
      {{ implode(', ', array_unique(array_map(static fn(array $car): string => (string)$car['model'], $shown))) }}</p>
  </section>
@endif

<div class="module-favorites">
  @foreach ($shown as $i => $car)@php $link = route('cars.book') . '?' . http_build_query(['vehicle' => $car['public_id']]); @endphp
    <article class="module-favorite module-tone-{!! $i % 4 !!}" data-reveal>
      @if (($photo = car_photo_html($car)) !== '')<div class="module-favorite-art car-photo-art">{!! $photo !!}</div>
@else<div class="module-favorite-art" aria-hidden="true">{!! module_icon('car') !!}<span class="module-art-label">{{ CAR_CATEGORIES[$car['category']] ?? '' }}</span><i></i><i></i></div>@endif
      <div class="module-favorite-body">
        {!! module_popular_badge($car) !!}
        <h2>{{ car_label($car) }}{!! $car['model_year'] ? ' <span class="module-meta">' . (int)$car['model_year'] . '</span>' : '' !!}</h2>
        <p class="module-meta">{{ CAR_CATEGORIES[$car['category']] ?? '' }}{!! car_age($car) === 'classic' && $car['model_year'] ? ' de ' . (int)$car['model_year'] : '' !!} · {{ (string)($car['city'] ?? $agency['city'] ?? '') }}</p>
        @if (($info = car_model_info($car)) !== '')<p class="car-model-info">{{ $info }}</p>@endif
        <div class="module-spread">{!! car_color_html($car) !!}{!! car_viewer_html($car, true) !!}</div>
        <ul class="module-specs">
          <li>{!! module_icon('users') !!}{{ (int)$car['seats'] }} place{{ (int)$car['seats'] > 1 ? 's' : '' }}</li>
          <li>{!! module_icon('gauge') !!}{{ CAR_TRANSMISSIONS[$car['transmission']] }}</li>
          <li>{!! module_icon('flame') !!}{{ CAR_FUELS[$car['fuel']] }}</li>
          @if (car_kind($car) === 'car' && (int)$car['has_air_conditioning'] === 1)<li>Clim</li>@endif
          <li>{!! $car['included_km_per_day'] === null ? 'Km illimités' : (int)$car['included_km_per_day'] . ' km/jour' !!}</li>
          @foreach (car_model_specs($car) as [$specIcon, $specText])<li>{!! module_icon($specIcon) !!}{{ $specText }}</li>@endforeach
          <li>{!! car_kind($car) === 'kids' ? 'À partir de ' . (int)$car['min_driver_age'] . ' ans' : 'Conducteur ' . (int)$car['min_driver_age'] . ' ans min.' . ((int)$car['min_license_years'] > 0 ? ', permis ' . (int)$car['min_license_years'] . ' an(s)' : '') !!}</li>
        </ul>
        {!! offer_badge_html($car) !!}
        <p class="module-favorite-price">{!! offer_old_price_html($car, (string)$car['currency']) !!}{{ module_format_money((string)$car['daily_price'], (string)$car['currency']) }} <span class="module-meta">/ jour</span></p>
        <div class="module-spread"><span class="module-meta">Caution {{ module_format_money((string)$car['deposit_amount'], (string)$car['currency']) }}</span>
          <a class="module-button module-button-small" href="{{ $link }}">Choisir les dates{!! module_icon('arrow-right') !!}</a></div>
      </div>
    </article>
  @endforeach
</div>
@endsection
