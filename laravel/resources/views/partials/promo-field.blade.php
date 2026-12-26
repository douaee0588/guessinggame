{{-- Code promo ou cadeau de fidélité ; la remise est calculée par le serveur à l'envoi (promo_apply_order). --}}
<div class="module-form promo-field"><label for="promo_code">Code promo <span class="module-optional">(facultatif)</span></label>
  <input id="promo_code" class="module-upper" name="promo_code" maxlength="40" autocomplete="off" value="{{ is_string(request()->post('promo_code')) ? request()->post('promo_code') : '' }}" placeholder="BIENVENUE10"></div>
