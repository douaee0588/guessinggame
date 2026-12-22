<?php
declare(strict_types=1);

/**
 * Module 42 — Rendez-vous (client).
 *   browse.php                                         → hammams, studios photo, chauffeurs
 *   browse.php?place=<uuid>                            → prestations
 *   browse.php?place=<uuid>&service=<uuid>&date=…      → créneaux du jour
 *   browse.php?place=<uuid>&service=<uuid>&date=…&time=HH:MM → coordonnées et envoi
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once __DIR__ . '/appointments.php';
require_once __DIR__ . '/place_photos.php';

$user = module_require_user('modules/42-appointments/browse.php');
$db = auth_db();
$placeId = module_input($_GET, 'place') ?? module_input($_POST, 'place') ?? '';

/* Établissements ---------------------------------------------------------- */
if ($placeId === '') {
    $type = appt_category(module_input($_GET, 'type'));
    $category = APPT_CATEGORIES[$type];
    $city = mb_substr(trim(module_input($_GET, 'city') ?? ''), 0, 100);
    $places = appt_providers($db, $city, $type);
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
    <?php if ($places === []): ?>
      <section class="module-card"><?= module_empty_state($category['icon'], $category['empty'], 'Essayez une autre ville.') ?></section>
    <?php else: ?>
      <div class="module-favorites">
        <?php foreach ($places as $i => $p): $vocab = appt_vocab((string)$p['type_key']); $placePhoto = appt_place_photo((string)$p['type_key'], (string)$p['public_id']); ?>
          <article class="module-favorite module-tone-<?= $i % 4 ?>" data-reveal>
            <div class="module-favorite-art<?= $placePhoto ? ' has-photo is-cover' : '' ?>" aria-hidden="true"><?php if ($placePhoto): ?><img src="<?= module_h(module_url($placePhoto)) ?>" alt="" loading="lazy"><?php else: ?><?= module_icon($vocab['icon']) ?><?php endif; ?><span class="module-art-label"><?= (int)$p['services'] ?> prestation(s)</span></div>
            <div class="module-favorite-body">
              <h2><?= module_h($p['display_name']) ?></h2>
              <p class="module-meta"><?= module_h($p['type_name']) ?> · <?= module_icon('location') ?> <?= module_h((string)$p['city']) ?></p>
              <div class="module-spread"><span class="module-favorite-price">dès <?= module_h(module_format_money((string)$p['from_price'], (string)$p['currency'])) ?></span>
                <a class="module-button module-button-small" href="browse.php?place=<?= module_h($p['public_id']) ?>">Réserver<?= module_icon('arrow-right') ?></a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif;
    module_page_end();
    exit;
}

/* Un établissement -------------------------------------------------------- */
$business = module_public_business($db, $placeId);
if (!$business) synkra_render_status_page(404, 'Établissement introuvable', 'Cette page n’existe pas ou n’est plus en ligne.', [['label' => 'Tous les services', 'href' => '../00-services/index.php']]);
$tz = (string)$business['time_zone'];
$typeKey = module_business_type_key($db, $business['id']);
$vocab = appt_vocab($typeKey);
module_nav_type($typeKey);
$settings = appt_settings($db, $business['id']);
$services = isset($settings['is_new']) ? [] : appt_services($db, $business['id'], true);
$serviceKey = strtolower((string)(module_input($_GET, 'service') ?? module_input($_POST, 'service') ?? ''));
$service = null;
foreach ($services as $s) if ($s['public_id'] === $serviceKey) $service = $s;
$days = appt_bookable_days($settings, $tz);
$date = (string)(module_input($_GET, 'date') ?? module_input($_POST, 'date') ?? ($days[0] ?? ''));
$time = (string)(module_input($_GET, 'time') ?? module_input($_POST, 'time') ?? '');
$values = ['people' => '1'];
$errors = [];

