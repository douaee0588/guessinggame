<?php
declare(strict_types=1);

/**
 * En-tête et pied communs des pages professionnelles (création, documents, espace pro).
 * La langue est celle choisie sur le site (cookie synkra_lang) : français, anglais ou arabe.
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/i18n.php';

/** Texte traduit et protégé pour le HTML. */
function te(string $fr, string|int|float ...$values): string
{
    return auth_h($values === [] ? t($fr) : sprintf(t($fr), ...$values));
}

/** Flèche « suite » dans le sens de lecture. */
function pro_arrow(bool $back = false): string
{
    return '<span aria-hidden="true">' . (($back xor synkra_dir() === 'rtl') ? '←' : '→') . '</span>';
}

/** @param list<string> $css @param list<string> $js */
function pro_page_start(string $title, string $bodyClass = '', array $css = [], array $js = []): void
{
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!doctype html>
<html lang="<?= synkra_lang() ?>" dir="<?= synkra_dir() ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#ffffff"><meta name="robots" content="noindex,nofollow">
  <title><?= te($title) ?> | SYNKRA</title><link rel="icon" href="assets/platform/brand/logo-3d-128.png">
  <?php foreach (array_merge(['css/professional-workspace.css?v=pro2', 'css/pro-workspace-light.css?v=pro2'], $css, ['css/pro-space.css?v=shop1']) as $file): ?><link rel="stylesheet" href="<?= auth_h($file) ?>"><?php endforeach; ?>
  <?php foreach ($js as $file): ?><script defer src="<?= auth_h($file) ?>"></script><?php endforeach; ?>
</head>
<body class="professional-page workspace-light <?= auth_h($bodyClass) ?>">
  <header class="professional-header">
    <a class="professional-brand" href="platform.php" aria-label="SYNKRA"><img src="assets/platform/brand/logo-3d-128.png" alt=""><span class="workspace-wordmark">SYNKRA</span></a>
    <div class="professional-header-actions">
      <?= synkra_lang_switch() ?>
      <a href="professional-workspace.php"><?= te('Espace pro') ?></a>
      <a href="account.php?theme=platform"><?= te('Mon compte') ?></a>
      <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= auth_h(auth_csrf_token()) ?>"><input type="hidden" name="return_to" value="platform"><button class="logout-link" type="submit"><?= te('Se déconnecter') ?></button></form>
    </div>
  </header>
<?php
}

function pro_page_end(): void
{
    ?>
  <footer class="professional-footer"><span>SYNKRA · <?= te('Imaginez · Créez · Grandissez') ?></span></footer>
</body>
</html>
<?php
}

/**
 * Étapes de création d'une entreprise, avec liens vers les étapes déjà ouvertes.
 * $current : studio | details | documents | page | send
 */
function pro_creation_steps(string $current, string $publicId = '', array $done = []): void
{
    $id = rawurlencode($publicId);
    $steps = [
        'studio' => ['Mon métier', $publicId !== '' ? "business-onboarding.php?draft={$id}&step=template" : ''],
        'details' => ['Informations', $publicId !== '' ? "business-onboarding.php?draft={$id}&step=details" : ''],
        'documents' => ['Documents légaux', $publicId !== '' ? "business-verification.php?business={$id}#documents" : ''],
        'page' => ['Ma page', $publicId !== '' ? "business-customization.php?business={$id}" : ''],
        'send' => ['Envoi', $publicId !== '' ? "business-verification.php?business={$id}#envoi" : ''],
    ];
    echo '<nav class="onboarding-progress pro-steps" aria-label="' . te('Étapes de création') . '"><ol>';
    $n = 0;
    foreach ($steps as $key => [$label, $href]) {
        $n++;
        $isDone = in_array($key, $done, true) && $key !== $current;
        $inner = '<span>' . ($isDone ? '✓' : $n) . '</span><b>' . te($label) . '</b>';
        echo '<li class="' . ($key === $current ? 'is-active' : ($isDone ? 'is-complete' : '')) . '"' . ($key === $current ? ' aria-current="step"' : '') . '>'
            . ($href !== '' && $key !== $current || $key === 'page' ? '<a href="' . auth_h($href) . '">' . $inner . '</a>' : $inner) . '</li>';
    }
    echo '</ol></nav>';
}

/** Date lisible dans la langue choisie : « mar. 22 déc. », avec l'heure si besoin. */
function pro_date(DateTimeInterface $date, bool $withTime = false): string
{
    $days = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    $months = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return t($days[(int)$date->format('w')]) . ' ' . $date->format('j') . ' ' . t($months[(int)$date->format('n')]) . ($withTime ? ' · ' . $date->format('H:i') : '');
}

function pro_money(float $amount): string
{
    return number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2, ',', ' ') . ' MAD';
}
