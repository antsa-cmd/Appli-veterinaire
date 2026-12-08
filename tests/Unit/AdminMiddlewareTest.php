<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminMiddleware;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdminMiddlewareTest extends TestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/clinic/login');
        $app->expects($this->never())->method('halt');

        (new AdminMiddleware($app, $db, $session, $this->config()))->before([]);
    }

    public function testActiveClientIsDenied(): void
    {
        $db = $this->createDatabase();
        $this->insertUser($db, 1, 'user', 1);
        $session = $this->sessionForUser(1, 'user');
        $app = $this->createApp();
        $app->expects($this->once())->method('halt')->with(
            403,
            'Accès réservé aux administrateurs.'
        );
        $app->expects($this->never())->method('redirect');

        (new AdminMiddleware($app, $db, $session, $this->config()))->before([]);
    }

    public function testAdminPassesAndDatabaseRoleIsAuthoritative(): void
    {
        $db = $this->createDatabase();
        $this->insertUser($db, 1, 'admin', 1);
        $session = $this->sessionForUser(1, 'admin');
        $app = $this->createApp();
        $app->expects($this->never())->method('halt');
        $app->expects($this->never())->method('redirect');

        (new AdminMiddleware($app, $db, $session, $this->config()))->before([]);

        $db->runQuery('UPDATE users SET role = ? WHERE id = ?', ['user', 1]);
        $app = $this->createApp();
        $app->expects($this->once())->method('halt')->with(
            403,
            'Accès réservé aux administrateurs.'
        );

        (new AdminMiddleware($app, $db, $session, $this->config()))->before([]);
    }

    public function testInactiveAccountIsLoggedOutAndRedirected(): void
    {
        $db = $this->createDatabase();
        $this->insertUser($db, 1, 'admin', 0);
        $session = $this->sessionForUser(1, 'admin');
        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/clinic/login');
        $app->expects($this->never())->method('halt');

        (new AdminMiddleware($app, $db, $session, $this->config()))->before([]);

        self::assertNull($session->get('auth.user'));
    }

    /**
     * @return Engine&MockObject
     */
    private function createApp(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'halt'])
            ->getMock();
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                role TEXT NOT NULL,
                is_active INTEGER NOT NULL
            )'
        );

        return $db;
    }

    private function insertUser(SimplePdo $db, int $id, string $role, int $isActive): void
    {
        $db->runQuery(
            'INSERT INTO users (id, role, is_active) VALUES (?, ?, ?)',
            [$id, $role, $isActive]
        );
    }

    private function sessionForUser(int $id, string $role): Session
    {
        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', [
            'id' => $id,
            'role' => $role,
            'full_name' => 'Test user',
        ]);

        return $session;
    }

    private function config(): Config
    {
        return new Config(['app' => ['base_url' => '/clinic']]);
    }
}
