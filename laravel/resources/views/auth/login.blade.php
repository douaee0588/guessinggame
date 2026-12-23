<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="{!! $platformTheme ? '#163a5e' : '#f5f8fb' !!}" /><title>{!! $mode === 'signup' ? 'Create account' : 'Sign in' !!} | SYNKRA</title>
    <link rel="stylesheet" href="{{ asset('css/style.css?v=logo2') }}" />
    @if ($platformTheme)
      <link rel="stylesheet" href="{{ asset('css/platform-auth.css?v=net2') }}" />
      <link rel="stylesheet" href="{{ asset('css/refonte.css?v=1') }}" /><link rel="stylesheet" href="{{ asset('css/refonte-auth.css?v=1') }}" />
      <script src="{{ asset('assets/platform/vendor/gsap.min.js?v=52116') }}"></script>
    @else
      <link rel="preconnect" href="https://fonts.googleapis.com" /><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
      <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet" />
    @endif
    @if ($turnstileSiteKey !== '')
    <script>window.synkraTurnstileReady = function () { document.dispatchEvent(new Event('synkra:turnstile-ready')); };</script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=synkraTurnstileReady&amp;render=explicit" async defer></script>
  @endif
  <link rel="stylesheet" href="{{ asset('css/loading.css?v=chaouen4') }}">
