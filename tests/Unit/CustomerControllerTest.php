<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CustomerController;
use App\Utils\Config;
use App\Utils\SqliteDatabaseInitializer;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CustomerControllerTest extends TestCase
{
    public function testCustomerDetailIncludesPersonalDataAnimalsAppointmentsAndOrders(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $db->runQuery(
            'INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)',
            [1, 2]
        );
        $db->runQuery(
            'INSERT INTO appointments
                (customer_id, service_id, animal_name, animal_species, requested_at, request_details)
             VALUES (?, ?, ?, ?, ?, ?)',
            [
                1,
                4,
                'Milo',
                'Chien',
                '2027-01-01 10:00:00',
                '{"fields":{"reason":"Contrôle annuel"},"message":"Appeler avant"}',
            ]
        );
        $appointmentId = (int) $db->lastInsertId();
        $db->runQuery(
            'INSERT INTO appointment_animals (appointment_id, animal_id) VALUES (?, ?)',
            [$appointmentId, 1]
        );
        $db->runQuery(
            'INSERT INTO appointment_cancellations (appointment_id, user_id) VALUES (?, ?)',
            [$appointmentId, 2]
        );
        $birthDate = (new \DateTimeImmutable('today'))->modify('-3 years')->format('Y-m-d');
        $db->runQuery(
            'INSERT INTO animals (customer_id, name, species, birth_date) VALUES (?, ?, ?, ?)',
            [1, 'Nala', 'Chat', $birthDate]
        );

        $app = $this->createApp([]);
        $app->expects($this->once())
            ->method('render')
            ->with('admin/customers/show', $this->callback(static function (array $data): bool {
                $hasAnimalAge = false;
                foreach ($data['animals'] as $animal) {
                    if ($animal['name'] === 'Nala' && $animal['age_years'] === 3) {
                        $hasAnimalAge = true;
                    }
                }

                return $data['customer']['full_name'] === 'Razanajatovo Hery'
                    && $data['customer']['phone'] === '034 12 345 67'
                    && $data['customer']['account_email'] === 'employe@vetcare.test'
                    && count($data['animals']) === 3
                    && $hasAnimalAge
                    && count($data['appointments']) === 1
                    && $data['appointments'][0]['status'] === 'cancelled'
                    && $data['appointments'][0]['animal_name'] === 'Milo'
                    && $data['appointments'][0]['details'][0]['value'] === 'Contrôle annuel'
                    && count($data['orders']) === 1;
            }));

        (new CustomerController(
            $app,
            $db,
            new Session(['test_mode' => true]),
            new Config(['app' => ['base_url' => '/']])
        ))->show(1);
    }

    public function testCustomerDetailReturns404ForUnknownCustomer(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        $app = $this->createApp([]);
        $app->expects($this->once())->method('halt')->with(404, 'Client introuvable.');
        $app->expects($this->never())->method('render');

        (new CustomerController(
            $app,
            $db,
            new Session(['test_mode' => true]),
            new Config(['app' => ['base_url' => '/']])
        ))->show(999);
    }

    public function testAdminCanLinkAnExistingCustomerToAnActiveUserAccount(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);

        $session = new Session(['test_mode' => true]);
        $session->set('auth.csrf_token', 'valid-token');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'user_id' => '2',
        ]);
        $app->expects($this->once())->method('redirect')->with('/admin/customers');

        (new CustomerController($app, $db, $session, new Config(['app' => ['base_url' => '/']])))
            ->linkAccount(1);

        self::assertSame(
            1,
            (int) $db->fetchField(
                'SELECT COUNT(*) FROM customer_accounts WHERE customer_id = ? AND user_id = ?',
                [1, 2]
            )
        );
    }

    /**
     * @param array<string,string> $requestData
     * @return Engine&MockObject
     */
    private function createApp(array $requestData): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection($requestData);
        $app->method('request')->willReturn($request);

        return $app;
    }
}
