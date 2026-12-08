<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use Throwable;
use RuntimeException;

final class SqliteDatabaseInitializer
{
    /**
     * Initialize a new SQLite database from the project SQL files.
     *
     * Demo data is loaded only during first-time initialization and only when
     * the application runs in development.
     */
    public static function initialize(SimplePdo $db, string $projectRoot, bool $loadDemoData): void
    {
        $db->exec('PRAGMA foreign_keys = ON');

        $usersTable = $db->fetchRow(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'users'"
        );
        if ($usersTable !== null) {
            return;
        }

        $databaseDir = rtrim($projectRoot, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR;
        $schema = self::readSqlFile($databaseDir . 'schema.sql');
        $seed = $loadDemoData
            ? self::readSqlFile($databaseDir . 'seed.sql')
            : null;

        $db->beginTransaction();
        try {
            $db->exec($schema);
            if ($seed !== null) {
                $db->exec($seed);
            }
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    private static function readSqlFile(string $path): string
    {
        $sql = file_get_contents($path);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('Unable to read SQL initialization file: ' . $path);
        }

        return $sql;
    }
}
