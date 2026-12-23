@extends('layouts.pro')

@section('content')
<main class="professional-main workspace-main">
    <div class="workspace-heading"><div><h1>{!! te('Bienvenue, %s.', trim((string)$user['first_name'])) !!}</h1><p class="lead">{{ t($total['pending'] > 0 ? 'Des clients attendent votre réponse.' : ($hasBusiness ? 'Voici votre activité du moment.' : 'Créez votre entreprise, ajoutez vos documents, préparez votre page : tout se fait ici.')) }}</p></div><a class="primary create-business" href="{{ route('business.onboarding') }}">{{ t($hasBusiness ? 'Créer une autre entreprise' : 'Créer une entreprise') }} <span>+</span></a></div>
    @if ($notice !== '')<p class="feedback success" role="status">{{ t($notice) }}</p>@endif
    @if ($publicationError !== '')<p class="feedback error" role="alert">{{ t($publicationError) }}</p>@endif
    @if ($lifecycleNotice !== '')<p class="feedback success" role="status">{{ t($lifecycleNotice) }}</p>@endif
    @if ($lifecycleError !== '')<p class="feedback error" role="alert">{{ t($lifecycleError) }}</p>@endif
    @if (!$drafts && !$businesses)
      <section class="workspace-empty"><div class="empty-mark" aria-hidden="true"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""></div><div><p class="eyebrow">{{ t('Pour commencer') }}</p><h2>{{ t('Votre prochain business commence ici.') }}</h2><p>{{ t('Choisissez votre métier, enregistrez un brouillon privé et revenez quand vous voulez.') }}</p><a class="primary" href="{{ route('business.onboarding') }}">{{ t('Créer ma première entreprise') }} {!! pro_arrow() !!}</a></div></section>
    @endif

    @if ($overviews)@php $peak = max(1, max($total['days'])); @endphp
      <section aria-label="{{ t('Votre activité') }}">
        <div class="pro-figures">
          <div class="pro-figure {!! $total['pending'] > 0 ? 'is-urgent' : '' !!}"><strong>{!! $total['pending'] !!}</strong><span>{{ t('à confirmer') }}</span></div>
          <div class="pro-figure"><strong>{!! $total['today'] !!}</strong><span>{{ t('aujourd’hui') }}</span></div>
          <div class="pro-figure"><strong><bdi>{{ pro_money($total['revenue']) }}</bdi></strong><span>{{ t('réservé et confirmé ce mois') }}</span></div>
          <div class="pro-figure"><strong>{!! $rating !== null ? number_format($rating, 1, ',', '') . ' / 5' : '—' !!}</strong><span>{!! $rating !== null ? te('sur %d avis', $reviewCount) : te('pas encore d’avis') !!}</span></div>
        </div>
        <div class="pro-panels">
          <div class="pro-panel"><h2>{{ t('Les 7 prochains jours') }}</h2><ul class="pro-week">@foreach ($total['days'] as $day => $count)<li><div><b>{!! $count ?: '' !!}</b><i style="height:{!! round(105 * $count / $peak) !!}px"></i></div><span>{{ pro_date(new DateTimeImmutable($day)) }}</span></li>@endforeach</ul></div>
          <div class="pro-panel"><h2>{{ t('À venir') }}</h2>@if ($total['next'])<ul class="pro-next">@foreach ($total['next'] as $next)<li><div><strong>{{ t($next['title']) }}</strong><span>{{ $next['client'] }}{{ count($overviews) > 1 ? ' · ' . auth_h($next['business']) : '' }}</span></div><div><strong>{{ pro_date($next['at'], $next['has_time']) }}</strong><span>{{ t($next['pending'] ? 'À confirmer' : 'Confirmé') }}</span></div></li>@endforeach</ul>
            @else<p class="card-note">{{ t('Aucune réservation à venir. Partagez le lien de votre page pour recevoir vos premières demandes.') }}</p>@endif</div>
        </div>
      </section>
    @endif

    @if ($drafts)
      <section class="workspace-section" aria-labelledby="drafts-title"><div class="section-heading"><div><p class="eyebrow">{{ t('En préparation') }}</p><h2 id="drafts-title">{{ t('Mes entreprises en préparation') }}</h2></div><span class="section-count">{{ count($drafts) }}</span></div>
        <div class="workspace-grid">@foreach ($drafts as $business)@php $draftName = $business['display_name'] === 'New business draft' ? t('Entreprise sans nom') : (string)$business['display_name']; @endphp
          @php
