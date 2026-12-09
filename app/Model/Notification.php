<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;

/**
 * @property int $id
 * @property int $user_id
 * @property int $appointment_id
 * @property string $type
 * @property string $message
 * @property int $is_read
 * @property string $created_at
 */
class Notification extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'notifications');
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listForUser(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT id, appointment_id, type, message, is_read, created_at
             FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC',
            [$userId]
        );
    }

    public function countUnreadForUser(int $userId): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
            [$userId]
        );
    }

    public function markReadForUser(int $notificationId, int $userId): void
    {
        $this->db->runQuery(
            'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?',
            [$notificationId, $userId]
        );
    }
}
