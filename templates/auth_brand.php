<?php
/**
 * Colonne de gauche des pages de connexion : le logo SYNKRA et sa phrase,
 * qui passe de l'anglais au français puis à la darija (js/auth-brand.js).
 * Pour changer la phrase, modifiez les trois lignes ci-dessous.
 */
$authBrandLines = [
    ['en', 'ltr', ['Imagine it.', 'Build it.', 'Make it yours.']],
    ['fr', 'ltr', ['Imagine-le.', 'Construis-le.', 'Fais-le tien.']],
    ['ar-MA', 'rtl', ['تخيّلها.', 'بنيها.', 'ردّها ديالك.']],
];
?>
<div class="auth-brand" data-auth-brand>
  <div class="auth-brand-logo">
    <picture>
      <source media="(prefers-reduced-motion: reduce)" srcset="assets/platform/brand/logo-3d.webp">
      <img class="auth-brand-ribbon" src="assets/platform/brand/logo-3d-360.webp" alt="" width="260" height="260">
    </picture>
    <span class="auth-brand-word">SYNKRA</span>
  </div>
  <p class="auth-brand-phrase" aria-live="off">
    <?php foreach ($authBrandLines as $i => [$lang, $dir, $words]): ?>
      <span class="auth-brand-line<?= $i === 0 ? ' is-active' : '' ?>" lang="<?= $lang ?>" dir="<?= $dir ?>"<?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
        <?php foreach ($words as $w => $word): ?><span class="auth-brand-chunk" style="--i:<?= $w ?>"><?= htmlspecialchars($word, ENT_QUOTES) ?></span> <?php endforeach; ?>
      </span>
    <?php endforeach; ?>
  </p>
</div>
