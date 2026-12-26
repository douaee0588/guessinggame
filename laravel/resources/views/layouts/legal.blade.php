<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/refonte.css?v=design1') }}"><link rel="stylesheet" href="{{ asset('css/legal.css?v=design1') }}">
</head>
<body>
  <header class="legal-top">
    <a class="legal-brand" href="{{ route('platform') }}" aria-label="Accueil SYNKRA"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><img src="{{ asset('assets/platform/brand/wordmark.svg') }}" alt="SYNKRA"></a>
    <nav aria-label="Pages légales">
      @foreach (LEGAL_PAGES as $page => $label)
        <a href="{{ route('legal.' . $page) }}"{!! request()->routeIs('legal.' . $page) ? ' aria-current="page"' : '' !!}>{{ $label }}</a>
      @endforeach
    </nav>
    {!! synkra_lang_switch() !!}
  </header>
  <section class="legal-hero"><h1>{{ $title }}</h1><p class="legal-updated">Dernière mise à jour : {!! legal_info('updated') !!}</p></section>
  <main class="legal-page">
@yield('content')
  </main>
  <footer class="legal-foot">© {!! date('Y') !!} {!! legal_info('name') !!} · Une question ? <a href="mailto:{!! legal_info('email') !!}">{!! legal_info('email') !!}</a></footer>
</body>
</html>
