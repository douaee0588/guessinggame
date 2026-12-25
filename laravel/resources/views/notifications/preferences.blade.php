@extends('layouts.module')

@section('content')
@if ($contact['phone_verified_at'] === null)
  <div class="module-flash module-flash-info" role="note">{!! module_icon('alert') !!}<span>Les SMS et messages WhatsApp ne seront envoyés qu’après la vérification de votre numéro de téléphone dans <a href="{{ module_url('account.php?theme=platform') }}">votre compte</a>.</span></div>
@endif
<form method="post" class="module-card">
  @csrf
  <div class="module-table-wrap">
    <table class="module-table">
      <caption class="module-sr-only">Canaux activés pour chaque type de notification</caption>
      <thead><tr><th scope="col">Événement</th>@foreach (NOTIFICATION_CHANNELS as $channel)<th scope="col" class="center">{{ notifications_channel_label($channel) }}</th>@endforeach</tr></thead>
      <tbody>
      @foreach (notifications_events() as $event => $definition)@continue(($definition['audience'] === 'pro' && !$isPro) || ($definition['audience'] === 'admin' && !auth_user_has_role('synkra_admin')))
        <tr>
          <th scope="row">{{ $definition['label'] }}@if ($definition['audience'] === 'pro') {!! module_status('Pro', 'info') !!}@endif</th>
          @foreach (NOTIFICATION_CHANNELS as $channel)
            <td class="center">
              @if (in_array($channel, $definition['channels'], true))@php $id = 'pref-' . $event . '-' . $channel; @endphp
                <label class="module-switch" for="{{ $id }}">
                  <input id="{{ $id }}" type="checkbox" name="prefs[{{ $event }}][{{ $channel }}]" value="1" {!! $preferences[$event][$channel] ? 'checked' : '' !!}>
                  <span aria-hidden="true"></span><span class="module-sr-only">{{ $definition['label'] . ' — ' . notifications_channel_label($channel) }}</span></label>
              @else<span class="module-meta" aria-hidden="true">—</span>@endif
            </td>
          @endforeach
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <p class="module-hint">En activant WhatsApp, vous acceptez de recevoir ces messages sur WhatsApp. Vous pouvez désactiver à tout moment.</p>
  <div class="module-actions module-form-spaced"><button class="module-button" type="submit">{!! module_icon('check') !!}Enregistrer</button></div>
</form>
@endsection
