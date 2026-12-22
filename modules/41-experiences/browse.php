<?php
declare(strict_types=1);

/**
 * Module 41 — Expériences (client).
 *   browse.php                                  → cours de cuisine et excursions
 *   browse.php?host=<uuid>                      → activités et prochaines séances
 *   browse.php?host=<uuid>&session=<uuid>       → réserver sa place
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/experiences.php';
require_once __DIR__ . '/exp_photos.php';

$user = module_require_user('modules/41-experiences/browse.php');
$db = auth_db();
$hostId = module_input($_GET, 'host') ?? module_input($_POST, 'host') ?? '';

/* Organisateurs ----------------------------------------------------------- */
if ($hostId === '') {
    $type = exp_category(module_input($_GET, 'type'));
    $category = EXP_CATEGORIES[$type];
    $city = mb_substr(trim(module_input($_GET, 'city') ?? ''), 0, 100);
    $hosts = exp_providers($db, $city, $type);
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
    <?php if ($hosts === []): ?>
      <section class="module-card"><?= module_empty_state($category['icon'], $category['empty'], 'Essayez une autre ville ou revenez bientôt.') ?></section>
    <?php else: ?>
      <div class="module-favorites">
        <?php foreach ($hosts as $i => $h): $tour = exp_is_tour((string)$h['type_key']); $hostPhoto = exp_place_photo((string)$h['type_key'], (string)$h['public_id']); ?>
          <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
            <div class="module-favorite-art<?= $hostPhoto ? ' has-photo is-cover' : '' ?>" aria-hidden="true"><?php if ($hostPhoto): ?><img src="<?= module_h(module_url($hostPhoto)) ?>" alt="" loading="lazy"><?php else: ?><?= module_icon($tour ? 'compass' : 'tajine') ?><?php endif; ?><span class="module-art-label"><?= (int)$h['experiences'] ?> activité(s)</span></div>
            <div class="module-favorite-body">
              <h2><?= module_h($h['display_name']) ?></h2>
              <p class="module-meta"><?= module_h($h['type_name']) ?> · <?= module_icon('location') ?> <?= module_h((string)$h['city']) ?></p>
              <p class="module-meta"><?= module_icon('calendar') ?> Prochaine séance le <?= module_h(module_format_datetime((string)$h['next_at'])) ?></p>
              <div class="module-spread"><span class="module-favorite-price">dès <?= module_h(module_format_money((string)$h['from_price'], (string)$h['currency'])) ?> <span class="module-meta">/ pers.</span></span>
                <a class="module-button module-button-small" href="browse.php?host=<?= module_h($h['public_id']) ?>">Voir<?= module_icon('arrow-right') ?></a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif;
    module_page_end();
    exit;
}

