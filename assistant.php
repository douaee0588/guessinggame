<?php
declare(strict_types=1);
/*
 * SYNKRA — Point d'accès de l'assistant intégré.
 * POST JSON { "intent": "summary", "business_public_id": "…" } avec l'en-tête X-CSRF-Token.
 * Réservé au propriétaire de l'entreprise : renvoie un résumé chiffré et la liste des étapes restantes.
 *
 * POST JSON { "intent": "question", "question": "…", "history": […] } : question libre sur les services du site,
 * ouverte à tous les visiteurs (voir backend/assistant_ai.php).
 */
require_once __DIR__ . '/backend/config/auth.php';
require_once __DIR__ . '/backend/business_publication.php';
require_once __DIR__ . '/backend/assistant_ai.php';
require_once __DIR__ . '/backend/i18n.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function assistant_reply(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

auth_start_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') assistant_reply(405, ['error' => 'method_not_allowed']);
if (!auth_verify_csrf()) assistant_reply(403, ['error' => 'csrf', 'message' => 'Your session expired. Reload the page.']);
$user = auth_user();

$raw = file_get_contents('php://input', false, null, 0, 20000);
$input = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($input)) assistant_reply(400, ['error' => 'invalid_request']);
$intent = is_string($input['intent'] ?? null) ? $input['intent'] : '';

if ($intent === 'question') {
    $question = trim(is_string($input['question'] ?? null) ? $input['question'] : '');
    if ($question === '' || mb_strlen($question) > 500) assistant_reply(422, ['error' => 'invalid_request']);
    $who = $user ? 'u' . $user['id'] : 'ip' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (!auth_rate_allowed('assistant_question', $who, 20, 10)) assistant_reply(429, ['error' => 'rate_limited', 'message' => t('Vous avez posé beaucoup de questions. Attendez quelques minutes.')]);
    $history = [];
    foreach (array_slice(is_array($input['history'] ?? null) ? $input['history'] : [], -6) as $turn) {
        if (!is_array($turn) || !in_array($turn['role'] ?? '', ['user', 'assistant'], true) || !is_string($turn['content'] ?? null) || trim($turn['content']) === '') continue;
        if ($turn['role'] === ($history === [] ? 'assistant' : end($history)['role'])) continue; // toujours question puis réponse
        $history[] = ['role' => $turn['role'], 'content' => mb_substr($turn['content'], 0, 1500)];
    }
    if ($history !== [] && end($history)['role'] === 'user') array_pop($history);
    try {
        $catalog = assistant_catalog(auth_db());
        $answer = null;
        // Limite par jour pour tout le site : elle protège votre facture.
        $dailyLimit = max(0, (int)synkra_env('ASSISTANT_DAILY_LIMIT', '300'));
        if (assistant_ai_ready() && $dailyLimit > 0 && auth_rate_allowed('assistant_day', 'site', $dailyLimit, 1440)) {
            session_write_close(); // le visiteur peut changer de page pendant la réponse
            $answer = assistant_ai_answer($catalog, $question, $history, synkra_lang());
        }
        $source = $answer !== null ? 'ai' : 'search';
        $answer ??= assistant_free_answer(auth_db(), $catalog, $question, $history);
        assistant_reply(200, ['source' => $answer === null ? 'none' : $source] + ($answer ?? []));
    } catch (Throwable $e) {
        error_log('SYNKRA assistant question failed: ' . $e->getMessage());
        assistant_reply(503, ['error' => 'unavailable', 'message' => t('Je n’arrive pas à répondre pour le moment. Réessayez.')]);
    }
}
if (!$user) assistant_reply(401, ['error' => 'signin_required', 'message' => 'Sign in to see your business summary.']);

$publicId = is_string($input['business_public_id'] ?? null) ? strtolower($input['business_public_id']) : '';
if ($intent !== 'summary' || !synkra_is_uuid($publicId)) assistant_reply(422, ['error' => 'invalid_request']);
if (!auth_rate_allowed('assistant', (string)$user['id'], 60, 10)) assistant_reply(429, ['error' => 'rate_limited', 'message' => 'Please wait a moment before asking again.']);

try {
    $db = auth_db();
    if (!auth_user_has_role('business_owner')) assistant_reply(403, ['error' => 'forbidden']);
    $query = $db->prepare("SELECT b.*, ps.published_at FROM businesses b
        LEFT JOIN business_published_sites ps ON ps.business_id=b.id
        WHERE b.public_id=? AND b.owner_user_id=? LIMIT 1");
    $query->execute([$publicId, (int)$user['id']]);
    $business = $query->fetch(PDO::FETCH_ASSOC);
    if (!$business) assistant_reply(404, ['error' => 'not_found']);

    $counts = $db->prepare("SELECT
            SUM(status='pending' AND hold_expires_at>UTC_TIMESTAMP() AND starts_at>UTC_TIMESTAMP()) AS pending,
            SUM(status='confirmed' AND starts_at>UTC_TIMESTAMP()) AS upcoming,
            SUM(status='confirmed' AND starts_at>=UTC_TIMESTAMP() AND starts_at<UTC_TIMESTAMP()+INTERVAL 7 DAY) AS next_week,
            MIN(CASE WHEN status='pending' AND hold_expires_at>UTC_TIMESTAMP() AND starts_at>UTC_TIMESTAMP() THEN hold_expires_at END) AS next_hold
        FROM reservations WHERE business_id=?");
    $counts->execute([(int)$business['id']]);
    $c = $counts->fetch(PDO::FETCH_ASSOC) ?: [];
    $resources = $db->prepare("SELECT SUM(status='active') AS active, COUNT(*) AS total FROM resources WHERE business_id=? AND status<>'archived'");
    $resources->execute([(int)$business['id']]);
    $r = $resources->fetch(PDO::FETCH_ASSOC) ?: [];
    $readiness = business_operational_readiness($db, $business, empty($business['published_at']) ? 'saved' : 'published');

    $todo = [];
    foreach ($readiness['items'] as $key => $item) {
        if (!$item['complete']) $todo[] = ['key' => $key, 'label' => (string)$item['label'], 'detail' => (string)$item['detail'], 'required' => (bool)$item['required']];
    }
    assistant_reply(200, [
        'business' => (string)$business['display_name'],
        'verification' => (string)$business['verification_status'],
        'operational' => (string)$business['operational_status'],
        'published' => !empty($business['published_at']),
        'pending' => (int)($c['pending'] ?? 0),
        'upcoming' => (int)($c['upcoming'] ?? 0),
        'next_week' => (int)($c['next_week'] ?? 0),
        'next_hold_expires_at' => $c['next_hold'] ? gmdate('c', strtotime((string)$c['next_hold'] . ' UTC')) : null,
        'resources_active' => (int)($r['active'] ?? 0),
        'resources_total' => (int)($r['total'] ?? 0),
        'can_publish' => (bool)$readiness['can_publish'],
        'todo' => $todo,
    ]);
} catch (Throwable $e) {
    error_log('SYNKRA assistant summary failed: ' . $e->getMessage());
    assistant_reply(503, ['error' => 'unavailable', 'message' => 'The summary is temporarily unavailable.']);
}
