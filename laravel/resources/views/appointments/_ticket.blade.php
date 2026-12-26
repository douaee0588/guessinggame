{{-- Un rendez-vous dans l'agenda. $mode : « pending » (demandes à confirmer) ou « day » (journée affichée). --}}
@php
    [$label, $tone] = APPT_STATUS[$a['status']];
    $started = $a['starts_at'] <= gmdate('Y-m-d H:i:s');
@endphp
<div class="module-ticket">
  <div class="module-spread"><strong>{{ $a['service_name'] }}</strong>{!! module_status($label, $tone) !!}</div>
  <p class="module-meta">{!! module_icon('clock') !!} {{ $mode === 'pending' ? module_format_datetime($a['starts_at'], $tz) : module_format_datetime($a['starts_at'], $tz) . ' → ' . substr(module_format_datetime($a['ends_at'], $tz), -5) }} · {{ module_format_money((string)$a['price'], (string)$a['currency']) }}</p>
  <p class="module-meta">{!! module_icon('user') !!} {{ $a['first_name'] . ' ' . $a['last_name'] }} · {{ $a['contact_phone'] }} · {{ (int)$a['people'] }} pers.</p>
  @if ($a['pickup_address'])<p class="module-meta">{!! module_icon('location') !!} {{ $a['pickup_address'] }} → {{ $a['destination'] }}</p>{!! trip_view(auth_db(), $a) !!}@endif
  @if ($a['notes'])<p class="module-note">{!! module_icon('message') !!}{{ $a['notes'] }}</p>@endif
  @if ($a['status'] === 'pending' && $mode === 'pending')
    <form method="post" class="module-form module-form-spaced">{!! module_form_tokens($business) !!}<input type="hidden" name="appointment_id" value="{{ (int)$a['id'] }}"><input type="hidden" name="day" value="{{ $day }}">
      <label class="module-sr-only" for="note-{{ (int)$a['id'] }}">Message au client</label>
      <input id="note-{{ (int)$a['id'] }}" name="business_note" maxlength="500" placeholder="Message au client (facultatif)">
      <div class="module-actions">
        <button class="module-button module-button-small" name="action" value="confirm" type="submit">{!! module_icon('check') !!}Confirmer</button>
        <button class="module-button module-button-small module-button-danger" name="action" value="refuse" type="submit">{!! module_icon('close') !!}Refuser</button>
      </div>
    </form>
  @elseif ($a['status'] === 'pending')
    <p class="module-hint">À confirmer dans « Demandes à confirmer » ci-dessus.</p>
  @elseif ($a['status'] === 'confirmed' && $started)
    <form method="post" class="module-actions">{!! module_form_tokens($business) !!}<input type="hidden" name="appointment_id" value="{{ (int)$a['id'] }}"><input type="hidden" name="day" value="{{ $day }}">
      <button class="module-button module-button-small" name="action" value="complete" type="submit">{!! module_icon('check') !!}Terminé</button>
      <button class="module-button module-button-small module-button-ghost" name="action" value="no_show" type="submit">Absent</button></form>
  @endif
</div>