$p = $progress[(int)$business['id']]; $id = rawurlencode((string)$business['public_id']);
            [$nextLabel, $nextLink] = !$p['details'] ? ['Compléter les informations', module_url("business-onboarding.php?draft={$id}&step=details")] : (!$p['documents'] ? ['Ajouter les documents légaux', module_url("business-verification.php?business={$id}#documents")]
                : ($p['done'] < $p['total'] ? ['Terminer le dossier', module_url("business-verification.php?business={$id}#envoi")] : ['Envoyer le dossier', module_url("business-verification.php?business={$id}#envoi")]));
@endphp
          <article class="workspace-card draft-card"><div class="card-topline"><span class="status-pill status-pending">{{ t('Création non terminée') }}</span><span class="card-category">{{ t((string)$business['category']) }}</span></div><h3>{{ $draftName }}</h3><p>{{ (string)($business['city'] ?? t('Ville à compléter')) }}</p>
            <div class="pro-progress" aria-hidden="true"><i style="width:{!! round(100 * $p['done'] / $p['total']) !!}%"></i></div><p class="card-note">{!! te('%d étapes sur %d.', $p['done'], $p['total']) !!} {{ t($p['documents'] ? 'Vos documents sont acceptés.' : 'L’entreprise sera créée après vos documents légaux.') }}</p>
            <a class="card-action card-action-studio" href="{{ $nextLink }}">{{ t($nextLabel) }} {!! pro_arrow() !!}</a>
             @if ($p['documents'])<a class="card-action" href="{{ route('business.photos') }}?business={!! $id !!}">{{ t('Mes photos') }} {!! pro_arrow() !!}</a><a class="card-action" href="{{ route('business.customization') }}?business={!! $id !!}">{{ t('Ouvrir le studio de ma page') }} {!! pro_arrow() !!}</a>@endif
            @if ((int)$business['resource_count'] === 0 && (int)$business['reservation_count'] === 0 && (int)$business['document_count'] === 0 && (int)$business['review_count'] === 0 && !$business['published_at'])<details class="workspace-action-menu"><summary>{{ t('Plus d’actions') }}</summary><div class="workspace-action-list">{!! $lifecycleForm($business, 'delete_draft', 'Supprimer ce brouillon', auth_csrf_token()) !!}</div></details>@endif</article>
        @endforeach</div>
      </section>
    @endif

    @if ($businesses)
      <section class="workspace-section" aria-labelledby="businesses-title"><div class="section-heading"><div><p class="eyebrow">{{ t('Mes entreprises') }}</p><h2 id="businesses-title">{{ t('Entreprises') }}</h2></div><span class="section-count">{{ count($businesses) }}</span></div>
        <div class="workspace-grid">@foreach ($businesses as $business)@php $trade = pro_trade((string)$business['type_key']); @endphp
          @php $designChanged = $hasUnpublishedDesign($business); $published = !empty($business['published_at']); $approved = $business['verification_status'] === 'approved'; $online = $approved && $business['operational_status'] === 'active' && $published; $offlinePublished = $approved && $business['operational_status'] === 'inactive' && $published; @endphp
          <article class="workspace-card"><div class="card-topline"><span class="status-pill status-{{ $online ? 'approved' : (string)$business['verification_status'] }}">{{ t($online ? 'En ligne' : ($offlinePublished ? 'Hors ligne' : $statusLabel((string)$business['verification_status']))) }}</span><span class="card-category">{{ t((string)$business['category']) }}</span></div><h3>{{ $business['display_name'] }}</h3><p>{{ (string)($business['city'] ?? t('Ville à compléter')) }}{!! $business['operational_status'] === 'active' ? ' · ' . te('Active') : ' · ' . te($statusLabel((string)$business['operational_status'])) !!}</p>
            @if ($isOwner && isset($readinessByBusiness[(int)$business['id']]) && !($published && $readinessByBusiness[(int)$business['id']]['can_publish']))@php $readiness = $readinessByBusiness[(int)$business['id']]; $readinessLinks = ['photos'=>route('business.photos') . '?business='.rawurlencode((string)$business['public_id']),'business_information'=>route('business.settings') . '?business='.rawurlencode((string)$business['public_id']).'#business-information','configuration'=>route('business.customization') . '?business='.rawurlencode((string)$business['public_id']),'opening_hours'=>route('business.settings') . '?business='.rawurlencode((string)$business['public_id']).'#opening-hours','resources'=>$trade['catalog'].'?business='.rawurlencode((string)$business['public_id']),'approval'=>route('business.verification') . '?business='.rawurlencode((string)$business['public_id'])]; @endphp
              <section class="workspace-readiness" aria-label="{{ t('Ce qu’il reste à faire') }}"><h4>{{ t('Avant la publication') }}</h4><ul>
                @foreach ($readiness['items'] as $key => $item)@php $isComplete = (bool)$item['complete']; $isAdvisory = !(bool)$item['required'] && !$isComplete; @endphp
                  <li class="{!! $isComplete ? 'readiness-complete' : ($isAdvisory ? 'readiness-advisory' : 'readiness-needed') !!}"><span class="readiness-check" aria-hidden="true">{!! $isComplete ? '✓' : ($isAdvisory ? '·' : '!') !!}</span><div><strong>{{ t((string)$item['label']) }} · {{ t($isComplete ? 'Fait' : ($isAdvisory ? 'Conseillé' : 'À faire')) }}</strong><p>{{ $item['detail'] }}</p>@if (!$isComplete && isset($readinessLinks[$key]))<a href="{{ $readinessLinks[$key] }}">{{ t('Compléter') }} <span aria-hidden="true">→</span></a>@endif</div></li>
                @endforeach
              </ul>@if (!$readiness['can_publish'] && !$published)<p class="readiness-blocked-note">{{ t('La publication sera possible quand tous les points ci-dessus seront faits.') }}</p>@endif</section>
            @endif
            @if ($isOwner && isset($overviews[(int)$business['id']]))@php $o = $overviews[(int)$business['id']]; $id = rawurlencode((string)$business['public_id']); @endphp
              <div class="pro-card-figures"><div><strong>{!! $o['pending'] !!}</strong><span>{{ t('à confirmer') }}</span></div><div><strong>{!! $o['week'] !!}</strong><span>{{ t('cette semaine') }}</span></div><div><strong>{!! $o['offers'] !!}</strong><span>{{ t('prestations') }}</span></div></div>
              <div class="pro-tools"><a class="card-action" href="{{ $trade['catalog'] }}?business={!! $id !!}">{{ t($trade['catalog_label']) }}</a><a class="card-action" href="{{ route('business.photos') }}?business={!! $id !!}">{{ t('Mes photos') }}</a><a class="card-action" href="{{ route('business.settings') }}?business={!! $id !!}">{{ t('Infos et horaires') }}</a>
                <a class="card-action" href="{{ route('crm.customers') }}?business={!! $id !!}">{{ t('Mes clients') }}</a><a class="card-action" href="{{ route('reviews.manage') }}?business={!! $id !!}">{{ t('Avis reçus') }}</a>
                <a class="card-action" href="{{ route('promo.manage') }}?business={!! $id !!}">{{ t('Codes promo') }}</a><a class="card-action" href="{{ route('business.analytics') }}?business={!! $id !!}">{{ t('Statistiques') }}</a></div>
            @endif
            @if ($isOwner && $online)
              <a class="card-action card-action-studio" href="{{ route('business.customization') }}?business={!! rawurlencode((string)$business['public_id']) !!}">{{ t('Personnaliser ma page') }} <span>✦</span></a>
              <a class="card-action" href="{{ route('site') }}?business={!! rawurlencode((string)$business['public_id']) !!}" target="_blank" rel="noopener noreferrer">{{ t('Voir ma page') }} <span>↗</span></a>
              <button class="card-action workspace-copy-link" type="button" data-copy-link="{{ route('site') }}?business={{ $business['public_id'] }}">{{ t('Copier le lien de ma page') }} <span aria-hidden="true">⧉</span></button>
              <a class="card-action" href="{{ $trade['manage'] }}?business={!! rawurlencode((string)$business['public_id']) !!}">{{ t($trade['manage_label']) }} {!! pro_arrow() !!}</a>
              <span class="card-note">{{ t('Publiée le') }} {{ (new DateTimeImmutable((string)$business['published_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Casablanca'))->format('d/m/Y') }}</span>
              <span class="card-note">{{ t($designChanged ? 'Des modifications de design sont enregistrées mais pas encore publiées.' : 'Toutes vos modifications sont en ligne.') }}</span>
              <details class="workspace-action-menu"><summary>{{ t('Autres actions') }}</summary><div class="workspace-action-list">{!! $lifecycleForm($business,'unpublish','Mettre la page hors ligne',auth_csrf_token()) !!}{!! $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) !!}</div></details>
            @elseif ($isOwner && $offlinePublished)
              <a class="card-action card-action-studio" href="{{ route('business.customization') }}?business={!! rawurlencode((string)$business['public_id']) !!}">{{ t('Personnaliser la page hors ligne') }} <span>✦</span></a>
              <a class="card-action" href="{{ $trade['manage'] }}?business={!! rawurlencode((string)$business['public_id']) !!}">{{ t($trade['manage_label']) }} {!! pro_arrow() !!}</a>
              <span class="card-note">{{ t('La dernière version publiée reste disponible pour une remise en ligne. Les modifications privées ne sont pas publiées.') }}</span>
              <details class="workspace-action-menu"><summary>{{ t('Autres actions') }}</summary><div class="workspace-action-list">{!! $lifecycleForm($business,'republish','Remettre la page en ligne',auth_csrf_token()) !!}{!! $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) !!}</div></details>
            @elseif ($isOwner && $approved && $business['operational_status'] === 'archived')
              <a class="card-action" href="{{ $trade['manage'] }}?business={!! rawurlencode((string)$business['public_id']) !!}">{{ t('Voir l’historique') }} {!! pro_arrow() !!}</a>
              <span class="card-note">{{ t('La restauration remet l’entreprise hors ligne. Les espaces et les réservations sont conservés.') }}</span>
              <details class="workspace-action-menu"><summary>{{ t('Autres actions') }}</summary><div class="workspace-action-list">{!! $lifecycleForm($business,'restore','Restaurer (hors ligne)',auth_csrf_token()) !!}</div></details>
            @elseif ($isOwner && $business['verification_status'] === 'suspended')
              <a class="card-action" href="{{ $trade['manage'] }}?business={!! rawurlencode((string)$business['public_id']) !!}">{{ t('Historique des réservations') }} {!! pro_arrow() !!}</a>
              <span class="card-note">{{ t('Cette entreprise est suspendue par l’administration SYNKRA. Les actions sont indisponibles.') }}</span>
            @elseif ($isOwner && $approved && !$published && in_array($business['operational_status'], ['active','inactive'], true))
              <form method="post" action="{{ route('business.publish') }}" class="workspace-publish-form">@csrf<input type="hidden" name="business_public_id" value="{{ $business['public_id'] }}"><button class="card-action" type="submit">{{ t('Publier ma page') }} <span>↗</span></button></form>
              <a class="card-action" href="{{ $trade['manage'] }}?business={!! rawurlencode((string)$business['public_id']) !!}">{{ t($trade['manage_label']) }} {!! pro_arrow() !!}</a>
              <span class="card-note">{{ t('Pour publier, renseignez les horaires des sept jours, avec au moins un jour ouvert. Les réservations s’ouvrent dès qu’un espace est actif.') }}</span>
              <details class="workspace-action-menu"><summary>{{ t('Autres actions') }}</summary><div class="workspace-action-list">{!! $lifecycleForm($business,'archive','Archiver l’entreprise',auth_csrf_token()) !!}</div></details>
            @elseif (in_array($business['verification_status'], ['pending','rejected'], true))@if ($business['verification_status']==='rejected' && trim((string)($business['review_notes']??''))!=='')<p class="card-note rejection-explanation">{!! nl2br(auth_h((string)$business['review_notes'])) !!}</p>@endif<a class="card-action" href="{{ route('business.verification') }}?business={!! rawurlencode((string)$business['public_id']) !!}">{{ t($business['verification_status'] === 'pending' ? 'Voir l’état de la vérification' : 'Corriger et renvoyer') }} {!! pro_arrow() !!}</a>@else<span class="card-note">{{ t('Les outils de gestion s’ouvrent après l’approbation de votre entreprise.') }}</span>@endif
          </article>
        @endforeach</div>
      </section>
    @endif
    <div class="workspace-bottom"><a href="{{ route('entreprises') }}">{{ t('SYNKRA Entreprises') }}</a><a href="{{ route('professional-enrollment') }}">{{ t('Mon inscription professionnelle') }}</a></div>
  </main>
  @php $js = static fn(string $fr): string => json_encode(t($fr), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); @endphp
  <script>
    const lifecycleCopy = {
      unpublish: {!! $js('Mettre cette page hors ligne ? Son adresse, son design, vos espaces, vos clients et vos réservations sont conservés. Les nouvelles réservations s’arrêtent.') !!},
      republish: {!! $js('Remettre en ligne la dernière version publiée ? Vos modifications privées restent non publiées.') !!},
      archive: {!! $js('Archiver cette entreprise ? Les données et réservations sont conservées, les nouvelles réservations s’arrêtent. Ce n’est pas une suppression définitive.') !!},
      restore: {!! $js('Restaurer cette entreprise hors ligne ? Sa page reste non publiée et vos espaces gardent leur état.') !!}
    };
    document.querySelectorAll('.workspace-lifecycle-form').forEach((form) => form.addEventListener('submit', (event) => {
      const action = form.dataset.lifecycleAction;
      if (action === 'delete_draft') {
        const expected = form.dataset.businessName || '';
        const typed = window.prompt({!! $js('Supprimer définitivement ce brouillon ? Tapez exactement le nom de l’entreprise pour confirmer :') !!} + '\n\n' + expected);
        if (typed !== expected) { event.preventDefault(); return; }
        form.querySelector('[name="confirm_business_name"]').value = typed;
        return;
      }
      if (!window.confirm(lifecycleCopy[action] || {!! $js('Confirmer cette action ?') !!})) event.preventDefault();
    }));
    document.querySelectorAll('[data-copy-link]').forEach((button) => button.addEventListener('click', async () => {
      const url = new URL(button.dataset.copyLink, window.location.href).href;
      try { await navigator.clipboard.writeText(url); button.lastChild.textContent = {!! $js('Copié') !!}; }
      catch (_) { const field=document.createElement('textarea'); field.value=url; field.style.position='fixed'; field.style.opacity='0'; document.body.append(field); field.select(); const copied=document.execCommand('copy'); field.remove(); button.lastChild.textContent=copied ? {!! $js('Copié') !!} : {!! $js('Copiez l’adresse depuis le navigateur') !!}; }
    }));
  </script>
  @include('partials.assistant-widget')
@endsection
