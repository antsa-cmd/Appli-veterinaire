<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\util\Collection;
use InvalidArgumentException;
use RuntimeException;

class AuthToken
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
    }

    public function issue(int $userId, string $purpose, int $validForHours): string
    {
        if (!in_array($purpose, ['email_verification', 'password_reset'], true) || $validForHours < 1) {
            throw new InvalidArgumentException('Invalid authentication token purpose or expiry.');
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = (new DateTimeImmutable())
            ->modify('+' . $validForHours . ' hours')
            ->format('Y-m-d H:i:s');
        $this->db->runQuery(
            'DELETE FROM auth_tokens WHERE user_id = ? AND purpose = ? AND consumed_at IS NULL',
            [$userId, $purpose]
        );
        $this->db->runQuery(
            'INSERT INTO auth_tokens (user_id, purpose, token_hash, expires_at)
             VALUES (?, ?, ?, ?)',
            [$userId, $purpose, hash('sha256', $token), $expiresAt]
        );

        return $token;
    }

    public function findValid(string $token, string $purpose): ?Collection
    {
        if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            return null;
        }

        return $this->db->fetchRow(
            'SELECT t.id AS token_id, t.user_id, ev.verified_at AS email_verified_at
             FROM auth_tokens t
             JOIN users u ON u.id = t.user_id
             LEFT JOIN email_verifications ev ON ev.user_id = u.id
             WHERE t.token_hash = ?
               AND t.purpose = ?
               AND t.consumed_at IS NULL
               AND t.expires_at > CURRENT_TIMESTAMP
               AND u.is_active = 1',
            [hash('sha256', $token), $purpose]
        );
    }

    public function completePasswordReset(string $token, string $passwordHash): ?int
    {
        return $this->db->transaction(function (SimplePdo $db) use ($token, $passwordHash): ?int {
            $tokenRow = $this->findValid($token, 'password_reset');
            if ($tokenRow === null) {
                return null;
            }

            $statement = $db->runQuery(
                'UPDATE auth_tokens SET consumed_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND consumed_at IS NULL AND expires_at > CURRENT_TIMESTAMP',
                [(int) $tokenRow['token_id']]
            );
            if ($statement->rowCount() !== 1) {
                return null;
            }

            $userId = (int) $tokenRow['user_id'];
            $updated = $db->runQuery(
                'UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND is_active = 1',
                [$passwordHash, $userId]
            );
            if ($updated->rowCount() !== 1) {
                throw new RuntimeException('Unable to update the password for the active account.');
            }

            return $userId;
        });
    }

    public function completeEmailVerification(string $token): ?int
    {
        return $this->db->transaction(function (SimplePdo $db) use ($token): ?int {
            $tokenRow = $this->findValid($token, 'email_verification');
            if ($tokenRow === null) {
                return null;
            }

            $statement = $db->runQuery(
                'UPDATE auth_tokens SET consumed_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND consumed_at IS NULL AND expires_at > CURRENT_TIMESTAMP',
                [(int) $tokenRow['token_id']]
            );
            if ($statement->rowCount() !== 1) {
                return null;
            }

            $userId = (int) $tokenRow['user_id'];
            $db->runQuery(
                'UPDATE email_verifications
                 SET verified_at = COALESCE(verified_at, CURRENT_TIMESTAMP)
                 WHERE user_id = ?',
                [$userId]
            );

            return $userId;
        });
    }
}
