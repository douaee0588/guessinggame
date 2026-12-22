<?php
declare(strict_types=1);

/**
 * Fonctions partagées par tous les modules SYNKRA.
 *
 * Ce fichier ne fait que s'appuyer sur le backend existant :
 *   auth_db(), auth_user(), auth_user_has_role(), auth_csrf_token(),
 *   auth_verify_csrf(), auth_h(), auth_redirect(), auth_rate_allowed(),
 *   auth_client_ip() — définis dans backend/config/auth.php
 *   synkra_render_status_page() — défini dans backend/status_page.php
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
 * Identifiants
 * ------------------------------------------------------------------- */

/** UUID v4 aléatoire, utilisé comme public_id. */
function module_uuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function module_is_uuid(mixed $value): bool
{
    return is_string($value)
        && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/iD', $value) === 1;
}

/* ---------------------------------------------------------------------
 * Lecture et validation des entrées
 * Toutes ces fonctions refusent les tableaux (?x[]=1) et ajoutent un
 * message dans $errors au lieu de lancer une exception, pour afficher
 * toutes les erreurs d'un formulaire en une fois.
 * ------------------------------------------------------------------- */

function module_input(array $source, string $key): ?string
{
    $value = $source[$key] ?? null;
    return is_string($value) ? $value : null;
}

function module_text(array $source, string $key, string $label, int $maxLength, bool $required, array &$errors): string
{
    $raw = $source[$key] ?? '';
    if (!is_string($raw)) { $errors[] = "Le champ « {$label} » est invalide."; return ''; }
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $raw) ?? '');
    if ($required && $value === '') $errors[] = "Le champ « {$label} » est obligatoire.";
    if (mb_strlen($value) > $maxLength) $errors[] = "Le champ « {$label} » ne doit pas dépasser {$maxLength} caractères.";
    return $value;
}

function module_int(array $source, string $key, string $label, int $min, int $max, bool $required, array &$errors): ?int
{
    $raw = $source[$key] ?? '';
    if (!is_string($raw) && !is_int($raw)) { $errors[] = "Le champ « {$label} » est invalide."; return null; }
    if ((string)$raw === '') {
        if ($required) $errors[] = "Le champ « {$label} » est obligatoire.";
        return null;
    }
    $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($value === false) { $errors[] = "Le champ « {$label} » doit être un nombre entre {$min} et {$max}."; return null; }
    return $value;
}

/** Montant décimal positif renvoyé sous forme de chaîne « 123.45 » (jamais de float pour l'argent). */
function module_money(array $source, string $key, string $label, bool $required, array &$errors, string $max = '99999999.99'): ?string
{
    $raw = $source[$key] ?? '';
    if (!is_string($raw)) { $errors[] = "Le champ « {$label} » est invalide."; return null; }
    $raw = str_replace([' ', ','], ['', '.'], trim($raw));
    if ($raw === '') {
        if ($required) $errors[] = "Le champ « {$label} » est obligatoire.";
        return null;
    }
    if (preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/D', $raw) !== 1 || bccomp_safe($raw, $max) > 0) {
        $errors[] = "Le champ « {$label} » doit être un montant valide (ex. 150 ou 150.50).";
        return null;
    }
    return number_format((float)$raw, 2, '.', '');
}

/** Comparaison de deux montants « 12.34 » sans dépendre de l'extension bcmath. */
function bccomp_safe(string $a, string $b): int
{
    return (int)round((float)$a * 100) <=> (int)round((float)$b * 100);
}