if ($service && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = array_merge($values, array_filter($_POST, 'is_string'));
    try {
        module_require_post_csrf();
        if (!auth_rate_allowed('appointment-book', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
        [$appointmentId, $status] = appt_book($db, (int)$user['id'], $business, $_POST);
        module_audit($db, (int)$user['id'], $business['id'], 'appointment.requested', 'appointment', null, ['appointment' => $appointmentId]);
        module_flash('notice', $status === 'confirmed' ? 'Rendez-vous confirmé chez ' . $business['display_name'] . ' !' : 'Demande envoyée : ' . $business['display_name'] . ' vous confirme rapidement.');
        module_redirect_after_post('mine.php');
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    }
}
$slots = $service ? appt_slots($db, $settings, $tz, $service, $date) : [];
$chosen = null;
foreach ($slots as $slot) if ($slot['time'] === $time && $slot['free']) $chosen = $slot;
$value = static fn(string $key): string => (string)($values[$key] ?? '');
$link = static fn(array $extra): string => 'browse.php?' . http_build_query(['place' => $business['public_id']] + $extra);

module_page_start($business['display_name'], ['shop' => $business['public_id'], 'area' => 'client', 'icon' => $vocab['icon'], 'eyebrow' => module_business_type_name($db, $business['id']) . ' · ' . $business['city'],
    'subtitle' => !$service ? 'Choisissez votre prestation.' : ($chosen ? 'Dernière étape : vos coordonnées.' : 'Choisissez le jour puis l’heure.'),
    'back' => $service ? ['Toutes les prestations', $link([])] : [APPT_CATEGORIES[appt_category($typeKey)]['title'], 'browse.php?type=' . appt_category($typeKey)]]);
?>
<?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?= module_steps(['service' => 'Prestation', 'slot' => 'Jour et heure', 'details' => 'Coordonnées'], !$service ? 'service' : ($chosen ? 'details' : 'slot')) ?>

<?php if (!$service): ?>
  <?php if ($services === []): ?>
    <section class="module-card"><?= module_empty_state($vocab['icon'], 'Rien à réserver pour l’instant', 'Cet établissement prépare ses prestations.') ?></section>
  <?php else: ?>
    <?php if (!empty($settings['languages'])): ?>
      <section class="module-card module-appt-hours">
        <h2><?= module_icon('message') ?>Nos chauffeurs parlent</h2>
        <ul><li><strong><?= module_h((string)$settings['languages']) ?></strong><span>Accueil avec une pancarte à votre nom, prix fixe annoncé à l’avance.</span></li></ul>
      </section>
    <?php endif; ?>
    <?php if (!empty($settings['women_hours']) || !empty($settings['men_hours'])): ?>
      <section class="module-card module-appt-hours">
        <h2><?= module_icon('clock') ?>Horaires du hammam</h2>
        <ul>
          <?php if (!empty($settings['women_hours'])): ?><li><strong>Femmes</strong><span><?= module_h((string)$settings['women_hours']) ?></span></li><?php endif; ?>
          <?php if (!empty($settings['men_hours'])): ?><li><strong>Hommes</strong><span><?= module_h((string)$settings['men_hours']) ?></span></li><?php endif; ?>
        </ul>
      </section>
    <?php endif; ?>
    <section class="module-card">
      <ul class="module-list">
        <?php foreach ($services as $i => $s): $photo = appt_service_photo($typeKey, $s, $business['public_id']); ?>
          <li class="module-list-item">
            <?php if ($photo): ?><img class="module-spa-photo" src="<?= module_h(module_url($photo)) ?>" alt="" loading="lazy">
            <?php else: ?><span class="module-avatar module-avatar-square module-tone-<?= $i % 4 ?>" aria-hidden="true"><?= module_icon($vocab['icon']) ?></span><?php endif; ?>
            <div>
              <?= module_popular_badge($s) ?><?= (int)($s['is_pack'] ?? 0) === 1 ? '<span class="module-pack-badge">' . module_icon('sparkle') . 'Pack</span>' : '' ?><div class="module-spread"><strong><?= module_h($s['name']) ?><?= $s['offer'] ?? null ? '<br>' . offer_badge_html($s) : '' ?></strong><span class="module-favorite-price"><?= offer_old_price_html($s, (string)$s['currency']) ?><?= module_h(module_format_money((string)$s['price'], (string)$s['currency'])) ?></span></div>
              <?php if ($s['description']): ?><p class="module-meta"><?= module_h($s['description']) ?></p><?php endif; ?>
              <?php if (($parts = appt_includes($s['includes'] ?? null)) !== []): ?>
                <details class="module-appt-includes"><summary><?= (int)($s['is_pack'] ?? 0) === 1 ? 'Ce que comprend le pack' : match ($typeKey) { 'photo_studio' => 'Ce que comprend la séance', 'driver_service' => 'Ce que comprend le trajet', default => 'Ce que comprend le soin' } ?> (<?= count($parts) ?>)</summary>
                  <ul><?php foreach ($parts as $part): ?><li><?= module_icon('check') ?><?= module_h($part) ?></li><?php endforeach; ?></ul></details>
              <?php endif; ?>
              <div class="module-spread"><ul class="module-specs"><?php foreach (appt_service_specs($s) as [$specIcon, $specText]): ?><li><?= module_icon($specIcon) ?><?= module_h($specText) ?></li><?php endforeach; ?></ul>
                <a class="module-button module-button-small" href="<?= module_h($link(['service' => $s['public_id']])) ?>">Choisir<?= module_icon('arrow-right') ?></a></div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?= appt_galleries($typeKey, $business['public_id']) ?>
  <?php endif; ?>

<?php elseif (!$chosen): ?>
  <section class="module-card">
    <?php $servicePhoto = appt_service_photo($typeKey, $service, $business['public_id']); if ($servicePhoto): ?><img class="module-spa-cover" src="<?= module_h(module_url($servicePhoto)) ?>" alt=""><?php endif; ?>
    <div class="module-card-head"><h2><?= module_icon($vocab['icon']) ?><?= module_h($service['name']) ?></h2><span class="module-meta"><?= (int)$service['duration_minutes'] ?> min · <?= module_h(module_format_money((string)$service['price'], (string)$service['currency'])) ?></span></div>
    <nav class="module-day-tabs" aria-label="Choisir le jour">
      <?php foreach ($days as $d): $dt = new DateTimeImmutable($d); ?>
        <a href="<?= module_h($link(['service' => $service['public_id'], 'date' => $d])) ?>" <?= $d === $date ? 'aria-current="date"' : '' ?>><span><?= APPT_DAYS[(int)$dt->format('w')] ?></span><strong><?= $dt->format('j') ?></strong><span><?= module_h(['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int)$dt->format('n') - 1]) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <?php $free = array_filter($slots, static fn($s) => $s['free']); ?>
    <?php if ($free === []): ?>
      <?= module_empty_state('calendar', 'Plus de créneau ce jour-là', 'Choisissez un autre jour.') ?>
    <?php else: ?>
      <div class="module-slots module-slots-compact">
        <?php foreach ($slots as $slot): ?>
          <?php if ($slot['free']): ?><a class="module-slot" href="<?= module_h($link(['service' => $service['public_id'], 'date' => $date, 'time' => $slot['time']])) ?>"><strong><?= $slot['time'] ?></strong></a>
          <?php else: ?><span class="module-slot is-off" aria-label="<?= $slot['time'] ?> complet"><strong><?= $slot['time'] ?></strong></span><?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

<?php else: $needsAddress = (int)$service['needs_address'] === 1; ?>
  <form method="post" class="module-checkout">
    <section class="module-card">
      <?= module_form_tokens() ?><input type="hidden" name="place" value="<?= module_h($business['public_id']) ?>"><input type="hidden" name="service" value="<?= module_h($service['public_id']) ?>">
      <input type="hidden" name="date" value="<?= module_h($date) ?>"><input type="hidden" name="time" value="<?= module_h($time) ?>">
      <h2><?= module_icon($vocab['icon']) ?><?= module_h($service['name']) ?></h2>
      <p class="module-meta"><?= module_icon('calendar') ?> <?= module_h(module_format_datetime($chosen['starts_at'], $tz)) ?> → <?= module_h(substr(module_format_datetime($chosen['ends_at'], $tz), -5)) ?> · <a href="<?= module_h($link(['service' => $service['public_id'], 'date' => $date])) ?>">changer</a></p>
      <div class="module-form module-form-spaced">
        <?php if ($needsAddress): ?>
          <label for="pickup_address">Adresse de prise en charge</label><input id="pickup_address" name="pickup_address" maxlength="200" required value="<?= module_h($value('pickup_address')) ?>" placeholder="Aéroport Marrakech-Menara, terminal 1">
          <label for="destination">Destination</label><input id="destination" name="destination" maxlength="200" required value="<?= module_h($value('destination')) ?>" placeholder="Riad Dar Anika, Médina">
        <?php endif; ?>
        <div class="module-row">
          <div><label for="people"><?= module_h($vocab['people']) ?></label><input id="people" name="people" type="number" min="1" max="20" value="<?= module_h($value('people')) ?>"></div>
          <div><label for="contact_phone">Téléphone</label><input id="contact_phone" name="contact_phone" type="tel" maxlength="30" required autocomplete="tel" value="<?= module_h($value('contact_phone')) ?>"></div>
        </div>
        <label for="notes">Remarques <span class="module-optional">(facultatif)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="<?= $needsAddress ? 'Numéro de vol, nombre de bagages, siège enfant…' : 'Préférences, allergies, tenue souhaitée…' ?>"><?= module_h($value('notes')) ?></textarea>
      </div>
    </section>
    <aside>
      <section class="module-card">
        <h2><?= module_icon('tag') ?>Récapitulatif</h2>
        <dl class="module-summary">
          <div><dt>Durée</dt><dd><?= (int)$service['duration_minutes'] ?> min</dd></div>
          <div class="is-total"><dt>Prix</dt><dd><?= module_h(module_format_money((string)$service['price'], (string)$service['currency'])) ?></dd></div>
        </dl>
        <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('send') ?><?= (int)$settings['auto_confirm'] === 1 ? 'Réserver' : 'Envoyer la demande' ?></button></div>
        <p class="module-hint"><?= (int)$settings['auto_confirm'] === 1 ? 'Confirmation immédiate.' : 'L’établissement confirme votre rendez-vous.' ?> Paiement sur place. Annulation en ligne jusqu’à <?= APPT_CANCEL_HOURS ?> h avant.</p>
      </section>
    </aside>
  </form>
<?php endif;
module_page_end();
