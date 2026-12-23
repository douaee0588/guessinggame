<?php
declare(strict_types=1);

/**
 * Module 43 — Salles et coworking (client), au même format que les autres services.
 *   browse.php?city=…        → tous les espaces publiés (bureaux, salles, postes)
 *   browse.php?space=<uuid>  → réservation d'un espace (date, heure, durée)
 * La réservation passe par le moteur commun (backend/reservations.php).
 */

require_once __DIR__ . '/../_core/bootstrap.php';
require_once SYNKRA_ROOT . '/backend/reservations.php';
require_once SYNKRA_ROOT . '/backend/transactional_email.php';
require_once SYNKRA_ROOT . '/backend/business_site_settings.php';
require_once SYNKRA_ROOT . '/backend/panoramas.php';

$user = module_require_user('modules/43-rooms/browse.php');
$db = auth_db();

const ROOM_TYPES = ['coworking' => 'Coworking', 'meeting' => 'Salle de réunion', 'desk' => 'Poste de travail', 'office' => 'Bureau privé'];
const ROOM_ERRORS = [
    'client_role_required' => 'Un compte client vérifié est nécessaire pour réserver.',
    'resource_unavailable' => 'Cet espace n’est pas réservable pour le moment.',
    'owner_cannot_reserve' => 'Vous ne pouvez pas réserver un espace de votre propre entreprise.',
    'date_required' => 'Choisissez une date valide.',
    'duration_invalid' => 'Choisissez une durée valide.',
    'guest_count_invalid' => 'Le nombre de personnes dépasse la capacité de l’espace.',
    'note_invalid' => 'La remarque doit faire moins de 500 caractères.',
    'business_closed' => 'L’espace est fermé ce jour-là. Choisissez une autre date.',
    'hours_unavailable' => 'Les horaires de ce jour ne sont pas encore disponibles.',
    'time_required' => 'Choisissez une heure de début (à l’heure ou à la demi-heure).',
    'outside_opening_hours' => 'Choisissez un créneau pendant les heures d’ouverture.',
    'start_too_soon' => 'Choisissez un début au moins 30 minutes après maintenant (demain pour une réservation à la journée).',
    'start_too_far' => 'Les réservations ouvrent jusqu’à 180 jours à l’avance.',
    'slot_unavailable' => 'Ce créneau est déjà pris. Choisissez une autre heure.',
];

$spaceSql = "SELECT rs.public_id, rs.resource_type, rs.name, rs.description, rs.cover_image_path, rs.panorama_image_path, rs.city, rs.capacity, rs.pricing_unit, rs.price, rs.currency, rs.month_price, rs.id AS resource_id,
        b.id AS business_id, b.public_id AS business_public_id, b.display_name AS business_name, b.time_zone
    FROM resources rs
    INNER JOIN businesses b ON b.id=rs.business_id AND b.verification_status='approved' AND b.operational_status='active'
    INNER JOIN business_types bt ON bt.id=b.business_type_id AND bt.type_key='coworking' AND bt.is_active=1
    INNER JOIN business_published_sites ps ON ps.business_id=b.id
    WHERE rs.status='active'";
$photos = array_column(business_site_hero_assets(), 'path');
$photo = static fn(array $s): ?string => business_media_offer('room', $s['resource_id'] ?? 0) ?? (in_array((string)$s['cover_image_path'], $photos, true) ? (string)$s['cover_image_path'] : null);
/**
 * Visite d'un espace : [photo, vraie photo 360° ?], ou null sans photo. Uniquement les photos de l'espace :
 * sa photo 360° (rapport 2:1) si elle existe, sinon sa photo ordinaire, où l'on se déplace en glissant.
 */
$tour = static function (array $s) use ($photo): ?array {
    $file = synkra_panorama_path($s['panorama_image_path'] ?? null);
    if ($file !== null) return [$file, synkra_panorama_is_full($file)];
    $file = $photo($s);
    return $file !== null ? [$file, false] : null;
};
$unit = static fn(array $s): string => $s['pricing_unit'] === 'day' ? 'jour' : 'heure';
/** Équipements de chaque espace (Wi-Fi rapide, imprimante, café et thé…), par id d'espace. */
$amenitiesFor = static function (PDO $db, array $ids): array {
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if ($ids === []) return [];
    try {
        $q = $db->prepare('SELECT ra.resource_id, a.amenity_key, a.label_fr FROM resource_amenities ra INNER JOIN amenities a ON a.id=ra.amenity_id
            WHERE ra.resource_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY a.id');
        $q->execute($ids);
    } catch (PDOException) { return []; }
    $out = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) $out[(int)$row['resource_id']][(string)$row['amenity_key']] = (string)$row['label_fr'];
    return $out;
};
const ROOM_AMENITY_ICONS = ['wifi' => 'bolt', 'wifi_fast' => 'bolt', 'parking' => 'car', 'air_conditioning' => 'leaf', 'wheelchair' => 'users',
    'projector' => 'eye', 'screen' => 'eye', 'coffee' => 'drop', 'tea' => 'leaf', 'kitchen' => 'utensils', 'printer' => 'download',
    'quiet_zone' => 'sparkle', 'access_24_7' => 'clock', 'lockers' => 'key', 'phone_booth' => 'message', 'whiteboard' => 'sliders',
    'terrace' => 'home', 'domiciliation' => 'building'];
