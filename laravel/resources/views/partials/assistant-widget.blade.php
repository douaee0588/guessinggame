@php
/*
 * SYNKRA — Assistant intégré (bulle flottante).
 * Variables attendues, définies par la page qui l'inclut :
 *   $assistantContext           'platform' ou 'owner'
 *   $assistantBusinessOptions   (facultatif) entreprises du propriétaire [public_id, display_name]
 *   $assistantBusinessPublicId  entreprise sélectionnée, ou ''
 *   $assistantBusinessName      nom affiché, ou ''
 *   $assistantAccent            couleur d'accent (#rrggbb)
 *   $assistantCsrf              jeton CSRF de la session
 * Aucun script en ligne : la configuration passe par un bloc JSON lu par js/assistant.js.
 */
$assistantContext = (isset($assistantContext) && $assistantContext === 'owner') ? 'owner' : 'platform';
$assistantAccent = (isset($assistantAccent) && is_string($assistantAccent) && preg_match('/\A#[0-9a-fA-F]{6}\z/', $assistantAccent)) ? $assistantAccent : '#edbf61';
$assistantBase = rtrim(url('/'), '/') . '/';
$assistantOptions = [];
foreach (($assistantBusinessOptions ?? []) as $assistantOption) {
    if (!is_array($assistantOption) || !isset($assistantOption['public_id'], $assistantOption['display_name'])) continue;
    if (($assistantOption['verification_status'] ?? '') === 'draft') continue;
    $assistantOptions[] = ['id' => (string)$assistantOption['public_id'], 'name' => (string)$assistantOption['display_name']];
}
$assistantConfig = [
    'context' => $assistantContext,
    'endpoint' => 'assistant',
    'base' => $assistantBase,
    'csrf' => (string)($assistantCsrf ?? ''),
    'business' => ['id' => (string)($assistantBusinessPublicId ?? ''), 'name' => (string)($assistantBusinessName ?? '')],
    'businesses' => $assistantOptions,
    'signedIn' => function_exists('auth_user') && auth_user() !== null,
];
@endphp
<div class="synkra-assistant" data-synkra-assistant style="--assistant-accent: {{ $assistantAccent }}">
  <script type="application/json" id="synkra-assistant-config">{!! json_encode($assistantConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
  <button class="assistant-launcher" type="button" aria-expanded="false" aria-controls="synkra-assistant-panel" data-assistant-toggle>
    <span class="assistant-launcher-orb" aria-hidden="true"><img src="{{ $assistantBase }}assets/platform/brand/logo-3d-128.png" alt=""></span>
    <span class="assistant-launcher-label">{{ t('Aide SYNKRA') }}</span>
  </button>
  <section class="assistant-panel" id="synkra-assistant-panel" role="dialog" aria-modal="false" aria-labelledby="assistant-title" hidden>
    <header class="assistant-header">
      <span class="assistant-avatar" aria-hidden="true"><img src="{{ $assistantBase }}assets/platform/brand/logo-3d-128.png" alt=""></span>
      <div><h2 id="assistant-title">{{ t('Guide SYNKRA') }}</h2><p>{!! $assistantContext === 'owner' ? t('Votre entreprise en un coup d’œil') : t('Posez votre question sur nos services') !!}</p></div>
      <button class="assistant-close" type="button" aria-label="{{ t('Fermer l’aide') }}" data-assistant-close>×</button>
    </header>
    @if ($assistantContext === 'owner' && count($assistantOptions) > 1)
      <label class="assistant-business"><span>{{ t('Entreprise') }}</span><select data-assistant-business><option value="">{{ t('Choisissez une entreprise') }}</option>@foreach ($assistantOptions as $assistantOption)<option value="{{ $assistantOption['id'] }}"{!! $assistantOption['id'] === ($assistantBusinessPublicId ?? '') ? ' selected' : '' !!}>{{ $assistantOption['name'] }}</option>@endforeach</select></label>
    @endif
    <div class="assistant-log" role="log" aria-live="polite" data-assistant-log></div>
    <div class="assistant-chips" data-assistant-chips></div>
    <form class="assistant-form" data-assistant-form autocomplete="off">
      <label class="assistant-sr" for="assistant-input">{{ t('Posez une question') }}</label>
      <input id="assistant-input" type="text" maxlength="400" placeholder="{{ t('Écrivez votre question…') }}" data-assistant-input>
      <button type="submit" aria-label="{{ t('Envoyer') }}">→</button>
      <p class="assistant-note">{{ t('Réponses automatiques sur les services SYNKRA. N’écrivez pas d’information privée.') }}</p>
    </form>
  </section>
</div>
