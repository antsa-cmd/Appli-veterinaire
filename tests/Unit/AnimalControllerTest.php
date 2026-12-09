<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AnimalController;
use App\Utils\SqliteDatabaseInitializer;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AnimalControllerTest extends TestCase
{
    public function testAnimalListIncludesItsCustomerOwnerAndAge(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $birthDate = (new \DateTimeImmutable('today'))->modify('-3 years')->format('Y-m-d');
        $db->runQuery(
            'INSERT INTO animals (customer_id, name, species, birth_date) VALUES (?, ?, ?, ?)',
            [1, 'Loki', 'Chien', $birthDate]
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('admin/animals/index', $this->callback(static function (array $data): bool {
                foreach ($data['animals'] as $animal) {
                    if ($animal['name'] === 'Loki') {
                        return $animal['owner_name'] === 'Razanajatovo Hery'
                            && (int) $animal['customer_id'] === 1
                            && $animal['age_years'] === 3;
                    }
                }

                return false;
            }));

        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', ['id' => 1, 'role' => 'admin']);
        (new AnimalController($app, $db, $session))->index();
    }
}
