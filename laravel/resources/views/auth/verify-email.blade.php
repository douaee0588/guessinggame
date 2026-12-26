<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="{!! $platformTheme ? '#163a5e' : '#f5f8fb' !!}">
  <title>Vérifiez votre e-mail | SYNKRA</title><link rel="stylesheet" href="{{ asset('css/style.css?v=sombre1') }}">
  @if ($platformTheme)<link rel="stylesheet" href="{{ asset('css/platform-auth.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/refonte-auth.css?v=sombre1') }}"><script src="{{ asset('assets/platform/vendor/gsap.min.js?v=52116') }}"></script>@else
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">@endif
  @if ($turnstileSiteKey !== '' && !$showConfirmation)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  @endif
  <link rel="stylesheet" href="{{ asset('css/loading.css?v=sombre1') }}">
</head>
<body class="auth-page{!! $platformTheme ? ' platform-auth-page' : '' !!}">
  @if ($platformTheme)
  <header class="platform-auth-header"><a class="platform-auth-brand" href="{{ route('platform') }}" aria-label="Accueil SYNKRA"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a><a class="platform-auth-back" href="{{ platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]) }}">← Retour à la connexion</a>{!! synkra_lang_switch() !!}</header>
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
      <p class="eyebrow">VÉRIFICATION DU COMPTE</p><h2>{!! $showConfirmation ? 'Confirmez votre e-mail.' : 'Regardez votre boîte mail.' !!}</h2>
      <p class="auth-description">{!! $showConfirmation ? 'Confirmez que cette adresse est à vous pour activer votre compte SYNKRA.' : 'Vérifiez votre adresse pour activer votre compte. Le lien expire après 24 heures.' !!}</p>
      @if ($notice !== '')<p class="auth-feedback {!! $noticeError ? 'error' : 'success' !!}" role="{!! $noticeError ? 'alert' : 'status' !!}">{{ $notice }}</p>@endif
      @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach (array_unique($errors) as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      @if ($showConfirmation)
        <form class="recovery-form" method="post" data-loading-form action="{{ platform_auth_url(route('verify-email'), $authTheme, $authNext, ['business' => $authBusiness]) }}">
          @csrf
          <input type="hidden" name="verification_action" value="confirm">
          <input type="hidden" name="token" value="{{ $token }}">
          <button class="button button-dark auth-submit" type="submit"><span>Confirmer mon e-mail</span><span>→</span></button>
        </form>
      @else
        <form class="recovery-form" method="post" data-loading-form action="{{ platform_auth_url(route('verify-email'), $authTheme, $authNext, ['business' => $authBusiness]) }}">
          @csrf
          <input type="hidden" name="business" value="{{ $authBusiness }}">
          <input type="hidden" name="verification_action" value="resend">
          <label for="verification-email">Adresse e-mail</label>
          <input id="verification-email" name="email" type="email" maxlength="190" autocomplete="email" required>
          @if ($turnstileSiteKey !== '')<div class="turnstile-field"><div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-action="resend" data-theme="{!! $platformTheme ? 'dark' : 'light' !!}"></div></div>@else<p class="auth-feedback error" role="alert">{{ turnstile_configuration_error() ?? 'La protection anti-robot n’est pas disponible.' }}</p>@endif
          <button class="button button-dark auth-submit" type="submit"><span>Envoyer le lien</span><span>→</span></button>
        </form>
      @endif
      <p class="recovery-back"><a href="{{ platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]) }}">Retour à la connexion</a></p>
    </div></section>
  </main>
  @if ($platformTheme)<footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="{{ route('platform') }}"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a></footer><script type="module" src="{{ asset('js/platform-auth-showcase.js?v=52118') }}"></script><script src="{{ asset('js/script.js?v=langues1') }}"></script><script src="{{ asset('js/platform-auth.js?v=langues1') }}"></script>
  @else<footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="{{ route('services.index') }}">Tous les services <span>↗</span></a></footer>@endif
  <script src="{{ asset('js/auth-brand.js?v=1') }}" defer></script>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
