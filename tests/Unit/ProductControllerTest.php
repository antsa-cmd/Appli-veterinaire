<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProductController;
use App\Utils\Config;
use App\Utils\SqliteDatabaseInitializer;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProductControllerTest extends TestCase
{
    public function testPurchaseCreatesOrderAndReturnsToProduct(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $orderCount = (int) $db->fetchField('SELECT COUNT(*) FROM orders');
        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', ['id' => 2, 'role' => 'user']);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'id' => '1',
            'quantity' => '2',
        ]);
        $app->expects($this->once())->method('redirect')->with('/cart');

        (new ProductController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->buy();

        self::assertSame(18, (int) $db->fetchField('SELECT stock_quantity FROM products WHERE id = 1'));
        self::assertSame($orderCount, (int) $db->fetchField('SELECT COUNT(*) FROM orders'));
        self::assertSame([1 => 2], $session->get('cart.items'));
        self::assertSame('Produit ajouté au panier.', $session->get('products.purchase_message')['message']);
    }

    public function testSimulatedPaymentCreatesPaidOrderAndDecrementsStock(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $orderCount = (int) $db->fetchField('SELECT COUNT(*) FROM orders');
        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', ['id' => 2, 'role' => 'user']);
        $session->set('auth.csrf_token', 'valid-token');
        $session->set('cart.items', [1 => 2, 2 => 1]);
        $app = $this->createApp(['csrf_token' => 'valid-token']);
        $app->expects($this->once())->method('redirect')->with('/my-orders');

        (new ProductController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->checkout();

        self::assertSame(16, (int) $db->fetchField('SELECT stock_quantity FROM products WHERE id = 1'));
        self::assertSame($orderCount + 1, (int) $db->fetchField('SELECT COUNT(*) FROM orders'));
        $orderId = (int) $db->fetchField('SELECT MAX(id) FROM orders');
        self::assertSame('paid', $db->fetchField('SELECT payment_status FROM orders WHERE id = ?', [$orderId]));
        self::assertSame('confirmed', $db->fetchField('SELECT status FROM orders WHERE id = ?', [$orderId]));
        self::assertSame(178000.0, (float) $db->fetchField('SELECT total_amount FROM orders WHERE id = ?', [$orderId]));
        self::assertSame([], $session->get('cart.items'));
    }

    public function testGuestIsSentToLoginAndReturnedToCartAfterwards(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'id' => '1',
            'quantity' => '1',
        ]);
        $app->expects($this->once())->method('redirect')->with('/login');

        (new ProductController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/']])
        ))->buy();

        self::assertSame('cart', $session->get('auth.redirect_after_login'));
        self::assertSame(18, (int) $db->fetchField('SELECT stock_quantity FROM products WHERE id = 1'));
    }

    /**
     * @param array<string,mixed> $requestData
     * @return Engine&MockObject
     */
    private function createApp(array $requestData): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection($requestData);
        $app->method('request')->willReturn($request);

        return $app;
    }
}
