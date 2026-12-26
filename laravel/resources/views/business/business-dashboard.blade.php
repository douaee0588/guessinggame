<!doctype html>
<html lang="{!! synkra_lang() !!}" dir="{!! synkra_dir() !!}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8fb"><title>{{ t('Réservations') }} | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/style.css?v=sombre1') }}">
  <link rel="stylesheet" href="{{ asset('css/pro-manage.css?v=sombre1') }}">
  <link rel="stylesheet" href="{{ asset('css/loading.css?v=sombre1') }}">
</head>
<body class="account-body professional-body">
  <header class="navbar auth-navbar professional-navbar">
    <a href="{{ route('platform') }}#main" class="logo">SYNKRA<span>.</span></a>
    <nav class="account-top-links" aria-label="{{ t('Navigation principale') }}">{!! synkra_lang_switch() !!}
      <a class="back-link" href="{{ route('account') }}?theme=platform">{{ t('Mon compte') }}</a>
      <a class="back-link" href="{{ route('professional-workspace') }}">{{ t('Espace professionnel') }}</a>
      <form method="post" data-loading-form action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit">{{ t('Se déconnecter') }}</button></form>
    </nav>
  </header>
  <main class="professional-shell">
    <section class="professional-heading"><div><p class="eyebrow">{{ t('Gestion de l’entreprise') }}</p><h1>{{ t('Espace professionnel') }}</h1><p>{!! te('Bienvenue, %s.', trim((string)$user['first_name'])) !!}</p></div></section>
    <nav class="professional-tabs" aria-label="{{ t('Gestion de l’entreprise') }}"><a class="active" aria-current="page" href="#overview">{{ t('Vue d’ensemble') }}</a><a href="#reservations">{{ t('Réservations') }}</a><a href="{{ route('business.resources') }}{{ $businessNavigationQuery }}">{{ t('Prestations') }}</a><a href="{{ route('business.settings') }}{{ $businessNavigationQuery }}">{{ t('Infos et horaires') }}</a><a href="{{ route('business.analytics') }}{{ $businessNavigationQuery }}">{{ t('Statistiques') }}</a></nav>
    @if ($notice !== '')<p class="auth-feedback success" role="status">{{ $notice }}</p>@endif
    @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($loadError)
      <section class="professional-message professional-error" role="alert"><h2>{{ t('Vos données sont momentanément indisponibles') }}</h2><p>{{ t('Nous n’avons pas pu charger votre entreprise. Rechargez la page dans un instant.') }}</p></section>
    @elseif (!$businesses)
      <section class="professional-message"><span class="professional-empty-icon" aria-hidden="true">⌂</span><h2>{{ t('Aucune entreprise sur ce compte pour l’instant.') }}</h2><p>{{ t('Ses réservations s’afficheront ici dès que votre entreprise sera approuvée.') }}</p></section>
    @else
      <section class="professional-summary" id="overview" aria-label="{{ t('Résumé des réservations') }}">
        <article><span>{{ t('Demandes au total') }}</span><strong>{{ (int)$summary['total'] }}</strong></article>
        <article><span>{{ t('À confirmer') }}</span><strong>{{ (int)$summary['pending'] }}</strong></article>
        <article><span>{{ t('Confirmées') }}</span><strong>{{ (int)$summary['confirmed'] }}</strong></article>
        <article><span>{{ t('Annulées') }}</span><strong>{{ (int)$summary['cancelled'] }}</strong></article>
        <article><span>{{ t('Refusées') }}</span><strong>{{ (int)$summary['refused'] }}</strong></article>
        <article><span>{{ t('Expirées') }}</span><strong>{{ (int)$summary['expired'] }}</strong></article>
      </section>

      <section class="owner-business-section" aria-labelledby="owned-businesses-title">
        <div class="professional-section-heading"><div><p class="eyebrow">{{ t('Vos entreprises') }}</p><h2 id="owned-businesses-title">{{ t('Vue d’ensemble') }}</h2><p>{{ t('Les totaux sont calculés à partir de vos réservations enregistrées.') }}</p></div></div>
        <div class="owner-business-grid">
          @foreach ($businesses as $business)
            <article class="owner-business-card">
              <div class="owner-business-title"><div><p class="owner-business-category">{{ t((string)$business['category']) }}</p><h3>{{ $business['display_name'] }}</h3></div><span class="owner-operational-status status-{{ $business['operational_status'] }}">{{ ucfirst(str_replace('_', ' ', (string)$business['operational_status'])) }}</span></div>
              <p class="owner-business-verification">{{ t('Vérification') }} : {{ t(['draft' => 'Brouillon', 'pending' => 'En vérification', 'approved' => 'Approuvée', 'rejected' => 'À corriger', 'suspended' => 'Suspendue'][$business['verification_status']] ?? '—') }}</p>
              <div class="owner-business-stats"><div><span>{{ t('Prestations') }}</span><strong>{{ (int)$business['resource_count'] }}</strong></div><div><span>{{ t('Demandes') }}</span><strong>{{ (int)$business['total_reservations'] }}</strong></div><div><span>{{ t('En attente') }}</span><strong>{{ (int)$business['pending_reservations'] }}</strong></div><div><span>{{ t('Confirmées') }}</span><strong>{{ (int)$business['confirmed_reservations'] }}</strong></div><div><span>{{ t('Annulées') }}</span><strong>{{ (int)$business['cancelled_reservations'] }}</strong></div><div><span>{{ t('Refusées') }}</span><strong>{{ (int)$business['refused_reservations'] }}</strong></div></div>
              @if (!empty($financeByBusiness[(int)$business['id']]))
                <div class="owner-finance-breakdown"><p class="owner-finance-note">{{ t('Montants réservés, pas encore encaissés.') }}</p>@foreach ($financeByBusiness[(int)$business['id']] as $amounts)<div><span>{{ $amounts['currency'] }} {{ t('confirmé') }}</span><strong>{{ $amounts['confirmed_value'] }} {{ $amounts['currency'] }}</strong><span>{{ $amounts['currency'] }} {{ t('en attente') }}</span><strong>{{ $amounts['pending_value'] }} {{ $amounts['currency'] }}</strong></div>@endforeach</div>
              @else<p class="owner-finance-note">{{ t('Les montants s’affichent ici dès votre première prestation.') }}</p>@endif
            </article>
          @endforeach
        </div>
      </section>

      <section class="owner-reservations-section" id="reservations" aria-labelledby="incoming-reservations-title">
        <div class="professional-section-heading"><div><p class="eyebrow">{{ t('Demandes reçues') }}</p><h2 id="incoming-reservations-title">{{ t('Réservations') }}</h2><p>{{ t('Répondez à vos clients avant l’expiration de leur demande.') }}</p></div></div>
        <form class="owner-reservation-filters" method="get" action="{{ route('business.dashboard') }}">
          <div><label for="owner-business-filter">{{ t('Entreprise') }}</label><select id="owner-business-filter" name="business"><option value="all"{!! $businessSelector === 'all' ? ' selected' : '' !!}>{{ t('Toutes mes entreprises') }}</option>@foreach ($businesses as $business)<option value="{{ $business['public_id'] }}"{!! $businessSelector === (string)$business['public_id'] ? ' selected' : '' !!}>{{ $business['display_name'] }}</option>@endforeach</select></div>
          <div><label for="owner-status-filter">{{ t('État') }}</label><select id="owner-status-filter" name="status"><option value="all"{!! $statusFilter === 'all' ? ' selected' : '' !!}>{{ t('Tous les états') }}</option><option value="pending"{!! $statusFilter === 'pending' ? ' selected' : '' !!}>{{ t('À confirmer') }}</option><option value="confirmed"{!! $statusFilter === 'confirmed' ? ' selected' : '' !!}>{{ t('Confirmées') }}</option><option value="refused"{!! $statusFilter === 'refused' ? ' selected' : '' !!}>{{ t('Refusées') }}</option><option value="cancelled"{!! $statusFilter === 'cancelled' ? ' selected' : '' !!}>{{ t('Annulées') }}</option><option value="expired"{!! $statusFilter === 'expired' ? ' selected' : '' !!}>{{ t('Expirées') }}</option></select></div>
          <button class="button button-dark" type="submit">{{ t('Filtrer') }} <span aria-hidden="true">→</span></button>
          @if ($statusFilter !== 'all' || $businessSelector !== 'all')<a class="owner-filter-clear" href="{{ route('business.dashboard') }}">{{ t('Effacer les filtres') }}</a>@endif
        </form>
        @if (!$reservations)
          <div class="professional-message"><span class="professional-empty-icon" aria-hidden="true">▢</span><h3>{!! $summary['total'] === 0 ? t('Aucune demande pour l’instant.') : t('Aucune demande ne correspond à ces filtres.') !!}</h3><p>{!! $summary['total'] === 0 ? t('Les nouvelles demandes s’afficheront ici.') : t('Essayez une autre entreprise ou un autre état.') !!}</p></div>
        @else
          <div class="owner-reservation-list" aria-live="polite">
            @foreach ($reservations as $reservation)@php
