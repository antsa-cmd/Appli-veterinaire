<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\OrderController;
use App\Utils\Config;
use App\Utils\SqliteDatabaseInitializer;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class OrderControllerTest extends TestCase
{
    public function testCreateUsesCatalogPricesForMultipleLines(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $existingOrderCount = (int) $db->fetchField('SELECT COUNT(*) FROM orders');
        $existingLineCount = (int) $db->fetchField('SELECT COUNT(*) FROM order_lines');
        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', ['id' => 1, 'role' => 'admin']);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'customer_id' => '1',
            'product_id' => ['1', '2'],
            'quantity' => ['2', '1'],
            'unit_price' => ['1', '1'],
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with($this->callback(static function (string $url): bool {
                return preg_match('/\A\/admin\/orders\/[1-9][0-9]*\z/', $url) === 1;
            }));

        (new OrderController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->create();

        self::assertSame($existingOrderCount + 1, (int) $db->fetchField('SELECT COUNT(*) FROM orders'));
        self::assertSame($existingLineCount + 2, (int) $db->fetchField('SELECT COUNT(*) FROM order_lines'));
        $createdOrderId = (int) $db->fetchField('SELECT MAX(id) FROM orders');
        self::assertSame(178000.0, (float) $db->fetchField(
            'SELECT total_amount FROM orders WHERE id = ?',
            [$createdOrderId]
        ));
        self::assertSame(65000.0, (float) $db->fetchField(
            'SELECT unit_price FROM order_lines WHERE order_id = ? AND product_id = ?',
            [$createdOrderId, 1]
        ));
        self::assertSame(48000.0, (float) $db->fetchField(
            'SELECT unit_price FROM order_lines WHERE order_id = ? AND product_id = ?',
            [$createdOrderId, 2]
        ));
    }

    /**
     * @param array<string,mixed> $requestData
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