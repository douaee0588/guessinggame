@extends('layouts.module')

@section('content')
@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif

@if ($periodErrors !== [])<ul class="module-errors" role="alert">@foreach ($periodErrors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif

@if (!$chosen)
  <section class="module-card">
    <form method="get" class="module-filters"><input type="hidden" name="shop" value="{{ $business['public_id'] }}">
      <div><label for="start_date">Retrait</label><input id="start_date" name="start_date" type="date" required value="{{ $value('start_date') }}"></div>
      <div><label for="end_date">Retour</label><input id="end_date" name="end_date" type="date" required value="{{ $value('end_date') }}"></div>
      <button class="module-button" type="submit">{!! module_icon('search') !!}Voir les disponibilités</button>
      <span class="module-meta">{!! $days > 0 ? $days . ' jour(s)' : '' !!}</span>
    </form>
  </section>
  @if (array_filter($shopInfo) !== [])
  <section class="module-card module-rental-info">
    @foreach ($shopInfo as $key => $lines)@continue($lines === [])
      <div><h3>{!! module_icon($infoIcons[$key]) !!}{{ $infoTitles[$key] }}</h3>
        <ul>@foreach ($lines as $line)<li>{{ $line }}</li>@endforeach</ul></div>
    @endforeach
  </section>
  @endif
  @if ($items === [])
    <section class="module-card">{!! module_empty_state($outfit ? 'dress' : 'bike', 'Rien à louer pour l’instant', 'Cette boutique prépare sa collection.') !!}</section>
  @else
    @foreach (rental_items_by_kind($items) as $kind => $group)@php [$groupLabel, $groupIcon] = rental_kinds($outfit)[$kind]; $kindInfo = rental_kind_info($kind, $outfit); @endphp
    <section class="module-outfit-kind" id="kind-{{ $kind }}">
      <header class="module-outfit-kind-head"><h2>{!! module_icon($groupIcon) !!}{{ $groupLabel }} <span class="module-meta">({{ count($group) }})</span></h2>
        @if ($kindInfo !== null)<p class="module-meta">{{ $kindInfo }}</p>@endif</header>
    <div class="module-favorites">
      @foreach ($group as $i => $item)@php [$kindLabel, $kindIcon] = rental_kinds($outfit)[$item['kind']]; $free = (int)$item['free']; $photo = rental_item_photo($item, (string)$business['public_id']); @endphp
        <article class="module-favorite module-tone-{!! $i % 4 !!}{!! $free > 0 ? '' : ' is-off' !!}" data-reveal>
          <div class="module-favorite-art{!! $photo ? ' has-photo ' . ($outfit ? 'module-outfit-art' : 'module-bike-art') . ' is-' . $photo[1] : '' !!}" {!! $photo && !$outfit ? '' : 'aria-hidden="true"' !!}>@if ($photo)<img src="{{ module_url($photo[0]) }}"{!! $outfit ? ' alt=""' : ' alt="' . module_h($item['name']) . '" data-large="' . module_h(module_url($photo[0])) . '"' !!} loading="lazy">@else{!! module_icon($kindIcon) !!}@endif<span class="module-art-label">{{ $kindLabel }}</span></div>
          <div class="module-favorite-body">
            {!! module_popular_badge($item) !!}
            <div class="module-spread"><h2>{{ $item['name'] }}</h2>{!! $start !== null ? ($free > 0 ? module_status($free . ' libre(s)', 'ok') : module_status('Déjà loué', 'off')) : '' !!}</div>
            @if ($item['description'])<p class="module-meta">{{ $item['description'] }}</p>@endif
            <ul class="module-specs">@if ($item['size'])<li>Taille {{ $item['size'] }}</li>@endif
@if ($item['color'])<li>{{ $item['color'] }}</li>@endif
@if ((int)$item['min_days'] > 1)<li>{{ (int)$item['min_days'] }} jours min.</li>@endif</ul>
            {!! $itemSpecs($item) !!}
            {!! offer_badge_html($item) !!}
            <p class="module-favorite-price">{!! offer_old_price_html($item, (string)$item['currency']) !!}{{ module_format_money((string)$item['daily_price'], (string)$item['currency']) }} <span class="module-meta">{!! $item['kind'] === 'neggafa' ? '/ soirée' : '/ jour' !!}{!! $days > 0 && $item['kind'] !== 'neggafa' ? ' · ' . module_h(module_format_money(module_from_cents(rental_total_cents($item, $days)), (string)$item['currency'])) . ' au total' : '' !!}</span></p>
            @if ($free > 0 && $start !== null)<a class="module-button module-button-small" href="{{ route('items.browse') }}?{{ http_build_query($query + ['item' => $item['public_id']]) }}">Réserver{!! module_icon('arrow-right') !!}</a>@endif
            @if ($free < 1 && $start !== null){!! waiting_button('item', (int)$item['id'], $value('start_date') . 'T00:00', date('Y-m-d', strtotime($value('end_date') . ' +1 day')) . 'T00:00', 'Me prévenir si ça se libère') !!}@endif
          </div>
        </article>
      @endforeach
    </div>
    </section>
    @endforeach
  @endif

@else
@php [$kindLabel] = rental_kinds($outfit)[$chosen['kind']]; $chosenInfo = rental_kind_info((string)$chosen['kind'], $outfit); $chosenPhoto = rental_item_photo($chosen, (string)$business['public_id']); @endphp
  <form method="post" id="rental-booking" class="module-checkout">
    <section class="module-card">
      @csrf<input type="hidden" name="shop" value="{{ $business['public_id'] }}"><input type="hidden" name="item" value="{{ $chosen['public_id'] }}">
      <h2>{!! module_icon(rental_kinds($outfit)[$chosen['kind']][1]) !!}{{ $chosen['name'] }}</h2>
      <p class="module-meta">{{ $kindLabel }}{!! $chosen['size'] ? ' · taille ' . module_h($chosen['size']) : '' !!}{!! $chosen['color'] ? ' · ' . module_h($chosen['color']) : '' !!}</p>
      @if ($chosenPhoto)<img class="module-outfit-photo{!! $outfit ? '' : ' is-wide' !!} is-{{ $chosenPhoto[1] }}" src="{{ module_url($chosenPhoto[0]) }}" alt="{{ $chosen['name'] }}"{!! $outfit ? '' : ' data-large="' . module_h(module_url($chosenPhoto[0])) . '"' !!}>@endif
      @if ($chosen['description'])<p>{{ $chosen['description'] }}</p>@endif
      @if ($chosenInfo !== null)<p class="module-meta">{{ $chosenInfo }}</p>@endif
      {!! $itemSpecs($chosen) !!}
      <div class="module-row module-form-spaced">
        <div><label for="start_date">Retrait</label><input id="start_date" name="start_date" type="date" required value="{{ $value('start_date') }}"></div>
        <div><label for="end_date">Retour</label><input id="end_date" name="end_date" type="date" required value="{{ $value('end_date') }}"></div>
        <div><label for="quantity">Quantité</label><input id="quantity" name="quantity" type="number" min="1" max="{!! max(1, (int)$chosen['free']) !!}" required value="{{ $value('quantity') }}"></div>
      </div>
      {!! booked_card(auth_db(), 'item', (int)$chosen['id'], (string)$business['time_zone']) !!}
      @php
$extraItems = $outfit && !in_array($chosen['kind'], RENTAL_EXTRA_KINDS, true)
          ? array_values(array_filter($items, static fn(array $i): bool => in_array($i['kind'], RENTAL_EXTRA_KINDS, true) && (int)$i['free'] > 0)) : [];
        $picked = is_array(request()->post('extras') ?? null) ? array_filter(request()->post('extras'), 'is_string') : [];
@endphp
      @if ($extraItems !== [])
      <fieldset class="module-rental-extras">
        <legend>{!! module_icon('sparkle') !!}Complétez votre tenue <span class="module-optional">(facultatif)</span></legend>
        <p class="module-meta">Bijoux, chaussures et sacs de la boutique, loués aux mêmes dates.</p>
        <ul>
          @foreach ($extraItems as $extra)@php $extraPhoto = rental_item_photo($extra, (string)$business['public_id']); @endphp
          <li><label>
            <input type="checkbox" name="extras[]" value="{{ $extra['public_id'] }}"{!! in_array($extra['public_id'], $picked, true) ? ' checked' : '' !!}>
            @if ($extraPhoto)<img src="{{ module_url($extraPhoto[0]) }}" alt="" loading="lazy">@else<span class="module-rental-extra-icon">{!! module_icon(rental_kinds(true)[$extra['kind']][1]) !!}</span>@endif
            <span><strong>{{ $extra['name'] }}</strong>
              <span class="module-meta">{{ module_format_money((string)$extra['daily_price'], (string)$extra['currency']) }} / jour{!! (float)$extra['deposit'] > 0 ? ' · caution ' . module_h(module_format_money((string)$extra['deposit'], (string)$extra['currency'])) : '' !!}</span></span>
          </label></li>
          @endforeach
        </ul>
      </fieldset>
      @endif
      <div class="module-form module-form-spaced">
        <label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="{{ $value('contact_phone') }}">
        @if ((int)$chosen['needs_license'] === 1)<label for="license_number">Numéro de permis</label><input id="license_number" class="module-upper" name="license_number" maxlength="40" required value="{{ $value('license_number') }}">@endif
        <label for="notes">Remarques <span class="module-optional">(facultatif)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="{!! $outfit ? 'Occasion, retouches souhaitées, essayage…' : 'Taille du cycliste, siège enfant…' !!}">{{ $value('notes') }}</textarea>
      </div>
    </section>
    <aside>
      <section class="module-card">
        <h2>{!! module_icon('tag') !!}Votre prix</h2>
        <dl class="module-summary">
          <div><dt>Prix par jour</dt><dd>{{ module_format_money((string)$chosen['daily_price'], (string)$chosen['currency']) }}</dd></div>
          <div><dt>Durée</dt><dd>{!! $days > 0 ? $days . ' jour(s)' : '—' !!}</dd></div>
          @if (!empty($chosen['weekly_price']) && $days >= 7)<div><dt>Prix semaine appliqué</dt><dd>{{ module_format_money((string)$chosen['weekly_price'], (string)$chosen['currency']) }} / 7 jours</dd></div>@endif
          <div class="is-total"><dt>Total (1 exemplaire)</dt><dd>{{ module_format_money(module_from_cents(rental_total_cents($chosen, $days)), (string)$chosen['currency']) }}</dd></div>
        </dl>
        <ul class="module-specs"><li>Caution : {{ module_format_money((string)$chosen['deposit'], (string)$chosen['currency']) }} par exemplaire</li>@if ($extraItems !== [])<li>Accessoires cochés : en plus, au prix affiché</li>@endif<li>{{ (int)$chosen['free'] }} libre(s) sur ces dates</li></ul>
        @include('partials.promo-field')
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('send') !!}Envoyer la demande</button></div>
        <p class="module-hint">La boutique confirme puis vous attend au retrait. Paiement sur place ou en ligne (démonstration), caution sur place.</p>
      </section>
      @foreach (['included', 'services'] as $key)@continue($shopInfo[$key] === [])
      <section class="module-card module-rental-info is-aside">
        <div><h3>{!! module_icon($infoIcons[$key]) !!}{{ $infoTitles[$key] }}</h3>
          <ul>@foreach ($shopInfo[$key] as $line)<li>{{ $line }}</li>@endforeach</ul></div>
      </section>
      @endforeach
    </aside>
  </form>
@endif
@endsection
