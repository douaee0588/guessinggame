<?php
declare(strict_types=1);

/**
 * Module 40 — Location d'articles (client).
 *   browse.php?type=outfit_rental           → boutiques de caftans et tenues (par défaut)
 *   browse.php?type=bike_scooter            → loueurs de vélos et scooters
 *   browse.php?shop=<uuid>&start_date&end_date → articles libres sur ces dates
 *   browse.php?shop=<uuid>&item=<uuid>…      → demande de location
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/item_rental.php';
require_once __DIR__ . '/item_photos.php';

$user = module_require_user('modules/40-item-rental/browse.php');
$db = auth_db();
$shopId = module_input($_GET, 'shop') ?? module_input($_POST, 'shop') ?? '';

/* Boutiques ------------------------------------------------------------- */
if ($shopId === '') {
    $type = rental_category(module_input($_GET, 'type'));
    $category = RENTAL_CATEGORIES[$type];
    $city = mb_substr(trim(module_input($_GET, 'city') ?? ''), 0, 100);
    $shops = rental_shops($db, $city, $type);
    module_nav_type($type);
    module_page_start($category['title'], ['area' => 'client', 'icon' => $category['icon'], 'subtitle' => $category['subtitle']]);
    ?>
    <section class="module-card">
      <form method="get" class="module-filters"><input type="hidden" name="type" value="<?= module_h($type) ?>">
        <div class="module-input-icon"><?= module_icon('location') ?><label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="<?= module_h($city) ?>" placeholder="Votre ville"></div>
        <button class="module-button" type="submit"><?= module_icon('search') ?>Chercher</button>
      </form>
    </section>
    <?php if ($shops === []): ?>
      <section class="module-card"><?= module_empty_state($category['icon'], $category['empty'], 'Essayez une autre ville.') ?></section>
    <?php else: ?>
      <div class="module-favorites">
        <?php foreach ($shops as $i => $s): $outfit = rental_is_outfit_shop((string)$s['type_key']); $shopPhoto = rental_shop_photo((string)$s['type_key'], (string)$s['public_id']); ?>
          <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
            <div class="module-favorite-art<?= $shopPhoto ? ' has-photo is-cover' : '' ?>" aria-hidden="true"><?php if ($shopPhoto): ?><img src="<?= module_h(module_url($shopPhoto)) ?>" alt="" loading="lazy"><?php else: ?><?= module_icon($outfit ? 'dress' : 'bike') ?><?php endif; ?><span class="module-art-label"><?= (int)$s['items'] ?> <?= module_h($category['unit']) ?></span></div>
            <div class="module-favorite-body">
              <h2><?= module_h($s['display_name']) ?></h2>
              <p class="module-meta"><?= module_h($s['type_name']) ?> · <?= module_icon('location') ?> <?= module_h((string)$s['city']) ?></p>
              <div class="module-spread"><span class="module-favorite-price">dès <?= module_h(module_format_money((string)$s['from_price'], (string)$s['currency'])) ?> <span class="module-meta">/ jour</span></span>
                <a class="module-button module-button-small" href="browse.php?shop=<?= module_h($s['public_id']) ?>">Voir<?= module_icon('arrow-right') ?></a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif;
    module_page_end();
    exit;
}

