<!doctype html>
<html lang="{{ $lang }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{{ $title }} · {{ $brand }}</title>
  @unless ($isBusiness)<link rel="icon" href="{{ asset('assets/platform/brand/logo-3d-128.png') }}">@endunless

  <style>
    :root{--bg:{{ $background }};--fg:{{ $text }};--accent:{{ $accent }}}
    *{box-sizing:border-box}
    html,body{margin:0;min-height:100%}
    body{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--bg);color:var(--fg);font:16px/1.6 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;overflow:hidden}
    body:before{content:"";position:fixed;inset:-30%;background:radial-gradient(circle at 30% 30%,color-mix(in srgb,var(--accent) 35%,transparent),transparent 45%),radial-gradient(circle at 75% 70%,color-mix(in srgb,var(--accent) 20%,transparent),transparent 40%);filter:blur(30px);animation:drift 16s ease-in-out infinite alternate;z-index:-1}
    @@keyframes drift{to{transform:translate3d(4%,-3%,0) rotate(8deg)}
    }
    main{width:min(560px,100%);padding:44px 40px;border-radius:28px;background:color-mix(in srgb,var(--bg) 82%,var(--fg) 6%);border:1px solid color-mix(in srgb,var(--fg) 14%,transparent);box-shadow:0 30px 80px rgba(0,0,0,.25);backdrop-filter:blur(12px);animation:rise .6s cubic-bezier(.2,.8,.2,1) both}
    @@keyframes rise{from{opacity:0;transform:translateY(18px) scale(.98)}
    }
    .brand{margin:0 0 28px;font-weight:800;letter-spacing:.24em;font-size:13px;color:var(--accent);text-transform:uppercase}
    .code{font-size:13px;font-weight:700;letter-spacing:.12em;opacity:.6;margin:0 0 6px}
    h1{margin:0 0 12px;font-size:clamp(26px,5vw,34px);line-height:1.15}
    p.message{margin:0 0 28px;opacity:.82}
    .actions{display:flex;flex-wrap:wrap;gap:12px}
    .actions form{margin:0}
    .status-button{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 22px;border-radius:999px;border:1px solid color-mix(in srgb,var(--fg) 25%,transparent);background:transparent;color:var(--fg);font:inherit;font-weight:600;text-decoration:none;cursor:pointer;transition:transform .2s,background .2s}
    .status-button:hover{transform:translateY(-2px);background:color-mix(in srgb,var(--fg) 8%,transparent)}
    .status-button.primary{background:var(--accent);border-color:var(--accent);color:#fff}
    .status-button:focus-visible{outline:3px solid var(--accent);outline-offset:3px}
    @@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}
    }
    @@media (max-width:520px){main{padding:32px 24px}
    }
    
  </style>
</head>
<body>
<main role="main">
  <p class="brand">{{ $brand }}</p>
  <p class="code">{{ $code }}</p>
  <h1>{{ $title }}</h1>
  <p class="message">{{ $message }}</p>
  @if ($links !== [] || $signOut)
  <div class="actions">
    @foreach ($links as $link)
      <a class="status-button{{ $loop->first ? ' primary' : '' }}" href="{{ $link['href'] }}">{{ $link['label'] }}</a>
    @endforeach
    @if ($signOut)
      <form method="post" action="{{ route('logout') }}">@csrf<input type="hidden" name="return_to" value="{{ $signOutReturnTo }}">
        @if ($businessId)<input type="hidden" name="business_public_id" value="{{ $businessId }}">@endif

        <button class="status-button" type="submit">{{ $lang === 'fr' ? 'Changer de compte' : 'Use another account' }}</button></form>
    @endif
  </div>
  @endif
</main>
</body>
</html>
