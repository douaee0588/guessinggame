@extends('layouts.module')

@section('content')
<div class="professional-main">
    @if ($errors)<div class="feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($isOwner)
      <section class="enrollment-card"><p class="status-pill">{{ t('Propriétaire d’entreprise') }}</p><h2>{{ t('Votre accès professionnel est actif.') }}</h2><p>{{ t('Gérez vos entreprises et vos réservations dans votre espace pro.') }}</p><a class="primary" href="{{ route('professional-workspace') }}">{{ t('Ouvrir l’espace pro') }} {!! pro_arrow() !!}</a></section>
    @elseif ($enrollmentStatus === 'enrolled')
      <section class="enrollment-card"><p class="status-pill">{{ t('Inscription enregistrée') }}</p><h2>{{ t('Votre espace pro est prêt.') }}</h2><p>{{ t('Créez maintenant votre entreprise. Les documents légaux sont obligatoires.') }}</p><a class="primary" href="{{ route('professional-workspace') }}">{{ t('Ouvrir l’espace pro') }} {!! pro_arrow() !!}</a></section>
    @elseif ($enrollmentStatus === 'suspended')
      <section class="enrollment-card"><p class="status-pill warning">{{ t('Inscription suspendue') }}</p><h2>{{ t('Votre accès est suspendu pour le moment.') }}</h2><p>{{ t('Écrivez à SYNKRA si vous pensez que c’est une erreur.') }}</p></section>
    @else
      <section class="enrollment-card"><p class="status-pill">{{ t('Inscription gratuite') }}</p><h2>{{ t('Inscrivez-vous comme professionnel.') }}</h2><p>{{ t('L’inscription ouvre votre espace pro. Vous créez votre entreprise juste après, avec vos documents légaux.') }}</p><form method="post" action="{{ route('professional-enrollment') }}">@csrf<button class="primary" type="submit">{{ t('M’inscrire comme professionnel') }} {!! pro_arrow() !!}</button></form></section>
    @endif
  </div>
@endsection