/* Un organisateur --------------------------------------------------------- */
$business = module_public_business($db, $hostId);
if (!$business) synkra_render_status_page(404, 'Organisateur introuvable', 'Cette page n’existe pas ou n’est plus en ligne.', [['label' => 'Tous les services', 'href' => '../00-services/index.php']]);
$tz = (string)$business['time_zone'];
$hostType = module_business_type_key($db, $business['id']);
$tour = exp_is_tour($hostType);
module_nav_type($hostType);
$values = ['participants' => '2', 'session' => module_input($_GET, 'session') ?? ''];
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = array_merge($values, array_filter($_POST, 'is_string'));
    try {
        module_require_post_csrf();
        if (!auth_rate_allowed('experience-book', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de réservations en peu de temps. Réessayez dans un moment.', 429);
        $bookingId = exp_book($db, (int)$user['id'], $business, $_POST);
        module_audit($db, (int)$user['id'], $business['id'], 'experience.booked', 'experience_booking', null, ['booking' => $bookingId]);
        module_flash('notice', 'C’est réservé ! Retrouvez le point de rendez-vous dans « Mes activités ».');
        module_redirect_after_post('mine.php');
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
}
$catalog = exp_catalog($db, $business['id']);
$chosen = null;
$chosenExperience = null;
foreach ($catalog as $experience) foreach ($experience['sessions'] as $session) {
    if ($session['public_id'] === strtolower((string)$values['session'])) { $chosen = $session; $chosenExperience = $experience; }
}
$value = static fn(string $key): string => (string)($values[$key] ?? '');

module_page_start($business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'icon' => $tour ? 'compass' : 'tajine', 'eyebrow' => module_business_type_name($db, $business['id']) . ' · ' . $business['city'],
    'subtitle' => $chosen ? 'Dernière étape : combien serez-vous ?' : 'Choisissez une activité et une date : la place est réservée tout de suite.',
    'back' => $chosen ? ['Toutes les dates', 'browse.php?host=' . $business['public_id']] : [EXP_CATEGORIES[exp_category($hostType)]['title'], 'browse.php?type=' . exp_category($hostType)]]);
?>
<?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>

<?php if (!$chosen): ?>
  <?php if ($catalog === []): ?>
    <section class="module-card"><?= module_empty_state('calendar', 'Pas de séance à venir', 'Revenez bientôt : de nouvelles dates arrivent.') ?></section>
  <?php else: foreach ($catalog as $i => $e): [$kindLabel, $kindIcon] = EXP_KINDS[$e['kind']]; ?>
    <section class="module-card" data-reveal>
      <?php if ($activityPhoto = exp_activity_photo($hostType, $e, (string)$business['public_id'])): ?><img class="module-exp-photo" src="<?= module_h(module_url($activityPhoto)) ?>" alt="" loading="lazy"><?php endif; ?>
      <?= module_popular_badge($e) ?>
      <div class="module-card-head"><h2><?= module_icon($kindIcon) ?><?= module_h($e['title']) ?></h2>
        <span class="module-favorite-price"><?= module_h(module_format_money((string)$e['price_per_person'], (string)$e['currency'])) ?> <span class="module-meta">/ pers.</span></span></div>
      <?php if ($e['description']): ?><p><?= module_h($e['description']) ?></p><?php endif; ?>
      <ul class="module-specs">
        <li><?= module_h($kindLabel) ?></li><li><?= module_icon('clock') ?><?= module_h(exp_duration((int)$e['duration_minutes'])) ?></li>
        <li><?= module_icon('users') ?><?= (int)$e['max_group'] ?> pers. max.</li>
        <?php if ($e['languages']): ?><li><?= module_h($e['languages']) ?></li><?php endif; ?>
        <?php if ($e['meeting_point']): ?><li><?= module_icon('location') ?><?= module_h($e['meeting_point']) ?></li><?php endif; ?>
        <?php if (!empty($e['level'])): ?><li><?= module_icon('gauge') ?>Niveau : <?= module_h($e['level']) ?></li><?php endif; ?>
        <?php if ((int)($e['vegetarian_option'] ?? 0) === 1): ?><li><?= module_icon('leaf') ?>Option végétarienne</li><?php endif; ?>
      </ul>
      <?php if (($recipes = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)($e['recipes'] ?? '')) ?: [])))) !== []): ?>
        <p class="module-exp-label">Recettes apprises</p>
        <ul class="module-specs module-exp-recipes"><?php foreach ($recipes as $recipe): ?><li><?= module_icon('utensils') ?><?= module_h($recipe) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <?php if (($included = exp_includes($e['includes'])) !== []): ?>
        <p class="module-exp-label">Inclus</p>
        <ul class="module-specs module-exp-included"><?php foreach ($included as $thing): ?><li><?= module_icon('check') ?><?= module_h($thing) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <?php if (!empty($e['partner_restaurant']) || !empty($e['guide_info'])): ?>
        <ul class="module-exp-extras">
          <?php if (!empty($e['partner_restaurant'])): ?><li><?= module_icon('utensils') ?><span><strong>Repas</strong> <?= module_h($e['partner_restaurant']) ?></span></li>
            <?php if (($mealPhotos = exp_meal_photos($e)) !== []): ?><li class="module-exp-meal-photos"><?php foreach ($mealPhotos as $mealPhoto): ?><img src="<?= module_h(module_url($mealPhoto)) ?>" alt="Le repas : <?= module_h($e['partner_restaurant']) ?>" loading="lazy"><?php endforeach; ?></li><?php endif; ?>
          <?php endif; ?>
          <?php if (!empty($e['guide_info'])): ?><li><?= module_icon('user') ?><span><strong><?= $e['kind'] !== 'cooking_class' ? 'Guide' : (str_starts_with((string)$e['guide_info'], 'Cheffe') ? 'Cheffe' : 'Chef') ?></strong> <?= module_h($e['guide_info']) ?></span></li><?php endif; ?>
        </ul>
      <?php endif; ?>
      <?php if (($steps = exp_program($e['program'] ?? null)) !== []): ?>
        <details class="module-exp-program"<?= $i === 0 ? ' open' : '' ?>>
          <summary><?= module_icon('clock') ?>Programme heure par heure</summary>
          <ol><?php foreach ($steps as [$time, $text]): ?><li><?php if ($time !== ''): ?><time><?= module_h($time) ?></time><?php endif; ?><span><?= module_h($text) ?></span></li><?php endforeach; ?></ol>
        </details>
      <?php endif; ?>
      <h3>Prochaines dates</h3>
      <div class="module-slots">
        <?php foreach ($e['sessions'] as $s): $left = (int)$s['seats_left']; ?>
          <?php if ($left > 0): ?>
            <a class="module-slot" href="browse.php?<?= module_h(http_build_query(['host' => $business['public_id'], 'session' => $s['public_id']])) ?>"><strong><?= module_h(module_format_datetime($s['starts_at'], $tz)) ?></strong><span><?= $left ?> place(s)</span></a>
          <?php else: ?>
            <span class="module-slot is-off"><strong><?= module_h(module_format_datetime($s['starts_at'], $tz)) ?></strong><span>Complet</span></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; endif; ?>
  <?= exp_galleries($hostType, (string)$business['public_id']) ?>

