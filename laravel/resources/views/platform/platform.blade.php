@extends('layouts.platform')

@section('content')
<main id="main">
  <section class="hero" aria-labelledby="headline">
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <p class="eyebrow">{{ t('Réservez au Maroc') }}</p>
        <h1 id="headline">{{ t('Une envie ce soir ?') }} <em>{{ t('Elle se réserve ici.') }}</em></h1>
        <p class="lead">{{ t('Une salle pour demain, un tajine ce soir, un caftan pour le mariage, une nuit sous les étoiles du désert. Choisissez, réservez, c’est confirmé.') }}</p>
        <div class="actions">
          <a class="btn btn-primary" href="#services">{{ t('Découvrir les services') }}{!! platform_arrow() !!}</a>
          <a class="btn btn-ghost" href="{{ $ctx['user'] ? route('reservations') . '?theme=platform' : route('login') . '?theme=platform&next=platform' }}">{{ t($ctx['user'] ? 'Mes réservations' : 'Se connecter') }}</a>
        </div>
        <ul class="hero-points">
          <li>{!! platform_icon('shield') !!}{{ t('Professionnels vérifiés') }}</li>
          <li>{!! platform_icon('tag') !!}{{ t('Prix clairs') }}</li>
          <li>{!! platform_icon('bell') !!}{{ t('Confirmation par e-mail') }}</li>
        </ul>
      </div>
      <nav class="arches" aria-label="{{ t('Quelques services') }}">
        <a class="arch" href="{{ route('appointments.browse') }}?type=hammam_spa"><img src="{{ asset('assets/spa/photos/hammam.webp') }}" alt=""><span>{{ t('Hammam et spa') }}</span></a>
        <a class="arch" href="{{ route('food.order') }}"><img src="{{ asset('assets/food/photos/couscous-7.webp') }}" alt=""><span>{{ t('Cuisine') }}</span></a>
        <a class="arch" href="{{ route('experiences.browse') }}?type=desert_tours"><img src="{{ asset('assets/platform/hero/caravane-dunes.webp') }}" alt=""><span>{{ t('Excursions') }}</span></a>
        <a class="arch" href="{{ route('items.browse') }}?type=outfit_rental"><img src="{{ asset('assets/platform/hero/caftan-salon.webp') }}" alt=""><span>{{ t('Caftans') }}</span></a>
        <a class="arch" href="{{ route('chef.book') }}"><img src="{{ asset('assets/chef/photos/service.webp') }}" alt=""><span>{{ t('Chef à domicile') }}</span></a>
        <p class="mosaic-badge">{!! platform_icon('check') !!}{{ t('Réservation confirmée') }}</p>
      </nav>
    </div>
  </section>

  <section id="services" class="section" aria-labelledby="services-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">{{ t('Tous les services') }}</p><h2 id="services-title">{{ t('Qu’est-ce qui vous ferait plaisir ?') }}</h2><p>{{ t('Quatre familles et seize services, tenus par des professionnels marocains.') }}</p></div>
      @foreach ($families as [$family, $hint, $items])
        <h3 class="group-title">{{ t($family) }} <span>{{ t($hint) }}</span></h3>
        <div class="cards cards-{{ count($items) }}">
          @foreach ($items as [$name, $line, $photo, $fit, $href])
            <a class="card" href="{{ $href }}">
              <span class="card-photo{!! $fit === 'contain' ? ' is-contain' : '' !!}"><img src="{{ $photo }}" alt="" loading="lazy" width="600" height="412"><span class="card-tag">{{ t($family) }}</span></span>
              <span class="card-body"><h3>{{ t($name) }}</h3><p>{{ t($line) }}</p><span class="card-go">{{ t('Voir') }}{!! platform_arrow() !!}</span></span>
            </a>
          @endforeach
        </div>
      @endforeach
    </div>
  </section>

  <section id="confiance" class="section studio" aria-labelledby="confiance-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">{{ t('Pourquoi SYNKRA') }}</p><h2 id="confiance-title">{{ t('Réserver en confiance.') }}</h2></div>
      <ul class="features is-four">
        @foreach ($promises as [$icon, $title, $text])
          <li class="feature"><span class="feature-icon">{!! platform_icon($icon) !!}</span><h3>{{ t($title) }}</h3><p>{{ t($text) }}</p></li>
        @endforeach
      </ul>
    </div>
  </section>

  <section class="finale" aria-labelledby="finale-title">
    <div class="wrap">
      <div class="finale-card">
        <div class="finale-copy">
          <p class="eyebrow">{{ t('Pour les professionnels') }}</p>
          <h2 id="finale-title">{{ t('Vous avez un savoir-faire ?') }} <em>{{ t('Donnez-lui sa page.') }}</em></h2>
          <p>{{ t('Hammam, cuisine, location, salles : créez la page de votre business et recevez vos réservations en ligne.') }}</p>
          <div class="actions"><a class="btn btn-light" href="{{ route('entreprises') }}">{{ t('Découvrir l’espace entreprise') }}{!! platform_arrow() !!}</a></div>
        </div>
        <div class="finale-photo"><img src="{{ asset('assets/platform/photos/marchand-epices.webp') }}" alt="{{ t('Un marchand d’épices dans sa boutique') }}" loading="lazy"></div>
      </div>
    </div>
  </section>
</main>
@endsection
