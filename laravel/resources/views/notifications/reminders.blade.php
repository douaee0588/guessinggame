@extends('layouts.module')

@section('content')
@php
echo '<p class="module-flash">' . module_icon('bell') . ' La veille, chaque client reçoit déjà un rappel automatique : « N’oubliez pas, c’est demain ». Ici, vous pouvez ajouter d’autres rappels.</p>';
$channelIcons = ['email' => 'message', 'sms' => 'send', 'whatsapp' => 'message'];
@endphp
@if (!$business)
  <section class="module-card">{!! module_empty_state('building', 'Choisissez une entreprise', 'Sélectionnez l’entreprise dans le menu.') !!}</section>
@else
@php $settings = notifications_reminder_settings($db, $business['id']); @endphp
  <div class="module-two">
  <section class="module-card">
    <h2>{!! module_icon('bell') !!}Rappels actifs</h2>
    @if ($settings === [])
      {!! module_empty_state('clock', 'Aucun rappel', 'Un rappel 24 h avant par e-mail est un bon début.') !!}
    @else
      <ol class="module-timeline">
        @foreach ($settings as $setting)
          <li class="module-timeline-ok"><div class="module-spread">
            <span><strong>{!! $setting['hours_before'] !!} h avant</strong><br><span class="module-meta">{!! module_icon($channelIcons[$setting['channel']] ?? 'bell') !!} {{ notifications_channel_label($setting['channel']) }}</span></span>
            <form method="post" class="module-inline">{!! module_form_tokens($business) !!}
              <input type="hidden" name="action" value="remove"><input type="hidden" name="channel" value="{{ $setting['channel'] }}"><input type="hidden" name="hours_before" value="{!! $setting['hours_before'] !!}">
              <button class="module-button module-button-small module-button-danger" type="submit">{!! module_icon('trash') !!}Supprimer</button></form>
          </div></li>
        @endforeach
        <li class="module-timeline-end"><strong>Début de la réservation</strong></li>
      </ol>
    @endif
  </section>
  <section class="module-card">
    <h2>{!! module_icon('plus') !!}Ajouter un rappel</h2>
    <form method="post" class="module-form">{!! module_form_tokens($business) !!}<input type="hidden" name="action" value="add">
      <div><span class="module-label" id="channel-label">Canal</span>
        <div class="module-choice-cards" role="radiogroup" aria-labelledby="channel-label">
          @foreach (['email' => 'E-mail', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'] as $key => $label)
            <label><input type="radio" name="channel" value="{!! $key !!}" {!! $key === 'email' ? 'checked' : '' !!}><span>{!! module_icon($channelIcons[$key]) !!}{!! $label !!}</span></label>
          @endforeach
        </div></div>
      <div><label for="hours_before">Heures avant le début</label>
        <input id="hours_before" name="hours_before" type="number" min="1" max="336" value="24" required></div>
      <p class="module-hint">Chaque client garde le choix : un rappel n’est envoyé que sur les canaux qu’il a acceptés.</p>
      <div class="module-actions"><button class="module-button" type="submit">{!! module_icon('plus') !!}Ajouter</button></div>
    </form>
  </section>
  </div>
@endif
@endsection
