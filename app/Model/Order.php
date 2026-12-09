<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;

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
}
