-- SYNKRA — les 5 administrateurs d'exemple (DÉVELOPPEMENT LOCAL UNIQUEMENT : mot de passe connu, SynkraDemo2026).
-- Ajoutés seulement s'ils n'existent pas : un administrateur retiré ou modifié le reste.
-- L'ancien compte « Salma Admin » devient celui de Douae, avec le même mot de passe et le même historique.
UPDATE IGNORE users SET first_name='Douae', last_name='SYNKRA', email='douae@synkra.test'
  WHERE public_id='6f1c2a10-1111-4a1a-9a01-000000000001' AND email='admin@synkra.test';
INSERT IGNORE INTO users (public_id, first_name, last_name, email, password_hash, status, email_verified_at, password_changed_at)
  VALUES ('6f1c2a10-1111-4a1a-9a01-000000000101', 'Douae', 'SYNKRA', 'douae@synkra.test', '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) SELECT id, r.role_code FROM users JOIN (SELECT 'client' AS role_code UNION SELECT 'synkra_admin') r WHERE email='douae@synkra.test';
INSERT IGNORE INTO users (public_id, first_name, last_name, email, password_hash, status, email_verified_at, password_changed_at)
  VALUES ('6f1c2a10-1111-4a1a-9a01-000000000102', 'Aya', 'SYNKRA', 'aya@synkra.test', '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) SELECT id, r.role_code FROM users JOIN (SELECT 'client' AS role_code UNION SELECT 'synkra_admin') r WHERE email='aya@synkra.test';
INSERT IGNORE INTO users (public_id, first_name, last_name, email, password_hash, status, email_verified_at, password_changed_at)
  VALUES ('6f1c2a10-1111-4a1a-9a01-000000000103', 'Haitam', 'SYNKRA', 'haitam@synkra.test', '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) SELECT id, r.role_code FROM users JOIN (SELECT 'client' AS role_code UNION SELECT 'synkra_admin') r WHERE email='haitam@synkra.test';
INSERT IGNORE INTO users (public_id, first_name, last_name, email, password_hash, status, email_verified_at, password_changed_at)
  VALUES ('6f1c2a10-1111-4a1a-9a01-000000000104', 'Aymane', 'SYNKRA', 'aymane@synkra.test', '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) SELECT id, r.role_code FROM users JOIN (SELECT 'client' AS role_code UNION SELECT 'synkra_admin') r WHERE email='aymane@synkra.test';
INSERT IGNORE INTO users (public_id, first_name, last_name, email, password_hash, status, email_verified_at, password_changed_at)
  VALUES ('6f1c2a10-1111-4a1a-9a01-000000000105', 'Yahya', 'SYNKRA', 'yahya@synkra.test', '$2y$10$AtwbEtd3ZkNCkJS.VwEm/OwNm85Aojw5BhSQmhWgnpY7s.Byiv2vK', 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP());
INSERT IGNORE INTO user_roles (user_id, role_code) SELECT id, r.role_code FROM users JOIN (SELECT 'client' AS role_code UNION SELECT 'synkra_admin') r WHERE email='yahya@synkra.test';
