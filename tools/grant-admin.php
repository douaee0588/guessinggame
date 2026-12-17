<?php
declare(strict_types=1);
/*
 * SYNKRA — Accorde (ou retire) le rôle administrateur à un compte existant.
 * Ligne de commande uniquement :
 *   php tools/grant-admin.php personne@exemple.com
 *   php tools/grant-admin.php personne@exemple.com --revoke
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../backend/config/auth.php';

$email = strtolower(trim((string)($argv[1] ?? '')));
$revoke = in_array('--revoke', $argv, true);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/grant-admin.php email@example.com [--revoke]\n");
    exit(2);
}
$db = auth_db();
$find = $db->prepare("SELECT id, status, email_verified_at FROM users WHERE email=? AND deleted_at IS NULL LIMIT 1");
$find->execute([$email]);
$account = $find->fetch(PDO::FETCH_ASSOC);
if (!$account) { fwrite(STDERR, "No active account uses this email address.\n"); exit(1); }
if (!$revoke && ($account['status'] !== 'active' || $account['email_verified_at'] === null)) {
    fwrite(STDERR, "The account must be active with a verified email before it can become an administrator.\n");
    exit(1);
}
if ($revoke) {
    $db->prepare("UPDATE user_roles SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND role_code='synkra_admin' AND revoked_at IS NULL")->execute([(int)$account['id']]);
    echo "Administrator role revoked.\n";
} else {
    $db->prepare("INSERT INTO user_roles (user_id, role_code) VALUES (?, 'synkra_admin') ON DUPLICATE KEY UPDATE revoked_at=NULL, granted_at=UTC_TIMESTAMP()")->execute([(int)$account['id']]);
    echo "Administrator role granted. Open admin/index.php after signing in.\n";
}
