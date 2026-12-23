@extends('layouts.module')

@section('content')
@php $visit = $tour($space); @endphp

@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form method="post" class="module-checkout">
  <section class="module-card">
    @csrf<input type="hidden" name="space" value="{{ $space['public_id'] }}">
    <h2>{!! module_icon('building') !!}{{ $space['name'] }}</h2>
    <p class="module-meta">{{ ROOM_TYPES[$space['resource_type']] ?? 'Espace' }}{!! $space['capacity'] !== null ? ' · jusqu’à ' . (int)$space['capacity'] . ' personne(s)' : '' !!}</p>
    @if ($visit)<div class="salle-vue" id="visite"><div class="synkra-3d" data-panorama data-src="{{ module_url($visit[0]) }}" role="img" aria-label="{{ ($visit[1] ? 'Photo 360° de ' : 'Photo de ') . $space['name'] }}"></div>
      <p class="module-hint">{!! $visit[1] ? 'Glissez pour regarder tout autour de vous, zoomez avec + et −.' : 'Glissez pour tourner dans la photo, zoomez avec + et −.' !!}</p></div>
    @endif
    @if ($space['description'])<p>{{ $space['description'] }}</p>@endif
    @if ($spaceAmenities !== [])<h3 class="module-room-title">Équipements</h3>{!! $amenityChips($spaceAmenities) !!}@endif
    <div class="module-row module-form-spaced">
      <div><label for="date">Date</label><input id="date" name="date" type="date" required value="{{ $v('date') }}"></div>
      @if (!$daily)<div><label for="start_time">Début</label><select id="start_time" name="start_time">@foreach ($times as $t)<option{!! $t === $v('start_time') ? ' selected' : '' !!}>{!! $t !!}</option>@endforeach</select></div>@endif
      <div><label for="duration_units">Durée ({!! $daily ? 'jours' : 'heures' !!})</label><input id="duration_units" name="duration_units" type="number" min="1" max="{!! $daily ? RESERVATION_MAX_DAYS : RESERVATION_MAX_HOURS !!}" required value="{{ $v('duration_units') }}"></div>
      <div><label for="guest_count">Personnes</label><input id="guest_count" name="guest_count" type="number" min="1" max="{!! max(1, (int)($space['capacity'] ?? 50)) !!}" required value="{{ $v('guest_count') }}"></div>
    </div>
    <div class="module-form module-form-spaced">
      <label for="note">Remarques <span class="module-optional">(facultatif)</span></label>
      <textarea id="note" name="note" rows="2" maxlength="500" placeholder="Matériel, café, accès…">{{ $v('note') }}</textarea>
    </div>
  </section>
  <aside>
    <section class="module-card">
      <h2>{!! module_icon('tag') !!}Votre prix</h2>
      <dl class="module-summary">
        <div><dt>Prix par {!! $unit($space) !!}</dt><dd>{{ module_format_money((string)$space['price'], (string)$space['currency']) }}</dd></div>
        <div class="is-total"><dt>Total ({!! $n = max(1, (int)$v('duration_units')) !!} {!! $unit($space) . ($n > 1 ? 's' : '') !!})</dt><dd>{{ module_format_money(module_from_cents(max(1, (int)$v('duration_units')) * module_cents($space['price'])), (string)$space['currency']) }}</dd></div>
      </dl>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('send') !!}Envoyer la demande</button></div>
      <p class="module-hint">L’espace confirme votre demande par e-mail. Paiement sur place.</p>
    </section>
    <section class="module-card">
      <h2>{!! module_icon('calendar') !!}Formules</h2>
      <dl class="module-summary">
        <div><dt>{!! $daily ? 'À la journée' : 'À l’heure' !!}</dt><dd>{{ module_format_money((string)$space['price'], (string)$space['currency']) }}</dd></div>
        @if (!$daily)<div><dt>Demi-journée (4 h)</dt><dd>{{ module_format_money(module_from_cents(4 * module_cents($space['price'])), (string)$space['currency']) }}</dd></div>@endif
        @if ($space['month_price'] !== null)<div><dt>Au mois</dt><dd>{{ module_format_money((string)$space['month_price'], (string)$space['currency']) }}</dd></div>@endif
      </dl>
      @if ($space['month_price'] !== null)<p class="module-hint">Pour l’abonnement au mois, réservez le premier jour et écrivez « abonnement au mois » dans les remarques : l’espace vous confirme le contrat.</p>@endif
    </section>
    @if ($hoursQ && ($hours = $hoursQ->fetchAll(PDO::FETCH_ASSOC)) !== [])
    <section class="module-card">
      <h2>{!! module_icon('clock') !!}Horaires</h2>
      <dl class="module-summary">
        @foreach ($hours as $h)<div><dt>{!! $dayNames[(int)$h['weekday']] ?? '' !!}</dt><dd>{{ (int)$h['is_closed'] === 1 || $h['opens_at'] === null ? 'Fermé' : substr((string)$h['opens_at'], 0, 5) . ' – ' . substr((string)$h['closes_at'], 0, 5) }}</dd></div>@endforeach
      </dl>
    </section>
    @endif
  </aside>
</form>
@endsection