/** Date « AAAA-MM-JJ » ou « AAAA-MM-JJTHH:MM » (champ datetime-local) → « AAAA-MM-JJ HH:MM:SS ». */
function module_datetime(array $source, string $key, string $label, bool $required, array &$errors): ?string
{
    $raw = $source[$key] ?? '';
    if (!is_string($raw)) { $errors[] = "Le champ « {$label} » est invalide."; return null; }
    $raw = trim($raw);
    if ($raw === '') {
        if ($required) $errors[] = "Le champ « {$label} » est obligatoire.";
        return null;
    }
    foreach (['Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
        $date = DateTimeImmutable::createFromFormat('!' . $format, $raw, new DateTimeZone('UTC'));
        if ($date !== false && $date->format($format) === $raw) return $date->format('Y-m-d H:i:s');
    }
    $errors[] = "Le champ « {$label} » doit être une date valide.";
    return null;
}

function module_choice(array $source, string $key, array $allowed, string $default): string
{
    $value = $source[$key] ?? null;
    return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
}

function module_page_number(array $source): int
{
    $page = filter_var($source['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
    return $page === false ? 1 : $page;
}

/* ---------------------------------------------------------------------
 * Accès et autorisations
 * ------------------------------------------------------------------- */

/** Démarre la session et renvoie l'utilisateur connecté, sinon redirige vers la connexion. */
function module_require_user(string $next = 'platform'): array
{
    auth_start_session();
    $user = auth_user();
    if (!$user) auth_redirect(module_url('login.php?theme=platform&next=' . rawurlencode($next)));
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
        synkra_render_status_page(403, 'Accès réservé aux professionnels',
            'Ce compte ne gère aucune entreprise.', [['label' => 'Espace professionnel', 'href' => module_url('professional-workspace.php')]]);
    }
    $requested = module_input($_GET, 'business') ?? module_input($_POST, 'business_public_id') ?? '';
    foreach ($businesses as $business) {
        if (strcasecmp($business['public_id'], $requested) === 0) return [$businesses, $business];
    }
    if ($requested !== '') {
        synkra_render_status_page(404, 'Entreprise introuvable',
            'Cette entreprise n’existe pas ou ne fait pas partie de vos entreprises.', [['label' => 'Espace professionnel', 'href' => module_url('professional-workspace.php')]]);
    }
    return [$businesses, count($businesses) === 1 ? $businesses[0] : null];
}

/** Vérifie la méthode POST et le jeton CSRF ; lance une ModuleException sinon. */
function module_require_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') throw new ModuleException('Méthode non autorisée.', 405);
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
    $db->beginTransaction();
    try {
        $result = $work($db);
        $db->commit();
        return $result;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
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

/**
 * URL vers un fichier de la racine du site depuis une page de module.
 * Les pages des modules sont toujours dans modules/NN-nom/, donc deux niveaux plus bas.
 */
function module_url(string $rootRelativePath): string
{
    return '../../' . ltrim($rootRelativePath, '/');
}

/** URL vers une page d'un autre module (ex. module_link('14-reviews', 'manage.php', ['business' => $id])). */
function module_link(string $module, string $page, array $query = []): string
{
    return module_url('modules/' . $module . '/' . $page) . ($query === [] ? '' : '?' . http_build_query($query));
}

function module_flash(string $type, string $message): void
{
    auth_start_session();
    $_SESSION['module_flash'][] = ['type' => $type === 'error' ? 'error' : 'notice', 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function module_take_flashes(): array
{
    auth_start_session();
    $flashes = $_SESSION['module_flash'] ?? [];
    unset($_SESSION['module_flash']);
    return is_array($flashes) ? $flashes : [];
}

/** Redirection 303 après un POST (évite le double envoi en rechargeant la page). */
function module_redirect_after_post(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function module_json(int $status, array $payload, string $cacheControl = 'no-store'): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: ' . $cacheControl);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Lit un corps JSON (max 8 Ko) pour les petites API des modules. */
function module_read_json_body(int $maxBytes = 8192): array
{
    $contentType = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
    if ($contentType !== 'application/json') throw new ModuleException('Envoyez la requête au format JSON.', 415);
    $body = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if (!is_string($body) || strlen($body) > $maxBytes) throw new ModuleException('Requête trop volumineuse.', 413);
    try {
        $data = json_decode($body, true, 8, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new ModuleException('JSON invalide.', 400);
    }
    if (!is_array($data)) throw new ModuleException('JSON invalide.', 400);
    return $data;
}

/* ---------------------------------------------------------------------
 * Affichage
 * ------------------------------------------------------------------- */

function module_h(string|int|float|null $value): string
{
    return auth_h((string)$value);
}

function module_format_money(string|float $amount, string $currency): string
{
    return number_format((float)$amount, 2, ',', "\u{00A0}") . "\u{00A0}" . $currency; // espaces insécables : le montant ne se coupe pas
}

/** Date UTC de la base → texte lisible dans le fuseau donné. */
function module_format_datetime(?string $utc, string $timeZone = 'Africa/Casablanca', bool $withTime = true): string
{
    if ($utc === null || $utc === '') return '—';
    try {
        $tz = new DateTimeZone($timeZone);
    } catch (Throwable) {
        $tz = new DateTimeZone('UTC');
    }
    $date = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($tz);
    return $date->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
}

/** Nom affiché d'un client sans exposer son nom complet (« Sara B. »). */
function module_short_name(string $firstName, string $lastName): string
{
    $initial = mb_substr(trim($lastName), 0, 1);
    return trim($firstName) . ($initial !== '' ? ' ' . mb_strtoupper($initial) . '.' : '');
}

/* ---------------------------------------------------------------------
 * Dates locales, entreprises publiques et notifications
 * (utilisés par les services 37 à 39 : voitures, cuisine, chef)
 * ------------------------------------------------------------------- */

/** « AAAA-MM-JJ HH:MM:SS » saisi dans le fuseau de l'entreprise → même format en UTC (stockage). */
function module_local_to_utc(string $local, string $timeZone): string
{
    try { $tz = new DateTimeZone($timeZone); } catch (Throwable) { $tz = new DateTimeZone('UTC'); }
    return (new DateTimeImmutable($local, $tz))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

/** Date UTC de la base → valeur d'un champ datetime-local dans le fuseau donné. */
function module_utc_to_local_input(?string $utc, string $timeZone): string
{
    if ($utc === null || $utc === '') return '';
    try { $tz = new DateTimeZone($timeZone); } catch (Throwable) { $tz = new DateTimeZone('UTC'); }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d\TH:i');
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
            require_once SYNKRA_ROOT . '/backend/config/mailer.php';
            if (mailer_missing_configuration()) return; // e-mail pas encore configuré : les messages restent en file
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            ignore_user_abort(true);
            $senders = notifications_default_senders();
            notifications_process_queue($db, $senders, 5, $lastId);
        } catch (Throwable $e) {
            error_log('SYNKRA notification e-mail failed: ' . get_class($e));
        }
    });
}

/** Valeur entière positive d'un identifiant envoyé en POST (sinon null). */
function module_post_id(string $key): ?int
{
    $id = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

/** Centimes (entiers) ↔ montant « 123.45 » : tous les calculs d'argent passent par là. */
function module_cents(string|float|int|null $amount): int
{
    return (int)round((float)$amount * 100);
}

function module_from_cents(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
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

/**
 * Les plus demandés d'une entreprise : environ 5 % de son catalogue (au moins 1),
 * et chacun au moins 2 fois. $countedSql renvoie l'id de l'article, filtré par
 * « business_id = ? » et groupé par article. Renvoie [id => true].
 */
function module_popular_ids(PDO $db, string $countedSql, int $businessId, int $itemCount): array
{
    if ($itemCount < 1) return [];
    $limit = max(1, (int)round($itemCount * 0.05));
    try {
        $query = $db->prepare($countedSql . ' HAVING COUNT(*) >= 2 ORDER BY COUNT(*) DESC, 1 LIMIT ' . $limit);
        $query->execute([$businessId]);
    } catch (PDOException) {
        return [];
    }
    return array_fill_keys(array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN)), true);
}

/** Marque « popular » les lignes les plus demandées. */
function module_popular_mark(PDO $db, array $rows, string $countedSql, int $businessId, string $idKey = 'id'): array
{
    $popular = module_popular_ids($db, $countedSql, $businessId, count($rows));
    foreach ($rows as &$row) $row['popular'] = isset($popular[(int)$row[$idKey]]);
    return $rows;
}

/** Petite étiquette dorée « Le plus réservé », ou rien. */
function module_popular_badge(array $row, string $label = 'Le plus réservé'): string
{
    return empty($row['popular']) ? '' : '<span class="module-popular-badge">' . module_icon('star') . module_h($label) . '</span>';
}

/* ---------------------------------------------------------------------
 * Fiches des prestations : modifier et ajouter une photo
 * ------------------------------------------------------------------- */

/** La fiche à modifier (?edit=…), si elle appartient à l'entreprise. $table est une constante du code. */
function module_edit_row(PDO $db, string $table, int $businessId, ?string $id): ?array
{
    if ($id === null || !ctype_digit($id)) return null;
    $query = $db->prepare("SELECT * FROM {$table} WHERE id = ? AND business_id = ?");
    $query->execute([(int)$id, $businessId]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Enregistre une fiche modifiée. $values : colonne => valeur ; les noms viennent du code, jamais du formulaire. */
function module_update_row(PDO $db, string $table, int $businessId, int $id, array $values): int
{
    if (module_edit_row($db, $table, $businessId, (string)$id) === null) throw new ModuleException('Cette fiche est introuvable.', 404);
    $set = implode(', ', array_map(static fn(string $column): string => "{$column} = ?", array_keys($values)));
    $db->prepare("UPDATE {$table} SET {$set} WHERE id = ? AND business_id = ?")->execute([...array_values($values), $id, $businessId]);
    return $id;
}

/** Champ « photo » d'une fiche, avec la photo actuelle. */
function module_photo_field(?string $current = null, string $id = 'photo'): string
{
    return '<div class="module-photo-field">' . ($current ? '<img src="' . module_h(module_url($current)) . '" alt="Photo actuelle">' : '')
        . '<div><label for="' . module_h($id) . '">' . ($current ? 'Changer la photo' : 'Votre photo') . ' <span class="module-optional">(JPG, PNG ou WebP)</span></label>'
        . '<input id="' . module_h($id) . '" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-photo-input></div></div>';
}

/** Enregistre la photo jointe à une fiche. La fiche reste enregistrée si la photo est refusée. */
function module_save_photo(PDO $db, array $business, string $kind, int $offerId): void
{
    if (!business_media_has_upload($_FILES['photo'] ?? null)) return;
    try {
        business_media_save($db, (int)$business['id'], (string)$business['public_id'], $kind, $offerId, $_FILES['photo']);
    } catch (BusinessMediaException $e) {
        module_flash('error', 'Fiche enregistrée, mais pas la photo. ' . $e->getMessage());
    }
}

/** Image d'une carte dans l'espace pro, ou l'icône du métier. */
function module_offer_art(?string $photo, string $icon, string $label): string
{
    return '<div class="module-favorite-art' . ($photo ? ' has-photo' : '') . '" aria-hidden="true">'
        . ($photo ? '<img src="' . module_h(module_url($photo)) . '" alt="" loading="lazy">' : module_icon($icon))
        . '<span class="module-art-label">' . module_h($label) . '</span></div>';
}

function module_edit_link(array $business, int $id, string $anchor = 'ajouter', string $param = 'edit'): string
{
    return '<a class="module-button module-button-small" href="?' . module_h(http_build_query(['business' => $business['public_id'], $param => $id])) . '#' . module_h($anchor) . '">'
        . module_icon('sliders') . 'Modifier</a>';
}
