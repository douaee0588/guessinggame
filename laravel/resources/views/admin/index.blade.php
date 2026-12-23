<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#1a4268">
  <title>SYNKRA Control · Applications</title>
  <link rel="icon" href="{{ asset('assets/platform/brand/logo-3d-128.png') }}">
  <link rel="stylesheet" href="{{ asset('css/style.css?v=chaouen4') }}"><link rel="stylesheet" href="{{ asset('css/platform-account.css?v=chaouen4') }}"><link rel="stylesheet" href="{{ asset('css/admin.css?v=chaouen4') }}">
</head>
<body class="account-body platform-account-body admin-body">
  <header class="navbar auth-navbar"><a href="{{ route('platform') }}" class="logo">SYNKRA<span>.</span> <small class="admin-badge">Control</small></a><nav class="account-top-links" aria-label="Main navigation"><a class="back-link" href="{{ route('account') }}?theme=platform">My account</a><form method="post" action="{{ route('logout') }}">@csrf
<input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit">Log out</button></form></nav></header>
  <main class="reservations-shell">
    <section class="reservations-heading"><div><p class="eyebrow">SYNKRA CONTROL</p><h1>Business applications</h1><p>Review submitted information and documents. Approving grants business-owner access; the owner still publishes the website.</p></div></section>
    @if ($notice !== '')<p class="auth-feedback success" role="status">{{ $notice }}</p>@endif
    @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <nav class="professional-tabs" aria-label="Application status">@foreach (['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Changes requested'] as $key => $label)<a href="?status={!! $key !!}" class="{!! $filter === $key ? 'active' : '' !!}"{!! $filter === $key ? ' aria-current="page"' : '' !!}>{{ $label }} · {{ (int)($counts[$key] ?? 0) }}</a>@endforeach</nav>
    @if (!$applications)
      <section class="reservations-message"><span class="reservation-empty-icon" aria-hidden="true">✓</span><h2>Nothing here.</h2><p>{!! $filter === 'pending' ? 'No application is waiting for review.' : 'No application has this status yet.' !!}</p></section>
    @else
      <div class="admin-list">
      @foreach ($applications as $app)@php $docsFor = $documents[(int)$app['id']] ?? []; @endphp
        <article class="account-card admin-application">
          <div class="account-card-heading"><div><p class="eyebrow">{{ $app['category'] }} · {{ $app['city'] }}, {{ $app['country_code'] }}</p><h2>{{ $app['display_name'] }}</h2><p>Owner: {{ $app['first_name'] . ' ' . $app['last_name'] }} · {{ $app['owner_email'] }}</p></div><span class="reservation-status status-{{ $app['verification_status'] }}">{{ ucfirst((string)$app['verification_status']) }}</span></div>
          <dl class="reservation-details">
            <div><dt>Legal name</dt><dd>{{ $app['legal_name'] }}</dd></div>
            <div><dt>Structure</dt><dd>{{ $app['legal_structure'] === 'other' ? ($app['legal_structure_other'] ?: 'Other') : str_replace('_', ' ', (string)($app['legal_structure'] ?? '—')) }}</dd></div>
            <div><dt>Registration</dt><dd>{{ $app['registration_number'] ?: '—' }}</dd></div>
            <div><dt>ICE</dt><dd>{{ $app['ice_identifier'] ?: '—' }}</dd></div>
            <div><dt>Contact</dt><dd>{{ trim(($app['contact_email'] ?? '') . ' ' . ($app['contact_phone'] ?? '')) ?: '—' }}</dd></div>
            <div><dt>Submitted</dt><dd>{!! $app['submitted_at'] ? auth_h(gmdate('M j, Y · H:i', strtotime($app['submitted_at'] . ' UTC'))) . ' UTC' : '—' !!}</dd></div>
          </dl>
          <div class="admin-docs"><h3>Supporting documents</h3>@if ($docsFor)<ul>@foreach ($docsFor as $doc)<li><span><strong>{!! auth_h(DOCUMENT_CHECK_TYPES[$doc['document_type']]['title'] ?? 'Photo du lieu, de l’équipe ou des véhicules') !!}</strong> · {!! auth_h($doc['original_filename']) !!} · {!! number_format((int)$doc['file_size'] / 1024) !!} KB<?php if ($doc['keywords']): ?><br>Mots-clés trouvés : {!! auth_h(str_replace(' | ', ', ', (string)$doc['keywords'])) !!}@if ($doc['notes'])<br><strong>{!! auth_h(str_replace(' | ', ' ', (string)$doc['notes'])) !!}</strong>@endif
@elseif ($doc['document_type'] !== 'supporting_document')<br>Envoyé avant le contrôle automatique.@endif</span><a href="{{ route('admin.document') }}?document={!! rawurlencode((string)$doc['public_id']) !!}">Download</a></li>@endforeach</ul><p>Le contrôle automatique reconnaît le type du papier et compare les numéros. Avant d’approuver, ouvrez chaque document et vérifiez que l’ICE et le registre de commerce existent sur les sites officiels (ICE : <a href="https://www.ice.gov.ma" rel="noreferrer">ice.gov.ma</a>, registre : <a href="https://www.directinfo.ma" rel="noreferrer">directinfo.ma</a>).</p>@else<p>No documents attached.</p>@endif</div>
          @if ($app['review_notes'])<p class="admin-notes"><strong>Review notes:</strong> {!! nl2br(auth_h($app['review_notes'])) !!}</p>@endif
          @if ($app['verification_status'] === 'pending')
          <form class="account-form admin-decision" method="post" action="{{ route('admin.index') }}">
            @csrf
<input type="hidden" name="business_public_id" value="{{ $app['public_id'] }}">
            <div><label for="notes-{{ (int)$app['id'] }}">Notes for the owner <span>(required to request changes)</span></label><textarea id="notes-{{ (int)$app['id'] }}" name="review_notes" maxlength="2000" rows="3"></textarea></div>
            <div class="admin-decision-buttons"><button class="owner-confirm-button" type="submit" name="decision" value="approve">Approve business</button><button class="owner-refuse-button" type="submit" name="decision" value="reject">Request changes</button></div>
          </form>
          @endif
        </article>
      @endforeach
      </div>
    @endif
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA · Control</p><a href="{{ route('platform') }}">Back to SYNKRA <span>↗</span></a></footer>
</body>
</html>
