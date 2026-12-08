<?php
declare(strict_types=1);

/**
 * Mise en page commune des pages de modules (espace pro et espace client).
 * Réutilise css/style.css du site, plus modules/_core/module.css.
 */

/**
 * @param array{
 *   area?: 'pro'|'client',
 *   business?: ?array,
 *   businesses?: list<array>,
 *   subtitle?: string,
 *   styles?: list<string>  feuilles de style en plus, chemins depuis la racine du site
 * } $options
 */
function module_page_start(string $title, array $options = []): void
{
    $area = $options['area'] ?? 'pro';
    $business = $options['business'] ?? null;
    $businesses = $options['businesses'] ?? [];
    $user = auth_user();

    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("X-Frame-Options: DENY");
    ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= module_h($title) ?> · SYNKRA</title>
  <link rel="icon" href="<?= module_h(module_url('assets/platform/brand/ribbon.svg')) ?>">
  <link rel="stylesheet" href="<?= module_h(module_url('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= module_h(module_url('modules/_core/module.css')) ?>">
  <?php foreach ($options['styles'] ?? [] as $style): ?><link rel="stylesheet" href="<?= module_h(module_url($style)) ?>"><?php endforeach; ?>
</head>
<body class="module-page module-area-<?= module_h($area) ?>">
<a class="module-skip" href="#module-main">Aller au contenu</a>
<header class="module-head">
  <a class="module-brand" href="<?= module_h(module_url('platform.php')) ?>">SYNKRA</a>
  <nav class="module-nav" aria-label="Navigation principale">
    <?php foreach (module_nav_links($area, $business) as [$label, $href, $badge]): ?>
      <a href="<?= module_h($href) ?>"><?= module_h($label) ?><?php if ($badge > 0): ?> <span class="module-badge" aria-label="<?= (int)$badge ?> non lues"><?= (int)$badge ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($user): ?><span class="module-user"><?= module_h((string)$user['first_name']) ?></span><?php endif; ?>
</header>
<main id="module-main" class="module-main">
  <div class="module-title">
    <div>
      <?php if ($business): ?><p class="module-eyebrow"><?= module_h($business['display_name']) ?></p><?php endif; ?>
      <h1><?= module_h($title) ?></h1>
      <?php if (!empty($options['subtitle'])): ?><p class="module-subtitle"><?= module_h($options['subtitle']) ?></p><?php endif; ?>
    </div>
    <?php if (count($businesses) > 1): ?>
      <form method="get" class="module-business-picker">
        <label for="module-business">Entreprise</label>
        <select id="module-business" name="business" onchange="this.form.submit()">
          <?php if (!$business): ?><option value="">Choisir…</option><?php endif; ?>
          <?php foreach ($businesses as $item): ?>
            <option value="<?= module_h($item['public_id']) ?>" <?= $business && $business['id'] === $item['id'] ? 'selected' : '' ?>><?= module_h($item['display_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button type="submit">Afficher</button></noscript>
      </form>
    <?php endif; ?>
  </div>
  <?php foreach (module_take_flashes() as $flash): ?>
    <div class="module-flash module-flash-<?= module_h($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= module_h($flash['message']) ?></div>
  <?php endforeach;
}

function module_page_end(): void
{
    ?>
</main>
<footer class="module-foot"><a href="<?= module_h(module_url('platform.php')) ?>">SYNKRA</a></footer>
</body>
</html>
<?php
}

/** Liens du menu ; seuls les modules réellement présents sont affichés. @return list<array{0:string,1:string,2:int}> */
function module_nav_links(string $area, ?array $business): array
{
    $query = $business ? ['business' => $business['public_id']] : [];
    $links = [];
    $add = static function (string $module, string $page, string $label, array $q = [], int $badge = 0) use (&$links): void {
        if (is_file(SYNKRA_ROOT . '/modules/' . $module . '/' . $page)) $links[] = [$label, module_link($module, $page, $q), $badge];
    };
    if ($area === 'pro') {
        $links[] = ['Espace pro', module_url('professional-workspace.php'), 0];
        $add('36-analytics', 'dashboard.php', 'Statistiques', $query);
        $add('21-crm', 'customers.php', 'Clients', $query);
        $add('14-reviews', 'manage.php', 'Avis', $query);
        $add('12-promo-codes', 'manage.php', 'Codes promo', $query);
        $add('20-notifications', 'reminders.php', 'Rappels', $query);
    } else {
        $links[] = ['Mon compte', module_url('account.php?theme=platform'), 0];
        $links[] = ['Mes réservations', module_url('reservations.php?theme=platform'), 0];
        $add('15-favorites', 'index.php', 'Favoris');
        $add('14-reviews', 'mine.php', 'Mes avis');
    }
    $unread = 0;
    if (function_exists('notifications_unread_count') && ($user = auth_user())) {
        try { $unread = notifications_unread_count(auth_db(), (int)$user['id']); } catch (Throwable) { $unread = 0; }
    }
    $add('20-notifications', 'index.php', 'Notifications', [], $unread);
    return $links;
}

/** Pagination simple « Précédent / Suivant ». */
function module_pagination(int $page, int $totalItems, int $perPage, array $query = []): void
{
    $pages = max(1, (int)ceil($totalItems / $perPage));
    if ($pages <= 1) return;
    echo '<nav class="module-pagination" aria-label="Pagination">';
    if ($page > 1) echo '<a href="?' . module_h(http_build_query($query + ['page' => $page - 1])) . '">← Précédent</a>';
    echo '<span>Page ' . $page . ' sur ' . $pages . '</span>';
    if ($page < $pages) echo '<a href="?' . module_h(http_build_query($query + ['page' => $page + 1])) . '">Suivant →</a>';
    echo '</nav>';
}

/** Champs cachés communs à tous les formulaires POST des modules. */
function module_form_tokens(?array $business = null): string
{
    $html = '<input type="hidden" name="csrf" value="' . module_h(auth_csrf_token()) . '">';
    if ($business) $html .= '<input type="hidden" name="business_public_id" value="' . module_h($business['public_id']) . '">';
    return $html;
}

/** Affiche des étoiles accessibles pour une note de 0 à 5. */
function module_stars(float $rating): string
{
    $full = (int)round($rating);
    return '<span class="module-stars" role="img" aria-label="' . module_h(number_format($rating, 1, ',', '')) . ' sur 5">'
        . str_repeat('★', $full) . '<span class="module-stars-off">' . str_repeat('★', 5 - $full) . '</span></span>';
}