/* Une boutique ------------------------------------------------------------ */
$business = module_public_business($db, $shopId);
if (!$business) synkra_render_status_page(404, 'Boutique introuvable', 'Cette boutique n’existe pas ou n’est plus en ligne.', [['label' => 'Tous les services', 'href' => '../00-services/index.php']]);
$shopType = module_business_type_key($db, $business['id']);
$outfit = rental_is_outfit_shop($shopType);
module_nav_type($shopType);
$tz = (string)$business['time_zone'];
$tomorrow = (new DateTimeImmutable('tomorrow', new DateTimeZone($tz)));
$values = [
    'start_date' => module_input($_GET, 'start_date') ?? $tomorrow->format('Y-m-d'),
    'end_date' => module_input($_GET, 'end_date') ?? $tomorrow->modify($outfit ? '+1 day' : '+2 days')->format('Y-m-d'),
    'quantity' => '1', 'item' => module_input($_GET, 'item') ?? '',
];
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = array_merge($values, array_filter($_POST, 'is_string'));
    try {
        module_require_post_csrf();
        if (!auth_rate_allowed('rental-book', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
        $bookingId = rental_book($db, (int)$user['id'], $business, $_POST);
        module_audit($db, (int)$user['id'], $business['id'], 'rental.booking_requested', 'rental_item_booking', null, ['booking' => $bookingId]);
        module_flash('notice', 'Demande envoyée à ' . $business['display_name'] . ' !');
        module_redirect_after_post('mine.php');
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
}
$periodErrors = [];
[$start, $end, $days] = rental_read_period($values, $tz, $periodErrors);
$items = rental_catalog($db, $business['id'], $start, $end);
$chosen = null;
foreach ($items as $item) if ($item['public_id'] === strtolower((string)$values['item'])) $chosen = $item;
$value = static fn(string $key): string => (string)($values[$key] ?? '');
$query = ['shop' => $business['public_id'], 'start_date' => $value('start_date'), 'end_date' => $value('end_date')];
$shopInfo = rental_shop_info($db, $business['id']);
$infoTitles = $outfit
    ? ['included' => 'Compris dans la location', 'services' => 'Essayage, retouches et services', 'routes' => 'Bon à savoir']
    : ['included' => 'Inclus avec chaque location', 'services' => 'Services en plus', 'routes' => 'Circuits conseillés'];
$infoIcons = ['included' => 'check', 'services' => 'sparkle', 'routes' => $outfit ? 'heart' : 'compass'];
$itemSpecs = static function (array $item) use ($outfit): string {
    $li = '';
    if (!empty($item['fabric'])) $li .= '<li>' . module_icon('sparkle') . module_h((string)$item['fabric']) . '</li>';
    if (!empty($item['range_km'])) $li .= '<li>' . module_icon('bolt') . 'Autonomie ' . (int)$item['range_km'] . ' km</li>';
    if ((int)$item['needs_license'] === 1) $li .= '<li>' . module_icon('key') . 'Permis demandé</li>';
    if (!empty($item['hourly_price'])) $li .= '<li>' . module_icon('clock') . 'À l’heure : ' . module_h(module_format_money((string)$item['hourly_price'], (string)$item['currency'])) . ' (sur place)</li>';
    if (!empty($item['weekly_price'])) $li .= '<li>' . module_icon('calendar') . 'La semaine : ' . module_h(module_format_money((string)$item['weekly_price'], (string)$item['currency'])) . '</li>';
    if ((float)$item['deposit'] > 0) $li .= '<li>' . module_icon('tag') . 'Caution ' . module_h(module_format_money((string)$item['deposit'], (string)$item['currency'])) . '</li>';
    return $li === '' ? '' : '<ul class="module-specs module-rental-specs">' . $li . '</ul>';
};

module_page_start($business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'styles' => $outfit ? [] : ['modules/_core/vue-agrandie.css?v=1'], 'scripts' => $outfit ? [] : ['js/car-zoom.js?v=2'], 'icon' => $outfit ? 'dress' : 'bike', 'eyebrow' => module_business_type_name($db, $business['id']) . ' · ' . $business['city'],
    'subtitle' => $outfit ? 'Choisissez vos dates : retrait la veille ou le jour même, retour le lendemain de la fête.' : 'Choisissez vos dates : le prix se compte par jour, retrait et retour compris.',
    'back' => $chosen ? ['Tous les articles', 'browse.php?' . http_build_query($query)] : [RENTAL_CATEGORIES[rental_category($shopType)]['title'], 'browse.php?type=' . rental_category($shopType)]]);
?>
<?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if ($periodErrors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($periodErrors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>

<?php if (!$chosen): ?>
  <section class="module-card">
    <form method="get" class="module-filters"><input type="hidden" name="shop" value="<?= module_h($business['public_id']) ?>">
      <div><label for="start_date">Retrait</label><input id="start_date" name="start_date" type="date" required value="<?= module_h($value('start_date')) ?>"></div>
      <div><label for="end_date">Retour</label><input id="end_date" name="end_date" type="date" required value="<?= module_h($value('end_date')) ?>"></div>
      <button class="module-button" type="submit"><?= module_icon('search') ?>Voir les disponibilités</button>
      <span class="module-meta"><?= $days > 0 ? $days . ' jour(s)' : '' ?></span>
    </form>
  </section>
  <?php if (array_filter($shopInfo) !== []): ?>
  <section class="module-card module-rental-info">
    <?php foreach ($shopInfo as $key => $lines): if ($lines === []) continue; ?>
      <div><h3><?= module_icon($infoIcons[$key]) ?><?= module_h($infoTitles[$key]) ?></h3>
        <ul><?php foreach ($lines as $line): ?><li><?= module_h($line) ?></li><?php endforeach; ?></ul></div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>
  <?php if ($items === []): ?>
    <section class="module-card"><?= module_empty_state($outfit ? 'dress' : 'bike', 'Rien à louer pour l’instant', 'Cette boutique prépare sa collection.') ?></section>
  <?php else: ?>
    <?php foreach (rental_items_by_kind($items) as $kind => $group): [$groupLabel, $groupIcon] = rental_kinds($outfit)[$kind]; $kindInfo = rental_kind_info($kind, $outfit); ?>
    <section class="module-outfit-kind" id="kind-<?= module_h($kind) ?>">
      <header class="module-outfit-kind-head"><h2><?= module_icon($groupIcon) ?><?= module_h($groupLabel) ?> <span class="module-meta">(<?= count($group) ?>)</span></h2>
        <?php if ($kindInfo !== null): ?><p class="module-meta"><?= module_h($kindInfo) ?></p><?php endif; ?></header>
    <div class="module-favorites">
      <?php foreach ($group as $i => $item): [$kindLabel, $kindIcon] = rental_kinds($outfit)[$item['kind']]; $free = (int)$item['free']; $photo = rental_item_photo($item, (string)$business['public_id']); ?>
        <article class="module-favorite module-tone-<?= $i % 4 ?><?= $free > 0 ? '' : ' is-off' ?>" data-reveal>
          <div class="module-favorite-art<?= $photo ? ' has-photo ' . ($outfit ? 'module-outfit-art' : 'module-bike-art') . ' is-' . $photo[1] : '' ?>" <?= $photo && !$outfit ? '' : 'aria-hidden="true"' ?>><?php if ($photo): ?><img src="<?= module_h(module_url($photo[0])) ?>"<?= $outfit ? ' alt=""' : ' alt="' . module_h($item['name']) . '" data-large="' . module_h(module_url($photo[0])) . '"' ?> loading="lazy"><?php else: ?><?= module_icon($kindIcon) ?><?php endif; ?><span class="module-art-label"><?= module_h($kindLabel) ?></span></div>
          <div class="module-favorite-body">
            <?= module_popular_badge($item) ?>
            <div class="module-spread"><h2><?= module_h($item['name']) ?></h2><?= $start !== null ? ($free > 0 ? module_status($free . ' libre(s)', 'ok') : module_status('Déjà loué', 'off')) : '' ?></div>
            <?php if ($item['description']): ?><p class="module-meta"><?= module_h($item['description']) ?></p><?php endif; ?>
            <ul class="module-specs"><?php if ($item['size']): ?><li>Taille <?= module_h($item['size']) ?></li><?php endif; ?><?php if ($item['color']): ?><li><?= module_h($item['color']) ?></li><?php endif; ?><?php if ((int)$item['min_days'] > 1): ?><li><?= (int)$item['min_days'] ?> jours min.</li><?php endif; ?></ul>
            <?= $itemSpecs($item) ?>
            <?= offer_badge_html($item) ?>
            <p class="module-favorite-price"><?= offer_old_price_html($item, (string)$item['currency']) ?><?= module_h(module_format_money((string)$item['daily_price'], (string)$item['currency'])) ?> <span class="module-meta"><?= $item['kind'] === 'neggafa' ? '/ soirée' : '/ jour' ?><?= $days > 0 && $item['kind'] !== 'neggafa' ? ' · ' . module_h(module_format_money(module_from_cents(rental_total_cents($item, $days)), (string)$item['currency'])) . ' au total' : '' ?></span></p>
            <?php if ($free > 0 && $start !== null): ?><a class="module-button module-button-small" href="browse.php?<?= module_h(http_build_query($query + ['item' => $item['public_id']])) ?>">Réserver<?= module_icon('arrow-right') ?></a><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    </section>
    <?php endforeach; ?>
  <?php endif; ?>

<?php else: [$kindLabel] = rental_kinds($outfit)[$chosen['kind']]; $chosenInfo = rental_kind_info((string)$chosen['kind'], $outfit); $chosenPhoto = rental_item_photo($chosen, (string)$business['public_id']); ?>
  <form method="post" id="rental-booking" class="module-checkout">
    <section class="module-card">
      <?= module_form_tokens() ?><input type="hidden" name="shop" value="<?= module_h($business['public_id']) ?>"><input type="hidden" name="item" value="<?= module_h($chosen['public_id']) ?>">
      <h2><?= module_icon(rental_kinds($outfit)[$chosen['kind']][1]) ?><?= module_h($chosen['name']) ?></h2>
      <p class="module-meta"><?= module_h($kindLabel) ?><?= $chosen['size'] ? ' · taille ' . module_h($chosen['size']) : '' ?><?= $chosen['color'] ? ' · ' . module_h($chosen['color']) : '' ?></p>
      <?php if ($chosenPhoto): ?><img class="module-outfit-photo<?= $outfit ? '' : ' is-wide' ?> is-<?= module_h($chosenPhoto[1]) ?>" src="<?= module_h(module_url($chosenPhoto[0])) ?>" alt="<?= module_h($chosen['name']) ?>"<?= $outfit ? '' : ' data-large="' . module_h(module_url($chosenPhoto[0])) . '"' ?>><?php endif; ?>
      <?php if ($chosen['description']): ?><p><?= module_h($chosen['description']) ?></p><?php endif; ?>
      <?php if ($chosenInfo !== null): ?><p class="module-meta"><?= module_h($chosenInfo) ?></p><?php endif; ?>
      <?= $itemSpecs($chosen) ?>
      <div class="module-row module-form-spaced">
        <div><label for="start_date">Retrait</label><input id="start_date" name="start_date" type="date" required value="<?= module_h($value('start_date')) ?>"></div>
        <div><label for="end_date">Retour</label><input id="end_date" name="end_date" type="date" required value="<?= module_h($value('end_date')) ?>"></div>
        <div><label for="quantity">Quantité</label><input id="quantity" name="quantity" type="number" min="1" max="<?= max(1, (int)$chosen['free']) ?>" required value="<?= module_h($value('quantity')) ?>"></div>
      </div>
      <?php $extraItems = $outfit && !in_array($chosen['kind'], RENTAL_EXTRA_KINDS, true)
          ? array_values(array_filter($items, static fn(array $i): bool => in_array($i['kind'], RENTAL_EXTRA_KINDS, true) && (int)$i['free'] > 0)) : [];
        $picked = is_array($_POST['extras'] ?? null) ? array_filter($_POST['extras'], 'is_string') : []; ?>
      <?php if ($extraItems !== []): ?>
      <fieldset class="module-rental-extras">
        <legend><?= module_icon('sparkle') ?>Complétez votre tenue <span class="module-optional">(facultatif)</span></legend>
        <p class="module-meta">Bijoux, chaussures et sacs de la boutique, loués aux mêmes dates.</p>
        <ul>
          <?php foreach ($extraItems as $extra): $extraPhoto = rental_item_photo($extra, (string)$business['public_id']); ?>
          <li><label>
            <input type="checkbox" name="extras[]" value="<?= module_h($extra['public_id']) ?>"<?= in_array($extra['public_id'], $picked, true) ? ' checked' : '' ?>>
            <?php if ($extraPhoto): ?><img src="<?= module_h(module_url($extraPhoto[0])) ?>" alt="" loading="lazy"><?php else: ?><span class="module-rental-extra-icon"><?= module_icon(rental_kinds(true)[$extra['kind']][1]) ?></span><?php endif; ?>
            <span><strong><?= module_h($extra['name']) ?></strong>
              <span class="module-meta"><?= module_h(module_format_money((string)$extra['daily_price'], (string)$extra['currency'])) ?> / jour<?= (float)$extra['deposit'] > 0 ? ' · caution ' . module_h(module_format_money((string)$extra['deposit'], (string)$extra['currency'])) : '' ?></span></span>
          </label></li>
          <?php endforeach; ?>
        </ul>
      </fieldset>
      <?php endif; ?>
      <div class="module-form module-form-spaced">
        <label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="<?= module_h($value('contact_phone')) ?>">
        <?php if ((int)$chosen['needs_license'] === 1): ?><label for="license_number">Numéro de permis</label><input id="license_number" class="module-upper" name="license_number" maxlength="40" required value="<?= module_h($value('license_number')) ?>"><?php endif; ?>
        <label for="notes">Remarques <span class="module-optional">(facultatif)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="<?= $outfit ? 'Occasion, retouches souhaitées, essayage…' : 'Taille du cycliste, siège enfant…' ?>"><?= module_h($value('notes')) ?></textarea>
      </div>
    </section>
    <aside>
      <section class="module-card">
        <h2><?= module_icon('tag') ?>Votre prix</h2>
        <dl class="module-summary">
          <div><dt>Prix par jour</dt><dd><?= module_h(module_format_money((string)$chosen['daily_price'], (string)$chosen['currency'])) ?></dd></div>
          <div><dt>Durée</dt><dd><?= $days > 0 ? $days . ' jour(s)' : '—' ?></dd></div>
          <?php if (!empty($chosen['weekly_price']) && $days >= 7): ?><div><dt>Prix semaine appliqué</dt><dd><?= module_h(module_format_money((string)$chosen['weekly_price'], (string)$chosen['currency'])) ?> / 7 jours</dd></div><?php endif; ?>
          <div class="is-total"><dt>Total (1 exemplaire)</dt><dd><?= module_h(module_format_money(module_from_cents(rental_total_cents($chosen, $days)), (string)$chosen['currency'])) ?></dd></div>
        </dl>
        <ul class="module-specs"><li>Caution : <?= module_h(module_format_money((string)$chosen['deposit'], (string)$chosen['currency'])) ?> par exemplaire</li><?php if ($extraItems !== []): ?><li>Accessoires cochés : en plus, au prix affiché</li><?php endif; ?><li><?= (int)$chosen['free'] ?> libre(s) sur ces dates</li></ul>
        <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('send') ?>Envoyer la demande</button></div>
        <p class="module-hint">La boutique confirme puis vous attend au retrait. Paiement et caution sur place.</p>
      </section>
      <?php foreach (['included', 'services'] as $key): if ($shopInfo[$key] === []) continue; ?>
      <section class="module-card module-rental-info is-aside">
        <div><h3><?= module_icon($infoIcons[$key]) ?><?= module_h($infoTitles[$key]) ?></h3>
          <ul><?php foreach ($shopInfo[$key] as $line): ?><li><?= module_h($line) ?></li><?php endforeach; ?></ul></div>
      </section>
      <?php endforeach; ?>
    </aside>
  </form>
<?php endif;
module_page_end();
