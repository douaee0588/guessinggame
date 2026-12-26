@extends('layouts.module')

@section('content')
<div class="gestion">
@include('partials.pro-tabs', ['tab' => 'settings', 'tabQuery' => '?business=' . rawurlencode($selectedBusinessPublicId), 'tabType' => $tabType])
@if ($notice !== '')<p class="module-flash module-flash-notice" role="status"><span>{{ $notice }}</span></p>@endif
@if ($errors)<div class="module-flash module-flash-error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if ($loadError)<section class="module-empty professional-message professional-error" role="alert"><h2>{{ t('Cette page est momentanément indisponible') }}</h2><p>{{ t('Nous n’avons pas pu charger votre entreprise. Rechargez la page dans un instant.') }}</p></section>
@elseif (!$businesses)<section class="module-empty professional-message"><h2>{{ t('Aucune entreprise sur ce compte.') }}</h2><p>{{ t('Vos informations et vos horaires s’afficheront ici après l’approbation de votre entreprise.') }}</p></section>
@else
  <form class="professional-business-picker" method="get" action="{{ route('business.settings') }}"><label for="settings-business">{{ t('Entreprise') }}</label><select id="settings-business" name="business">@foreach ($businesses as $business)<option value="{{ $business['public_id'] }}"{!! (string)$business['public_id'] === $selectedBusinessPublicId ? ' selected' : '' !!}>{{ $business['display_name'] }}</option>@endforeach</select><button class="module-button module-button-light" type="submit">{{ t('Afficher') }}</button></form>
  @if (!$selectedBusiness)<section class="module-empty professional-message"><h2>{{ t('Choisissez une entreprise.') }}</h2><p>{{ t('Choisissez l’entreprise ci-dessus pour voir et modifier ses informations.') }}</p></section>@else
  <section class="module-card professional-management-section" id="business-information" aria-labelledby="business-information-title"><div class="professional-section-heading"><div><h2 id="business-information-title">{{ t('Informations de l’entreprise') }}</h2><p>{{ t('Le métier et la vérification ne changent pas ici.') }}</p></div></div>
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
      <button class="module-button professional-form-wide" type="submit">{{ t('Enregistrer les informations') }}</button>
    </div></form>
  </section>

  <section class="module-card professional-management-section" id="opening-hours" aria-labelledby="opening-hours-title"><div class="professional-section-heading"><div><h2 id="opening-hours-title">{{ t('Horaires de la semaine') }}</h2><p>{{ t('Les clients réservent seulement pendant ces horaires.') }}</p></div></div>
    <form class="professional-management-form" method="post" action="{{ route('business.settings') }}?business={!! rawurlencode($selectedBusinessPublicId) !!}#opening-hours">@csrf<input type="hidden" name="business_public_id" value="{{ $selectedBusinessPublicId }}"><input type="hidden" name="settings_action" value="save_hours"><div class="professional-hours-list">
      @foreach ($weekdays as $weekday => $label)@php $row = $hours[$weekday] ?? ['is_closed' => 0, 'opens_at' => null, 'closes_at' => null]; $closedPost = $submittedHours['closed'][$weekday] ?? null; $submittedClosed = is_scalar($closedPost) && (string)$closedPost === '1'; $openValue = $submittedHours !== null ? professional_settings_post_time($submittedHours['opens_at'][$weekday] ?? null) : ($row['opens_at'] === null ? '' : substr((string)$row['opens_at'], 0, 5)); $closeValue = $submittedHours !== null ? professional_settings_post_time($submittedHours['closes_at'][$weekday] ?? null) : ($row['closes_at'] === null ? '' : substr((string)$row['closes_at'], 0, 5)); $closedValue = $submittedHours !== null ? $submittedClosed : (int)$row['is_closed'] === 1; @endphp
        <div class="professional-hours-row"><strong>{!! $label !!}</strong><label class="professional-closed-check"><input type="checkbox" name="closed[{!! $weekday !!}]" value="1"{!! $closedValue ? ' checked' : '' !!}> {{ t('Fermé') }}</label><div><label for="opens-{!! $weekday !!}">{{ t('Ouverture') }}</label><input id="opens-{!! $weekday !!}" name="opens_at[{!! $weekday !!}]" type="time" value="{{ $openValue }}"{!! $closedValue ? ' disabled' : '' !!}></div><div><label for="closes-{!! $weekday !!}">{{ t('Fermeture') }}</label><input id="closes-{!! $weekday !!}" name="closes_at[{!! $weekday !!}]" type="time" value="{{ $closeValue }}"{!! $closedValue ? ' disabled' : '' !!}></div></div>
      @endforeach
      <p class="professional-form-note">{{ t('L’heure de fermeture vient après l’heure d’ouverture. Cochez « Fermé » pour un jour de repos.') }}</p><button class="module-button" type="submit">{{ t('Enregistrer les horaires') }}</button>
    </div></form>
  </section>
  @endif
@endif
</div>
  <script>
    document.querySelectorAll('.professional-hours-row').forEach((row) => {
      const closed = row.querySelector('input[type="checkbox"]');
      const times = row.querySelectorAll('input[type="time"]');
      closed?.addEventListener('change', () => times.forEach((input) => { input.disabled = closed.checked; }));
    });
  </script>
@endsection
