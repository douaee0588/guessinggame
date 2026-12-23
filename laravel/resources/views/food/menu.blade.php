@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre cuisine dans le menu.') !!}</section>
@else
@php
    $menu = food_menu($db, $business['id'], false);
    $settings = food_settings($db, $business['id']);
    $missing = food_catalog_missing($db, $business['id']);
    $currency = (string)$settings['currency'];
    $count = array_sum(array_map('count', $menu));
@endphp

  @if ((int)$settings['is_open'] !== 1)
    <p class="module-flash module-flash-error" role="status">{!! module_icon('ban') !!}Les commandes sont suspendues : vos clients voient la carte mais ne peuvent pas commander.</p>
  @endif

  <section class="module-card" id="carte">
    <div class="module-card-head"><h2>{!! module_icon('utensils') !!}Votre carte</h2><span class="module-meta">{!! $count !!} plat(s)</span></div>
    @if ($menu === [])
      {!! module_empty_state('tajine', 'Votre carte est vide', 'Ajoutez vos plats, ou importez les grands classiques marocains en un clic juste en dessous.', ['Importer les classiques', '#classiques']) !!}
    @else
@foreach ($menu as $category => $dishes)
      <div class="module-menu-section">
        <h3>{{ FOOD_CATEGORIES[$category] }} <span class="module-chip">{{ count($dishes) }}</span></h3>
        <ul class="module-dishes">
          @foreach ($dishes as $dish)@php $on = (int)$dish['is_available'] === 1; @endphp
            @php $photo = business_media_offer('dish', $dish['id']) ?? food_dish_photo((string)$dish['name'], $business['public_id']); @endphp
            <li class="module-dish{!! $photo ? ' has-photo' : '' !!}">
              @if ($photo)<img class="module-dish-photo" src="{{ module_url($photo) }}" alt="" loading="lazy" width="96" height="96">@endif
              <div>
                <h4>{{ $dish['name'] }} {!! $on ? '' : module_status('Épuisé', 'off') !!}</h4>
                @if ($dish['description'])<p class="module-meta">{{ $dish['description'] }}</p>@endif
                {!! food_badges($dish) !!}
                <details class="food-edit"{!! trim((string)$dish['ingredients']) === '' ? ' open' : '' !!}>
                  <summary>{!! trim((string)$dish['ingredients']) === '' ? 'Composition à renseigner' : 'Composition, allergènes et repères santé' !!}</summary>
                  <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="composition"><input type="hidden" name="dish_id" value="{{ (int)$dish['id'] }}">
                    {!! food_composition_fields_html($dish, 'd' . (int)$dish['id'] . '-') !!}
                    <div class="module-actions"><button class="module-button module-button-small" type="submit">{!! module_icon('check') !!}Enregistrer</button></div>
                  </form>
                </details>
              </div>
              <div class="module-stack">
                {!! module_edit_link($business, (int)$dish['id']) !!}
                <form method="post" class="module-inline">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="price"><input type="hidden" name="dish_id" value="{{ (int)$dish['id'] }}">
                  <label class="module-sr-only" for="price-{{ (int)$dish['id'] }}">Prix de {{ $dish['name'] }}</label>
                  <input id="price-{{ (int)$dish['id'] }}" name="price" inputmode="decimal" size="6" value="{{ number_format((float)$dish['price'], 2, '.', '') }}">
                  <button class="module-button module-button-small module-button-light" type="submit">OK</button></form>
                <form method="post" class="module-inline">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="toggle"><input type="hidden" name="dish_id" value="{{ (int)$dish['id'] }}">
                  <button class="module-button module-button-small module-button-ghost" type="submit">{!! $on ? 'Marquer épuisé' : 'Remettre en vente' !!}</button></form>
              </div>
            </li>
          @endforeach
        </ul>
      </div>
    @endforeach
