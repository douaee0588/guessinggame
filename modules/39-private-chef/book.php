<?php
declare(strict_types=1);

/**
 * Module 39 — Chef à domicile (client).
 *   book.php               → les chefs disponibles
 *   book.php?chef=<uuid>   → profil, menus et réservation
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/private_chef.php';

$user = module_require_user('modules/39-private-chef/book.php');
$db = auth_db();
$chefId = module_input($_GET, 'chef') ?? module_input($_POST, 'chef') ?? '';

/* Liste des chefs ------------------------------------------------------- */
if ($chefId === '') {
    $city = mb_substr(trim(module_input($_GET, 'city') ?? ''), 0, 100);
    $chefs = chef_directory($db, $city);
    module_page_start('Un chef chez vous', ['area' => 'client', 'icon' => 'chef',
        'subtitle' => 'Pour un dîner, un anniversaire, un ftour ou un henné : le chef fait les courses, cuisine chez vous et vous laisse profiter.']);
    ?>
    <section class="module-card">
      <form method="get" class="module-filters">
        <div class="module-input-icon"><?= module_icon('location') ?><label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="<?= module_h($city) ?>" placeholder="Votre ville"></div>
        <button class="module-button" type="submit"><?= module_icon('search') ?>Chercher</button>
      </form>
    </section>
    <section class="module-occasions" aria-label="Pour quelle occasion">
      <?php foreach (CHEF_OCCASION_PHOTOS as [$src, $name, $line]): ?>
        <figure><img src="<?= module_h(module_url($src)) ?>" alt="" loading="lazy"><figcaption><strong><?= module_h($name) ?></strong><span><?= module_h($line) ?></span></figcaption></figure>
      <?php endforeach; ?>
    </section>
    <?php if ($chefs === []): ?>
      <section class="module-card"><?= module_empty_state('chef', 'Aucun chef trouvé', 'Essayez une autre ville.') ?></section>
    <?php else: ?>
      <div class="module-favorites">
        <?php foreach ($chefs as $i => $c): $open = (int)$c['is_accepting'] === 1; ?>
          <article class="module-favorite module-tone-<?= ($i + 2) % 4 ?><?= $open ? '' : ' is-off' ?>" data-reveal>
            <?php $chefPhoto = business_media_cover((string)$c['public_id']) ?? (business_media_uses_library((string)$c['public_id']) ? CHEF_BUSINESS_PHOTOS[(string)$c['public_id']]['cover'] ?? chef_menu_photo((string)$c['first_menu'], (string)$c['headline']) : null); ?><div class="module-favorite-art<?= $chefPhoto ? ' has-photo' : '' ?>" aria-hidden="true"><?php if ($chefPhoto): ?><img src="<?= module_h(module_url($chefPhoto)) ?>" alt="" loading="lazy"><?php else: ?><?= module_icon('chef') ?><?php endif; ?><span class="module-art-label"><?= (int)$c['menus'] ?> menu(s)</span></div>
            <div class="module-favorite-body">
              <div class="module-spread"><h2><?= module_h($c['display_name']) ?></h2><?= $open ? '' : module_status('Complet', 'off') ?></div>
              <?php if ($c['headline']): ?><p><?= module_h($c['headline']) ?></p><?php endif; ?>
              <p class="module-meta"><?= module_icon('location') ?> <?= module_h($c['cities_served'] ?: (string)$c['city']) ?></p>
              <?php if ($c['specialties']): ?><ul class="module-specs"><?php foreach (array_slice(array_filter(array_map('trim', explode(',', (string)$c['specialties']))), 0, 4) as $s): ?><li><?= module_h($s) ?></li><?php endforeach; ?></ul><?php endif; ?>
              <div class="module-spread"><span class="module-favorite-price">dès <?= module_h(module_format_money((string)$c['from_price'], (string)$c['currency'])) ?> <span class="module-meta">/ invité</span></span>
                <a class="module-button module-button-small" href="book.php?chef=<?= module_h($c['public_id']) ?>">Découvrir<?= module_icon('arrow-right') ?></a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif;
    module_page_end();
    exit;
}

