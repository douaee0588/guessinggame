-- =====================================================================
-- SYNKRA — utilisateur MariaDB dédié à l'application (production)
-- =====================================================================
-- Pourquoi : avec « root », une faille dans une seule page donnerait accès à
-- toutes les bases du serveur, avec le droit de les supprimer.
-- Cet utilisateur ne voit que la base SYNKRA et ne peut que lire et écrire des lignes.
--
-- Utilisation (en tant qu'administrateur MariaDB) :
--   1. remplacez CHANGEZ-MOI par un mot de passe long et aléatoire
--      (par exemple : php -r "echo bin2hex(random_bytes(24));") ;
--   2. remplacez plateforme_saas_v3 si votre base porte un autre nom ;
--   3. exécutez ce fichier, puis mettez DB_USER=synkra_app et le mot de passe dans .env.
-- Les migrations (modules/tools/install.php) se lancent avec un compte administrateur,
-- pas avec celui-ci : il n'a pas le droit de créer ou modifier des tables.
-- =====================================================================

CREATE USER IF NOT EXISTS 'synkra_app'@'localhost' IDENTIFIED BY 'CHANGEZ-MOI';
GRANT SELECT, INSERT, UPDATE, DELETE ON plateforme_saas_v3.* TO 'synkra_app'@'localhost';
-- Les vues de statistiques (module 36) se lisent avec SELECT ; aucun autre droit n'est nécessaire.
FLUSH PRIVILEGES;
