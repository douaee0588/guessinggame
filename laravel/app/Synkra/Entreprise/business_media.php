<?php
declare(strict_types=1);

/**
 * Photos envoyées par les entreprises et couleurs de leur boutique.
 *
 * Une photo envoyée passe toujours avant la photo de démonstration du métier.
 * Fichiers : public/uploads/boutiques/<entreprise>/<nom au hasard>.jpg|png|webp
 */

final class BusinessMediaException extends DomainException {}

const BUSINESS_MEDIA_MAX_BYTES = 8 * 1024 * 1024;
const BUSINESS_MEDIA_GALLERY_MAX = 12;
/** Photos obligatoires avant l'envoi du dossier et la première publication. */
const BUSINESS_MEDIA_MINIMUM = 2;
/** type de photo => [table, colonne du nom] : sert à vérifier que la prestation appartient à l'entreprise. */
const BUSINESS_MEDIA_OFFERS = [
    'car' => ['car_rental_vehicles', "CONCAT(brand,' ',model,COALESCE(CONCAT(' · ',plate_number),''))"],
    'dish' => ['food_dishes', 'name'],
    'menu' => ['chef_menus', 'title'],
    'chef_dish' => ['chef_dishes', 'name'],
    'item' => ['rental_items', 'name'],
    'experience' => ['experiences', 'title'],
    'service' => ['appointment_services', 'name'],
    'room' => ['resources', 'name'],
];

/** Types de prestations qui peuvent recevoir une photo, selon le métier. @return list<string> */
function business_media_kinds(string $typeKey): array
{
    return match ($typeKey) {
        'car_rental' => ['car'],
        'moroccan_kitchen', 'wedding_caterer', 'pastry_orders' => ['dish'],
        'private_chef' => ['menu', 'chef_dish'],
        'outfit_rental', 'bike_scooter' => ['item'],
        'cooking_class', 'desert_tours' => ['experience'],
        'hammam_spa', 'photo_studio', 'driver_service' => ['service'],
        default => ['room'],
    };
}

function business_media_ensure_schema(PDO $db): void
{
    static $ready = false;
    if ($ready) return;
    $exists = $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='business_photos'")->fetchColumn();
    if ((int)$exists === 0) {
        $db->exec(preg_replace('/^--.*$/m', '', (string)file_get_contents(database_path('sql/photos_boutique.sql'))) ?? '');
    }
    $ready = true;
}

/** Toutes les photos d'un type, une seule lecture par page : offer_id => chemin. */
function business_media_offer(string $kind, mixed $offerId): ?string
{
    static $maps = [];
    if ((int)$offerId <= 0) return null;
    if (!isset($maps[$kind])) {
        $maps[$kind] = [];
        try {
            $query = auth_db()->prepare('SELECT offer_id, path FROM business_photos WHERE kind=? AND offer_id>0 ORDER BY id');
            $query->execute([$kind]);
            $maps[$kind] = $query->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable) {
            // Table pas encore créée : photos du métier.
        }
    }
    return $maps[$kind][(int)$offerId] ?? null;
}

/** Photo de couverture envoyée par l'entreprise, ou null. */
/**
 * Les photos de la bibliothèque SYNKRA servent seulement aux entreprises d'exemple (données de démonstration,
 * identifiants fixes). Une entreprise créée par un professionnel montre uniquement les photos qu'il a envoyées.
 */
function business_media_uses_library(?string $publicId): bool
{
    return $publicId === null || $publicId === '' || preg_match('/\A(?:b0000000|d{8}|e{8})-/i', $publicId) === 1;
}

function business_media_cover(?string $publicId): ?string
{
    static $covers = null;
    if ($covers === null) {
        $covers = [];
        try {
            $covers = auth_db()->query("SELECT b.public_id, p.path FROM business_photos p INNER JOIN businesses b ON b.id=p.business_id ORDER BY FIELD(p.kind,'gallery','cover'), p.id DESC")->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable) {
        }
    }
    return $covers[strtolower((string)$publicId)] ?? null;
}