$zone = reservation_view_zone((string)$reservation['time_zone_snapshot']);
              $period = owner_reservation_period($reservation, $zone);
              $displayStatus = (string)$reservation['display_status'];
              $statusClass = preg_match('/\A[a-z]+\z/', $displayStatus) ? $displayStatus : 'unknown';
              $nowUtc = $databaseNowUtc;
              $holdActive = $reservation['status'] === 'pending' && (string)$reservation['hold_expires_at'] > $nowUtc && (string)$reservation['starts_at'] > $nowUtc;
              $canDecide = $holdActive;
              $createdAt = (new DateTimeImmutable('@' . (int)$reservation['created_epoch']))->setTimezone($zone);
              $imagePath = reservation_view_image($reservation['cover_image_path'] === null ? null : (string)$reservation['cover_image_path']);
              $duration = rtrim(rtrim((string)$reservation['duration_units'], '0'), '.');
              if ($duration === '') $duration = '0';
              $unitLabel = t($reservation['pricing_unit'] === 'day' ? 'jour(s)' : 'heure(s)');
@endphp
              <article class="owner-reservation-card">
                <div class="owner-reservation-image"><img src="{{ $imagePath }}" alt="{{ $reservation['resource_name'] }}" loading="lazy"></div>
                <div class="owner-reservation-content">
                  <div class="owner-reservation-top"><div><p class="owner-reservation-business">{{ $reservation['business_name'] }} · {{ $reservation['city'] }}</p><h3>{{ $reservation['resource_name'] }}</h3></div><span class="reservation-status status-{{ $statusClass }}">{{ owner_reservation_status_label($displayStatus) }}</span></div>
                  <div class="owner-customer-row"><span>{{ t('Client') }}</span><strong>{{ $reservation['customer_name'] }}</strong></div>
                  <p class="owner-reservation-period">{{ $period['title'] }}</p><p class="reservation-period-detail">{{ $period['detail'] }}</p>
                  <dl class="owner-reservation-details"><div><dt>{{ t('Durée') }}</dt><dd>{{ $duration . ' ' . $unitLabel }}</dd></div><div><dt>{{ t('Personnes') }}</dt><dd>{{ (int)$reservation['guest_count'] }}</dd></div><div><dt>{{ t('Prix unitaire') }}</dt><dd>{{ $reservation['unit_price_snapshot'] }} {{ $reservation['currency'] }} / {{ t($reservation['pricing_unit'] === 'day' ? 'jour' : 'heure') }}</dd></div><div><dt>{{ t('Total') }}</dt><dd>{{ $reservation['total_price'] }} {{ $reservation['currency'] }}</dd></div><div><dt>{{ t('Demandée le') }}</dt><dd>{{ $createdAt->format('d/m/Y') }}</dd></div><div><dt>{{ t('Référence') }}</dt><dd class="reservation-reference">#{{ $reservation['public_id'] }}</dd></div></dl>
                  @if ($holdActive)<p class="reservation-hold-note">{{ t('Répondez avant le') }} {{ reservation_view_local_time((string)$reservation['hold_expires_at'], $zone)->format('d/m/Y · H:i') }} {{ t('heure du Maroc.') }}</p>@endif
                  @if ($canDecide)<form class="owner-decision-form" method="post" data-loading-form action="{{ route('business.dashboard') }}">@csrf<input type="hidden" name="reservation_action" value="decide"><input type="hidden" name="reservation_public_id" value="{{ $reservation['public_id'] }}"><label class="owner-decision-confirm"><input type="checkbox" name="confirm_decision" value="1" required><span>{{ t('J’ai lu cette demande et je confirme ma décision.') }}</span></label><div><button class="owner-confirm-button" type="submit" name="decision" value="confirm" onclick="return confirm('Confirm this reservation? Its time will be blocked for other requests.');">{{ t('Confirmer') }}</button><button class="owner-refuse-button" type="submit" name="decision" value="refuse" onclick="return confirm('Refuse this reservation? The requested time will be released.');">{{ t('Refuser') }}</button></div></form>@endif
                </div>
              </article>
            @endforeach
          </div>
          @if ($totalPages > 1)<nav class="reservation-pagination" aria-label="{{ t('Pages de réservations') }}">@if ($pageNumber > 1)<a href="{{ route('business.dashboard') }}?{{ http_build_query(array_merge($filterQuery, ['page' => $pageNumber - 1])) }}" rel="prev">← {{ t('Précédent') }}</a>@else<span></span>@endif<span>{{ t('Page') }} {{ (int)$pageNumber }} of {{ (int)$totalPages }}</span>@if ($pageNumber < $totalPages)<a href="{{ route('business.dashboard') }}?{{ http_build_query(array_merge($filterQuery, ['page' => $pageNumber + 1])) }}" rel="next">{{ t('Suivant') }} →</a>@else<span></span>@endif</nav>@endif
        @endif
      </section>
    @endif
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="{{ route('professional-workspace') }}">{{ t('Retour à l’espace pro') }} <span>↗</span></a></footer>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
