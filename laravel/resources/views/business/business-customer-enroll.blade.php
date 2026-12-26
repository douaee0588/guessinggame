<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="{{ $background }}"><title>Devenir client de {{ $business['display_name'] }} | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/style.css?v=sombre1') }}"><link rel="stylesheet" href="{{ asset('css/business-site-template.css') }}"><link rel="stylesheet" href="{{ asset('css/loading.css?v=sombre1') }}">
  <style>:root{--brand-accent:{{ $accent }};--brand-background:{{ $background }};--brand-text:{{ $textColor }}}.business-enrollment-page{min-height:100vh;background:var(--brand-background);color:var(--brand-text);display:grid;grid-template-rows:auto 1fr auto}.business-enrollment-header,.business-enrollment-footer{padding:1.25rem clamp(1.25rem,5vw,4.5rem);display:flex;justify-content:space-between;align-items:center;gap:1rem}.business-enrollment-header a,.business-enrollment-footer a{color:inherit}.business-enrollment-card{width:min(100% - 2.5rem,620px);margin:auto;padding:clamp(1.5rem,5vw,3rem);border:1px solid color-mix(in srgb,var(--brand-text) 14%,transparent);background:color-mix(in srgb,var(--brand-background) 94%,white);box-shadow:0 18px 60px #211c2914}.business-enrollment-card h1{font-size:clamp(2rem,5vw,3rem);line-height:1.08;margin:.6rem 0 1rem}.business-enrollment-card p{line-height:1.7}.business-enrollment-context{padding:1rem;border-left:3px solid var(--brand-accent);background:color-mix(in srgb,var(--brand-accent) 8%,transparent);margin:1.5rem 0}.business-enrollment-card button{width:100%;margin-top:1rem}.business-enrollment-error{padding:1rem;border:1px solid #b44435;color:#8f2e24;background:#fff5f2}.business-enrollment-actions{display:flex;flex-wrap:wrap;gap:1rem;margin-top:1.2rem}@media(max-width:600px){.business-enrollment-header,.business-enrollment-footer{padding:1rem 1.25rem}.business-enrollment-card{width:calc(100% - 1.5rem)}}</style>
</head>
<body class="business-enrollment-page">
  <header class="business-enrollment-header"><a class="logo" href="{{ $businessUrl }}">{{ $business['display_name'] }}<span>.</span></a><a href="{{ $businessUrl }}">Retour à l’entreprise</a>{!! synkra_lang_switch('lang-switch', false) !!}</header>
  <main class="business-enrollment-card">
    <p class="eyebrow">INSCRIPTION CLIENT · {{ $business['display_name'] }}</p>
    <h1>Devenez client.</h1>
    <p>Votre compte SYNKRA sert partout. Il faut seulement vous inscrire une fois chez {{ $business['display_name'] }}.</p>
    <div class="business-enrollment-context"><strong>Connecté·e avec {{ $user['email'] }}</strong><br><span>Vous gardez le même compte et le même mot de passe. L’inscription vaut seulement pour cette entreprise.</span></div>
    @if ($errors)<div class="business-enrollment-error" role="alert"><ul>@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($membershipStatus === 'suspended')
      <p>Votre inscription n’est pas active. Contactez l’entreprise.</p>
    @elseif (!$canJoin)
      <p>Cette entreprise n’accepte pas de nouveaux clients pour le moment. Les clients déjà inscrits gardent leurs réservations.</p>
    @else
      <form method="post" action="{{ route('business.customer-enroll') }}?business={!! rawurlencode($businessPublicId) !!}" data-loading-form data-loading-context="business" data-loading-message="Inscription en cours…">
        @csrf
        <input type="hidden" name="business_public_id" value="{{ $businessPublicId }}">
        <button class="button button-dark" type="submit">Devenir client de {{ $business['display_name'] }} <span aria-hidden="true">→</span></button>
      </form>
    @endif
    <div class="business-enrollment-actions"><a href="{{ $businessUrl }}">Retour à la page</a><a href="{{ route('account') }}?theme=platform">Mon compte SYNKRA</a></div>
  </main>
  <footer class="business-enrollment-footer"><span>SYNKRA · Inscription client</span><form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="business"><input type="hidden" name="business_public_id" value="{{ $businessPublicId }}"><button type="submit" class="text-link">Se déconnecter</button></form></footer>
  <script src="{{ asset('js/loading.js?v=1') }}" defer></script>
</body>
</html>
