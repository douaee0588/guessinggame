@extends('layouts.pro')

@section('content')
<main class="onboarding-main verification-main" id="application">
  <div class="onboarding-top"><a class="back-link" href="{{ route('professional-workspace') }}">{!! pro_arrow(true) !!} {{ t('Espace pro') }}</a><span class="status-pill status-{{ $status }}">{{ t(['draft' => 'Création non terminée', 'pending' => 'En vérification', 'approved' => 'Approuvée', 'rejected' => 'À corriger', 'suspended' => 'Suspendue'][$status] ?? $status) }}</span></div>
  @php if ($editable) pro_creation_steps($documentsDone ? ($pageDone ? 'send' : 'page') : 'documents', $publicId, array_merge(['studio', 'details'], $documentsDone ? ['documents'] : [], $pageDone ? ['page'] : [])); @endphp
  <div class="onboarding-intro"><h1>{{ t('Vos documents légaux') }}</h1><p>{!! te('Ils sont obligatoires. Sans eux, « %s » n’est pas créée et reste invisible pour les clients.', (string)$business['display_name']) !!}</p></div>
  @if ($notice !== '')<p class="feedback success" role="status">{{ t($notice) }}</p>@endif
  @if ($errors && $errorSlot === '')<div class="feedback error" role="alert">{{ implode(' ', $errors) }}</div>@endif

  @if ($status === 'pending')<section class="pro-banner is-wait" role="status"><strong>{{ t('Votre dossier est en cours d’examen.') }}</strong><p>{{ t('Vos documents sont verrouillés pendant l’examen. Vous recevrez la réponse par e-mail.') }}</p></section>
  @elseif ($status === 'approved')<section class="pro-banner is-ok"><strong>{{ t('Votre entreprise est approuvée.') }}</strong><p>{{ t('Vous pouvez maintenant ajouter vos prestations et publier votre page.') }}</p></section>
  @elseif ($status === 'rejected' && trim((string)($business['review_notes'] ?? '')) !== '')<section class="pro-banner is-bad"><strong>{{ t('SYNKRA vous demande une correction.') }}</strong><p>{!! nl2br(auth_h((string)$business['review_notes'])) !!}</p></section>@endif

  @if ($editable)
  <section class="pro-card" id="statut" aria-labelledby="legal-title">
    <h2 id="legal-title">{{ t('1. Statut et numéros officiels') }}</h2><p class="pro-help">{{ t('Copiez les numéros écrits sur vos papiers : ils sont comparés aux documents que vous envoyez.') }}</p>
    <form method="post" action="{{ $self }}#statut" data-loading-form data-loading-message="{{ t('Enregistrement') }}">{!! $hidden('save_information') !!}
      <div class="form-grid">
        <div class="field-block"><label for="legal-structure">{{ t('Statut juridique') }}</label><select id="legal-structure" name="legal_structure" required><option value="">{{ t('Choisissez votre statut') }}</option>@foreach ($structures as $key => $label)<option value="{!! $key !!}"{!! $posted('legal_structure') === $key ? ' selected' : '' !!}>{{ t($label) }}</option>@endforeach</select><small>{{ t('Pas encore enregistré ? Le statut d’auto-entrepreneur se demande en ligne au Registre national de l’auto-entrepreneur.') }}</small></div>
        <div class="field-block" id="other-structure-field"{!! $posted('legal_structure') !== 'other' ? ' hidden' : '' !!}><label for="legal-structure-other">{{ t('Précisez votre statut') }}</label><input id="legal-structure-other" name="legal_structure_other" maxlength="120" value="{{ $posted('legal_structure_other') }}"></div>
        <div class="field-block"><label for="registration-number">{{ t('Numéro d’enregistrement') }}</label><input id="registration-number" name="registration_number" dir="ltr" required maxlength="80" value="{{ $posted('registration_number') }}"><small>{{ t('Registre de commerce, numéro d’auto-entrepreneur ou numéro de récépissé.') }}</small></div>
        <div class="field-block"><label for="ice-identifier">{{ t('Numéro ICE') }}</label><input id="ice-identifier" name="ice_identifier" dir="ltr" required inputmode="numeric" minlength="15" maxlength="20" value="{{ $posted('ice_identifier') }}"><small>{{ t('15 chiffres. Il est sur votre attestation ICE et sur vos factures.') }}</small></div>
      </div>
      <div class="wizard-actions"><button class="primary" type="submit">{{ t($legalDone ? 'Mettre à jour' : 'Enregistrer et ouvrir les documents') }}</button></div>
    </form>
  </section>
  @endif

  <section class="pro-card" id="documents" aria-labelledby="documents-title">
    <h2 id="documents-title">{{ t('2. Documents') }}</h2>
    <p class="pro-help">{{ t('Chaque papier est lu dès que vous le choisissez. Si les mots officiels sont trouvés, il est accepté ; sinon il est refusé et on vous dit pourquoi. PDF, JPEG ou PNG, 5 Mo au maximum.') }}</p>
    @if ($editable && !$legalDone)<p class="pro-lock">{{ t('Enregistrez d’abord votre statut et vos numéros ci-dessus pour ouvrir cette partie.') }}</p>@endif
    <div class="document-slots">
      @foreach ($slots as $type => $slot)@php
