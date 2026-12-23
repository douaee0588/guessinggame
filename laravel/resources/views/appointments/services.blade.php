@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre entreprise dans le menu.') !!}</section>
@else
@php $services = appt_services($db, $business['id'], false); $settings = appt_settings($db, $business['id']); $closed = appt_closed_days($settings); @endphp
  <section class="module-card">
    <div class="module-card-head"><h2>{!! module_icon($vocab['icon']) !!}Prestations</h2><span class="module-meta">{{ count($services) }} prestation(s)</span></div>
    @if ($services === [])
      {!! module_empty_state($vocab['icon'], 'Aucune prestation', $driver ? 'Ajoutez par exemple « Transfert aéroport Marrakech-Menara ».' : 'Ajoutez votre première prestation avec sa durée et son prix.', ['Ajouter une prestation', '#ajouter']) !!}
    @else
      <ul class="module-list">
        @foreach ($services as $i => $s)@php $on = (int)$s['is_active'] === 1; @endphp
          <li class="module-list-item{!! $on ? '' : ' is-off' !!}">
            @if ($photo = appt_service_photo($typeKey, $s, $business['public_id']))<img class="module-spa-photo" src="{{ module_url($photo) }}" alt="" loading="lazy">@else<span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon($vocab['icon']) !!}</span>@endif
            <div>
              <div class="module-spread"><strong>{{ $s['name'] }}</strong>{!! $on ? module_status((int)$s['upcoming'] . ' à venir', 'ok') : module_status('Retirée', 'off') !!}</div>
              @if ($s['description'])<p class="module-meta">{{ $s['description'] }}</p>@endif
              <ul class="module-specs">@if ((int)($s['is_pack'] ?? 0) === 1)<li>{!! module_icon('sparkle') !!}Pack</li>@endif<li>{!! module_icon('clock') !!}{{ (int)$s['duration_minutes'] }} min</li><li>{{ module_format_money((string)$s['price'], (string)$s['currency']) }}</li>@if ((int)$s['needs_address'] === 1)<li>{!! module_icon('location') !!}Adresse demandée</li>@endif</ul>
              <form method="post" class="module-actions">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="toggle"><input type="hidden" name="service_id" value="{{ (int)$s['id'] }}">
                {!! module_edit_link($business, (int)$s['id']) !!}
                <button class="module-button module-button-small module-button-ghost" type="submit">{!! $on ? 'Retirer' : 'Proposer' !!}</button></form>
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <div class="module-two">
    <section class="module-card" id="ajouter">
      <h2>{!! module_icon($editRow ? 'sliders' : 'plus') !!}{!! $editRow ? 'Modifier la fiche' : 'Nouvelle prestation' !!}</h2>
      @if (isset($errors['add']))<ul class="module-errors" role="alert"><li>{{ $errors['add'] }}</li></ul>@endif
      <form method="post" enctype="multipart/form-data" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="add">@if ($editRow)<input type="hidden" name="edit_id" value="{{ (int)$editRow['id'] }}">@endif
      {!! module_photo_field($editRow ? appt_service_photo($typeKey, $editRow, $business['public_id']) : null) !!}
        <label for="name">Nom</label>
        <input id="name" name="name" maxlength="120" required value="{{ $value('name') }}" placeholder="{{ match ($typeKey) { 'photo_studio' => 'Séance photo famille (20 photos retouchées)', 'driver_service' => 'Transfert aéroport → centre-ville', default => 'Hammam traditionnel + gommage au savon noir' } }}">
        <label for="description">Description <span class="module-optional">(facultatif)</span></label>
        <input id="description" name="description" maxlength="500" value="{{ $value('description') }}">
        <div class="module-row">
          <div><label for="duration_minutes">Durée (minutes)</label><input id="duration_minutes" name="duration_minutes" type="number" min="10" max="720" step="5" required value="{{ $value('duration_minutes') }}"></div>
          <div><label for="price">Prix (MAD)</label><input id="price" name="price" inputmode="decimal" required value="{{ $value('price') }}" placeholder="{!! $driver ? '300' : '250' !!}"></div>
        </div>
        <label for="includes">Ce qui est compris <span class="module-optional">(facultatif, un élément par ligne)</span></label>
        <textarea id="includes" name="includes" rows="4" maxlength="1500" placeholder="{{ match ($typeKey) { 'photo_studio' => "Maquillage léger\nCaftan fourni\nDeux décors", 'driver_service' => "Eau fraîche\nWi-Fi à bord\nAide pour les bagages", default => "Vapeur dans le hammam\nSavon noir à l’eucalyptus\nGommage au gant kessa\nThé à la menthe" } }}">{{ $value('includes') }}</textarea>
        @if ($typeKey === 'photo_studio')
        <div class="module-row">
          <div><label for="photos_count">Photos retouchées</label><input id="photos_count" name="photos_count" type="number" min="1" max="1000" value="{{ $value('photos_count') }}" placeholder="15"></div>
          <div><label for="delivery_days">Livrées en (jours)</label><input id="delivery_days" name="delivery_days" type="number" min="0" max="120" value="{{ $value('delivery_days') }}" placeholder="7"></div>
        </div>
        @endif
        <label class="module-check"><input type="checkbox" name="is_pack" value="1" {!! $value('is_pack') === '1' ? 'checked' : '' !!}> C’est un pack (plusieurs soins ou services ensemble)</label>
        @if ($driver)<label for="vehicle">Véhicule <span class="module-optional">(facultatif)</span></label><input id="vehicle" name="vehicle" maxlength="150" value="{{ $value('vehicle') }}" placeholder="Mercedes Classe V, 7 places, climatisée">@endif
        @if ($driver)<label class="module-check"><input type="checkbox" name="needs_address" value="1" {!! $value('needs_address') === '1' ? 'checked' : '' !!}> Demander l’adresse de prise en charge et la destination</label>@endif
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon($editRow ? 'check' : 'plus') !!}{!! $editRow ? 'Enregistrer' : 'Ajouter' !!}</button>@if ($editRow) <a class="module-button module-button-ghost" href="?business={{ $business['public_id'] }}">Annuler</a>@endif</div>
      </form>
    </section>

    <section class="module-card">
      <h2>{!! module_icon('clock') !!}Horaires et capacité</h2>
      @if (isset($errors['settings']))<ul class="module-errors" role="alert"><li>{{ $errors['settings'] }}</li></ul>@endif
      <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="settings">
        <div class="module-row">
          <div><label for="opens_at">Ouverture</label><input id="opens_at" name="opens_at" type="time" required value="{{ substr((string)$settings['opens_at'], 0, 5) }}"></div>
          <div><label for="closes_at">Fermeture</label><input id="closes_at" name="closes_at" type="time" required value="{{ substr((string)$settings['closes_at'], 0, 5) }}"></div>
        </div>
        <fieldset class="module-fieldset"><legend>Jours fermés</legend>
          <div class="module-chips">@foreach ([1, 2, 3, 4, 5, 6, 0] as $d)<label class="module-check"><input type="checkbox" name="closed_days[]" value="{!! $d !!}" {!! in_array($d, $closed, true) ? 'checked' : '' !!}> {!! APPT_DAYS[$d] !!}</label>@endforeach</div>
        </fieldset>
        <div class="module-row">
          <div><label for="capacity">En parallèle ({{ $vocab['unit'] }})</label><input id="capacity" name="capacity" type="number" min="1" max="50" required value="{{ (int)$settings['capacity'] }}"></div>
          <div><label for="slot_step_minutes">Un créneau toutes les</label><select id="slot_step_minutes" name="slot_step_minutes">@foreach ([15, 30, 45, 60, 90, 120] as $m)<option value="{!! $m !!}" {{ (int)$settings['slot_step_minutes'] === $m ? 'selected' : '' }}>{!! $m !!} min</option>@endforeach</select></div>
        </div>
        <div class="module-row">
          <div><label for="min_notice_hours">Délai minimum (heures)</label><input id="min_notice_hours" name="min_notice_hours" type="number" min="0" max="240" required value="{{ (int)$settings['min_notice_hours'] }}"></div>
          <div><label for="booking_days_ahead">Réservable jusqu’à (jours)</label><input id="booking_days_ahead" name="booking_days_ahead" type="number" min="1" max="180" required value="{{ (int)$settings['booking_days_ahead'] }}"></div>
        </div>
        @if ($typeKey === 'hammam_spa')
        <div class="module-row">
          <div><label for="women_hours">Horaires femmes <span class="module-optional">(facultatif)</span></label><input id="women_hours" name="women_hours" maxlength="150" value="{{ (string)($settings['women_hours'] ?? '') }}" placeholder="Tous les jours, 9 h – 15 h"></div>
          <div><label for="men_hours">Horaires hommes <span class="module-optional">(facultatif)</span></label><input id="men_hours" name="men_hours" maxlength="150" value="{{ (string)($settings['men_hours'] ?? '') }}" placeholder="Tous les jours, 15 h – 21 h"></div>
        </div>
        @endif
        @if ($driver)<label for="languages">Langues parlées par vos chauffeurs <span class="module-optional">(facultatif)</span></label><input id="languages" name="languages" maxlength="120" value="{{ (string)($settings['languages'] ?? '') }}" placeholder="Arabe, français, anglais, espagnol">@endif
        <label class="module-check"><input type="checkbox" name="auto_confirm" value="1" {{ (int)$settings['auto_confirm'] === 1 ? 'checked' : '' }}> Confirmer automatiquement les rendez-vous</label>
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('check') !!}Enregistrer</button></div>
      </form>
    </section>
  </div>
@endif
@endsection
