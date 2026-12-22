<?php
declare(strict_types=1);

/**
 * Parties communes des pages publiques SYNKRA :
 *   platform.php    → interface client (tous les services)
 *   entreprises.php → interface entreprise (créer son business)
 * L'administration n'apparaît que dans le menu d'un compte administrateur.
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/i18n.php';

/** « mine » : entreprises déjà créées par la personne connectée (nom, statut, métier). @return array{user:?array, links:list<array{0:string,1:string}>, pro:bool, build:string, mine:list<array>} */
function platform_page_context(): array
{
    auth_start_session();
    $user = auth_user();
    $links = [];
    $pro = false;
    $mine = [];
    $build = 'login.php?theme=platform&mode=signup&next=build';
    if ($user) {
        try {
            $db = auth_db();
            $pro = auth_user_can_access_professional($db, (int)$user['id']);
            if (auth_user_has_role('client')) {
                $links[] = ['Tous les services', 'modules/00-services/index.php'];
                $links[] = ['Mes réservations', 'reservations.php?theme=platform'];
                $links[] = ['Mon compte', 'account.php?theme=platform'];
                if (!$pro) $links[] = ['Devenir professionnel', 'professional-enrollment.php'];
            }
            if ($pro) {
                $query = $db->prepare('SELECT b.public_id, b.display_name, b.city, b.verification_status, b.operational_status, ps.published_at, t.name AS category
                    FROM businesses b INNER JOIN business_types t ON t.id=b.business_type_id LEFT JOIN business_published_sites ps ON ps.business_id=b.id WHERE b.owner_user_id=? AND b.operational_status<>\'archived\' ORDER BY b.updated_at DESC, b.id DESC');
                $query->execute([(int)$user['id']]);
                $mine = $query->fetchAll(PDO::FETCH_ASSOC);
                $links[] = ['Espace professionnel', 'professional-workspace.php'];
                if (auth_user_has_role('business_owner')) $links[] = ['Mes entreprises', 'professional-workspace.php#businesses-title'];
            }
            if (auth_user_has_role('synkra_admin')) $links[] = ['Administration SYNKRA', 'admin/index.php'];
            $build = $pro ? 'professional-workspace.php' : 'professional-enrollment.php';
        } catch (Throwable $e) {
            error_log('SYNKRA professional entry lookup failed: ' . $e->getMessage());
            $build = 'professional-enrollment.php';
        }
    }
    return ['user' => $user, 'links' => $links, 'pro' => $pro, 'build' => $build, 'mine' => $mine];
}

function platform_arrow(): string
{
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
}

/** Petites icônes au trait (24×24). */
function platform_icon(string $name): string
{
    $paths = [
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'card' => '<rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M7 15h4"/>',
        'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'smile' => '<circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>',
        'palette' => '<path d="M12 3a9 9 0 1 0 0 18c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1.1.9-2 2-2h2.4A4.6 4.6 0 0 0 22 9.8C22 5.9 17.5 3 12 3z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="15" cy="7" r="1"/>',
        'send' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['check']) . '</svg>';
}

function platform_brand(): string
{
    return '<span class="brand-mark"><img src="assets/platform/brand/logo-3d-128.png" alt="" width="40" height="40"></span><span class="brand-word">SYNKRA</span>';
}

/**
 * @param list<array{0:string,1:string}> $nav liens de la page
 * @param array{0:string,1:string} $switch lien vers l'autre interface
 */
