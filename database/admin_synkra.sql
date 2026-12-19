-- =====================================================================
-- SYNKRA — Compte administrateur officiel : synkra7@gmail.com
-- =====================================================================
-- 1. Sur le site, créez le compte avec synkra7@gmail.com et votre propre mot de passe,
--    puis confirmez l'adresse avec le lien reçu par e-mail.
-- 2. Importez ensuite ce fichier (phpMyAdmin → Importer), ou lancez :
--      php tools/grant-admin.php synkra7@gmail.com
-- Le compte reçoit le rôle d'administrateur SYNKRA (admin/index.php).
-- Aucun mot de passe ici : sans compte actif et vérifié, ce fichier ne fait rien.
-- Ré-exécutable sans risque.
-- =====================================================================

INSERT INTO user_roles (user_id, role_code)
SELECT id, 'synkra_admin' FROM users
WHERE email = 'synkra7@gmail.com' AND status = 'active' AND email_verified_at IS NOT NULL AND deleted_at IS NULL
ON DUPLICATE KEY UPDATE revoked_at = NULL, granted_at = UTC_TIMESTAMP();
