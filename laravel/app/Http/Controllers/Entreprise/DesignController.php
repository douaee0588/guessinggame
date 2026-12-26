<?php
declare(strict_types=1);

namespace App\Http\Controllers\Entreprise;

use App\Http\Controllers\Controller;
use BusinessPublicationException;
use DomainException;
use JsonException;
use PDO;
use Throwable;

/** Studio : couleurs, textes et aperçu de la page publique. */
class DesignController extends Controller
{
    public function customization()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        $publicId = request()->query('business') ?? '';
        if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { return synkra_render_status_page(404, t('Studio indisponible'), t('Cette page n’est pas disponible.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]]); }
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('Pragma: no-cache');
        response_header('X-Robots-Tag: noindex, nofollow, noarchive');
        try {
            $db = auth_db();
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            $settingsRecord = business_site_locked_settings($db, $business);
            $settings = $settingsRecord['settings'];
            $hasSavedSettings = $settingsRecord['exists'];
            $isPublishedSite = $business['verification_status'] === 'approved';
            $isOnline = $isPublishedSite && $business['operational_status'] === 'active';
            $publishedSettings = null;
            $publishedHash = '';
            if ($isPublishedSite) {
                $publication = business_site_locked_publication($db, $business);
                $publishedSettings = $publication['settings'];
                $publishedHash = business_site_settings_hash($publishedSettings, (string)$business['display_name']);
            }
            $settingsHash = business_site_settings_hash($settings, (string)$business['display_name']);
            $defaults = business_site_default_settings_for_template((string)$business['display_name'], (string)($business['description'] ?? ''), (string)$business['template_key'], (string)$business['type_key']);
            $csrf = auth_csrf_token();
            $db->commit();
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            if ($e instanceof BusinessPublicationException && $e->httpStatus === 404) { return synkra_render_status_page(404, t('Studio indisponible'), t('Ce compte ne peut pas modifier cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]]); }
            if ($e instanceof BusinessPublicationException && $e->httpStatus === 403) { return synkra_render_status_page(403, t('Compte professionnel nécessaire'), t('Un compte professionnel actif et vérifié est nécessaire.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]], [], true, 'platform'); }
            error_log('SYNKRA website studio initialization failed: ' . $e->getMessage());
            response_status(503);
            return synkra_render_status_page(503, t('Studio indisponible'), t('Le studio est momentanément indisponible. Réessayez.'), [['label'=>t('Réessayer'),'href'=>route('professional-workspace')],['label'=>t('Ouvrir SYNKRA'),'href'=>route('platform')]]);
        }
        // La page se prépare après les documents légaux : sans eux, l'entreprise n'est pas créée.
        if (business_verification_is_editable_status((string)$business['verification_status'])) {
            try {
                document_check_ensure_schema($db);
                $documentsReady = business_verification_documents_complete($db, $business);
            } catch (Throwable $e) {
                error_log('SYNKRA studio document check failed: ' . $e->getMessage());
                $documentsReady = false;
            }
            if (!$documentsReady) {
                session()->put('business_verification_notice', 'Terminez d’abord vos documents légaux : votre page s’ouvre juste après.');
                return auth_redirect(route('business.verification') . '?business=' . rawurlencode(strtolower($publicId)) . '#documents');
            }
        }
        $businessName = (string)$business['display_name'];
        $trade = pro_trade((string)$business['type_key']);
        $ownCover = business_media_cover((string)$business['public_id']);
        $businessLabel = $businessName === 'New business draft' ? t('Entreprise sans nom') : $businessName;
        $business ??= null;
        $csrf ??= null;
        $hasSavedSettings ??= null;
        $isOnline ??= null;
        $isPublishedSite ??= null;
        $settingsHash ??= null;
        $publishedHash ??= null;
        $settings ??= null;
        $defaults ??= null;
        $publishedSettings ??= null;
        return view('business.business-customization', compact('business', 'businessLabel', 'csrf', 'defaults', 'hasSavedSettings', 'isOnline', 'isPublishedSite',
                    'ownCover', 'publishedHash', 'publishedSettings', 'settings', 'settingsHash', 'trade'));
    }

    public function sitePreview()
    {
        $user = auth_user();
        if (!$user) { response_status(401); return response('Connectez-vous pour voir cet aperçu.'); }
        $publicId = request()->query('business') ?? '';
        if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { response_status(404); return response('Cet aperçu n’est pas disponible.'); }
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('Pragma: no-cache');
        response_header('X-Robots-Tag: noindex, nofollow, noarchive');
        response_header('X-Frame-Options: SAMEORIGIN');
        response_header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'none'; frame-ancestors 'self'");
        response_header('Referrer-Policy: no-referrer');
        try {
            $db = auth_db();
            $isAdmin = in_array('synkra_admin', auth_active_roles_for_user_id($db, (int)$user['id']), true);
            if ($isAdmin) {
                $query = $db->prepare("SELECT b.id,b.public_id,(SELECT t.type_key FROM business_types t WHERE t.id=b.business_type_id) AS type_key,b.owner_user_id,b.display_name,b.description,b.city,b.address_line_1,
                        b.contact_email,b.contact_phone,b.template_key,b.verification_status,b.operational_status
                    FROM businesses b WHERE b.public_id=? AND b.verification_status='pending'
                    AND b.operational_status='inactive' AND b.template_key='reservation' LIMIT 1");
                $query->execute([strtolower($publicId)]);
                $business = $query->fetch(PDO::FETCH_ASSOC);
                if (!$business) { response_status(404); return response('Cet aperçu n’est pas disponible.'); }
                $settingsQuery = $db->prepare('SELECT settings_json FROM business_site_settings WHERE business_id=? LIMIT 1');
                $settingsQuery->execute([(int)$business['id']]);
                $settings = business_site_settings_from_json($settingsQuery->fetchColumn(), (string)$business['display_name'], (string)($business['description'] ?? ''));
            } else {
                $db->beginTransaction();
                business_site_lock_editor_account($db, (int)$user['id'], false);
                $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
                $settingsRecord = business_site_locked_settings($db, $business);
                $settings = $settingsRecord['settings'];
                $db->commit();
            }
            $resourcesQuery = $db->prepare("SELECT id,slug,resource_type,name,description,cover_image_path,panorama_image_path,city,capacity,
                    pricing_unit,price,currency FROM resources WHERE business_id=? AND status<>'archived' ORDER BY name,id");
            $resourcesQuery->execute([(int)$business['id']]);
            $resourceRows = $resourcesQuery->fetchAll(PDO::FETCH_ASSOC);
            $approvedImages = array_column(business_site_hero_assets(), 'path');
            $resources = [];
            foreach ($resourceRows as $resource) {
                $path = is_string($resource['cover_image_path']) ? $resource['cover_image_path'] : '';
                $resource['preview_image'] = business_media_offer('room', $resource['id']) ?? (in_array($path, $approvedImages, true) ? $path : null);
                $resource['preview_panorama'] = synkra_panorama_path(is_string($resource['panorama_image_path']) ? $resource['panorama_image_path'] : null);
                $resources[] = $resource;
            }
            $type = (string)$business['type_key'];
            $offers = $type !== 'coworking' ? pro_site_offers($db, (int)$business['id'], (string)$business['public_id'], $type)
                : array_map(static fn(array $r): array => ['name' => $r['name'], 'text' => (string)$r['description'], 'price' => $r['price'], 'currency' => $r['currency'],
                    'unit' => $r['pricing_unit'] === 'day' ? 'jour' : 'heure', 'photo' => $r['preview_image']], $resources);
            $layoutData = module_layout_data($type === 'coworking' ? 'Salles et coworking' : (string)$business['display_name'], ['area' => 'client', 'shop' => (string)$business['public_id'], 'shop_settings' => $settings,
                'icon' => 'building', 'no_assistant' => true, 'eyebrow' => $type === 'coworking' ? (string)$settings['business_name'] : module_business_type_name($db, (int)$business['id']) . ' · ' . $business['city'],
                'scripts' => ['js/studio-preview.js?v=1']]);
            $photos = business_media_cover((string)$business['public_id']) !== null || !business_media_uses_library((string)$business['public_id']) ? []
                : array_column(business_site_hero_assets(), 'path', 'key');
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            if ($e instanceof BusinessPublicationException) { response_status($e->httpStatus); return response($e->httpStatus === 403 ? 'Un compte professionnel actif et vérifié est nécessaire.' : 'Cet aperçu n’est pas disponible.'); }
            error_log('SYNKRA private template preview failed: ' . $e->getMessage());
            response_status(503);
            return response('L’aperçu est momentanément indisponible.');
        }
        return view('site.preview', compact('layoutData', 'offers', 'photos'));
    }

    public function siteSettings()
    {
        response_header('Content-Type: application/json; charset=utf-8');
        response_header('Cache-Control: no-store, private');
        response_header('X-Content-Type-Options: nosniff');

        if (!request()->isMethod('POST')) {
            response_header('Allow: POST');
            return business_json(405, ['ok' => false, 'message' => 'Enregistrez depuis le studio de votre page.']);
        }
        $user = auth_user();
        if (!$user) return business_json(401, ['ok' => false, 'message' => t('Reconnectez-vous avant d’enregistrer.')]);
        if (!auth_verify_csrf()) return business_json(403, ['ok' => false, 'message' => t('Votre session a expiré. Rechargez la page et réessayez.')]);
        $publicId = request()->post('business') ?? '';
        $serialized = request()->post('settings') ?? '';
        if (!is_string($publicId) || !business_publication_valid_id($publicId) || !is_string($serialized) || strlen($serialized) > 16000) {
            return business_json(422, ['ok' => false, 'message' => t('Vérifiez vos modifications, puis réessayez.')]);
        }
        try {
            $input = json_decode($serialized, true, 32, JSON_THROW_ON_ERROR);
            $db = auth_db();
            $settings = business_site_normalize_settings($input, '');
            if (($problem = business_name_error($settings['business_name'])) !== null) throw new DomainException($problem);
            $db->beginTransaction();
            business_site_lock_editor_account($db, (int)$user['id'], false);
            $business = business_site_lock_editable_business($db, (int)$user['id'], $publicId);
            $current = business_site_locked_settings($db, $business);
            $expectedHash = business_site_require_expected_hash(request()->post('expected_settings_hash'));
            $currentHash = business_site_settings_hash($current['settings'], (string)$business['display_name']);
            $requestedHash = business_site_settings_hash($settings, (string)$business['display_name']);
            if (!hash_equals($currentHash, $expectedHash) && !hash_equals($currentHash, $requestedHash)) {
                throw new BusinessPublicationException('Une version plus récente a été enregistrée ailleurs. Rechargez le studio avant d’enregistrer.', 409);
            }

            $json = business_site_canonical_settings($settings, (string)$business['display_name']);
            if (!hash_equals($currentHash, $requestedHash) || !$current['exists']) {
                $save = $db->prepare('INSERT INTO business_site_settings (business_id,settings_json,schema_version) VALUES (?, ?, 1)
                    ON DUPLICATE KEY UPDATE settings_json=VALUES(settings_json),schema_version=VALUES(schema_version)');
                $save->execute([(int)$business['id'], $json]);
            }
            $db->commit();
            return business_json(200, [
                'ok' => true,
                'business_name' => $settings['business_name'],
                'settings_hash' => hash('sha256', $json),
                'settings' => $settings,
                'message' => t('Design enregistré.'),
            ]);
        } catch (BusinessPublicationException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_json($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (DomainException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_json(422, ['ok' => false, 'message' => $e->getMessage()]);
        } catch (JsonException $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            return business_json(422, ['ok' => false, 'message' => t('Vérifiez vos modifications, puis réessayez.')]);
        } catch (Throwable $e) {
            if (isset($db) && $db instanceof PDO && $db->inTransaction()) $db->rollBack();
            error_log('SYNKRA website settings save failed.');
            return business_json(503, ['ok' => false, 'message' => t('Vos modifications n’ont pas pu être enregistrées. Réessayez.')]);
        }
    }
}
