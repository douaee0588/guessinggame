<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0c1040"><meta name="robots" content="noindex,nofollow">
  <title>Connexion administrateur | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/style.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/platform-auth.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte-auth.css?v=sombre1') }}">
</head>
<body class="auth-page platform-auth-page">
  <header class="platform-auth-header"><a class="platform-auth-brand" href="{{ route('platform') }}" aria-label="SYNKRA"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a>{!! synkra_lang_switch() !!}</header>
  <main class="auth-layout platform-auth-layout">
    <section class="auth-visual auth-brand-visual">@include('partials.auth-brand')</section>
    <section class="auth-panel"><div class="auth-card">
      <p class="eyebrow">ADMINISTRATION SYNKRA</p><h2>Connexion administrateur</h2><p class="auth-description">Cette page est réservée à l’équipe SYNKRA.</p>
      @if ($notice !== '')<p class="auth-feedback success" role="status">{{ $notice }}</p>@endif
      @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      <form class="recovery-form" method="post" action="{{ route('admin.login') }}">@csrf
        <label for="email">Adresse e-mail</label><input id="email" name="email" type="email" autocomplete="email" maxlength="190" required value="{{ $email }}">
        <label for="password">Mot de passe</label><input id="password" name="password" type="password" autocomplete="current-password" required>
        <button class="button button-dark auth-submit" type="submit"><span>Se connecter</span><span>→</span></button></form>
      <p class="recovery-back"><a href="{{ route('forgot-password') }}?theme=platform">Mot de passe oublié ?</a></p>
      <p class="recovery-back"><a href="{{ route('login') }}?theme=platform">Client ou entreprise ? Connectez-vous ici</a></p>
    </div></section>
  </main>
</body>
</html>
