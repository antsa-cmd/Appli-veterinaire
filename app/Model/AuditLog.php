<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;

class AuditLog
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
    }

    public function record(?int $actorUserId, string $action, ?string $targetType = null, ?int $targetId = null): void
    {
        if ($actorUserId !== null && $this->db->fetchField(
            'SELECT id FROM users WHERE id = ?',
            [$actorUserId]
        ) === false) {
            $actorUserId = null;
        }

        $this->db->runQuery(
            'INSERT INTO audit_logs (actor_user_id, action, target_type, target_id)
             VALUES (?, ?, ?, ?)',
            [$actorUserId, $action, $targetType, $targetId]
        );
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function recent(int $limit = 200): array
    {
        return $this->db->fetchAll(
            'SELECT l.id, l.actor_user_id, l.action, l.target_type, l.target_id, l.created_at,
                    u.full_name AS actor_name, u.email AS actor_email
             FROM audit_logs l
             LEFT JOIN users u ON u.id = l.actor_user_id
             ORDER BY l.id DESC
             LIMIT ?',
            [$limit]
        );
    }
}