@endif
  </section>

  @if ($missing !== [])
  <section class="module-card" id="classiques">
    <h2>{!! module_icon('sparkle') !!}Importer les classiques marocains</h2>
    <p class="module-meta">Des recettes déjà décrites, avec un prix suggéré en MAD. Cochez celles que vous cuisinez : vous pourrez changer les prix ensuite.</p>
    <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="import">
      <ul class="module-dishes">
        @foreach ($missing as $dish)
          <li class="module-dish">
            <label class="module-check"><input type="checkbox" name="slugs[]" value="{{ $dish['slug'] }}">
              <span><strong>{{ $dish['name'] }}</strong> <span class="module-meta">· {{ FOOD_CATEGORIES[$dish['category']] }}</span><br>
              <span class="module-meta">{{ $dish['description'] }}</span></span></label>
            <span class="module-dish-price">{{ module_format_money((string)$dish['suggested_price'], 'MAD') }}</span>
          </li>
        @endforeach
      </ul>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('plus') !!}Ajouter à ma carte</button></div>
    </form>
  </section>
  @endif

  <div class="module-two">
    <section class="module-card" id="ajouter">
      <h2>{!! module_icon($editRow ? 'sliders' : 'plus') !!}{!! $editRow ? 'Modifier la fiche' : 'Nouveau plat' !!}</h2>
      @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
      <form method="post" enctype="multipart/form-data" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="add_dish">@if ($editRow)<input type="hidden" name="edit_id" value="{{ (int)$editRow['id'] }}">@endif
      {!! module_photo_field($editRow ? (business_media_offer('dish', $editRow['id']) ?? food_dish_photo((string)$editRow['name'], $business['public_id'])) : null) !!}
        <div class="module-row">
          <div><label for="name">Nom</label><input id="name" name="name" maxlength="120" required value="{{ $value('name') }}" placeholder="Tajine de poisson à la chermoula"></div>
          <div><label for="category">Catégorie</label><select id="category" name="category">@foreach (FOOD_CATEGORIES as $k => $l)<option value="{!! $k !!}" {!! $value('category') === $k ? 'selected' : '' !!}>{{ $l }}</option>@endforeach</select></div>
        </div>
        <label for="description">Description <span class="module-optional">(facultatif)</span></label>
        <textarea id="description" name="description" rows="2" maxlength="500" data-counter>{{ $value('description') }}</textarea>
        <div class="module-row">
          <div><label for="price">Prix ({{ $currency }})</label><input id="price" name="price" inputmode="decimal" required value="{{ $value('price') }}"></div>
          <div><label for="serves">Pour combien de personnes</label><input id="serves" name="serves" type="number" min="1" max="100" value="{{ $value('serves') }}"></div>
          <div><label for="region">Région <span class="module-optional">(facultatif)</span></label><input id="region" name="region" maxlength="60" value="{{ $value('region') }}" placeholder="Essaouira"></div>
        </div>
        <div class="module-row">
          <div><label for="spice_level">Épices</label><select id="spice_level" name="spice_level">@foreach (FOOD_SPICE as $k => $l)<option value="{!! $k !!}" {!! $value('spice_level') === (string)$k ? 'selected' : '' !!}>{!! $l !!}</option>@endforeach</select></div>
          <div><label for="min_notice_hours">À commander à l’avance (heures)</label><input id="min_notice_hours" name="min_notice_hours" type="number" min="0" max="168" value="{{ $value('min_notice_hours') }}"></div>
        </div>
        <label class="module-check"><input type="checkbox" name="is_vegetarian" value="1" {!! $value('is_vegetarian') === '1' ? 'checked' : '' !!}> Végétarien</label>
        <div class="module-row">
          <div><label for="day_of_week">Plat du jour <span class="module-optional">(facultatif)</span></label><select id="day_of_week" name="day_of_week"><option value="">Tous les jours</option>@foreach (FOOD_DAYS as $k => $l)<option value="{!! $k !!}" {!! $value('day_of_week') === (string)$k ? 'selected' : '' !!}>Le {!! $l !!}</option>@endforeach</select></div>
        </div>
        <label class="module-check"><input type="checkbox" name="is_formula" value="1" {!! $value('is_formula') === '1' ? 'checked' : '' !!}> Formule complète (entrée, plat, dessert, boisson : détaillez-la dans la description)</label>
        {!! food_composition_fields_html($values, 'new-') !!}
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon($editRow ? 'check' : 'plus') !!}{!! $editRow ? 'Enregistrer' : 'Ajouter' !!}</button>@if ($editRow) <a class="module-button module-button-ghost" href="?business={{ $business['public_id'] }}">Annuler</a>@endif</div>
      </form>
    </section>

    <section class="module-card">
      <h2>{!! module_icon('sliders') !!}Réglages des commandes</h2>
      <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="settings">
        <label class="module-check"><input type="checkbox" name="is_open" value="1" {{ (int)$settings['is_open'] === 1 ? 'checked' : '' }}> J’accepte les commandes en ce moment</label>
        <fieldset class="module-fieldset module-form-spaced"><legend class="module-meta">Façons de commander</legend>
          <label class="module-check"><input type="checkbox" name="accepts_delivery" value="1" {{ (int)$settings['accepts_delivery'] === 1 ? 'checked' : '' }}> Livraison</label>
          <label class="module-check"><input type="checkbox" name="accepts_pickup" value="1" {{ (int)$settings['accepts_pickup'] === 1 ? 'checked' : '' }}> À emporter</label>
          <label class="module-check"><input type="checkbox" name="accepts_events" value="1" {{ (int)$settings['accepts_events'] === 1 ? 'checked' : '' }}> Événements (fêtes, mariages, ftour…)</label>
        </fieldset>
        <div class="module-row">
          <div><label for="delivery_fee">Frais de livraison</label><input id="delivery_fee" name="delivery_fee" inputmode="decimal" value="{{ $settings['delivery_fee'] }}"></div>
          <div><label for="free_delivery_from">Offerte dès <span class="module-optional">(facultatif)</span></label><input id="free_delivery_from" name="free_delivery_from" inputmode="decimal" value="{{ (string)($settings['free_delivery_from'] ?? '') }}"></div>
          <div><label for="min_order_amount">Commande minimum</label><input id="min_order_amount" name="min_order_amount" inputmode="decimal" value="{{ $settings['min_order_amount'] }}"></div>
        </div>
        <div class="module-row">
          <div><label for="prep_minutes">Préparation (minutes)</label><input id="prep_minutes" name="prep_minutes" type="number" min="10" max="600" required value="{{ (int)$settings['prep_minutes'] }}"></div>
          <div><label for="delivery_minutes">Livraison (minutes, en moyenne)</label><input id="delivery_minutes" name="delivery_minutes" type="number" min="5" max="240" value="{{ (string)($settings['delivery_minutes'] ?? '') }}"></div>
          <div><label for="event_min_notice_hours">Événement : délai (heures)</label><input id="event_min_notice_hours" name="event_min_notice_hours" type="number" min="0" max="720" required value="{{ (int)$settings['event_min_notice_hours'] }}"></div>
          <div><label for="event_min_guests">Événement : invités min.</label><input id="event_min_guests" name="event_min_guests" type="number" min="1" max="2000" required value="{{ (int)$settings['event_min_guests'] }}"></div>
        </div>
        <label for="delivery_area">Zone de livraison <span class="module-optional">(affichée aux clients)</span></label>
        <input id="delivery_area" name="delivery_area" maxlength="255" value="{{ (string)($settings['delivery_area'] ?? '') }}" placeholder="Fès médina, Ville nouvelle, Agdal">
        <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('check') !!}Enregistrer</button></div>
      </form>
    </section>
  </div>
@endif
@endsection
