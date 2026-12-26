<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#2437c6">
  <title>Nouveau mot de passe | SYNKRA</title><link rel="stylesheet" href="{{ asset('css/style.css?v=sombre1') }}">
  <link rel="stylesheet" href="{{ asset('css/platform-auth.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte-auth.css?v=sombre1') }}"><script src="{{ asset('assets/platform/vendor/gsap.min.js?v=52116') }}"></script>
  <link rel="stylesheet" href="{{ asset('css/loading.css?v=sombre1') }}">
</head>
<body class="auth-page platform-auth-page">
  <header class="platform-auth-header"><a class="platform-auth-brand" href="{{ route('platform') }}" aria-label="Accueil SYNKRA"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a><a class="platform-auth-back" href="{{ platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]) }}">← Retour à la connexion</a>{!! synkra_lang_switch() !!}</header>
  <main class="auth-layout platform-auth-layout">
    <section class="auth-visual auth-brand-visual">@include('partials.auth-brand')</section>
    <section class="auth-panel"><div class="auth-card">
      <p class="eyebrow">RÉCUPÉRATION DU COMPTE</p><h2>Nouveau mot de passe</h2><p class="auth-description">Choisissez un nouveau mot de passe pour votre compte SYNKRA.</p>
      @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach (array_unique($errors) as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      @if ($resetAccount)
        <form class="recovery-form" method="post" data-loading-form action="{{ platform_auth_url(route('reset-password'), $authTheme, $authNext, ['token' => $token, 'business' => $authBusiness]) }}" novalidate>@csrf<input type="hidden" name="token" value="{{ $token }}"><label for="new-password">Nouveau mot de passe</label><div class="password-wrap"><input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>@if ($platformTheme)<button type="button" class="show-password" data-password-toggle="new-password" aria-label="Afficher le nouveau mot de passe">Afficher</button>@endif</div><p class="password-guidance">Au moins 8 caractères.</p><label for="confirm-password">Confirmez le mot de passe</label><div class="password-wrap"><input id="confirm-password" name="password_confirm" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>@if ($platformTheme)<button type="button" class="show-password" data-password-toggle="confirm-password" aria-label="Afficher la confirmation">Afficher</button>@endif</div><button class="button button-dark auth-submit" type="submit"><span>Enregistrer</span><span>→</span></button></form>
      @else<p class="recovery-back"><a href="{{ platform_auth_url(route('forgot-password'), $authTheme, $authNext, ['business' => $authBusiness]) }}">Demander un autre lien</a></p>@endif
      <p class="recovery-back"><a href="{{ platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]) }}">Retour à la connexion</a></p>
    </div></section>
  </main>
  <footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="{{ route('platform') }}"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a></footer><script type="module" src="{{ asset('js/platform-auth-showcase.js?v=52118') }}"></script><script src="{{ asset('js/script.js?v=design1') }}"></script><script src="{{ asset('js/platform-auth.js?v=langues1') }}"></script>
  <script src="{{ asset('js/auth-brand.js?v=1') }}" defer></script>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
