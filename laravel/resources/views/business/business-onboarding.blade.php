@extends('layouts.pro')

@section('content')
<main class="onboarding-main">
  <div class="onboarding-top"><a class="back-link" href="{{ route('professional-workspace') }}">{!! pro_arrow(true) !!} {{ t('Espace pro') }}</a>@if ($draft)<span class="saved-indicator"><i></i> {{ t('Brouillon privé') }} · {{ $draftLabel }}</span>@endif</div>
  @php pro_creation_steps($step === 'template' ? 'studio' : 'details', $draftPublicId, $draft ? ['studio'] : []); @endphp
  @if ($errors)<div class="feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  @if ($step === 'template')
    <div class="onboarding-intro"><h1 id="onboarding-title">{{ t('Quel est votre métier ?') }}</h1><p>{{ t('Tous les services de SYNKRA sont ouverts aux professionnels. Choisissez le vôtre : les outils s’adaptent.') }}</p></div>
    <div class="trade-grid">
      @foreach ($categories as $id => $category)@php [$photo, $text] = $tradeCards[$category['type_key']] ?? ['assets/images/hero-morocco.jpg', '']; $selected = $draft && (int)$draft['business_type_id'] === $id; ob_start(); @endphp
        <img src="{{ $photo }}" alt="" width="480" height="300" loading="lazy"><span class="trade-body"><strong>{{ t((string)$category['name']) }}</strong><span>{!! $text !== '' ? te($text) : '' !!}</span><b>{{ t($selected ? 'Votre métier actuel' : 'Choisir') }} {!! pro_arrow() !!}</b></span>
      @php $inner = ob_get_clean(); @endphp
@if ($draft)
        <a class="trade-card {!! $selected ? 'is-selected' : '' !!}" href="{{ route('business.onboarding') }}?draft={!! rawurlencode($draftPublicId) !!}&amp;step=details&amp;type={!! $id !!}">{!! $inner !!}</a>
      @else
        <form method="post" data-loading-form data-loading-message="{{ t('Préparation de votre espace') }}" action="{{ route('business.onboarding') }}">@csrf<input type="hidden" name="onboarding_action" value="create_draft"><input type="hidden" name="business_type_id" value="{!! $id !!}"><input type="hidden" name="creation_request_key" value="{{ $createRequestKey }}"><button class="trade-card" type="submit">{!! $inner !!}</button></form>
      @endif
