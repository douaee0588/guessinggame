<!doctype html>
<html lang="{{ $lang }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{{ $title }} · {{ $brand }}</title>
  @unless ($isBusiness)<link rel="icon" href="{{ asset('assets/platform/brand/logo-3d-128.png') }}">@endunless

  <link rel="stylesheet" href="{{ asset('css/refonte.css?v=design1') }}"><link rel="stylesheet" href="{{ asset('css/status.css?v=design1') }}">
  @if ($isBusiness)<style>.status-page{--majorelle:{{ $accent }};--majorelle-deep:{{ $accent }}}</style>@endif

</head>
<body class="status-page">
<header class="status-top">
  @if ($isBusiness)<strong class="status-brand">{{ $brand }}</strong>
  @else<a class="status-logo" href="{{ route('platform') }}" aria-label="Accueil SYNKRA"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a>@endif
  {!! synkra_lang_switch() !!}
</header>
<main>
  <section class="status-hero">
    <div>
      <p class="status-code">{{ $code }}</p>
      <h1>{{ $title }}</h1>
      <p class="status-message">{{ $message }}</p>
      @if ($links !== [] || $signOut)
      <div class="status-actions">
        @foreach ($links as $link)<a class="status-button{{ $loop->first ? ' primary' : '' }}" href="{{ $link['href'] }}">{{ $link['label'] }}</a>@endforeach
        @if ($signOut)
          <form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="{{ $signOutReturnTo }}">
            @if ($businessId)<input type="hidden" name="business_public_id" value="{{ $businessId }}">@endif

            <button class="status-button" type="submit">{{ t('Changer de compte') }}</button></form>
        @endif
      </div>
      @endif
    </div>
    <img class="status-arch" src="{{ asset('assets/platform/hero/caravane-dunes.webp') }}" alt="">
  </section>
  @if ($services !== [])
  <section class="status-services"><h2>Nos services</h2>
    <div class="status-grid">@foreach ($services as $service)<a href="{{ $service['href'] }}"><img src="{{ asset($service['photo']) }}" alt="" loading="lazy"><strong>{{ $service['name'] }}</strong></a>@endforeach</div>
  </section>
  @endif
</main>
</body>
</html>
