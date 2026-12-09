<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testRegistrationStoresHashedPasswordAndAssignsUserRole(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'full_name' => 'Nadia Ravel',
            'email' => 'NADIA@example.test',
            'password' => 'motdepasse-demo-12',
            'password_confirmation' => 'motdepasse-demo-12',
            'role' => 'admin',
        ]);
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/login');

        $controller = new AuthController($app, $db, $session, $this->config());
        $controller->register();

        $user = $db->fetchRow('SELECT full_name, email, password_hash, role FROM users WHERE email = ?', ['nadia@example.test']);
        self::assertNotNull($user);
        self::assertSame('Nadia Ravel', (string) $user['full_name']);
        self::assertSame('user', (string) $user['role']);
        self::assertTrue(password_verify('motdepasse-demo-12', (string) $user['password_hash']));
        self::assertSame(
            'Ton compte a été créé. Tu peux maintenant te connecter.',
            $session->get('auth.flash')
        );
    }

    public function testRegistrationRejectsMismatchedConfirmation(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'full_name' => 'Nadia Ravel',
            'email' => 'nadia@example.test',
            'password' => 'motdepasse-demo-12',
            'password_confirmation' => 'different-password',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('auth/register', $this->callback(static function (array $data): bool {
                return isset($data['errors']['password_confirmation'])
                    && $data['email'] === 'nadia@example.test';
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new AuthController($app, $db, $session, $this->config());
        $controller->register();

        self::assertSame([], $db->fetchColumn('SELECT id FROM users'));
    }

    public function testLoginCreatesSessionForActiveUser(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)',
            ['Nadia Ravel', 'nadia@example.test', password_hash('motdepasse-demo-12', PASSWORD_DEFAULT), 'manager']
        );
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'email' => 'NADIA@example.test',
            'password' => 'motdepasse-demo-12',
        ]);
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/');

        $controller = new AuthController($app, $db, $session, $this->config());
        $controller->login();

        self::assertSame([
            'id' => 1,
            'full_name' => 'Nadia Ravel',
            'role' => 'manager',
        ], $session->get('auth.user'));
        self::assertNotSame('valid-token', $session->get('auth.csrf_token'));
    }

    public function testLoginReturnsToRequestedAppointmentService(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)',
            ['Nadia Ravel', 'nadia@example.test', password_hash('motdepasse-demo-12', PASSWORD_DEFAULT), 'user']
        );
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $session->set('auth.redirect_after_login', 'appointments/new?service_id=4');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'email' => 'nadia@example.test',
            'password' => 'motdepasse-demo-12',
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/appointments/new?service_id=4');

        (new AuthController($app, $db, $session, $this->config()))->login();

        self::assertNull($session->get('auth.redirect_after_login'));
    }

    public function testLogoutClearsSessionAndRedirectsHome(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', ['id' => 1, 'full_name' => 'Nadia Ravel', 'role' => 'user']);
        $session->set('auth.csrf_token', 'valid-token');
        $session->set('other.data', 'temporary');

        $app = $this->createApp(['csrf_token' => 'valid-token']);
        $app->expects($this->once())->method('redirect')->with('/');
        $app->expects($this->never())->method('halt');

        (new AuthController($app, $db, $session, $this->config()))->logout();

        self::assertNull($session->get('auth.user'));
        self::assertNull($session->get('auth.csrf_token'));
        self::assertNull($session->get('other.data'));
        self::assertSame('Vous continuez maintenant en tant que visiteur.', $session->get('auth.flash'));
    }

    public function testLogoutRejectsInvalidCsrfToken(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', ['id' => 1, 'full_name' => 'Nadia Ravel', 'role' => 'user']);
        $session->set('auth.csrf_token', 'valid-token');

        $app = $this->createApp(['csrf_token' => 'invalid-token']);
        $app->expects($this->once())->method('halt')->with(
            403,
            'Jeton de sécurité invalide. Recharge la page et réessaie.'
        );
        $app->expects($this->never())->method('redirect');

        (new AuthController($app, $db, $session, $this->config()))->logout();

        self::assertNotNull($session->get('auth.user'));
    }

    /**
     * @param array<string,string> $requestData
     * @return Engine&MockObject
     */
    private function createApp(array $requestData): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection($requestData);
        $app->method('request')->willReturn($request);

        return $app;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                email TEXT NOT NULL COLLATE NOCASE UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT \'user\',
                is_active INTEGER NOT NULL DEFAULT 1
            )'
        );

        return $db;
    }

    private function config(): Config
    {
        return new Config(['app' => ['base_url' => '/']]);
    }
}