<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customer;
use flight\database\SimplePdo;
use flight\Engine;

class CustomerController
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
        $customers = (new Customer($this->db))
            ->orderByColumn('full_name', 'ASC')
            ->findAll();

        $this->app->render('admin/customers/index', [
            'customers' => $customers,
        ]);
    }
}