@extends('layouts.module')

@section('content')
<section class="module-card">
      <form method="get" class="module-filters">
        @if ($list !== '')<input type="hidden" name="type" value="{{ $list }}">@endif
        <div class="module-input-icon">{!! module_icon('location') !!}<label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="{{ $city }}" placeholder="Votre ville : Fès, Rabat, Agadir…"></div>
        <button class="module-button" type="submit">{!! module_icon('search') !!}Chercher</button>
      </form>
    </section>
    @if ($kitchens === [])
      <section class="module-card">{!! module_empty_state($listIcon, $list === 'traiteur' ? 'Aucun traiteur trouvé' : 'Aucune cuisine trouvée', 'Essayez une autre ville, ou revenez bientôt : de nouvelles cuisines arrivent.') !!}</section>
    @else
      <div class="module-favorites">
        @foreach ($kitchens as $i => $k)@php $open = (int)$k['is_open'] === 1; @endphp
          <article class="module-favorite module-tone-{!! ($i + 1) % 4 !!}{!! $open ? '' : ' is-off' !!}" data-reveal>
            @php $cover = food_kitchen_photo((string)$k['highlights'], (string)$k['public_id']); @endphp
            <div class="module-favorite-art{!! $cover ? ' has-photo' : '' !!}" aria-hidden="true">@if ($cover)<img src="{{ module_url($cover) }}" alt="" loading="lazy">@else{!! module_icon('tajine') !!}@endif<span class="module-art-label">{{ (int)$k['dishes'] }} plats</span></div>
            <div class="module-favorite-body">
              <div class="module-spread"><h2>{{ $k['display_name'] }}</h2>{!! $open ? module_status('Ouvert', 'ok') : module_status('Fermé', 'off') !!}</div>
              <p class="module-meta">{{ $k['type_name'] }} · {!! module_icon('location') !!} {{ $k['city'] }}</p>
              <p class="module-meta">{{ str_replace('|', ' · ', (string)$k['highlights']) }}</p>
              <div class="module-spread"><span class="module-favorite-price">dès {{ module_format_money((string)$k['from_price'], (string)$k['currency']) }}</span>
                <a class="module-button module-button-small" href="{{ route('food.order') }}?kitchen={{ $k['public_id'] }}">Voir la carte{!! module_icon('arrow-right') !!}</a></div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
@endsection
