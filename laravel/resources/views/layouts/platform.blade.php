@php extract($layoutData); @endphp
<!doctype html>
<html lang="{!! synkra_lang() !!}" dir="{!! synkra_dir() !!}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title>{{ t($title) }}</title>
<meta name="description" content="{{ t($description) }}">
<link rel="icon" href="{{ asset('assets/platform/brand/logo-3d-128.png') }}">
<link rel="stylesheet" href="{{ asset('css/synkra-platform.css') }}?v={{ $css ?? 'sombre1' }}">
<link rel="stylesheet" href="{{ asset('css/refonte.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte-public.css?v=sombre1') }}">
<link rel="stylesheet" href="{{ asset('css/assistant.css?v=sombre1') }}">
<script defer src="{{ asset('js/synkra-platform.js') }}?v={{ $css ?? 'sombre1' }}"></script>
<script defer src="{{ asset('js/assistant.js?v=langues1') }}"></script>
</head>
<body>
<a class="skip" href="#main">{{ t('Aller au contenu') }}</a>
<header class="site-head">
  <a class="brand" href="{{ route('platform') }}" aria-label="SYNKRA">{!! platform_brand() !!}</a>
  <nav class="site-nav" aria-label="Navigation principale">
    @foreach ($nav as [$label, $href])<a href="{{ $href }}">{{ t($label) }}</a>@endforeach
  </nav>
  <div class="head-actions">
    {!! synkra_lang_switch() !!}
    <a class="link link-switch" href="{{ $switch[1] }}">{{ t($switch[0]) }}</a>
    @if ($ctx['user'])
      <details class="account-menu">
        <summary><span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr((string)$ctx['user']['first_name'], 0, 1)) }}</span>{{ $ctx['user']['first_name'] }}</summary>
        <div class="account-menu__links">
          @foreach ($ctx['links'] as [$label, $href])<a href="{{ $href }}">{{ t($label) }}</a>@endforeach
          <form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="platform"><button type="submit">{{ t('Se déconnecter') }}</button></form>
        </div>
      </details>
    @else
      <a class="link" href="{{ route('login') }}?theme=platform&amp;next=platform">{{ t('Se connecter') }}</a>
    @endif
    <a class="btn btn-primary btn-small" href="{{ $ctaHref }}">{{ t($cta) }}</a>
  </div>
</header>
@yield('content')
<footer class="site-foot">
  <div class="wrap foot-grid">
    <div><a class="brand" href="{{ route('platform') }}" aria-label="SYNKRA, accueil">{!! platform_brand() !!}</a><p>{{ t('Réservez, commandez, louez. Ou créez votre business en ligne.') }}</p><p><a href="mailto:synkra7@gmail.com">synkra7@gmail.com</a></p></div>
    <nav aria-label="{{ t('Pied de page') }}">@foreach ([[route('platform'),'Pour les clients'],[route('entreprises'),'Pour les entreprises'],[route('services.index'),'Tous les services'],[route('legal.terms'),'Conditions'],[route('legal.privacy'),'Confidentialité'],[route('legal.notice'),'Mentions légales']] as [$h, $l])<a href="{!! $h !!}">{{ t($l) }}</a>@endforeach</nav>
    <div>@if ($ctx['user'])<a class="btn btn-ghost btn-small" href="{{ route('account') }}?theme=platform">{{ t('Mon compte') }}</a>@else<a class="btn btn-ghost btn-small" href="{{ route('login') }}?theme=platform&amp;next=platform">{{ t('Se connecter') }}</a>@endif</div>
  </div>
</footer>
@php $assistantContext = 'platform'; $assistantBusinessPublicId = ''; $assistantBusinessName = ''; $assistantAccent = '#c4673f'; $assistantCsrf = auth_csrf_token(); @endphp@include('partials.assistant-widget')
</body>
</html>
