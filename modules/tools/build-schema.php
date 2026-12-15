<?php
declare(strict_types=1);

/**
 * Recrée database/services_extension.sql en assemblant les modules dans l'ordre.
 * Les fichiers modules/NN-nom/schema.sql sont la source de vérité :
 * modifiez-les, puis lancez depuis la racine du projet :
 *
 *   php modules/tools/build-schema.php
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/schema_lib.php';

$output = dirname(__DIR__, 2) . '/database/services_extension.sql';
$schemas = synkra_module_schemas();
$header = <<<SQL
-- =====================================================================
-- SYNKRA — Extension de la base de données pour les nouveaux services
-- =====================================================================
-- FICHIER GÉNÉRÉ par modules/tools/build-schema.php : ne pas le modifier
-- à la main. La source de chaque service est modules/NN-nom/schema.sql.
--
-- À exécuter APRÈS database/install.sql, sur la même base :
--   mysql -u root -p plateforme_saas_v2 < database/services_extension.sql
-- ou, module par module :
--   php modules/tools/install.php 14-reviews 15-favorites
--
-- Avant de l'exécuter sur une base qui contient des données :
--   1. Faites une sauvegarde (mysqldump) et vérifiez-la.
--   2. Vérifiez le type des clés primaires existantes :
--        SHOW CREATE TABLE users;  SHOW CREATE TABLE businesses;
--      Ce script suppose des INT UNSIGNED. Si ce sont des BIGINT UNSIGNED,
--      remplacez « INT UNSIGNED » par « BIGINT UNSIGNED » dans les colonnes
--      qui y font référence.
--
-- Modules inclus :

SQL;
foreach ($schemas as $name => $path) $header .= "--   {$name}\n";
$header .= "-- =====================================================================\n\nSET NAMES utf8mb4;\nSET time_zone = '+00:00';\n";

$body = '';
foreach ($schemas as $name => $path) {
    $sql = (string)file_get_contents($path);
    $sql = preg_replace("/^SET NAMES utf8mb4;\nSET time_zone = '\\+00:00';\n\n/m", '', $sql, 1);
    $body .= "\n" . rtrim($sql) . "\n";
}
file_put_contents($output, $header . $body);
fwrite(STDOUT, count($schemas) . " modules assemblés dans database/services_extension.sql\n");
