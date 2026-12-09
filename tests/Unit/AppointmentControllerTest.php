<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AppointmentController;
use App\Model\Appointment;
use App\Model\Notification;
use App\Utils\Config;
use App\Utils\SqliteDatabaseInitializer;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AppointmentControllerTest extends TestCase
{
    public function testNavigationBadgeCountsPendingAppointmentsAndUnreadNotifications(): void
    {
        $db = $this->createDatabase();
        $this->insertAppointment($db, 1, 'pending');
        $cancelledAppointmentId = $this->insertAppointment($db, 1, 'pending');
        $this->insertAppointment($db, 1, 'accepted');
        $db->runQuery(
            'INSERT INTO appointment_cancellations (appointment_id, user_id) VALUES (?, ?)',
            [$cancelledAppointmentId, 2]
        );
        $db->runQuery(
            'INSERT INTO notifications (user_id, appointment_id, type, message, is_read)
             VALUES (?, ?, ?, ?, ?), (?, ?, ?, ?, ?), (?, ?, ?, ?, ?)',
            [2, 1, 'appointment_accepted', 'Accepté', 0, 2, 2, 'appointment_rejected', 'Refusé', 1,
                3, 3, 'appointment_accepted', 'Autre client', 0]
        );

        self::assertSame(1, (new Appointment($db))->countPendingForAdmin());
        self::assertSame(1, (new Notification($db))->countUnreadForUser(2));
        self::assertSame(1, (new Notification($db))->countUnreadForUser(3));
    }

    public function testBookingCreatesCustomerLinkAndPendingAppointment(): void
    {
        $db = $this->createDatabase();
        $session = $this->userSession(2, 'user');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'service_id' => '4',
            'animal_name' => 'Milo',
            'animal_age' => '4',
            'animal_species' => 'Chien',
            'requested_at' => (new DateTimeImmutable('+2 days'))->format('Y-m-d\\TH:i'),
            'phone' => '034 12 345 67',
            'address' => 'Antananarivo',
            'reason' => 'Contrôle annuel',
            'symptoms' => '',
            'since_when' => '',
        ]);
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/appointments');

        (new AppointmentController($app, $db, $session, $this->config()))->create();

        $customerId = (int) $db->fetchField(
            'SELECT customer_id FROM customer_accounts WHERE user_id = ?',
            [2]
        );
        self::assertGreaterThan(0, $customerId);
        self::assertSame(
            1,
            (int) $db->fetchField('SELECT COUNT(*) FROM appointments WHERE customer_id = ?', [$customerId])
        );
        $animalId = (int) $db->fetchField('SELECT id FROM animals WHERE customer_id = ?', [$customerId]);
        self::assertGreaterThan(0, $animalId);
        self::assertSame(
            (new DateTimeImmutable('today'))->modify('-4 years')->format('Y-m-d'),
            (string) $db->fetchField('SELECT birth_date FROM animals WHERE id = ?', [$animalId])
        );
        self::assertSame(
            $animalId,
            (int) $db->fetchField('SELECT animal_id FROM appointment_animals WHERE appointment_id = ?', [1])
        );
        self::assertSame(
            'Milo',
            (string) $db->fetchField('SELECT animal_name FROM appointments WHERE customer_id = ?', [$customerId])
        );
        self::assertSame(
            'pending',
            (string) $db->fetchField('SELECT status FROM appointments WHERE customer_id = ?', [$customerId])
        );
        $details = json_decode(
            (string) $db->fetchField('SELECT request_details FROM appointments WHERE customer_id = ?', [$customerId]),
            true
        );
        self::assertSame('Contrôle annuel', $details['fields']['reason']);
    }

    public function testBookingReusesAnAnimalAlreadyOwnedByTheCustomer(): void
    {
        $db = $this->createDatabase();
        $db->runQuery('INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)', [1, 2]);
        $existingAnimalCount = (int) $db->fetchField('SELECT COUNT(*) FROM animals WHERE customer_id = ?', [1]);
        $session = $this->userSession(2, 'user');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'service_id' => '4',
            'animal_id' => '1',
            'animal_name' => '',
            'animal_age' => '',
            'animal_species' => '',
            'requested_at' => (new DateTimeImmutable('+2 days'))->format('Y-m-d\\TH:i'),
            'reason' => 'Contrôle annuel',
        ]);
        $app->expects($this->once())->method('redirect')->with('/appointments');

        (new AppointmentController($app, $db, $session, $this->config()))->create();

        self::assertSame(
            $existingAnimalCount,
            (int) $db->fetchField('SELECT COUNT(*) FROM animals WHERE customer_id = ?', [1])
        );
        self::assertSame(
            'Milo',
            (string) $db->fetchField('SELECT animal_name FROM appointments WHERE id = ?', [1])
        );
        self::assertSame(
            1,
            (int) $db->fetchField('SELECT animal_id FROM appointment_animals WHERE appointment_id = ?', [1])
        );
    }

    public function testBookingRejectsAnAnimalOwnedByAnotherCustomer(): void
    {
        $db = $this->createDatabase();
        $db->runQuery('INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)', [1, 2]);
        $db->runQuery(
            'INSERT INTO animals (customer_id, name, species, birth_date) VALUES (?, ?, ?, ?)',
            [2, 'Nala', 'Chat', '2020-01-01']
        );
        $foreignAnimalId = (int) $db->lastInsertId();
        $session = $this->userSession(2, 'user');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'service_id' => '4',
            'animal_id' => (string) $foreignAnimalId,
            'animal_name' => '',
            'animal_age' => '',
            'animal_species' => '',
            'requested_at' => (new DateTimeImmutable('+2 days'))->format('Y-m-d\\TH:i'),
            'reason' => 'Contrôle annuel',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with('appointments/new', $this->callback(static function (array $data): bool {
                return isset($data['errors']['animal_id']);
            }));
        $app->expects($this->never())->method('redirect');

        (new AppointmentController($app, $db, $session, $this->config()))->create();

        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM appointments'));
        self::assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM animals WHERE name = ?', ['Nala']));
    }

    public function testBookingRejectsInvalidCsrfToken(): void
    {
        $db = $this->createDatabase();
        $session = $this->userSession(2, 'user');
        $app = $this->createApp(['csrf_token' => 'wrong-token']);
        $app->expects($this->once())->method('halt')->with(
            403,
            'Jeton de sécurité invalide. Recharge la page et réessaie.'
        );
        $app->expects($this->never())->method('redirect');

        (new AppointmentController($app, $db, $session, $this->config()))->create();

        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM appointments'));
    }

    public function testSelectingVaccinationShowsVaccinationSpecificFields(): void
    {
        $db = $this->createDatabase();
        $session = $this->userSession(2, 'user');
        $app = $this->createApp([], ['service_id' => '5']);
        $app->expects($this->once())
            ->method('render')
            ->with('appointments/new', $this->callback(static function (array $data): bool {
                $fieldNames = array_column($data['fields'], 'name');
                $vaccineField = null;
                foreach ($data['fields'] as $field) {
                    if ($field['name'] === 'vaccine_requested') {
                        $vaccineField = $field;
                        break;
                    }
                }
                return $data['service'] instanceof \App\Model\Product
                    && in_array('vaccine_requested', $fieldNames, true)
                    && in_array('last_vaccination_date', $fieldNames, true)
                    && $vaccineField !== null
                    && $vaccineField['type'] === 'select'
                    && in_array('Vaccin antirabique', $vaccineField['options'], true);
            }));
        $app->expects($this->never())->method('redirect');

        (new AppointmentController($app, $db, $session, $this->config()))->newForm();
    }

    public function testAdminRejectionRequiresReasonAndCreatesNotification(): void
    {
        $db = $this->createDatabase();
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
                (new DateTimeImmutable('+2 days'))->format('Y-m-d H:i:s'),
                '{"fields":{"reason":"Contrôle"},"message":""}',
            ]
        );
        $session = $this->userSession(1, 'admin');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'status' => 'rejected',
            'decision_reason' => 'Créneau indisponible',
        ]);
        $app->expects($this->once())->method('redirect')->with('/admin/appointments');

        (new AppointmentController($app, $db, $session, $this->config()))->decide(1);

        self::assertSame(
            'rejected',
            (string) $db->fetchField('SELECT status FROM appointments WHERE id = ?', [1])
        );
        self::assertSame(
            1,
            (int) $db->fetchField('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [2])
        );
        self::assertStringContainsString(
            'Créneau indisponible',
            (string) $db->fetchField('SELECT message FROM notifications WHERE user_id = ?', [2])
        );
    }

    public function testAdminCannotRejectWithoutReason(): void
    {
        $db = $this->createDatabase();
        $db->runQuery(
            'INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)',
            [1, 2]
        );
        $db->runQuery(
            'INSERT INTO appointments
                (customer_id, service_id, animal_name, animal_species, requested_at, request_details)
             VALUES (?, ?, ?, ?, ?, ?)',
            [1, 4, 'Milo', 'Chien', '2027-01-01 10:00:00', '{"fields":{},"message":""}']
        );
        $session = $this->userSession(1, 'admin');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'status' => 'rejected',
            'decision_reason' => '  ',
        ]);
        $app->expects($this->once())->method('redirect')->with('/admin/appointments');

        (new AppointmentController($app, $db, $session, $this->config()))->decide(1);

        self::assertSame(
            'pending',
            (string) $db->fetchField('SELECT status FROM appointments WHERE id = ?', [1])
        );
        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM notifications'));
    }

    public function testAdminAppointmentListFiltersByDateStatusAndService(): void
    {
        $db = $this->createDatabase();
        $date = (new DateTimeImmutable('+5 days'))->format('Y-m-d');
        $insertAppointment = static function (
            int $serviceId,
            string $requestedAt,
            string $status
        ) use ($db): int {
            $db->runQuery(
                'INSERT INTO appointments
                    (customer_id, service_id, animal_name, animal_species, requested_at, request_details,
                     status, decision_reason)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    1,
                    $serviceId,
                    'Milo',
                    'Chien',
                    $requestedAt,
                    '{"fields":{"reason":"Contrôle"},"message":""}',
                    $status,
                    $status === 'rejected' ? 'Créneau indisponible' : null,
                ]
            );

            return (int) $db->lastInsertId();
        };

        $pendingId = $insertAppointment(4, $date . ' 09:00:00', 'pending');
        $insertAppointment(5, $date . ' 10:00:00', 'accepted');
        $insertAppointment(4, $date . ' 11:00:00', 'rejected');
        $insertAppointment(4, $date . ' 12:00:00', 'pending');
        $insertAppointment(4, (new DateTimeImmutable('+6 days'))->format('Y-m-d') . ' 09:00:00', 'pending');
        $db->runQuery(
            'INSERT INTO appointment_cancellations (appointment_id, user_id) VALUES (?, ?)',
            [$pendingId, 2]
        );

        $session = $this->userSession(1, 'admin');
        foreach ([
            ['status' => 'accepted', 'service_id' => '5'],
            ['status' => 'rejected', 'service_id' => '4'],
        ] as $filter) {
            $query = ['date' => $date] + $filter;
            $app = $this->createApp([], $query);
            $app->expects($this->once())
                ->method('render')
                ->with('admin/appointments/index', $this->callback(
                    static function (array $data) use ($date, $filter): bool {
                        return count($data['appointments']) === 1
                            && $data['appointments'][0]['status'] === $filter['status']
                            && $data['filters']['date'] === $date
                            && $data['filters']['status'] === $filter['status']
                            && $data['filters']['service_id'] === $filter['service_id']
                            && $data['filters_applied'] === true;
                    }
                ));

            (new AppointmentController($app, $db, $session, $this->config()))->adminIndex();
        }

        $pendingApp = $this->createApp([], [
            'date' => $date,
            'status' => 'pending',
            'service_id' => '4',
        ]);
        $pendingApp->expects($this->once())
            ->method('render')
            ->with('admin/appointments/index', $this->callback(static function (array $data) use ($date): bool {
                return count($data['appointments']) === 1
                    && $data['appointments'][0]['status'] === 'pending'
                    && $data['filters']['date'] === $date
                    && $data['filters']['service_id'] === '4';
            }));

        (new AppointmentController($pendingApp, $db, $session, $this->config()))->adminIndex();
    }

    public function testAdminAppointmentListSortsByReceptionDate(): void
    {
        $db = $this->createDatabase();
        $insert = static function (string $createdAt) use ($db): int {
            $db->runQuery(
                'INSERT INTO appointments
                    (customer_id, service_id, animal_name, animal_species, requested_at, request_details, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    1,
                    4,
                    'Milo',
                    'Chien',
                    '2027-01-10 10:00:00',
                    '{"fields":{"reason":"Contrôle"},"message":""}',
                    $createdAt,
                ]
            );

            return (int) $db->lastInsertId();
        };

        $oldestId = $insert('2026-01-01 10:00:00');
        $newestId = $insert('2026-01-03 10:00:00');
        $session = $this->userSession(1, 'admin');

        $newestApp = $this->createApp([], []);
        $newestApp->expects($this->once())
            ->method('render')
            ->with('admin/appointments/index', $this->callback(
                static function (array $data) use ($newestId): bool {
                    return $data['appointments'][0]['id'] === $newestId
                        && $data['filters']['sort'] === 'newest';
                }
            ));
        (new AppointmentController($newestApp, $db, $session, $this->config()))->adminIndex();

        $oldestApp = $this->createApp([], ['sort' => 'oldest']);
        $oldestApp->expects($this->once())
            ->method('render')
            ->with('admin/appointments/index', $this->callback(
                static function (array $data) use ($oldestId): bool {
                    return $data['appointments'][0]['id'] === $oldestId
                        && $data['filters']['sort'] === 'oldest';
                }
            ));
        (new AppointmentController($oldestApp, $db, $session, $this->config()))->adminIndex();
    }

    public function testClientCanCancelOwnPendingAppointment(): void
    {
        $db = $this->createDatabase();
        $db->runQuery('INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)', [1, 2]);
        $appointmentId = $this->insertAppointment($db, 1, 'pending');
        $session = $this->userSession(2, 'user');
        $app = $this->createApp(['csrf_token' => 'valid-token']);
        $app->expects($this->once())->method('redirect')->with('/appointments');

        (new AppointmentController($app, $db, $session, $this->config()))->cancel($appointmentId);

        self::assertSame(
            2,
            (int) $db->fetchField(
                'SELECT user_id FROM appointment_cancellations WHERE appointment_id = ?',
                [$appointmentId]
            )
        );
    }

    public function testClientCannotCancelAnotherClientsAppointment(): void
    {
        $db = $this->createDatabase();
        $db->runQuery('INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)', [2, 2]);
        $appointmentId = $this->insertAppointment($db, 1, 'pending');
        $session = $this->userSession(2, 'user');
        $app = $this->createApp(['csrf_token' => 'valid-token']);
        $app->expects($this->once())->method('redirect')->with('/appointments');

        (new AppointmentController($app, $db, $session, $this->config()))->cancel($appointmentId);

        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM appointment_cancellations'));
    }

    public function testClientCannotCancelAnAcceptedAppointment(): void
    {
        $db = $this->createDatabase();
        $db->runQuery('INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)', [1, 2]);
        $appointmentId = $this->insertAppointment($db, 1, 'accepted');
        $session = $this->userSession(2, 'user');
        $app = $this->createApp(['csrf_token' => 'valid-token']);
        $app->expects($this->once())->method('redirect')->with('/appointments');

        (new AppointmentController($app, $db, $session, $this->config()))->cancel($appointmentId);

        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM appointment_cancellations'));
    }

    public function testAdminCannotDecideAClientCancelledAppointment(): void
    {
        $db = $this->createDatabase();
        $db->runQuery('INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)', [1, 2]);
        $appointmentId = $this->insertAppointment($db, 1, 'pending');
        $db->runQuery(
            'INSERT INTO appointment_cancellations (appointment_id, user_id) VALUES (?, ?)',
            [$appointmentId, 2]
        );
        $session = $this->userSession(1, 'admin');
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'status' => 'accepted',
        ]);
        $app->expects($this->once())->method('redirect')->with('/admin/appointments');

        (new AppointmentController($app, $db, $session, $this->config()))->decide($appointmentId);

        self::assertSame(
            'pending',
            (string) $db->fetchField('SELECT status FROM appointments WHERE id = ?', [$appointmentId])
        );
        self::assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM notifications'));
    }

    public function testAppointmentListDisplaysCancelledState(): void
    {
        $db = $this->createDatabase();
        $db->runQuery('INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)', [1, 2]);
        $appointmentId = $this->insertAppointment($db, 1, 'pending');
        $db->runQuery(
            'INSERT INTO appointment_cancellations (appointment_id, user_id) VALUES (?, ?)',
            [$appointmentId, 2]
        );
        $session = $this->userSession(2, 'user');
        $app = $this->createApp([]);
        $app->expects($this->once())
            ->method('render')
            ->with('appointments/index', $this->callback(static function (array $data): bool {
                return count($data['appointments']) === 1
                    && $data['appointments'][0]['status'] === 'cancelled'
                    && $data['appointments'][0]['cancelled_at'] !== '';
            }));

        (new AppointmentController($app, $db, $session, $this->config()))->index();
    }

    /**
     * @param array<string,string> $requestData
     * @param array<string,string> $queryData
     * @return Engine&MockObject
     */
    private function createApp(array $requestData, array $queryData = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt'])
            ->getMock();
        $request = new Request();
        $request->data = new Collection($requestData);
        $request->query = new Collection($queryData);
        $app->method('request')->willReturn($request);

        return $app;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);

        return $db;
    }

    private function insertAppointment(SimplePdo $db, int $customerId, string $status): int
    {
        $db->runQuery(
            'INSERT INTO appointments
                (customer_id, service_id, animal_name, animal_species, requested_at, request_details, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $customerId,
                4,
                'Milo',
                'Chien',
                (new DateTimeImmutable('+2 days'))->format('Y-m-d H:i:s'),
                '{"fields":{"reason":"Contrôle"},"message":""}',
                $status,
            ]
        );

        return (int) $db->lastInsertId();
    }

    private function userSession(int $userId, string $role): Session
    {
        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', ['id' => $userId, 'role' => $role]);
        $session->set('auth.csrf_token', 'valid-token');

        return $session;
    }

    private function config(): Config
    {
        return new Config(['app' => ['base_url' => '/']]);
    }
}
