@extends('layouts.module')

@section('content')
<section class="module-card">
      <form method="get" class="module-filters">
        <div class="module-input-icon">{!! module_icon('location') !!}<label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="{{ $city }}" placeholder="Votre ville"></div>
        <button class="module-button" type="submit">{!! module_icon('search') !!}Chercher</button>
      </form>
    </section>
    <section class="module-occasions" aria-label="Pour quelle occasion">
      @foreach (CHEF_OCCASION_PHOTOS as [$src, $name, $line])
        <figure><img src="{{ module_url($src) }}" alt="" loading="lazy"><figcaption><strong>{{ $name }}</strong><span>{{ $line }}</span></figcaption></figure>
      @endforeach
    </section>
    @if ($chefs === [])
      <section class="module-card">{!! module_empty_state('chef', 'Aucun chef trouvé', 'Essayez une autre ville.') !!}</section>
    @else
      <div class="module-favorites">
        @foreach ($chefs as $i => $c)@php $open = (int)$c['is_accepting'] === 1; @endphp
          <article class="module-favorite module-tone-{!! ($i + 2) % 4 !!}{!! $open ? '' : ' is-off' !!}" data-reveal>
            @php $chefPhoto = business_media_cover((string)$c['public_id']) ?? (business_media_uses_library((string)$c['public_id']) ? CHEF_BUSINESS_PHOTOS[(string)$c['public_id']]['cover'] ?? chef_menu_photo((string)$c['first_menu'], (string)$c['headline']) : null); @endphp<div class="module-favorite-art{!! $chefPhoto ? ' has-photo' : '' !!}" aria-hidden="true">@if ($chefPhoto)<img src="{{ module_url($chefPhoto) }}" alt="" loading="lazy">@else{!! module_icon('chef') !!}@endif<span class="module-art-label">{{ (int)$c['menus'] }} menu(s)</span></div>
            <div class="module-favorite-body">
              <div class="module-spread"><h2>{{ $c['display_name'] }}</h2>{!! $open ? '' : module_status('Complet', 'off') !!}</div>
              @if ($c['headline'])<p>{{ $c['headline'] }}</p>@endif
              <p class="module-meta">{!! module_icon('location') !!} {{ $c['cities_served'] ?: (string)$c['city'] }}</p>
              @if ($c['specialties'])<ul class="module-specs">@foreach (array_slice(array_filter(array_map('trim', explode(',', (string)$c['specialties']))), 0, 4) as $s)<li>{{ $s }}</li>@endforeach</ul>@endif
              <div class="module-spread"><span class="module-favorite-price">dès {{ module_format_money((string)$c['from_price'], (string)$c['currency']) }} <span class="module-meta">/ invité</span></span>
                <a class="module-button module-button-small" href="{{ route('chef.book') }}?chef={{ $c['public_id'] }}">Découvrir{!! module_icon('arrow-right') !!}</a></div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
@endsection
