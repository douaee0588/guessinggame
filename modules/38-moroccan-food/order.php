<?php
declare(strict_types=1);

/**
 * Module 38 — Cuisine marocaine (client).
 *   order.php                  → les cuisines et pâtisseries qui livrent ou préparent pour vous
 *   order.php?type=traiteur    → les traiteurs (mariages, fêtes, réceptions) ; ?type=patisserie : les pâtisseries
 *   order.php?kitchen=<uuid>   → la carte, le panier et la commande
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/moroccan_food.php';

$user = module_require_user('modules/38-moroccan-food/order.php');
$db = auth_db();
$kitchenId = module_input($_GET, 'kitchen') ?? module_input($_POST, 'kitchen') ?? '';

/* Liste des cuisines ------------------------------------------------------ */
if ($kitchenId === '') {
    $city = mb_substr(trim(module_input($_GET, 'city') ?? ''), 0, 100);
    $list = module_choice($_GET, 'type', array_keys(FOOD_LISTS), '');
    [$listTypes, $listTitle, $listSubtitle, $listIcon] = FOOD_LISTS[$list];
    $kitchens = food_kitchens($db, $city, $listTypes);
    if ($list === 'traiteur') module_nav_type('traiteur');
    module_page_start($listTitle, ['area' => 'client', 'icon' => $listIcon, 'subtitle' => $listSubtitle]);
    ?>
    <section class="module-card">
      <form method="get" class="module-filters">
        <?php if ($list !== ''): ?><input type="hidden" name="type" value="<?= module_h($list) ?>"><?php endif; ?>
        <div class="module-input-icon"><?= module_icon('location') ?><label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="<?= module_h($city) ?>" placeholder="Votre ville : Fès, Rabat, Agadir…"></div>
        <button class="module-button" type="submit"><?= module_icon('search') ?>Chercher</button>
      </form>
    </section>
    <?php if ($kitchens === []): ?>
      <section class="module-card"><?= module_empty_state($listIcon, $list === 'traiteur' ? 'Aucun traiteur trouvé' : 'Aucune cuisine trouvée', 'Essayez une autre ville, ou revenez bientôt : de nouvelles cuisines arrivent.') ?></section>
    <?php else: ?>
      <div class="module-favorites">
        <?php foreach ($kitchens as $i => $k): $open = (int)$k['is_open'] === 1; ?>
          <article class="module-favorite module-tone-<?= ($i + 1) % 4 ?><?= $open ? '' : ' is-off' ?>" data-reveal>
            <?php $cover = food_kitchen_photo((string)$k['highlights'], (string)$k['public_id']); ?>
            <div class="module-favorite-art<?= $cover ? ' has-photo' : '' ?>" aria-hidden="true"><?php if ($cover): ?><img src="<?= module_h(module_url($cover)) ?>" alt="" loading="lazy"><?php else: ?><?= module_icon('tajine') ?><?php endif; ?><span class="module-art-label"><?= (int)$k['dishes'] ?> plats</span></div>
            <div class="module-favorite-body">
              <div class="module-spread"><h2><?= module_h($k['display_name']) ?></h2><?= $open ? module_status('Ouvert', 'ok') : module_status('Fermé', 'off') ?></div>
              <p class="module-meta"><?= module_h((string)$k['type_name']) ?> · <?= module_icon('location') ?> <?= module_h((string)$k['city']) ?></p>
              <p class="module-meta"><?= module_h(str_replace('|', ' · ', (string)$k['highlights'])) ?></p>
              <div class="module-spread"><span class="module-favorite-price">dès <?= module_h(module_format_money((string)$k['from_price'], (string)$k['currency'])) ?></span>
                <a class="module-button module-button-small" href="order.php?kitchen=<?= module_h($k['public_id']) ?>">Voir la carte<?= module_icon('arrow-right') ?></a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif;
    module_page_end();
    exit;
}

