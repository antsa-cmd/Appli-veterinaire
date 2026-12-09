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