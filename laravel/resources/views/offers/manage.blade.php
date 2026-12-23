@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') !!}</section>
@elseif (!$type)
  <section class="module-card">{!! module_empty_state('sparkle', 'Pas encore pour ce métier', 'Les offres spéciales concernent les voitures, les caftans et vélos, les prestations et les plats.') !!}</section>
@else
@php $items = offer_items($db, $business['id'], $type); $offers = offer_list($db, $business['id']); @endphp
  <section class="module-card">
    <div class="module-card-head"><h2>{!! module_icon('sparkle') !!}Vos offres</h2><span class="module-meta">{{ count($offers) }} offre(s)</span></div>
    <p class="module-meta">Conseil : ne mettez pas tout en promotion. Choisissez quelques articles : le client les repère grâce au badge.</p>
    @if ($offers === [])
      {!! module_empty_state('sparkle', 'Aucune offre', 'Créez une offre ci-dessous, par exemple −15 % pour le Nouvel an sur deux articles.') !!}
    @else
      <ul class="module-list">
        @foreach ($offers as $offer)@php $item = $items[(int)$offer['item_id']] ?? null; @endphp
@continue(!$item)@php
$state = $offer['ends_on'] < $today ? ['Terminée', 'off'] : ($offer['starts_on'] > $today ? ['À venir', 'warn'] : ['En cours', 'ok']);
            $new = module_from_cents((int)round(module_cents($item['price']) * (100 - (int)$offer['percent_off']) / 100));
@endphp
          <li class="module-spread">
            <div><strong>{{ $item['label'] }}</strong>
              <p class="module-meta">{{ OFFER_OCCASIONS[$offer['occasion']] }} · −{{ (int)$offer['percent_off'] }} % · du {{ date('d/m/Y', strtotime($offer['starts_on'])) }} au {{ date('d/m/Y', strtotime($offer['ends_on'])) }}</p>
              <p class="module-meta"><s>{{ module_format_money((string)$item['price'], (string)$item['currency']) }}</s> → <strong>{{ module_format_money($new, (string)$item['currency']) }}</strong></p></div>
            <div class="module-inline">{!! module_status($state[0], $state[1]) !!}
              <form method="post" class="module-inline">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="delete"><input type="hidden" name="offer_id" value="{{ (int)$offer['id'] }}">
                <button class="module-button module-button-small module-button-light" type="submit">Retirer</button></form></div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="module-card" id="create">
    <h2>{!! module_icon('plus') !!}Nouvelle offre</h2>
    @if ($errors !== [])<ul class="module-errors" role="alert">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="create">
      <label for="item">{{ OFFER_ITEM_TYPES[$type][3] }} en offre</label>
      <select id="item" name="item" required><option value="">Choisir…</option>
        @foreach ($items as $id => $item)<option value="{!! $id !!}" {!! $value('item') === (string)$id ? 'selected' : '' !!}>{{ $item['label'] }} · {{ module_format_money((string)$item['price'], (string)$item['currency']) }}</option>@endforeach</select>
      <div class="module-row">
        <div><label for="occasion">Occasion</label><select id="occasion" name="occasion">
          @foreach (OFFER_OCCASIONS as $key => $label)<option value="{!! $key !!}" {!! $value('occasion') === $key ? 'selected' : '' !!}>{{ $label }}</option>@endforeach</select></div>
        <div><label for="percent_off">Réduction (%)</label><input id="percent_off" name="percent_off" type="number" min="5" max="50" required value="{{ $value('percent_off') }}"></div>
      </div>
      <div class="module-row">
        <div><label for="starts_on">Du</label><input id="starts_on" name="starts_on" type="date" required value="{{ $value('starts_on') }}"></div>
        <div><label for="ends_on">Au (inclus)</label><input id="ends_on" name="ends_on" type="date" required value="{{ $value('ends_on') }}"></div>
      </div>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('sparkle') !!}Créer l’offre</button></div>
    </form>
  </section>
@endif
@endsection
