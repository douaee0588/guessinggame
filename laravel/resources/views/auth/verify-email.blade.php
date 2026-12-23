<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="{!! $platformTheme ? '#163a5e' : '#f5f8fb' !!}">
  <title>Verify your email | SYNKRA</title><link rel="stylesheet" href="{{ asset('css/style.css?v=logo2') }}">
  @if ($platformTheme)<link rel="stylesheet" href="{{ asset('css/platform-auth.css?v=net2') }}"><link rel="stylesheet" href="{{ asset('css/refonte.css?v=1') }}"><link rel="stylesheet" href="{{ asset('css/refonte-auth.css?v=1') }}"><script src="{{ asset('assets/platform/vendor/gsap.min.js?v=52116') }}"></script>@else
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">@endif
  @if ($turnstileSiteKey !== '' && !$showConfirmation)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  @endif
  <link rel="stylesheet" href="{{ asset('css/loading.css?v=chaouen4') }}">
</head>
<body class="auth-page{!! $platformTheme ? ' platform-auth-page' : '' !!}">
  @if ($platformTheme)
  <header class="platform-auth-header"><a class="platform-auth-brand" href="{{ route('platform') }}" aria-label="SYNKRA platform home"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a><a class="platform-auth-back" href="{{ platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]) }}">← Back to sign in</a></header>
  @else
  <header class="navbar auth-navbar"><a href="{{ route('site.legacy') }}" class="logo">SYNKRA<span>.</span></a><a class="back-link" href="{{ route('login') }}">Back to log in</a></header>
  @endif
  <main class="auth-layout{!! $platformTheme ? ' platform-auth-layout' : '' !!}">
    @if ($platformTheme)
    <section class="auth-visual auth-brand-visual">@include('partials.auth-brand')</section>
    @else
    <section class="auth-visual auth-brand-visual">@include('partials.auth-brand')</section>
    @endif
    <section class="auth-panel"><div class="auth-card">
      <p class="eyebrow">ACCOUNT VERIFICATION</p><h2>{!! $showConfirmation ? 'Confirm your email.' : 'Check your inbox.' !!}</h2>
      <p class="auth-description">{!! $showConfirmation ? 'Confirm that this email address belongs to you to activate your SYNKRA account.' : 'Verify your email address to activate your account. The link expires after 24 hours.' !!}</p>
      @if ($notice !== '')<p class="auth-feedback {!! $noticeError ? 'error' : 'success' !!}" role="{!! $noticeError ? 'alert' : 'status' !!}">{{ $notice }}</p>@endif
      @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach (array_unique($errors) as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
      @if ($showConfirmation)
        <form class="recovery-form" method="post" data-loading-form action="{{ platform_auth_url(route('verify-email'), $authTheme, $authNext, ['business' => $authBusiness]) }}">
          @csrf
          <input type="hidden" name="verification_action" value="confirm">
          <input type="hidden" name="token" value="{{ $token }}">
          <button class="button button-dark auth-submit" type="submit"><span>Verify email</span><span>→</span></button>
        </form>
      @else
        <form class="recovery-form" method="post" data-loading-form action="{{ platform_auth_url(route('verify-email'), $authTheme, $authNext, ['business' => $authBusiness]) }}">
          @csrf
          <input type="hidden" name="business" value="{{ $authBusiness }}">
          <input type="hidden" name="verification_action" value="resend">
          <label for="verification-email">Email address</label>
          <input id="verification-email" name="email" type="email" maxlength="190" autocomplete="email" required>
          @if ($turnstileSiteKey !== '')<div class="turnstile-field"><div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-action="resend" data-theme="{!! $platformTheme ? 'dark' : 'light' !!}"></div></div>@else<p class="auth-feedback error" role="alert">{{ turnstile_configuration_error() ?? 'Bot protection is not available.' }}</p>@endif
          <button class="button button-dark auth-submit" type="submit"><span>Send verification link</span><span>→</span></button>
        </form>
      @endif
      <p class="recovery-back"><a href="{{ platform_auth_url(route('login'), $authTheme, $authNext, ['business' => $authBusiness]) }}">Return to log in</a></p>
    </div></section>
  </main>
  @if ($platformTheme)<footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="{{ route('platform') }}"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a></footer><script type="module" src="{{ asset('js/platform-auth-showcase.js?v=52118') }}"></script><script src="{{ asset('js/script.js?v=2') }}"></script><script src="{{ asset('js/platform-auth.js?v=net2') }}"></script>
  @else<footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="{{ route('services.index') }}">Tous les services <span>↗</span></a></footer>@endif
  <script src="{{ asset('js/auth-brand.js?v=1') }}" defer></script>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
