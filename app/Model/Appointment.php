<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;
use RuntimeException;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $service_id
 * @property string $animal_name
 * @property string $animal_species
 * @property string $requested_at
 * @property string $request_details
 * @property string $status
 * @property string|null $decision_reason
 */
class Appointment extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'appointments');
    }

    public function createBooking(
        int $userId,
        string $userName,
        string $userEmail,
        ?int $customerId,
        ?int $animalId,
        int $animalAgeYears,
        string $phone,
        string $address,
        int $serviceId,
        string $animalName,
        string $animalSpecies,
        string $requestedAt,
        string $requestDetails
    ): int {
        return (int) $this->db->transaction(function (SimplePdo $db) use (
            $userId,
            $userName,
            $userEmail,
            $customerId,
            $animalId,
            $animalAgeYears,
            $phone,
            $address,
            $serviceId,
            $animalName,
            $animalSpecies,
            $requestedAt,
            $requestDetails
        ): int {
            if ($customerId === null) {
                $db->runQuery(
                    'INSERT INTO customers (full_name, phone, email, address) VALUES (?, ?, ?, ?)',
                    [$userName, $phone, $userEmail, $address !== '' ? $address : null]
                );
                $customerId = (int) $db->lastInsertId();
                $db->runQuery(
                    'INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)',
                    [$customerId, $userId]
                );
            }

            if ($animalId === null) {
                $birthDate = (new DateTimeImmutable('today'))
                    ->modify('-' . $animalAgeYears . ' years')
                    ->format('Y-m-d');
                $db->runQuery(
                    'INSERT INTO animals (customer_id, name, species, birth_date) VALUES (?, ?, ?, ?)',
                    [$customerId, $animalName, $animalSpecies, $birthDate]
                );
                $animalId = (int) $db->lastInsertId();
            } elseif ($db->fetchField(
                'SELECT id FROM animals WHERE id = ? AND customer_id = ?',
                [$animalId, $customerId]
            ) === false) {
                throw new RuntimeException('The selected animal is not owned by this customer.');
            }

            $db->runQuery(
                'INSERT INTO appointments
                    (customer_id, service_id, animal_name, animal_species, requested_at, request_details)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $customerId,
                    $serviceId,
                    $animalName,
                    $animalSpecies,
                    $requestedAt,
                    $requestDetails,
                ]
            );
            $appointmentId = (int) $db->lastInsertId();
            $db->runQuery(
                'INSERT INTO appointment_animals (appointment_id, animal_id) VALUES (?, ?)',
                [$appointmentId, $animalId]
            );

            return $appointmentId;
        });
    }

    public function countPendingForAdmin(): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM appointments a
             WHERE a.status = \'pending\'
               AND NOT EXISTS (
                   SELECT 1 FROM appointment_cancellations ac
                   WHERE ac.appointment_id = a.id
               )'
        );
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listForCustomer(int $customerId): array
    {
        return $this->findRows('WHERE a.customer_id = ?', [$customerId], false);
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listForCustomerProfile(int $customerId): array
    {
        return $this->db->fetchAll(
            'SELECT a.id,
                    COALESCE(animal.name, a.animal_name) AS animal_name,
                    COALESCE(animal.species, a.animal_species) AS animal_species,
                    a.requested_at,
                    CASE WHEN ac.appointment_id IS NOT NULL THEN \'cancelled\' ELSE a.status END AS status,
                    ac.cancelled_at, a.decision_reason, a.request_details, p.name AS service_name
             FROM appointments a
             JOIN products p ON p.id = a.service_id
             LEFT JOIN appointment_animals aa ON aa.appointment_id = a.id
             LEFT JOIN animals animal ON animal.id = aa.animal_id
             LEFT JOIN appointment_cancellations ac ON ac.appointment_id = a.id
             WHERE a.customer_id = ?
             ORDER BY a.requested_at DESC, a.id DESC',
            [$customerId]
        );
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listForAdmin(?string $date, string $status, ?int $serviceId, string $sort = 'newest'): array
    {
        $conditions = [];
        $params = [];

        if ($date !== null) {
            $conditions[] = 'DATE(a.requested_at) = ?';
            $params[] = $date;
        }

        if ($status === 'cancelled') {
            $conditions[] = 'ac.appointment_id IS NOT NULL';
        } elseif ($status !== '') {
            $conditions[] = 'ac.appointment_id IS NULL AND a.status = ?';
            $params[] = $status;
        }

        if ($serviceId !== null) {
            $conditions[] = 'p.id = ?';
            $params[] = $serviceId;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

        return $this->findRows($where, $params, true, $sort);
    }

    public function findForDecision(int $appointmentId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT a.id, a.customer_id, a.status, a.requested_at, p.name AS service_name,
                    ac.appointment_id AS cancellation_id
             FROM appointments a
             JOIN products p ON p.id = a.service_id
             LEFT JOIN appointment_cancellations ac ON ac.appointment_id = a.id
             WHERE a.id = ?',
            [$appointmentId]
        );
    }

    public function cancelForCustomer(int $appointmentId, int $userId, int $customerId): bool
    {
        return $this->db->transaction(function (SimplePdo $db) use (
            $appointmentId,
            $userId,
            $customerId
        ): bool {
            $statement = $db->runQuery(
                'INSERT INTO appointment_cancellations (appointment_id, user_id)
                 SELECT a.id, ?
                 FROM appointments a
                 WHERE a.id = ?
                   AND a.customer_id = ?
                   AND a.status = \'pending\'
                   AND NOT EXISTS (
                       SELECT 1 FROM appointment_cancellations ac
                       WHERE ac.appointment_id = a.id
                   )',
                [$userId, $appointmentId, $customerId]
            );

            return $statement->rowCount() === 1;
        });
    }

    public function decideAndNotify(
        int $appointmentId,
        string $status,
        ?string $reason,
        int $recipientId,
        string $message
    ): bool {
        return $this->db->transaction(function (SimplePdo $db) use (
            $appointmentId,
            $status,
            $reason,
            $recipientId,
            $message
        ): bool {
            $statement = $db->runQuery(
                'UPDATE appointments
                 SET status = ?, decision_reason = ?, updated_at = datetime(\'now\')
                 WHERE id = ?
                   AND status = \'pending\'
                   AND NOT EXISTS (
                       SELECT 1 FROM appointment_cancellations ac
                       WHERE ac.appointment_id = appointments.id
                   )',
                [$status, $status === 'rejected' ? $reason : null, $appointmentId]
            );
            if ($statement->rowCount() !== 1) {
                return false;
            }

            $db->runQuery(
                'INSERT INTO notifications (user_id, appointment_id, type, message)
                 VALUES (?, ?, ?, ?)',
                [$recipientId, $appointmentId, 'appointment_' . $status, $message]
            );

            return true;
        });
    }

    /**
     * @param array<int,mixed> $params
     * @return array<int,Collection|array<string,mixed>>
     */
    private function findRows(string $where, array $params, bool $adminList, string $sort = 'newest'): array
    {
        if ($adminList) {
            $order = $sort === 'oldest'
                ? ' ORDER BY a.created_at ASC, a.id ASC'
                : ' ORDER BY a.created_at DESC, a.id DESC';
        } else {
            $order = ' ORDER BY a.requested_at DESC, a.id DESC';
        }

        return $this->db->fetchAll(
            'SELECT a.id, a.animal_name, a.animal_species, a.requested_at, a.request_details,
                    CASE WHEN ac.appointment_id IS NOT NULL THEN \'cancelled\' ELSE a.status END AS status,
                    ac.cancelled_at, a.decision_reason, a.created_at, c.full_name AS customer_name,
                    c.phone AS customer_phone, c.email AS customer_email, p.name AS service_name
             FROM appointments a
             JOIN customers c ON c.id = a.customer_id
             JOIN products p ON p.id = a.service_id
             LEFT JOIN appointment_cancellations ac ON ac.appointment_id = a.id '
                . $where
                . $order,
            $params
        );
    }
}
