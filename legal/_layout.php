<?php
declare(strict_types=1);

/**
 * Pages légales de SYNKRA : mise en page commune.
 * Ces pages ne chargent pas le backend : elles restent lisibles même si la base est en panne.
 *
 * ⚠️ À COMPLÉTER avant la mise en ligne : remplacez les valeurs de LEGAL_INFO
 * par les vraies informations de votre société.
 */

const LEGAL_INFO = [
    'name' => 'SYNKRA',
    'company' => '[Raison sociale et forme juridique]',
    'address' => '[Adresse du siège]',
    'register' => '[RC / ICE / numéro d’immatriculation]',
    'email' => 'synkra7@gmail.com',
    'host' => '[Nom et adresse de l’hébergeur]',
    'cndp' => '[Numéro de déclaration ou d’autorisation CNDP]',
    'updated' => '16 décembre 2026',
];

const LEGAL_PAGES = [
    'terms.php' => 'Conditions d’utilisation',
    'privacy.php' => 'Politique de confidentialité',
    'cookies.php' => 'Cookies',
    'notice.php' => 'Mentions légales',
];

function legal_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function legal_info(string $key): string
{
    return legal_h(LEGAL_INFO[$key] ?? '');
}

function legal_start(string $title): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self'; img-src 'self' data:; frame-ancestors 'none'");
    $current = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    ?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= legal_h($title) ?> | SYNKRA</title>
  <link rel="stylesheet" href="../css/legal.css?v=chaouen4">
</head>
<body>
  <header class="legal-top">
    <a class="legal-brand" href="../platform.php">SYNKRA</a>
    <nav aria-label="Pages légales">
      <?php foreach (LEGAL_PAGES as $file => $label): ?>
        <a href="<?= legal_h($file) ?>"<?= $file === $current ? ' aria-current="page"' : '' ?>><?= legal_h($label) ?></a>
      <?php endforeach; ?>
    </nav>
  </header>
  <main class="legal-page">
    <h1><?= legal_h($title) ?></h1>
    <p class="legal-updated">Dernière mise à jour : <?= legal_info('updated') ?></p>
<?php
}

function legal_end(): void
{
    ?>
  </main>
  <footer class="legal-foot">© <?= date('Y') ?> <?= legal_info('name') ?> · Une question ? <a href="mailto:<?= legal_info('email') ?>"><?= legal_info('email') ?></a></footer>
</body>
</html>
<?php
}
