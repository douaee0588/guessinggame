@extends('layouts.module')

@section('content')
@if ($favorites === [])
  <section class="module-card">{!! module_empty_state('heart', 'Aucun favori pour l’instant', 'Sur la page d’une entreprise, touchez « ♡ Ajouter aux favoris » pour la retrouver ici.') !!}</section>
@else
  <div class="module-favorites">
    @foreach ($favorites as $i => $favorite)@php
$available = (int)$favorite['is_available'] === 1 && (int)$favorite['resource_available'] === 1;
        $isRoom = $favorite['type_key'] === 'coworking';
        $name = (string)($favorite['resource_name'] ?? ($isRoom ? 'Salles et coworking' : $favorite['display_name']));
@endphp
      <article class="module-favorite module-tone-{!! $i % 4 !!}" data-reveal>
        <div class="module-favorite-art" aria-hidden="true"><span>{{ module_initials($name) }}</span><i></i><i></i></div>
        <div class="module-favorite-body">
          <h2>{{ $name }}</h2>
          <p class="module-meta">@if ($favorite['resource_name']){{ $isRoom ? 'Salles et coworking' : $favorite['display_name'] }} · @endif{{ $favorite['city'] ?? '' }}</p>
          @if ($favorite['price'] !== null)<p class="module-favorite-price">{{ module_format_money($favorite['price'], (string)$favorite['currency']) }} <span class="module-meta">/ {{ $favorite['pricing_unit'] === 'day' ? 'jour' : 'heure' }}</span></p>@endif
          @if (!$available){!! module_status('Actuellement indisponible', 'off') !!}@endif
          <div class="module-spread">
            @if ($available)<a class="module-button module-button-small" href="{{ $isRoom && $favorite['resource_public_id'] ? route('rooms.browse') . '?space=' . $favorite['resource_public_id'] : pro_public_offers((string)$favorite['type_key'], (string)$favorite['business_public_id']) ?? module_url('site.php?business=' . rawurlencode($favorite['business_public_id'])) }}">Voir{!! module_icon('arrow-right') !!}</a>@else<span></span>@endif
            <form method="post" action="{{ route('favorites.toggle') }}" class="module-inline">@csrf
              <input type="hidden" name="business" value="{{ $favorite['business_public_id'] }}">
              @if ($favorite['resource_public_id'])<input type="hidden" name="resource" value="{{ $favorite['resource_public_id'] }}">@endif
              <button class="module-heart is-on" type="submit" aria-pressed="true">{!! module_icon('heart') !!}<span class="module-sr-only">Retirer des favoris</span></button></form>
          </div>
        </div>
      </article>
    @endforeach
  </div>
@endif
@endsection
