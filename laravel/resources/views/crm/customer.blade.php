@extends('layouts.module')

@section('content')
<div class="module-grid">
  {!! module_kpi('Achats confirmés', (string)(int)$stats['confirmed'], 'cart', module_h((int)$stats['orders'] . ' demande(s) · ' . (int)$stats['lost'] . ' refusée(s) ou annulée(s)'), (float)$stats['confirmed'], 0) !!}
  {!! module_kpi('Total dépensé', module_format_money((string)$stats['total_spent'], $currency), 'tag', '', (float)$stats['total_spent'], 1) !!}
  {!! module_kpi('Dernière commande', module_format_datetime($stats['last_order'], 'Africa/Casablanca', false), 'calendar',
      $stats['next_date'] ? module_h('Prochaine date : ' . module_format_datetime($stats['next_date'], 'Africa/Casablanca', false)) : ($stats['first_order'] ? module_h('Première : ' . module_format_datetime($stats['first_order'], 'Africa/Casablanca', false)) : ''), null, 2) !!}
  {!! module_kpi('Jours de visite', (string)(int)$profile['visits']['days'], 'eye',
      $profile['visits']['last_seen'] ? module_h('Dernière : ' . module_format_datetime($profile['visits']['last_seen'], 'Africa/Casablanca', false)) : 'aucune visite comptée', (float)$profile['visits']['days'], 3) !!}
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
  <h2>{!! module_icon('calendar') !!}Ce que ce client a commandé</h2>
  @if ($profile['orders'] === [])
    {!! module_empty_state('calendar', 'Aucune commande pour l’instant') !!}
  @else
    <ol class="module-timeline">
      @foreach ($profile['orders'] as $order)@php $tone = ['done' => 'ok', 'pending' => 'warn'][$order['state']] ?? 'off'; @endphp
        <li class="module-timeline-{!! $tone !!}">
          <div class="module-spread">
            <span><strong>{{ $order['title'] }}</strong><br><span class="module-meta">Commandé le {{ module_format_datetime($order['created_at']) }}@if ($order['planned_at']) · prévu le {{ module_format_datetime($order['planned_at'], 'Africa/Casablanca', false) }}@endif</span></span>
            <span class="module-actions">{!! module_status(ADMIN_ORDER_STATES[$order['state']], $tone) !!}
              <strong class="module-amount">{{ module_format_money((string)$order['amount'], (string)$order['currency']) }}</strong></span>
          </div>
        </li>
      @endforeach
    </ol>
  @endif
</section>
@endsection
