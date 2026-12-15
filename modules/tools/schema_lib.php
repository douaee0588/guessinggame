<?php
declare(strict_types=1);

/**
 * Outils communs pour lire les fichiers modules/NN-nom/schema.sql.
 * Utilisé uniquement en ligne de commande (build-schema.php, install.php).
 */

const SYNKRA_MODULES_DIR = __DIR__ . '/..';

/** @return array<string,string> numéro-nom du module => chemin absolu de schema.sql, dans l'ordre d'installation */
function synkra_module_schemas(): array
{
    $schemas = [];
    foreach (glob(SYNKRA_MODULES_DIR . '/[0-9][0-9]-*/schema.sql') ?: [] as $path) {
        $schemas[basename(dirname($path))] = $path;
    }
    ksort($schemas, SORT_STRING);
    return $schemas;
}

/** Modules requis, lus dans l'en-tête « Modules requis avant celui-ci » de schema.sql. */
function synkra_module_dependencies(string $schemaPath): array
{
    $sql = (string)file_get_contents($schemaPath);
    if (preg_match('/^-- Modules requis avant celui-ci\s*:\s*(.+)$/m', $sql, $m) !== 1 || trim($m[1]) === 'aucun') {
        return [];
    }
    return array_map('trim', explode(',', $m[1]));
}

/**
 * Découpe un script SQL en instructions, en ignorant les « ; » placés dans
 * des chaînes ou des commentaires.
 *
 * @return list<string>
 */
function synkra_split_sql(string $sql): array
{
    $statements = [];
    $current = '';
    $length = strlen($sql);
    $quote = null;
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        if ($quote !== null) {
            $current .= $char;
            if ($char === '\\') { $current .= $sql[++$i] ?? ''; continue; }
            if ($char === $quote) {
                if (($sql[$i + 1] ?? '') === $quote) { $current .= $sql[++$i]; continue; }
                $quote = null;
            }
            continue;
        }
        if ($char === '-' && ($sql[$i + 1] ?? '') === '-') {
            $end = strpos($sql, "\n", $i);
            $i = $end === false ? $length : $end;
            $current .= "\n";
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') { $quote = $char; $current .= $char; continue; }
        if ($char === ';') {
            if (trim($current) !== '') $statements[] = trim($current);
            $current = '';
            continue;
        }
        $current .= $char;
    }
    if (trim($current) !== '') $statements[] = trim($current);
    return $statements;
}
