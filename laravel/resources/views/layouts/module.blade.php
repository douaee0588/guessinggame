@php extract($layoutData); @endphp
<!doctype html>
<html lang="fr" class="module-no-js">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#2437c6">
  <title>{{ $title }} · SYNKRA</title>
  <link rel="icon" href="{{ asset('assets/platform/brand/logo-3d-128.png') }}">
  <link rel="stylesheet" href="{{ asset('css/module.css?v=design8') }}">
  <link rel="stylesheet" href="{{ asset('css/refonte.css?v=sombre1') }}">
  @foreach ($options['styles'] ?? [] as $style)<link rel="stylesheet" href="{{ module_url($style) }}">@endforeach
  <link rel="stylesheet" href="{{ asset('css/module-refonte.css?v=design1') }}">@if ($vueAgrandie)<link rel="stylesheet" href="{{ asset('css/vue-agrandie.css?v=sombre1') }}">@endif
  <script defer src="{{ asset('js/photo-upload.js?v=1') }}"></script>
  <link rel="stylesheet" href="{{ asset('css/assistant.css?v=sombre1') }}"><script defer src="{{ asset('js/assistant.js?v=design5') }}"></script>
  @if ($shop !== null)<style>{!! business_shop_css($shop['palette']) !!}</style>@endif
  <script>document.documentElement.classList.replace('module-no-js', 'module-js');</script>
  <script defer src="{{ asset('js/module.js?v=langues1') }}"></script>
  @foreach ($options['scripts'] ?? [] as $script)<script defer src="{{ module_url($script) }}"></script>@endforeach
</head>
<body class="module-page module-area-{{ $area }}{{ isset($options['body']) ? ' ' . $options['body'] : '' }}">
{!! module_icon_sprite() !!}
<a class="module-skip" href="#module-main">Aller au contenu</a>
<div class="module-shell">
  <aside class="module-sidebar" id="module-sidebar" aria-label="Menu">
    <div class="module-aurora" aria-hidden="true"><i></i><i></i><i></i></div>
    <a class="module-brand" href="{{ route('platform') }}">
      <span class="module-brand-mark" aria-hidden="true"><img src="{{ asset('assets/platform/brand/logo-3d-128.png') }}" alt="" onerror="this.remove()"></span>
      <span class="module-brand-word">SYNKRA</span>
    </a>

    @if ($area === 'pro' && $business)
      <div class="module-business-card">
        <span class="module-avatar module-avatar-square" aria-hidden="true">{{ module_initials((string)$business['display_name']) }}</span>
        <div>
          <small>Entreprise</small>
          @if (count($businesses) > 1)
            <form method="get" class="module-business-picker">
              <label class="module-sr-only" for="module-business">Changer d’entreprise</label>
              <select id="module-business" name="business" data-autosubmit>
                @foreach ($businesses as $item)
                  <option value="{{ $item['public_id'] }}" {!! $business['id'] === $item['id'] ? 'selected' : '' !!}>{{ $item['display_name'] }}</option>
                @endforeach
              </select>
              <noscript><button type="submit">OK</button></noscript>
            </form>
          @else
            <strong>{{ $business['display_name'] }}</strong>
          @endif
        </div>
      </div>
    @endif

    <nav class="module-nav" aria-label="Navigation principale">
      @foreach ($groups as $groupLabel => $items)@continue($items === [])
        <p class="module-nav-group">{{ $groupLabel }}</p>
        <ul>
          @foreach ($items as $item)@php $active = in_array($current, $item['match'], true); @endphp
            <li><a href="{{ $item['href'] }}" {!! $active ? 'aria-current="page" class="is-active"' : '' !!}>
              @php $navPhoto = $area === 'client' ? (MODULE_NAV_PHOTOS[$item['label']] ?? null) : null; @endphp
            @if ($navPhoto)<img class="module-nav-photo" src="{{ module_url($navPhoto) }}" alt="" width="34" height="34">@else{!! module_icon($item['icon']) !!}@endif<span>{{ $item['label'] }}</span>
              @if ($item['badge'] > 0)<span class="module-badge" aria-label="{{ (int)$item['badge'] }} non lues">{{ (int)$item['badge'] }}</span>@endif
            </a></li>
          @endforeach
        </ul>
      @endforeach
    </nav>

    @if ($user)
      <div class="module-sidebar-user">
        @if ($face = user_photo(auth_db(), (int)$user['id']))<img class="module-avatar" src="{{ asset($face) }}" alt="" width="40" height="40">@else<span class="module-avatar" aria-hidden="true">{{ module_initials((string)$user['first_name'] . ' ' . (string)($user['last_name'] ?? '')) }}</span>@endif
        <span><strong>{{ $user['first_name'] }}</strong><small>{{ ['pro' => 'Espace professionnel', 'admin' => 'Administration'][$area] ?? 'Espace client' }}</small></span>
        <form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="platform"><button class="module-logout" type="submit" title="Se déconnecter">{!! module_icon('logout') !!}<span class="module-sr-only">Se déconnecter</span></button></form>
      </div>
    @endif
  </aside>

  <div class="module-content">
    <header class="module-topbar">
      <button class="module-menu-button" type="button" aria-controls="module-sidebar" aria-expanded="false" data-menu-toggle>
        {!! module_icon('menu') !!}<span class="module-sr-only">Ouvrir le menu</span>
      </button>
      <a class="module-topbar-brand" href="{{ route('platform') }}">SYNKRA</a>
      {!! synkra_lang_switch() !!}
    </header>

    <main id="module-main" class="module-main">
      @if ($shopCover !== null)
        <figure class="module-shop-cover" data-reveal><img src="{{ module_url($shopCover) }}" alt="">
          @if ($shop !== null)<figcaption><strong data-bind="hero.headline">{{ $shop['hero']['headline'] }}</strong><span data-bind="hero.description">{{ $shop['hero']['description'] }}</span></figcaption>@endif</figure>
      @endif
      <header class="module-hero" data-reveal>
        <div class="module-hero-art" aria-hidden="true"><i></i><i></i><i></i><svg viewBox="0 0 400 120" preserveAspectRatio="none"><path d="M0 80 C 80 20, 160 120, 240 60 S 360 10, 400 50"/><path d="M0 100 C 100 50, 180 130, 260 80 S 360 40, 400 70"/></svg>@if ($pagePhoto)<span class="module-arch{!! str_contains((string)$pagePhoto, 'assets/cars/photos/') ? ' is-objet' : '' !!}"><img src="{{ module_url($pagePhoto) }}" alt=""></span>@endif</div>
        @if (!empty($options['back']))
          <a class="module-back" href="{{ $options['back'][1] }}">{!! module_icon('arrow-left') !!}{{ $options['back'][0] }}</a>
        @endif
        <div class="module-hero-row">
          @if ($pagePhoto)<span class="module-hero-icon has-photo" aria-hidden="true"><img src="{{ module_url($pagePhoto) }}" alt="" width="56" height="56"></span>@else<span class="module-hero-icon" aria-hidden="true">{!! module_icon($icon) !!}</span>@endif
          <div class="module-hero-text">
            @php $eyebrow = $options['eyebrow'] ?? ($business['display_name'] ?? null); @endphp
