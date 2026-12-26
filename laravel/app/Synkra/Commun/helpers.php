<?php
declare(strict_types=1);

/**
 * Fonctions partagées par tous les modules SYNKRA.
 *
 * Ce fichier ne fait que s'appuyer sur le backend existant :
 *   auth_db(), auth_user(), auth_user_has_role(), auth_csrf_token(),
 *   auth_verify_csrf(), auth_h(), auth_redirect(), auth_rate_allowed(),
 *   auth_client_ip() — définis dans app/Synkra/Compte/auth.php
 *   synkra_render_status_page() — défini dans app/Synkra/Commun/status_page.php
 */

/** Erreur « métier » affichable à l'utilisateur (message sûr, sans détail technique). */
class ModuleException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 422)
    {
        parent::__construct($message);
    }
}

/* ---------------------------------------------------------------------
 * Accès et autorisations
 * ------------------------------------------------------------------- */

/** Démarre la session et renvoie l'utilisateur connecté, sinon redirige vers la connexion. */
function module_require_user(string $next = 'platform'): array
{
        $user = auth_user();
    if (!$user) throw new \Illuminate\Http\Exceptions\HttpResponseException(auth_redirect(route('login', ['theme' => 'platform', 'next' => $next])));
    return $user;
}

/**
 * Entreprises que l'utilisateur peut gérer : celles dont il est propriétaire,
 * plus celles où il est membre actif de l'équipe (module 02) avec un rôle autorisé.
 *
 * @param list<string> $memberRoles rôles d'équipe acceptés en plus du propriétaire
 * @return list<array{id:int,public_id:string,display_name:string,access_role:string}>
 */
