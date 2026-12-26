@extends('layouts.module')

@section('content')
@if ($notice !== '')<p class="module-flash module-flash-notice" role="status">{!! module_icon('check') !!}<span>{{ $notice }}</span></p>@endif
@foreach ($errors as $error)<p class="module-flash module-flash-error" role="alert">{!! module_icon('alert') !!}<span>{{ $error }}</span></p>@endforeach
@if ($loadError)
  <section class="module-card" role="alert">{!! module_empty_state('alert', 'Réservations momentanément indisponibles', 'Rechargez la page dans un instant.') !!}</section>
@else
  <section class="module-grid" aria-label="Résumé des réservations">
    {!! module_kpi('Total', (string)(int)$summary['total'], 'calendar', '', null, 0) !!}
    {!! module_kpi('En attente', (string)(int)$summary['pending'], 'clock', '', null, 3) !!}
    {!! module_kpi('Confirmées', (string)(int)$summary['confirmed'], 'check', '', null, 2) !!}
    {!! module_kpi('À venir', (string)(int)$summary['upcoming'], 'sparkle', '', null, 1) !!}
  </section>
  <section class="module-card">
    <form class="module-filters" method="get" action="{{ route('reservations') }}">@if ($businessPublicId !== '')<input type="hidden" name="business" value="{{ $businessPublicId }}">@endif
      <div class="module-grow"><label class="module-label" for="reservation-status">État</label><select id="reservation-status" name="status">
        @foreach (['all' => 'Tous les états', 'pending' => 'En attente', 'confirmed' => 'Confirmée', 'refused' => 'Refusée', 'cancelled' => 'Annulée', 'expired' => 'Expirée'] as $value => $label)<option value="{{ $value }}"{!! $statusFilter === $value ? ' selected' : '' !!}>{{ $label }}</option>@endforeach</select></div>
      <div class="module-grow"><label class="module-label" for="reservation-period">Période</label><select id="reservation-period" name="period">
        @foreach (['all' => 'Toutes les dates', 'upcoming' => 'À venir', 'past' => 'Passées'] as $value => $label)<option value="{{ $value }}"{!! $periodFilter === $value ? ' selected' : '' !!}>{{ $label }}</option>@endforeach</select></div>
      <button class="module-button" type="submit">Filtrer</button>
      @if ($statusFilter !== 'all' || $periodFilter !== 'all')<a class="module-button module-button-light" href="{{ route('reservations') }}{{ $reservationContextQuery }}">Effacer les filtres</a>@endif
    </form>
  </section>
  @if (!$reservations)
    <section class="module-card">{!! (int)$summary['total'] === 0
      ? module_empty_state('calendar', 'Aucune réservation pour le moment', 'Un hammam, une voiture, un repas, une salle ? Choisissez un service et envoyez votre première demande.',
          $businessPublicId !== '' ? ['Voir les prestations', route('site') . '?business=' . rawurlencode($businessPublicId)] : ['Voir tous les services', route('services.index')])
      : module_empty_state('calendar', 'Aucune réservation pour ces filtres', 'Essayez un autre état ou une autre période.') !!}</section>
  @else
    <div class="order-list">
      @foreach ($reservations as $order)@php
        [$service, $photoKey, $minePage] = client_order_service((string)$order['type_key']);
        $room = $rooms[$order['public_id']] ?? null;
        $photo = $room !== null
            ? (business_media_offer('room', (int)$room['resource_id']) ?? reservation_view_image($room['cover_image_path'] === null ? null : (string)$room['cover_image_path']))
            : (business_media_cover((string)$order['business_public_id']) ?? MODULE_NAV_PHOTOS[$photoKey]);
        [$statusLabel, $tone] = CLIENT_ORDER_STATUS[$order['status']] ?? [$order['status'], 'info'];
        if ($room !== null) {
            $zone = reservation_view_zone((string)$room['time_zone_snapshot']);
            $period = client_reservation_period($room, $zone);
            $holdActive = $room['status'] === 'pending' && (string)$room['hold_expires_at'] > $databaseNowUtc && (string)$room['starts_at'] > $databaseNowUtc;
            $canCancel = (string)$room['starts_at'] > $databaseNowUtc && ($room['status'] === 'confirmed' || $holdActive);
            $units = rtrim(rtrim((string)$room['duration_units'], '0'), '.') ?: '0';
        }
      @endphp
      <article class="module-card order-card" id="r-{{ $order['public_id'] }}">
        <img class="order-photo" src="{{ module_url((string)$photo) }}" alt="" loading="lazy">
        <div class="order-body">
          <div class="module-spread"><p class="order-service">{{ $service }}@if ($room !== null) · {{ t(ROOM_TYPES[$room['resource_type']] ?? 'Espace') }}@endif</p>{!! module_status($statusLabel, $tone) !!}</div>
          <h2>{{ $order['title'] }}</h2>
          @if ($room !== null)<p class="module-meta">{!! module_icon('location') !!} {{ $room['city'] }}</p>
          @else<p class="module-meta">{!! module_icon('building') !!} @if ($shopUrl = pro_public_offers((string)$order['type_key'], (string)$order['business_public_id']))<a href="{{ $shopUrl }}">{{ $order['business_name'] }}</a>@else{{ $order['business_name'] }}@endif · {{ $order['business_city'] }}</p>@endif
          <p class="module-meta">{!! module_icon('calendar') !!} @if ($room !== null){{ $period['title'] }} · {{ $period['detail'] }}@elseif ($order['kind'] === 'rental_item_bookings'){{ module_format_datetime($order['planned_at'], 'UTC', false) }}@else{{ module_format_datetime($order['planned_at'], (string)$order['time_zone']) }}@endif</p>
          @if ($room !== null)<p class="module-meta">{!! module_icon('users') !!} {{ (int)$room['guest_count'] }} pers. · {{ $units }} {{ $room['pricing_unit'] === 'day' ? t('jour(s)') : t('heure(s)') }}</p>@endif
          @if ($room !== null && $holdActive)<p class="module-note">{{ t('Demande valable jusqu’au') }} {{ reservation_view_local_time((string)$room['hold_expires_at'], $zone)->format('d/m/Y H:i') }}.</p>@endif
          <div class="order-foot"><strong>{{ module_format_money((string)$order['amount'], (string)$order['currency']) }}</strong>
            @if ($room === null)<a class="module-button module-button-small" href="{{ $minePage }}">Voir le détail</a>
            @elseif ($canCancel)
              <form method="post" class="order-cancel" action="{{ route('reservations') }}{{ $reservationContextQuery }}">
                @csrf<input type="hidden" name="reservation_action" value="cancel"><input type="hidden" name="reservation_public_id" value="{{ $order['public_id'] }}">@if ($businessPublicId !== '')<input type="hidden" name="business_public_id" value="{{ $businessPublicId }}">@endif
                <label><input type="checkbox" name="confirm_cancel" value="1" required> <span>Je veux annuler cette réservation.</span></label>
                <button class="module-button module-button-small module-button-light" type="submit">Annuler la réservation</button>
              </form>
            @else<a class="module-button module-button-small" href="{{ route('rooms.browse') }}?space={{ $room['space_public_id'] }}">Voir la salle</a>
            @endif
          </div>
        </div>
      </article>
      @endforeach
    </div>
    @if ($totalPages > 1)<nav class="order-pages" aria-label="Pages">@if ($pageNumber > 1)<a class="module-button module-button-small module-button-light" href="{{ route('reservations') }}?{{ http_build_query(array_merge($filterQuery, ['page' => $pageNumber - 1])) }}" rel="prev">Précédent</a>@endif<span>Page {{ (int)$pageNumber }} sur {{ (int)$totalPages }}</span>@if ($pageNumber < $totalPages)<a class="module-button module-button-small module-button-light" href="{{ route('reservations') }}?{{ http_build_query(array_merge($filterQuery, ['page' => $pageNumber + 1])) }}" rel="next">Suivant</a>@endif</nav>@endif
  @endif
@endif
@endsection
