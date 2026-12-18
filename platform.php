<?php
require_once __DIR__ . '/backend/config/auth.php';
auth_start_session();
$platformUser = auth_user();
$platformNavLinks = [];
$platformCanUseWorkspace = false;
$platformBuildUrl = 'login.php?theme=platform&mode=signup&next=build';
if ($platformUser) {
    $platformDb = null;
    try {
        $platformDb = auth_db();
        $platformCanUseWorkspace = auth_user_can_access_professional($platformDb, (int)$platformUser['id']);
        if (auth_user_has_role('client')) {
            $platformNavLinks[] = ['My account', 'account.php?theme=platform'];
            $platformNavLinks[] = ['My reservations', 'reservations.php?theme=platform'];
            if (!$platformCanUseWorkspace) $platformNavLinks[] = ['Become a professional', 'professional-enrollment.php'];
        }
        if ($platformCanUseWorkspace) {
            $platformNavLinks[] = ['Professional Workspace', 'professional-workspace.php'];
        if (auth_user_has_role('business_owner')) $platformNavLinks[] = ['My businesses', 'professional-workspace.php#businesses-title'];
        }
        if (auth_user_has_role('synkra_admin')) $platformNavLinks[] = ['SYNKRA Control', 'admin/index.php'];
        $platformBuildUrl = $platformCanUseWorkspace ? 'professional-workspace.php' : 'professional-enrollment.php';
    } catch (Throwable $e) {
        error_log('SYNKRA professional entry lookup failed: ' . $e->getMessage());
        $platformBuildUrl = 'professional-enrollment.php';
    }
}
// Public presentation content. All examples on this page are illustrative.
$templates = [
    'reservation' => ['Reservation', 'Available', 'Bring your spaces online. Let clients find a room, choose a time and manage their reservations.'],
    'commerce' => ['Services', 'Available', 'Rent caftans, bikes or cars, book a hammam, a photo studio, a private driver, a cooking class or a desert tour.'],
    'food' => ['Food', 'Available', 'Publish a Moroccan menu and take delivery, takeaway and event orders: tajines, couscous, pastilla, caterers and pastry shops.'],
];
$workspace = [
    'Resources' => ['Catalogue', 'Set prices, capacity and availability for each workspace.', ['Meeting room', 'Hourly pricing', 'Active']],
    'Reservations' => ['Request review', 'Review pending requests and confirm or refuse them from the professional dashboard.', ['Pending request', 'Review details', 'Confirm or refuse']],
    'Business settings' => ['Weekly hours', 'Set opening and closing times, or mark a weekday as closed.', ['Monday', 'Opens 08:00', 'Closes 20:00']],
    'Customer experience' => ['Booking journey', 'Clients explore spaces, choose a date and review their requests in their account.', ['Choose a space', 'Request a time', 'View reservation']],
    'Analytics' => ['Dashboard', 'Follow confirmed revenue, peak hours and your best spaces, compared with the previous period.', ['Revenue', 'Peak hours', 'Top spaces']],
];
// Features delivered by the modules/ folder (see modules/README.md).
$features = [
    ['chart', 'Analytics', 'Revenue, peak hours and top spaces at a glance.', 'wide'],
    ['users', 'Customer files', 'Notes, tags and full visit history for every client.', ''],
    ['star', 'Reviews', 'Collect verified reviews and answer them publicly.', ''],
    ['tag', 'Promo codes', 'Launch offers with limits, dates and live tracking.', ''],
    ['bell', 'Reminders', 'Automatic email, SMS or WhatsApp reminders before each visit.', ''],
];
$journey = [
    ['Create', 'Choose a template and describe your business in a few steps.'],
    ['Customize', 'Pick your colors, your style and add your spaces with their prices.'],
    ['Publish', 'Go live and start receiving reservation requests.'],
];
$marquee = ['Coworking', 'Meeting rooms', 'Studios', 'Event spaces', 'Restaurants', 'Boutiques', 'Workshops', 'Creative lofts'];

