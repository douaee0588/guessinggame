@extends('layouts.module')

@section('content')
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez votre boutique dans le menu.') !!}</section>
@else
@php $bookings = rental_shop_bookings($db, $business['id'], $filter); @endphp
  <section class="module-card">
    <div class="module-card-head">
      {!! module_segmented(RENTAL_FILTERS, $filter, static fn($k) => '?' . http_build_query(['business' => $business['public_id'], 'show' => $k]), 'Filtrer les locations') !!}
      <span class="module-meta">{{ count($bookings) }} location(s)</span>
    </div>
    @if ($bookings === [])
      {!! module_empty_state('key', 'Rien ici pour le moment', $filter === 'todo' ? 'Les nouvelles demandes apparaîtront ici.' : 'Aucune location dans cette liste.') !!}
    @else
      <ul class="module-list">
        @foreach ($bookings as $r)@php
[$label, $tone] = RENTAL_STATUS[$r['status']];
            $next = ['pending' => null, 'confirmed' => ['pickup', 'Remettre au client', 'key'], 'picked_up' => ['return', 'Enregistrer le retour', 'check']][$r['status']] ?? null;
@endphp
          <li class="module-list-item">
            {!! module_avatar($r['first_name'] . ' ' . $r['last_name']) !!}
            <div>
              <div class="module-spread"><strong>{{ (int)$r['quantity'] }} × {{ $r['item_name'] }}{!! $r['size'] ? ' · taille ' . module_h($r['size']) : '' !!}</strong>{!! module_status($label, $tone) !!}</div>
              <p class="module-meta">{!! module_icon('calendar') !!} du {{ module_format_datetime($r['start_date'] . ' 00:00:00', 'UTC', false) }} au {{ module_format_datetime($r['end_date'] . ' 00:00:00', 'UTC', false) }} · {{ (int)$r['days'] }} jour(s)</p>
              <p class="module-meta">{{ $r['first_name'] . ' ' . $r['last_name'] }} · {{ $r['contact_phone'] }}{!! $r['license_number'] ? ' · permis ' . module_h($r['license_number']) : '' !!}</p>
              @if ($r['notes'])<p class="module-note">{!! module_icon('message') !!}{{ $r['notes'] }}</p>@endif
              <p><strong>{{ module_format_money((string)$r['total_price'], (string)$r['currency']) }}</strong> <span class="module-meta">· caution {{ module_format_money((string)$r['deposit_total'], (string)$r['currency']) }}</span></p>
              {!! in_array($r['status'], ['cancelled', 'refused'], true) ? '' : module_steps(RENTAL_STEPS, (string)$r['status'], $r['status'] === 'returned') !!}
              @if ($r['status'] === 'pending')
                <form method="post" class="module-form module-form-spaced">{!! module_form_tokens($business) !!}<input type="hidden" name="booking_id" value="{{ (int)$r['id'] }}"><input type="hidden" name="show" value="{{ $filter }}">
                  <label for="note-{{ (int)$r['id'] }}">Message au client <span class="module-optional">(facultatif)</span></label>
                  <input id="note-{{ (int)$r['id'] }}" name="shop_note" maxlength="500" placeholder="Essayage possible la veille à partir de 16 h">
                  <div class="module-actions">
                    <button class="module-button module-button-small" name="action" value="confirm" type="submit">{!! module_icon('check') !!}Confirmer</button>
                    <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit">{!! module_icon('close') !!}Refuser</button>
                  </div>
                </form>
              @elseif ($next)
                <form method="post" class="module-actions">{!! module_form_tokens($business) !!}<input type="hidden" name="booking_id" value="{{ (int)$r['id'] }}"><input type="hidden" name="show" value="{{ $filter }}">
                  <button class="module-button module-button-small" name="action" value="{!! $next[0] !!}" type="submit">{!! module_icon($next[2]) !!}{!! $next[1] !!}</button></form>
              @endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endif
@endsection