/** @return list<array{id:int,path:string,caption:string}> */
function business_media_gallery(?string $publicId): array
{
    static $cache = [];
    $publicId = strtolower((string)$publicId);
    if (isset($cache[$publicId])) return $cache[$publicId];
    try {
        $query = auth_db()->prepare("SELECT p.id, p.path, p.caption FROM business_photos p INNER JOIN businesses b ON b.id=p.business_id WHERE b.public_id=? AND p.kind='gallery' ORDER BY p.id");
        $query->execute([$publicId]);
        return $cache[$publicId] = $query->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable) {
        return $cache[$publicId] = [];
    }
}

/** Nombre de photos envoyées par l'entreprise : couverture, galerie et prestations. */
function business_media_count(PDO $db, int $businessId): int
{
    try {
        $query = $db->prepare('SELECT COUNT(*) FROM business_photos WHERE business_id=?');
        $query->execute([$businessId]);
        return (int)$query->fetchColumn();
    } catch (PDOException) {
        return 0;
    }
}

function business_media_set_caption(PDO $db, int $businessId, int $photoId, string $caption): void
{
    $db->prepare("UPDATE business_photos SET caption=? WHERE id=? AND business_id=? AND kind='gallery'")->execute([mb_substr(trim($caption), 0, 120), $photoId, $businessId]);
}

/** Une photo a-t-elle été choisie dans le formulaire ? */
function business_media_has_upload(mixed $file): bool
{
    return is_array($file) && is_int($file['error'] ?? null) && $file['error'] !== UPLOAD_ERR_NO_FILE;
}

/** Retire les informations cachées d'un JPEG (position GPS, appareil…) quand GD n'est pas installé. */
function business_media_strip_jpeg(string $data): string
{
    $out = substr($data, 0, 2);
    $at = 2;
    while ($at + 4 <= strlen($data) && $data[$at] === "\xFF") {
        $marker = ord($data[$at + 1]);
        if ($marker === 0xDA) return $out . substr($data, $at);
        $length = unpack('n', substr($data, $at + 2, 2))[1] + 2;
        if (!in_array($marker, [0xE1, 0xED, 0xFE], true)) $out .= substr($data, $at, $length);
        $at += $length;
    }
    throw new BusinessMediaException(t('Cette photo est abîmée. Choisissez-en une autre.'));
}

/** Vérifie que le fichier est une vraie photo et renvoie [contenu nettoyé, extension]. */
function business_media_clean_image(string $data): array
{
    $broken = static fn(): BusinessMediaException => new BusinessMediaException(t('Ce fichier n’est pas une photo. Choisissez une image JPG, PNG ou WebP.'));
    $info = @getimagesizefromstring($data);
    $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? throw $broken();
    [$width, $height] = $info;
    if ($width < 300 || $height < 200) throw new BusinessMediaException(t('Cette photo est trop petite : 300 × 200 pixels au minimum.'));
    if ($width * $height > 40_000_000) throw new BusinessMediaException(t('Cette photo est trop grande. Réduisez-la, puis réessayez.'));
    $supported = function_exists('imagecreatefromstring') && ($extension !== 'webp' || function_exists('imagewebp'));
    if (!$supported) return [$extension === 'jpg' ? business_media_strip_jpeg($data) : $data, $extension];

    // Décoder puis réécrire l'image : tout ce qui n'est pas de l'image disparaît.
    $image = @imagecreatefromstring($data) ?: throw $broken();
    if ($extension === 'jpg' && function_exists('exif_read_data')) {
        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $data);
        rewind($stream);
        $angle = [3 => 180, 6 => -90, 8 => 90][(int)((@exif_read_data($stream) ?: [])['Orientation'] ?? 0)] ?? 0;
        fclose($stream);
        if ($angle !== 0) $image = imagerotate($image, $angle, 0);
    }
    if (max(imagesx($image), imagesy($image)) > 1800) {
        $ratio = 1800 / max(imagesx($image), imagesy($image));
        $image = imagescale($image, (int)round(imagesx($image) * $ratio), (int)round(imagesy($image) * $ratio));
    }
    if (!imageistruecolor($image)) imagepalettetotruecolor($image);
    imagesavealpha($image, true);
    ob_start();
    match ($extension) { 'jpg' => imagejpeg($image, null, 84), 'png' => imagepng($image), 'webp' => imagewebp($image, null, 84) };
    return [(string)ob_get_clean(), $extension];
}

