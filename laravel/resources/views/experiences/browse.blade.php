@extends('layouts.module')

@section('content')
@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif

@if (!$chosen)
  @if ($catalog === [])
    <section class="module-card">{!! module_empty_state('calendar', 'Pas de séance à venir', 'Revenez bientôt : de nouvelles dates arrivent.') !!}</section>
  @else
@foreach ($catalog as $i => $e)@php [$kindLabel, $kindIcon] = EXP_KINDS[$e['kind']]; @endphp
    <section class="module-card" data-reveal>
      @if ($activityPhoto = exp_activity_photo($hostType, $e, (string)$business['public_id']))<img class="module-exp-photo" src="{{ module_url($activityPhoto) }}" alt="" loading="lazy">@endif
      {!! module_popular_badge($e) !!}
      <div class="module-card-head"><h2>{!! module_icon($kindIcon) !!}{{ $e['title'] }}</h2>
        <span class="module-favorite-price">{{ module_format_money((string)$e['price_per_person'], (string)$e['currency']) }} <span class="module-meta">/ pers.</span></span></div>
      @if ($e['description'])<p>{{ $e['description'] }}</p>@endif
      <ul class="module-specs">
        <li>{{ $kindLabel }}</li><li>{!! module_icon('clock') !!}{{ exp_duration((int)$e['duration_minutes']) }}</li>
        <li>{!! module_icon('users') !!}{{ (int)$e['max_group'] }} pers. max.</li>
        @if ($e['languages'])<li>{{ $e['languages'] }}</li>@endif
        @if ($e['meeting_point'])<li>{!! module_icon('location') !!}{{ $e['meeting_point'] }}</li>@endif
        @if (!empty($e['level']))<li>{!! module_icon('gauge') !!}Niveau : {{ $e['level'] }}</li>@endif
        @if ((int)($e['vegetarian_option'] ?? 0) === 1)<li>{!! module_icon('leaf') !!}Option végétarienne</li>@endif
      </ul>
      @if (($recipes = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)($e['recipes'] ?? '')) ?: [])))) !== [])
        <p class="module-exp-label">Recettes apprises</p>
        <ul class="module-specs module-exp-recipes">@foreach ($recipes as $recipe)<li>{!! module_icon('utensils') !!}{{ $recipe }}</li>@endforeach</ul>
      @endif
      @if (($included = exp_includes($e['includes'])) !== [])
        <p class="module-exp-label">Inclus</p>
        <ul class="module-specs module-exp-included">@foreach ($included as $thing)<li>{!! module_icon('check') !!}{{ $thing }}</li>@endforeach</ul>
      @endif
      @if (!empty($e['partner_restaurant']) || !empty($e['guide_info']))
        <ul class="module-exp-extras">
          @if (!empty($e['partner_restaurant']))<li>{!! module_icon('utensils') !!}<span><strong>Repas</strong> {{ $e['partner_restaurant'] }}</span></li>
            @if (($mealPhotos = exp_meal_photos($e)) !== [])<li class="module-exp-meal-photos">@foreach ($mealPhotos as $mealPhoto)<img src="{{ module_url($mealPhoto) }}" alt="Le repas : {{ $e['partner_restaurant'] }}" loading="lazy">@endforeach</li>@endif
          @endif
          @if (!empty($e['guide_info']))<li>{!! module_icon('user') !!}<span><strong>{!! $e['kind'] !== 'cooking_class' ? 'Guide' : (str_starts_with((string)$e['guide_info'], 'Cheffe') ? 'Cheffe' : 'Chef') !!}</strong> {{ $e['guide_info'] }}</span></li>@endif
        </ul>
      @endif
      @if (($steps = exp_program($e['program'] ?? null)) !== [])
        <details class="module-exp-program"{!! $i === 0 ? ' open' : '' !!}>
          <summary>{!! module_icon('clock') !!}Programme heure par heure</summary>
          <ol>@foreach ($steps as [$time, $text])<li>@if ($time !== '')<time>{{ $time }}</time>@endif<span>{{ $text }}</span></li>@endforeach</ol>
        </details>
      @endif
      <h3>Prochaines dates</h3>
      <div class="module-slots">
        @foreach ($e['sessions'] as $s)@php $left = (int)$s['seats_left']; @endphp
          @if ($left > 0)
            <a class="module-slot" href="{{ route('experiences.browse') }}?{{ http_build_query(['host' => $business['public_id'], 'session' => $s['public_id']]) }}"><strong>{{ module_format_datetime($s['starts_at'], $tz) }}</strong><span>{!! $left !!} place(s)</span></a>
          @else
            <div class="module-slot is-off"><strong>{{ module_format_datetime($s['starts_at'], $tz) }}</strong><span>Complet</span>
              @php $sLocal = (new DateTimeImmutable($s['starts_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tz)); @endphp
              {!! waiting_button('session', (int)$s['id'], $sLocal->format('Y-m-d\TH:i'), $sLocal->modify('+' . (int)$e['duration_minutes'] . ' minutes')->format('Y-m-d\TH:i')) !!}</div>
          @endif
        @endforeach
      </div>
    </section>
  @endforeach
@endif
  {!! exp_galleries($hostType, (string)$business['public_id']) !!}

@else
@php $price = (string)$chosenExperience['price_per_person']; $cur = (string)$chosenExperience['currency']; @endphp
  <form method="post" class="module-checkout" data-quote="experience" data-price="{{ $price }}" data-currency="{{ $cur }}">
    <section class="module-card">
      @csrf<input type="hidden" name="host" value="{{ $business['public_id'] }}"><input type="hidden" name="session" value="{{ $chosen['public_id'] }}">
      <h2>{!! module_icon(EXP_KINDS[$chosenExperience['kind']][1]) !!}{{ $chosenExperience['title'] }}</h2>
      <p class="module-meta">{!! module_icon('calendar') !!} {{ module_format_datetime($chosen['starts_at'], $tz) }} · {{ exp_duration((int)$chosenExperience['duration_minutes']) }}{!! $chosenExperience['meeting_point'] ? ' · ' . module_h($chosenExperience['meeting_point']) : '' !!}</p>
      <div class="module-form module-form-spaced">
        <label for="participants">Nombre de personnes</label>
        <div class="module-qty"><button type="button" data-step="-1" aria-label="Une personne de moins">−</button><input id="participants" name="participants" type="number" min="1" max="{{ (int)$chosen['seats_left'] }}" required value="{{ $value('participants') }}"><button type="button" data-step="1" aria-label="Une personne de plus">+</button></div>
        <p class="module-hint">{{ (int)$chosen['seats_left'] }} place(s) restante(s) pour cette séance.</p>
        <label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="{{ $value('contact_phone') }}">
        <label for="notes">Remarques <span class="module-optional">(facultatif)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="{!! $tour ? 'Hôtel de prise en charge, âge des enfants…' : 'Allergies, régime végétarien, âge des enfants…' !!}">{{ $value('notes') }}</textarea>
      </div>
    </section>
    <aside>
      <section class="module-card">
        <h2>{!! module_icon('tag') !!}Votre prix</h2>
        <dl class="module-summary">
          <div><dt>Prix par personne</dt><dd>{{ module_format_money($price, $cur) }}</dd></div>
          <div class="is-total"><dt>Total</dt><dd data-out="total">{{ module_format_money(module_from_cents(max(1, (int)$value('participants')) * module_cents($price)), $cur) }}</dd></div>
        </dl>
        @include('partials.promo-field')
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('check') !!}Réserver ma place</button></div>
        <p class="module-hint">Réservation immédiate. Paiement sur place ou en ligne (démonstration). Annulation gratuite jusqu’à {!! EXP_CANCEL_HOURS !!} h avant.</p>
      </section>
    </aside>
  </form>
@endif
@endsection
