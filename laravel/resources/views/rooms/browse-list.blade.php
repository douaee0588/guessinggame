@extends('layouts.module')

@section('content')
@unless ($contact)<section class="module-card">
      <form method="get" class="module-filters">
        <div class="module-input-icon">{!! module_icon('location') !!}<label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="{{ $city }}" placeholder="Votre ville"></div>
        <button class="module-button" type="submit">{!! module_icon('search') !!}Chercher</button>
      </form>
    </section>
    @endunless
    @if ($spaces === [])
      <section class="module-card">{!! module_empty_state('building', 'Aucun espace pour l’instant', 'Essayez une autre ville.') !!}</section>
    @else
      <div class="module-favorites">
        @foreach ($spaces as $i => $s)@php $img = $photo($s); @endphp
          <article class="module-favorite module-tone-{!! $i % 4 !!}">
            <div class="module-favorite-art{!! $img ? ' has-photo is-cover' : '' !!}" aria-hidden="true">@if ($img)<img src="{{ module_url($img) }}" alt="" loading="lazy">@else{!! module_icon('building') !!}@endif<span class="module-art-label">{{ ROOM_TYPES[$s['resource_type']] ?? 'Espace' }}</span></div>
            <div class="module-favorite-body">
              @if ($visit = $tour($s))<a class="salle-lien" href="{{ route('rooms.browse') }}?space={{ $s['public_id'] }}#visite">{!! $visit[1] ? 'Visite 360°' : 'Tourner dans la photo' !!}</a>@endif
              <h2>{{ $s['name'] }}</h2>
              <p class="module-meta">{{ $s['business_name'] }} · {!! module_icon('location') !!} {{ $s['city'] }}</p>
              @if ($s['capacity'] !== null)<ul class="module-specs"><li>Jusqu’à {{ (int)$s['capacity'] }} personne(s)</li></ul>@endif
              {!! $amenityChips($amenities[(int)$s['resource_id']] ?? [], 4) !!}
              @if ($s['month_price'] !== null)<p class="module-meta">Aussi au mois : {{ module_format_money((string)$s['month_price'], (string)$s['currency']) }}</p>@endif
              <div class="module-spread"><span class="module-favorite-price">{{ module_format_money((string)$s['price'], (string)$s['currency']) }} <span class="module-meta">/ {!! $unit($s) !!}</span></span>
                <a class="module-button module-button-small" href="{{ route('rooms.browse') }}?space={{ $s['public_id'] }}">Réserver{!! module_icon('arrow-right') !!}</a></div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
    @if ($contact)
      @php $address = implode(', ', array_filter([$contact['address_line_1'], $contact['address_line_2'], $contact['city']])); $about = trim(business_site_french((string)$contact['description'])); @endphp
      <section class="module-card"><h2>{!! module_icon('location') !!}Adresse et contact</h2>
        @if ($about !== '')<p>{!! nl2br(module_h($about)) !!}</p>@endif
        <dl class="module-summary">
          <div><dt>Adresse</dt><dd>{{ $address }}</dd></div>
          @if ($contact['contact_email'])<div><dt>E-mail</dt><dd><a href="mailto:{{ $contact['contact_email'] }}">{{ $contact['contact_email'] }}</a></dd></div>@endif
          @if ($contact['contact_phone'])<div><dt>Téléphone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', (string)$contact['contact_phone']) }}">{{ $contact['contact_phone'] }}</a></dd></div>@endif
        </dl></section>
    @endif
@endsection
