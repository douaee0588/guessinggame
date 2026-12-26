@extends('layouts.module')

@section('content')
@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
{!! module_steps(['service' => 'Prestation', 'slot' => 'Jour et heure', 'details' => 'Coordonnées'], !$service ? 'service' : ($chosen ? 'details' : 'slot')) !!}

@if (!$service)
  @if ($services === [])
    <section class="module-card">{!! module_empty_state($vocab['icon'], 'Rien à réserver pour l’instant', 'Cet établissement prépare ses prestations.') !!}</section>
  @else
    @if (!empty($settings['languages']))
      <section class="module-card module-appt-hours">
        <h2>{!! module_icon('message') !!}Nos chauffeurs parlent</h2>
        <ul><li><strong>{{ $settings['languages'] }}</strong><span>Accueil avec une pancarte à votre nom, prix fixe annoncé à l’avance.</span></li></ul>
      </section>
    @endif
    @if (!empty($settings['women_hours']) || !empty($settings['men_hours']))
      <section class="module-card module-appt-hours">
        <h2>{!! module_icon('clock') !!}Horaires du hammam</h2>
        <ul>
          @if (!empty($settings['women_hours']))<li><strong>Femmes</strong><span>{{ $settings['women_hours'] }}</span></li>@endif
          @if (!empty($settings['men_hours']))<li><strong>Hommes</strong><span>{{ $settings['men_hours'] }}</span></li>@endif
        </ul>
      </section>
    @endif
    <section class="module-card">
      <ul class="module-list">
        @foreach ($services as $i => $s)@php $photo = appt_service_photo($typeKey, $s, $business['public_id']); @endphp
          <li class="module-list-item">
            @if ($photo)<img class="module-spa-photo" src="{{ module_url($photo) }}" alt="" loading="lazy">
            @else<span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon($vocab['icon']) !!}</span>@endif
            <div>
              {!! module_popular_badge($s) !!}@if ((int)($s['is_pack'] ?? 0) === 1)<span class="module-pack-badge">{!! module_icon('sparkle') !!}Pack</span>@endif<div class="module-spread"><strong>{{ $s['name'] }}{!! $s['offer'] ?? null ? '<br>' . offer_badge_html($s) : '' !!}</strong><span class="module-favorite-price">{!! offer_old_price_html($s, (string)$s['currency']) !!}{{ module_format_money((string)$s['price'], (string)$s['currency']) }}</span></div>
              @if ($s['description'])<p class="module-meta">{{ $s['description'] }}</p>@endif
              @if (($parts = appt_includes($s['includes'] ?? null)) !== [])
                <details class="module-appt-includes"><summary>{{ (int)($s['is_pack'] ?? 0) === 1 ? 'Ce que comprend le pack' : match ($typeKey) { 'photo_studio' => 'Ce que comprend la séance', 'driver_service' => 'Ce que comprend le trajet', default => 'Ce que comprend le soin' } }} ({{ count($parts) }})</summary>
                  <ul>@foreach ($parts as $part)<li>{!! module_icon('check') !!}{{ $part }}</li>@endforeach</ul></details>
              @endif
              <div class="module-spread"><ul class="module-specs">@foreach (appt_service_specs($s) as [$specIcon, $specText])<li>{!! module_icon($specIcon) !!}{{ $specText }}</li>@endforeach</ul>
                <a class="module-button module-button-small" href="{{ $link(['service' => $s['public_id']]) }}">Choisir{!! module_icon('arrow-right') !!}</a></div>
            </div>
          </li>
        @endforeach
      </ul>
    </section>
    {!! appt_galleries($typeKey, $business['public_id']) !!}
  @endif

@elseif (!$chosen)
  <section class="module-card">
    @php $servicePhoto = appt_service_photo($typeKey, $service, $business['public_id']); @endphp