$amenityChips = static function (array $list, int $max = 0): string {
    if (isset($list['wifi_fast'])) unset($list['wifi']);
    $html = '';
    $shown = $max > 0 ? array_slice($list, 0, $max, true) : $list;
    foreach ($shown as $key => $label) $html .= '<li>' . module_icon(ROOM_AMENITY_ICONS[$key] ?? 'check') . module_h($label) . '</li>';
    if ($max > 0 && count($list) > $max) $html .= '<li>+' . (count($list) - $max) . ' autres</li>';
    return $html === '' ? '' : '<ul class="module-room-amenities">' . $html . '</ul>';
};
$spaceId = strtolower(trim(module_input($_GET, 'space') ?? module_input($_POST, 'space') ?? ''));

/* Tous les espaces ------------------------------------------------------- */
if ($spaceId === '') {
    $city = mb_substr(trim(module_input($_GET, 'city') ?? ''), 0, 100);
    $q = $db->prepare($spaceSql . ($city !== '' ? ' AND rs.city LIKE ?' : '') . ' ORDER BY rs.city, rs.name, rs.id');
    $q->execute($city !== '' ? ['%' . $city . '%'] : []);
    $spaces = $q->fetchAll(PDO::FETCH_ASSOC);
    $amenities = $amenitiesFor($db, array_column($spaces, 'resource_id'));
    module_page_start('Salles et coworking', ['area' => 'client', 'icon' => 'building',
        'subtitle' => 'Bureaux, salles de réunion et postes de coworking, à l’heure ou à la journée.']);
    ?>
    <section class="module-card">
      <form method="get" class="module-filters">
        <div class="module-input-icon"><?= module_icon('location') ?><label class="module-sr-only" for="city">Ville</label>
          <input id="city" name="city" maxlength="100" value="<?= module_h($city) ?>" placeholder="Votre ville"></div>
        <button class="module-button" type="submit"><?= module_icon('search') ?>Chercher</button>
      </form>
    </section>
    <?php if ($spaces === []): ?>
      <section class="module-card"><?= module_empty_state('building', 'Aucun espace pour l’instant', 'Essayez une autre ville.') ?></section>
    <?php else: ?>
      <div class="module-favorites">
        <?php foreach ($spaces as $i => $s): $img = $photo($s); ?>
          <article class="module-favorite module-tone-<?= $i % 4 ?>">
            <div class="module-favorite-art<?= $img ? ' has-photo is-cover' : '' ?>" aria-hidden="true"><?php if ($img): ?><img src="<?= module_h(module_url($img)) ?>" alt="" loading="lazy"><?php else: ?><?= module_icon('building') ?><?php endif; ?><span class="module-art-label"><?= module_h(ROOM_TYPES[$s['resource_type']] ?? 'Espace') ?></span></div>
            <div class="module-favorite-body">
              <?php if ($visit = $tour($s)): ?><a class="salle-lien" href="browse.php?space=<?= module_h($s['public_id']) ?>#visite"><?= $visit[1] ? 'Visite 360°' : 'Tourner dans la photo' ?></a><?php endif; ?>
              <h2><?= module_h($s['name']) ?></h2>
              <p class="module-meta"><?= module_h($s['business_name']) ?> · <?= module_icon('location') ?> <?= module_h((string)$s['city']) ?></p>
              <?php if ($s['capacity'] !== null): ?><ul class="module-specs"><li>Jusqu’à <?= (int)$s['capacity'] ?> personne(s)</li></ul><?php endif; ?>
              <?= $amenityChips($amenities[(int)$s['resource_id']] ?? [], 4) ?>
              <?php if ($s['month_price'] !== null): ?><p class="module-meta">Aussi au mois : <?= module_h(module_format_money((string)$s['month_price'], (string)$s['currency'])) ?></p><?php endif; ?>
              <div class="module-spread"><span class="module-favorite-price"><?= module_h(module_format_money((string)$s['price'], (string)$s['currency'])) ?> <span class="module-meta">/ <?= $unit($s) ?></span></span>
                <a class="module-button module-button-small" href="browse.php?space=<?= module_h($s['public_id']) ?>">Réserver<?= module_icon('arrow-right') ?></a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif;
    module_page_end();
    exit;
}

