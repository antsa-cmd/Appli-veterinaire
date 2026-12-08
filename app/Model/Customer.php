<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property string $full_name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $notes
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class Customer extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO / SimplePdo compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'customers');
    }
}