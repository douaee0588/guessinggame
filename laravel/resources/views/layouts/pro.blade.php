@php extract($layoutData); @endphp
<!doctype html>
<html lang="{{ synkra_lang() }}" dir="{{ synkra_dir() }}">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#ffffff"><meta name="robots" content="noindex,nofollow">
  <title>{{ t($title) }} | SYNKRA</title><link rel="icon" href="{{ asset('assets/platform/brand/logo-3d-128.png') }}">
  @foreach (array_merge(['css/professional-workspace.css?v=sombre1', 'css/pro-workspace-light.css?v=sombre1'], $css, ['css/pro-space.css?v=sombre1']) as $file)<link rel="stylesheet" href="{{ asset($file) }}">@endforeach

  @foreach ($js as $file)<script defer src="{{ asset($file) }}"></script>@endforeach

</head>
<body class="professional-page workspace-light {{ $bodyClass }}">
  <header class="professional-header">
    <a class="professional-brand" href="{{ route('platform') }}" aria-label="SYNKRA"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt=""><span class="workspace-wordmark">SYNKRA</span></a>
    <div class="professional-header-actions">
      {!! synkra_lang_switch() !!}
      <a href="{{ route('professional-workspace') }}">{{ t('Espace pro') }}</a>
      <a href="{{ route('account') }}?theme=platform">{{ t('Mon compte') }}</a>
      <form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="platform"><button class="logout-link" type="submit">{{ t('Se déconnecter') }}</button></form>
    </div>
  </header>
@yield('content')
  <footer class="professional-footer"><span>SYNKRA · {{ t('Imaginez · Créez · Grandissez') }}</span></footer>
</body>
</html>
