<?php
declare(strict_types=1);

/** Équipe : les personnes qui ont accès à l'administration. */

/** @return list<array> administrateurs actuels, du plus ancien au plus récent */
function admin_team(PDO $db): array
{
    return admin_rows($db, "SELECT u.public_id, u.id, u.first_name, u.last_name, u.email, u.status, u.last_login_at, r.granted_at FROM user_roles r INNER JOIN users u ON u.id=r.user_id
        WHERE r.role_code='synkra_admin' AND r.revoked_at IS NULL AND u.deleted_at IS NULL ORDER BY r.granted_at, u.id", []);
}

/** Donner ou retirer cet accès demande le mot de passe de l'administrateur connecté. */
function admin_team_action(PDO $db, int $adminId, array $input): string
{
    $hash = (string)(admin_rows($db, 'SELECT password_hash FROM users WHERE id=?', [$adminId])[0]['password_hash'] ?? '');
    if (!password_verify(module_input($input, 'my_password') ?? '', $hash)) throw new ModuleException('Votre mot de passe n’est pas le bon.', 403);
    return match (module_input($input, 'action')) {
        'add' => admin_team_add($db, $adminId, $input),
        'remove' => admin_team_remove($db, $adminId, module_input($input, 'member') ?? ''),
        default => throw new ModuleException('Action inconnue.'),
    };
}

/** Un compte existant reçoit l'accès et garde son mot de passe ; sinon le compte est créé. */
function admin_team_add(PDO $db, int $adminId, array $input): string
{
    $errors = [];
    $first = module_text($input, 'first_name', 'Prénom', 100, true, $errors);
    $last = module_text($input, 'last_name', 'Nom', 100, true, $errors);
    $email = strtolower(module_text($input, 'email', 'E-mail', 190, true, $errors));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Écrivez une adresse e-mail correcte.';
    if ($errors) throw new ModuleException(implode(' ', $errors));
    $password = module_input($input, 'new_password') ?? '';
    return module_transaction($db, static function (PDO $db) use ($adminId, $first, $last, $email, $password): string {
        $user = admin_rows($db, 'SELECT id, status, email_verified_at FROM users WHERE email=? FOR UPDATE', [$email])[0] ?? null;
        if ($user) {
            if ($user['status'] !== 'active' || $user['email_verified_at'] === null) throw new ModuleException('Ce compte existe, mais il n’est pas actif. Il doit d’abord confirmer son e-mail ou être réactivé.', 409);
            $id = (int)$user['id'];
            if (in_array('synkra_admin', auth_active_roles_for_user_id($db, $id), true)) throw new ModuleException('Cette personne est déjà dans l’équipe.', 409);
        } else {
            if (auth_password_error($password) !== null) throw new ModuleException('Choisissez un mot de passe d’au moins 10 caractères, avec des lettres et des chiffres.');
            $db->prepare("INSERT INTO users (public_id, first_name, last_name, email, password_hash, status, email_verified_at, password_changed_at) VALUES (UUID(), ?, ?, ?, ?, 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP())")
                ->execute([$first, $last, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $id = (int)$db->lastInsertId();
            $db->prepare("INSERT INTO user_roles (user_id, role_code) VALUES (?, 'client')")->execute([$id]);
        }
        $db->prepare("INSERT INTO user_roles (user_id, role_code) VALUES (?, 'synkra_admin') ON DUPLICATE KEY UPDATE revoked_at=NULL, granted_at=UTC_TIMESTAMP()")->execute([$id]);
        module_audit($db, $adminId, null, 'admin.member_added', 'user', $id);
        return $user ? 'Cette personne avait déjà un compte : elle garde son mot de passe et a maintenant accès à l’administration.' : 'Le compte est créé. Donnez le mot de passe à cette personne ; elle pourra le changer dans « Mon compte ».';
    });
}

/** Retire l'accès ; le compte reste. On ne peut pas se retirer soi-même : il reste donc toujours un administrateur. */
function admin_team_remove(PDO $db, int $adminId, string $publicId): string
{
    return module_transaction($db, static function (PDO $db) use ($adminId, $publicId): string {
        $id = (int)(admin_rows($db, 'SELECT id FROM users WHERE public_id=? FOR UPDATE', [$publicId])[0]['id'] ?? 0);
        if ($id === $adminId) throw new ModuleException('Vous ne pouvez pas retirer votre propre accès.');
        $query = $db->prepare("UPDATE user_roles SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND role_code='synkra_admin' AND revoked_at IS NULL");
        $query->execute([$id]);
        if ($query->rowCount() === 0) throw new ModuleException('Cette personne n’est plus dans l’équipe.', 409);
        module_audit($db, $adminId, null, 'admin.member_removed', 'user', $id);
        return 'L’accès est retiré. Son compte existe toujours.';
    });
}
