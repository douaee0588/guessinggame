<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | SYNKRA</title>
  <link rel="stylesheet" href="{{ asset('css/legal.css?v=sombre1') }}">
</head>
<body>
  <header class="legal-top">
    <a class="legal-brand" href="{{ route('platform') }}">SYNKRA</a>
    <nav aria-label="Pages légales">
      @foreach (LEGAL_PAGES as $page => $label)
        <a href="{{ route('legal.' . $page) }}"{!! request()->routeIs('legal.' . $page) ? ' aria-current="page"' : '' !!}>{{ $label }}</a>
      @endforeach
    </nav>
    {!! synkra_lang_switch() !!}
  </header>
  <main class="legal-page">
    <h1>{{ $title }}</h1>
    <p class="legal-updated">Dernière mise à jour : {!! legal_info('updated') !!}</p>
@yield('content')
  </main>
  <footer class="legal-foot">© {!! date('Y') !!} {!! legal_info('name') !!} · Une question ? <a href="mailto:{!! legal_info('email') !!}">{!! legal_info('email') !!}</a></footer>
</body>
</html>