@if ($servicePhoto)<img class="module-spa-cover" src="{{ module_url($servicePhoto) }}" alt="">@endif
    <div class="module-card-head"><h2>{!! module_icon($vocab['icon']) !!}{{ $service['name'] }}</h2><span class="module-meta">{{ (int)$service['duration_minutes'] }} min · {{ module_format_money((string)$service['price'], (string)$service['currency']) }}</span></div>
    <nav class="module-day-tabs" aria-label="Choisir le jour">
      @foreach ($days as $d)@php $dt = new DateTimeImmutable($d); @endphp
        <a href="{{ $link(['service' => $service['public_id'], 'date' => $d]) }}" {!! $d === $date ? 'aria-current="date"' : '' !!}><span>{!! APPT_DAYS[(int)$dt->format('w')] !!}</span><strong>{!! $dt->format('j') !!}</strong><span>{{ ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int)$dt->format('n') - 1] }}</span></a>
      @endforeach
    </nav>
    @php $free = array_filter($slots, static fn($s) => $s['free']); @endphp
    @if ($free === [])
      {!! module_empty_state('calendar', 'Plus de créneau ce jour-là', 'Choisissez un autre jour.') !!}
    @else
      <div class="module-slots module-slots-compact">
        @foreach ($slots as $slot)
          @if ($slot['free'])<a class="module-slot" href="{{ $link(['service' => $service['public_id'], 'date' => $date, 'time' => $slot['time']]) }}"><strong>{!! $slot['time'] !!}</strong></a>
          @else<span class="module-slot is-off" aria-label="{!! $slot['time'] !!} complet"><strong>{!! $slot['time'] !!}</strong></span>@endif
        @endforeach
      </div>
    @endif
    @if (count($free) < count($slots))
      <details class="slot-wait"><summary>Une heure déjà réservée vous intéresse ? Demandez à être prévenu</summary><div>
        @foreach ($slots as $slot)@continue($slot['free'])
          {!! waiting_button('slot', (int)$service['id'], $date . 'T' . $slot['time'], (new DateTimeImmutable($date . 'T' . $slot['time']))->modify('+' . (int)$service['duration_minutes'] . ' minutes')->format('Y-m-d\TH:i'), $slot['time']) !!}
        @endforeach</div></details>
    @endif
  </section>

@else
@php $needsAddress = (int)$service['needs_address'] === 1; @endphp
  <form method="post" class="module-checkout">
    <section class="module-card">
      @csrf<input type="hidden" name="place" value="{{ $business['public_id'] }}"><input type="hidden" name="service" value="{{ $service['public_id'] }}">
      <input type="hidden" name="date" value="{{ $date }}"><input type="hidden" name="time" value="{{ $time }}">
      <h2>{!! module_icon($vocab['icon']) !!}{{ $service['name'] }}</h2>
      <p class="module-meta">{!! module_icon('calendar') !!} {{ module_format_datetime($chosen['starts_at'], $tz) }} → {{ substr(module_format_datetime($chosen['ends_at'], $tz), -5) }} · <a href="{{ $link(['service' => $service['public_id'], 'date' => $date]) }}">changer</a></p>
      <div class="module-form module-form-spaced">
        @if ($needsAddress)
          <label for="pickup_address">Adresse de prise en charge</label><input id="pickup_address" name="pickup_address" list="trip-places" maxlength="200" required value="{{ $value('pickup_address') }}" placeholder="Aéroport Marrakech-Menara, terminal 1">
          <label for="destination">Destination</label><input id="destination" name="destination" list="trip-places" maxlength="200" required value="{{ $value('destination') }}" placeholder="Riad Dar Anika, Médina">
          @include('partials.trip-form')
        @endif
        <div class="module-row">
          <div><label for="people">{{ $vocab['people'] }}</label><input id="people" name="people" type="number" min="1" max="20" value="{{ $value('people') }}"></div>
          <div><label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="{{ $value('contact_phone') }}"></div>
        </div>
        <label for="notes">Remarques <span class="module-optional">(facultatif)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="{!! $needsAddress ? 'Numéro de vol, nombre de bagages, siège enfant…' : 'Préférences, allergies, tenue souhaitée…' !!}">{{ $value('notes') }}</textarea>
      </div>
    </section>
    <aside>
      <section class="module-card">
        <h2>{!! module_icon('tag') !!}Récapitulatif</h2>
        <dl class="module-summary">
          <div><dt>Durée</dt><dd>{{ (int)$service['duration_minutes'] }} min</dd></div>
          <div class="is-total"><dt>Prix</dt><dd>{{ module_format_money((string)$service['price'], (string)$service['currency']) }}</dd></div>
        </dl>
        @include('partials.promo-field')
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('send') !!}{{ (int)$settings['auto_confirm'] === 1 ? 'Réserver' : 'Envoyer la demande' }}</button></div>
        <p class="module-hint">{{ (int)$settings['auto_confirm'] === 1 ? 'Confirmation immédiate.' : 'L’établissement confirme votre rendez-vous.' }} Paiement sur place ou en ligne (démonstration). Annulation en ligne jusqu’à {!! APPT_CANCEL_HOURS !!} h avant.</p>
      </section>
    </aside>
  </form>
@endif
@endsection
