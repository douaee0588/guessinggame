@extends('layouts.module')

@section('content')
@if ($bookings === [])
  <section class="module-card">{!! module_empty_state('dress', 'Aucune location', 'Un caftan pour la fête ou un vélo pour le week-end ?', ['Voir les boutiques', route('items.browse')]) !!}</section>
@else
  <section class="module-card">
    <ul class="module-list">
      @foreach ($bookings as $i => $r)@php
[$label, $tone] = RENTAL_STATUS[$r['status']];
          $canCancel = $r['status'] === 'pending' || ($r['status'] === 'confirmed' && $r['start_date'] >= $limit);
@endphp
        <li class="module-list-item">
          <span class="module-avatar module-avatar-square module-tone-{!! $i % 4 !!}" aria-hidden="true">{!! module_icon(RENTAL_KINDS[$r['kind']][1]) !!}</span>
          <div>
            <div class="module-spread"><strong>{{ (int)$r['quantity'] }} × {{ $r['item_name'] }}</strong>{!! module_status($label, $tone) !!}</div>
            <p class="module-meta">{{ $r['display_name'] }} · du {{ module_format_datetime($r['start_date'] . ' 00:00:00', 'UTC', false) }} au {{ module_format_datetime($r['end_date'] . ' 00:00:00', 'UTC', false) }}</p>
            <p><strong>{{ module_format_money((string)$r['total_price'], (string)$r['currency']) }}</strong> <span class="module-meta">· caution {{ module_format_money((string)$r['deposit_total'], (string)$r['currency']) }}</span></p>
            @if ($r['shop_note'])<p class="module-note">{!! module_icon('message') !!}{{ $r['shop_note'] }}</p>@endif
            {!! in_array($r['status'], ['cancelled', 'refused'], true) ? '' : module_steps(RENTAL_STEPS, (string)$r['status'], $r['status'] === 'returned') !!}
            {!! invoice_button('rental_item_bookings', $r) !!}
            @if ($canCancel)
              <form method="post" class="module-actions">@csrf<input type="hidden" name="booking" value="{{ $r['public_id'] }}">
                <button class="module-button module-button-small module-button-light" type="submit">{!! module_icon('close') !!}Annuler</button></form>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  </section>
@endif
@endsection