/* Profil du chef et réservation -------------------------------------------- */
$business = module_public_business($db, $chefId);
if (!$business) {
    synkra_render_status_page(404, 'Chef introuvable', 'Ce chef n’existe pas ou ne propose plus de prestations.', [['label' => 'Voir les chefs', 'href' => 'book.php']]);
}
$profile = chef_profile($db, $business['id']);
$menus = chef_menus($db, $business['id'], true);
$tz = (string)$business['time_zone'];
$errors = [];
$earliest = (new DateTimeImmutable('today 20:00', new DateTimeZone($tz)))->modify('+' . (int)$profile['min_notice_days'] . ' days');
$values = ['event_at' => $earliest->format('Y-m-d\TH:i'), 'guests' => (string)max(2, (int)$profile['min_guests'], (int)($menus[0]['min_guests'] ?? 0)), 'occasion' => 'dinner',
    'city' => (string)$business['city'], 'menu' => (string)($menus[0]['public_id'] ?? '')];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = array_merge($values, array_filter($_POST, 'is_string'));
    try {
        module_require_post_csrf();
        if (!auth_rate_allowed('chef-book', (string)$user['id'], 10, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
        $bookingId = chef_book($db, (int)$user['id'], $business, $_POST);
        module_audit($db, (int)$user['id'], $business['id'], 'chef.booking_requested', 'chef_booking', null, ['booking' => $bookingId]);
        module_flash('notice', 'Demande envoyée ! ' . $business['display_name'] . ' vous répond rapidement.');
        module_redirect_after_post('mine.php');
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
}
$currency = (string)$profile['currency'];
$open = (int)$profile['is_accepting'] === 1;
$value = static fn(string $key): string => (string)($values[$key] ?? '');

module_page_start($business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'icon' => 'chef', 'eyebrow' => 'Chef à domicile',
    'subtitle' => (string)($profile['headline'] ?: 'Un repas d’exception, cuisiné chez vous.'), 'back' => ['Tous les chefs', 'book.php']]);
?>
<?php if (!$open): ?><p class="module-flash module-flash-error" role="status"><?= module_icon('clock') ?>Ce chef est complet pour le moment.</p><?php endif; ?>
<?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>

<?php if ($profile['bio'] || $profile['specialties'] || !empty($profile['extras']) || !empty($profile['diets'])): ?>
<section class="module-card">
  <?php if ($profile['bio']): ?><p><?= nl2br(module_h((string)$profile['bio'])) ?></p><?php endif; ?>
  <dl class="module-facts">
    <?php if ($profile['specialties']): ?><div><dt>Spécialités</dt><dd><?= module_h((string)$profile['specialties']) ?></dd></div><?php endif; ?>
    <div><dt>Se déplace à</dt><dd><?= module_h((string)($profile['cities_served'] ?: $business['city'])) ?></dd></div>
    <div><dt>Invités</dt><dd><?= (int)$profile['min_guests'] ?> à <?= (int)$profile['max_guests'] ?></dd></div>
    <div><dt>Réserver</dt><dd><?= (int)$profile['min_notice_days'] ?> jour(s) avant</dd></div>
  </dl>
  <?php if (!empty($profile['tasting'])): ?><p class="module-chef-tasting"><?= module_icon('utensils') ?><span><strong>Dégustation</strong> <?= module_h((string)$profile['tasting']) ?></span></p><?php endif; ?>
  <?php if (!empty($profile['diets'])): ?>
    <h3 class="module-exp-label">Régimes acceptés</h3>
    <ul class="module-room-amenities"><?php foreach (array_filter(array_map('trim', explode(',', (string)$profile['diets'])), 'strlen') as $diet): ?><li><?= module_icon('leaf') ?><?= module_h(mb_strtoupper(mb_substr($diet, 0, 1)) . mb_substr($diet, 1)) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if (($extras = chef_extras($profile['extras'] ?? null)) !== []): ?>
    <h3 class="module-exp-label">Options en plus (à demander dans « Remarques et options »)</h3>
    <ul class="module-exp-extras"><?php foreach ($extras as [$extraName, $extraPrice]): ?><li><?= module_icon('plus') ?><span><strong><?= module_h($extraName) ?></strong><?= $extraPrice !== '' ? ' ' . module_h($extraPrice) : '' ?></span></li><?php endforeach; ?></ul>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php $chefDishes = chef_dishes($db, $business['id']); $menuPhotos = chef_menu_photo_map($db); ?>
<?php if ($chefDishes !== []): ?>
<section class="module-card">
  <h2><?= module_icon('utensils') ?>Les plats du chef</h2>
  <p class="module-hint">Chaque plat avec sa composition. Les menus ci-dessous les servent en table complète.</p>
  <ul class="module-chef-dishes">
    <?php foreach ($chefDishes as $dish): ?>
      <li><?php if ($dish['photo_path']): ?><img src="<?= module_h(module_url((string)$dish['photo_path'])) ?>" alt="<?= module_h((string)$dish['name']) ?>" loading="lazy"><?php endif; ?>
        <div><strong><?= module_h((string)$dish['name']) ?></strong><?php if ($dish['composition']): ?><span class="module-meta"><?= module_h((string)$dish['composition']) ?></span><?php endif; ?></div></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<form method="post" id="chef-booking" class="module-checkout" data-quote="chef" data-currency="<?= module_h($currency) ?>" data-travel-fee="<?= module_h((string)$profile['travel_fee']) ?>">
  <section class="module-card">
    <?= module_form_tokens() ?><input type="hidden" name="chef" value="<?= module_h($business['public_id']) ?>">
    <h2><?= module_icon('utensils') ?>Choisissez un menu</h2>
    <?php if ($menus === []): ?><?= module_empty_state('chef', 'Pas encore de menu', 'Ce chef prépare sa carte.') ?><?php endif; ?>
    <ul class="module-dishes">
      <?php foreach ($menus as $menu): ?>
        <li class="module-dish">
          <label class="module-check"><input type="radio" name="menu" value="<?= module_h($menu['public_id']) ?>" data-price="<?= module_h((string)$menu['price_per_guest']) ?>" <?= $value('menu') === $menu['public_id'] ? 'checked' : '' ?> required>
            <span><strong><?= module_h($menu['title']) ?></strong> <span class="module-meta">· <?= module_h(CHEF_CUISINES[$menu['cuisine']]) ?> · dès <?= (int)$menu['min_guests'] ?> invités</span>
              <?php if ($menu['description']): ?><br><span class="module-meta"><?= module_h($menu['description']) ?></span><?php endif; ?></span></label>
          <span class="module-dish-price"><?= module_h(module_format_money((string)((float)$menu['price_per_guest'] * (int)$menu['min_guests']), $currency)) ?> <span class="module-meta">la table de <?= (int)$menu['min_guests'] ?></span><br><span class="module-meta"><?= module_h(module_format_money((string)$menu['price_per_guest'], $currency)) ?> / invité</span></span>
          <div class="module-dish-wide">
            <?php $menuPhoto = $menuPhotos[$menu['public_id']] ?? null; ?>
            <?php if ($menuPhoto !== null): ?><img class="module-chef-menu-photo" src="<?= module_h(module_url($menuPhoto)) ?>" alt="" loading="lazy"><?php endif; ?>
            <ol class="module-courses"><?php foreach (explode("\n", (string)$menu['courses']) as $course): $courseDish = chef_course_dish($course, $chefDishes); ?><li<?= $courseDish && $courseDish['photo_path'] ? ' class="has-photo"' : '' ?>><span class="module-course-row"><?php if ($courseDish && $courseDish['photo_path']): ?><img src="<?= module_h(module_url((string)$courseDish['photo_path'])) ?>" alt="" loading="lazy"><?php endif; ?><span><?= module_h($course) ?><?php if ($courseDish && $courseDish['composition']): ?><small><?= module_h((string)$courseDish['composition']) ?></small><?php endif; ?></span></span></li><?php endforeach; ?></ol>
            <ul class="module-specs">
              <?php if ((int)$menu['includes_groceries'] === 1): ?><li><?= module_icon('cart') ?>Courses comprises</li><?php endif; ?>
              <?php if ((int)$menu['includes_service'] === 1): ?><li><?= module_icon('sparkle') ?>Service à table et vaisselle</li><?php endif; ?>
              <?php if ((int)($menu['includes_cleanup'] ?? 0) === 1): ?><li><?= module_icon('check') ?>Rangement compris</li><?php endif; ?>
            </ul>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <aside>
    <section class="module-card">
      <h2><?= module_icon('calendar') ?>Votre repas</h2>
      <div class="module-form">
        <label for="event_at">Date et heure</label>
        <input id="event_at" name="event_at" type="datetime-local" required min="<?= module_h($earliest->format('Y-m-d') . 'T00:00') ?>" value="<?= module_h($value('event_at')) ?>">
        <div class="module-row">
          <div><label for="guests">Invités</label><input id="guests" name="guests" type="number" required min="<?= (int)$profile['min_guests'] ?>" max="<?= (int)$profile['max_guests'] ?>" value="<?= module_h($value('guests')) ?>"></div>
          <div><label for="occasion">Occasion</label><select id="occasion" name="occasion"><?php foreach (CHEF_OCCASIONS as $k => $l): ?><option value="<?= $k ?>" <?= $value('occasion') === $k ? 'selected' : '' ?>><?= module_h($l) ?></option><?php endforeach; ?></select></div>
        </div>
        <label for="address">Adresse</label>
        <input id="address" name="address" maxlength="255" required autocomplete="street-address" value="<?= module_h($value('address')) ?>">
        <div class="module-row">
          <div><label for="city_field">Ville</label><input id="city_field" name="city" maxlength="100" required value="<?= module_h($value('city')) ?>"></div>
          <div><label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="<?= module_h($value('contact_phone')) ?>"></div>
        </div>
        <label for="dietary_notes">Remarques et options : allergies, régime, serveur, décoration… <span class="module-optional">(facultatif)</span></label>
        <textarea id="dietary_notes" name="dietary_notes" rows="2" maxlength="500" placeholder="Une invitée sans gluten, pas de fruits de mer…"><?= module_h($value('dietary_notes')) ?></textarea>
      </div>
      <dl class="module-summary module-form-spaced">
        <div><dt>Menu × invités</dt><dd data-out="food">—</dd></div>
        <div><dt>Déplacement</dt><dd><?= module_h(module_format_money((string)$profile['travel_fee'], $currency)) ?></dd></div>
        <div class="is-total"><dt>Total</dt><dd data-out="total">—</dd></div>
      </dl>
      <div class="module-actions"><button class="module-button" type="submit" <?= $open && $menus !== [] ? '' : 'disabled' ?>><?= module_icon('send') ?>Envoyer la demande</button></div>
      <p class="module-hint">Le chef confirme sous 24 h. Annulation gratuite jusqu’à 48 h avant le repas.</p>
    </section>
  </aside>
</form>
<?php
module_page_end();