@if ($eyebrow)<p class="module-eyebrow"{!! $shop !== null && $eyebrow === $shop['business_name'] ? ' data-bind="business_name"' : '' !!}>{{ $eyebrow }}</p>@endif
            <h1{!! $shop !== null && $title === $shop['business_name'] ? ' data-bind="business_name"' : '' !!}>{{ $title }}</h1>
            @if (!empty($options['subtitle']))<p class="module-subtitle">{{ $options['subtitle'] }}</p>@endif
            @php [$greetingAr, $greetingFr] = module_moroccan_greeting(); @endphp<p class="module-greeting"><span lang="ar" dir="rtl">{{ $greetingAr }}</span><small>{{ $greetingFr }}</small></p>
          </div>
          @if (!empty($options['actions']))<div class="module-hero-actions">{!! $options['actions'] !!}</div>@endif
        </div>
      </header>

      <div class="module-toasts" aria-live="polite">
        @foreach (module_take_flashes() as $flash)@php $isError = $flash['type'] === 'error'; @endphp
          <div class="module-flash module-flash-{{ $flash['type'] }}" role="{!! $isError ? 'alert' : 'status' !!}">
            {!! module_icon($isError ? 'alert' : 'check') !!}<span>{{ $flash['message'] }}</span>
            <button type="button" class="module-flash-close" data-dismiss aria-label="Fermer le message">{!! module_icon('close') !!}</button>
          </div>
        @endforeach
      </div>

      @if ($shop !== null && $shopCover === null)
        <section class="module-card shop-intro"><p class="module-eyebrow" data-bind="tagline">{{ $shop['tagline'] }}</p>
          <h2 data-bind="hero.headline">{{ $shop['hero']['headline'] }}</h2><p data-bind="hero.description">{{ $shop['hero']['description'] }}</p></section>
      @endif

      @if ($panel !== null)
        <div class="shop-bar">
          @if ($panel['open'] !== null){!! module_status($panel['open'][0], $panel['open'][1] ? 'ok' : 'off') !!}@endif
          <a href="#avis">{!! $panel['summary']['count'] > 0 ? module_stars($panel['summary']['average']) . ' ' . (int)$panel['summary']['count'] . ' avis' : 'Pas encore d’avis' !!}</a>
          {!! favorites_button($panel['favorite'], (string)$panel['public_id'], $panel['room'], route('favorites.toggle')) !!}
        </div>
      @endif

      @yield('content')
      @if ($panel !== null)@include('partials.shop-panel')@endif

    @if ($video)@include('partials.shop-video')@endif
    @if ($gallery !== [])
      <section class="module-spa-gallery" aria-label="Nos photos"><h2 class="module-spa-title">Nos photos</h2><div class="module-occasions">
        @foreach ($gallery as $shot)<figure><img src="{{ module_url($shot['path']) }}" alt="{{ $shot['caption'] }}" loading="lazy">@if ($shot['caption'] !== '')<figcaption><strong>{{ $shot['caption'] }}</strong></figcaption>@endif</figure>@endforeach
      </div></section>
    @endif
    </main>
    <footer class="module-foot"><span>SYNKRA</span> · Imagine it. Build it. Make it yours.</footer>
  </div>
</div>
<div class="module-scrim" data-menu-close hidden></div>
@if ($area !== 'admin' && !($options['no_assistant'] ?? false))@include('partials.assistant-widget', ['assistantContext' => 'platform', 'assistantAccent' => '#c4673f', 'assistantCsrf' => csrf_token()])@endif
</body>
</html>
