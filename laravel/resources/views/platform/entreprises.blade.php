@extends('layouts.platform')

@section('content')
<main id="main">
  <section class="hero" aria-labelledby="headline">
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <p class="eyebrow">{{ t('SYNKRA pour les entreprises') }}</p>
        <h1 id="headline">{{ t('Votre business mérite mieux qu’un') }} <span class="strike">{{ t('numéro WhatsApp') }}</span>.</h1>
        <p class="lead">{{ t('Réservations, commandes, rendez-vous et clients réunis sur une seule page, à vos couleurs. Vous ouvrez vos portes, SYNKRA s’occupe du reste.') }}</p>
        @if ($mine)@php // Le business existe déjà : on montre le sien, avec le bouton pour le gérer. @endphp
        <ul class="my-businesses">
          @foreach (array_slice($mine, 0, 3) as $b)@php
$draftB = $b['verification_status'] === 'draft';
            $state = $draftB ? 'Création non terminée' : (['pending' => 'En vérification', 'rejected' => 'À corriger', 'suspended' => 'Suspendue'][$b['verification_status']] ?? (empty($b['published_at']) ? 'Page à publier' : ($b['operational_status'] === 'active' ? 'En ligne' : 'Hors ligne')));
@endphp
          <li><div><strong>{{ $b['display_name'] === 'New business draft' ? t('Entreprise sans nom') : (string)$b['display_name'] }}</strong><span>{{ t((string)$b['category']) }}{!! $b['city'] ? ' · ' . auth_h((string)$b['city']) : '' !!}</span></div><b class="{!! $state === 'En ligne' ? 'is-online' : '' !!}">{{ t($state) }}</b></li>
          @endforeach
        </ul>
        <div class="actions">
          <a class="btn btn-primary" href="{{ route('professional-workspace') }}">{{ t(count($mine) > 1 ? 'Gérer mes entreprises' : 'Gérer mon business') }}{!! platform_arrow() !!}</a>
          <a class="btn btn-ghost" href="{{ route('business.onboarding') }}">{{ t('Créer une autre entreprise') }}</a>
        </div>
        @else
        <div class="actions">
          <a class="btn btn-primary" href="{{ $build }}">{{ t('Créer mon business') }}{!! platform_arrow() !!}</a>
          <a class="btn btn-ghost" href="#studio">{{ t('Essayer le studio') }}</a>
        </div>
        @endif
        <ul class="hero-points">
          <li>{!! platform_icon('link') !!}{{ t('Votre page en ligne') }}</li>
          <li>{!! platform_icon('calendar') !!}{{ t('Réservations organisées') }}</li>
          <li>{!! platform_icon('palette') !!}{{ t('À votre image') }}</li>
        </ul>
      </div>
      <nav class="arches" aria-label="{{ t('Des métiers sur SYNKRA') }}">
        <a class="arch" href="#metiers"><img src="{{ asset('assets/chef/photos/service.webp') }}" alt=""><span>{{ t('Chef à domicile') }}</span></a>
        <a class="arch" href="#metiers"><img src="{{ asset('assets/platform/photos/marchand-epices.webp') }}" alt=""><span>{{ t('Cuisine') }}</span></a>
        <a class="arch" href="#metiers"><img src="{{ asset('assets/spa/photos/mk-patio-fontaine.webp') }}" alt=""><span>{{ t('Hammam et spa') }}</span></a>
        <a class="arch" href="#metiers"><img src="{{ asset('assets/outfits/photos/temara-caftan-vert-sauge.webp') }}" alt=""><span>{{ t('Caftans') }}</span></a>
        <a class="arch" href="#metiers"><img src="{{ asset('assets/platform/hero/salle-reunion.webp') }}" alt=""><span>{{ t('Salles') }}</span></a>
        <p class="mosaic-badge">{!! platform_icon('bell') !!}{{ t('Nouvelle réservation') }}</p>
      </nav>
    </div>
  </section>

  <section id="metiers" class="section" aria-labelledby="metiers-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">{{ t('Les métiers') }}</p><h2 id="metiers-title">{{ t('Votre métier a déjà sa page.') }}</h2><p>{{ t('Choisissez le vôtre : la page, les prix et la réservation sont pensés pour lui.') }}</p></div>
      <div class="cards">
        @foreach ($trades as $key => [$name, $line, $photo, $fit])
          <a class="card" href="{{ $build }}" data-trade-link="{{ $key }}">
            <span class="card-photo{!! $fit === 'contain' ? ' is-contain' : '' !!}"><img src="{{ $photo }}" alt="" loading="lazy" width="600" height="412"></span>
            <span class="card-body"><h3>{{ t($name) }}</h3><p>{{ t($line) }}</p><span class="card-go">{{ t('Créer ma page') }}{!! platform_arrow() !!}</span></span>
          </a>
        @endforeach
      </div>
    </div>
  </section>

  <section id="studio" class="section studio" aria-labelledby="studio-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">{{ t('SYNKRA Studio') }}</p><h2 id="studio-title">{{ t('Dessinez votre page, en direct.') }}</h2><p>{{ t('Métier, photo, couleurs, police, formes, mode sombre, logo, mise en page : voyez le résultat avant même de vous inscrire. Rien n’est enregistré.') }}</p></div>
      <div class="workbench">
        <form id="controls" class="controls" autocomplete="off">
          <label for="trade">{{ t('Votre métier') }}</label>
          <select id="trade" name="trade">@foreach ($trades as $key => $t)<option value="{{ $key }}">{{ t($t[0]) }}</option>@endforeach</select>
          <label for="business-name">{{ t('Nom de votre business') }}</label><input id="business-name" name="business-name" maxlength="42" value="{{ $trades['salles'][4] }}">
          <label for="tagline">{{ t('Votre phrase') }}</label><input id="tagline" name="tagline" maxlength="85" value="{{ t($trades['salles'][5]) }}">
          <fieldset><legend>{{ t('Couleur') }}</legend><div class="swatches">
            @foreach (['Terre cuite' => '#c4673f', 'Chefchaouen' => '#2f6ea5', 'Menthe' => '#2f8f7a', 'Safran' => '#c98a12', 'Rose de Kelaa' => '#b5476b', 'Nuit d’Atlas' => '#1f2a44'] as $color => $hex)
              <label style="--swatch:{!! $hex !!}"><input type="radio" name="accent" aria-label="{{ t($color) }}" value="{!! $hex !!}" {!! $color === 'Terre cuite' ? 'checked' : '' !!}><span></span></label>
            @endforeach
            <label class="swatch-custom" title="{{ t('Votre couleur') }}"><input type="color" name="custom" value="#7a4fd0" aria-label="{{ t('Choisir votre propre couleur') }}"></label>
          </div></fieldset>
          <fieldset><legend>{{ t('Police') }}</legend><div class="chips">
            @foreach (['modern' => 'Moderne', 'elegant' => 'Élégante', 'classic' => 'Traditionnelle'] as $v => $l)<label><input type="radio" name="font" value="{!! $v !!}" {!! $v === 'modern' ? 'checked' : '' !!}><span>{{ t($l) }}</span></label>@endforeach
          </div></fieldset>
          <fieldset><legend>{{ t('Mise en page') }}</legend><div class="chips">
            @foreach (['editorial' => 'Éditorial', 'gallery' => 'Galerie', 'split' => 'Plein écran', 'bold' => 'Audacieux'] as $v => $l)<label><input type="radio" name="style" value="{!! $v !!}" {!! $v === 'editorial' ? 'checked' : '' !!}><span>{{ t($l) }}</span></label>@endforeach
          </div></fieldset>
          <div class="row2">
            <fieldset><legend>{{ t('Formes') }}</legend><div class="chips">
              <label><input type="radio" name="shape" value="round" checked><span>{{ t('Arrondies') }}</span></label><label><input type="radio" name="shape" value="square"><span>{{ t('Carrées') }}</span></label>
            </div></fieldset>
            <fieldset><legend>{{ t('Mode') }}</legend><div class="chips">
              <label><input type="radio" name="mode" value="light" checked><span>{{ t('Clair') }}</span></label><label><input type="radio" name="mode" value="dark"><span>{{ t('Sombre') }}</span></label>
            </div></fieldset>
          </div>
          <fieldset><legend>{{ t('Logo') }}</legend><div class="chips">
            <label><input type="radio" name="logo" value="round" checked><span>{{ t('Initiale ronde') }}</span></label><label><input type="radio" name="logo" value="square"><span>{{ t('Initiale carrée') }}</span></label><label><input type="radio" name="logo" value="name"><span>{{ t('Nom seul') }}</span></label>
          </div></fieldset>
          <button class="btn btn-ghost btn-small" type="reset">{{ t('Revenir au départ') }}</button>
        </form>
        <div class="canvas-stage">
          <div class="device-picker" role="group" aria-label="{{ t('Taille de l’aperçu') }}">
            <button type="button" data-device="desktop" aria-pressed="true">{{ t('Ordinateur') }}</button><button type="button" data-device="mobile" aria-pressed="false">{{ t('Mobile') }}</button>
          </div>
          <div class="mini" data-style="editorial" data-device="desktop" data-font="modern" data-shape="round" data-mode="light" data-logo="round" style="--accent:#c4673f">
            <div class="mini-head"><b class="mini-logo"><span class="mini-logo-mark" id="mini-initial">A</span><span id="mini-name">{{ $trades['salles'][4] }}</span></b><span aria-hidden="true"><i></i><i></i><i></i></span></div>
            <div class="mini-layout">
              <div class="mini-copy"><h3 id="mini-tag">{{ t($trades['salles'][5]) }}</h3><span class="mini-cta">{{ t('Réserver') }}</span></div>
              <div class="mini-photo"><img id="mini-photo" src="{{ $trades['salles'][2] }}" alt=""></div>
            </div>
            <div class="mini-cards" id="mini-cards">@foreach ($trades['salles'][6] as [$n, $p])<span><small>{{ t($n) }}</small><b>{{ t($p) }}</b></span>@endforeach</div>
          </div>
          <a class="btn btn-primary" href="{{ $build }}">{{ t('Créer ma page avec ce style') }}{!! platform_arrow() !!}</a>
        </div>
      </div>
      <script type="application/json" id="studio-data">{!! json_encode($studioData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    </div>
  </section>

  <section id="outils" class="section" aria-labelledby="outils-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">{{ t('Les outils inclus') }}</p><h2 id="outils-title">{{ t('Recevoir. Fidéliser. Piloter.') }}</h2><p>{{ t('Tout ce qu’il faut pour tenir votre business, rangé au même endroit.') }}</p></div>
      <ul class="features">
        @foreach ($tools as [$kicker, $icon, $title, $text])
          <li class="feature"><span class="feature-icon">{!! platform_icon($icon) !!}</span><span class="feature-kicker">{{ t($kicker) }}</span><h3>{{ t($title) }}</h3><p>{{ t($text) }}</p></li>
        @endforeach
      </ul>
    </div>
  </section>

  <section id="modeles" class="section" aria-labelledby="modeles-title">
    <div class="wrap">
      <div class="section-title"><p class="eyebrow">{{ t('Les modèles de page') }}</p><h2 id="modeles-title">{{ t('Trois façons de vendre, une seule plateforme.') }}</h2><p>{{ t('Votre page part d’un modèle conçu pour votre façon de travailler. Vous l’habillez ensuite à vos couleurs.') }}</p></div>
      <div class="journey">
        <div class="journey-tabs" role="tablist" aria-label="{{ t('Modèles de page') }}">
          @foreach ($models as $i => [$key, $icon, $title])<button type="button" role="tab" id="tab-{!! $key !!}" aria-controls="panel-{!! $key !!}" aria-selected="{!! $i === 0 ? 'true' : 'false' !!}" tabindex="{!! $i === 0 ? '0' : '-1' !!}">{!! platform_icon($icon) !!}{{ t($title) }}</button>@endforeach
        </div>
        @foreach ($models as $i => [$key, $icon, $title, $for, $shot, $points])
          <div class="journey-panel" role="tabpanel" id="panel-{!! $key !!}" aria-labelledby="tab-{!! $key !!}"{!! $i === 0 ? '' : ' hidden' !!}>
            <div>
              <p class="eyebrow">{{ t('Modèle') }} {{ t($title) }}</p>
              <h3>{{ t($for) }}</h3>
              <ul class="journey-list">@foreach ($points as $point)<li>{!! platform_icon('check') !!}<span>{{ t($point) }}</span></li>@endforeach</ul>
              <a class="btn btn-primary btn-small" href="{{ $build }}">{{ t('Commencer avec ce modèle') }}{!! platform_arrow() !!}</a>
            </div>
            <div class="browser"><div class="browser-bar" aria-hidden="true"><i></i><i></i><i></i><span>synkra.ma/votre-business</span></div><img src="{{ $shot }}" alt="{{ t('Exemple de page : modèle') }} {{ t($title) }}" width="1672" height="941"></div>
          </div>
        @endforeach
      </div>
    </div>
  </section>

  <section class="finale" aria-labelledby="finale-title">
    <div class="wrap">
      <div class="finale-card">
        <div class="finale-copy">
          <p class="eyebrow">{{ t('Prêt ?') }}</p>
          <h2 id="finale-title">{{ t('Vos clients vous cherchent déjà.') }} <em>{{ t('Ouvrez-leur votre porte.') }}</em></h2>
          <p>{{ t('Créez votre compte, choisissez votre métier, habillez votre page. Les premières demandes arrivent dans votre espace pro.') }}</p>
          <div class="actions"><a class="btn btn-light" href="{{ $build }}">{{ t($mine ? 'Gérer mon business' : 'Créer mon business') }}{!! platform_arrow() !!}</a></div>
        </div>
        <div class="finale-photo"><img src="{{ asset('assets/platform/photos/commercante-poterie.webp') }}" alt="{{ t('Une commerçante dans sa boutique de poterie') }}" loading="lazy"></div>
      </div>
    </div>
  </section>
</main>
@endsection
