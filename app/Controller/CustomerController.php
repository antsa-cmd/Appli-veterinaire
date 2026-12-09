<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Animal;
use App\Model\Appointment;
use App\Model\AuditLog;
use App\Model\Customer;
use App\Model\CustomerAccount;
use App\Model\Order;
use App\Model\User;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class CustomerController
{
    /** @var Engine */
    private $app;

    /** @var Animal */
    private $animals;

    /** @var AuditLog */
    private $auditLog;

    /** @var Appointment */
    private $appointments;

    /** @var Customer */
    private $customers;

    /** @var CustomerAccount */
    private $customerAccounts;

    /** @var Order */
    private $orders;

    /** @var User */
    private $users;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->animals = new Animal($db);
        $this->auditLog = new AuditLog($db);
        $this->appointments = new Appointment($db);
        $this->customers = new Customer($db);
        $this->customerAccounts = new CustomerAccount($db);
        $this->orders = new Order($db);
        $this->users = new User($db);
        $this->session = $session;
        $this->config = $config;
    }

    public function index(): void
    {
        $customers = $this->customers->listWithAccountEmail();
        $unlinkedUsers = $this->users->listUnlinkedCustomerAccounts();
        $authUser = $this->session->get('auth.user');
        $this->auditLog->record(
            is_array($authUser) && is_int($authUser['id'] ?? null) ? $authUser['id'] : null,
            'admin.customers.list.viewed',
            'customers'
        );

        $flash = (string) $this->session->get('admin.customers.flash', '');
        $this->session->delete('admin.customers.flash');

        $this->app->render('admin/customers/index', [
            'customers' => $customers,
            'unlinked_users' => $unlinkedUsers,
            'csrf_token' => $this->csrfToken(),
            'success' => $flash,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $customerRow = $this->customers->findAdminDetails((int) $id);
        if ($customerRow === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $authUser = $this->session->get('auth.user');
        $this->auditLog->record(
            is_array($authUser) && is_int($authUser['id'] ?? null) ? $authUser['id'] : null,
            'admin.customers.profile.viewed',
            'customer',
            (int) $id
        );

        $customer = $this->rowData($customerRow);
        $animals = [];
        foreach ($this->animals->listForCustomer((int) $customer['id']) as $animalRow) {
            $animal = $this->rowData($animalRow);
            $animal['age_years'] = $this->ageYears(
                $animal['birth_date'] !== null ? (string) $animal['birth_date'] : null
            );
            $animals[] = $animal;
        }
        $appointments = [];
        foreach ($this->appointments->listForCustomerProfile((int) $customer['id']) as $appointmentRow) {
            $appointment = $this->rowData($appointmentRow);
            $appointment['details'] = $this->appointmentDetails((string) $appointment['request_details']);
            $appointments[] = $appointment;
        }
        $orders = $this->orders->listForCustomer((int) $customer['id']);

        $this->app->render('admin/customers/show', [
            'customer' => $customer,
            'animals' => $animals,
            'appointments' => $appointments,
            'orders' => $orders,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function linkAccount($id): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken($this->input($data, 'csrf_token'))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $customerId = (int) $id;
        $userId = (int) $this->input($data, 'user_id');
        if ($customerId < 1 || $userId < 1) {
            $this->setFlash('Choisis un client et un compte valides.');
            $this->app->redirect($this->config->baseUrl() . 'admin/customers');
            return;
        }

        $linkResult = $this->customerAccounts->linkActiveUser($customerId, $userId);
        switch ($linkResult) {
            case 'customer_missing':
            case 'user_missing':
                $this->setFlash('Le client ou le compte choisi n’existe pas ou n’est pas actif.');
                break;
            case 'already_linked':
                $this->setFlash('Ce client ou ce compte est déjà lié à un autre compte client.');
                break;
            case 'linked':
                $this->setFlash('Le compte utilisateur est maintenant lié au dossier client.');
                $authUser = $this->session->get('auth.user');
                $this->auditLog->record(
                    is_array($authUser) && is_int($authUser['id'] ?? null) ? $authUser['id'] : null,
                    'admin.customers.account.linked',
                    'customer',
                    $customerId
                );
                break;
        }

        $this->app->redirect($this->config->baseUrl() . 'admin/customers');
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('auth.csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('auth.csrf_token', $token);
        }

        return $token;
    }

    private function isValidCsrfToken(string $submittedToken): bool
    {
        $storedToken = $this->session->get('auth.csrf_token');

        return is_string($storedToken)
            && $storedToken !== ''
            && $submittedToken !== ''
            && hash_equals($storedToken, $submittedToken);
    }

    /**
     * @param object $data
     */
    private function input($data, string $key): string
    {
        $value = $data->{$key} ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function setFlash(string $message): void
    {
        $this->session->set('admin.customers.flash', $message);
    }

    /**
     * @param Collection|array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function rowData($row): array
    {
        return $row instanceof Collection ? $row->getData() : $row;
    }

    /**
     * @return array<int,array{label:string,value:string}>
     */
    private function appointmentDetails(string $json): array
    {
        $decoded = json_decode($json, true);
        $values = is_array($decoded) && isset($decoded['fields']) && is_array($decoded['fields'])
            ? $decoded['fields']
            : [];
        $labels = [
            'reason' => 'Motif de consultation',
            'symptoms' => 'Symptômes observés',
            'since_when' => 'Depuis quand',
            'vaccine_requested' => 'Vaccin souhaité',
            'last_vaccination_date' => 'Dernière vaccination',
            'coat_size' => 'Taille et type de pelage',
            'special_needs' => 'Besoins particuliers',
            'current_diet' => 'Alimentation actuelle',
            'nutrition_concern' => 'Préoccupation nutritionnelle',
        ];

        $details = [];
        foreach ($values as $key => $value) {
            if (is_scalar($value) && trim((string) $value) !== '') {
                $details[] = [
                    'label' => $labels[$key] ?? ucfirst(str_replace('_', ' ', (string) $key)),
                    'value' => (string) $value,
                ];
            }
        }
        if (is_array($decoded) && isset($decoded['message']) && is_string($decoded['message'])
            && trim($decoded['message']) !== '') {
            $details[] = ['label' => 'Message complémentaire', 'value' => $decoded['message']];
        }

        return $details;
    }

    private function ageYears(?string $birthDate): ?int
    {
        if ($birthDate === null || $birthDate === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
        $errors = \DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $birthDate
        ) {
            return null;
        }

        return (int) $date->diff(new \DateTimeImmutable('today'))->y;
    }
}