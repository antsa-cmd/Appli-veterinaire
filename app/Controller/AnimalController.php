<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Animal;
use App\Model\AuditLog;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class AnimalController
{
    /** @var Engine */
    private $app;

    /** @var Animal */
    private $animals;

    /** @var AuditLog */
    private $auditLog;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->animals = new Animal($db);
        $this->auditLog = new AuditLog($db);
        $this->session = $session;
    }

    public function index(): void
    {
        $animals = [];
        foreach ($this->animals->listWithOwner() as $row) {
            $animal = $this->rowData($row);
            $animal['age_years'] = $this->ageYears(
                $animal['birth_date'] !== null ? (string) $animal['birth_date'] : null
            );
            $animals[] = $animal;
        }
        $authUser = $this->session->get('auth.user');
        $this->auditLog->record(
            is_array($authUser) && is_int($authUser['id'] ?? null) ? $authUser['id'] : null,
            'admin.animals.list.viewed',
            'animals'
        );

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
