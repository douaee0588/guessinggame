<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="{!! $platformTheme ? '#163a5e' : '#f5f8fb' !!}">
  <title>Connexion en deux étapes | SYNKRA</title><link rel="stylesheet" href="{{ asset('css/style.css?v=sombre1') }}">
  @if ($platformTheme)<link rel="stylesheet" href="{{ asset('css/platform-auth.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte-auth.css?v=sombre1') }}"><script src="{{ asset('assets/platform/vendor/gsap.min.js?v=52116') }}"></script>@else
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">@endif
  <link rel="stylesheet" href="{{ asset('css/loading.css?v=sombre1') }}">
  <style>.link-button{background:none;border:0;padding:0;font:inherit;color:inherit;text-decoration:underline;cursor:pointer}</style>
</head>
<body class="auth-page{!! $platformTheme ? ' platform-auth-page' : '' !!}">
  @if ($platformTheme)
  <header class="platform-auth-header"><a class="platform-auth-brand" href="{{ route('platform') }}" aria-label="SYNKRA platform home"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a><a class="platform-auth-back" href="{{ platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]) }}">← Retour à la connexion</a>{!! synkra_lang_switch() !!}</header>
  @else
  <header class="navbar auth-navbar"><a href="{{ route('site.legacy') }}" class="logo">SYNKRA<span>.</span></a><a class="back-link" href="{{ route('login') }}">Retour à la connexion</a>{!! synkra_lang_switch() !!}</header>
  @endif
  <main class="auth-layout{!! $platformTheme ? ' platform-auth-layout' : '' !!}">
    @if ($platformTheme)
    <section class="auth-visual auth-brand-visual">@include('partials.auth-brand')</section>
    @else
    <section class="auth-visual auth-brand-visual">@include('partials.auth-brand')</section>
    @endif
    <section class="auth-panel"><div class="auth-card">
      <p class="eyebrow">CONNEXION EN DEUX ÉTAPES</p><h2>Écrivez votre code.</h2><p class="auth-description">Un code à 6 chiffres vient d’être envoyé à votre adresse e-mail. Il est valable {{ TWO_FACTOR_MINUTES }} minutes.</p>
      @if ($notice !== '')<p class="auth-feedback success" role="status">{{ $notice }}</p>@endif
      @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      <form class="recovery-form" method="post" action="{{ route('two-factor') }}">@csrf<label for="code">Code reçu, ou code de secours</label><input id="code" name="code" type="text" autocomplete="one-time-code" maxlength="12" required autofocus><button class="button button-dark auth-submit" type="submit"><span>Continuer</span><span>→</span></button></form>
      <form method="post" action="{{ route('two-factor') }}">@csrf<input type="hidden" name="action" value="resend"><p class="recovery-back"><button class="link-button" type="submit">Renvoyer un code</button></p></form>
      <p class="recovery-back"><a href="{{ platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]) }}">Retour à la connexion</a></p>
    </div></section>
  </main>
  @if ($platformTheme)<footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="{{ route('platform') }}"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a></footer><script type="module" src="{{ asset('js/platform-auth-showcase.js?v=52118') }}"></script><script src="{{ asset('js/script.js?v=langues1') }}"></script><script src="{{ asset('js/platform-auth.js?v=langues1') }}"></script>
  @else<footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="{{ route('site.legacy') }}">Find a space <span>↗</span></a></footer>@endif
  <script src="{{ asset('js/auth-brand.js?v=1') }}" defer></script>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
