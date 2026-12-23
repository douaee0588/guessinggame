@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre cuisine dans le menu.') !!}</section>
@else
@php
    $board = food_board($db, $business['id']);
    $tz = module_business_time_zone($db, $business['id']);
@endphp
  <div class="module-board">
    @foreach (FOOD_BOARD as $column => [$title, , $tone])
      <section class="module-board-col module-tone-{!! $tone !!}" aria-label="{{ $title }}">
        <h2>{{ $title }} <span>{{ count($board[$column]) }}</span></h2>
        @if ($board[$column] === [])<p class="module-board-empty">Aucune commande.</p>@endif
        @foreach ($board[$column] as $order)@php
[$statusLabel, $statusTone] = FOOD_STATUS[$order['status']];
            [$modeLabel, $modeIcon] = FOOD_FULFILLMENT[$order['fulfillment']];
@endphp
          <article class="module-ticket" data-reveal>
            <h3><span>{{ module_short_name($order['first_name'], $order['last_name']) }}</span>{!! module_status($statusLabel, $statusTone) !!}</h3>
            <p class="module-meta">{!! module_icon($modeIcon) !!} {{ $modeLabel }} · pour le <strong>{{ module_format_datetime($order['requested_for'], $tz) }}</strong></p>
            @if ($order['fulfillment'] === 'event')<p class="module-meta">{{ $order['occasion'] }} · {{ (int)$order['guests'] }} invités</p>@endif
            <ul>@foreach ($order['items'] as $item)<li>{{ (int)$item['quantity'] }} × {{ $item['dish_name'] }}</li>@endforeach</ul>
            @if ($order['delivery_address'])<p class="module-meta">{!! module_icon('location') !!} {{ $order['delivery_address'] }}</p>@endif
            <p class="module-meta">{{ $order['contact_phone'] }}{!! $order['notes'] ? ' · « ' . module_h($order['notes']) . ' »' : '' !!}</p>
            <p><strong>{{ module_format_money((string)$order['total'], (string)$order['currency']) }}</strong></p>
            @if ($order['status'] === 'pending')
              <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="order_id" value="{{ (int)$order['id'] }}">
                <label class="module-sr-only" for="kn-{{ (int)$order['id'] }}">Message au client</label>
                <input id="kn-{{ (int)$order['id'] }}" name="kitchen_note" maxlength="500" placeholder="Message au client (facultatif)">
                <div class="module-actions">
                  <button class="module-button module-button-small" name="action" value="accept" type="submit">{!! module_icon('check') !!}Accepter</button>
                  <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit">Refuser</button>
                </div>
              </form>
            @elseif (($next = food_next_label((string)$order['status'], (string)$order['fulfillment'])) !== '')
              <form method="post" class="module-actions">{!! module_form_tokens($business) !!}<input type="hidden" name="order_id" value="{{ (int)$order['id'] }}">
                <button class="module-button module-button-small" name="action" value="next" type="submit">{!! module_icon('arrow-right') !!}{{ $next }}</button></form>
            @endif
          </article>
        @endforeach
      </section>
    @endforeach
  </div>
@endif
@endsection
