<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Product;
use flight\database\SimplePdo;
use flight\Engine;

class ServiceController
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
        $services = (new Product($this->db))
            ->activeServices()
            ->orderByColumn('name', 'ASC')
            ->findAll();

        $this->app->render('services/index', [
            'services' => $services,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $service = (new Product($this->db))
            ->activeServices()
            ->eq('id', (int) $id)
            ->find();

        if (!$service->isHydrated()) {
            $this->app->halt(404, 'Service introuvable.');
            return;
        }

        $this->app->render('services/show', [
            'service' => $service,
        ]);
    }
}