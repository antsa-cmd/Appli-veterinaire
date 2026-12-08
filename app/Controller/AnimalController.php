<?php

declare(strict_types=1);

namespace App\Controller;

use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\util\Collection;

class AnimalController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $rows = $this->db->fetchAll(
            'SELECT a.id, a.name, a.species, a.breed, a.birth_date, a.sex,
                    c.id AS customer_id, c.full_name AS owner_name,
                    c.phone AS owner_phone, c.email AS owner_email
             FROM animals a
             JOIN customers c ON c.id = a.customer_id
             ORDER BY c.full_name ASC, a.name ASC'
        );

        $animals = [];
        foreach ($rows as $row) {
            $animal = $this->rowData($row);
            $animal['age_years'] = $this->ageYears(
                $animal['birth_date'] !== null ? (string) $animal['birth_date'] : null
            );
            $animals[] = $animal;
        }

        $this->app->render('admin/animals/index', [
            'animals' => $animals,
        ]);
    }

    /**
     * @param Collection|array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function rowData($row): array
    {
        return $row instanceof Collection ? $row->getData() : $row;
    }

    private function ageYears(?string $birthDate): ?int
    {
        if ($birthDate === null || $birthDate === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $birthDate
        ) {
            return null;
        }

        return (int) $date->diff(new DateTimeImmutable('today'))->y;
    }
}