$files = $documents[$type] ?? []; $isPhoto = $type === 'supporting_document';
          $accepted = $files !== [] && ($isPhoto || $files[0]['keywords'] !== null); $refused = $errorSlot === $type && $errors;
@endphp
      <article class="document-slot {!! $refused ? 'is-refused' : ($accepted ? 'is-accepted' : '') !!}" data-slot="{!! $type !!}">
        <header><h3>{{ t($slot['title']) }}</h3><span class="slot-state">{{ t($accepted ? 'Accepté' : ($slot['required'] ? 'Obligatoire' : 'Conseillé')) }}</span></header>
        <p>{{ t($slot['help']) }}@if ($type === 'professional_certificate' && $tradeHint !== '') <strong>{{ t($tradeHint) }}</strong>@endif</p>
        @if (!$accepted)<ul class="slot-examples">@foreach ($slot['examples'] as $example)<li>{{ t($example) }}</li>@endforeach</ul>@endif
        @if ($refused)<p class="slot-refusal" role="alert"><strong>{{ t('Refusé.') }}</strong> {{ implode(' ', $errors) }}</p>@endif
        @foreach ($files as $file)<div class="slot-file"><a href="{{ route('business.document') }}?document={!! rawurlencode((string)$file['public_id']) !!}">{{ $file['original_filename'] }}</a>
          @if ($editable)<form method="post" action="{{ $self }}#documents">{!! $hidden('delete_document') !!}<input type="hidden" name="document" value="{{ $file['public_id'] }}"><button type="submit">{{ t('Retirer') }}</button></form>@endif
          @if ($file['keywords'])<p>{{ t('Mots trouvés') }} : {{ implode(', ', array_map('t', explode(' | ', (string)$file['keywords']))) }}</p>@endif</div>@endforeach
        @if ($editable && ($legalDone || $isPhoto))
        <form method="post" enctype="multipart/form-data" action="{{ $self }}#documents" data-document-form="{!! $type !!}">{!! $hidden('upload_document') !!}
          <input type="hidden" name="document_type" value="{!! $type !!}"><input type="hidden" name="document_text" value=""><input type="hidden" name="document_reader" value="">
          <label class="slot-button"><input type="file" name="document" accept="{!! $isPhoto ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png' !!}"><span>{{ t($isPhoto ? 'Ajouter une photo' : ($files ? 'Remplacer le document' : 'Choisir le document')) }}</span></label>
          <progress max="1" hidden></progress><p class="reader-status" data-reader-status role="status"></p>
        </form>@endif
      </article>
      @endforeach
    </div>
    <noscript><p class="feedback error">{{ t('Activez JavaScript dans votre navigateur : il est nécessaire pour lire vos documents.') }}</p></noscript>
    <p class="pro-help">{{ t('La lecture se fait dans votre navigateur : vos papiers ne passent par aucun service extérieur. L’équipe SYNKRA vérifie ensuite le dossier avant de l’approuver.') }}</p>
  </section>

  @if ($editable)
  <section class="pro-card" id="envoi" aria-labelledby="send-title">
    <h2 id="send-title">{{ t('3. Récapitulatif et envoi') }}</h2>
    <dl class="review-details">
      <div><dt>{{ t('Entreprise') }}</dt><dd>{{ $business['display_name'] }}</dd></div><div><dt>{{ t('Nom légal') }}</dt><dd>{{ $business['legal_name'] }}</dd></div>
      <div><dt>{{ t('Métier') }}</dt><dd>{{ t((string)$business['category']) }}</dd></div><div><dt>{{ t('Adresse') }}</dt><dd>{{ $business['address_line_1'] . ', ' . $business['city'] }}, {{ t('Maroc') }}</dd></div>
      <div><dt>{{ t('Contact') }}</dt><dd><bdi>{{ $business['contact_email'] }}</bdi><br><bdi>{{ $business['contact_phone'] }}</bdi></dd></div><div><dt>{{ t('Numéro ICE') }}</dt><dd><bdi>{!! $legalDone ? auth_h((string)$business['ice_identifier']) : '—' !!}</bdi></dd></div>
    </dl>
    <ul class="pro-checklist">@foreach ($checks as [$label, $passed])<li class="{!! $passed ? 'is-done' : '' !!}"><span aria-hidden="true">{!! $passed ? '✓' : '' !!}</span>{{ t($label) }}<b>{{ t($passed ? 'Fait' : 'À faire') }}</b></li>@endforeach</ul>
    <div class="wizard-actions"><a class="secondary-action" href="{{ route('business.onboarding') }}?draft={!! rawurlencode($publicId) !!}&amp;step=details">{{ t('Modifier les informations') }}</a>
      @if ($documentsDone)<a class="{!! $photosDone ? 'secondary-action' : 'primary' !!}" href="{{ route('business.photos') }}?business={!! rawurlencode($publicId) !!}">{{ t('Mes photos') }}</a>@endif
      @if ($documentsDone)<a class="{!! $pageDone ? 'secondary-action' : 'primary' !!}" href="{{ route('business.customization') }}?business={!! rawurlencode($publicId) !!}">{{ t($pageDone ? 'Modifier ma page' : 'Créer ma page') }}</a>@endif</div>
    @if ($ready)
    <form method="post" action="{{ $self }}#envoi" class="pro-submit" data-loading-form data-loading-message="{{ t('Envoi du dossier') }}">{!! $hidden('submit_application') !!}
      <label><input type="checkbox" name="confirm_accuracy" value="1" required><span>{{ t('Je confirme que ces informations et ces documents sont exacts et m’appartiennent.') }}</span></label>
      <button class="primary" type="submit">{{ t('Créer mon entreprise et envoyer le dossier') }} {!! pro_arrow() !!}</button></form>
    @else<p class="pro-lock">{!! te('L’envoi s’ouvre quand tout est fait. Prochaine étape : %s.', t($missing[0][0])) !!}</p>@endif
  </section>
  @endif
</main>
<script type="application/json" id="document-words">{!! json_encode(array_map('t', [
    'preparing' => 'Préparation de la lecture…', 'reading' => 'Lecture du document…', 'checking' => 'Recherche des mots officiels…', 'sending' => 'Envoi de la photo…',
    'format' => 'Choisissez un fichier PDF, JPEG ou PNG.', 'photo' => 'Envoyez une photo JPEG ou PNG.', 'size' => 'Le fichier dépasse 5 Mo.',
    'failed' => 'Ce fichier n’a pas pu être lu. Essayez une autre photo ou le PDF d’origine.',
]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