function platform_brand(): void { ?>
<span class="brand-mark"><img src="assets/platform/brand/ribbon.svg" alt="" onerror="this.remove()"></span><span class="brand-word">SYNKRA</span>
<?php }
function platform_icon(string $name): string
{
    $paths = [
        'chart' => '<path d="M3 3v18h18"/><path d="M8 17v-5M13 17V8M18 17v-9"/>',
        'users' => '<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2M16 3.13a4 4 0 0 1 0 7.75M22 21v-2a4 4 0 0 0-3-3.87"/>',
        'star' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
        'tag' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/>',
        'arrow' => '<path d="M7 17L17 7M8 7h9v9"/>',
        'check' => '<path d="M20 6L9 17l-5-5"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
} ?>
<!doctype html>
<html lang="en" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#1a4268">
<meta name="color-scheme" content="dark">
<title>SYNKRA — Imagine it. Build it. Make it yours.</title>
<meta name="description" content="Explore SYNKRA’s business templates, try your visual identity and discover the coworking reservation experience.">
<link rel="icon" href="assets/platform/brand/ribbon.svg">
<link rel="stylesheet" href="css/synkra-platform.css?v=chaouen1">
<link rel="stylesheet" href="css/assistant.css?v=chaouen1">
<script>document.documentElement.classList.replace('no-js', 'js');</script>
<script defer src="js/synkra-platform.js"></script>
<script defer src="js/assistant.js"></script>
</head>
<body>
<div class="cursor-glow" aria-hidden="true"></div>
<a class="skip" href="#main">Skip to content</a>

<header class="site-head" data-head>
  <a class="brand" href="platform.php#main" aria-label="Synkra home"><?php platform_brand(); ?></a>
  <nav class="site-nav" aria-label="Main navigation">
    <a href="#templates">Templates</a><a href="#studio">Studio</a><a href="#features">Features</a><a href="#journey">Workspace</a>
  </nav>
  <div class="head-actions">
    <?php if ($platformUser): ?>
      <details class="account-menu">
        <summary><span class="avatar" aria-hidden="true"><?= auth_h(mb_strtoupper(mb_substr((string)$platformUser['first_name'], 0, 1))) ?></span><?= auth_h((string)$platformUser['first_name']) ?>’s account</summary>
        <div class="account-menu__links">
          <?php foreach ($platformNavLinks as [$label, $href]): ?><a href="<?= auth_h($href) ?>"><?= auth_h($label) ?></a><?php endforeach; ?>
          <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button type="submit">Sign out</button></form>
        </div>
      </details>
    <?php else: ?>
      <a class="link" href="login.php?theme=platform&amp;next=platform">Sign in</a>
    <?php endif; ?>
    <a class="btn btn-primary btn-small head-cta" href="<?= auth_h($platformBuildUrl) ?>"><span class="btn-label"><?= $platformUser && $platformCanUseWorkspace ? 'Professional Workspace' : ($platformUser ? 'Become a professional' : 'Get started') ?></span><?= platform_icon('arrow') ?></a>
  </div>
</header>

<main id="main">
  <!-- Hero -->
  <section class="hero" aria-labelledby="headline">
    <div class="aurora" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    <div class="grid-lines" aria-hidden="true"></div>
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <p class="eyebrow reveal"><span class="pulse-dot" aria-hidden="true"></span>The business platform</p>
        <h1 id="headline" class="reveal">
          <span class="line">Imagine it.</span>
          <span class="line">Build it.</span>
          <span class="line gradient-text">Make it yours.</span>
        </h1>
        <p class="lead reveal">Give your business a home. Bring your brand, your spaces and your bookings together.</p>
        <div class="actions reveal">
          <a class="btn btn-primary" href="#templates">Explore templates<?= platform_icon('arrow') ?></a>
          <a class="btn btn-ghost" href="coworking.php" target="_blank" rel="noopener noreferrer">Visit coworking →</a>
        </div>
        <ul class="hero-points reveal">
          <li><?= platform_icon('check') ?>Your own booking site</li>
          <li><?= platform_icon('check') ?>Requests in one workspace</li>
          <li><?= platform_icon('check') ?>Your colors, your style</li>
        </ul>
      </div>

      <div class="hero-art" data-parallax aria-hidden="true">
        <svg class="ribbon" viewBox="0 0 600 600"><defs><linearGradient id="ribbon-gradient" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f4b48a"/><stop offset=".55" stop-color="#eb9a6c"/><stop offset="1" stop-color="#7fb2db"/></linearGradient></defs>
          <path d="M60 380 C 120 120, 360 60, 470 190 S 420 520, 230 470 S 80 250, 300 210 S 560 330, 540 420"/></svg>
        <div class="float-card card-main" data-depth="12">
          <div class="mock-head"><span class="mock-dot"></span><span class="mock-dot"></span><span class="mock-dot"></span><b>Atelier Nord</b></div>
          <p class="mock-label">This week</p>
          <div class="mock-bars"><i style="--h:38%"></i><i style="--h:62%"></i><i style="--h:48%"></i><i style="--h:80%"></i><i style="--h:56%"></i><i style="--h:92%"></i><i style="--h:70%"></i></div>
          <div class="mock-rows">
            <div><span class="mock-avatar a1">SB</span><span>Meeting room · 10:00</span><em class="ok">Confirmed</em></div>
            <div><span class="mock-avatar a2">YA</span><span>Open space · 14:00</span><em class="wait">Pending</em></div>
          </div>
        </div>
        <div class="float-card chip chip-a" data-depth="28"><?= platform_icon('bell') ?>New request</div>
        <div class="float-card chip chip-b" data-depth="22"><?= platform_icon('star') ?>5.0 · “Perfect for our team”</div>
        <div class="float-card chip chip-c" data-depth="34"><?= platform_icon('tag') ?>WELCOME10 · −10 %</div>
        <div class="orb orb-1" data-depth="40"></div><div class="orb orb-2" data-depth="18"></div>
      </div>
    </div>
    <a class="scroll-hint" href="#templates" aria-label="Scroll to templates"><span></span></a>
  </section>

  <!-- Business types -->
  <div class="marquee" aria-label="Businesses you can build">
    <div class="marquee-track">
      <?php for ($copy = 0; $copy < 2; $copy++): ?>
        <ul <?= $copy ? 'aria-hidden="true"' : '' ?>><?php foreach ($marquee as $item): ?><li><?= auth_h($item) ?></li><?php endforeach; ?></ul>
      <?php endfor; ?>
    </div>
  </div>

  <!-- Templates -->
  <section id="templates" class="section" aria-labelledby="templates-title">
    <div class="wrap">
      <div class="section-title reveal"><p class="eyebrow">Templates</p><h2 id="templates-title">Choose your starting point.</h2><p>Sample content and prices are illustrative.</p></div>
      <div class="tabs reveal" role="tablist" aria-label="Business templates">
        <?php $first = true; foreach ($templates as $key => [$name, $status]): ?>
          <button type="button" role="tab" id="tab-<?= $key ?>" aria-controls="panel-<?= $key ?>" aria-selected="<?= $first ? 'true' : 'false' ?>" <?= $first ? '' : 'tabindex="-1"' ?>><?= $name ?> Studio<?php if ($status !== 'Available'): ?><small><?= $status ?></small><?php endif; ?></button>
        <?php $first = false; endforeach; ?>
        <span class="tab-indicator" aria-hidden="true"></span>
      </div>
      <div class="panels">
        <?php $first = true; foreach ($templates as $key => [$name, $status, $description]): ?>
          <article class="panel tone-<?= $key ?>" id="panel-<?= $key ?>" role="tabpanel" aria-labelledby="tab-<?= $key ?>" <?= $first ? '' : 'data-hidden' ?>>
            <div class="panel-copy">
              <span class="status <?= $status === 'Available' ? 'is-live' : '' ?>"><?= $status ?></span>
              <h3><?= $name ?> <em>Studio</em></h3>
              <p><?= $description ?></p>
              <?php if ($key === 'reservation'): ?><a class="btn btn-primary" href="coworking.php" target="_blank" rel="noopener noreferrer">Open coworking demo<?= platform_icon('arrow') ?></a><?php endif; ?>
              <?php if ($key === 'food'): ?><a class="btn btn-primary" href="modules/38-moroccan-food/order.php">Order Moroccan food<?= platform_icon('arrow') ?></a><?php endif; ?>
              <?php if ($key === 'commerce'): ?><a class="btn btn-primary" href="modules/00-services/index.php">See all services<?= platform_icon('arrow') ?></a><?php endif; ?>
            </div>
            <div class="devices" aria-hidden="true">
              <div class="laptop"><div class="screen">
                <div class="site-bar"><b><?= $key === 'food' ? 'Maison Safran' : ($key === 'commerce' ? 'Argan & Co' : 'Atelier Nord') ?></b><span></span><span></span><span></span></div>
                <div class="site-hero"><div><i class="t1"></i><i class="t2"></i><i class="btn-mock"></i></div><div class="site-photo"></div></div>
                <div class="site-cards"><i></i><i></i><i></i></div>
              </div></div>
              <div class="phone"><div class="screen"><div class="site-photo"></div><i class="t1"></i><i class="t2"></i><i class="btn-mock"></i></div></div>
            </div>
          </article>
        <?php $first = false; endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Studio -->
  <section id="studio" class="section studio" aria-labelledby="studio-title">
    <div class="wrap">
      <div class="section-title reveal"><p class="eyebrow">SYNKRA Studio</p><h2 id="studio-title">Try your visual identity.</h2><p>Changes stay in this preview.</p></div>
      <div class="workbench reveal">
        <form id="controls" class="controls" autocomplete="off">
          <label for="business-name">Business name</label><input id="business-name" maxlength="42" value="Atelier Nord">
          <label for="tagline">Tagline</label><input id="tagline" maxlength="85" value="Room for a different kind of work.">
          <fieldset><legend>Accent</legend><div class="swatches">
            <?php foreach (['Terracotta' => '#f4b48a', 'Chefchaouen' => '#7fb2db', 'Mint' => '#93d9ca', 'Sky' => '#cfe3f3'] as $color => $hex): ?>
              <label style="--swatch:<?= $hex ?>"><input type="radio" name="accent" aria-label="<?= $color ?>" value="<?= $hex ?>" <?= $color === 'Terracotta' ? 'checked' : '' ?>><span></span></label>
            <?php endforeach; ?></div></fieldset>
          <label for="style">Visual style</label>
          <select id="style"><option value="editorial">Editorial</option><option value="gallery">Gallery</option><option value="bold">Bold</option></select>
          <button class="btn btn-ghost btn-small" type="reset">Reset design ↺</button>
        </form>
        <div class="canvas-stage">
          <div class="device-picker" role="group" aria-label="Preview width">
            <button type="button" data-device="desktop" aria-pressed="true">Desktop</button><button type="button" data-device="mobile" aria-pressed="false">Mobile</button>
            <span class="picker-indicator" aria-hidden="true"></span>
          </div>
          <div class="mini" data-style="editorial" data-device="desktop" style="--accent:#f4b48a">
            <div class="mini-head"><b id="mini-name">Atelier Nord</b><span aria-hidden="true"><i></i><i></i><i></i></span></div>
            <div class="mini-layout">
              <div class="mini-copy"><h3 id="mini-tag">Room for a different kind of work.</h3><span class="mini-cta">Explore spaces ↗</span></div>
              <div class="mini-art"><i></i><i></i><i></i></div>
            </div>
            <div class="mini-cards"><span>Meeting room<b>150 MAD / h</b></span><span>Open space<b>80 MAD / day</b></span><span>Studio<b>220 MAD / h</b></span></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Features -->
  <section id="features" class="section" aria-labelledby="features-title">
    <div class="wrap">
      <div class="section-title reveal"><p class="eyebrow">Everything in one place</p><h2 id="features-title">Run your business, not your tools.</h2></div>
      <div class="bento">
        <?php foreach ($features as $index => [$icon, $title, $text, $size]): ?>
          <article class="bento-card tone-<?= $index % 4 ?> <?= $size ?> reveal" data-tilt>
            <span class="bento-icon"><?= platform_icon($icon) ?></span>
            <h3><?= auth_h($title) ?></h3><p><?= auth_h($text) ?></p>
            <?php if ($icon === 'chart'): ?><div class="bento-viz bars" aria-hidden="true"><i style="--h:30%"></i><i style="--h:52%"></i><i style="--h:44%"></i><i style="--h:70%"></i><i style="--h:58%"></i><i style="--h:86%"></i><i style="--h:64%"></i><i style="--h:95%"></i></div>
            <?php elseif ($icon === 'bell'): ?><div class="bento-viz timeline" aria-hidden="true"><span>24 h before · Email</span><span>2 h before · SMS</span><span>Reservation starts</span></div><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Workspace -->
  <section id="journey" class="section management" aria-labelledby="journey-title">
    <div class="wrap manage-grid">
      <div class="manage-intro reveal">
        <p class="eyebrow">Management</p><h2 id="journey-title">Inside your<br>workspace.</h2>
        <p>Explore the coworking workflow through illustrative examples.</p>
        <ol class="steps">
          <?php foreach ($journey as $i => [$title, $text]): ?><li><span><?= $i + 1 ?></span><div><b><?= $title ?></b><p><?= $text ?></p></div></li><?php endforeach; ?>
        </ol>
      </div>
      <div class="workflows reveal">
        <?php foreach ($workspace as $label => [$title, $description, $steps]): ?>
          <details name="workflow" <?= $label === 'Resources' ? 'open' : '' ?>>
            <summary><span><?= $label ?></span><small><?= $title ?></small></summary>
            <div class="workflow-view">
              <p><?= $description ?></p>
              <ol><?php foreach ($steps as $step): ?><li><?= $step ?></li><?php endforeach; ?></ol>
              <?php if ($label !== 'Analytics'): ?>
                <div class="workflow-example" hidden>
                  <?php if ($label === 'Resources'): ?>
                    <button type="button" data-outcome="Hidden from new reservations">Deactivate example room</button><button type="button" data-outcome="Available to request">Activate</button>
                  <?php elseif ($label === 'Reservations'): ?>
                    <button type="button" data-outcome="Sample request confirmed">Confirm example</button><button type="button" data-outcome="Sample request refused">Refuse example</button>
                  <?php elseif ($label === 'Business settings'): ?>
                    <button type="button" data-outcome="Monday closed">Close Monday</button><button type="button" data-outcome="Monday open · 08:00–20:00">Restore hours</button>
                  <?php else: ?>
                    <button type="button" data-outcome="Sample request pending owner review">Try a request</button>
                  <?php endif; ?>
                  <output aria-live="polite"></output>
                </div>
              <?php endif; ?>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Closing -->
  <section class="closing" id="start" aria-labelledby="closing-title">
    <div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="wrap reveal">
      <span class="closing-mark" aria-hidden="true"><img src="assets/platform/brand/ribbon.svg" alt="" width="58" height="61" onerror="this.remove()"></span>
      <h2 id="closing-title">Your next step <span class="gradient-text">starts here.</span></h2>
      <p>Continue to your professional workspace or enroll to create and manage your business.</p>
      <div class="actions"><a class="btn btn-primary btn-large" href="<?= auth_h($platformBuildUrl) ?>">Start building<?= platform_icon('arrow') ?></a><a class="btn btn-ghost btn-large" href="coworking.php" target="_blank" rel="noopener noreferrer">Explore coworking →</a></div>
    </div>
  </section>
</main>

<footer class="site-foot">
  <div class="wrap foot-grid">
    <div><a class="brand" href="platform.php#main" aria-label="Synkra home"><?php platform_brand(); ?></a><p>Imagine it. Build it. Make it yours.</p></div>
    <nav aria-label="Footer"><a href="#templates">Templates</a><a href="#studio">Studio</a><a href="#features">Features</a><a href="#journey">Workspace</a><a href="modules/00-services/index.php">All services</a><a href="legal/terms.php">Terms</a><a href="legal/privacy.php">Privacy</a><a href="legal/notice.php">Legal notice</a></nav>
    <div><?php if ($platformUser): ?><a class="btn btn-ghost btn-small" href="account.php?theme=platform">Manage account ↗</a><?php else: ?><a class="btn btn-ghost btn-small" href="login.php?theme=platform&amp;next=platform">Account sign in ↗</a><?php endif; ?></div>
  </div>
</footer>
<?php $assistantContext = 'platform'; $assistantBusinessPublicId = ''; $assistantBusinessName = ''; $assistantAccent = '#ee9f72'; $assistantCsrf = auth_csrf_token(); require __DIR__ . '/templates/assistant-widget.php'; ?>
</body>
</html>
