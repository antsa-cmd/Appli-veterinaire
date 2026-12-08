<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\SqliteDatabaseInitializer;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class SqliteDatabaseInitializerTest extends TestCase
{
    public function testInitializesNewDatabaseAndLoadsDevelopmentSeed(): void
    {
        $db = new SimplePdo('sqlite::memory:');

        SqliteDatabaseInitializer::initialize($db, $this->projectRoot(), true);

        self::assertNotNull($db->fetchRow(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'customers'"
        ));
        self::assertNotNull($db->fetchRow(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'customer_accounts'"
        ));
        self::assertNotNull($db->fetchRow(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'appointments'"
        ));
        self::assertNotNull($db->fetchRow(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'notifications'"
        ));
        self::assertNotNull($db->fetchRow(
            "SELECT id FROM users WHERE email = 'admin@vetcare.test'"
        ));
        self::assertSame(4, (int) $db->fetchColumn('SELECT COUNT(*) FROM customers')[0]);
    }

    public function testProductionInitializationDoesNotLoadDemoSeed(): void
    {
        $db = new SimplePdo('sqlite::memory:');

        SqliteDatabaseInitializer::initialize($db, $this->projectRoot(), false);

        self::assertNotNull($db->fetchRow(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'customers'"
        ));
        self::assertSame(0, (int) $db->fetchColumn('SELECT COUNT(*) FROM users')[0]);
        self::assertSame(0, (int) $db->fetchColumn('SELECT COUNT(*) FROM customers')[0]);
    }

    public function testExistingDatabaseIsNotSeededAgain(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, $this->projectRoot(), true);
        $db->exec('DELETE FROM categories');

        SqliteDatabaseInitializer::initialize($db, $this->projectRoot(), true);

        self::assertSame(0, (int) $db->fetchColumn('SELECT COUNT(*) FROM categories')[0]);
    }

    private function projectRoot(): string
    {
        return dirname(__DIR__, 2);
    }
}
