<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{!! $platformTheme ? '#163a5e' : '#f5f8fb' !!}"><title>Mes réservations | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/style.css?v=sombre1') }}">
  @if ($platformTheme)<link rel="stylesheet" href="{{ asset('css/platform-account.css?v=sombre1') }}">@endif
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/loading.css?v=sombre1') }}">
</head>
<body class="account-body reservations-body{!! $platformTheme ? ' platform-account-body' : '' !!}">
  <header class="navbar auth-navbar reservations-navbar">
    <a href="{{ $reservationHome }}" class="logo">SYNKRA<span>.</span></a>
    <nav class="account-top-links" aria-label="Navigation principale">{!! synkra_lang_switch() !!}
      <a class="back-link" href="{{ route('account') }}{!! $reservationContextQuery !!}">Mon compte</a>
      <a class="back-link" href="{{ $reservationHome }}">{!! $businessPublicId !== '' ? ($businessSiteAvailable ? 'Retour à l’entreprise' : 'Retour à SYNKRA') : ($platformTheme ? 'Retour à SYNKRA' : 'Voir les espaces') !!}</a>
      <form method="post" data-loading-form action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="{!! $businessPublicId !== '' ? 'business' : ($platformTheme ? 'platform' : 'coworking') !!}">@if ($businessPublicId !== '')<input type="hidden" name="business_public_id" value="{{ $businessPublicId }}">@endif<button class="account-logout" type="submit">Se déconnecter</button></form>
    </nav>
  </header>
  <main class="reservations-shell">
    <section class="reservations-heading">
      <div><p class="eyebrow">{!! $businessPublicId !== '' ? auth_h((string)$businessContext['display_name']) . ' · COMPTE CLIENT' : 'SYNKRA · TOUTES LES ENTREPRISES' !!}</p><h1>{!! $businessPublicId !== '' ? 'Mes réservations ici' : 'Mes réservations' !!}</h1><p>Bienvenue, {{ $accountName }}. {!! $businessPublicId !== '' ? 'Voici vos réservations chez ' . auth_h((string)$businessContext['display_name']) . '.' : 'Voici vos réservations de salles et d’espaces.' !!}</p></div>
      <a class="button button-dark" href="{{ $reservationHome }}">{!! $businessPublicId !== '' ? 'Retour à l’entreprise' : ($platformTheme ? 'Retour à SYNKRA' : 'Voir les espaces') !!} <span aria-hidden="true">→</span></a>
    </section>
    @if ($notice !== '')<p class="auth-feedback success" role="status">{{ $notice }}</p>@endif
    @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($loadError)
      <section class="reservations-message reservations-error" role="alert"><h2>Réservations momentanément indisponibles</h2><p>Rechargez la page dans un instant.</p></section>
    @else
      <section class="reservation-stats" aria-label="Résumé des réservations">
        <article><span>Total</span><strong>{{ (int)$summary['total'] }}</strong></article>
        <article><span>En attente</span><strong>{{ (int)$summary['pending'] }}</strong></article>
        <article><span>Confirmées</span><strong>{{ (int)$summary['confirmed'] }}</strong></article>
        <article><span>À venir</span><strong>{{ (int)$summary['upcoming'] }}</strong></article>
      </section>
      <section class="reservation-list-section" aria-labelledby="reservation-list-title">
        <div class="reservation-list-heading"><div><p class="eyebrow">VOS RÉSERVATIONS</p><h2 id="reservation-list-title">Historique</h2><p>Les heures sont celles de l’entreprise.</p></div></div>
        <form class="reservation-filters" method="get" action="{{ route('reservations') }}">@if ($businessPublicId !== '')<input type="hidden" name="business" value="{{ $businessPublicId }}">@elseif ($platformTheme)<input type="hidden" name="theme" value="platform">@endif
          <div><label for="reservation-status">État</label><select id="reservation-status" name="status"><option value="all"{!! $statusFilter === 'all' ? ' selected' : '' !!}>Tous les états</option><option value="pending"{!! $statusFilter === 'pending' ? ' selected' : '' !!}>En attente</option><option value="confirmed"{!! $statusFilter === 'confirmed' ? ' selected' : '' !!}>Confirmée</option><option value="refused"{!! $statusFilter === 'refused' ? ' selected' : '' !!}>Refusée</option><option value="cancelled"{!! $statusFilter === 'cancelled' ? ' selected' : '' !!}>Annulée</option><option value="expired"{!! $statusFilter === 'expired' ? ' selected' : '' !!}>Expirée</option></select></div>
          <div><label for="reservation-period">Période</label><select id="reservation-period" name="period"><option value="all"{!! $periodFilter === 'all' ? ' selected' : '' !!}>Toutes les dates</option><option value="upcoming"{!! $periodFilter === 'upcoming' ? ' selected' : '' !!}>À venir</option><option value="past"{!! $periodFilter === 'past' ? ' selected' : '' !!}>Passées</option></select></div>
          <button class="button button-dark" type="submit">Filtrer <span aria-hidden="true">→</span></button>
          @if ($statusFilter !== 'all' || $periodFilter !== 'all')<a class="reservation-clear-filter" href="{{ route('reservations') }}{{ $reservationContextQuery }}">Effacer les filtres</a>@endif
        </form>
        @if (!$reservations)
          <div class="reservations-message"><span class="reservation-empty-icon" aria-hidden="true">▢</span><h3>{{ (int)$summary['total'] === 0 ? 'Aucune réservation pour le moment.' : 'Aucune réservation pour ces filtres.' }}</h3><p>{{ (int)$summary['total'] === 0 ? 'Choisissez un espace et envoyez votre première demande.' : 'Essayez un autre état ou une autre période.' }}</p>@if ((int)$summary['total'] === 0)<a class="button button-dark" href="{!! $businessPublicId !== '' ? route('site') . '?business=' . rawurlencode($businessPublicId) : route('site.legacy') . '#spaces' !!}">Voir les espaces <span aria-hidden="true">→</span></a>@endif</div>
        @else
          <div class="reservation-list" aria-live="polite">
            @foreach ($reservations as $reservation)@php
