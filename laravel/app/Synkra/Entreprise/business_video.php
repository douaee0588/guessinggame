<?php
declare(strict_types=1);

/** Une vidéo par entreprise (MP4 ou WebM), montrée sur sa page. */

const BUSINESS_VIDEO_MAX_BYTES = 30 * 1024 * 1024;

/** @return array{path:string,caption:string}|null */
function business_video(string $publicId): ?array
{
    try {
        $query = auth_db()->prepare('SELECT v.path, v.caption FROM business_videos v INNER JOIN businesses b ON b.id=v.business_id WHERE b.public_id=?');
        $query->execute([strtolower($publicId)]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException) {
        return null; // mise à jour de la base pas encore faite
    }
}

function business_video_save(PDO $db, int $businessId, string $publicId, array $file, string $caption): void
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int)($file['size'] ?? 0) > BUSINESS_VIDEO_MAX_BYTES) throw new BusinessMediaException(t('Cette vidéo est trop lourde : 30 Mo au maximum.'));
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) throw new BusinessMediaException(t('Choisissez une vidéo, puis réessayez.'));
    $start = (string)file_get_contents($file['tmp_name'], false, null, 0, 12);
    $extension = substr($start, 4, 4) === 'ftyp' && substr($start, 8, 2) !== 'qt' ? 'mp4' : (str_starts_with($start, "\x1A\x45\xDF\xA3") ? 'webm' : null);
    if ($extension === null) throw new BusinessMediaException(t('Choisissez une vidéo MP4 ou WebM.'));
    $folder = 'uploads/boutiques/' . strtolower($publicId);
    $path = $folder . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
    if ((!is_dir(public_path($folder)) && !@mkdir(public_path($folder), 0755, true)) || !move_uploaded_file($file['tmp_name'], public_path($path))) throw new BusinessMediaException(t('La vidéo n’a pas pu être enregistrée. Réessayez.'));
    @chmod(public_path($path), 0644);
    business_video_delete($db, $businessId);
    $db->prepare('INSERT INTO business_videos (business_id, path, caption) VALUES (?, ?, ?)')->execute([$businessId, $path, mb_substr(trim($caption), 0, 120)]);
}

function business_video_delete(PDO $db, int $businessId): void
{
    $query = $db->prepare('SELECT path FROM business_videos WHERE business_id=?');
    $query->execute([$businessId]);
    $path = (string)$query->fetchColumn();
    $db->prepare('DELETE FROM business_videos WHERE business_id=?')->execute([$businessId]);
    if (preg_match('~\Auploads/boutiques/[0-9a-f-]{36}/[0-9a-f]{32}\.(?:mp4|webm)\z~D', $path) === 1) @unlink(public_path($path));
}
