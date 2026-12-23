@extends('layouts.module')

@section('content')
<section class="module-card">
      <form method="get" class="module-filters"><input type="hidden" name="type" value="{{ $type }}">
        <div class="module-input-icon">{!! module_icon('location') !!}<label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="{{ $city }}" placeholder="Votre ville"></div>
        <button class="module-button" type="submit">{!! module_icon('search') !!}Chercher</button>
      </form>
    </section>
    @if ($hosts === [])
      <section class="module-card">{!! module_empty_state($category['icon'], $category['empty'], 'Essayez une autre ville ou revenez bientôt.') !!}</section>
    @else
      <div class="module-favorites">
        @foreach ($hosts as $i => $h)@php $tour = exp_is_tour((string)$h['type_key']); $hostPhoto = exp_place_photo((string)$h['type_key'], (string)$h['public_id']); @endphp
          <article class="module-favorite module-tone-{!! $i % 4 !!}" data-reveal>
            <div class="module-favorite-art{!! $hostPhoto ? ' has-photo is-cover' : '' !!}" aria-hidden="true">@if ($hostPhoto)<img src="{{ module_url($hostPhoto) }}" alt="" loading="lazy">@else{!! module_icon($tour ? 'compass' : 'tajine') !!}@endif<span class="module-art-label">{{ (int)$h['experiences'] }} activité(s)</span></div>
            <div class="module-favorite-body">
              <h2>{{ $h['display_name'] }}</h2>
              <p class="module-meta">{{ $h['type_name'] }} · {!! module_icon('location') !!} {{ $h['city'] }}</p>
              <p class="module-meta">{!! module_icon('calendar') !!} Prochaine séance le {{ module_format_datetime((string)$h['next_at']) }}</p>
              <div class="module-spread"><span class="module-favorite-price">dès {{ module_format_money((string)$h['from_price'], (string)$h['currency']) }} <span class="module-meta">/ pers.</span></span>
                <a class="module-button module-button-small" href="{{ route('experiences.browse') }}?host={{ $h['public_id'] }}">Voir{!! module_icon('arrow-right') !!}</a></div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
@endsection
