<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Order;
use App\Utils\SqliteDatabaseInitializer;
use flight\database\SimplePdo;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class OrderModelTest extends TestCase
{
    public function testCustomerPurchaseRecordsOrderAndDecrementsStock(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $orders = new Order($db);

        $orderId = $orders->createPurchaseForUser(
            2,
            'Employé VetCare',
            'employe@vetcare.test',
            'PURCHASE-' . bin2hex(random_bytes(4)),
            1,
            2
        );

        self::assertSame(16, (int) $db->fetchField('SELECT stock_quantity FROM products WHERE id = 1'));
        self::assertSame(130000.0, (float) $db->fetchField(
            'SELECT total_amount FROM orders WHERE id = ?',
            [$orderId]
        ));
        self::assertSame('unpaid', $db->fetchField('SELECT payment_status FROM orders WHERE id = ?', [$orderId]));
        self::assertSame(1, (int) $db->fetchField(
            'SELECT COUNT(*) FROM customer_accounts WHERE user_id = 2'
        ));
        self::assertSame(1, (int) $db->fetchField(
            'SELECT COUNT(*) FROM order_lines WHERE order_id = ? AND product_id = 1 AND quantity = 2',
            [$orderId]
        ));
        self::assertCount(5, $orders->listAllForAdmin());
        self::assertCount(1, $orders->listForUser(2));
        self::assertCount(0, $orders->listForUser(1));
    }

    public function testCustomerPurchaseRollsBackWhenStockIsInsufficient(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $orders = new Order($db);
        $orderCount = (int) $db->fetchField('SELECT COUNT(*) FROM orders');

        try {
            $orders->createPurchaseForUser(
                2,
                'Employé VetCare',
                'employe@vetcare.test',
                'PURCHASE-' . bin2hex(random_bytes(4)),
                1,
                19
            );
            self::fail('Expected insufficient stock to reject the purchase.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('Stock insuffisant ou produit indisponible.', $exception->getMessage());
        }

        self::assertSame(18, (int) $db->fetchField('SELECT stock_quantity FROM products WHERE id = 1'));
        self::assertSame($orderCount, (int) $db->fetchField('SELECT COUNT(*) FROM orders'));
        self::assertSame(0, (int) $db->fetchField(
            'SELECT COUNT(*) FROM customer_accounts WHERE user_id = 2'
        ));
    }

    public function testCartCheckoutRollsBackAllLinesWhenOneProductHasInsufficientStock(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $orders = new Order($db);
        $orderCount = (int) $db->fetchField('SELECT COUNT(*) FROM orders');

        try {
            $orders->checkoutCartForUser(2, 'Client', 'client@example.test', 'CART-FAIL', [
                ['product_id' => 2, 'quantity' => 1],
                ['product_id' => 1, 'quantity' => 100],
            ]);
            self::fail('Expected insufficient stock to reject the whole cart.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('Stock insuffisant', $exception->getMessage());
        }

        self::assertSame(18, (int) $db->fetchField('SELECT stock_quantity FROM products WHERE id = 1'));
        self::assertSame($orderCount, (int) $db->fetchField('SELECT COUNT(*) FROM orders'));
        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM customer_accounts WHERE user_id = 2'));
    }

    public function testCartCheckoutMarksPaymentPaidAndDecrementsEachProductStock(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $orders = new Order($db);

        $orderId = $orders->checkoutCartForUser(2, 'Client', 'client@example.test', 'CART-OK', [
            ['product_id' => 1, 'quantity' => 2],
            ['product_id' => 2, 'quantity' => 1],
        ]);

        self::assertSame('paid', $db->fetchField('SELECT payment_status FROM orders WHERE id = ?', [$orderId]));
        self::assertSame('confirmed', $db->fetchField('SELECT status FROM orders WHERE id = ?', [$orderId]));
        self::assertSame(178000.0, (float) $db->fetchField('SELECT total_amount FROM orders WHERE id = ?', [$orderId]));
        self::assertSame(16, (int) $db->fetchField('SELECT stock_quantity FROM products WHERE id = 1'));
        self::assertSame(11, (int) $db->fetchField('SELECT stock_quantity FROM products WHERE id = 2'));
        self::assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM order_lines WHERE order_id = ?', [$orderId]));
    }

    public function testCreateAndReplaceLinesSnapshotPricesAndRecalculateTotal(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $orders = new Order($db);

        $orderId = $orders->createForCustomer(1, 2, 'TEST-' . bin2hex(random_bytes(4)), [
            ['product_id' => 1, 'quantity' => 2],
            ['product_id' => 2, 'quantity' => 1],
        ]);

        self::assertSame(178000.0, (float) $db->fetchField(
            'SELECT total_amount FROM orders WHERE id = ?',
            [$orderId]
        ));

        $initialLines = $orders->listLines($orderId);
        self::assertCount(2, $initialLines);
        $firstLine = $this->rowData($initialLines[0]);
        $secondLine = $this->rowData($initialLines[1]);

        $db->runQuery('UPDATE products SET unit_price = ? WHERE id = ?', [70000, 1]);
        $orders->replaceLines($orderId, [
            [
                'line_id' => (int) $firstLine['id'],
                'product_id' => 1,
                'quantity' => 3,
            ],
            [
                'line_id' => (int) $secondLine['id'],
                'product_id' => 2,
                'quantity' => 2,
            ],
            ['line_id' => null, 'product_id' => 3, 'quantity' => 1],
        ]);

        self::assertSame(316000.0, (float) $db->fetchField(
            'SELECT total_amount FROM orders WHERE id = ?',
            [$orderId]
        ));
        self::assertSame(65000.0, (float) $db->fetchField(
            'SELECT unit_price FROM order_lines WHERE order_id = ? AND product_id = ?',
            [$orderId, 1]
        ));
        self::assertSame(316000.0, (float) $db->fetchField(
            'SELECT SUM(line_total) FROM order_lines WHERE order_id = ?',
            [$orderId]
        ));
    }

    /** @param Collection|array<string,mixed> $row
     *  @return array<string,mixed>
     */
    private function rowData($row): array
    {
        return $row instanceof Collection ? $row->getData() : $row;
    }
}