</head>
  <body class="auth-page{!! $platformTheme ? ' platform-auth-page' : '' !!}" data-mode="{{ $mode }}">
    @if ($platformTheme)
    <header class="platform-auth-header"><a class="platform-auth-brand" href="{{ route('platform') }}" aria-label="SYNKRA platform home"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a><a class="platform-auth-back" href="{{ route('platform') }}">← Back to SYNKRA</a></header>
    @else
    <header class="navbar auth-navbar"><a href="{{ route('site.legacy') }}" class="logo">SYNKRA<span>.</span></a><a class="back-link" href="{{ route('site.legacy') }}">← Back to spaces</a></header>
    @endif
    <main class="auth-layout{!! $platformTheme ? ' platform-auth-layout' : '' !!}">
      @if ($platformTheme)
      <section class="auth-visual auth-brand-visual">@include('partials.auth-brand')</section>
      @else
      <section class="auth-visual auth-brand-visual">@include('partials.auth-brand')</section>
      @endif
      <section class="auth-panel"><div class="auth-card">
        <p class="eyebrow" id="auth-eyebrow">{!! $platformTheme ? ($mode === 'signup' ? 'START YOUR BUSINESS' : 'SYNKRA ACCOUNT') : ($mode === 'signup' ? 'YOUR SPACE, YOUR WAY' : 'WELCOME BACK') !!}</p>
        <h2 id="auth-title">{!! $platformTheme ? ($mode === 'signup' ? 'Create your account.' : 'Your next move starts here.') : ($mode === 'signup' ? 'Let’s get you settled.' : 'Good to see you.') !!}</h2>
        <p class="auth-description" id="auth-description">{!! $platformTheme ? ($mode === 'signup' ? 'Create your SYNKRA account and enroll for professional tools. Business ownership and administrator access require separate authorization.' : 'Sign in to access your professional workspace.') : ($mode === 'signup' ? 'Create an account to keep your reservations and spaces in one place.' : 'Log in to manage your reservations and find your next space.') !!}</p>
        @if ($notice !== '')<p class="auth-feedback success" role="status">{{ $notice }}</p>@endif
        @if ($errors)<div class="auth-feedback error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if ($showVerifyLink)<p class="forgot-password-link"><a href="{{ platform_auth_url(route('verify-email'), $authTheme, $authNext, ['business' => $authBusiness]) }}">Resend the verification email</a></p>@endif
        <div class="auth-tabs" role="tablist" aria-label="Account access"><button type="button" id="login-tab" class="{!! $mode === 'login' ? 'active' : '' !!}" role="tab" aria-selected="{!! $mode === 'login' ? 'true' : 'false' !!}">Log in</button><button type="button" id="signup-tab" class="{!! $mode === 'signup' ? 'active' : '' !!}" role="tab" aria-selected="{!! $mode === 'signup' ? 'true' : 'false' !!}">Create account</button></div>
        <form id="auth-form" method="post" data-loading-form data-loading-message="Preparing your secure account request…" action="{{ $formAction }}" data-login-action="{{ route('login') }}" data-signup-action="{!! $platformTheme ? route('professional-register') : route('login') !!}" novalidate>
          @csrf
          <input type="hidden" id="auth-action" name="action" value="{{ $mode }}" />@if ($platformTheme)<input type="hidden" name="theme" value="platform"><input type="hidden" name="next" value="{{ $authNext }}">@endif
          @foreach ($params as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}" />@endforeach
          <div class="signup-fields" id="signup-fields" {!! $mode === 'signup' ? '' : 'hidden' !!}>
            <div class="name-fields">
              <div><label for="first-name">First name</label><input id="first-name" name="first_name" type="text" maxlength="100" autocomplete="given-name" {!! $mode === 'signup' ? 'required' : '' !!} value="{{ $values['first_name'] }}" /></div>
              <div><label for="last-name">Last name</label><input id="last-name" name="last_name" type="text" maxlength="100" autocomplete="family-name" {!! $mode === 'signup' ? 'required' : '' !!} value="{{ $values['last_name'] }}" /></div>
            </div>
            @if ($platformTheme)<div class="platform-phone-field"><label for="phone">Phone number <span>(optional)</span></label><input id="phone" name="phone" type="tel" maxlength="30" autocomplete="tel" value="{{ $values['phone'] }}" placeholder="+212 …"></div>@endif
          </div>
          <label for="email">Email address</label><input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" maxlength="190" required value="{{ $values['email'] }}" />
          <label for="password">Password</label><div class="password-wrap"><input id="password" name="password" type="password" placeholder="At least 8 characters" autocomplete="{!! $mode === 'signup' ? 'new-password' : 'current-password' !!}" minlength="8" maxlength="72" required /><button type="button" class="show-password" aria-label="Show password">Show</button></div>@if ($platformTheme)<div class="platform-password-strength" id="platform-password-strength" data-score="0" hidden><div class="platform-password-bars" aria-hidden="true"><span></span><span></span><span></span><span></span></div><output id="platform-password-label">Password strength</output></div>@endif
          <div id="confirm-field" class="confirm-field" {!! $mode === 'signup' ? '' : 'hidden' !!}><label for="confirm-password">Confirm password</label><input id="confirm-password" name="password_confirm" type="password" placeholder="Enter your password again" minlength="8" maxlength="72" {!! $mode === 'signup' ? 'required' : '' !!} autocomplete="new-password" /></div>
          <div class="signup-extras" id="signup-extras" {!! $mode === 'signup' ? '' : 'hidden' !!}>
            <label class="terms-check"><input id="terms" name="terms" type="checkbox" value="1" {!! !empty(request()->post('terms')) ? 'checked' : '' !!} {!! $mode === 'signup' ? 'required' : '' !!} /><span>I agree to the <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Terms</a> and <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.</span></label>
            @if ($turnstileSiteKey !== '')<div class="turnstile-field"><div id="signup-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-theme="{!! $platformTheme ? 'dark' : 'light' !!}"></div></div>@else<p class="auth-feedback error" role="alert">{{ turnstile_configuration_error() ?? 'Bot protection is not available.' }}</p>@endif
          </div>
          <p class="forgot-password-link" id="forgot-password-link" {!! $mode === 'signup' ? 'hidden' : '' !!}><a href="{{ platform_auth_url(route('forgot-password'), $authTheme, $authNext, ['business' => $authBusiness]) }}">Forgot password?</a></p>
          <label class="remember-check" id="remember-field" {!! $mode === 'signup' ? 'hidden' : '' !!}><input type="checkbox" name="remember" value="1" /> Remember me</label>
          <button class="button button-dark auth-submit" type="submit"><span id="submit-label">{!! $platformTheme && $mode === 'signup' ? 'Enroll and create account' : ($mode === 'signup' ? 'Create account' : 'Log in') !!}</span><span>→</span></button>
        </form>
        <p class="auth-switch"><span id="switch-copy">{!! $mode === 'signup' ? 'Already have an account?' : 'New to SYNKRA?' !!}</span> <button type="button" id="switch-mode">{!! $mode === 'signup' ? 'Log in' : 'Create an account' !!}</button></p>
        <p class="auth-message" id="auth-message" role="status" aria-live="polite"></p>
        <p class="auth-terms">By continuing, you agree to SYNKRA’s <a href="{{ route('legal.terms') }}">Terms</a> and <a href="{{ route('legal.privacy') }}">Privacy Policy</a>.</p>
      </div></section>
    </main>
    @if ($platformTheme)
    <footer class="auth-footer"><p>© 2026 SYNKRA</p><a class="platform-auth-brand" href="{{ route('platform') }}"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a></footer>
    <script type="module" src="{{ asset('js/platform-auth-showcase.js?v=52118') }}"></script><script src="{{ asset('js/script.js?v=2') }}"></script><script src="{{ asset('js/platform-auth.js?v=net2') }}"></script>
    @else
    <footer class="auth-footer"><p>© 2026 SYNKRA</p><a href="{{ route('site.legacy') }}">Find a space <span>↗</span></a></footer>
    <script src="{{ asset('js/script.js') }}"></script>
    @endif
    <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
    <script src="{{ asset('js/auth-brand.js?v=1') }}" defer></script>
</body>
</html>
