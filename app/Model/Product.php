<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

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
    /**
     * @param mixed $databaseConnection PDO / SimplePdo compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'products');
    }

    public function activeServices(): self
    {
        return $this
            ->eq('item_type', 'service')
            ->eq('is_active', 1);
    }
}