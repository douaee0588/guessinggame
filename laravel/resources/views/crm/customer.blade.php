@extends('layouts.module')

@section('content')
<div class="module-grid">
  {!! module_kpi('Réservations confirmées', (string)(int)$stats['confirmed'], 'calendar', module_h((int)$stats['cancelled'] . ' annulation(s)'), (float)$stats['confirmed'], 0) !!}
  {!! module_kpi('Total dépensé', module_format_money((string)$stats['total_spent'], $currency), 'tag', '', (float)$stats['total_spent'], 1) !!}
  {!! module_kpi('Première visite', module_format_datetime($stats['first_visit'], 'Africa/Casablanca', false), 'sparkle',
      $stats['next_visit'] ? module_h('Prochaine : ' . module_format_datetime($stats['next_visit'])) : '', null, 2) !!}
  {!! module_kpi('Dernière visite', module_format_datetime($stats['last_visit'], 'Africa/Casablanca', false), 'clock',
      $profile['membership'] ? module_h('Inscrit(e) le ' . module_format_datetime($profile['membership']['registered_at'], 'Africa/Casablanca', false)) : '', null, 3) !!}
</div>

<div class="module-two">
  <section class="module-card">
    <h2>{!! module_icon('message') !!}Notes privées</h2>
    <form method="post" class="module-form">{!! module_form_tokens($business) !!}
      <input type="hidden" name="customer" value="{{ $customer['public_id'] }}"><input type="hidden" name="action" value="add_note">
      <label for="note-body" class="module-sr-only">Nouvelle note</label>
      <textarea id="note-body" name="body" maxlength="{!! CRM_NOTE_MAX !!}" required placeholder="Préférences, demandes particulières… (visible seulement par votre équipe)"></textarea>
      <div class="module-spread"><label class="module-check"><input type="checkbox" name="pinned" value="1"> Épingler en haut</label>
        <button class="module-button module-button-small" type="submit">{!! module_icon('plus') !!}Ajouter la note</button></div>
    </form>
    @if ($profile['notes'] !== [])
      <ul class="module-list module-form-spaced">
        @foreach ($profile['notes'] as $note)@php $pinned = (int)$note['is_pinned'] === 1; @endphp
          <li class="module-note{!! $pinned ? ' is-pinned' : '' !!}">
            @if ($pinned){!! module_status('Épinglée', 'info') !!}@endif
            <p>{!! nl2br(module_h($note['body'])) !!}</p>
            <div class="module-spread"><span class="module-meta">{{ $note['author_first_name'] }} · {{ module_format_datetime($note['created_at']) }}</span>
              <span class="module-actions">
              @foreach ([$pinned ? 'unpin' : 'pin' => $pinned ? 'Désépingler' : 'Épingler', 'delete' => 'Supprimer'] as $action => $label)
                <form method="post" class="module-inline">{!! module_form_tokens($business) !!}
                  <input type="hidden" name="customer" value="{{ $customer['public_id'] }}"><input type="hidden" name="id" value="{{ (int)$note['id'] }}"><input type="hidden" name="action" value="{!! $action !!}">
                  <button class="module-button module-button-small {!! $action === 'delete' ? 'module-button-danger' : 'module-button-ghost' !!}" type="submit">{!! module_icon($action === 'delete' ? 'trash' : 'pin') !!}{!! $label !!}</button></form>
              @endforeach</span></div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="module-card">
    <h2>{!! module_icon('tag') !!}Étiquettes</h2>
    <p class="module-meta">Cliquez pour ajouter ou retirer.</p>
    <div class="module-actions">
      @php $allTags = crm_tags($db, $business['id']); @endphp
@foreach ($allTags as $tag)@php $on = in_array($tag['id'], $assigned, true); @endphp
        <form method="post" class="module-inline">{!! module_form_tokens($business) !!}
          <input type="hidden" name="customer" value="{{ $customer['public_id'] }}"><input type="hidden" name="id" value="{!! $tag['id'] !!}">
          <input type="hidden" name="action" value="{!! $on ? 'remove_tag' : 'add_tag' !!}">
          <button type="submit" class="module-tag" style="--tag-color: {{ $tag['color'] }}" aria-pressed="{!! $on ? 'true' : 'false' !!}">{{ $tag['name'] }}</button>
        </form>
      @endforeach
    </div>
    @if ($allTags === [])<p class="module-meta">Aucune étiquette pour l’instant.</p>@endif
    <p><a class="module-meta" href="{{ route('crm.customers') }}?business={{ rawurlencode($business['public_id']) }}#tag-name">Gérer les étiquettes →</a></p>
  </section>
</div>

<section class="module-card">
  <h2>{!! module_icon('calendar') !!}Historique des réservations</h2>
  @if ($profile['reservations'] === [])
    {!! module_empty_state('calendar', 'Aucune réservation pour l’instant') !!}
  @else
    <ol class="module-timeline">
      @foreach ($profile['reservations'] as $reservation)@php $tone = ['confirmed' => 'ok', 'pending' => 'warn', 'cancelled' => 'off', 'refused' => 'off'][$reservation['status']] ?? 'info'; @endphp
        <li class="module-timeline-{!! $tone !!}">
          <div class="module-spread">
            <span><strong>{{ $reservation['resource_name'] }}</strong><br><span class="module-meta">{{ module_format_datetime($reservation['starts_at']) }}</span></span>
            <span class="module-actions">{!! module_status($statusLabels[$reservation['status']] ?? $reservation['status'], $tone) !!}
              <strong class="module-amount">{{ module_format_money((string)$reservation['total_price'], (string)$reservation['currency']) }}</strong></span>
          </div>
        </li>
      @endforeach
    </ol>
  @endif
</section>
@endsection
