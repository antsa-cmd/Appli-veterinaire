<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $customer_id
 * @property int $user_id
 * @property string|null $created_at
 */
class CustomerAccount extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'customer_accounts');
    }

    public function findCustomerIdForUser(int $userId): ?int
    {
        $customerId = $this->db->fetchField(
            'SELECT customer_id FROM customer_accounts WHERE user_id = ?',
            [$userId]
        );

        return $customerId === false ? null : (int) $customerId;
    }

    public function findUserIdForCustomer(int $customerId): ?int
    {
        $userId = $this->db->fetchField(
            'SELECT user_id FROM customer_accounts WHERE customer_id = ?',
            [$customerId]
        );

        return $userId === false ? null : (int) $userId;
    }

    /**
     * @return 'linked'|'customer_missing'|'user_missing'|'already_linked'
     */
    public function linkActiveUser(int $customerId, int $userId): string
    {
        return $this->db->transaction(function (SimplePdo $db) use ($customerId, $userId): string {
            if ($db->fetchField('SELECT id FROM customers WHERE id = ?', [$customerId]) === false) {
                return 'customer_missing';
            }

            if ($db->fetchField(
                'SELECT id FROM users WHERE id = ? AND role = \'user\' AND is_active = 1',
                [$userId]
            ) === false) {
                return 'user_missing';
            }

            if (
                $db->fetchField('SELECT user_id FROM customer_accounts WHERE customer_id = ?', [$customerId]) !== false
                || $db->fetchField('SELECT customer_id FROM customer_accounts WHERE user_id = ?', [$userId]) !== false
            ) {
                return 'already_linked';
            }

            $db->runQuery(
                'INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)',
                [$customerId, $userId]
            );

            return 'linked';
        });
    }
}
