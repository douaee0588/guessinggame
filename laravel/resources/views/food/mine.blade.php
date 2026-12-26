@extends('layouts.module')

@section('content')
@if ($orders === [])
  <section class="module-card">{!! module_empty_state('tajine', 'Pas encore de commande', 'Un tajine ce soir ? Un couscous vendredi ? Une pastilla pour la fête ?', ['Voir les cuisines', route('food.order')]) !!}</section>
@else
  <section class="module-card">
    <ul class="module-list">
      @foreach ($orders as $i => $o)@php [$statusLabel, $tone] = FOOD_STATUS[$o['status']]; [$modeLabel, $modeIcon] = FOOD_FULFILLMENT[$o['fulfillment']]; @endphp
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon($modeIcon) !!}</span>
          <div>
            <div class="module-spread"><strong>{{ $o['display_name'] }}</strong>{!! module_status($statusLabel, $tone) !!}</div>
            <p class="module-meta">{{ $modeLabel }}{!! $o['occasion'] ? ' · ' . module_h($o['occasion']) . ' · ' . (int)$o['guests'] . ' invités' : '' !!} · pour le {{ module_format_datetime($o['requested_for'], (string)$o['time_zone']) }}</p>
            <p class="module-meta">{{ implode(' · ', array_map(static fn($it) => (int)$it['quantity'] . ' × ' . $it['dish_name'], $o['items'])) }}</p>
            <p><strong>{{ module_format_money((string)$o['total'], (string)$o['currency']) }}</strong>
              {!! module_cents($o['delivery_fee']) > 0 ? '<span class="module-meta">· dont livraison ' . module_h(module_format_money((string)$o['delivery_fee'], (string)$o['currency'])) . '</span>' : '' !!}</p>
            @if ($o['kitchen_note'])<p class="module-note">{!! module_icon('message') !!}{{ $o['kitchen_note'] }}</p>@endif
            {!! food_steps_html((string)$o['status'], (string)$o['fulfillment']) !!}
            {!! invoice_button('food_orders', $o) !!}
            @if ($o['status'] === 'pending')
              <form method="post" class="module-actions">@csrf<input type="hidden" name="order" value="{{ $o['public_id'] }}">
                <button class="module-button module-button-small module-button-light" type="submit">{!! module_icon('close') !!}Annuler</button></form>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  </section>
@endif
@endsection