function platform_page_header(array $ctx, string $title, string $description, array $nav, array $switch, string $cta, string $ctaHref, string $css = 'home4'): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    ?>
<!doctype html>
<html lang="<?= synkra_lang() ?>" dir="<?= synkra_dir() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title><?= auth_h(t($title)) ?></title>
<meta name="description" content="<?= auth_h(t($description)) ?>">
<link rel="icon" href="assets/platform/brand/logo-3d-128.png">
<link rel="stylesheet" href="css/synkra-platform.css?v=<?= auth_h($css) ?>">
<link rel="stylesheet" href="css/refonte.css?v=1"><link rel="stylesheet" href="css/refonte-public.css?v=1">
<link rel="stylesheet" href="css/assistant.css?v=ia1">
<script defer src="js/synkra-platform.js?v=<?= auth_h($css) ?>"></script>
<script defer src="js/assistant.js?v=ia2"></script>
</head>
<body>
<a class="skip" href="#main"><?= auth_h(t('Aller au contenu')) ?></a>
<header class="site-head">
  <a class="brand" href="platform.php" aria-label="SYNKRA"><?= platform_brand() ?></a>
  <nav class="site-nav" aria-label="Navigation principale">
    <?php foreach ($nav as [$label, $href]): ?><a href="<?= auth_h($href) ?>"><?= auth_h(t($label)) ?></a><?php endforeach; ?>
  </nav>
  <div class="head-actions">
    <?= synkra_lang_switch() ?>
    <a class="link link-switch" href="<?= auth_h($switch[1]) ?>"><?= auth_h(t($switch[0])) ?></a>
    <?php if ($ctx['user']): ?>
      <details class="account-menu">
        <summary><span class="avatar" aria-hidden="true"><?= auth_h(mb_strtoupper(mb_substr((string)$ctx['user']['first_name'], 0, 1))) ?></span><?= auth_h((string)$ctx['user']['first_name']) ?></summary>
        <div class="account-menu__links">
          <?php foreach ($ctx['links'] as [$label, $href]): ?><a href="<?= auth_h($href) ?>"><?= auth_h(t($label)) ?></a><?php endforeach; ?>
          <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button type="submit"><?= auth_h(t('Se déconnecter')) ?></button></form>
        </div>
      </details>
    <?php else: ?>
      <a class="link" href="login.php?theme=platform&amp;next=platform"><?= auth_h(t('Se connecter')) ?></a>
    <?php endif; ?>
    <a class="btn btn-primary btn-small" href="<?= auth_h($ctaHref) ?>"><?= auth_h(t($cta)) ?></a>
  </div>
</header>
<?php
}

function platform_page_footer(array $ctx): void
{
    // Les visites de l'accueil lancent aussi les rappels de la veille.
    if (is_file(dirname(__DIR__) . '/modules/20-notifications/day_before.php')) {
        require_once dirname(__DIR__) . '/modules/_core/bootstrap.php';
        day_before_on_visit();
    }
    ?>
<footer class="site-foot">
  <div class="wrap foot-grid">
    <div><a class="brand" href="platform.php" aria-label="SYNKRA, accueil"><?= platform_brand() ?></a><p><?= auth_h(t('Réservez, commandez, louez. Ou créez votre business en ligne.')) ?></p><p><a href="mailto:synkra7@gmail.com">synkra7@gmail.com</a></p></div>
    <nav aria-label="<?= auth_h(t('Pied de page')) ?>"><?php foreach ([['platform.php','Pour les clients'],['entreprises.php','Pour les entreprises'],['modules/00-services/index.php','Tous les services'],['legal/terms.php','Conditions'],['legal/privacy.php','Confidentialité'],['legal/notice.php','Mentions légales']] as [$h, $l]): ?><a href="<?= $h ?>"><?= auth_h(t($l)) ?></a><?php endforeach; ?></nav>
    <div><?php if ($ctx['user']): ?><a class="btn btn-ghost btn-small" href="account.php?theme=platform"><?= auth_h(t('Mon compte')) ?></a><?php else: ?><a class="btn btn-ghost btn-small" href="login.php?theme=platform&amp;next=platform"><?= auth_h(t('Se connecter')) ?></a><?php endif; ?></div>
  </div>
</footer>
<?php $assistantContext = 'platform'; $assistantBusinessPublicId = ''; $assistantBusinessName = ''; $assistantAccent = '#c4673f'; $assistantCsrf = auth_csrf_token(); require dirname(__DIR__) . '/templates/assistant-widget.php'; ?>
</body>
</html>
<?php
}
