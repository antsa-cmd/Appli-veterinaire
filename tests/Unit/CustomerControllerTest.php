<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CustomerController;
use App\Utils\Config;
use App\Utils\SqliteDatabaseInitializer;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CustomerControllerTest extends TestCase
{
    public function testAdminCanLinkAnExistingCustomerToAnActiveUserAccount(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);

        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'user_id' => '2',
        ]);
        $app->expects($this->once())->method('redirect')->with('/admin/customers');

        (new CustomerController($app, $db, $session, new Config(['app' => ['base_url' => '/']])))
            ->linkAccount(1);

        self::assertSame(
            1,
            (int) $db->fetchField(
                'SELECT COUNT(*) FROM customer_accounts WHERE customer_id = ? AND user_id = ?',
                [1, 2]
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
}
