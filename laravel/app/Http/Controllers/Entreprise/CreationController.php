<?php
declare(strict_types=1);

namespace App\Http\Controllers\Entreprise;

use App\Http\Controllers\Controller;
use BusinessVerificationException;
use DomainException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/** Créer son entreprise : informations, puis documents à vérifier. */
class CreationController extends Controller
{
    public function onboarding()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        $userId = (int)$user['id'];

        try {
            $db = auth_db();
            if (!auth_user_can_access_professional($db, $userId)) return auth_redirect(route('professional-enrollment'));
            $categoryRows = $db->query("SELECT id,type_key,name FROM business_types WHERE is_active=1 ORDER BY sort_order,name,id")->fetchAll(PDO::FETCH_ASSOC);
            if (!$categoryRows) throw new RuntimeException('Aucun métier n’est disponible pour le moment.');
        } catch (Throwable $e) {
            error_log('SYNKRA onboarding initialization failed: ' . $e->getMessage());
            response_status(503);
            return response(t('La création d’entreprise est indisponible pour le moment. Réessayez dans un instant.'));
        }
        $categories = [];
        foreach ($categoryRows as $row) $categories[(int)$row['id']] = $row;
        $draftPublicIdInput = request()->query('draft') ?? request()->post('draft') ?? '';
        $draftPublicId = is_string($draftPublicIdInput) ? trim($draftPublicIdInput) : '';
        if ($draftPublicId !== '' && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $draftPublicId) === 1) {
            $draftPublicId = strtolower($draftPublicId);
        }
        $draft = $draftPublicId !== '' ? business_onboarding_fetch_draft($db, $userId, $draftPublicId) : null;
        $isDraftEditable = $draft !== null && in_array($draft['verification_status'], ['draft', 'rejected'], true) && $draft['operational_status'] === 'inactive';
        if ($draft !== null && !$isDraftEditable) {
            response_status(409);
            return response(t('Ce dossier est en cours d’examen ou déjà décidé : il ne peut plus être modifié.'));
        }
        if ($draft !== null && $draft['template_key'] !== 'reservation') {
            response_status(409);
            return response(t('Ce brouillon n’est pas disponible.'));
        }
        $stepInput = request()->query('step') ?? request()->post('step') ?? 'template';
        $step = is_string($stepInput) && in_array($stepInput, ['template', 'details'], true) ? $stepInput : 'template';
        if ($draft === null && $step !== 'template') $step = 'template';
        $errors = [];
        $notice = '';

        $tokens = session('business_create_tokens') ?? [];
        if (!is_array($tokens)) $tokens = [];
        foreach ($tokens as $key => $entry) {
            if (!is_array($entry) || (int)($entry['created_at'] ?? 0) < time() - 3600) unset($tokens[$key]);
        }
        $createRequestKey = '';
        if (request()->isMethod('GET') && $draft === null) {
            $createRequestKey = business_onboarding_uuid_v4();
            $tokens[$createRequestKey] = ['created_at' => time(), 'public_id' => null];
            if (count($tokens) > 12) $tokens = array_slice($tokens, -12, null, true);
            session()->put('business_create_tokens', $tokens);
        } elseif (request()->isMethod('POST')) {
            $candidateKey = request()->post('creation_request_key') ?? '';
            if (is_string($candidateKey) && isset($tokens[$candidateKey])
                && (int)($tokens[$candidateKey]['created_at'] ?? 0) >= time() - 3600) $createRequestKey = $candidateKey;
        }

        $formValues = [
            'display_name' => (string)($draft['display_name'] ?? ''),
            'legal_name' => (string)($draft['legal_name'] ?? ''),
            'description' => (string)($draft['description'] ?? ''),
            'business_type_id' => (string)($draft['business_type_id'] ?? ''),
            'city' => (string)($draft['city'] ?? ''),
            'address_line_1' => (string)($draft['address_line_1'] ?? ''),
            'contact_email' => (string)($draft['contact_email'] ?? ''),
            'contact_phone' => (string)($draft['contact_phone'] ?? ''),
        ];
        if ($formValues['display_name'] === BUSINESS_DRAFT_NAME) $formValues['display_name'] = '';
        if ($formValues['legal_name'] === BUSINESS_DRAFT_NAME) $formValues['legal_name'] = '';
        $typeInput = request()->query('type') ?? '';
        if ($draft !== null && is_string($typeInput) && isset($categories[(int)$typeInput])) $formValues['business_type_id'] = (string)(int)$typeInput;
        $fieldErrors = [];

        if (request()->isMethod('POST')) {
            if (!auth_verify_csrf()) {
                $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
            } elseif (!is_string(request()->post('onboarding_action'))) {
                $errors[] = t('Cette action n’est pas disponible.');
            } elseif (request()->post('onboarding_action') === 'create_draft') {
                $categoryId = (int)(is_string(request()->post('business_type_id')) ? request()->post('business_type_id') : 0);
                if (!isset($categories[$categoryId])) $errors[] = t('Choisissez votre métier dans la liste.');
                if ($createRequestKey === '') $errors[] = t('Votre session a expiré. Rechargez la page et réessayez.');
                if (!$errors) {
                    try {
                        $existing = $db->prepare('SELECT public_id FROM businesses WHERE creation_request_key=? AND owner_user_id=? LIMIT 1');
                        $existing->execute([$createRequestKey, $userId]);
                        $existingId = $existing->fetchColumn();
                        if ($existingId) return auth_redirect(route('business.onboarding') . '?draft=' . rawurlencode((string)$existingId) . '&step=details');

                        if (!auth_rate_allowed('business-draft-create-ip', auth_client_ip(), 10, 60)
                            || !auth_rate_allowed('business-draft-create-user', (string)$userId, 8, 60)) {
                            $errors[] = t('Trop de brouillons créés. Attendez un peu avant de réessayer.');
                        } else {
                            $db->beginTransaction();
                            $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                                AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                            $eligible->execute([$userId]);
                            if (!$eligible->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
                                throw new DomainException(t('Un compte professionnel actif et vérifié est nécessaire.'));
                            }
                            $category = $categories[$categoryId] ?? null;
                            if (!$category || (int)$category['id'] < 1) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                            $activeCategory = $db->prepare("SELECT id FROM business_types WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE");
                            $activeCategory->execute([$categoryId]);
                            if (!$activeCategory->fetchColumn()) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                            $publicId = business_onboarding_uuid_v4();
                            $insert = $db->prepare("INSERT INTO businesses
                                (public_id,business_type_id,owner_user_id,legal_name,display_name,country_code,time_zone,
                                 verification_status,operational_status,template_key,creation_request_key)
                                VALUES (?,?,?,?,?,'MA','Africa/Casablanca','draft','inactive','reservation',?)");
                            $insert->execute([$publicId, $categoryId, $userId, 'New business draft', 'New business draft', $createRequestKey]);
                            $db->commit();
                            $tokens[$createRequestKey]['public_id'] = $publicId;
                            session()->put('business_create_tokens', $tokens);
                            return auth_redirect(route('business.onboarding') . '?draft=' . rawurlencode($publicId) . '&step=details');
                        }
                    } catch (PDOException $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        if ($e->getCode() === '23000') {
                            $existing = $db->prepare('SELECT public_id FROM businesses WHERE creation_request_key=? AND owner_user_id=? LIMIT 1');
                            $existing->execute([$createRequestKey, $userId]);
                            $existingId = $existing->fetchColumn();
                            if ($existingId) return auth_redirect(route('business.onboarding') . '?draft=' . rawurlencode((string)$existingId) . '&step=details');
                        }
                        error_log('SYNKRA business draft creation database operation failed.');
                        $errors[] = t('Le brouillon n’a pas pu être créé. Réessayez.');
                    } catch (DomainException $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors[] = $e->getMessage();
                    } catch (Throwable $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA business draft creation failed: ' . $e->getMessage());
                        $errors[] = t('Le brouillon n’a pas pu être créé. Réessayez.');
                    }
                }
                $step = 'template';
            } elseif (request()->post('onboarding_action') === 'save_details') {
                $step = 'details';
                if (!$draft || !$isDraftEditable) {
                    response_status(404);
                    return response(t('Ce brouillon n’est pas disponible.'));
                }
                foreach (['display_name', 'legal_name', 'description', 'city', 'address_line_1', 'contact_email', 'contact_phone', 'business_type_id'] as $key) {
                    $value = is_string(request()->post($key)) ? request()->post($key) : '';
                    $formValues[$key] = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
                }
                $fieldErrors = business_details_errors($formValues);
                $categoryId = (int)$formValues['business_type_id'];
                if (!isset($categories[$categoryId])) $fieldErrors['business_type_id'] = t('Choisissez votre métier dans la liste.');
                if ($fieldErrors) $errors[] = t('Il reste des champs à remplir ou à corriger. Ils sont signalés en rouge.');
                if (!$errors) {
                    try {
                        $db->beginTransaction();
                        $eligible = $db->prepare("SELECT id FROM users WHERE id=? AND status='active'
                            AND email_verified_at IS NOT NULL AND deleted_at IS NULL LIMIT 1 FOR UPDATE");
                        $eligible->execute([$userId]);
                        if (!$eligible->fetchColumn() || !auth_user_can_access_professional($db, $userId)) {
                            throw new DomainException(t('Un compte professionnel actif et vérifié est nécessaire.'));
                        }
                        $lock = $db->prepare("SELECT id FROM businesses WHERE public_id=? AND owner_user_id=?
                            AND verification_status IN ('draft','rejected') AND operational_status='inactive' AND template_key='reservation' LIMIT 1 FOR UPDATE");
                        $lock->execute([$draftPublicId, $userId]);
                        $businessId = $lock->fetchColumn();
                        if (!$businessId) throw new DomainException(t('Ce dossier est en cours d’examen ou déjà décidé : il ne peut plus être modifié.'));
                        $activeCategory = $db->prepare("SELECT id FROM business_types WHERE id=? AND is_active=1 LIMIT 1 FOR UPDATE");
                        $activeCategory->execute([(int)$categoryId]);
                        if (!$activeCategory->fetchColumn()) throw new DomainException(t('Choisissez votre métier dans la liste.'));
                        $update = $db->prepare("UPDATE businesses SET business_type_id=?,display_name=?,legal_name=?,description=?,country_code=?,city=?,
                            address_line_1=?,contact_email=?,contact_phone=?,time_zone=?,updated_at=UTC_TIMESTAMP()
                            WHERE id=? AND public_id=? AND owner_user_id=? AND verification_status IN ('draft','rejected') AND operational_status='inactive'");
                        $update->execute([
                            $categoryId, $formValues['display_name'], $formValues['legal_name'], $formValues['description'], 'MA', $formValues['city'],
                            $formValues['address_line_1'], strtolower($formValues['contact_email']), $formValues['contact_phone'], 'Africa/Casablanca',
                            (int)$businessId, $draftPublicId, $userId,
                        ]);
                        $db->commit();
                        return auth_redirect(route('business.verification') . '?business=' . rawurlencode($draftPublicId) . '#documents');
                    } catch (DomainException $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors[] = $e->getMessage();
                    } catch (Throwable $e) {
                        if ($db->inTransaction()) $db->rollBack();
                        error_log('SYNKRA business draft save failed: ' . $e->getMessage());
                        $errors[] = t('Vos informations n’ont pas pu être enregistrées. Réessayez.');
                    }
                }
            } else {
                $errors[] = t('Cette action n’est pas disponible.');
            }
        }

        /** Photo et phrase de chaque métier : tous les services du site sont ouverts aux professionnels. */
        $tradeCards = [
            'coworking' => ['assets/images/salle-reunion-lumineuse.jpg', 'Bureaux, salles de réunion et postes à l’heure ou à la journée.'],
            'car_rental' => ['assets/cars/photos/ford-bronco--hot-pepper-red.webp', 'Voitures, motos et quads, avec tarifs, caution et contrat.'],
            'moroccan_kitchen' => ['assets/food/photos/couscous-7.webp', 'Tajines, couscous et pastillas, en livraison ou à emporter.'],
            'private_chef' => ['assets/chef/photos/service.webp', 'Des menus par invité, cuisinés chez le client.'],
            'wedding_caterer' => ['assets/food/photos/nour-buffet-jardin.webp', 'Buffets et réceptions pour mariages, fiançailles et aqiqa.'],
            'pastry_orders' => ['assets/food/photos/chebakia.webp', 'Gâteaux marocains et plateaux sur commande.'],
            'cooking_class' => ['assets/experiences/photos/cuisine-preparation.webp', 'Des séances de cuisine à places limitées.'],
            'hammam_spa' => ['assets/spa/photos/hammam.webp', 'Hammam, gommage et massages sur rendez-vous.'],
            'outfit_rental' => ['assets/outfits/photos/temara-caftan-blanc.webp', 'Caftans, takchitas et tenues avec essayage et caution.'],
            'desert_tours' => ['assets/experiences/photos/desert-camp-feu.webp', 'Désert, Atlas et médinas, avec programme et guide.'],
            'bike_scooter' => ['assets/bikes/photos/velos-plage.webp', 'Vélos et scooters à la journée, avec livraison.'],
            'photo_studio' => ['assets/studio/photos/plateau-blanc.webp', 'Portraits, familles et enregistrements sur rendez-vous.'],
            'driver_service' => ['assets/driver/photos/berline-van.webp', 'Transferts aéroport et trajets à prix fixe.'],
        ];
        $selectedRegion = morocco_region_of($formValues['city']) ?? '';
        $postedRegion = post_text('region');
        if ($selectedRegion === '' && isset(MOROCCO_REGIONS[$postedRegion])) $selectedRegion = $postedRegion;
        $draftLabel = $draft && $draft['display_name'] !== BUSINESS_DRAFT_NAME ? (string)$draft['display_name'] : t('Entreprise sans nom');
        $fieldError = static fn(string $key): string => isset($fieldErrors[$key]) ? '<p class="field-error" id="error-' . $key . '">' . auth_h($fieldErrors[$key]) . '</p>' : '';
        $aria = static fn(string $key): string => isset($fieldErrors[$key]) ? ' aria-invalid="true" aria-describedby="error-' . $key . '"' : '';
        $csrf = auth_csrf_token();
        $category ??= null;
        return $this->proPage('business.business-onboarding', compact('aria', 'categories', 'category', 'createRequestKey', 'csrf', 'draft', 'draftLabel', 'draftPublicId',
                    'errors', 'fieldError', 'formValues', 'selectedRegion', 'step', 'tradeCards'), $step === 'template' ? 'Quel est votre métier ?' : 'Présentez votre entreprise.', 'onboarding-page', ['css/loading.css?v=sombre1'], ['js/business-onboarding.js?v=pro2', 'js/loading.js?v=2'], [
            'icon' => 'building', 'back' => ['Espace pro', route('professional-workspace')], 'photo' => $step === 'template' ? 'assets/platform/photos/commercante-poterie.webp' : ($tradeCards[$draft['type_key'] ?? '']['0'] ?? 'assets/platform/photos/commercante-poterie.webp'),
            'subtitle' => $step === 'template' ? 'Tous les services de SYNKRA sont ouverts aux professionnels. Choisissez le vôtre : les outils s’adaptent.' : 'Tous les champs sont obligatoires : la page suivante s’ouvre quand tout est rempli. Rien n’est publié pour l’instant.',
        ]);
    }

    /**
    * Documents légaux d'une entreprise : statut et numéros, papiers obligatoires, récapitulatif et envoi.
    * Sans les documents acceptés, l'entreprise n'est pas créée : ni page, ni envoi, ni publication.
    */
    public function verification()
    {
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=build');
        $userId = (int)$user['id'];
        $publicId = request()->query('business') ?? request()->post('business') ?? '';
        if (!is_string($publicId) || !synkra_is_uuid(strtolower($publicId))) { response_status(404); return response(te('Ce dossier n’est pas disponible.')); }
        $publicId = strtolower($publicId);
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Robots-Tag: noindex, nofollow, noarchive');
        $self = route('business.verification') . '?business=' . rawurlencode($publicId);
        $errors = [];
        $errorSlot = '';
        try {
            $db = auth_db();
            if (!auth_user_can_access_professional($db, $userId)) return auth_redirect(route('professional-enrollment'));
            document_check_ensure_schema($db);
            $business = business_verification_business_id($db, $userId, $publicId);
            $canEdit = static fn(array $b): bool => business_verification_is_editable_status((string)$b['verification_status']) && $b['operational_status'] === 'inactive' && $b['template_key'] === 'reservation';
            // Les informations d'abord : cette page reste fermée tant qu'il manque un champ.
            if ($canEdit($business) && !business_details_complete($business)) return auth_redirect(route('business.onboarding') . '?draft=' . rawurlencode($publicId) . '&step=details');

            if (request()->isMethod('POST')) {
                $action = post_text('verification_action');
                $anchor = '#documents';
                try {
                    if ((int)request()->header('Content-Length', '0') > 0 && request()->post() === []) throw new BusinessVerificationException('Le fichier dépasse 5 Mo.');
                    if (!auth_verify_csrf()) throw new BusinessVerificationException('Votre session a expiré. Rechargez la page et réessayez.', 403);
                    if ($action === 'save_information') {
                        $resend = business_verification_save_information($db, $userId, $publicId, request()->post());
                        session()->put('business_verification_notice', $resend ? 'Numéros enregistrés. Renvoyez les documents qui portent l’ancien numéro.' : 'Statut et numéros enregistrés. Ajoutez maintenant vos documents.');
                    } elseif ($action === 'upload_document') {
                        $errorSlot = post_text('document_type');
                        if (!auth_rate_allowed('business-document-user', (string)$userId, 40, 60)) throw new BusinessVerificationException('Trop d’essais. Attendez un peu avant de renvoyer un document.', 429);
                        $file = uploaded_file_array('document');
                        business_verification_store_document($db, $userId, $publicId, request()->post(), $file);
                        session()->put('business_verification_notice', $errorSlot === 'supporting_document' ? 'Photo ajoutée au dossier.' : 'Document reconnu et accepté.');
                    } elseif ($action === 'delete_document') {
                        business_verification_delete_document($db, $userId, $publicId, post_text('document'));
                        session()->put('business_verification_notice', 'Document retiré du dossier.');
                    } elseif ($action === 'submit_application') {
                        $anchor = '#envoi';
                        if ((request()->post('confirm_accuracy') ?? '') !== '1') throw new BusinessVerificationException('Confirmez que vos informations et vos documents sont exacts.');
                        $submission = business_verification_submit($db, $userId, $publicId);
                        synkra_email_after_commit($db, 'application_submitted', static fn(): bool => synkra_email_application_submitted($db, (int)$submission['business_id']));
                        session()->put('business_verification_notice', 'Dossier envoyé. L’équipe SYNKRA l’examine et vous répond par e-mail.');
                        $anchor = '';
                    } else {
                        throw new BusinessVerificationException('Cette action n’est pas disponible.');
                    }
                    return auth_redirect($self . $anchor);
                } catch (BusinessVerificationException $e) {
                    $errors[] = t($e->getMessage());
                    response_status($e->httpStatus);
                } catch (Throwable $e) {
                    error_log('SYNKRA business verification operation failed: ' . $e->getMessage());
                    $errors[] = t('Cette action n’a pas pu être terminée. Réessayez.');
                    response_status(503);
                }
                $business = business_verification_business_id($db, $userId, $publicId);
            }
            $query = $db->prepare('SELECT d.public_id, d.document_type, d.original_filename, d.status, c.keywords FROM business_documents d
                LEFT JOIN business_document_checks c ON c.document_id=d.id WHERE d.business_id=? ORDER BY d.uploaded_at DESC, d.id DESC');
            $query->execute([(int)$business['id']]);
            $documents = [];
            foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) $documents[$row['document_type']][] = $row;
            $typeQuery = $db->prepare('SELECT type_key FROM business_types WHERE id=?');
            $typeQuery->execute([(int)$business['business_type_id']]);
            $tradeHint = DOCUMENT_CHECK_TRADE_HINTS[(string)$typeQuery->fetchColumn()] ?? '';
            $checks = business_verification_completeness($db, $business);
            $documentsDone = business_verification_documents_complete($db, $business);
        } catch (BusinessVerificationException $e) {
            response_status($e->httpStatus);
            return response(te($e->getMessage()));
        } catch (Throwable $e) {
            error_log('SYNKRA business verification page could not load: ' . $e->getMessage());
            response_status(503);
            return response(te('Cette page est momentanément indisponible. Réessayez dans un instant.'));
        }
        $notice = (string)(session('business_verification_notice') ?? '');
        session()->forget(['business_verification_notice']);
        $editable = $canEdit($business);
        $legalDone = business_verification_legal_complete($business);
        $status = (string)$business['verification_status'];
        $done = count(array_filter($checks, static fn(array $c): bool => $c[1]));
        $ready = $done === count($checks);
        $pageDone = (bool)end($checks)[1];
        $photosDone = business_media_count($db, (int)$business['id']) >= BUSINESS_MEDIA_MINIMUM;
        $structures = ['individual_entrepreneur' => 'Auto-entrepreneur', 'sole_proprietorship' => 'Entreprise individuelle (personne physique)', 'sarl' => 'SARL', 'sarl_au' => 'SARL AU (associé unique)',
            'sa' => 'SA', 'partnership' => 'SNC ou société de personnes', 'association' => 'Association', 'cooperative' => 'Coopérative', 'other' => 'Autre'];
        $csrf = auth_csrf_token();
        $hidden = static fn(string $action): string => '<input type="hidden" name="_token" value="' . auth_h($csrf) . '"><input type="hidden" name="business" value="' . auth_h($publicId) . '"><input type="hidden" name="verification_action" value="' . $action . '">';
        $posted = static fn(string $key): string => (string)(is_string(request()->post($key)) ? request()->post($key) : ($business[$key] ?? ''));
        $slots = DOCUMENT_CHECK_TYPES + ['supporting_document' => ['title' => 'Vraie photo de votre lieu, équipe ou véhicules', 'required' => true,
            'help' => 'Une photo prise par vous. Elle montre à l’équipe SYNKRA que l’entreprise existe vraiment.', 'examples' => ['Façade, salle, cuisine, véhicules ou équipe au travail']]];
        $missing = array_values(array_filter($checks, static fn(array $c): bool => !$c[1]));

        $documentsDone ??= null;
        $business ??= null;
        $documents ??= null;
        $tradeHint ??= null;
        $file ??= null;
        $checks ??= null;
        return $this->proPage('business.business-verification', compact('business', 'checks', 'documents', 'documentsDone', 'editable', 'errorSlot', 'errors', 'file', 'hidden',
                    'legalDone', 'missing', 'notice', 'pageDone', 'photosDone', 'posted', 'publicId', 'ready', 'self', 'slots',
                    'status', 'structures', 'tradeHint'), 'Vos documents légaux', 'verification-page', ['css/loading.css?v=sombre1'], ['js/business-verification.js?v=pro2', 'js/document-reader.js?v=adresses1', 'js/loading.js?v=2'], [
            'icon' => 'key', 'back' => ['Espace pro', route('professional-workspace')], 'photo' => 'assets/platform/photos/commercante-poterie.webp',
            'subtitle' => sprintf(t('Ils sont obligatoires. Sans eux, « %s » n’est pas créée et reste invisible pour les clients.'), (string)$business['display_name']),
        ]);
    }

    public function document()
    {
        $user = auth_user();
        if (!$user) { return synkra_render_status_page(401, 'Connexion nécessaire', 'Connectez-vous avec un compte professionnel autorisé pour ouvrir ce document.', [['label'=>'Se connecter','href'=>route('login') . '?theme=platform&next=platform']]); }
        $publicId = request()->query('document') ?? '';
        if (!is_string($publicId) || preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $publicId) !== 1) { return synkra_render_status_page(404, 'Document indisponible', 'Ce document n’est pas disponible.', [['label'=>'Ouvrir l’espace professionnel','href'=>route('professional-workspace')]]); }
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('Pragma: no-cache');
        response_header('X-Content-Type-Options: nosniff');
        response_header('Referrer-Policy: no-referrer');
        try {
            $db = auth_db();
            $userId = (int)$user['id'];
            if (!auth_user_can_access_professional($db, $userId)) { return synkra_render_status_page(403, 'Accès professionnel nécessaire', 'Ce compte ne peut pas ouvrir ce document.', [['label'=>'Ouvrir l’espace professionnel','href'=>route('professional-workspace')]], [], true, 'platform'); }
            $query = $db->prepare('SELECT d.storage_filename,d.original_filename,d.mime_type,d.file_size
                FROM business_documents d INNER JOIN businesses b ON b.id=d.business_id
                WHERE d.public_id=? AND b.owner_user_id=? LIMIT 1');
            $query->execute([strtolower($publicId), $userId]);
            $document = $query->fetch(PDO::FETCH_ASSOC);
            if (!$document) { return synkra_render_status_page(404, 'Document indisponible', 'Ce compte ne peut pas ouvrir ce document.', [['label'=>'Ouvrir l’espace professionnel','href'=>route('professional-workspace')]]); }
            $path = business_verification_document_path((string)$document['storage_filename']);
            $mime = (string)$document['mime_type'];
            if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)
                || filesize($path) !== (int)$document['file_size']) { return synkra_render_status_page(404, 'Document indisponible', 'Ce document n’est pas disponible.', [['label'=>'Ouvrir l’espace professionnel','href'=>route('professional-workspace')]]); }
            $original = preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$document['original_filename']) ?? 'business-document';
            $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $original) ?? 'business-document';
            if ($fallback === '' || $fallback === '.' || $fallback === '..') $fallback = 'business-document';
            return response()->download($path, str_replace(['/', '\\', '%'], '_', $original), ['Content-Type' => $mime]);
        } catch (BusinessVerificationException $e) {
            $code = in_array($e->httpStatus, [403,404,422,503], true) ? $e->httpStatus : 404;
            return synkra_render_status_page($code, $code === 503 ? 'Documents momentanément indisponibles' : 'Document indisponible', 'Ce compte ne peut pas ouvrir ce document.', [['label'=>'Ouvrir l’espace professionnel','href'=>route('professional-workspace')]]);
        } catch (Throwable $e) {
            error_log('SYNKRA private document access failed.');
            return synkra_render_status_page(503, 'Documents momentanément indisponibles', 'Ce document est momentanément indisponible. Réessayez plus tard.', [['label'=>'Ouvrir l’espace professionnel','href'=>route('professional-workspace')]]);
        }
    }
}
