<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\AuthToken;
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

        $user = $db->fetchRow(
            'SELECT u.id, u.full_name, u.email, u.password_hash, u.role,
                    ev.verified_at AS email_verified_at
             FROM users u
             LEFT JOIN email_verifications ev ON ev.user_id = u.id
            WHERE u.email = ?',
            ['nadia@example.test']
        );
        self::assertNotNull($user);
        self::assertSame('Nadia Ravel', (string) $user['full_name']);
        self::assertSame('user', (string) $user['role']);
        self::assertTrue(password_verify('motdepasse-demo-12', (string) $user['password_hash']));
        self::assertStringContainsString('L’envoi des liens', (string) $session->get('auth.flash'));
        self::assertNull($user['email_verified_at']);
        self::assertSame(
            'auth.registration',
            (string) $db->fetchField('SELECT action FROM audit_logs WHERE actor_user_id = ?', [(int) $user['id']])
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

    public function testLoginReturnsToProductAfterPurchaseRedirect(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)',
            ['Nadia Ravel', 'nadia@example.test', password_hash('motdepasse-demo-12', PASSWORD_DEFAULT), 'user']
        );
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $session->set('auth.redirect_after_login', 'products/1');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'email' => 'nadia@example.test',
            'password' => 'motdepasse-demo-12',
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/products/1');

        (new AuthController($app, $db, $session, $this->config()))->login();

        self::assertNull($session->get('auth.redirect_after_login'));
    }

    public function testLoginCanRequireVerifiedEmail(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
            ['Nadia Ravel', 'nadia@example.test', password_hash('motdepasse-demo-12', PASSWORD_DEFAULT)]
        );
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'email' => 'nadia@example.test',
            'password' => 'motdepasse-demo-12',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('auth/login', $this->callback(static function (array $data): bool {
                return strpos($data['error'], 'Vérifie ton adresse') !== false;
            }));
        $app->expects($this->never())->method('redirect');

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/'], 'auth' => ['require_email_verification' => true]])
        ))->login();

        self::assertNull($session->get('auth.user'));
    }

    public function testForgotPasswordExposesSimulationLinkOnlyInDevelopment(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
            ['Nadia Ravel', 'nadia@example.test', password_hash('password-demo-123', PASSWORD_DEFAULT)]
        );
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'email' => 'nadia@example.test',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('auth/forgot-password', $this->callback(static function (array $data) use ($db): bool {
                $prefix = '/reset-password?token=';
                if (strpos($data['reset_url'], $prefix) !== 0) {
                    return false;
                }

                $token = substr($data['reset_url'], strlen($prefix));
                return (new AuthToken($db))->findValid($token, 'password_reset') !== null;
            }));

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/', 'env' => 'development']])
        ))->forgotPassword();
    }

    public function testForgotPasswordNeverExposesSimulationLinkOutsideDevelopment(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
            ['Nadia Ravel', 'nadia@example.test', password_hash('password-demo-123', PASSWORD_DEFAULT)]
        );
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'email' => 'nadia@example.test',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('auth/forgot-password', $this->callback(static function (array $data): bool {
                return $data['reset_url'] === '';
            }));

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/', 'env' => 'production']])
        ))->forgotPassword();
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

    public function testPasswordResetConsumesSingleUseTokenAndAuditsChange(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
            ['Nadia Ravel', 'nadia@example.test', password_hash('old-password-123', PASSWORD_DEFAULT)]
        );
        $userId = (int) $db->lastInsertId();
        $token = (new AuthToken($db))->issue($userId, 'password_reset', 1);
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'token' => $token,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);
        $app->expects($this->once())->method('redirect')->with('/login');

        (new AuthController($app, $db, $session, $this->config()))->resetPassword();

        $passwordHash = (string) $db->fetchField('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        self::assertTrue(password_verify('new-password-123', $passwordHash));
        self::assertSame(
            hash('sha256', $token),
            (string) $db->fetchField('SELECT token_hash FROM auth_tokens WHERE purpose = ?', ['password_reset'])
        );
        self::assertNotNull($db->fetchField(
            'SELECT consumed_at FROM auth_tokens WHERE purpose = ?',
            ['password_reset']
        ));
        self::assertSame(
            1,
            (int) $db->fetchField(
                'SELECT COUNT(*) FROM audit_logs WHERE action = ? AND actor_user_id = ?',
                ['auth.password_reset.completed', $userId]
            )
        );
        self::assertNull((new AuthToken($db))->findValid($token, 'password_reset'));
    }

    public function testEmailVerificationRequiresValidTokenAndRecordsVerifiedTimestamp(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
            ['Nadia Ravel', 'nadia@example.test', password_hash('password-demo-123', PASSWORD_DEFAULT)]
        );
        $userId = (int) $db->lastInsertId();
        $db->runQuery('INSERT INTO email_verifications (user_id, verified_at) VALUES (?, NULL)', [$userId]);
        $token = (new AuthToken($db))->issue($userId, 'email_verification', 24);
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'token' => $token,
        ]);
        $app->expects($this->once())->method('redirect')->with('/login');

        (new AuthController($app, $db, $session, $this->config()))->verifyEmail();

        self::assertNotNull($db->fetchField(
            'SELECT verified_at FROM email_verifications WHERE user_id = ?',
            [$userId]
        ));
        self::assertSame(
            1,
            (int) $db->fetchField(
                'SELECT COUNT(*) FROM audit_logs WHERE action = ? AND actor_user_id = ?',
                ['auth.email_verification.completed', $userId]
            )
        );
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
                is_active INTEGER NOT NULL DEFAULT 1,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE email_verifications (
                user_id INTEGER PRIMARY KEY,
                verified_at TEXT
            );
            CREATE TABLE auth_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                purpose TEXT NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                consumed_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                actor_user_id INTEGER,
                action TEXT NOT NULL,
                target_type TEXT,
                target_id INTEGER,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        return $db;
    }

    private function config(): Config
    {
        return new Config(['app' => ['base_url' => '/']]);
    }
}