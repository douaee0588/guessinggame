<?php
/*
 * SYNKRA — Assistant intégré (bulle flottante).
 * Variables attendues, définies par la page qui l'inclut :
 *   $assistantContext           'platform' ou 'owner'
 *   $assistantBusinessOptions   (facultatif) entreprises du propriétaire [public_id, display_name]
 *   $assistantBusinessPublicId  entreprise sélectionnée, ou ''
 *   $assistantBusinessName      nom affiché, ou ''
 *   $assistantAccent            couleur d'accent (#rrggbb)
 *   $assistantCsrf              jeton CSRF de la session
 *   $assistantBase              (facultatif) chemin vers la racine du site, par exemple '../../'
 * Aucun script en ligne : la configuration passe par un bloc JSON lu par js/assistant.js.
 */
require_once dirname(__DIR__) . '/backend/pro_page.php';
$assistantContext = (isset($assistantContext) && $assistantContext === 'owner') ? 'owner' : 'platform';
$assistantAccent = (isset($assistantAccent) && is_string($assistantAccent) && preg_match('/\A#[0-9a-fA-F]{6}\z/', $assistantAccent)) ? $assistantAccent : '#edbf61';
$assistantBase = isset($assistantBase) && is_string($assistantBase) ? $assistantBase : '';
$assistantOptions = [];
foreach (($assistantBusinessOptions ?? []) as $assistantOption) {
    if (!is_array($assistantOption) || !isset($assistantOption['public_id'], $assistantOption['display_name'])) continue;
    if (($assistantOption['verification_status'] ?? '') === 'draft') continue;
    $assistantOptions[] = ['id' => (string)$assistantOption['public_id'], 'name' => (string)$assistantOption['display_name']];
}
$assistantConfig = [
    'context' => $assistantContext,
    'endpoint' => 'assistant.php',
    'base' => $assistantBase,
    'csrf' => (string)($assistantCsrf ?? ''),
    'business' => ['id' => (string)($assistantBusinessPublicId ?? ''), 'name' => (string)($assistantBusinessName ?? '')],
    'businesses' => $assistantOptions,
    'signedIn' => function_exists('auth_user') && auth_user() !== null,
];
?>
<div class="synkra-assistant" data-synkra-assistant style="--assistant-accent: <?= htmlspecialchars($assistantAccent, ENT_QUOTES, 'UTF-8') ?>">
  <script type="application/json" id="synkra-assistant-config"><?= json_encode($assistantConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
  <button class="assistant-launcher" type="button" aria-expanded="false" aria-controls="synkra-assistant-panel" data-assistant-toggle>
    <span class="assistant-launcher-orb" aria-hidden="true"><img src="<?= htmlspecialchars($assistantBase, ENT_QUOTES, 'UTF-8') ?>assets/platform/brand/logo-3d-128.png" alt=""></span>
    <span class="assistant-launcher-label"><?= te('Aide SYNKRA') ?></span>
  </button>
  <section class="assistant-panel" id="synkra-assistant-panel" role="dialog" aria-modal="false" aria-labelledby="assistant-title" hidden>
    <header class="assistant-header">
      <span class="assistant-avatar" aria-hidden="true"><img src="<?= htmlspecialchars($assistantBase, ENT_QUOTES, 'UTF-8') ?>assets/platform/brand/logo-3d-128.png" alt=""></span>
      <div><h2 id="assistant-title"><?= te('Guide SYNKRA') ?></h2><p><?= $assistantContext === 'owner' ? t('Votre entreprise en un coup d’œil') : t('Posez votre question sur nos services') ?></p></div>
      <button class="assistant-close" type="button" aria-label="<?= te('Fermer l’aide') ?>" data-assistant-close>×</button>
    </header>
    <?php if ($assistantContext === 'owner' && count($assistantOptions) > 1): ?>
      <label class="assistant-business"><span><?= te('Entreprise') ?></span><select data-assistant-business><option value=""><?= te('Choisissez une entreprise') ?></option><?php foreach ($assistantOptions as $assistantOption): ?><option value="<?= htmlspecialchars($assistantOption['id'], ENT_QUOTES, 'UTF-8') ?>"<?= $assistantOption['id'] === ($assistantBusinessPublicId ?? '') ? ' selected' : '' ?>><?= htmlspecialchars($assistantOption['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <div class="assistant-log" role="log" aria-live="polite" data-assistant-log></div>
    <div class="assistant-chips" data-assistant-chips></div>
    <form class="assistant-form" data-assistant-form autocomplete="off">
      <label class="assistant-sr" for="assistant-input"><?= te('Posez une question') ?></label>
      <input id="assistant-input" type="text" maxlength="400" placeholder="<?= te('Écrivez votre question…') ?>" data-assistant-input>
      <button type="submit" aria-label="<?= te('Envoyer') ?>">→</button>
      <p class="assistant-note"><?= te('Réponses automatiques sur les services SYNKRA. N’écrivez pas d’information privée.') ?></p>
    </form>
  </section>
</div>
