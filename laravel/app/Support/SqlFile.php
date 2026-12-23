<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/** Exécute un fichier de database/sql, instruction par instruction : une erreur arrête tout et s'affiche. */
class SqlFile
{
    public static function run(string $name): void
    {
        $sql = file_get_contents(database_path("sql/{$name}"));
        if ($sql === false) throw new RuntimeException("Fichier introuvable : database/sql/{$name}");
        $pdo = DB::getPdo();
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true); // nécessaire pour envoyer plusieurs instructions à la fois
        $result = $pdo->query($sql);
        // Chaque instruction a son propre résultat : sans cette boucle, une erreur au milieu passerait inaperçue.
        do { if ($result->columnCount() > 0) $result->fetchAll(); } while ($result->nextRowset());
        $result->closeCursor();
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }
}