/**
 * Enregistre une photo envoyée. L'appelant a déjà vérifié que l'utilisateur gère cette entreprise.
 * cover et prestation : la nouvelle photo remplace l'ancienne ; gallery : elle s'ajoute.
 */
function business_media_save(PDO $db, int $businessId, string $publicId, string $kind, int $offerId, array $file, string $caption = ''): string
{
    business_media_ensure_schema($db);
    if (isset(BUSINESS_MEDIA_OFFERS[$kind])) {
        $check = $db->prepare('SELECT 1 FROM ' . BUSINESS_MEDIA_OFFERS[$kind][0] . ' WHERE id=? AND business_id=?');
        $check->execute([$offerId, $businessId]);
        if (!$check->fetchColumn()) throw new BusinessMediaException(t('Cette prestation est introuvable.'));
    } elseif ($kind === 'cover' || $kind === 'gallery') {
        $offerId = 0;
    } else {
        throw new BusinessMediaException(t('Cette prestation est introuvable.'));
    }
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int)($file['size'] ?? 0) > BUSINESS_MEDIA_MAX_BYTES) throw new BusinessMediaException(t('Cette photo est trop lourde : 8 Mo au maximum.'));
    if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) throw new BusinessMediaException(t('Choisissez une photo, puis réessayez.'));
    if ($kind === 'gallery') {
        $count = $db->prepare("SELECT COUNT(*) FROM business_photos WHERE business_id=? AND kind='gallery'");
        $count->execute([$businessId]);
        if ((int)$count->fetchColumn() >= BUSINESS_MEDIA_GALLERY_MAX) throw new BusinessMediaException(sprintf(t('Votre galerie est pleine : %d photos au maximum.'), BUSINESS_MEDIA_GALLERY_MAX));
    }
    [$data, $extension] = business_media_clean_image((string)file_get_contents($file['tmp_name']));

    $folder = 'uploads/boutiques/' . strtolower($publicId);
    $root = public_path() . '/';
    $path = $folder . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
    if ((!is_dir($root . $folder) && !@mkdir($root . $folder, 0755, true) && !is_dir($root . $folder)) || @file_put_contents($root . $path, $data) === false) {
        error_log('SYNKRA photo upload: folder is not writable.');
        throw new BusinessMediaException(t('La photo n’a pas pu être enregistrée. Réessayez.'));
    }
    try {
        $old = [];
        if ($kind !== 'gallery') {
            $query = $db->prepare('SELECT id, path FROM business_photos WHERE business_id=? AND kind=? AND offer_id=?');
            $query->execute([$businessId, $kind, $offerId]);
            $old = $query->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        $db->prepare('INSERT INTO business_photos (business_id, kind, offer_id, path, caption) VALUES (?, ?, ?, ?, ?)')
            ->execute([$businessId, $kind, $offerId, $path, mb_substr(trim($caption), 0, 120)]);
    } catch (Throwable $e) {
        @unlink($root . $path);
        throw $e;
    }
    foreach (array_keys($old) as $id) business_media_delete($db, $businessId, (int)$id);
    return $path;
}

function business_media_delete(PDO $db, int $businessId, int $photoId): void
{
    $query = $db->prepare('SELECT path FROM business_photos WHERE id=? AND business_id=?');
    $query->execute([$photoId, $businessId]);
    $path = $query->fetchColumn();
    if (!is_string($path)) throw new BusinessMediaException(t('Cette photo est introuvable.'));
    $db->prepare('DELETE FROM business_photos WHERE id=? AND business_id=?')->execute([$photoId, $businessId]);
    if (preg_match('~\Auploads/boutiques/[0-9a-f-]{36}/[0-9a-f]{32}\.(?:jpg|png|webp)\z~D', $path) === 1) @unlink(public_path($path));
}

/** Prestations de l'entreprise avec la photo envoyée. @return list<array{kind:string,id:int,name:string,photo_id:?int,path:?string}> */
function business_media_offers(PDO $db, int $businessId, string $typeKey): array
{
    $rows = [];
    foreach (business_media_kinds($typeKey) as $kind) {
        [$table, $name] = BUSINESS_MEDIA_OFFERS[$kind];
        $where = $kind === 'room' ? " AND o.status<>'archived'" : ($kind === 'car' ? " AND o.status<>'retired'" : '');
        try {
            $query = $db->prepare("SELECT o.id, {$name} AS name, p.id AS photo_id, p.path FROM {$table} o LEFT JOIN business_photos p ON p.kind=? AND p.offer_id=o.id WHERE o.business_id=?{$where} ORDER BY name, o.id");
            $query->execute([$kind, $businessId]);
            foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $rows[] = ['kind' => $kind] + $row;
        } catch (PDOException) {
            // Service pas encore installé dans cette base.
        }
    }
    return $rows;
}

