<?php
declare(strict_types=1);

namespace App\Http\Controllers\Entreprise;

use App\Http\Controllers\Controller;
use BusinessLifecycleException;
use BusinessPublicationException;
use PDO;
use Throwable;

/** Mettre la page en ligne, publier ou annuler les changements, mettre en pause. */
class PublicationController extends Controller
{
    public function publish()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        if (!request()->isMethod('POST')) { response_header('Allow: POST'); response_status(405); return response('Utilisez le bouton « Publier » de votre espace professionnel.'); }
        if (!auth_verify_csrf()) { response_status(403); return response('Votre session a expiré. Rechargez la page et réessayez.'); }
        $businessPublicId = post_text('business_public_id');
        try {
            $db = auth_db();
            $db->beginTransaction();
            $result = business_publish_in_transaction($db, (int)$user['id'], $businessPublicId);
            $db->commit();
            if (!$result['already_published']) {
                synkra_email_after_commit($db, 'website_published', static function () use ($db, $businessPublicId, $user): bool {
                    $lookup = $db->prepare('SELECT id FROM businesses WHERE public_id=? AND owner_user_id=? LIMIT 1');
                    $lookup->execute([strtolower($businessPublicId), (int)$user['id']]);
                    $publishedBusinessId = (int)$lookup->fetchColumn();
                    return $publishedBusinessId > 0 ? synkra_email_business_published($db, $publishedBusinessId) : false;
                });
            }
            session()->put('professional_enrollment_notice', $result['already_published'] ? 'Cette page est déjà en ligne.' : 'Votre page est en ligne.');
            return auth_redirect(route('professional-workspace'));
        } catch (BusinessPublicationException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            session()->put('professional_publication_error', $e->getMessage());
            return auth_redirect(route('professional-workspace'));
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA business publication failed.');
            session()->put('professional_publication_error', 'La publication n’a pas pu être terminée. Réessayez.');
            return auth_redirect(route('professional-workspace'));
        }
    }

    public function publishChanges()
    {
        response_header('Content-Type: application/json; charset=utf-8');
        response_header('Cache-Control: no-store, private');
        response_header('X-Content-Type-Options: nosniff');

        if (!request()->isMethod('POST')) { response_header('Allow: POST'); return business_json(405, ['ok' => false, 'message' => 'Utilisez « Publier » dans le studio de votre page.']); }
        $user = auth_user();
        if (!$user) return business_json(401, ['ok' => false, 'message' => t('Reconnectez-vous avant d’enregistrer.')]);
        if (!auth_verify_csrf()) return business_json(403, ['ok' => false, 'message' => t('Votre session a expiré. Rechargez la page et réessayez.')]);
        $publicId = request()->post('business') ?? '';
        if (!is_string($publicId) || !business_publication_valid_id($publicId)) return business_json(422, ['ok' => false, 'message' => t('Choisissez une de vos entreprises.')]);

        try {
            $db = auth_db();
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            if ($business['verification_status'] !== 'approved' || !in_array($business['operational_status'], ['active','inactive'], true)) throw new BusinessPublicationException(t('Votre entreprise doit être approuvée par SYNKRA avant la publication.'), 409);
            $current = business_site_locked_settings($db, $business);
            if (!$current['exists']) throw new BusinessPublicationException(t('Ouvrez le studio et enregistrez votre design.'), 409);
            $published = business_site_locked_publication($db, $business);
            if (!$published['exists']) throw new BusinessPublicationException(t('Publiez d’abord votre page depuis l’espace pro.'), 409);
            $expectedSettings = business_site_require_expected_hash(request()->post('expected_settings_hash'));
            $expectedPublished = business_site_require_expected_hash(request()->post('expected_published_hash'));
            $settingsHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
            $publishedHash = business_site_settings_hash($published['settings'], (string)$business['display_name']);
            if (hash_equals($settingsHash, $publishedHash)) {
                $publishedAt = $published['published_at'];
                $db->commit();
                return business_json(200, ['ok' => true, 'settings_hash' => $settingsHash, 'published_hash' => $publishedHash, 'published_at' => $publishedAt, 'message' => t('Ce design est déjà en ligne.')]);
            }
            if (!hash_equals($settingsHash, $expectedSettings) || !hash_equals($publishedHash, $expectedPublished)) {
                throw new BusinessPublicationException(t('Cette page a été modifiée ailleurs. Rechargez le studio.'), 409);
            }
            $json = business_site_canonical_settings($current['settings'], (string)$business['display_name']);
            $update = $db->prepare('UPDATE business_published_sites SET published_settings_json=?,schema_version=1,published_by_user_id=?,published_at=UTC_TIMESTAMP() WHERE business_id=?');
            $update->execute([$json, (int)$user['id'], (int)$business['id']]);
            $publishedAt = (string)$db->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
            $db->commit();
            return business_json(200, ['ok' => true, 'settings_hash' => hash('sha256', $json), 'published_hash' => hash('sha256', $json), 'published_at' => $publishedAt, 'message' => t('Votre page est en ligne.')]);
        } catch (BusinessPublicationException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_json($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA website update publication failed.');
            return business_json(503, ['ok' => false, 'message' => t('La publication n’a pas pu être terminée. Réessayez.')]);
        }
    }

    public function discardChanges()
    {
        response_header('Content-Type: application/json; charset=utf-8');
        response_header('Cache-Control: no-store, private');
        response_header('X-Content-Type-Options: nosniff');

        if (!request()->isMethod('POST')) { response_header('Allow: POST'); return business_json(405, ['ok' => false, 'message' => 'Utilisez « Annuler les modifications » dans le studio de votre page.']); }
        $user = auth_user();
        if (!$user) return business_json(401, ['ok' => false, 'message' => t('Reconnectez-vous avant d’enregistrer.')]);
        if (!auth_verify_csrf()) return business_json(403, ['ok' => false, 'message' => t('Votre session a expiré. Rechargez la page et réessayez.')]);
        $publicId = request()->post('business') ?? '';
        if (!is_string($publicId) || !business_publication_valid_id($publicId)) return business_json(422, ['ok' => false, 'message' => t('Choisissez une de vos entreprises.')]);

        try {
            $db = auth_db();
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            if ($business['verification_status'] !== 'approved' || !in_array($business['operational_status'], ['active','inactive'], true)) throw new BusinessPublicationException(t('Votre entreprise doit être approuvée par SYNKRA avant la publication.'), 409);
            $current = business_site_locked_settings($db, $business);
            if (!$current['exists']) throw new BusinessPublicationException(t('Ouvrez le studio et enregistrez votre design.'), 409);
            $published = business_site_locked_publication($db, $business);
            if (!$published['exists']) throw new BusinessPublicationException(t('Publiez d’abord votre page depuis l’espace pro.'), 409);
            $expectedSettings = business_site_require_expected_hash(request()->post('expected_settings_hash'));
            $expectedPublished = business_site_require_expected_hash(request()->post('expected_published_hash'));
            $settingsHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
            $publishedHash = business_site_settings_hash($published['settings'], (string)$business['display_name']);
            if (hash_equals($settingsHash, $publishedHash)) {
                $db->commit();
                return business_json(200, ['ok' => true, 'settings' => $published['settings'], 'settings_hash' => $publishedHash, 'published_hash' => $publishedHash, 'message' => t('Ce design est déjà en ligne.')]);
            }
            if (!hash_equals($settingsHash, $expectedSettings) || !hash_equals($publishedHash, $expectedPublished)) {
                throw new BusinessPublicationException(t('Cette page a été modifiée ailleurs. Rechargez le studio.'), 409);
            }
            $json = business_site_canonical_settings($published['settings'], (string)$business['display_name']);
            $save = $db->prepare('UPDATE business_site_settings SET settings_json=?,schema_version=1 WHERE business_id=?');
            $save->execute([$json, (int)$business['id']]);
            $db->commit();
            return business_json(200, ['ok' => true, 'settings' => $published['settings'], 'settings_hash' => hash('sha256', $json), 'published_hash' => hash('sha256', $json), 'message' => t('Modifications annulées.')]);
        } catch (BusinessPublicationException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_json($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA unpublished website changes could not be discarded.');
            return business_json(503, ['ok' => false, 'message' => t('Vos modifications n’ont pas pu être annulées. Réessayez.')]);
        }
    }

    public function lifecycle()
    {
        $user = auth_user();
        if (!$user) { return auth_redirect(route('login') . '?theme=platform&next=professional-workspace'); }
        if (!request()->isMethod('POST')) { response_header('Allow: POST'); response_status(405); return response('Utilisez le bouton de votre espace professionnel.'); }
        if (!auth_verify_csrf()) { session()->put('business_lifecycle_error', 'Votre session a expiré. Rechargez la page et réessayez.'); return redirect(route('professional-workspace'), 303); }
        $publicId = request()->post('business_public_id') ?? '';
        $action = request()->post('action') ?? '';
        $typedName = request()->post('confirm_business_name') ?? '';
        if (!is_string($publicId) || !is_string($action) || !is_string($typedName)) {
            session()->put('business_lifecycle_error', 'Cette action n’est pas disponible.');
            return redirect(route('professional-workspace'), 303);
        }
        try {
            $db = auth_db();
            $db->beginTransaction();
            $result = business_lifecycle_apply($db, (int)$user['id'], $publicId, $action, $typedName);
            $db->commit();
            session()->put($result['blocked'] ? 'business_lifecycle_error' : 'business_lifecycle_notice', $result['message']);
        } catch (BusinessLifecycleException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            session()->put('business_lifecycle_error', $e->getMessage());
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA business lifecycle action failed.');
            session()->put('business_lifecycle_error', 'Cette action n’a pas pu être terminée. Réessayez.');
        }
        return redirect(route('professional-workspace'), 303);
    }
}
