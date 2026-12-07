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
    'commerce' => ['Commerce', 'Coming soon', 'Explore a storefront concept built around product photography, collections and discovery.'],
    'food' => ['Food', 'Coming soon', 'Explore a menu concept that gives seasonal dishes and a restaurant’s identity room to shine.'],
];
$workspace = [
    'Resources' => ['Catalogue', 'Set prices, capacity and availability for each workspace.', ['Meeting room', 'Hourly pricing', 'Active']],
    'Reservations' => ['Request review', 'Review pending requests and confirm or refuse them from the professional dashboard.', ['Pending request', 'Review details', 'Confirm or refuse']],
    'Business settings' => ['Weekly hours', 'Set opening and closing times, or mark a weekday as closed.', ['Monday', 'Opens 08:00', 'Closes 20:00']],
    'Customer experience' => ['Booking journey', 'Clients explore spaces, choose a date and review their requests in their account.', ['Choose a space', 'Request a time', 'View reservation']],
    'Future analytics' => ['Planned', 'Reporting is a future platform feature. This preview contains no business metrics.', ['Analytics', 'Planned']],
];
function platform_brand(): void { ?>
<img src="assets/platform/brand/ribbon.svg" alt=""><img src="assets/platform/brand/wordmark.svg" alt="">
<?php } ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#080710">
<title>SYNKRA — Imagine it. Build it. Make it yours.</title>
<meta name="description" content="Explore SYNKRA’s business templates, try your visual identity and discover the coworking reservation experience.">
<link rel="preload" as="image" href="assets/platform/templates/reservation-preview.webp"><link rel="preload" as="image" href="assets/platform/templates/commerce-preview.webp"><link rel="preload" as="image" href="assets/platform/templates/food-preview.webp"><link rel="icon" href="assets/platform/brand/ribbon.svg"><link rel="stylesheet" href="css/platform.css">
<link rel="stylesheet" href="css/assistant.css"><script defer src="assets/platform/vendor/gsap.min.js"></script><script defer src="assets/platform/vendor/ScrollTrigger.min.js"></script>
<script defer src="js/platform.js"></script><script defer src="js/assistant.js"></script>
<script>
(()=>{try{const root=document.documentElement;if(sessionStorage.getItem('synkraIntroSeen')==='1'||matchMedia('(prefers-reduced-motion: reduce)').matches)return;root.classList.add('intro-pending');window.__synkraIntroFailSafe=setTimeout(()=>{if(!root.classList.contains('intro-pending'))return;root.classList.remove('intro-pending');document.body?.classList.remove('intro-running');try{sessionStorage.setItem('synkraIntroSeen','1')}catch{};document.querySelectorAll('header.site-head,main#main,footer').forEach(el=>{el.inert=false;el.style.removeProperty('visibility');el.style.removeProperty('clip-path')});document.getElementById('brand-intro')?.remove()},3500)}catch{}})();
</script></head><body><div class="ambient-light" aria-hidden="true"></div><section class="brand-intro" id="brand-intro" role="dialog" aria-modal="true" aria-labelledby="intro-title"><div class="brand-intro__wash"></div><div class="brand-intro__light"></div><h1 class="sr-only" id="intro-title">Welcome to SYNKRA</h1><div class="brand-intro__lockup"><img id="intro-ribbon" class="intro-ribbon" src="assets/platform/brand/ribbon.svg" alt=""><img id="intro-wordmark" class="intro-wordmark" src="assets/platform/brand/wordmark.svg" alt=""></div><button id="intro-skip" class="brand-intro__skip" type="button">Skip introduction</button></section><a class="skip" href="#main">Skip to content</a>
<header class="site-head"><a class="brand" href="platform.php#main" aria-label="Synkra home"><?php platform_brand(); ?></a>
<nav aria-label="Main navigation"><a href="#templates">Templates</a><a href="#studio">Studio</a><a href="#journey">Management</a></nav><div class="head-actions"><?php if ($platformUser): ?><details class="platform-account-menu"><summary><?= auth_h((string)$platformUser['first_name']) ?>’s account</summary><div class="platform-account-menu__links"><?php foreach ($platformNavLinks as [$label,$href]): ?><a href="<?= auth_h($href) ?>"><?= auth_h($label) ?></a><?php endforeach; ?><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button type="submit">Sign out</button></form></div></details><?php else: ?><a href="login.php?theme=platform&amp;next=platform">Sign in</a><?php endif; ?><a class="pill" href="<?= auth_h($platformBuildUrl) ?>"><?= $platformUser && $platformCanUseWorkspace ? 'Professional Workspace' : ($platformUser ? 'Become a professional' : 'Get started') ?> ↗</a></div></header>
<main id="main"><div id="sequence"><section class="frame" aria-labelledby="headline"><div class="copy"><p class="eyebrow">The business platform</p><h1 id="headline">Imagine it.<br>Build it.<br><em>Make it yours.</em></h1><p class="description">Give your business a home. Bring your brand, your spaces and your bookings together.</p><div class="actions"><a class="primary" href="#templates">Explore templates <span>↗</span></a><a href="coworking.php" target="_blank" rel="noopener noreferrer">Visit coworking <span>→</span></a></div></div>
<div class="art" id="art"><canvas aria-hidden="true"></canvas><img id="fallback" src="assets/platform/hero/synkra-hero.webp" alt="Three floating modules encircled by a folded violet ribbon"><img class="loading-mark" src="assets/platform/brand/ribbon.svg" alt="" hidden></div>
<div class="score" aria-hidden="true"><span id="chapter">Imagine</span><div class="track"><i></i></div><span>Scroll ↓</span></div></section></div><section id="templates" class="gallery section"><div class="wrap">
<div class="section-title"><div><p class="eyebrow">Templates</p><h2>Choose your starting point.</h2></div>
<div class="steppers" hidden><button type="button" id="previous" aria-label="Previous template">←</button><button type="button" id="next" aria-label="Next template">→</button></div></div>
<div class="tabs" aria-label="Business templates"><?php foreach($templates as $key => [$name]): ?><a id="tab-<?= $key ?>" href="#panel-<?= $key ?>"><?= $name ?> Studio</a><?php endforeach; ?></div><div class="slide-stage"><?php foreach($templates as $key => [$name,$status,$description]): ?>
<article class="slide" id="panel-<?= $key ?>" data-tone="<?= $key ?>">
<div class="slide-copy"><span class="status"><?= $status ?></span><h3><?= $name ?><br><em>Studio</em></h3><p><?= $description ?></p>
<?php if ($key === 'reservation'): ?><a class="text-link" href="coworking.php" target="_blank" rel="noopener noreferrer">Open coworking demo ↗</a><?php endif; ?></div>
<figure><div class="device-art"><img width="1672" height="941" loading="lazy" src="assets/platform/templates/<?= $key ?>-preview.webp" alt="<?= $name ?> design concept shown on a laptop and smartphone"></div><figcaption>Design concept · Sample content and prices are illustrative.</figcaption></figure></article>
<?php endforeach; ?></div></div></section><section id="studio" class="section studio"><div class="wrap"><div class="section-title"><div><p class="eyebrow">SYNKRA Studio</p><h2>Try your visual identity.</h2></div><p>Changes stay in this preview.</p></div>
<div class="workbench"><form id="controls" autocomplete="off"><label for="business-name">Business name</label><input id="business-name" maxlength="42" value="Atelier Nord">
<label for="tagline">Tagline</label><input id="tagline" maxlength="85" value="Room for a different kind of work.">
<fieldset><legend>Accent</legend><div class="swatches"><?php foreach(['Lilac'=>'#c9adff','Apricot'=>'#f4b69a','Mint'=>'#93d9ca','Sky'=>'#accdf7'] as $color=>$hex): ?><label style="--swatch:<?= $hex ?>"><input type="radio" name="accent" aria-label="<?= $color ?>" value="<?= $hex ?>" <?= $color==='Lilac'?'checked':'' ?>><span></span></label><?php endforeach; ?></div></fieldset>
<label for="style">Visual style</label><select id="style"><option value="editorial">Editorial</option><option value="gallery">Gallery</option><option value="bold">Bold</option></select><button class="reset" type="reset">Reset design ↺</button></form>
<div class="canvas-stage"><div class="device-picker" aria-label="Preview width"><button type="button" data-device="desktop" aria-pressed="true">Desktop</button><button type="button" data-device="mobile" aria-pressed="false">Mobile</button></div>
<div class="mini" data-style="editorial" data-device="desktop"><div class="mini-head"><b id="mini-name">Atelier Nord</b><span aria-hidden="true">☰</span></div><div class="mini-layout"><div class="mini-copy"><h3 id="mini-tag">Room for a different kind of work.</h3><span>Explore spaces ↗</span></div><img src="assets/images/coworking-library.webp" loading="lazy" alt="A sunlit coworking space"></div></div></div></div></div></section>
<section class="management section" id="journey"><div class="wrap manage-grid"><div><p class="eyebrow">Management</p><h2>Inside your<br>workspace.</h2><p>Explore the coworking workflow through illustrative examples.</p></div><div class="workflows">
<?php foreach($workspace as $label=>[$title,$description,$steps]): ?><details name="workflow" <?= $label==='Resources'?'open':'' ?>><summary><?= $label ?></summary><div class="workflow-view"><small><?= $title ?></small><p><?= $description ?></p><ol><?php foreach($steps as $step): ?><li><?= $step ?></li><?php endforeach; ?></ol>
<?php if($label !== 'Future analytics'): ?>
<div class="workflow-example" hidden>
<?php if($label === 'Resources'): ?>
<button type="button" data-outcome="Hidden from new reservations">Deactivate example room</button><button type="button" data-outcome="Available to request">Activate</button>
<?php elseif($label === 'Reservations'): ?>
<button type="button" data-outcome="Sample request confirmed">Confirm example</button><button type="button" data-outcome="Sample request refused">Refuse example</button>
<?php elseif($label === 'Business settings'): ?>
<button type="button" data-outcome="Monday closed">Close Monday</button><button type="button" data-outcome="Monday open · 08:00–20:00">Restore hours</button>
<?php else: ?>
<button type="button" data-outcome="Sample request pending owner review">Try a request</button>
<?php endif; ?>
<output aria-live="polite"></output></div><?php endif; ?>
</div></details><?php endforeach; ?></div></div></section>
<section class="closing section" id="start"><div class="wrap"><img src="assets/platform/brand/ribbon.svg" alt="" width="58" height="61"><h2>Your next step starts here.</h2><p>Continue to your professional workspace or enroll to create and manage your business.</p><div class="actions"><a class="primary" href="<?= auth_h($platformBuildUrl) ?>">Start building ↗</a><a href="coworking.php" target="_blank" rel="noopener noreferrer">Explore coworking →</a></div></div></section></main>
<footer><a class="brand" href="platform.php#main" aria-label="Synkra home"><?php platform_brand(); ?></a><?php if ($platformUser): ?><a href="account.php?theme=platform">Manage account ↗</a><?php else: ?><a href="login.php?theme=platform&amp;next=platform">Account sign in ↗</a><?php endif; ?></footer>
<dialog id="onboarding" aria-labelledby="dialog-title"><form method="dialog"><button aria-label="Close">×</button></form><img src="assets/platform/brand/ribbon.svg" width="42" alt=""><h2 id="dialog-title">Explore coworking</h2><p>Start building to create and manage a business, or open the coworking demo to explore its reservation experience.</p><a class="primary" href="coworking.php" target="_blank" rel="noopener noreferrer">Open coworking demo ↗</a></dialog><output id="diagnostics" hidden></output><?php $assistantContext='platform'; $assistantBusinessPublicId=''; $assistantBusinessName=''; $assistantAccent='#ad91f4'; $assistantCsrf=auth_csrf_token(); require __DIR__ . '/templates/assistant-widget.php'; ?></body></html>
