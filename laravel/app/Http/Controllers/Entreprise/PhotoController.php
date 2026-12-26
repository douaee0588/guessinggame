<?php
declare(strict_types=1);

namespace App\Http\Controllers\Entreprise;

use App\Http\Controllers\Controller;
use BusinessMediaException;
use BusinessPublicationException;
use PDO;
use Throwable;

/** Photos de l’entreprise : couverture, galerie et prestations. */
class PhotoController extends Controller
{
    /**
    * Mes photos : couverture, galerie avec descriptions, et une photo par prestation.
    * Deux photos au minimum sont obligatoires avant l'envoi du dossier et la première publication.
    */
    public function photos()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        response_header('Cache-Control: private, no-store, max-age=0');
        $publicId = strtolower(query_text('business'));
        if ($publicId === '' && request()->isMethod('GET')) {
            // Sans entreprise dans l'adresse : la première de ce compte, sinon l'espace pro.
            $first = professional_owned_businesses(auth_db(), (int)$user['id'])[0] ?? null;
            return auth_redirect($first ? route('business.photos') . '?business=' . rawurlencode((string)$first['public_id']) : route('professional-workspace'));
        }
        $self = route('business.photos') . '?business=' . rawurlencode($publicId);
        $back = ['cover' => '#couverture', 'gallery' => '#galerie', 'video' => '#video'];
        try {
            $db = auth_db();
            business_media_ensure_schema($db);
            if (!business_publication_valid_id($publicId)) throw new BusinessPublicationException(t('Cette page n’est pas disponible.'), 404);
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            $db->commit();
            if (business_verification_is_editable_status((string)$business['verification_status']) && !business_verification_documents_complete($db, $business)) {
                session()->put('business_verification_notice', 'Terminez d’abord vos documents légaux : votre page s’ouvre juste après.');
                return auth_redirect(route('business.verification') . '?business=' . rawurlencode($publicId) . '#documents');
            }
            $businessId = (int)$business['id'];
            if (request()->isMethod('POST')) {
                $kind = post_text('kind');
                $anchor = $back[$kind] ?? '#prestations';
                try {
                    if (!auth_verify_csrf()) throw new BusinessMediaException(t('Votre session a expiré. Rechargez la page et réessayez.'));
                    $photoId = (int)(is_string(request()->post('photo_id')) ? request()->post('photo_id') : 0);
                    $caption = post_text('caption');
                    switch (request()->post('photo_action') ?? '') {
                        case 'save':
                            business_media_save($db, $businessId, $publicId, $kind, (int)(is_string(request()->post('offer_id')) ? request()->post('offer_id') : 0), uploaded_file_array('photo'), $caption);
                            $flash = ['ok', 'Photo enregistrée.'];
                            break;
                        case 'video':
                            business_video_save($db, $businessId, $publicId, uploaded_file_array('video'), $caption);
                            $flash = ['ok', 'Vidéo enregistrée.'];
                            break;
                        case 'video_delete':
                            business_video_delete($db, $businessId);
                            $flash = ['ok', 'Vidéo supprimée.'];
                            break;
                        case 'caption':
                            business_media_set_caption($db, $businessId, $photoId, $caption);
                            $flash = ['ok', 'Description enregistrée.'];
                            break;
                        case 'delete':
                            business_media_delete($db, $businessId, $photoId);
                            $flash = ['ok', 'Photo supprimée.'];
                            break;
                        default:
                            throw new BusinessMediaException(t('Cette action n’est pas disponible.'));
                    }
                } catch (BusinessMediaException $e) {
                    $flash = ['error', $e->getMessage()];
                }
                session()->put('business_photos_flash', $flash);
                return redirect($self . $anchor, 303);
            }
            $coverQuery = $db->prepare("SELECT id, path FROM business_photos WHERE business_id=? AND kind='cover' ORDER BY id DESC LIMIT 1");
            $coverQuery->execute([$businessId]);
            $cover = $coverQuery->fetch(PDO::FETCH_ASSOC) ?: null;
            $gallery = business_media_gallery($publicId);
            $offers = business_media_offers($db, $businessId, (string)$business['type_key']);
            $count = business_media_count($db, $businessId);
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            $status = $e instanceof BusinessPublicationException ? $e->httpStatus : 503;
            if ($status === 503) error_log('SYNKRA photos page failed: ' . $e->getMessage());
            return synkra_render_status_page($status, t($status === 503 ? 'Cette page est momentanément indisponible' : 'Page introuvable'), t($status === 503 ? 'Réessayez dans un instant.' : 'Cette page n’est pas disponible.'),
                [['label' => t('Ouvrir l’espace pro'), 'href' => route('professional-workspace')]]);
        }
        $flash = session('business_photos_flash') ?? null;
        session()->forget(['business_photos_flash']);
        $trade = pro_trade((string)$business['type_key']);
        $id = rawurlencode($publicId);
        $csrf = auth_csrf_token();
        $hidden = static function (string $action, string $kind, array $more = []) use ($csrf): string {
            $html = '';
            foreach (['_token' => $csrf, 'photo_action' => $action, 'kind' => $kind] + $more as $name => $value) $html .= '<input type="hidden" name="' . $name . '" value="' . auth_h((string)$value) . '">';
            return $html;
        };
        $picker = static fn(string $label): string => '<span class="slot-button">' . te($label) . '<input type="file" name="photo" required accept="image/jpeg,image/png,image/webp" data-photo-input data-photo-auto aria-label="' . te($label) . '"></span><noscript><button type="submit">OK</button></noscript>';
        $remove = static fn(string $kind, int $photo): string => '<form method="post" action="' . auth_h($self) . '">' . $hidden('delete', $kind, ['photo_id' => $photo]) . '<button class="photo-remove" type="submit">' . te('Supprimer') . '</button></form>';
        $count ??= null;
        $cover ??= null;
        $gallery ??= null;
        $offers ??= null;
        return $this->proPage('business.business-photos', ['video' => business_video($publicId)] + compact('count', 'cover', 'flash', 'gallery', 'hidden', 'id', 'offers', 'picker', 'remove', 'self', 'trade'), 'Mes photos', 'photos-page', [], [], [
            'icon' => 'heart', 'business' => $business, 'back' => ['Espace pro', route('professional-workspace')],
            'subtitle' => 'Mettez vos propres images : votre lieu, votre travail et chaque prestation. Les clients les voient sur votre page.',
            'actions' => '<a class="module-button" href="' . auth_h(route('business.customization') . '?business=' . $id) . '">' . te('Couleurs et textes de ma page') . '</a>',
        ]);
    }
}