function module_manageable_businesses(PDO $db, int $userId, array $memberRoles = ['manager']): array
{
    $rows = [];
    $owned = $db->prepare("SELECT id, public_id, display_name FROM businesses
        WHERE owner_user_id = ? ORDER BY display_name, id");
    $owned->execute([$userId]);
    foreach ($owned->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $rows[(int)$row['id']] = ['id' => (int)$row['id'], 'public_id' => (string)$row['public_id'],
            'display_name' => (string)$row['display_name'], 'access_role' => 'owner'];
    }
    if ($memberRoles !== [] && module_table_exists($db, 'business_members')) {
        $placeholders = implode(',', array_fill(0, count($memberRoles), '?'));
        $members = $db->prepare("SELECT b.id, b.public_id, b.display_name, m.member_role
            FROM business_members m INNER JOIN businesses b ON b.id = m.business_id
            WHERE m.user_id = ? AND m.status = 'active' AND m.member_role IN ({$placeholders})
            ORDER BY b.display_name, b.id");
        $members->execute(array_merge([$userId], $memberRoles));
        foreach ($members->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[(int)$row['id']] ??= ['id' => (int)$row['id'], 'public_id' => (string)$row['public_id'],
                'display_name' => (string)$row['display_name'], 'access_role' => (string)$row['member_role']];
        }
    }
    return array_values($rows);
}

/**
 * Choisit l'entreprise à gérer à partir de ?business=<uuid> (ou de la seule
 * entreprise de l'utilisateur). Affiche une page 403/404 si l'accès est refusé.
 *
 * @return array{0: list<array>, 1: ?array} [toutes les entreprises gérables, entreprise choisie]
 */
function module_select_business(PDO $db, int $userId, array $memberRoles = ['manager']): array
{
    $businesses = module_manageable_businesses($db, $userId, $memberRoles);
    if ($businesses === []) {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(synkra_render_status_page(403, 'Accès réservé aux professionnels',
            'Ce compte ne gère aucune entreprise.', [['label' => 'Espace professionnel', 'href' => route('professional-workspace')]]));
    }
    $requested = module_input(request()->query(), 'business') ?? module_input(request()->post(), 'business_public_id') ?? '';
    foreach ($businesses as $business) {
        if (strcasecmp($business['public_id'], $requested) === 0) return [$businesses, $business];
    }
    if ($requested !== '') {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(synkra_render_status_page(404, 'Entreprise introuvable',
            'Cette entreprise n’existe pas ou ne fait pas partie de vos entreprises.', [['label' => 'Espace professionnel', 'href' => route('professional-workspace')]]));
    }
    return [$businesses, count($businesses) === 1 ? $businesses[0] : null];
}

/** Vérifie la méthode POST et le jeton CSRF ; lance une ModuleException sinon. */
function module_require_post_csrf(): void
{
    if (!request()->isMethod('POST')) throw new ModuleException('Méthode non autorisée.', 405);
    if (!auth_verify_csrf()) throw new ModuleException('Votre jeton de sécurité a expiré. Rechargez la page et réessayez.', 403);
}

/* ---------------------------------------------------------------------
 * Base de données
 * ------------------------------------------------------------------- */

function module_table_exists(PDO $db, string $table): bool
{
    static $cache = [];
    if (!array_key_exists($table, $cache)) {
        $query = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1');
        $query->execute([$table]);
        $cache[$table] = (bool)$query->fetchColumn();
    }
    return $cache[$table];
}

/**
 * Exécute $work dans une transaction et annule tout en cas d'erreur.
 * @template T
 * @param callable(PDO):T $work
 * @return T
 */
function module_transaction(PDO $db, callable $work): mixed
{
    // Après l'attente d'une fiche verrouillée, relire ce que l'autre client vient d'enregistrer, et non une copie d'avant ;
    // si deux demandes se bloquent l'une l'autre, la base en annule une : elle est alors reprise.
    if (!$db->inTransaction()) $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    return Illuminate\Support\Facades\DB::transaction(static fn() => $work($db), 3);
}

/** Écrit dans le journal d'audit (module 35) s'il est installé ; n'interrompt jamais l'action. */
function module_audit(PDO $db, ?int $actorUserId, ?int $businessId, string $action, string $entityType, ?int $entityId, array $changes = []): void
{
    if (!module_table_exists($db, 'audit_logs')) return;
    try {
        $ip = @inet_pton(auth_client_ip());
        $db->prepare('INSERT INTO audit_logs (actor_user_id, business_id, action, entity_type, entity_id, changes_json, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$actorUserId, $businessId, $action, $entityType, $entityId,
                $changes === [] ? null : json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $ip === false ? null : $ip]);
    } catch (Throwable $e) {
        error_log('SYNKRA audit log write failed.');
    }
}

/* ---------------------------------------------------------------------
 * Réponses, URL et messages flash
 * ------------------------------------------------------------------- */

/** Adresse d'une page ou d'une image à partir de son ancien chemin (voir config/legacy.php). */
function module_url(string $rootRelativePath): string
{
    return legacy_url($rootRelativePath);
}

/** URL vers une page d'un autre module (ex. module_link('14-reviews', 'manage.php', ['business' => $id])). */
function module_link(string $module, string $page, array $query = []): string
{
    return module_url('modules/' . $module . '/' . $page) . ($query === [] ? '' : '?' . http_build_query($query));
}

function module_flash(string $type, string $message): void
{
    session()->push('module_flash', ['type' => $type === 'error' ? 'error' : 'notice', 'message' => $message]);
}

/** @return list<array{type:string,message:string}> */
function module_take_flashes(): array
{
    $flashes = session()->pull('module_flash', []);
    return is_array($flashes) ? $flashes : [];
}

/** Redirection 303 après un POST (évite le double envoi en rechargeant la page). */
function module_redirect_after_post(string $url): Illuminate\Http\RedirectResponse
{
    // Une annulation a pu libérer une date : la liste d'attente est prévenue une fois la page envoyée.
    app()->terminating(static fn() => waiting_run(auth_db()));
    return redirect()->to($url, 303);
}

function module_json(int $status, array $payload, string $cacheControl = 'no-store'): Illuminate\Http\JsonResponse
{
    return synkra_json($status, $payload)->header('Cache-Control', $cacheControl);
}

/** Clé du type de l'entreprise (« coworking », « car_rental »…), mise en cache pour la requête. */
function module_business_type_key(PDO $db, int $businessId): string
{
    static $cache = [];
    if (!isset($cache[$businessId])) {
        $query = $db->prepare('SELECT t.type_key FROM businesses b INNER JOIN business_types t ON t.id = b.business_type_id WHERE b.id = ?');
        $query->execute([$businessId]);
        $cache[$businessId] = (string)$query->fetchColumn();
    }
    return $cache[$businessId];
}

/**
 * Entreprise visible par le public (approuvée et active), trouvée par son public_id.
 * @return array{id:int,public_id:string,display_name:string,city:?string,time_zone:string,owner_user_id:int}|null
 */
function module_public_business(PDO $db, string $publicId): ?array
{
    if (!module_is_uuid($publicId)) return null;
    $query = $db->prepare("SELECT id, public_id, display_name, city, time_zone, owner_user_id FROM businesses
        WHERE public_id = ? AND verification_status = 'approved' AND operational_status = 'active'");
    $query->execute([strtolower($publicId)]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    $row['id'] = (int)$row['id'];
    $row['owner_user_id'] = (int)$row['owner_user_id'];
    return $row;
}

/**
 * Envoie une notification si le module 20 est installé. Ne fait jamais échouer
 * l'action principale : une notification perdue vaut mieux qu'une commande perdue.
 */
function module_notify(PDO $db, int $userId, ?int $businessId, string $event, string $title, string $body, ?string $link = null): void
{
    if (!function_exists('notifications_notify') || !module_table_exists($db, 'in_app_notifications')) return;
    try {
        module_send_after_response($db);
        notifications_notify($db, $userId, $businessId, $event, $title, $body, $link);
    } catch (Throwable) {
        error_log('SYNKRA notification failed: ' . $event);
    }
}

/**
 * Envoie les e-mails de cette action dès que la page est terminée : sans cela, ils attendent worker.php,
 * que XAMPP ne lance pas tout seul. Un échec reste dans la file ; les anciens messages ne sont pas touchés.
 */
function module_send_after_response(PDO $db): void
{
    static $planned = false;
    if ($planned || PHP_SAPI === 'cli') return;
    $planned = true;
    $lastId = (int)$db->query('SELECT COALESCE(MAX(id), 0) FROM notification_queue')->fetchColumn();
    register_shutdown_function(static function () use ($db, $lastId): void {
        try {
            if ($db->inTransaction()) return;
            if (mailer_missing_configuration()) return; // e-mail pas encore configuré : les messages restent en file
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            ignore_user_abort(true);
            $senders = notifications_default_senders();
            notifications_process_queue($db, $senders, 5, $lastId);
        } catch (Throwable $e) {
            error_log('SYNKRA notification e-mail failed: ' . get_class($e));
        }
    });
}

/** Fuseau horaire de l'entreprise (pour afficher les heures locales). */
function module_business_time_zone(PDO $db, int $businessId): string
{
    static $cache = [];
    if (!isset($cache[$businessId])) {
        $query = $db->prepare('SELECT time_zone FROM businesses WHERE id = ?');
        $query->execute([$businessId]);
        $cache[$businessId] = (string)($query->fetchColumn() ?: 'UTC');
    }
    return $cache[$businessId];
}

/** Nom lisible du type de l'entreprise (« Traiteur de fêtes et mariages »…). */
function module_business_type_name(PDO $db, int $businessId): string
{
    $query = $db->prepare('SELECT t.name FROM businesses b INNER JOIN business_types t ON t.id = b.business_type_id WHERE b.id = ?');
    $query->execute([$businessId]);
    return (string)$query->fetchColumn();
}