<?php else: $price = (string)$chosenExperience['price_per_person']; $cur = (string)$chosenExperience['currency']; ?>
  <form method="post" class="module-checkout" data-quote="experience" data-price="<?= module_h($price) ?>" data-currency="<?= module_h($cur) ?>">
    <section class="module-card">
      <?= module_form_tokens() ?><input type="hidden" name="host" value="<?= module_h($business['public_id']) ?>"><input type="hidden" name="session" value="<?= module_h($chosen['public_id']) ?>">
      <h2><?= module_icon(EXP_KINDS[$chosenExperience['kind']][1]) ?><?= module_h($chosenExperience['title']) ?></h2>
      <p class="module-meta"><?= module_icon('calendar') ?> <?= module_h(module_format_datetime($chosen['starts_at'], $tz)) ?> · <?= module_h(exp_duration((int)$chosenExperience['duration_minutes'])) ?><?= $chosenExperience['meeting_point'] ? ' · ' . module_h($chosenExperience['meeting_point']) : '' ?></p>
      <div class="module-form module-form-spaced">
        <label for="participants">Nombre de personnes</label>
        <div class="module-qty"><button type="button" data-step="-1" aria-label="Une personne de moins">−</button><input id="participants" name="participants" type="number" min="1" max="<?= (int)$chosen['seats_left'] ?>" required value="<?= module_h($value('participants')) ?>"><button type="button" data-step="1" aria-label="Une personne de plus">+</button></div>
        <p class="module-hint"><?= (int)$chosen['seats_left'] ?> place(s) restante(s) pour cette séance.</p>
        <label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="<?= module_h($value('contact_phone')) ?>">
        <label for="notes">Remarques <span class="module-optional">(facultatif)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="<?= $tour ? 'Hôtel de prise en charge, âge des enfants…' : 'Allergies, régime végétarien, âge des enfants…' ?>"><?= module_h($value('notes')) ?></textarea>
      </div>
    </section>
    <aside>
      <section class="module-card">
        <h2><?= module_icon('tag') ?>Votre prix</h2>
        <dl class="module-summary">
          <div><dt>Prix par personne</dt><dd><?= module_h(module_format_money($price, $cur)) ?></dd></div>
          <div class="is-total"><dt>Total</dt><dd data-out="total"><?= module_h(module_format_money(module_from_cents(max(1, (int)$value('participants')) * module_cents($price)), $cur)) ?></dd></div>
        </dl>
        <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('check') ?>Réserver ma place</button></div>
        <p class="module-hint">Réservation immédiate. Paiement sur place. Annulation gratuite jusqu’à <?= EXP_CANCEL_HOURS ?> h avant.</p>
      </section>
    </aside>
  </form>
<?php endif;
module_page_end();
