<?php
declare(strict_types=1);

namespace App\Http\Controllers\Entreprise;

use App\Http\Controllers\Controller;
use DomainException;
use PDO;
use PDOException;
use ProfessionalManagementException;
use Throwable;

/** Réglages : informations, horaires, espaces à réserver et clients inscrits. */
class SettingController extends Controller
{
    public function settings()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        if (!auth_user_has_role('business_owner')) { return synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]], [], true, 'platform'); }

        $db = null;
        $businesses = [];
        $selectedBusiness = null;
        $hours = [];
        $errors = [];
        $notice = (string)(session('professional_settings_notice') ?? '');
        session()->forget(['professional_settings_notice']);
        $selectedBusinessPublicId = query_text('business');
        $formBusiness = null;
        $submittedHours = null;
        $loadError = false;
        $weekdays = [1 => t('Lundi'), 2 => t('Mardi'), 3 => t('Mercredi'), 4 => t('Jeudi'), 5 => t('Vendredi'), 6 => t('Samedi'), 7 => t('Dimanche')];

        try {
            $db = auth_db();
            $businesses = professional_owned_businesses($db, (int)$user['id']);
            foreach ($businesses as $business) if ((string)$business['public_id'] === $selectedBusinessPublicId) $selectedBusiness = $business;
            if (!$selectedBusiness && $businesses !== [] && request()->isMethod('GET')) {
                $selectedBusiness = $businesses[0];
                $selectedBusinessPublicId = (string)$selectedBusiness['public_id'];
            }

            if (request()->isMethod('POST')) {
                $postBusiness = post_text('business_public_id');
                if (!auth_verify_csrf()) {
                    $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
                } elseif (!professional_is_public_id($postBusiness)) {
                    $errors[] = t('Choisissez une de vos entreprises.');
                } else {
                    try {
                        $db->beginTransaction();
                        professional_lock_active_owner($db, (int)$user['id']);
                        $action = post_text('settings_action');
                        if ($action === 'save_business') {
                            professional_save_business($db, (int)$user['id'], $postBusiness, request()->post());
                            $flash = t('Informations enregistrées.');
                            $settingsAnchor = '#business-information';
                        } elseif ($action === 'save_hours') {
                            professional_save_business_hours($db, (int)$user['id'], $postBusiness, request()->post());
                            $flash = t('Horaires enregistrés.');
                            $settingsAnchor = '#opening-hours';
                        } else {
                            throw new ProfessionalManagementException(t('Cette action n’est pas disponible.'));
                        }
                        $db->commit();
                        session()->put('professional_settings_notice', $flash);
                        return auth_redirect(route('business.settings') . '?business=' . rawurlencode($postBusiness) . $settingsAnchor);
                    } catch (ProfessionalManagementException $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors[] = $error->getMessage();
                        response_status($error->httpStatus);
                    } catch (PDOException $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA business settings database operation failed.');
                        $errors[] = t('Vos modifications n’ont pas pu être enregistrées. Réessayez.');
                        response_status(503);
                    } catch (Throwable $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA business settings operation failed.');
                        $errors[] = t('Vos modifications n’ont pas pu être enregistrées. Réessayez.');
                        response_status(503);
                    }
                }
                if ($postBusiness !== '') {
                    foreach ($businesses as $business) if ((string)$business['public_id'] === $postBusiness) $selectedBusiness = $business;
                    if ($selectedBusiness) $selectedBusinessPublicId = $postBusiness;
                }
                if ($selectedBusiness && (request()->post('settings_action') ?? '') === 'save_business') {
                    $formBusiness = $selectedBusiness;
                    foreach (array_intersect_key(request()->post(), array_flip([
                        'display_name', 'legal_name', 'registration_number', 'contact_email', 'contact_phone',
                        'country_code', 'address_line_1', 'address_line_2', 'city', 'postal_code',
                    ])) as $key => $value) if (is_string($value)) $formBusiness[$key] = $value;
                }
                if (is_array(request()->post('opens_at')) || is_array(request()->post('closed'))) {
                    $submittedHours = [
                        'opens_at' => is_array(request()->post('opens_at')) ? request()->post('opens_at') : [],
                        'closes_at' => is_array(request()->post('closes_at')) ? request()->post('closes_at') : [],
                        'closed' => is_array(request()->post('closed')) ? request()->post('closed') : [],
                    ];
                }
            }

            if ($selectedBusiness) {
                $query = $db->prepare('SELECT weekday, is_closed, opens_at, closes_at FROM business_hours WHERE business_id=? ORDER BY weekday');
                $query->execute([(int)$selectedBusiness['id']]);
                foreach ($query->fetchAll() as $row) $hours[(int)$row['weekday']] = $row;
            }
        } catch (Throwable $error) {
            error_log('SYNKRA professional business settings could not be loaded.');
            $loadError = true;
            response_status(503);
        }

        $formBusiness ??= $selectedBusiness ?? [];
        $tabType = (string)($selectedBusiness['type_key'] ?? 'coworking');
        return $this->page('business.business-settings', 'Infos et horaires', ['area' => 'pro', 'icon' => 'clock', 'business' => $selectedBusiness ?: null, 'businesses' => $businesses,
            'subtitle' => 'Vos coordonnées et vos heures d’ouverture, visibles par les clients.', 'styles' => ['css/gestion.css?v=design1'], 'scripts' => ['js/loading.js?v=2']],
            compact('tabType', 'businesses', 'errors', 'formBusiness', 'hours', 'loadError', 'notice', 'selectedBusiness',
            'selectedBusinessPublicId', 'submittedHours', 'weekdays'));
    }

    public function resources()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        if (!auth_user_has_role('business_owner')) { return synkra_render_status_page(403, t('Accès réservé'), t('Ce compte n’a pas accès à cette page.'), [['label'=>t('Ouvrir l’espace pro'),'href'=>route('professional-workspace')]], [], true, 'platform'); }

        $db = null;
        $businesses = [];
        $resources = [];
        $selectedBusiness = null;
        $selectedBusinessPublicId = query_text('business');
        $editingPublicId = query_text('resource');
        $editingResource = null;
        $errors = [];
        $loadError = false;
        $notice = (string)(session('professional_resource_notice') ?? '');
        session()->forget(['professional_resource_notice']);

        try {
            $db = auth_db();
            $businesses = professional_owned_businesses($db, (int)$user['id']);
            foreach ($businesses as $business) if ((string)$business['public_id'] === $selectedBusinessPublicId) $selectedBusiness = $business;
            if (!$selectedBusiness && $businesses !== [] && request()->isMethod('GET')) {
                $selectedBusiness = $businesses[0];
                $selectedBusinessPublicId = (string)$selectedBusiness['public_id'];
            }

            if ($selectedBusiness && ($tradePage = professional_redirect_to_trade($selectedBusiness, 'catalog'))) return $tradePage;

            if (request()->isMethod('POST')) {
                $postBusiness = post_text('business_public_id');
                if (!auth_verify_csrf()) {
                    $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
                } elseif (!professional_is_public_id($postBusiness)) {
                    $errors[] = t('Choisissez une de vos entreprises.');
                } else {
                    try {
                        $db->beginTransaction();
                        professional_lock_active_owner($db, (int)$user['id']);
                        $action = post_text('management_action');
                        if ($action === 'create_resource') {
                            $newPublicId = professional_create_resource($db, (int)$user['id'], $postBusiness, request()->post());
                            $flash = t('Prestation ajoutée.');
                        } elseif ($action === 'update_resource') {
                            professional_update_resource($db, (int)$user['id'], $postBusiness,
                                post_text('resource_public_id'), request()->post());
                            $flash = t('Prestation enregistrée. Le prix des réservations passées ne change pas.');
                        } elseif ($action === 'change_status') {
                            $status = post_text('new_status');
                            if (in_array($status, ['inactive', 'archived'], true)
                                && (!is_string(request()->post('confirm_change')) || request()->post('confirm_change') !== '1')) {
                                throw new ProfessionalManagementException(t('Cochez la case pour confirmer.'));
                            }
                            professional_change_resource_status($db, (int)$user['id'], $postBusiness,
                                post_text('resource_public_id'), $status);
                            $flash = $status === 'archived' ? t('Prestation archivée. Son historique est conservé.') : t('État mis à jour.');
                        } else {
                            throw new ProfessionalManagementException(t('Cette action n’est pas disponible.'));
                        }
                        $db->commit();
                        session()->put('professional_resource_notice', $flash);
                        $resourceQuery = isset($newPublicId) ? '&resource=' . rawurlencode($newPublicId) : '';
                        return auth_redirect(route('business.resources') . '?business=' . rawurlencode($postBusiness) . $resourceQuery);
                    } catch (ProfessionalManagementException $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors[] = $error->getMessage();
                        response_status($error->httpStatus);
                    } catch (PDOException $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA resource management database operation failed.');
                        $errors[] = t('La modification n’a pas pu être enregistrée. Vérifiez qu’elle n’existe pas déjà.');
                        response_status(503);
                    } catch (Throwable $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA resource management operation failed.');
                        $errors[] = t('La modification n’a pas pu être enregistrée. Réessayez.');
                        response_status(503);
                    }
                }
                if ($postBusiness !== '') {
                    foreach ($businesses as $business) if ((string)$business['public_id'] === $postBusiness) $selectedBusiness = $business;
                    if ($selectedBusiness) $selectedBusinessPublicId = $postBusiness;
                }
            }

            if ($selectedBusiness) {
                $query = $db->prepare('SELECT id, public_id, slug, resource_type, name, description, cover_image_path, panorama_image_path, city, country_code, capacity, pricing_unit, price, currency, status, created_at, updated_at FROM resources WHERE business_id=? ORDER BY CASE status WHEN "active" THEN 1 WHEN "draft" THEN 2 WHEN "inactive" THEN 3 ELSE 4 END, name, id');
                $query->execute([(int)$selectedBusiness['id']]);
                $resources = $query->fetchAll();
                $amenityOptions = professional_amenity_options($db);
                $monthPrices = [];
                try { $monthPrices = $db->query('SELECT id, month_price FROM resources WHERE business_id=' . (int)$selectedBusiness['id'])->fetchAll(PDO::FETCH_KEY_PAIR); } catch (PDOException) {}
                foreach ($resources as &$resourceRow) {
                    $resourceRow['amenity_keys'] = professional_resource_amenities($db, (int)$resourceRow['id']);
                    $resourceRow['month_price'] = $monthPrices[(int)$resourceRow['id']] ?? null;
                }
                unset($resourceRow);
                if ($editingPublicId !== '' && professional_is_uuid($editingPublicId)) {
                    foreach ($resources as $resource) if ((string)$resource['public_id'] === $editingPublicId) $editingResource = $resource;
                }
            }
        } catch (Throwable $error) {
            error_log('SYNKRA professional resources could not be loaded.');
            $loadError = true;
            response_status(503);
        }

        $resourceTypes = ['coworking' => t('Espace de coworking'), 'meeting' => t('Salle de réunion')];
        $images = [];
        foreach (glob(public_path() . '/assets/images/*') ?: [] as $file) {
            if (!is_file($file) || preg_match('/\.(?:avif|gif|jpe?g|png|webp)$/i', $file) !== 1) continue;
            $images[] = 'assets/images/' . basename($file);
        }
        $panoramas = synkra_panorama_files();
        // Seules les entreprises d'exemple utilisent la bibliothèque : un professionnel envoie ses photos dans « Mes photos ».
        if (!business_media_uses_library((string)$business['public_id'])) $images = [];
        $weekdays = [1 => t('Lundi'), 2 => t('Mardi'), 3 => t('Mercredi'), 4 => t('Jeudi'), 5 => t('Vendredi'), 6 => t('Samedi'), 7 => t('Dimanche')];
        $amenityOptions ??= null;
        $tabType = (string)($selectedBusiness['type_key'] ?? 'coworking');
        return $this->page('business.business-resources', 'Salles et prix', ['area' => 'pro', 'icon' => 'building', 'business' => $selectedBusiness ?: null, 'businesses' => $businesses,
            'subtitle' => 'Vos salles, leurs tarifs, leurs équipements et leurs photos.', 'styles' => ['css/gestion.css?v=design1'], 'scripts' => ['js/loading.js?v=2']],
            compact('tabType', 'amenityOptions', 'businesses', 'editingResource', 'errors', 'images', 'loadError', 'notice', 'panoramas',
            'resourceTypes', 'resources', 'selectedBusiness', 'selectedBusinessPublicId'));
    }

    public function customerEnroll()
    {
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Content-Type-Options: nosniff');

        $businessPublicId = is_string(request()->post('business_public_id') ?? request()->query('business'))
            ? strtolower(trim((string)(request()->post('business_public_id') ?? request()->query('business')))) : '';
        if (!business_publication_valid_id($businessPublicId)) {
            return synkra_render_status_page(404, 'Entreprise indisponible', 'La page de cette entreprise n’est pas disponible.', [['label'=>'Retour à SYNKRA','href'=>route('platform')]]);
        }

        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?business=' . rawurlencode($businessPublicId));
        if (!auth_user_has_role('client')) {
            return synkra_render_status_page(403, 'Accès client indisponible', 'Ce compte est un compte entreprise. Pour réserver, utilisez un compte client.', [['label'=>'Retour à la page de l’entreprise','href'=>route('site') . '?business=' . rawurlencode($businessPublicId)]]);
        }

        $db = auth_db();
        $business = business_customer_lookup($db, $businessPublicId, false);
        if (!$business) return synkra_render_status_page(404, 'Entreprise indisponible', 'La page de cette entreprise n’est pas disponible.', [['label'=>'Retour à SYNKRA','href'=>route('platform')]]);
        if (business_customer_is_active_member($db, (int)$user['id'], (int)$business['id'])) {
            return auth_redirect(route('reservations') . '?business=' . rawurlencode($businessPublicId));
        }

        $membershipStatus = business_customer_status($db, (int)$user['id'], (int)$business['id']);
        $errors = [];
        $notice = '';
        if (request()->isMethod('POST')) {
            if (!hash_equals($businessPublicId, strtolower(trim(post_text('business_public_id'))))) {
                $errors[] = 'L’entreprise a changé. Rechargez la page et réessayez.';
            } elseif (!auth_verify_csrf()) {
                $errors[] = 'Votre session a expiré. Rechargez la page et réessayez.';
            } elseif ($membershipStatus === 'suspended') {
                $errors[] = 'Votre inscription n’est pas active. Contactez l’entreprise.';
            } elseif (!auth_rate_allowed('business-customer-enroll', (string)$user['id'] . ':' . (string)$business['id'], 8, 60)) {
                $errors[] = 'Trop d’essais. Attendez un moment avant de réessayer.';
            } else {
                try {
                    $db->beginTransaction();
                    business_customer_enroll($db, (int)$user['id'], (int)$business['id']);
                    $db->commit();
                    session()->put('business_customer_notice', 'Vous êtes maintenant client de ' . (string)$business['display_name'] . '.');
                    return auth_redirect(route('reservations') . '?business=' . rawurlencode($businessPublicId));
                } catch (DomainException $error) {
                    if ($db->inTransaction()) $db->rollBack();
                    $errors[] = $error->getMessage();
                } catch (Throwable $error) {
                    if ($db->inTransaction()) $db->rollBack();
                    error_log('SYNKRA business customer enrollment failed.');
                    $errors[] = 'L’inscription n’a pas abouti. Réessayez.';
                }
            }
        }

        $canJoin = business_customer_lookup($db, $businessPublicId, true) !== null;
        $businessUrl = route('site') . '?business=' . rawurlencode($businessPublicId);
        return $this->page('business.business-customer-enroll', sprintf(t('Devenir client de %s'), (string)$business['display_name']), ['area' => 'client', 'icon' => 'user',
            'photo' => business_media_cover($businessPublicId), 'eyebrow' => (string)$business['display_name'],
            'subtitle' => 'Votre compte SYNKRA sert partout. Il faut seulement vous inscrire une fois chez cette entreprise.',
            'back' => ['Retour à l’entreprise', $businessUrl], 'styles' => ['css/gestion.css?v=design1'], 'scripts' => ['js/loading.js?v=2']],
            compact('business', 'businessPublicId', 'businessUrl', 'canJoin', 'errors', 'membershipStatus', 'user'));
    }
}
