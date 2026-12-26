{{-- Aperçu privé du studio : la page de l'entreprise telle que les clients la verront. Les réglages arrivent en direct (js/studio-preview.js). --}}
@extends('layouts.module')

@section('content')
<div data-preview-photos="{{ json_encode(array_map('asset', $photos), JSON_THROW_ON_ERROR) }}"></div>
@if ($offers === [])
  <section class="module-card">{!! module_empty_state('sparkle', 'Les prestations arrivent bientôt.', 'Ajoutez vos prestations dans votre espace pro.') !!}</section>
@else
  <div class="module-favorites">
    @foreach ($offers as $i => $offer)
      <article class="module-favorite module-tone-{!! $i % 4 !!}">
        <div class="module-favorite-art{!! $offer['photo'] ? ' has-photo is-cover' : '' !!}" aria-hidden="true">@if ($offer['photo'])<img src="{{ asset($offer['photo']) }}" alt="" loading="lazy">@else{!! module_icon('sparkle') !!}@endif</div>
        <div class="module-favorite-body"><h2>{{ $offer['name'] }}</h2>
          @if ((string)$offer['text'] !== '')<p class="module-meta">{{ mb_strimwidth(business_site_french((string)$offer['text']), 0, 150, '…') }}</p>@endif
          <div class="module-spread"><span class="module-favorite-price">{{ module_format_money((string)$offer['price'], (string)$offer['currency']) }}@if ($offer['unit'] !== '') <span class="module-meta">/ {{ $offer['unit'] }}</span>@endif</span>
            <span class="module-button module-button-small">Réserver{!! module_icon('arrow-right') !!}</span></div></div>
      </article>
    @endforeach
  </div>
@endif
@endsection
