@extends('layouts.module')

@section('content')
<section class="module-card">
      <form method="get" class="module-filters"><input type="hidden" name="type" value="{{ $type }}">
        <div class="module-input-icon">{!! module_icon('location') !!}<label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="{{ $city }}" placeholder="Votre ville"></div>
        <button class="module-button" type="submit">{!! module_icon('search') !!}Chercher</button>
      </form>
    </section>
    @if ($places === [])
      <section class="module-card">{!! module_empty_state($category['icon'], $category['empty'], 'Essayez une autre ville.') !!}</section>
    @else
      <div class="module-favorites">
        @foreach ($places as $i => $p)@php $vocab = appt_vocab((string)$p['type_key']); $placePhoto = appt_place_photo((string)$p['type_key'], (string)$p['public_id']); @endphp
          <article class="module-favorite module-tone-{!! $i % 4 !!}" data-reveal>
            <div class="module-favorite-art{!! $placePhoto ? ' has-photo is-cover' : '' !!}" aria-hidden="true">@if ($placePhoto)<img src="{{ module_url($placePhoto) }}" alt="" loading="lazy">@else{!! module_icon($vocab['icon']) !!}@endif<span class="module-art-label">{{ (int)$p['services'] }} prestation(s)</span></div>
            <div class="module-favorite-body">
              <h2>{{ $p['display_name'] }}</h2>
              <p class="module-meta">{{ $p['type_name'] }} · {!! module_icon('location') !!} {{ $p['city'] }}</p>
              <div class="module-spread"><span class="module-favorite-price">dès {{ module_format_money((string)$p['from_price'], (string)$p['currency']) }}</span>
                <a class="module-button module-button-small" href="{{ route('appointments.browse') }}?place={{ $p['public_id'] }}">Réserver{!! module_icon('arrow-right') !!}</a></div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
@endsection
