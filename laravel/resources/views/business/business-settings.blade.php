<!doctype html>
<html lang="{!! synkra_lang() !!}" dir="{!! synkra_dir() !!}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f8fb"><title>{{ t('Infos et horaires') }} | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/style.css?v=sombre1') }}">
  <link rel="stylesheet" href="{{ asset('css/pro-manage.css?v=sombre1') }}">
</head>
<body class="account-body professional-body">
<header class="navbar auth-navbar professional-navbar"><a href="{{ route('platform') }}#main" class="logo">SYNKRA<span>.</span></a><nav class="account-top-links" aria-label="{{ t('Navigation principale') }}">{!! synkra_lang_switch() !!}<a class="back-link" href="{{ route('business.dashboard') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}">{{ t('Espace professionnel') }}</a><a class="back-link" href="{{ route('account') }}?theme=platform">{{ t('Mon compte') }}</a><form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="platform"><button class="account-logout" type="submit">{{ t('Se déconnecter') }}</button></form></nav></header>
  <main class="professional-shell">
    <section class="professional-heading"><div><p class="eyebrow">{{ t('Gestion de l’entreprise') }}</p><h1>{{ t('Infos et horaires') }}</h1><p>{{ t('Les informations vues par vos clients et vos horaires de la semaine.') }}</p></div></section>
    <nav class="professional-tabs" aria-label="{{ t('Gestion de l’entreprise') }}"><a href="{{ route('business.dashboard') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}#overview">{{ t('Vue d’ensemble') }}</a><a href="{{ route('business.dashboard') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}#reservations">{{ t('Réservations') }}</a><a href="{{ route('business.resources') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}">{{ t('Prestations') }}</a><a class="active" aria-current="page" href="{{ route('business.settings') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}">{{ t('Infos et horaires') }}</a><a href="{{ route('business.analytics') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}">{{ t('Statistiques') }}</a></nav>
    @if ($notice !== '')<p class="auth-feedback success" role="status">{{ $notice }}</p>@endif
    @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($loadError)<section class="professional-message professional-error" role="alert"><h2>{{ t('Cette page est momentanément indisponible') }}</h2><p>{{ t('Nous n’avons pas pu charger votre entreprise. Rechargez la page dans un instant.') }}</p></section>
    @elseif (!$businesses)<section class="professional-message"><h2>{{ t('Aucune entreprise sur ce compte.') }}</h2><p>{{ t('Vos informations et vos horaires s’afficheront ici après l’approbation de votre entreprise.') }}</p></section>
    @else
      <form class="professional-business-picker" method="get" action="{{ route('business.settings') }}"><label for="settings-business">{{ t('Entreprise') }}</label><select id="settings-business" name="business">@foreach ($businesses as $business)<option value="{{ $business['public_id'] }}"{!! (string)$business['public_id'] === $selectedBusinessPublicId ? ' selected' : '' !!}>{{ $business['display_name'] }}</option>@endforeach</select><button class="button button-outline" type="submit">{{ t('Afficher') }}</button></form>
      @if (!$selectedBusiness)<section class="professional-message"><h2>{{ t('Choisissez une entreprise.') }}</h2><p>{{ t('Choisissez l’entreprise ci-dessus pour voir et modifier ses informations.') }}</p></section>@else
      <section class="professional-management-section" id="business-information" aria-labelledby="business-information-title"><div class="professional-section-heading"><div><p class="eyebrow">{{ t('Informations publiques') }}</p><h2 id="business-information-title">{{ t('Informations de l’entreprise') }}</h2><p>{{ t('Le métier et la vérification ne changent pas ici.') }}</p></div></div>
        <form class="professional-management-form" method="post" action="{{ route('business.settings') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}#business-information">@csrf<input type="hidden" name="business_public_id" value="{{ $selectedBusinessPublicId }}"><input type="hidden" name="settings_action" value="save_business"><div class="professional-form-grid">
          <div><label for="business-display-name">{{ t('Nom affiché aux clients') }}</label><input id="business-display-name" name="display_name" minlength="3" maxlength="150" required value="{{ (string)($formBusiness['display_name'] ?? '') }}"></div>
          <div><label for="business-legal-name">{{ t('Nom légal') }}</label><input id="business-legal-name" name="legal_name" minlength="3" maxlength="190" required value="{{ (string)($formBusiness['legal_name'] ?? '') }}"></div>
          <div><label for="registration-number">{{ t('Numéro d’enregistrement') }}</label><input id="registration-number" name="registration_number" maxlength="80" required value="{{ (string)($formBusiness['registration_number'] ?? '') }}"></div>
          <div><label for="business-email">{{ t('E-mail professionnel') }}</label><input id="business-email" name="contact_email" type="email" maxlength="190" required value="{{ (string)($formBusiness['contact_email'] ?? '') }}"></div>
          <div><label for="business-phone">{{ t('Téléphone professionnel') }}</label><input id="business-phone" name="contact_phone" type="tel" maxlength="30" required value="{{ (string)($formBusiness['contact_phone'] ?? '') }}"></div>
          <div class="professional-form-wide"><label for="business-address-1">{{ t('Adresse') }}</label><input id="business-address-1" name="address_line_1" maxlength="190" required value="{{ (string)($formBusiness['address_line_1'] ?? '') }}"></div>
          <div class="professional-form-wide"><label for="business-address-2">{{ t('Complément d’adresse (facultatif)') }}</label><input id="business-address-2" name="address_line_2" maxlength="190" value="{{ (string)($formBusiness['address_line_2'] ?? '') }}"></div>
          <div><label for="business-city">{{ t('Ville') }}</label><select id="business-city" name="city" required>{!! morocco_city_options((string)($formBusiness['city'] ?? ''), true) !!}</select></div>
          <div><label for="business-postal">{{ t('Code postal (facultatif)') }}</label><input id="business-postal" name="postal_code" maxlength="20" value="{{ (string)($formBusiness['postal_code'] ?? '') }}"></div>
          <div><span class="professional-field-label">{{ t('Métier') }}</span><p class="professional-readonly-value">{{ t((string)$selectedBusiness['category']) }}</p></div>
          <div><span class="professional-field-label">{{ t('État') }}</span><p class="professional-readonly-value">{{ t(['draft' => 'Brouillon', 'pending' => 'En vérification', 'approved' => 'Approuvée', 'rejected' => 'À corriger', 'suspended' => 'Suspendue'][$selectedBusiness['verification_status']] ?? '—') }}</p></div>
          <div><span class="professional-field-label">{{ t('Pays') }}</span><p class="professional-readonly-value">{{ t('Maroc') }}</p></div>
          <button class="button button-dark professional-form-wide" type="submit">{{ t('Enregistrer les informations') }}</button>
        </div></form>
      </section>

      <section class="professional-management-section" id="opening-hours" aria-labelledby="opening-hours-title"><div class="professional-section-heading"><div><p class="eyebrow">{{ t('Horaires') }}</p><h2 id="opening-hours-title">{{ t('Horaires de la semaine') }}</h2><p>{{ t('Les clients réservent seulement pendant ces horaires.') }}</p></div></div>
        <form class="professional-management-form" method="post" action="{{ route('business.settings') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}#opening-hours">@csrf<input type="hidden" name="business_public_id" value="{{ $selectedBusinessPublicId }}"><input type="hidden" name="settings_action" value="save_hours"><div class="professional-hours-list">
          @foreach ($weekdays as $weekday => $label)@php $row = $hours[$weekday] ?? ['is_closed' => 0, 'opens_at' => null, 'closes_at' => null]; $closedPost = $submittedHours['closed'][$weekday] ?? null; $submittedClosed = is_scalar($closedPost) && (string)$closedPost === '1'; $openValue = $submittedHours !== null ? professional_settings_post_time($submittedHours['opens_at'][$weekday] ?? null) : ($row['opens_at'] === null ? '' : substr((string)$row['opens_at'], 0, 5)); $closeValue = $submittedHours !== null ? professional_settings_post_time($submittedHours['closes_at'][$weekday] ?? null) : ($row['closes_at'] === null ? '' : substr((string)$row['closes_at'], 0, 5)); $closedValue = $submittedHours !== null ? $submittedClosed : (int)$row['is_closed'] === 1; @endphp
            <div class="professional-hours-row"><strong>{!! $label !!}</strong><label class="professional-closed-check"><input type="checkbox" name="closed[{!! $weekday !!}]" value="1"{!! $closedValue ? ' checked' : '' !!}> {{ t('Fermé') }}</label><div><label for="opens-{!! $weekday !!}">{{ t('Ouverture') }}</label><input id="opens-{!! $weekday !!}" name="opens_at[{!! $weekday !!}]" type="time" value="{{ $openValue }}"{!! $closedValue ? ' disabled' : '' !!}></div><div><label for="closes-{!! $weekday !!}">{{ t('Fermeture') }}</label><input id="closes-{!! $weekday !!}" name="closes_at[{!! $weekday !!}]" type="time" value="{{ $closeValue }}"{!! $closedValue ? ' disabled' : '' !!}></div></div>
          @endforeach
          <p class="professional-form-note">{{ t('L’heure de fermeture vient après l’heure d’ouverture. Cochez « Fermé » pour un jour de repos.') }}</p><button class="button button-dark" type="submit">{{ t('Enregistrer les horaires') }}</button>
        </div></form>
      </section>
      @endif
    @endif
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="{{ route('business.dashboard') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}">{{ t('Retour à l’espace pro') }} <span>↗</span></a></footer>
  <script>
    document.querySelectorAll('.professional-hours-row').forEach((row) => {
      const closed = row.querySelector('input[type="checkbox"]');
      const times = row.querySelectorAll('input[type="time"]');
      closed?.addEventListener('change', () => times.forEach((input) => { input.disabled = closed.checked; }));
    });
  </script>
</body></html>
