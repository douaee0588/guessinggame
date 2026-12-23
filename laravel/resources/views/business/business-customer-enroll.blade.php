<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{{ $background }}"><title>Join {{ $business['display_name'] }} | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/style.css?v=chaouen4') }}"><link rel="stylesheet" href="{{ asset('css/business-site-template.css') }}"><link rel="stylesheet" href="{{ asset('css/loading.css?v=chaouen4') }}">
  <style>:root{--brand-accent:{{ $accent }};--brand-background:{{ $background }};--brand-text:{{ $textColor }}}.business-enrollment-page{min-height:100vh;background:var(--brand-background);color:var(--brand-text);display:grid;grid-template-rows:auto 1fr auto}.business-enrollment-header,.business-enrollment-footer{padding:1.25rem clamp(1.25rem,5vw,4.5rem);display:flex;justify-content:space-between;align-items:center;gap:1rem}.business-enrollment-header a,.business-enrollment-footer a{color:inherit}.business-enrollment-card{width:min(100% - 2.5rem,620px);margin:auto;padding:clamp(1.5rem,5vw,3rem);border:1px solid color-mix(in srgb,var(--brand-text) 14%,transparent);background:color-mix(in srgb,var(--brand-background) 94%,white);box-shadow:0 18px 60px #211c2914}.business-enrollment-card h1{font-size:clamp(2rem,5vw,3rem);line-height:1.08;margin:.6rem 0 1rem}.business-enrollment-card p{line-height:1.7}.business-enrollment-context{padding:1rem;border-left:3px solid var(--brand-accent);background:color-mix(in srgb,var(--brand-accent) 8%,transparent);margin:1.5rem 0}.business-enrollment-card button{width:100%;margin-top:1rem}.business-enrollment-error{padding:1rem;border:1px solid #b44435;color:#8f2e24;background:#fff5f2}.business-enrollment-actions{display:flex;flex-wrap:wrap;gap:1rem;margin-top:1.2rem}@media(max-width:600px){.business-enrollment-header,.business-enrollment-footer{padding:1rem 1.25rem}.business-enrollment-card{width:calc(100% - 1.5rem)}}</style>
</head>
<body class="business-enrollment-page">
  <header class="business-enrollment-header"><a class="logo" href="{{ $businessUrl }}">{{ $business['display_name'] }}<span>.</span></a><a href="{{ $businessUrl }}">Back to the business</a></header>
  <main class="business-enrollment-card">
    <p class="eyebrow">CUSTOMER MEMBERSHIP · {{ $business['display_name'] }}</p>
    <h1>Join this business.</h1>
    <p>Your SYNKRA account is your shared identity. Customer access is registered separately for each business, so signing in here does not automatically enroll you with {{ $business['display_name'] }}.</p>
    <div class="business-enrollment-context"><strong>Signed in as {{ $user['email'] }}</strong><br><span>This will use your existing verified account and password. Your membership will apply only to this business.</span></div>
    @if ($errors)<div class="business-enrollment-error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($membershipStatus === 'suspended')
      <p>Your membership is currently inactive. Contact the business if you need help restoring access.</p>
    @elseif (!$canJoin)
      <p>This business is not currently accepting new customer memberships. Existing members can still use their reservation history when signed in.</p>
    @else
      <form method="post" action="{{ route('business.customer-enroll') }}?business={!! rawurlencode($businessPublicId) !!}" data-loading-form data-loading-context="business" data-loading-message="Registering your business membership…">
        @csrf
        <input type="hidden" name="business_public_id" value="{{ $businessPublicId }}">
        <button class="button button-dark" type="submit">Register with {{ $business['display_name'] }} <span aria-hidden="true">→</span></button>
      </form>
    @endif
    <div class="business-enrollment-actions"><a href="{{ $businessUrl }}">Return to the website</a><a href="{{ route('account') }}?theme=platform">Manage shared SYNKRA identity</a></div>
  </main>
  <footer class="business-enrollment-footer"><span>SYNKRA · Independent business membership</span><form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="business"><input type="hidden" name="business_public_id" value="{{ $businessPublicId }}"><button type="submit" class="text-link">Sign out</button></form></footer>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