/* Un espace -------------------------------------------------------------- */
$space = null;
if (module_is_uuid($spaceId)) {
    $q = $db->prepare($spaceSql . ' AND rs.public_id=? LIMIT 1');
    $q->execute([$spaceId]);
    $space = $q->fetch(PDO::FETCH_ASSOC) ?: null;
}
if (!$space) synkra_render_status_page(404, 'Espace introuvable', 'Cet espace n’existe pas ou n’est plus réservable.', [['label' => 'Salles et coworking', 'href' => 'browse.php']]);

$daily = $space['pricing_unit'] === 'day';
$tz = new DateTimeZone((string)$space['time_zone'] ?: 'Africa/Casablanca');
$values = ['date' => (new DateTimeImmutable('tomorrow', $tz))->format('Y-m-d'), 'start_time' => '09:00', 'duration_units' => '1', 'guest_count' => '1', 'note' => ''];
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    foreach (array_keys($values) as $k) if (is_string($_POST[$k] ?? null)) $values[$k] = $_POST[$k];
    try {
        module_require_post_csrf();
        if (!auth_rate_allowed('room-book', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
        $payload = ['resource_public_id' => $space['public_id'], 'date' => $values['date'], 'duration_units' => $values['duration_units'],
            'guest_count' => $values['guest_count'], 'note' => $values['note']];
        if (!$daily) $payload['start_time'] = $values['start_time'];
        $db->beginTransaction();
        $result = reservation_create_in_transaction($db, (int)$user['id'], $payload);
        $db->commit();
        if (isset($result['reservation']['public_id'])) {
            synkra_email_after_commit($db, 'reservation_created', static fn(): int => synkra_email_reservation_notice($db, (string)$result['reservation']['public_id'], 'created'));
        }
        module_flash('notice', 'Demande envoyée à ' . $space['business_name'] . ' ! Vous recevrez un e-mail dès qu’elle sera confirmée.');
        module_redirect_after_post(module_url('reservations.php?theme=platform'));
    } catch (ReservationEngineException $e) {
        if ($db->inTransaction()) $db->rollBack();
        $errors[] = ROOM_ERRORS[$e->errorCode] ?? 'La réservation n’a pas pu être envoyée. Réessayez.';
    } catch (ModuleException $e) {
        $errors[] = $e->getMessage();
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('SYNKRA room reservation failed.');
        $errors[] = 'Les réservations sont momentanément indisponibles. Réessayez.';
    }
}

$hoursQ = $db->prepare('SELECT weekday, is_closed, opens_at, closes_at FROM business_hours WHERE business_id=? ORDER BY weekday');
$hoursQ->execute([(int)$space['business_id']]);
$dayNames = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
$times = [];
for ($m = 7 * 60; $m <= 21 * 60; $m += 30) $times[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
$img = $photo($space);
$spaceAmenities = $amenitiesFor($db, [(int)$space['resource_id']])[(int)$space['resource_id']] ?? [];
$v = static fn(string $k): string => (string)$values[$k];

module_page_start($space['name'], ['area' => 'client', 'icon' => 'building', 'eyebrow' => $space['business_name'] . ' · ' . $space['city'],
    'subtitle' => $daily ? 'Choisissez la date et le nombre de jours.' : 'Choisissez la date, l’heure de début et la durée.',
    'photo' => $img, 'styles' => ['css/synkra-3d.css?v=scene1'], 'scripts' => ['assets/platform/vendor/three/three.min.js', 'assets/platform/vendor/three/OrbitControls.js', 'js/synkra-3d.js?v=chaouen4'],
    'back' => ['Salles et coworking', 'browse.php']]);
$visit = $tour($space);
?>
<?php if ($errors !== []): ?><ul class="module-errors" role="alert"><?php foreach ($errors as $error): ?><li><?= module_h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<form method="post" class="module-checkout">
  <section class="module-card">
    <?= module_form_tokens() ?><input type="hidden" name="space" value="<?= module_h($space['public_id']) ?>">
    <h2><?= module_icon('building') ?><?= module_h($space['name']) ?></h2>
    <p class="module-meta"><?= module_h(ROOM_TYPES[$space['resource_type']] ?? 'Espace') ?><?= $space['capacity'] !== null ? ' · jusqu’à ' . (int)$space['capacity'] . ' personne(s)' : '' ?></p>
    <?php if ($visit): ?><div class="salle-vue" id="visite"><div class="synkra-3d" data-panorama data-src="<?= module_h(module_url($visit[0])) ?>" role="img" aria-label="<?= module_h(($visit[1] ? 'Photo 360° de ' : 'Photo de ') . $space['name']) ?>"></div>
      <p class="module-hint"><?= $visit[1] ? 'Glissez pour regarder tout autour de vous, zoomez avec + et −.' : 'Glissez pour tourner dans la photo, zoomez avec + et −.' ?></p></div>
    <?php endif; ?>
    <?php if ($space['description']): ?><p><?= module_h((string)$space['description']) ?></p><?php endif; ?>
    <?php if ($spaceAmenities !== []): ?><h3 class="module-room-title">Équipements</h3><?= $amenityChips($spaceAmenities) ?><?php endif; ?>
    <div class="module-row module-form-spaced">
      <div><label for="date">Date</label><input id="date" name="date" type="date" required value="<?= module_h($v('date')) ?>"></div>
      <?php if (!$daily): ?><div><label for="start_time">Début</label><select id="start_time" name="start_time"><?php foreach ($times as $t): ?><option<?= $t === $v('start_time') ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div><?php endif; ?>
      <div><label for="duration_units">Durée (<?= $daily ? 'jours' : 'heures' ?>)</label><input id="duration_units" name="duration_units" type="number" min="1" max="<?= $daily ? RESERVATION_MAX_DAYS : RESERVATION_MAX_HOURS ?>" required value="<?= module_h($v('duration_units')) ?>"></div>
      <div><label for="guest_count">Personnes</label><input id="guest_count" name="guest_count" type="number" min="1" max="<?= max(1, (int)($space['capacity'] ?? 50)) ?>" required value="<?= module_h($v('guest_count')) ?>"></div>
    </div>
    <div class="module-form module-form-spaced">
      <label for="note">Remarques <span class="module-optional">(facultatif)</span></label>
      <textarea id="note" name="note" rows="2" maxlength="500" placeholder="Matériel, café, accès…"><?= module_h($v('note')) ?></textarea>
    </div>
  </section>
  <aside>
    <section class="module-card">
      <h2><?= module_icon('tag') ?>Votre prix</h2>
      <dl class="module-summary">
        <div><dt>Prix par <?= $unit($space) ?></dt><dd><?= module_h(module_format_money((string)$space['price'], (string)$space['currency'])) ?></dd></div>
        <div class="is-total"><dt>Total (<?= $n = max(1, (int)$v('duration_units')) ?> <?= $unit($space) . ($n > 1 ? 's' : '') ?>)</dt><dd><?= module_h(module_format_money(module_from_cents(max(1, (int)$v('duration_units')) * module_cents($space['price'])), (string)$space['currency'])) ?></dd></div>
      </dl>
      <div class="module-actions"><button class="module-button" type="submit"><?= module_icon('send') ?>Envoyer la demande</button></div>
      <p class="module-hint">L’espace confirme votre demande par e-mail. Paiement sur place.</p>
    </section>
    <section class="module-card">
      <h2><?= module_icon('calendar') ?>Formules</h2>
      <dl class="module-summary">
        <div><dt><?= $daily ? 'À la journée' : 'À l’heure' ?></dt><dd><?= module_h(module_format_money((string)$space['price'], (string)$space['currency'])) ?></dd></div>
        <?php if (!$daily): ?><div><dt>Demi-journée (4 h)</dt><dd><?= module_h(module_format_money(module_from_cents(4 * module_cents($space['price'])), (string)$space['currency'])) ?></dd></div><?php endif; ?>
        <?php if ($space['month_price'] !== null): ?><div><dt>Au mois</dt><dd><?= module_h(module_format_money((string)$space['month_price'], (string)$space['currency'])) ?></dd></div><?php endif; ?>
      </dl>
      <?php if ($space['month_price'] !== null): ?><p class="module-hint">Pour l’abonnement au mois, réservez le premier jour et écrivez « abonnement au mois » dans les remarques : l’espace vous confirme le contrat.</p><?php endif; ?>
    </section>
    <?php if ($hoursQ && ($hours = $hoursQ->fetchAll(PDO::FETCH_ASSOC)) !== []): ?>
    <section class="module-card">
      <h2><?= module_icon('clock') ?>Horaires</h2>
      <dl class="module-summary">
        <?php foreach ($hours as $h): ?><div><dt><?= $dayNames[(int)$h['weekday']] ?? '' ?></dt><dd><?= (int)$h['is_closed'] === 1 || $h['opens_at'] === null ? 'Fermé' : substr((string)$h['opens_at'], 0, 5) . ' – ' . substr((string)$h['closes_at'], 0, 5) ?></dd></div><?php endforeach; ?>
      </dl>
    </section>
    <?php endif; ?>
  </aside>
</form>
<?php module_page_end();
