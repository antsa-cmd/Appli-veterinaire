<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;
use InvalidArgumentException;

/**
 * @property int $id
 * @property int $customer_id
 * @property string $order_number
 * @property string $order_date
 * @property string $status
 * @property string $payment_status
 * @property float $total_amount
 */
class Order extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'orders');
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listForCustomer(int $customerId): array
    {
        return $this->db->fetchAll(
            'SELECT id, order_number, order_date, status, payment_status, total_amount
             FROM orders WHERE customer_id = ? ORDER BY order_date DESC, id DESC',
            [$customerId]
        );
    }

    /**
     * @param array<int,array{product_id:int,quantity:int}> $lines
     */
    public function createForCustomer(
        int $customerId,
        int $createdBy,
        string $orderNumber,
        array $lines
    ): int {
        if ($lines === []) {
            throw new InvalidArgumentException('Une commande doit contenir au moins une ligne.');
        }

        return $this->db->transaction(function (SimplePdo $db) use (
            $customerId,
            $createdBy,
            $orderNumber,
            $lines
        ): int {
            $db->runQuery(
                'INSERT INTO orders (customer_id, created_by, order_number, total_amount)
                 VALUES (?, ?, ?, 0)',
                [$customerId, $createdBy, $orderNumber]
            );
            $orderId = (int) $db->lastInsertId();
            $total = 0.0;

            foreach ($lines as $line) {
                $this->assertValidLine($line);
                $unitPrice = $this->activeProductPrice($db, $line['product_id']);
                $lineTotal = round($unitPrice * $line['quantity'], 2);
                $db->runQuery(
                    'INSERT INTO order_lines (order_id, product_id, quantity, unit_price, line_total)
                     VALUES (?, ?, ?, ?, ?)',
                    [$orderId, $line['product_id'], $line['quantity'], $unitPrice, $lineTotal]
                );
                $total += $lineTotal;
            }

            $db->runQuery(
                'UPDATE orders SET total_amount = ?, updated_at = datetime(\'now\') WHERE id = ?',
                [round($total, 2), $orderId]
            );

            return $orderId;
        });
    }

    /**
     * @param array<int,array{line_id:int|null,product_id:int,quantity:int}> $lines
     */
    public function replaceLines(int $orderId, array $lines): void
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Une commande doit contenir au moins une ligne.');
        }

        $this->db->transaction(function (SimplePdo $db) use ($orderId, $lines): void {
            $orderExists = $db->fetchField('SELECT id FROM orders WHERE id = ?', [$orderId]);
            if ($orderExists === false) {
                throw new InvalidArgumentException('Commande introuvable.');
            }

            $existingRows = $db->fetchAll(
                'SELECT id, product_id, unit_price FROM order_lines WHERE order_id = ?',
                [$orderId]
            );
            $existingLines = [];
            foreach ($existingRows as $existingRow) {
                $existingLine = $existingRow instanceof Collection ? $existingRow->getData() : $existingRow;
                $existingLines[(int) $existingLine['id']] = [
                    'product_id' => (int) $existingLine['product_id'],
                    'unit_price' => (float) $existingLine['unit_price'],
                ];
            }

            $preparedLines = [];
            $usedLineIds = [];
            $total = 0.0;
            foreach ($lines as $line) {
                $this->assertValidLine($line);
                $lineId = $line['line_id'];
                if ($lineId !== null) {
                    if (!isset($existingLines[$lineId]) || isset($usedLineIds[$lineId])) {
                        throw new InvalidArgumentException('Une ligne de commande est invalide.');
                    }
                    $usedLineIds[$lineId] = true;
                }

                $existingLine = $lineId !== null ? $existingLines[$lineId] : null;
                $unitPrice = $existingLine !== null
                    && $existingLine['product_id'] === $line['product_id']
                    ? $existingLine['unit_price']
                    : $this->activeProductPrice($db, $line['product_id']);
                $lineTotal = round($unitPrice * $line['quantity'], 2);
                $preparedLines[] = [
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
                $total += $lineTotal;
            }

            $db->runQuery('DELETE FROM order_lines WHERE order_id = ?', [$orderId]);
            foreach ($preparedLines as $line) {
                $db->runQuery(
                    'INSERT INTO order_lines (order_id, product_id, quantity, unit_price, line_total)
                     VALUES (?, ?, ?, ?, ?)',
                    [
                        $orderId,
                        $line['product_id'],
                        $line['quantity'],
                        $line['unit_price'],
                        $line['line_total'],
                    ]
                );
            }
            $db->runQuery(
                'UPDATE orders SET total_amount = ?, updated_at = datetime(\'now\') WHERE id = ?',
                [round($total, 2), $orderId]
            );
        });
    }

    public function findForAdmin(int $orderId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT o.id, o.customer_id, o.created_by, o.order_number, o.order_date,
                    o.status, o.payment_status, o.total_amount, o.notes,
                    c.full_name AS customer_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             WHERE o.id = ?',
            [$orderId]
        );
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listLines(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT ol.id, ol.product_id, p.name AS product_name, ol.quantity,
                    ol.unit_price, ol.line_total
             FROM order_lines ol
             JOIN products p ON p.id = ol.product_id
             WHERE ol.order_id = ? ORDER BY ol.id ASC',
            [$orderId]
        );
    }

    /** @param array{product_id:int,quantity:int}|array{line_id:int|null,product_id:int,quantity:int} $line */
    private function assertValidLine(array $line): void
    {
        if ($line['product_id'] < 1 || $line['quantity'] < 1) {
            throw new InvalidArgumentException('Choisis un produit et une quantité positive.');
        }
    }

    private function activeProductPrice(SimplePdo $db, int $productId): float
    {
        $price = $db->fetchField(
            'SELECT unit_price FROM products
             WHERE id = ? AND item_type = \'product\' AND is_active = 1',
            [$productId]
        );
        if ($price === false) {
            throw new InvalidArgumentException('Un des produits sélectionnés n’est pas disponible.');
        }

        return (float) $price;
    }
}