$zone = reservation_view_zone((string)$reservation['time_zone_snapshot']);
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
              $imagePath = reservation_view_image($reservation['cover_image_path'] === null ? null : (string)$reservation['cover_image_path']);
              $locationParts = array_filter([(string)($reservation['address_line_1'] ?? ''), (string)($reservation['address_line_2'] ?? ''), (string)$reservation['city']]);
              $location = implode(', ', $locationParts);
              $durationValue = rtrim(rtrim((string)$reservation['duration_units'], '0'), '.');
              if ($durationValue === '') $durationValue = '0';
              $unitLabel = $reservation['pricing_unit'] === 'day' ? 'jour' : 'heure';
@endphp
            <article class="reservation-card">
              <div class="reservation-card-image"><img src="{{ $imagePath }}" alt="{{ $reservation['resource_name'] }}" loading="lazy"></div>
              <div class="reservation-card-content">
                <div class="reservation-card-top"><div><p class="reservation-business">{{ $reservation['business_name'] }} · {{ $location }}</p><h3>{{ $reservation['resource_name'] }}</h3></div><span class="reservation-status status-{{ $statusClass }}">{{ client_reservation_status_label($displayStatus) }}</span></div>
                <p class="reservation-period-title">{{ $period['title'] }}</p><p class="reservation-period-detail">{{ $period['detail'] }}</p>
                <dl class="reservation-details">
                  <div><dt>Durée</dt><dd>{{ $durationValue . ' ' . $unitLabel . ((float)$reservation['duration_units'] === 1.0 ? '' : 's') }}</dd></div>
                  <div><dt>Personnes</dt><dd>{{ (int)$reservation['guest_count'] }}</dd></div>
                  <div><dt>Prix</dt><dd>{{ $reservation['unit_price_snapshot'] }} {{ $reservation['currency'] }} / {{ $unitLabel }}</dd></div>
                  <div><dt>Total</dt><dd>{{ $reservation['total_price'] }} {{ $reservation['currency'] }}</dd></div>
                  <div><dt>Demandée le</dt><dd>{{ $createdAt->format('d/m/Y') }}</dd></div>
                  <div><dt>Référence</dt><dd class="reservation-reference">#{{ $reservation['public_id'] }}</dd></div>
                </dl>
                @if ($holdActive)<p class="reservation-hold-note">Demande valable jusqu’au {{ reservation_view_local_time((string)$reservation['hold_expires_at'], $zone)->format('d/m/Y à H:i') }}.</p>@endif
                @if ($canCancel)
                  <form class="reservation-cancel-form" method="post" data-loading-form action="{{ route('reservations') }}{{ $reservationContextQuery }}">
                    @csrf<input type="hidden" name="reservation_action" value="cancel"><input type="hidden" name="reservation_public_id" value="{{ $reservation['public_id'] }}">@if ($businessPublicId !== '')<input type="hidden" name="business_public_id" value="{{ $businessPublicId }}">@endif
                    <label class="reservation-confirm-label"><input type="checkbox" name="confirm_cancel" value="1" required><span>Je veux annuler cette réservation.</span></label>
                    <button class="reservation-cancel-button" type="submit" onclick="return confirm('Annuler cette réservation ?');">Annuler la réservation</button>
                  </form>
                @endif
              </div>
            </article>
            @endforeach
          </div>
          @if ($totalPages > 1)<nav class="reservation-pagination" aria-label="Pages">@if ($pageNumber > 1)<a href="{{ route('reservations') }}?{{ http_build_query(array_merge($filterQuery, ['page' => $pageNumber - 1])) }}" rel="prev">← Précédent</a>@else<span></span>@endif<span>Page {{ (int)$pageNumber }} sur {{ (int)$totalPages }}</span>@if ($pageNumber < $totalPages)<a href="{{ route('reservations') }}?{{ http_build_query(array_merge($filterQuery, ['page' => $pageNumber + 1])) }}" rel="next">Suivant →</a>@else<span></span>@endif</nav>@endif
        @endif
      </section>
    @endif
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="{{ $reservationHome }}">{!! $platformTheme ? 'Retour à SYNKRA' : ($businessPublicId !== '' ? 'Retour à l’entreprise' : 'Voir les espaces') !!} <span>↗</span></a></footer>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
