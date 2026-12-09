<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;

/**
 * @property int $id
 * @property string $full_name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $notes
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class Customer extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'customers');
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listWithAccountEmail(): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.full_name, c.phone, c.email, c.address, u.email AS account_email
             FROM customers c
             LEFT JOIN customer_accounts ca ON ca.customer_id = c.id
             LEFT JOIN users u ON u.id = ca.user_id
             ORDER BY c.full_name ASC'
        );
    }

    public function findAdminDetails(int $customerId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT c.id, c.full_name, c.phone, c.email, c.address, c.notes,
                    c.created_at, c.updated_at, u.full_name AS account_name,
                    u.email AS account_email, u.is_active AS account_is_active
             FROM customers c
             LEFT JOIN customer_accounts ca ON ca.customer_id = c.id
             LEFT JOIN users u ON u.id = ca.user_id
             WHERE c.id = ?',
            [$customerId]
        );
    }

    public function findForAppointmentUser(int $userId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT c.id, c.full_name, c.phone, c.email, c.address
             FROM customer_accounts ca
             JOIN customers c ON c.id = ca.customer_id
             WHERE ca.user_id = ?',
            [$userId]
        );
    }
}