@endforeach
    </div>
  @else
    <div class="onboarding-intro"><h1 id="onboarding-title">{{ t('Présentez votre entreprise.') }}</h1><p>{{ t('Tous les champs sont obligatoires : la page suivante s’ouvre quand tout est rempli. Rien n’est publié pour l’instant.') }}</p></div>
    <form class="business-details-form" method="post" data-loading-form data-loading-message="{{ t('Enregistrement') }}" action="{{ route('business.onboarding') }}?draft={!! rawurlencode($draftPublicId) !!}&amp;step=details">
      @csrf<input type="hidden" name="onboarding_action" value="save_details"><input type="hidden" name="draft" value="{{ $draftPublicId }}">
      <fieldset class="form-part"><legend>{{ t('Votre activité') }}</legend><div class="form-grid">
        <div class="field-block"><label for="display-name">{{ t('Nom affiché aux clients') }}</label><input id="display-name" name="display_name" required minlength="3" maxlength="150" autocomplete="organization" value="{{ $formValues['display_name'] }}"{!! $aria('display_name') !!}><small>{{ t('Le nom que les clients verront sur votre page.') }}</small>{!! $fieldError('display_name') !!}</div>
        <div class="field-block"><label for="legal-name">{{ t('Nom légal') }}</label><input id="legal-name" name="legal_name" required minlength="3" maxlength="190" value="{{ $formValues['legal_name'] }}"{!! $aria('legal_name') !!}><small>{{ t('Le nom écrit sur vos papiers officiels : raison sociale, ou votre nom si vous êtes auto-entrepreneur.') }}</small>{!! $fieldError('legal_name') !!}</div>
        <div class="field-block field-wide"><label for="business-type">{{ t('Métier') }}</label><select id="business-type" name="business_type_id" required{!! $aria('business_type_id') !!}><option value="">{{ t('Choisissez votre métier') }}</option>@foreach ($categories as $id => $category)<option value="{!! $id !!}"{{ (int)$formValues['business_type_id'] === $id ? ' selected' : '' }}>{{ t((string)$category['name']) }}</option>@endforeach</select>{!! $fieldError('business_type_id') !!}</div>
        <div class="field-block field-wide"><label for="description">{{ t('Présentation de votre activité') }}</label><textarea id="description" name="description" rows="4" required minlength="20" maxlength="5000" placeholder="{{ t('Exemple : nous louons des voitures récentes à Fès, avec livraison à l’aéroport et assistance 7 jours sur 7.') }}"{!! $aria('description') !!}>{{ $formValues['description'] }}</textarea><small>{{ t('En quelques phrases : ce que vous proposez, pour qui, et ce qui vous distingue. Les clients la liront.') }}</small>{!! $fieldError('description') !!}</div>
      </div></fieldset>
      <fieldset class="form-part"><legend>{{ t('Où vous trouver') }}</legend><div class="form-grid">
        <div class="field-block"><label for="region">{{ t('Région') }}</label><select id="region" name="region" required><option value="">{{ t('Choisissez une région') }}</option>@foreach (array_keys(MOROCCO_REGIONS) as $region)<option value="{{ $region }}"{!! $region === $selectedRegion ? ' selected' : '' !!}>{{ t($region) }}</option>@endforeach</select><small>{{ t('Pays : Maroc') }}</small></div>
        <div class="field-block"><label for="city">{{ t('Ville') }}</label><select id="city" name="city" required{!! $aria('city') !!}>{!! morocco_city_options($formValues['city']) !!}</select><small data-city-help data-pick="{{ t('Choisissez d’abord la région : ses villes s’affichent ici.') }}"></small>{!! $fieldError('city') !!}</div>
        <div class="field-block field-wide"><label for="address">{{ t('Adresse') }}</label><input id="address" name="address_line_1" required minlength="5" maxlength="190" autocomplete="street-address" value="{{ $formValues['address_line_1'] }}" placeholder="{{ t('Numéro, rue, quartier') }}"{!! $aria('address_line_1') !!}>{!! $fieldError('address_line_1') !!}</div>
      </div></fieldset>
      <fieldset class="form-part"><legend>{{ t('Vos contacts') }}</legend><div class="form-grid">
        <div class="field-block"><label for="contact-email">{{ t('E-mail professionnel') }}</label><input id="contact-email" name="contact_email" type="email" dir="ltr" required maxlength="190" autocomplete="email" value="{{ $formValues['contact_email'] }}" placeholder="contact@exemple.ma"{!! $aria('contact_email') !!}>{!! $fieldError('contact_email') !!}</div>
        <div class="field-block"><label for="contact-phone">{{ t('Téléphone professionnel') }}</label><input id="contact-phone" name="contact_phone" type="tel" dir="ltr" required maxlength="30" autocomplete="tel" pattern="(\+212|00212|0)[0-9 .\-]{9,16}" title="{{ t('Écrivez un numéro marocain, par exemple 06 12 34 56 78.') }}" value="{{ $formValues['contact_phone'] }}" placeholder="06 12 34 56 78"{!! $aria('contact_phone') !!}>{!! $fieldError('contact_phone') !!}</div>
      </div></fieldset>
      <div class="wizard-actions"><a class="secondary-action" href="{{ route('business.onboarding') }}?draft={!! rawurlencode($draftPublicId) !!}&amp;step=template">{!! pro_arrow(true) !!} {{ t('Changer de métier') }}</a><button class="primary" type="submit">{{ t('Enregistrer et continuer vers les documents') }} {!! pro_arrow() !!}</button></div>
    </form>
  @endif
</main>
@endsection
