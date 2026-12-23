<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{!! $platformTheme ? '#163a5e' : '#f5f8fb' !!}"><title>My reservations | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/style.css?v=chaouen4') }}">
  @if ($platformTheme)<link rel="stylesheet" href="{{ asset('css/platform-account.css?v=chaouen4') }}">@endif
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/loading.css?v=chaouen4') }}">
</head>
<body class="account-body reservations-body{!! $platformTheme ? ' platform-account-body' : '' !!}">
  <header class="navbar auth-navbar reservations-navbar">
    <a href="{{ $reservationHome }}" class="logo">SYNKRA<span>.</span></a>
    <nav class="account-top-links" aria-label="Main navigation">
      <a class="back-link" href="{{ route('account') }}{!! $reservationContextQuery !!}">My account</a>
      <a class="back-link" href="{{ $reservationHome }}">{!! $businessPublicId !== '' ? ($businessSiteAvailable ? 'Back to business website' : 'Back to SYNKRA') : ($platformTheme ? 'Back to SYNKRA' : 'Browse spaces') !!}</a>
      <form method="post" data-loading-form action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="{!! $businessPublicId !== '' ? 'business' : ($platformTheme ? 'platform' : 'coworking') !!}">@if ($businessPublicId !== '')<input type="hidden" name="business_public_id" value="{{ $businessPublicId }}">@endif<button class="account-logout" type="submit">Log out</button></form>
    </nav>
  </header>
  <main class="reservations-shell">
    <section class="reservations-heading">
      <div><p class="eyebrow">{!! $businessPublicId !== '' ? auth_h((string)$businessContext['display_name']) . ' · CUSTOMER ACCOUNT' : 'SYNKRA · ACCOUNT-WIDE HISTORY' !!}</p><h1>{!! $businessPublicId !== '' ? 'Reservations with this business' : 'All my reservations' !!}</h1><p>Welcome, {{ $accountName }}. {!! $businessPublicId !== '' ? 'This page shows only reservations with ' . auth_h((string)$businessContext['display_name']) . '.' : 'This account-wide view includes only businesses where you are registered.' !!}</p></div>
      <a class="button button-dark" href="{{ $reservationHome }}">{!! $businessPublicId !== '' ? 'Back to business' : ($platformTheme ? 'Back to SYNKRA' : 'Find a workspace') !!} <span aria-hidden="true">→</span></a>
    </section>
    @if ($notice !== '')<p class="auth-feedback success" role="status">{{ $notice }}</p>@endif
    @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($loadError)
      <section class="reservations-message reservations-error" role="alert"><h2>Reservations are temporarily unavailable</h2><p>We could not load your reservation details. Please refresh in a moment.</p></section>
    @else
      <section class="reservation-stats" aria-label="Reservation summary">
        <article><span>Total reservations</span><strong>{{ (int)$summary['total'] }}</strong></article>
        <article><span>Pending requests</span><strong>{{ (int)$summary['pending'] }}</strong></article>
        <article><span>Confirmed</span><strong>{{ (int)$summary['confirmed'] }}</strong></article>
        <article><span>Upcoming</span><strong>{{ (int)$summary['upcoming'] }}</strong></article>
      </section>
      <section class="reservation-list-section" aria-labelledby="reservation-list-title">
        <div class="reservation-list-heading"><div><p class="eyebrow">YOUR WORKSPACE PLANS</p><h2 id="reservation-list-title">Reservation history</h2><p>Times are shown in the workspace’s local timezone. Daily end dates are exclusive.</p></div></div>
        <form class="reservation-filters" method="get" action="{{ route('reservations') }}">@if ($businessPublicId !== '')<input type="hidden" name="business" value="{{ $businessPublicId }}">@elseif ($platformTheme)<input type="hidden" name="theme" value="platform">@endif
          <div><label for="reservation-status">Status</label><select id="reservation-status" name="status"><option value="all"{!! $statusFilter === 'all' ? ' selected' : '' !!}>All statuses</option><option value="pending"{!! $statusFilter === 'pending' ? ' selected' : '' !!}>Pending</option><option value="confirmed"{!! $statusFilter === 'confirmed' ? ' selected' : '' !!}>Confirmed</option><option value="refused"{!! $statusFilter === 'refused' ? ' selected' : '' !!}>Refused</option><option value="cancelled"{!! $statusFilter === 'cancelled' ? ' selected' : '' !!}>Cancelled</option><option value="expired"{!! $statusFilter === 'expired' ? ' selected' : '' !!}>Expired holds</option></select></div>
          <div><label for="reservation-period">Time period</label><select id="reservation-period" name="period"><option value="all"{!! $periodFilter === 'all' ? ' selected' : '' !!}>Any date</option><option value="upcoming"{!! $periodFilter === 'upcoming' ? ' selected' : '' !!}>Upcoming</option><option value="past"{!! $periodFilter === 'past' ? ' selected' : '' !!}>Past</option></select></div>
          <button class="button button-dark" type="submit">Apply filters <span aria-hidden="true">→</span></button>
          @if ($statusFilter !== 'all' || $periodFilter !== 'all')<a class="reservation-clear-filter" href="{{ route('reservations') }}{{ $reservationContextQuery }}">Clear filters</a>@endif
        </form>
        @if (!$reservations)
          <div class="reservations-message"><span class="reservation-empty-icon" aria-hidden="true">▢</span><h3>{{ (int)$summary['total'] === 0 ? 'Your workspace plans start here.' : 'No reservations match these filters.' }}</h3><p>{{ (int)$summary['total'] === 0 ? 'Browse the spaces and send your first reservation request.' : 'Try another status or time period to see more of your history.' }}</p>@if ((int)$summary['total'] === 0)<a class="button button-dark" href="{!! $businessPublicId !== '' ? route('site') . '?business=' . rawurlencode($businessPublicId) : route('site.legacy') . '#spaces' !!}">Explore spaces <span aria-hidden="true">→</span></a>@endif</div>
        @else
          <div class="reservation-list" aria-live="polite">
            @foreach ($reservations as $reservation)@php
