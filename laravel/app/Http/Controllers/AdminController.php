<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use BusinessVerificationException;
use ModuleException;
use PDO;
use Throwable;

class AdminController extends Controller
{
    /** Page de l'administration : menu commun, jamais dans les moteurs de recherche ni dans une autre page. */
    private function adminPage(string $view, string $title, string $icon, string $subtitle, array $data, string $actions = '', ?array $back = null)
    {
        response_header('X-Robots-Tag: noindex, nofollow, noarchive');
        response_header('Referrer-Policy: same-origin');
        response_header("Content-Security-Policy: object-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
        return $this->page($view, $title, ['area' => 'admin', 'eyebrow' => 'Administration SYNKRA', 'icon' => $icon, 'subtitle' => $subtitle,
            'actions' => $actions, 'back' => $back, 'styles' => ['css/analytics.css', 'css/admin.css']], $data);
    }

    /** Filtres de l'adresse : texte libre pour « q », sinon seulement une valeur connue. */
    private function filters(array $allowed): array
    {
        $filters = ['q' => mb_substr(trim(module_input(request()->query(), 'q') ?? ''), 0, 100)];
        foreach ($allowed as $name => $values) {
            $value = module_input(request()->query(), $name) ?? '';
            $filters[$name] = array_key_exists($value, $values) ? $value : '';
        }
        return $filters;
    }

    private function pageNumber(): int
    {
        return max(1, min(100000, (int)(module_input(request()->query(), 'page') ?? '1')));
    }

    /** Statistiques de toute la plateforme. */
    public function dashboard()
    {
        $db = auth_db();
        admin_ensure_schema($db);
        admin_samples($samples = request()->query('exemples') === '1');
        $period = analytics_period(module_input(request()->query(), 'period') ?? '30d');
        $picker = '<form method="get" class="module-actions" aria-label="Période">' . ($samples ? '<input type="hidden" name="exemples" value="1">' : '') . '<label class="module-sr-only" for="period">Période</label><select id="period" name="period" data-autosubmit>';
        foreach (ANALYTICS_PERIODS as $key => $label) $picker .= '<option value="' . $key . '"' . ($period['key'] === $key ? ' selected' : '') . '>' . module_h($label) . '</option>';
        $picker .= '</select><noscript><button class="module-button module-button-small" type="submit">Afficher</button></noscript><a class="module-button module-button-light" href="'
            . module_h(route('admin.export') . '?period=' . $period['key'] . ($samples ? '&exemples=1' : '')) . '">' . module_icon('download') . 'Exporter</a><a class="module-button module-button-light" href="' . module_h(route('admin.report') . '?period=' . $period['key'] . ($samples ? '&exemples=1' : '')) . '">' . module_icon('download') . 'Rapport PDF</a></form>';
        return $this->adminPage('admin.dashboard', 'Statistiques de la plateforme', 'chart', 'Tous les services, toutes les entreprises et tous les clients.', [
            'period' => $period, 'overview' => admin_overview($db, $period), 'monthly' => admin_monthly($db), 'services' => admin_by_service($db, $period),
            'usage' => admin_usage($db, $period), 'daily' => admin_daily_visits($db), 'peaks' => admin_peak_hours($db, $period), 'complaints' => complaint_counts($db), 'top' => admin_top_businesses($db, $period), 'cities' => admin_cities($db),
            'samples' => $samples, 'sampleCount' => admin_sample_count($db), 'funnel' => admin_funnel($db, $period), 'roles' => admin_accounts_by_role($db),
            'latest' => admin_orders($db, ['q' => '', 'service' => '', 'etat' => ''], 1, 8)[1],
        ], $picker);
    }

    public function businesses()
    {
        $db = auth_db();
        $services = admin_service_names($db);
        $filters = $this->filters(['service' => $services, 'etat' => ADMIN_BUSINESS_STATES]);
        [$total, $rows] = admin_businesses($db, $filters, $page = $this->pageNumber());
        return $this->adminPage('admin.businesses', 'Entreprises', 'building', 'Toutes les entreprises inscrites, avec leur propriétaire et leur état.', compact('filters', 'services', 'total', 'rows', 'page'));
    }

    public function users()
    {
        $filters = $this->filters(['role' => ADMIN_USER_ROLES, 'etat' => ADMIN_USER_STATES]);
        [$total, $rows] = admin_users(auth_db(), $filters, $page = $this->pageNumber());
        return $this->adminPage('admin.users', 'Utilisateurs', 'users', 'Les clients, les professionnels et les administrateurs.', compact('filters', 'total', 'rows', 'page'));
    }

    public function orders()
    {
        $db = auth_db();
        $services = admin_service_names($db);
        $filters = $this->filters(['service' => $services, 'etat' => ADMIN_ORDER_STATES]);
        [$total, $rows] = admin_orders($db, $filters, $page = $this->pageNumber());
        return $this->adminPage('admin.orders', 'Commandes et réservations', 'cart', 'Toutes les commandes des clients, de la plus récente à la plus ancienne.', compact('filters', 'services', 'total', 'rows', 'page'));
    }

    /** Fiche d'une entreprise : informations, documents légaux, chiffres, suspension. */
    public function business(string $publicId)
    {
        return $this->file($publicId, 'admin.business', 'building', 'admin_business_file', 'admin_business_action', ['Entreprises', route('admin.businesses')],
            static fn(array $file): string => (string)$file['business']['display_name']);
    }

    /** Fiche d'une personne : compte, entreprises, permis, commandes, suspension. */
    public function user(string $publicId)
    {
        return $this->file($publicId, 'admin.user', 'user', 'admin_user_file', 'admin_user_action', ['Utilisateurs', route('admin.users')],
            static fn(array $file): string => trim($file['person']['first_name'] . ' ' . $file['person']['last_name']));
    }

    private function file(string $publicId, string $view, string $icon, callable $load, callable $act, array $back, callable $title)
    {
        $db = auth_db();
        admin_ensure_schema($db);
        $errors = [];
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                module_flash('notice', $act($db, (int)auth_user()['id'], $publicId, request()->post()));
                return module_redirect_after_post(route($view, $publicId));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $file = $load($db, $publicId);
        if (!$file) abort(404);
        return $this->adminPage($view, $title($file), $icon, '', $file + compact('errors'), '', $back);
    }

    /** Équipe : qui a accès à l'administration. */
    public function team()
    {
        $db = auth_db();
        $me = (int)auth_user()['id'];
        $errors = [];
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                if (!auth_rate_allowed('admin-team', (string)$me, 20, 60)) throw new ModuleException('Trop d’essais. Réessayez dans une heure.', 429);
                module_flash('notice', admin_team_action($db, $me, request()->post()));
                return module_redirect_after_post(route('admin.team'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => module_input(request()->post(), $key) ?? '';
        return $this->adminPage('admin.team', 'Équipe', 'key', 'Les personnes qui peuvent ouvrir cet espace.', compact('errors', 'me', 'value') + ['team' => admin_team($db)]);
    }

    public function journal()
    {
        [$total, $rows] = admin_journal(auth_db(), $page = $this->pageNumber());
        return $this->adminPage('admin.journal', 'Journal', 'clock', 'Ce que les administrateurs ont fait, du plus récent au plus ancien.', compact('total', 'rows', 'page'));
    }

    /** Réclamations : lire et répondre. */
    public function complaints()
    {
        $db = auth_db();
        admin_ensure_schema($db);
        $errors = [];
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                complaint_answer($db, (int)auth_user()['id'], request()->post());
                module_flash('notice', 'C’est enregistré et la personne est prévenue.');
                return module_redirect_after_post(route('admin.complaints'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $filters = $this->filters(['etat' => COMPLAINT_STATES]);
        [$total, $rows] = admin_complaints($db, $filters, $page = $this->pageNumber());
        return $this->adminPage('admin.complaints', 'Réclamations', 'message', 'Lisez les problèmes signalés et répondez aux personnes.', compact('errors', 'filters', 'total', 'rows', 'page'));
    }

    /** Annonces envoyées aux comptes. */
    public function announcements()
    {
        $db = auth_db();
        $errors = [];
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                module_flash('notice', 'Annonce envoyée à ' . announcement_send($db, (int)auth_user()['id'], request()->post()) . ' personne(s).');
                return module_redirect_after_post(route('admin.announcements'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        $value = static fn(string $key): string => module_input(request()->post(), $key) ?? '';
        $sent = $db->query('SELECT * FROM platform_announcements ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
        return $this->adminPage('admin.announcements', 'Annonces', 'send', 'Un message dans les notifications de tous les comptes.', compact('errors', 'value', 'sent'));
    }

    /** Services proposés aux nouvelles entreprises. */
    public function categories()
    {
        $db = auth_db();
        $errors = [];
        if (request()->isMethod('POST')) {
            try {
                module_require_post_csrf();
                admin_category_save($db, (int)auth_user()['id'], request()->post());
                module_flash('notice', 'Service enregistré.');
                return module_redirect_after_post(route('admin.categories'));
            } catch (ModuleException $e) {
                $errors[] = $e->getMessage();
            }
        }
        return $this->adminPage('admin.categories', 'Services', 'sparkle', 'Le nom, l’ordre et l’ouverture de chaque service.', compact('errors') + ['categories' => admin_categories($db)]);
    }

    public function alerts()
    {
        return $this->adminPage('admin.alerts', 'Alertes', 'alert', 'Des signes à vérifier, pas des preuves. Rien n’est bloqué tout seul.', ['alerts' => admin_alerts(auth_db())]);
    }

    /** Rapport PDF de la période. */
    public function report()
    {
        $db = auth_db();
        admin_samples(request()->query('exemples') === '1');
        $period = analytics_period(module_input(request()->query(), 'period') ?? '30d');
        module_audit($db, (int)auth_user()['id'], null, 'admin.report_exported', 'platform', null, ['period' => $period['key']]);
        return pdf_response(admin_report_pdf($db, $period), 'synkra-rapport-' . gmdate('Y-m-d') . '.pdf');
    }

    /** Statistiques en CSV, pour Excel. */
    public function export()
    {
        $db = auth_db();
        $period = analytics_period(module_input(request()->query(), 'period') ?? '30d');
        $samples = request()->query('exemples') === '1';
        module_audit($db, (int)auth_user()['id'], null, 'admin.analytics_exported', 'platform', null, ['period' => $period['key']]);
        return response()->streamDownload(static function () use ($db, $period, $samples): void {
            admin_samples($samples);
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $cell = static fn($v): string => ($s = (string)$v) !== '' && in_array($s[0], ['=', '+', '-', '@'], true) ? "'" . $s : $s;
            $money = static fn($v): string => number_format((float)$v, 2, ',', '');
            fputcsv($out, ['12 derniers mois'], ';');
            fputcsv($out, ['Mois', 'Commandes confirmées', 'Montant (MAD)', 'Nouveaux utilisateurs', 'Nouvelles entreprises'], ';');
            foreach (admin_monthly($db) as $m) fputcsv($out, [$m['month'], $m['orders'], $money($m['revenue']), $m['users'], $m['businesses']], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Services — ' . $period['label']], ';');
            fputcsv($out, ['Service', 'Entreprises', 'Commandes', 'Confirmées', 'Montant (MAD)'], ';');
            foreach (admin_by_service($db, $period) as $s) fputcsv($out, [$cell($s['name']), $s['businesses'], $s['orders'], $s['done'], $money($s['revenue'])], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Entreprises — ' . $period['label']], ';');
            fputcsv($out, ['Entreprise', 'Service', 'Ville', 'Commandes confirmées', 'Montant (MAD)'], ';');
            foreach (admin_top_businesses($db, $period, 1000) as $b) fputcsv($out, [$cell($b['display_name']), $cell($b['service']), $cell($b['city']), $b['done'], $money($b['revenue'])], ';');
            fclose($out);
        }, 'synkra-statistiques-' . gmdate('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=utf-8', 'Cache-Control' => 'private, no-store']);
    }

    public function index()
    {
        /*
         * SYNKRA Control — examen des demandes de vérification d'entreprise.
         * Réservé au rôle synkra_admin. Pour accorder ce rôle : php artisan synkra:grant-admin email@exemple.com
         */
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        $db = auth_db();
        if (!auth_user_has_role('synkra_admin')) {
            return synkra_render_status_page(403, 'Administrator access required', 'SYNKRA Control is reserved for platform administrators.', [['label' => 'Back to SYNKRA', 'href' => route('platform')]], [], true, 'platform');
        }

        $notice = (string)(session('admin_notice') ?? '');
        session()->forget(['admin_notice']);
        $errors = [];
        if (request()->isMethod('POST')) {
            $publicId = post_text('business_public_id');
            $decision = post_text('decision');
            $notes = post_text('review_notes');
            if (!auth_verify_csrf()) {
                $errors[] = 'La page a expiré. Rechargez-la, puis recommencez.';
            } else {
                try {
                    $result = business_verification_decide($db, (int)$user['id'], $publicId, $decision, $notes);
                    module_audit($db, (int)$user['id'], $result['business_id'], 'admin.business_' . $result['outcome'], 'business', $result['business_id']);
                    try { synkra_email_application_decided($db, $result['business_id'], $result['outcome']); } catch (Throwable $mailError) { error_log('SYNKRA decision email failed.'); }
                    session()->put('admin_notice', $result['outcome'] === 'approved' ? 'L’entreprise est approuvée et son propriétaire est prévenu.' : 'Les corrections sont demandées et le propriétaire est prévenu.');
                    return auth_redirect(route('admin.index'));
                } catch (BusinessVerificationException $e) {
                    $errors[] = $e->getMessage();
                } catch (Throwable $e) {
                    error_log('SYNKRA admin decision failed: ' . $e->getMessage());
                    $errors[] = 'La décision n’a pas été enregistrée. Réessayez.';
                }
            }
        }

        $filter = is_string(request()->query('status')) && in_array(request()->query('status'), ['pending', 'approved', 'rejected'], true) ? request()->query('status') : 'pending';
        $query = $db->prepare("SELECT b.id, b.public_id, b.display_name, b.legal_name, b.legal_structure, b.legal_structure_other, b.registration_number, b.ice_identifier,
                b.city, b.country_code, b.contact_email, b.contact_phone, b.verification_status, b.submitted_at, b.review_notes, bt.name AS category,
                u.first_name, u.last_name, u.email AS owner_email
            FROM businesses b INNER JOIN business_types bt ON bt.id=b.business_type_id INNER JOIN users u ON u.id=b.owner_user_id
            WHERE b.verification_status=? ORDER BY COALESCE(b.submitted_at, b.updated_at) ASC LIMIT 100");
        $query->execute([$filter]);
        $applications = $query->fetchAll(PDO::FETCH_ASSOC);
        $documents = [];
        if ($applications) {
            $ids = array_map(static fn(array $a): int => (int)$a['id'], $applications);
            $marks = implode(',', array_fill(0, count($ids), '?'));
            document_check_ensure_schema($db);
            $docs = $db->prepare("SELECT d.business_id, d.public_id, d.document_type, d.original_filename, d.file_size, d.status, c.keywords, c.notes, (SELECT a.action FROM audit_logs a WHERE a.entity_type='business_document' AND a.entity_id=d.id AND a.action IN ('admin.document_accepted','admin.document_rejected') ORDER BY a.id DESC LIMIT 1) AS decision FROM business_documents d LEFT JOIN business_document_checks c ON c.document_id=d.id WHERE d.business_id IN ($marks) ORDER BY d.uploaded_at");
            $docs->execute($ids);
            foreach ($docs->fetchAll(PDO::FETCH_ASSOC) as $doc) $documents[(int)$doc['business_id']][] = $doc;
        }
        $counts = $db->query("SELECT verification_status, COUNT(*) FROM businesses WHERE verification_status IN ('pending','approved','rejected') GROUP BY verification_status")->fetchAll(PDO::FETCH_KEY_PAIR);
        return $this->adminPage('admin.index', 'Demandes des entreprises', 'inbox', 'Vérifiez les informations et les documents. Après votre accord, le propriétaire publie lui-même son site.',
            compact('applications', 'counts', 'documents', 'errors', 'filter', 'notice'));
    }

    public function document()
    {
        /* SYNKRA Control — téléchargement d'une pièce justificative par un administrateur. */
        $user = auth_user();
        if (!$user) return auth_redirect(route('login') . '?theme=platform&next=platform');
        if (!auth_user_has_role('synkra_admin')) return synkra_render_status_page(403, 'Administrator access required', 'This document is reserved for platform administrators.', [['label' => 'Back to SYNKRA', 'href' => route('platform')]]);
        $publicId = request()->query('document') ?? '';
        if (!is_string($publicId) || !synkra_is_uuid(strtolower($publicId))) return synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label' => 'Back to applications', 'href' => route('admin.index')]]);
        response_header('Cache-Control: private, no-store, max-age=0');
        response_header('X-Content-Type-Options: nosniff');
        response_header('Referrer-Policy: no-referrer');
        try {
            $query = auth_db()->prepare('SELECT storage_filename, original_filename, mime_type, file_size FROM business_documents WHERE public_id=? LIMIT 1');
            $query->execute([strtolower($publicId)]);
            $document = $query->fetch(PDO::FETCH_ASSOC);
            if (!$document || !in_array($document['mime_type'], ['application/pdf', 'image/jpeg', 'image/png'], true)) throw new BusinessVerificationException('Document unavailable.', 404);
            $path = business_verification_document_path((string)$document['storage_filename']);
            $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$document['original_filename']) ?: 'business-document';
            return response()->download($path, str_replace(['/', '\\'], '_', (string)$document['original_filename']), ['Content-Type' => $document['mime_type']],
                request()->query('voir') === '1' ? 'inline' : 'attachment');
        } catch (Throwable $e) {
            return synkra_render_status_page(404, 'Document unavailable', 'This document is not available.', [['label' => 'Back to applications', 'href' => route('admin.index')]]);
        }
    }
}