// ---------------------------------------------------------------------------
// Couleurs de la boutique sur les pages de réservation
// ---------------------------------------------------------------------------

/** Luminosité d'une couleur (0 noir, 1 blanc), pour garder un texte lisible. */
function business_color_luminance(string $hex): float
{
    $parts = array_map(static function (string $c): float {
        $v = hexdec($c) / 255;
        return $v <= .04045 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4;
    }, str_split(ltrim($hex, '#'), 2));
    return .2126 * $parts[0] + .7152 * $parts[1] + .0722 * $parts[2];
}

function business_color_contrast(string $a, string $b): float
{
    $x = business_color_luminance($a);
    $y = business_color_luminance($b);
    return (max($x, $y) + .05) / (min($x, $y) + .05);
}

/** Fonce ou éclaircit une couleur jusqu'à ce qu'elle soit lisible sur $on. */
function business_color_readable(string $hex, string $on): string
{
    $target = business_color_luminance($on) > .4 ? 0 : 255;
    for ($i = 0; $i < 20 && business_color_contrast($hex, $on) < 4.5; $i++) {
        $hex = '#' . implode('', array_map(static fn(string $c): string => sprintf('%02x', (int)round(hexdec($c) + ($target - hexdec($c)) * .12)), str_split(ltrim($hex, '#'), 2)));
    }
    return $hex;
}

/** Réglages publiés de la boutique (nom, slogan, couleurs), ou null si elle n'a rien publié. */
function business_shop_published(string $publicId): ?array
{
    try {
        $query = auth_db()->prepare('SELECT s.published_settings_json, b.display_name FROM business_published_sites s INNER JOIN businesses b ON b.id=s.business_id WHERE b.public_id=?');
        $query->execute([strtolower($publicId)]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        return $row ? business_site_normalize_settings(json_decode((string)$row['published_settings_json'], true, 32, JSON_THROW_ON_ERROR), (string)$row['display_name']) : null;
    } catch (Throwable) {
        return null;
    }
}

/** Photo du haut de page : la couverture de l'entreprise, sinon la photo choisie dans le studio. */
function business_shop_photo(string $publicId, array $settings): ?string
{
    return business_media_cover($publicId) ?? (business_media_uses_library($publicId) ? business_site_hero_path((string)$settings['hero']['image']) : null);
}

/** Couleurs de l'entreprise pour les pages de réservation, en gardant des textes lisibles. */
function business_shop_css(array $palette): string
{
    // Couleurs SYNKRA : la page garde exactement le design de la plateforme.
    if (strtolower((string)($palette['primary'] ?? '')) === '#2437c6') return '';
    foreach (['primary', 'background', 'text'] as $key) if (preg_match('/\A#[0-9a-f]{6}\z/iD', (string)($palette[$key] ?? '')) !== 1) return '';
    $accent = business_color_readable($palette['primary'], '#ffffff');
    $strong = business_color_readable($palette['primary'], '#dddddd');
    $ink = business_color_readable($palette['text'], $palette['background']);
    $ink = business_color_readable($ink, '#ffffff');
    // Un fond sombre rendrait les textes gris illisibles : on garde alors le fond clair.
    $bg = business_color_luminance($palette['background']) > .7 ? $palette['background'] : '#f7f7f8';
    $light = business_color_readable($palette['primary'], '#173452');
    return ":root:not([data-theme=dark]){--module-bg:{$bg};--module-ink:{$ink};--module-accent:{$accent};--module-accent-strong:{$strong};"
        . "--module-accent-soft:color-mix(in srgb,{$accent} 10%,#fff);--module-gradient:{$accent};--module-on-accent:#ffffff}"
        . ":root[data-theme=dark]{--module-accent:{$light};--module-accent-strong:{$light};--module-gradient:{$light};--module-on-accent:#173452}";
}
