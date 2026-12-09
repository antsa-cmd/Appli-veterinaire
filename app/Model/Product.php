<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id
 * @property int|null $category_id
 * @property string $name
 * @property string|null $description
 * @property string $item_type
 * @property string|null $sku
 * @property float $unit_price
 * @property int|null $stock_quantity
 * @property int $is_active
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $target_animals
 * @property int|null $duration_minutes
 * @property string|null $process_details
 * @property string|null $care_advice
 */
class Product extends ActiveRecord
{
    /** @var SimplePdo */
    private $db;

    /**
     * @param SimplePdo $databaseConnection
     */
    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'products');
    }

    public function activeServices(): self
    {
        $this->eq('item_type', 'service');
        $this->eq('is_active', 1);

        return $this;
    }

    public function findActiveServiceById(int $serviceId): ?self
    {
        $service = new self($this->db);
        $service->activeServices()->eq('id', $serviceId)->find();

        return $service->isHydrated() ? $service : null;
    }

    /**
     * @return array<int,Product>
     */
    public function listActiveServices(): array
    {
        $services = (new self($this->db))
            ->activeServices()
            ->orderByColumn('name', 'ASC')
            ->findAll();
        /** @var array<int,Product> $services */
        return $services;
    }

    /**
     * @return array<int,Product>
     */
    public function listServices(): array
    {
        $services = (new self($this->db))
            ->eq('item_type', 'service')
            ->orderByColumn('name', 'ASC')
            ->findAll();
        /** @var array<int,Product> $services */
        return $services;
    }
}