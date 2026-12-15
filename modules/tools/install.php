<?php
declare(strict_types=1);

/**
 * Installe le schéma SQL des modules dans la base configurée dans le .env
 * (même connexion que l'application, via auth_db()).
 *
 * Depuis la racine du projet :
 *   php modules/tools/install.php                 → tous les modules
 *   php modules/tools/install.php 14-reviews      → un module (+ ses dépendances)
 *   php modules/tools/install.php --list          → liste des modules
 *
 * Faites une sauvegarde de la base avant la première exécution.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/schema_lib.php';

$schemas = synkra_module_schemas();
$args = array_slice($argv, 1);

if (in_array('--list', $args, true)) {
    foreach ($schemas as $name => $path) {
        $deps = synkra_module_dependencies($path);
        fwrite(STDOUT, str_pad($name, 26) . ($deps ? 'requiert : ' . implode(', ', $deps) : '') . "\n");
    }
    exit(0);
}

$wanted = $args === [] ? array_keys($schemas) : $args;
$order = [];
$visit = static function (string $name) use (&$visit, &$order, $schemas): void {
    if (isset($order[$name])) return;
    if (!isset($schemas[$name])) {
        fwrite(STDERR, "Module inconnu : {$name} (voir --list)\n");
        exit(1);
    }
    foreach (synkra_module_dependencies($schemas[$name]) as $dependency) $visit($dependency);
    $order[$name] = true;
};
foreach ($wanted as $name) $visit($name);

require_once dirname(__DIR__, 2) . '/backend/config/auth.php';
$db = auth_db();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Les clés étrangères des modules supposent des identifiants INT UNSIGNED dans le cœur SYNKRA.
$types = $db->query("SELECT table_name, column_type FROM information_schema.columns
    WHERE table_schema = DATABASE() AND column_name = 'id'
      AND table_name IN ('users','businesses','business_types','resources','reservations')")->fetchAll(PDO::FETCH_KEY_PAIR);
if (count($types) < 5) {
    fwrite(STDERR, "Tables du cœur SYNKRA introuvables : importez d'abord database/install.sql dans cette base.\n");
    exit(1);
}
foreach ($types as $table => $type) {
    if (strtolower((string)$type) !== 'int(10) unsigned' && strtolower((string)$type) !== 'int unsigned') {
        fwrite(STDERR, "{$table}.id est de type {$type}. Les modules attendent INT UNSIGNED : adaptez les schema.sql\n"
            . "(remplacez « INT UNSIGNED » par le même type dans les colonnes qui référencent {$table}) avant d'installer.\n");
        exit(1);
    }
}

foreach (array_keys($order) as $name) {
    $statements = synkra_split_sql((string)file_get_contents($schemas[$name]));
    try {
        foreach ($statements as $statement) $db->exec($statement);
    } catch (PDOException $e) {
        fwrite(STDERR, "ÉCHEC dans {$name} : {$e->getMessage()}\n");
        exit(1);
    }
    fwrite(STDOUT, "OK  {$name} (" . count($statements) . " instructions)\n");
}
fwrite(STDOUT, "Installation terminée.\n");
