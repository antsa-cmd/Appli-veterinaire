<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;

/**
 * @property int $id
 * @property string $full_name
 * @property string $email
 * @property string $password_hash
 * @property string $role
 * @property int $is_active
 */
class User extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'users');
    }

    public function findActiveByEmail(string $email): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT u.id, u.full_name, u.email, u.password_hash, u.role,
                    ev.verified_at AS email_verified_at
             FROM users u
             LEFT JOIN email_verifications ev ON ev.user_id = u.id
             WHERE u.email = ? AND u.is_active = 1',
            [$email]
        );
    }

    public function findActiveById(int $userId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT id, full_name, email FROM users WHERE id = ? AND is_active = 1',
            [$userId]
        );
    }

    public function emailExists(string $email): bool
    {
        return $this->db->fetchField(
            'SELECT id FROM users WHERE email = ?',
            [$email]
        ) !== false;
    }

    public function createAccount(string $fullName, string $email, string $passwordHash): int
    {
        return (int) $this->db->transaction(function (SimplePdo $db) use (
            $fullName,
            $email,
            $passwordHash
        ): int {
            $db->runQuery(
                'INSERT INTO users (full_name, email, password_hash, role, is_active)
                 VALUES (?, ?, ?, ?, 1)',
                [$fullName, $email, $passwordHash, 'user']
            );
            $userId = (int) $db->lastInsertId();
            $db->runQuery(
                'INSERT INTO email_verifications (user_id, verified_at) VALUES (?, NULL)',
                [$userId]
            );

            return $userId;
        });
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listUnlinkedCustomerAccounts(): array
    {
        return $this->db->fetchAll(
            'SELECT u.id, u.full_name, u.email
             FROM users u
             LEFT JOIN customer_accounts ca ON ca.user_id = u.id
             WHERE u.role = \'user\' AND u.is_active = 1 AND ca.user_id IS NULL
             ORDER BY u.full_name ASC'
        );
    }
}
