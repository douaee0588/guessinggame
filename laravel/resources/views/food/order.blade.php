@extends('layouts.module')

@section('content')
@if (!$open)<p class="module-flash module-flash-error" role="status">{!! module_icon('clock') !!}Cette cuisine ne prend pas de commandes pour le moment. Vous pouvez consulter sa carte.</p>@endif

@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif

{!! food_health_profile_html() !!}

<form method="post" id="food-order" class="module-checkout" data-quote="food" data-currency="{{ $currency }}"
      data-delivery-fee="{{ $settings['delivery_fee'] }}" data-free-from="{{ (string)($settings['free_delivery_from'] ?? '0') }}">
  <section class="module-card">
    @csrf<input type="hidden" name="kitchen" value="{{ $business['public_id'] }}">
    @php $room = FOOD_KITCHEN_ROOMS[$business['public_id']] ?? null; @endphp
    @if ($room !== null && is_file(public_path() . '/assets/food/photos/' . $room . '.webp'))
      <figure class="module-food-room"><img src="{{ module_url('assets/food/photos/' . $room . '.webp') }}" alt="La salle de {{ $business['display_name'] }}" loading="lazy"><figcaption>{!! module_icon('home') !!}Notre salle</figcaption></figure>
    @endif
    @php $kitchen = FOOD_KITCHEN_KITCHENS[$business['public_id']] ?? null; @endphp
    @if ($kitchen !== null && is_file(public_path() . '/assets/food/photos/' . $kitchen . '.webp'))
      <figure class="module-food-room"><img src="{{ module_url('assets/food/photos/' . $kitchen . '.webp') }}" alt="La cuisine de {{ $business['display_name'] }}" loading="lazy"><figcaption>{!! module_icon('utensils') !!}Notre cuisine</figcaption></figure>
    @endif
    <h2>{!! module_icon('utensils') !!}La carte</h2>
    <ul class="module-food-times">
      <li>{!! module_icon('clock') !!}Préparation : environ {{ (int)$settings['prep_minutes'] }} min</li>
      @if (isset($modes['delivery']) && !empty($settings['delivery_minutes']))<li>{!! module_icon('truck') !!}Livraison : environ {{ (int)$settings['delivery_minutes'] }} min</li>
        <li>{!! module_icon('check') !!}Chez vous en {{ (int)$settings['prep_minutes'] + (int)$settings['delivery_minutes'] }} min environ</li>@endif
    </ul>
    @if ($menu === []){!! module_empty_state('tajine', 'La carte arrive bientôt', 'Cette cuisine n’a pas encore de plat disponible.') !!}@endif
    @php $sides = food_menu_by_taste($menu); @endphp
    @if (count($sides) > 1)
      <nav class="module-taste-nav" aria-label="Côtés de la carte">@foreach ($sides as $taste => $groups)<a href="#taste-{!! $taste !!}">{{ FOOD_TASTES[$taste] }} <small>({!! array_sum(array_map('count', $groups)) !!})</small></a>@endforeach</nav>
    @endif
    @foreach ($sides as $taste => $groups)
    <div class="module-taste module-taste-{!! $taste !!}" id="taste-{!! $taste !!}">
    <h3 class="module-taste-title">{{ FOOD_TASTES[$taste] }}</h3>
    @foreach ($groups as $category => $dishes)
      <div class="module-menu-section">
        <h3>{{ FOOD_CATEGORIES[$category] ?? 'Formules complètes' }}</h3>
        <ul class="module-dishes">
          @foreach ($dishes as $dish)@php $field = 'qty-' . $dish['public_id']; $qty = (string)($quantities[$dish['public_id']] ?? '0'); @endphp
            @php $photo = business_media_offer('dish', $dish['id'] ?? 0) ?? food_dish_photo((string)$dish['name'], $business['public_id']); @endphp
            <li class="module-dish{!! $photo ? ' has-photo' : '' !!}" data-dish>
              @if ($photo)<img class="module-dish-photo" src="{{ module_url($photo) }}" alt="{{ $dish['name'] }}" loading="lazy" width="96" height="96">@endif
              <div>
                {!! module_popular_badge($dish, 'Plat le plus commandé') !!}{!! food_day_badge($dish, (string)$business['time_zone']) !!}
                <h4><label for="{{ $field }}">{{ $dish['name'] }}</label></h4>
                @if ($dish['description'])<p class="module-meta">{{ $dish['description'] }}</p>@endif
                @if ($dish['daily_stock'] !== null)<p class="module-meta">{{ (int)$dish['daily_stock'] }} portion(s) par jour</p>@endif
                {!! food_badges($dish) !!}
                {!! food_composition_html($dish) !!}
              </div>
              <div class="module-stack">
                {!! offer_badge_html($dish) !!}
                <span class="module-dish-price">{!! offer_old_price_html($dish, $currency) !!}{{ module_format_money((string)$dish['price'], $currency) }}</span>
                <span class="module-qty">
                  <button type="button" data-step="-1" aria-label="Retirer un {{ $dish['name'] }}">−</button>
                  <input id="{{ $field }}" name="qty[{{ $dish['public_id'] }}]" type="number" min="0" max="{!! FOOD_MAX_ITEMS !!}" inputmode="numeric" value="{{ $qty }}" data-price="{{ $dish['price'] }}">
                  <button type="button" data-step="1" aria-label="Ajouter un {{ $dish['name'] }}">+</button>
                </span>
              </div>
            </li>
          @endforeach
        </ul>
      </div>
    @endforeach
    </div>
    @endforeach
  </section>

  <aside>
    <section class="module-card">
      <h2>{!! module_icon('cart') !!}Votre commande</h2>
      <fieldset class="module-fieldset"><legend class="module-sr-only">Comment recevoir la commande</legend>
        <div class="module-choice-cards">
          @foreach ($modes as $key => [$label, $icon])
            <label><input type="radio" name="fulfillment" value="{!! $key !!}" {!! $value('fulfillment') === $key ? 'checked' : '' !!}><span>{!! module_icon($icon) !!}{{ $label }}</span></label>
          @endforeach
        </div>
      </fieldset>
      <div class="module-form module-form-spaced">
        <label for="requested_for">Pour quand ?</label>
        <input id="requested_for" name="requested_for" type="datetime-local" required value="{{ $value('requested_for') }}">
        <div data-when-event {!! $value('fulfillment') === 'event' ? '' : 'hidden' !!}>
          <div class="module-row">
            <div><label for="occasion">Occasion</label><select id="occasion" name="occasion">@foreach (FOOD_OCCASIONS as $o)<option {!! $value('occasion') === $o ? 'selected' : '' !!}>{{ $o }}</option>@endforeach</select></div>
            <div><label for="guests">Invités</label><input id="guests" name="guests" type="number" min="1" max="5000" value="{{ $value('guests') }}" placeholder="{{ (int)$settings['event_min_guests'] }} min."></div>
          </div>
          <p class="module-hint">Événements : à commander {{ (int)$settings['event_min_notice_hours'] }} h à l’avance.</p>
        </div>
        <label for="delivery_address">Adresse <span class="module-optional">(livraison ou lieu de l’événement)</span></label>
        <input id="delivery_address" name="delivery_address" maxlength="255" autocomplete="street-address" value="{{ $value('delivery_address') }}">
        <label for="contact_phone">Téléphone</label>
        <input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="{{ $value('contact_phone') }}">
        <label for="notes">Remarques <span class="module-optional">(allergies, étage…)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="500">{{ $value('notes') }}</textarea>
      </div>
      <dl class="module-summary module-form-spaced">
        <div><dt>Plats</dt><dd data-out="items">{{ module_format_money('0', $currency) }}</dd></div>
        <div data-when-delivery {!! $value('fulfillment') === 'delivery' ? '' : 'hidden' !!}><dt>Livraison{!! $settings['free_delivery_from'] !== null ? ' (offerte dès ' . module_h(module_format_money((string)$settings['free_delivery_from'], $currency)) . ')' : '' !!}</dt><dd data-out="fee">{{ module_format_money((string)$settings['delivery_fee'], $currency) }}</dd></div>
        <div class="is-total"><dt>Total</dt><dd data-out="total">{{ module_format_money('0', $currency) }}</dd></div>
      </dl>
      @if (module_cents($settings['min_order_amount']) > 0)<p class="module-hint">Commande minimum : {{ module_format_money((string)$settings['min_order_amount'], $currency) }}</p>@endif
      @include('partials.promo-field')
      <div class="module-actions"><button class="module-button" type="submit" {!! $open && $menu !== [] ? '' : 'disabled' !!}>{!! module_icon('send') !!}Commander</button></div>
      <p class="module-hint">Paiement à la livraison, au retrait ou en ligne (démonstration). La cuisine confirme votre commande avant de la préparer.</p>
    </section>
  </aside>
</form>
@endsection
