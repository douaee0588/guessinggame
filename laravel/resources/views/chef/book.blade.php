@extends('layouts.module')

@section('content')
@if (!$open)<p class="module-flash module-flash-error" role="status">{!! module_icon('clock') !!}Ce chef est complet pour le moment.</p>@endif

@if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif

@if ($profile['bio'] || $profile['specialties'] || !empty($profile['extras']) || !empty($profile['diets']))
<section class="module-card">
  @if ($profile['bio'])<p>{!! nl2br(module_h((string)$profile['bio'])) !!}</p>@endif
  <dl class="module-facts">
    @if ($profile['specialties'])<div><dt>Spécialités</dt><dd>{{ $profile['specialties'] }}</dd></div>@endif
    <div><dt>Se déplace à</dt><dd>{{ (string)($profile['cities_served'] ?: $business['city']) }}</dd></div>
    <div><dt>Invités</dt><dd>{{ (int)$profile['min_guests'] }} à {{ (int)$profile['max_guests'] }}</dd></div>
    <div><dt>Réserver</dt><dd>{{ (int)$profile['min_notice_days'] }} jour(s) avant</dd></div>
  </dl>
  @if (!empty($profile['tasting']))<p class="module-chef-tasting">{!! module_icon('utensils') !!}<span><strong>Dégustation</strong> {{ $profile['tasting'] }}</span></p>@endif
  @if (!empty($profile['diets']))
    <h3 class="module-exp-label">Régimes acceptés</h3>
    <ul class="module-room-amenities">@foreach (array_filter(array_map('trim', explode(',', (string)$profile['diets'])), 'strlen') as $diet)<li>{!! module_icon('leaf') !!}{{ mb_strtoupper(mb_substr($diet, 0, 1)) . mb_substr($diet, 1) }}</li>@endforeach</ul>
  @endif
  @if (($extras = chef_extras($profile['extras'] ?? null)) !== [])
    <h3 class="module-exp-label">Options en plus (à demander dans « Remarques et options »)</h3>
    <ul class="module-exp-extras">@foreach ($extras as [$extraName, $extraPrice])<li>{!! module_icon('plus') !!}<span><strong>{{ $extraName }}</strong>{!! $extraPrice !== '' ? ' ' . module_h($extraPrice) : '' !!}</span></li>@endforeach</ul>
  @endif
</section>
@endif

@php $chefDishes = chef_dishes($db, $business['id']); $menuPhotos = chef_menu_photo_map($db); @endphp

@if ($chefDishes !== [])
<section class="module-card">
  <h2>{!! module_icon('utensils') !!}Les plats du chef</h2>
  <p class="module-hint">Chaque plat avec sa composition. Les menus ci-dessous les servent en table complète.</p>
  <ul class="module-chef-dishes">
    @foreach ($chefDishes as $dish)
      <li>@if ($dish['photo_path'])<img src="{{ module_url((string)$dish['photo_path']) }}" alt="{{ $dish['name'] }}" loading="lazy">@endif
        <div><strong>{{ $dish['name'] }}</strong>@if ($dish['composition'])<span class="module-meta">{{ $dish['composition'] }}</span>@endif</div></li>
    @endforeach
  </ul>
</section>
@endif

