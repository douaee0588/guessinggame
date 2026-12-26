<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use ModuleException;
use PDO;
use PDOException;
use ReservationEngineException;

class RoomController extends Controller
{
    /**
    * Module 43 — Salles et coworking (client), au même format que les autres services.
    *   browse.php?city=…        → tous les espaces publiés (bureaux, salles, postes)
    *   browse.php?space=<uuid>  → réservation d'un espace (date, heure, durée)
    * La réservation passe par le moteur commun (backend/reservations.php).
    */
    public function browse()
    {
        $user = module_require_user('modules/43-rooms/browse.php');
        $db = auth_db();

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

        $amenityChips = static function (array $list, int $max = 0): string {
            if (isset($list['wifi_fast'])) unset($list['wifi']);
            $html = '';
            $shown = $max > 0 ? array_slice($list, 0, $max, true) : $list;
            foreach ($shown as $key => $label) $html .= '<li>' . module_icon(ROOM_AMENITY_ICONS[$key] ?? 'check') . module_h($label) . '</li>';
            if ($max > 0 && count($list) > $max) $html .= '<li>+' . (count($list) - $max) . ' autres</li>';
            return $html === '' ? '' : '<ul class="module-room-amenities">' . $html . '</ul>';
        };
        $spaceId = strtolower(trim(module_input(request()->query(), 'space') ?? module_input(request()->post(), 'space') ?? ''));

        /* Tous les espaces ------------------------------------------------------- */
        if ($spaceId === '') {
            $city = mb_substr(trim(module_input(request()->query(), 'city') ?? ''), 0, 100);
            // Page d'une seule entreprise : ses salles, ses photos, ses horaires et ses avis.
            $shopId = strtolower(trim(module_input(request()->query(), 'business') ?? ''));
            $shop = null;
            if ($shopId !== '') {
                if (module_is_uuid($shopId)) {
                    $q = $db->prepare("SELECT b.public_id,b.display_name,b.description,b.city,b.address_line_1,b.address_line_2,b.contact_email,b.contact_phone
                        FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id AND bt.type_key='coworking' AND bt.is_active=1
                        INNER JOIN business_published_sites ps ON ps.business_id=b.id
                        WHERE b.public_id=? AND b.verification_status='approved' AND b.operational_status='active'");
                    $q->execute([$shopId]);
                    $shop = $q->fetch(PDO::FETCH_ASSOC) ?: null;
                }
                if (!$shop) return synkra_render_status_page(404, 'Page indisponible', 'La page de cette entreprise n’est pas disponible.', [['label' => 'Salles et coworking', 'href' => route('rooms.browse')]]);
            }
            $q = $db->prepare($spaceSql . ($shop ? ' AND b.public_id=?' : '') . ($city !== '' ? ' AND rs.city LIKE ?' : '') . ' ORDER BY rs.city, rs.name, rs.id');
            $q->execute([...($shop ? [$shopId] : []), ...($city !== '' ? ['%' . $city . '%'] : [])]);
            $spaces = $q->fetchAll(PDO::FETCH_ASSOC);
            $amenities = $amenitiesFor($db, array_column($spaces, 'resource_id'));
            $contact = $shop;
            if ($shop) return $this->page('rooms.browse-list', $shop['display_name'], ['shop' => $shopId, 'area' => 'client', 'icon' => 'building',
                'eyebrow' => 'Salles et coworking · ' . $shop['city'], 'subtitle' => 'Choisissez votre salle.', 'back' => ['Salles et coworking', route('rooms.browse')]],
                compact('amenities', 'amenityChips', 'city', 'contact', 'photo', 'spaces', 'tour', 'unit'));
            return $this->page('rooms.browse-list', 'Salles et coworking', ['area' => 'client', 'icon' => 'building',
                'subtitle' => 'Bureaux, salles de réunion et postes de coworking, à l’heure ou à la journée.'], compact('amenities', 'amenityChips', 'city', 'contact', 'photo', 'spaces', 'tour', 'unit'));
        }

        /* Un espace -------------------------------------------------------------- */
        $space = null;
        if (module_is_uuid($spaceId)) {
            $q = $db->prepare($spaceSql . ' AND rs.public_id=? LIMIT 1');
            $q->execute([$spaceId]);
            $space = $q->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$space) return synkra_render_status_page(404, 'Espace introuvable', 'Cet espace n’existe pas ou n’est plus réservable.', [['label' => 'Salles et coworking', 'href' => route('rooms.browse')]]);

        $daily = $space['pricing_unit'] === 'day';
        $tz = new DateTimeZone((string)$space['time_zone'] ?: 'Africa/Casablanca');
        $values = ['date' => (new DateTimeImmutable('tomorrow', $tz))->format('Y-m-d'), 'start_time' => '09:00', 'duration_units' => '1', 'guest_count' => '1', 'note' => '', 'promo_code' => ''];
        $errors = [];
        if (request()->isMethod('POST')) {
            foreach (array_keys($values) as $k) if (is_string(request()->post($k))) $values[$k] = request()->post($k);
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('room-book', (string)$user['id'], 15, 60)) throw new ModuleException('Trop de demandes en peu de temps. Réessayez dans un moment.', 429);
                $payload = ['resource_public_id' => $space['public_id'], 'date' => $values['date'], 'duration_units' => $values['duration_units'],
                    'guest_count' => $values['guest_count'], 'note' => $values['note'], 'promo_code' => $values['promo_code']];
                if (!$daily) $payload['start_time'] = $values['start_time'];
                $result = module_transaction($db, static fn(PDO $db): array => reservation_create_in_transaction($db, (int)$user['id'], $payload));
                if (isset($result['reservation']['public_id'])) {
                    synkra_email_after_commit($db, 'reservation_created', static fn(): int => synkra_email_reservation_notice($db, (string)$result['reservation']['public_id'], 'created'));
                }
                module_flash('notice', 'Demande envoyée à ' . $space['business_name'] . ' ! Vous recevrez un e-mail dès qu’elle sera confirmée.');
                return module_redirect_after_post(module_url('reservations.php?theme=platform'));
            } catch (ReservationEngineException $e) {
                $errors[] = in_array($e->errorCode, ['slot_unavailable', 'promo_invalid'], true) ? $e->getMessage() : ROOM_ERRORS[$e->errorCode] ?? 'La réservation n’a pas pu être envoyée. Réessayez.';
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            } catch (PDOException $e) {
                error_log('SYNKRA room reservation failed.');
                $errors[] = 'Les réservations sont momentanément indisponibles. Réessayez.';
            }
        }

        $times = [];
        for ($m = 7 * 60; $m <= 21 * 60; $m += 30) $times[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        $img = $photo($space);
        $spaceAmenities = $amenitiesFor($db, [(int)$space['resource_id']])[(int)$space['resource_id']] ?? [];
        $v = static fn(string $k): string => (string)$values[$k];

        return $this->page('rooms.browse', $space['name'], ['panel' => $space['business_public_id'], 'area' => 'client', 'icon' => 'building', 'eyebrow' => $space['business_name'] . ' · ' . $space['city'],
            'subtitle' => $daily ? 'Choisissez la date et le nombre de jours.' : 'Choisissez la date, l’heure de début et la durée.',
            'photo' => $img, 'styles' => ['css/synkra-3d.css?v=sombre1'], 'scripts' => ['assets/platform/vendor/three/three.min.js', 'assets/platform/vendor/three/OrbitControls.js', 'js/synkra-3d.js?v=langues1'],
            'back' => ['Salles et coworking', route('rooms.browse')]], compact('amenityChips', 'daily', 'errors', 'space', 'spaceAmenities', 'times', 'tour', 'unit',
                    'v'));
    }
}