$zone = client_reservation_zone((string)$reservation['time_zone_snapshot']);
              $period = client_reservation_period($reservation, $zone);
              $displayStatus = (string)$reservation['display_status'];
              $statusClass = preg_match('/\A[a-z]+\z/', $displayStatus) ? $displayStatus : 'unknown';
              $nowUtc = $databaseNowUtc;
              $holdActive = $reservation['status'] === 'pending'
                  && (string)$reservation['hold_expires_at'] > $nowUtc
                  && (string)$reservation['starts_at'] > $nowUtc;
              $canCancel = in_array((string)$reservation['status'], ['pending', 'confirmed'], true)
                  && (string)$reservation['starts_at'] > $nowUtc
                  && ($reservation['status'] !== 'pending' || $holdActive);
              $createdAt = (new DateTimeImmutable('@' . (int)$reservation['created_epoch']))->setTimezone($zone);
              $imagePath = client_reservation_image($reservation['cover_image_path'] === null ? null : (string)$reservation['cover_image_path']);
              $locationParts = array_filter([(string)($reservation['address_line_1'] ?? ''), (string)($reservation['address_line_2'] ?? ''), (string)$reservation['city']]);
              $location = implode(', ', $locationParts);
              $durationValue = rtrim(rtrim((string)$reservation['duration_units'], '0'), '.');
              if ($durationValue === '') $durationValue = '0';
              $unitLabel = $reservation['pricing_unit'] === 'day' ? 'day' : 'hour';
@endphp
            <article class="reservation-card">
              <div class="reservation-card-image"><img src="{{ $imagePath }}" alt="{{ $reservation['resource_name'] }}" loading="lazy"></div>
              <div class="reservation-card-content">
                <div class="reservation-card-top"><div><p class="reservation-business">{{ $reservation['business_name'] }} · {{ $location }}</p><h3>{{ $reservation['resource_name'] }}</h3></div><span class="reservation-status status-{{ $statusClass }}">{{ client_reservation_status_label($displayStatus) }}</span></div>
                <p class="reservation-period-title">{{ $period['title'] }}</p><p class="reservation-period-detail">{{ $period['detail'] }}</p>
                <dl class="reservation-details">
                  <div><dt>Duration</dt><dd>{{ $durationValue . ' ' . $unitLabel . ((float)$reservation['duration_units'] === 1.0 ? '' : 's') }}</dd></div>
                  <div><dt>Guests</dt><dd>{{ (int)$reservation['guest_count'] }}</dd></div>
                  <div><dt>Unit price</dt><dd>{{ $reservation['unit_price_snapshot'] }} {{ $reservation['currency'] }} / {{ $unitLabel }}</dd></div>
                  <div><dt>Total</dt><dd>{{ $reservation['total_price'] }} {{ $reservation['currency'] }}</dd></div>
                  <div><dt>Requested</dt><dd>{{ $createdAt->format('M j, Y') }}</dd></div>
                  <div><dt>Reference</dt><dd class="reservation-reference">#{{ $reservation['public_id'] }}</dd></div>
                </dl>
                @if ($holdActive)<p class="reservation-hold-note">Pending hold expires {{ client_reservation_local_time((string)$reservation['hold_expires_at'], $zone)->format('M j, Y · g:i A') }} local time.</p>@endif
                @if ($canCancel)
                  <form class="reservation-cancel-form" method="post" data-loading-form action="{{ route('reservations') }}{{ $reservationContextQuery }}">
                    @csrf<input type="hidden" name="reservation_action" value="cancel"><input type="hidden" name="reservation_public_id" value="{{ $reservation['public_id'] }}">@if ($businessPublicId !== '')<input type="hidden" name="business_public_id" value="{{ $businessPublicId }}">@endif
                    <label class="reservation-confirm-label"><input type="checkbox" name="confirm_cancel" value="1" required><span>I want to cancel this reservation.</span></label>
                    <button class="reservation-cancel-button" type="submit" onclick="return confirm('Cancel this reservation? It will release the reserved time.');">Cancel reservation</button>
                  </form>
                @endif
              </div>
            </article>
            @endforeach
          </div>
          @if ($totalPages > 1)<nav class="reservation-pagination" aria-label="Reservation pages">@if ($pageNumber > 1)<a href="{{ route('reservations') }}?{{ http_build_query(array_merge($filterQuery, ['page' => $pageNumber - 1])) }}" rel="prev">← Previous</a>@else<span></span>@endif<span>Page {{ (int)$pageNumber }} of {{ (int)$totalPages }}</span>@if ($pageNumber < $totalPages)<a href="{{ route('reservations') }}?{{ http_build_query(array_merge($filterQuery, ['page' => $pageNumber + 1])) }}" rel="next">Next →</a>@else<span></span>@endif</nav>@endif
        @endif
      </section>
    @endif
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="{{ $reservationHome }}">{!! $platformTheme ? 'Back to SYNKRA' : ($businessPublicId !== '' ? 'Back to business website' : 'Find a space') !!} <span>↗</span></a></footer>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