<form method="post" id="chef-booking" class="module-checkout" data-quote="chef" data-currency="{{ $currency }}" data-travel-fee="{{ $profile['travel_fee'] }}">
  <section class="module-card">
    @csrf<input type="hidden" name="chef" value="{{ $business['public_id'] }}">
    <h2>{!! module_icon('utensils') !!}Choisissez un menu</h2>
    @if ($menus === []){!! module_empty_state('chef', 'Pas encore de menu', 'Ce chef prépare sa carte.') !!}@endif
    <ul class="module-dishes">
      @foreach ($menus as $menu)
        <li class="module-dish">
          <label class="module-check"><input type="radio" name="menu" value="{{ $menu['public_id'] }}" data-price="{{ $menu['price_per_guest'] }}" {!! $value('menu') === $menu['public_id'] ? 'checked' : '' !!} required>
            <span><strong>{{ $menu['title'] }}</strong> <span class="module-meta">· {{ CHEF_CUISINES[$menu['cuisine']] }} · dès {{ (int)$menu['min_guests'] }} invités</span>
              @if ($menu['description'])<br><span class="module-meta">{{ $menu['description'] }}</span>@endif</span></label>
          <span class="module-dish-price">{{ module_format_money((string)((float)$menu['price_per_guest'] * (int)$menu['min_guests']), $currency) }} <span class="module-meta">la table de {{ (int)$menu['min_guests'] }}</span><br><span class="module-meta">{{ module_format_money((string)$menu['price_per_guest'], $currency) }} / invité</span></span>
          <div class="module-dish-wide">
            @php $menuPhoto = $menuPhotos[$menu['public_id']] ?? null; @endphp
            @if ($menuPhoto !== null)<img class="module-chef-menu-photo" src="{{ module_url($menuPhoto) }}" alt="" loading="lazy">@endif
            <ol class="module-courses">@foreach (explode("\n", (string)$menu['courses']) as $course)@php $courseDish = chef_course_dish($course, $chefDishes); @endphp<li{!! $courseDish && $courseDish['photo_path'] ? ' class="has-photo"' : '' !!}><span class="module-course-row">@if ($courseDish && $courseDish['photo_path'])<img src="{{ module_url((string)$courseDish['photo_path']) }}" alt="" loading="lazy">@endif<span>{{ $course }}@if ($courseDish && $courseDish['composition'])<small>{{ $courseDish['composition'] }}</small>@endif</span></span></li>@endforeach</ol>
            <ul class="module-specs">
              @if ((int)$menu['includes_groceries'] === 1)<li>{!! module_icon('cart') !!}Courses comprises</li>@endif
              @if ((int)$menu['includes_service'] === 1)<li>{!! module_icon('sparkle') !!}Service à table et vaisselle</li>@endif
              @if ((int)($menu['includes_cleanup'] ?? 0) === 1)<li>{!! module_icon('check') !!}Rangement compris</li>@endif
            </ul>
          </div>
        </li>
      @endforeach
    </ul>
  </section>

  <aside>
    <section class="module-card">
      <h2>{!! module_icon('calendar') !!}Votre repas</h2>
      <div class="module-form">
        <label for="event_at">Date et heure</label>
        <input id="event_at" name="event_at" type="datetime-local" required min="{{ $earliest->format('Y-m-d') . 'T00:00' }}" value="{{ $value('event_at') }}">
        {!! booked_card(auth_db(), 'chef', (int)$business['id'], (string)$business['time_zone']) !!}
        <div class="module-row">
          <div><label for="guests">Invités</label><input id="guests" name="guests" type="number" required min="{{ (int)$profile['min_guests'] }}" max="{{ (int)$profile['max_guests'] }}" value="{{ $value('guests') }}"></div>
          <div><label for="occasion">Occasion</label><select id="occasion" name="occasion">@foreach (CHEF_OCCASIONS as $k => $l)<option value="{!! $k !!}" {!! $value('occasion') === $k ? 'selected' : '' !!}>{{ $l }}</option>@endforeach</select></div>
        </div>
        <label for="address">Adresse</label>
        <input id="address" name="address" maxlength="255" required autocomplete="street-address" value="{{ $value('address') }}">
        <div class="module-row">
          <div><label for="city_field">Ville</label><input id="city_field" name="city" maxlength="100" required value="{{ $value('city') }}"></div>
          <div><label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="{{ $value('contact_phone') }}"></div>
        </div>
        <label for="dietary_notes">Remarques et options : allergies, régime, serveur, décoration… <span class="module-optional">(facultatif)</span></label>
        <textarea id="dietary_notes" name="dietary_notes" rows="2" maxlength="500" placeholder="Une invitée sans gluten, pas de fruits de mer…">{{ $value('dietary_notes') }}</textarea>
      </div>
      <dl class="module-summary module-form-spaced">
        <div><dt>Menu × invités</dt><dd data-out="food">—</dd></div>
        <div><dt>Déplacement</dt><dd>{{ module_format_money((string)$profile['travel_fee'], $currency) }}</dd></div>
        <div class="is-total"><dt>Total</dt><dd data-out="total">—</dd></div>
      </dl>
      @include('partials.promo-field')
      <div class="module-actions"><button class="module-button" type="submit" {!! $open && $menus !== [] ? '' : 'disabled' !!}>{!! module_icon('send') !!}Envoyer la demande</button></div>
      <p class="module-hint">Le chef confirme sous 24 h. Annulation gratuite jusqu’à 48 h avant le repas.</p>
    </section>
  </aside>
</form>
@endsection
