<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use flight\util\Collection;

/**
 * @property int $id
 * @property int $customer_id
 * @property string $name
 * @property string $species
 * @property string|null $breed
 * @property string|null $sex
 * @property string|null $birth_date
 * @property string|null $notes
 */
class Animal extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'animals');
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listWithOwner(): array
    {
        return $this->db->fetchAll(
            'SELECT a.id, a.name, a.species, a.breed, a.birth_date, a.sex,
                    c.id AS customer_id, c.full_name AS owner_name,
                    c.phone AS owner_phone, c.email AS owner_email
             FROM animals a
             JOIN customers c ON c.id = a.customer_id
             ORDER BY c.full_name ASC, a.name ASC'
        );
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listForCustomer(int $customerId): array
    {
        return $this->db->fetchAll(
            'SELECT id, name, species, breed, sex, birth_date, notes, created_at
             FROM animals WHERE customer_id = ? ORDER BY name ASC',
            [$customerId]
        );
    }

    /**
     * @return array<int,Collection|array<string,mixed>>
     */
    public function listForAppointmentForm(int $customerId): array
    {
        return $this->db->fetchAll(
            'SELECT id, name, species, birth_date
             FROM animals WHERE customer_id = ? ORDER BY name ASC',
            [$customerId]
        );
    }

    public function findOwnedByCustomer(int $animalId, int $customerId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT id, name, species FROM animals WHERE id = ? AND customer_id = ?',
            [$animalId, $customerId]
        );
    }
}