/* Carte d'une cuisine et commande ------------------------------------------ */
$business = module_public_business($db, $kitchenId);
if (!$business) {
    synkra_render_status_page(404, 'Cuisine introuvable', 'Cette cuisine n’existe pas ou ne prend plus de commandes.',
        [['label' => 'Voir les cuisines', 'href' => 'order.php']]);
}
$settings = food_settings($db, $business['id']);
$modes = food_modes($settings);
$errors = [];
$values = ['fulfillment' => (string)array_key_first($modes), 'occasion' => FOOD_OCCASIONS[0]];
$quantities = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = array_merge($values, array_filter($_POST, 'is_string'));
    $quantities = array_filter((array)($_POST['qty'] ?? []), 'is_string');
    try {
        module_require_post_csrf();
        if (!auth_rate_allowed('food-order', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de commandes en peu de temps. Réessayez dans un moment.', 429);
        $orderId = food_place_order($db, (int)$user['id'], $business, $_POST);
        module_audit($db, (int)$user['id'], $business['id'], 'food.order_placed', 'food_order', null, ['order' => $orderId]);
        module_flash('notice', 'Commande envoyée à ' . $business['display_name'] . ' ! Suivez sa préparation ici.');
        module_redirect_after_post('mine.php');
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
}
if (!isset($values['requested_for'])) {
    $values['requested_for'] = (new DateTimeImmutable('now', new DateTimeZone($business['time_zone'])))
        ->modify('+' . ((int)$settings['prep_minutes'] + 30) . ' minutes')->format('Y-m-d\TH:i');
}
$menu = food_menu($db, $business['id'], true);
$currency = (string)$settings['currency'];
$open = (int)$settings['is_open'] === 1;
$value = static fn(string $key): string => (string)($values[$key] ?? '');

$isCaterer = food_list_of(module_business_type_key($db, (int)$business['id'])) === 'traiteur';
if ($isCaterer) module_nav_type('traiteur');
module_page_start($business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'icon' => 'tajine',
    'styles' => ['css/food-health.css?v=chaouen4'], 'scripts' => ['js/food-health.js'], 'eyebrow' => module_business_type_name($db, $business['id']) . ' · ' . $business['city'],
    'subtitle' => $settings['delivery_area'] ? 'Livraison : ' . $settings['delivery_area'] : 'Commandez vos plats préférés, préparés le jour même.',
    'back' => $isCaterer ? ['Tous les traiteurs', 'order.php?type=traiteur'] : ['Toutes les cuisines', 'order.php']]);
?>
<?php if (!$open): ?><p class="module-flash module-flash-error" role="status"><?= module_icon('clock') ?>Cette cuisine ne prend pas de commandes pour le moment. Vous pouvez consulter sa carte.</p><?php endif; ?>
<?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>

<?= food_health_profile_html() ?>

<form method="post" id="food-order" class="module-checkout" data-quote="food" data-currency="<?= module_h($currency) ?>"
      data-delivery-fee="<?= module_h((string)$settings['delivery_fee']) ?>" data-free-from="<?= module_h((string)($settings['free_delivery_from'] ?? '0')) ?>">
  <section class="module-card">
    <?= module_form_tokens() ?><input type="hidden" name="kitchen" value="<?= module_h($business['public_id']) ?>">
    <?php $room = FOOD_KITCHEN_ROOMS[$business['public_id']] ?? null; ?>
    <?php if ($room !== null && is_file(__DIR__ . '/../../assets/food/photos/' . $room . '.webp')): ?>
      <figure class="module-food-room"><img src="<?= module_h(module_url('assets/food/photos/' . $room . '.webp')) ?>" alt="La salle de <?= module_h($business['display_name']) ?>" loading="lazy"><figcaption><?= module_icon('home') ?>Notre salle</figcaption></figure>
    <?php endif; ?>
    <?php $kitchen = FOOD_KITCHEN_KITCHENS[$business['public_id']] ?? null; ?>
    <?php if ($kitchen !== null && is_file(__DIR__ . '/../../assets/food/photos/' . $kitchen . '.webp')): ?>
      <figure class="module-food-room"><img src="<?= module_h(module_url('assets/food/photos/' . $kitchen . '.webp')) ?>" alt="La cuisine de <?= module_h($business['display_name']) ?>" loading="lazy"><figcaption><?= module_icon('utensils') ?>Notre cuisine</figcaption></figure>
    <?php endif; ?>
    <h2><?= module_icon('utensils') ?>La carte</h2>
    <ul class="module-food-times">
      <li><?= module_icon('clock') ?>Préparation : environ <?= (int)$settings['prep_minutes'] ?> min</li>
      <?php if (isset($modes['delivery']) && !empty($settings['delivery_minutes'])): ?><li><?= module_icon('truck') ?>Livraison : environ <?= (int)$settings['delivery_minutes'] ?> min</li>
        <li><?= module_icon('check') ?>Chez vous en <?= (int)$settings['prep_minutes'] + (int)$settings['delivery_minutes'] ?> min environ</li><?php endif; ?>
    </ul>
    <?php if ($menu === []): ?><?= module_empty_state('tajine', 'La carte arrive bientôt', 'Cette cuisine n’a pas encore de plat disponible.') ?><?php endif; ?>
    <?php $sides = food_menu_by_taste($menu); ?>
    <?php if (count($sides) > 1): ?>
      <nav class="module-taste-nav" aria-label="Côtés de la carte"><?php foreach ($sides as $taste => $groups): ?><a href="#taste-<?= $taste ?>"><?= module_h(FOOD_TASTES[$taste]) ?> <small>(<?= array_sum(array_map('count', $groups)) ?>)</small></a><?php endforeach; ?></nav>
    <?php endif; ?>
    <?php foreach ($sides as $taste => $groups): ?>
    <div class="module-taste module-taste-<?= $taste ?>" id="taste-<?= $taste ?>">
    <h3 class="module-taste-title"><?= module_h(FOOD_TASTES[$taste]) ?></h3>
    <?php foreach ($groups as $category => $dishes): ?>
      <div class="module-menu-section">
        <h3><?= module_h(FOOD_CATEGORIES[$category] ?? 'Formules complètes') ?></h3>
        <ul class="module-dishes">
          <?php foreach ($dishes as $dish): $field = 'qty-' . $dish['public_id']; $qty = (string)($quantities[$dish['public_id']] ?? '0'); ?>
            <?php $photo = business_media_offer('dish', $dish['id'] ?? 0) ?? food_dish_photo((string)$dish['name'], $business['public_id']); ?>
            <li class="module-dish<?= $photo ? ' has-photo' : '' ?>" data-dish>
              <?php if ($photo): ?><img class="module-dish-photo" src="<?= module_h(module_url($photo)) ?>" alt="<?= module_h($dish['name']) ?>" loading="lazy" width="96" height="96"><?php endif; ?>
              <div>
                <?= module_popular_badge($dish, 'Plat le plus commandé') ?><?= food_day_badge($dish, (string)$business['time_zone']) ?>
                <h4><label for="<?= module_h($field) ?>"><?= module_h($dish['name']) ?></label></h4>
                <?php if ($dish['description']): ?><p class="module-meta"><?= module_h($dish['description']) ?></p><?php endif; ?>
                <?= food_badges($dish) ?>
                <?= food_composition_html($dish) ?>
              </div>
              <div class="module-stack">
                <?= offer_badge_html($dish) ?>
                <span class="module-dish-price"><?= offer_old_price_html($dish, $currency) ?><?= module_h(module_format_money((string)$dish['price'], $currency)) ?></span>
                <span class="module-qty">
                  <button type="button" data-step="-1" aria-label="Retirer un <?= module_h($dish['name']) ?>">−</button>
                  <input id="<?= module_h($field) ?>" name="qty[<?= module_h($dish['public_id']) ?>]" type="number" min="0" max="<?= FOOD_MAX_ITEMS ?>" inputmode="numeric" value="<?= module_h($qty) ?>" data-price="<?= module_h((string)$dish['price']) ?>">
                  <button type="button" data-step="1" aria-label="Ajouter un <?= module_h($dish['name']) ?>">+</button>
                </span>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </section>

  <aside>
    <section class="module-card">
      <h2><?= module_icon('cart') ?>Votre commande</h2>
      <fieldset class="module-fieldset"><legend class="module-sr-only">Comment recevoir la commande</legend>
        <div class="module-choice-cards">
          <?php foreach ($modes as $key => [$label, $icon]): ?>
            <label><input type="radio" name="fulfillment" value="<?= $key ?>" <?= $value('fulfillment') === $key ? 'checked' : '' ?>><span><?= module_icon($icon) ?><?= module_h($label) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="module-form module-form-spaced">
        <label for="requested_for">Pour quand ?</label>
        <input id="requested_for" name="requested_for" type="datetime-local" required value="<?= module_h($value('requested_for')) ?>">
        <div data-when-event <?= $value('fulfillment') === 'event' ? '' : 'hidden' ?>>
          <div class="module-row">
            <div><label for="occasion">Occasion</label><select id="occasion" name="occasion"><?php foreach (FOOD_OCCASIONS as $o): ?><option <?= $value('occasion') === $o ? 'selected' : '' ?>><?= module_h($o) ?></option><?php endforeach; ?></select></div>
            <div><label for="guests">Invités</label><input id="guests" name="guests" type="number" min="1" max="5000" value="<?= module_h($value('guests')) ?>" placeholder="<?= (int)$settings['event_min_guests'] ?> min."></div>
          </div>
          <p class="module-hint">Événements : à commander <?= (int)$settings['event_min_notice_hours'] ?> h à l’avance.</p>
        </div>
        <label for="delivery_address">Adresse <span class="module-optional">(livraison ou lieu de l’événement)</span></label>
        <input id="delivery_address" name="delivery_address" maxlength="255" autocomplete="street-address" value="<?= module_h($value('delivery_address')) ?>">
        <label for="contact_phone">Téléphone</label>
        <input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="<?= module_h($value('contact_phone')) ?>">
        <label for="notes">Remarques <span class="module-optional">(allergies, étage…)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="500"><?= module_h($value('notes')) ?></textarea>
      </div>
      <dl class="module-summary module-form-spaced">
        <div><dt>Plats</dt><dd data-out="items"><?= module_h(module_format_money('0', $currency)) ?></dd></div>
        <div data-when-delivery <?= $value('fulfillment') === 'delivery' ? '' : 'hidden' ?>><dt>Livraison<?= $settings['free_delivery_from'] !== null ? ' (offerte dès ' . module_h(module_format_money((string)$settings['free_delivery_from'], $currency)) . ')' : '' ?></dt><dd data-out="fee"><?= module_h(module_format_money((string)$settings['delivery_fee'], $currency)) ?></dd></div>
        <div class="is-total"><dt>Total</dt><dd data-out="total"><?= module_h(module_format_money('0', $currency)) ?></dd></div>
      </dl>
      <?php if (module_cents($settings['min_order_amount']) > 0): ?><p class="module-hint">Commande minimum : <?= module_h(module_format_money((string)$settings['min_order_amount'], $currency)) ?></p><?php endif; ?>
      <div class="module-actions"><button class="module-button" type="submit" <?= $open && $menu !== [] ? '' : 'disabled' ?>><?= module_icon('send') ?>Commander</button></div>
      <p class="module-hint">Paiement à la livraison ou au retrait. La cuisine confirme votre commande avant de la préparer.</p>
    </section>
  </aside>
</form>
<?php
module_page_end();
