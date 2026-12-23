@extends('layouts.module')

@section('content')
<section class="module-card">
      <form method="get" class="module-filters"><input type="hidden" name="type" value="{{ $type }}">
        <div class="module-input-icon">{!! module_icon('location') !!}<label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="{{ $city }}" placeholder="Votre ville"></div>
        <button class="module-button" type="submit">{!! module_icon('search') !!}Chercher</button>
      </form>
    </section>
    @if ($shops === [])
      <section class="module-card">{!! module_empty_state($category['icon'], $category['empty'], 'Essayez une autre ville.') !!}</section>
    @else
      <div class="module-favorites">
        @foreach ($shops as $i => $s)@php $outfit = rental_is_outfit_shop((string)$s['type_key']); $shopPhoto = rental_shop_photo((string)$s['type_key'], (string)$s['public_id']); @endphp
          <article class="module-favorite module-tone-{!! $i % 4 !!}" data-reveal>
            <div class="module-favorite-art{!! $shopPhoto ? ' has-photo is-cover' : '' !!}" aria-hidden="true">@if ($shopPhoto)<img src="{{ module_url($shopPhoto) }}" alt="" loading="lazy">@else{!! module_icon($outfit ? 'dress' : 'bike') !!}@endif<span class="module-art-label">{{ (int)$s['items'] }} {{ $category['unit'] }}</span></div>
            <div class="module-favorite-body">
              <h2>{{ $s['display_name'] }}</h2>
              <p class="module-meta">{{ $s['type_name'] }} · {!! module_icon('location') !!} {{ $s['city'] }}</p>
              <div class="module-spread"><span class="module-favorite-price">dès {{ module_format_money((string)$s['from_price'], (string)$s['currency']) }} <span class="module-meta">/ jour</span></span>
                <a class="module-button module-button-small" href="{{ route('items.browse') }}?shop={{ $s['public_id'] }}">Voir{!! module_icon('arrow-right') !!}</a></div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
@endsection
