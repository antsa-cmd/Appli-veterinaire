<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Product;
use App\Utils\Config;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use RuntimeException;

class AppointmentController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->config = $config;
    }

    public function newForm(): void
    {
        $query = $this->app->request()->query;
        $serviceId = (int) ($query->service_id ?? 0);
        $returnTo = 'appointments/new';
        if ($serviceId > 0) {
            $returnTo .= '?service_id=' . $serviceId;
        }

        $user = $this->authenticatedUser($returnTo);
        if ($user === null) {
            return;
        }

        $service = $serviceId > 0 ? $this->findActiveService($serviceId) : null;

        $this->renderNewForm($user, $service, [], []);
    }

    public function create(): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken($this->input($data, 'csrf_token'))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $serviceId = (int) $this->input($data, 'service_id');
        $service = $serviceId > 0 ? $this->findActiveService($serviceId) : null;
        $errors = [];
        if ($service === null) {
            $errors['service_id'] = 'Choisis un service proposé par la clinique.';
        }

        $linkedCustomerId = $this->linkedCustomerId((int) $user['id']);
        $animalIdInput = $this->input($data, 'animal_id');
        $animalId = null;
        $animalAgeInput = $this->input($data, 'animal_age');
        $animalAgeYears = 0;
        $animalName = $this->input($data, 'animal_name');
        $animalSpecies = $this->input($data, 'animal_species');
        $animalSpeciesOptions = $this->animalSpeciesOptions();

        if ($animalIdInput !== '') {
            $existingAnimalId = (int) $animalIdInput;
            $existingAnimalRows = $linkedCustomerId !== null && $existingAnimalId > 0
                ? $this->db->fetchAll(
                    'SELECT id, name, species FROM animals WHERE id = ? AND customer_id = ?',
                    [$existingAnimalId, $linkedCustomerId]
                )
                : [];
            if ($existingAnimalRows === []) {
                $errors['animal_id'] = 'Choisis un animal de ton dossier client ou saisis un nouvel animal.';
            } else {
                $existingAnimal = $this->rowData($existingAnimalRows[0]);
                $animalId = (int) $existingAnimal['id'];
                $animalName = (string) $existingAnimal['name'];
                $animalSpecies = (string) $existingAnimal['species'];
            }
        }

        if ($animalId === null) {
            if ($animalName === '' || strlen($animalName) > 100) {
                $errors['animal_name'] = 'Saisis le nom de ton animal (100 caractères maximum).';
            }
            $validatedAge = filter_var(
                $animalAgeInput,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0, 'max_range' => 100]]
            );
            if ($validatedAge === false) {
                $errors['animal_age'] = 'Saisis un âge entier entre 0 et 100 ans.';
            } else {
                $animalAgeYears = (int) $validatedAge;
            }
            if (!in_array($animalSpecies, $animalSpeciesOptions, true)) {
                $errors['animal_species'] = 'Choisis un type d’animal dans la liste.';
            }
        }

        $requestedAtInput = $this->input($data, 'requested_at');
        $requestedAt = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $requestedAtInput);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $requestedAt === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || ($requestedAt !== false && $requestedAt->format('Y-m-d\\TH:i') !== $requestedAtInput)
            || ($requestedAt !== false && $requestedAt <= new DateTimeImmutable())
        ) {
            $errors['requested_at'] = 'Choisis une date et une heure futures valides.';
        }

        $phone = $this->input($data, 'phone');
        $address = $this->input($data, 'address');
        if ($linkedCustomerId === null) {
            if ($phone === '' || strlen($phone) > 40) {
                $errors['phone'] = 'Saisis un numéro de téléphone (40 caractères maximum).';
            }
            if (strlen($address) > 255) {
                $errors['address'] = 'L’adresse ne peut pas dépasser 255 caractères.';
            }
        }

        $formFields = $service !== null
            ? $this->serviceFields($this->serviceType((string) $service->name))
            : [];
        $details = [];
        foreach ($formFields as $field) {
            $value = $this->input($data, $field['name']);
            if ($field['required'] && $value === '') {
                $errors['details_' . $field['name']] = 'Ce champ est obligatoire.';
            }
            if (strlen($value) > 1000) {
                $errors['details_' . $field['name']] = 'Ce champ ne peut pas dépasser 1 000 caractères.';
            }
            if ($field['type'] === 'date' && $value !== '' && !$this->isValidDate($value)) {
                $errors['details_' . $field['name']] = 'Saisis une date valide.';
            }
            $details[$field['name']] = $value;
        }

        $generalMessage = $this->input($data, 'message');
        if (strlen($generalMessage) > 2000) {
            $errors['message'] = 'Le message ne peut pas dépasser 2 000 caractères.';
        }

        $values = [
            'animal_id' => $animalIdInput,
            'animal_name' => $animalName,
            'animal_age' => $animalAgeInput,
            'animal_species' => $animalSpecies,
            'requested_at' => $requestedAtInput,
            'phone' => $phone,
            'address' => $address,
            'message' => $generalMessage,
        ] + $details;

        if ($errors !== [] || $service === null || $requestedAt === false) {
            $this->renderNewForm($user, $service, $values, $errors);
            return;
        }

        $encodedDetails = json_encode(
            ['fields' => $details, 'message' => $generalMessage],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
        if (!is_string($encodedDetails)) {
            throw new RuntimeException('Impossible d’encoder les informations du rendez-vous.');
        }

        $this->db->transaction(function (SimplePdo $db) use (
            $user,
            $linkedCustomerId,
            $animalId,
            $animalAgeYears,
            $phone,
            $address,
            $serviceId,
            $animalName,
            $animalSpecies,
            $requestedAt,
            $encodedDetails
        ): void {
            $customerId = $linkedCustomerId;
            if ($customerId === null) {
                $db->runQuery(
                    'INSERT INTO customers (full_name, phone, email, address) VALUES (?, ?, ?, ?)',
                    [$user['full_name'], $phone, $user['email'], $address !== '' ? $address : null]
                );
                $customerId = (int) $db->lastInsertId();
                $db->runQuery(
                    'INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)',
                    [$customerId, $user['id']]
                );
            }

            if ($animalId === null) {
                $birthDate = (new DateTimeImmutable('today'))
                    ->modify('-' . $animalAgeYears . ' years')
                    ->format('Y-m-d');
                $db->runQuery(
                    'INSERT INTO animals (customer_id, name, species, birth_date) VALUES (?, ?, ?, ?)',
                    [$customerId, $animalName, $animalSpecies, $birthDate]
                );
                $animalId = (int) $db->lastInsertId();
            }

            $db->runQuery(
                'INSERT INTO appointments
                    (customer_id, service_id, animal_name, animal_species, requested_at, request_details)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $customerId,
                    $serviceId,
                    $animalName,
                    $animalSpecies,
                    $requestedAt->format('Y-m-d H:i:s'),
                    $encodedDetails,
                ]
            );
            $appointmentId = (int) $db->lastInsertId();
            $db->runQuery(
                'INSERT INTO appointment_animals (appointment_id, animal_id) VALUES (?, ?)',
                [$appointmentId, $animalId]
            );
        });

        $this->setAppointmentFlash(
            'Ta demande de rendez-vous a été envoyée. Tu peux suivre son état depuis cette page.'
        );
        $this->app->redirect($this->config->baseUrl() . 'appointments');
    }

    public function index(): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $customerId = $this->linkedCustomerId((int) $user['id']);
        $appointments = $customerId === null
            ? []
            : $this->appointmentRows(
                'WHERE a.customer_id = ?',
                [$customerId]
            );

        $flash = (string) $this->session->get('appointments.flash', '');
        $flashIsError = (bool) $this->session->get('appointments.flash_error', false);
        $this->session->delete('appointments.flash');
        $this->session->delete('appointments.flash_error');
        $this->app->render('appointments/index', [
            'appointments' => $appointments,
            'success' => $flash,
            'flash_error' => $flashIsError,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function cancel($id): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken($this->input($data, 'csrf_token'))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $customerId = $this->linkedCustomerId((int) $user['id']);
        if ($customerId === null) {
            $this->setAppointmentFlash('Aucun dossier client n’est associé à ce compte.');
            $this->app->redirect($this->config->baseUrl() . 'appointments');
            return;
        }

        $cancelled = $this->db->transaction(function (SimplePdo $db) use ($id, $user, $customerId): bool {
            $statement = $db->runQuery(
                'INSERT INTO appointment_cancellations (appointment_id, user_id)
                 SELECT a.id, ?
                 FROM appointments a
                 WHERE a.id = ?
                   AND a.customer_id = ?
                   AND a.status = \'pending\'
                   AND NOT EXISTS (
                       SELECT 1 FROM appointment_cancellations ac
                       WHERE ac.appointment_id = a.id
                   )',
                [$user['id'], (int) $id, $customerId]
            );

            return $statement->rowCount() === 1;
        });

        $this->setAppointmentFlash(
            $cancelled
                ? 'La demande de rendez-vous a été annulée.'
                : 'Seules tes demandes encore en attente peuvent être annulées.',
            !$cancelled
        );
        $this->app->redirect($this->config->baseUrl() . 'appointments');
    }

    public function notifications(): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $notifications = $this->db->fetchAll(
            'SELECT id, appointment_id, type, message, is_read, created_at
             FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC',
            [$user['id']]
        );
        $this->app->render('appointments/notifications', [
            'notifications' => $notifications,
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function markNotificationRead($id): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken($this->input($data, 'csrf_token'))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $this->db->runQuery(
            'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?',
            [(int) $id, $user['id']]
        );
        $this->app->redirect($this->config->baseUrl() . 'notifications');
    }

    public function adminIndex(): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $query = $this->app->request()->query;
        $date = $this->input($query, 'date');
        $status = $this->input($query, 'status');
        $serviceIdInput = $this->input($query, 'service_id');
        $filterErrors = [];
        $conditions = [];
        $params = [];
        $statusOptions = [
            'pending' => 'En attente',
            'accepted' => 'Traité',
            'rejected' => 'Refusé',
            'cancelled' => 'Annulé par le client',
        ];

        if ($date !== '') {
            if ($this->isValidDate($date)) {
                $conditions[] = 'DATE(a.requested_at) = ?';
                $params[] = $date;
            } else {
                $filterErrors['date'] = 'Choisis une date valide.';
            }
        }

        if ($status !== '') {
            if (!array_key_exists($status, $statusOptions)) {
                $filterErrors['status'] = 'Choisis un statut valide.';
                $status = '';
            } elseif ($status === 'cancelled') {
                $conditions[] = 'ac.appointment_id IS NOT NULL';
            } else {
                $conditions[] = 'ac.appointment_id IS NULL AND a.status = ?';
                $params[] = $status;
            }
        }

        $serviceOptions = [];
        foreach ($this->db->fetchAll(
            'SELECT id, name FROM products WHERE item_type = \'service\' ORDER BY name ASC'
        ) as $serviceRow) {
            $service = $this->rowData($serviceRow);
            $serviceOptions[] = [
                'id' => (int) $service['id'],
                'name' => (string) $service['name'],
            ];
        }

        if ($serviceIdInput !== '') {
            $serviceId = filter_var(
                $serviceIdInput,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $serviceIds = array_column($serviceOptions, 'id');
            if ($serviceId === false || !in_array((int) $serviceId, $serviceIds, true)) {
                $filterErrors['service_id'] = 'Choisis un type de service valide.';
                $serviceIdInput = '';
            } else {
                $conditions[] = 'p.id = ?';
                $params[] = (int) $serviceId;
            }
        }

        $appointments = $this->appointmentRows(
            $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions),
            $params,
            true
        );
        $flash = (string) $this->session->get('admin.appointments.flash', '');
        $this->session->delete('admin.appointments.flash');

        $this->app->render('admin/appointments/index', [
            'appointments' => $appointments,
            'filters' => [
                'date' => $date,
                'status' => $status,
                'service_id' => $serviceIdInput,
            ],
            'filter_errors' => $filterErrors,
            'status_options' => $statusOptions,
            'service_options' => $serviceOptions,
            'filters_applied' => $date !== ''
                || $status !== ''
                || $serviceIdInput !== ''
                || $filterErrors !== [],
            'csrf_token' => $this->csrfToken(),
            'success' => $flash,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function decide($id): void
    {
        $user = $this->authenticatedUser();
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken($this->input($data, 'csrf_token'))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $appointmentId = (int) $id;
        $status = $this->input($data, 'status');
        $reason = $this->input($data, 'decision_reason');
        if (!in_array($status, ['accepted', 'rejected'], true)) {
            $this->setAdminFlash('La décision choisie est invalide.');
            $this->app->redirect($this->config->baseUrl() . 'admin/appointments');
            return;
        }
        if ($status === 'rejected' && (trim($reason) === '' || strlen($reason) > 1000)) {
            $this->setAdminFlash('Un motif de refus est obligatoire (1 000 caractères maximum).');
            $this->app->redirect($this->config->baseUrl() . 'admin/appointments');
            return;
        }

        $appointmentRows = $this->db->fetchAll(
            'SELECT a.id, a.customer_id, a.status, a.requested_at, p.name AS service_name,
                    ac.appointment_id AS cancellation_id
             FROM appointments a
             JOIN products p ON p.id = a.service_id
             LEFT JOIN appointment_cancellations ac ON ac.appointment_id = a.id
             WHERE a.id = ?',
            [$appointmentId]
        );
        if ($appointmentRows === []) {
            $this->app->halt(404, 'Rendez-vous introuvable.');
            return;
        }
        $appointment = $this->rowData($appointmentRows[0]);
        if ((string) $appointment['status'] !== 'pending' || $appointment['cancellation_id'] !== null) {
            $this->setAdminFlash('Cette demande a déjà été traitée.');
            $this->app->redirect($this->config->baseUrl() . 'admin/appointments');
            return;
        }

        $recipientId = $this->db->fetchField(
            'SELECT user_id FROM customer_accounts WHERE customer_id = ?',
            [(int) $appointment['customer_id']]
        );
        if ($recipientId === false) {
            $this->setAdminFlash('Aucun compte utilisateur n’est lié à ce client pour recevoir la notification.');
            $this->app->redirect($this->config->baseUrl() . 'admin/appointments');
            return;
        }

        $message = $status === 'accepted'
            ? 'Ta demande de rendez-vous pour « ' . (string) $appointment['service_name'] . ' » a été acceptée.'
            : 'Ta demande de rendez-vous pour « ' . (string) $appointment['service_name']
                . ' » a été refusée. Motif : ' . $reason;
        $updated = $this->db->transaction(function (SimplePdo $db) use (
            $appointmentId,
            $status,
            $reason,
            $recipientId,
            $message
        ): bool {
            $statement = $db->runQuery(
                'UPDATE appointments
                 SET status = ?, decision_reason = ?, updated_at = datetime(\'now\')
                 WHERE id = ?
                   AND status = \'pending\'
                   AND NOT EXISTS (
                       SELECT 1 FROM appointment_cancellations ac
                       WHERE ac.appointment_id = appointments.id
                   )',
                [$status, $status === 'rejected' ? $reason : null, $appointmentId]
            );
            if ($statement->rowCount() !== 1) {
                return false;
            }

            $db->runQuery(
                'INSERT INTO notifications (user_id, appointment_id, type, message)
                 VALUES (?, ?, ?, ?)',
                [$recipientId, $appointmentId, 'appointment_' . $status, $message]
            );

            return true;
        });

        $this->setAdminFlash(
            $updated
                ? 'La demande a été traitée et le client a été notifié.'
                : 'Cette demande a déjà été traitée.'
        );
        $this->app->redirect($this->config->baseUrl() . 'admin/appointments');
    }

    /**
     * @param array<string,mixed> $user
     * @param array<string,mixed> $values
     * @param array<string,string> $errors
     */
    private function renderNewForm(array $user, ?Product $service, array $values, array $errors): void
    {
        $services = (new Product($this->db))
            ->activeServices()
            ->orderByColumn('name', 'ASC')
            ->findAll();

        $customerRows = $this->db->fetchAll(
            'SELECT c.id, c.full_name, c.phone, c.email, c.address
             FROM customer_accounts ca
             JOIN customers c ON c.id = ca.customer_id
             WHERE ca.user_id = ?',
            [$user['id']]
        );
        $customer = $customerRows === [] ? null : $this->rowData($customerRows[0]);
        $animals = [];
        if ($customer !== null) {
            $animalRows = $this->db->fetchAll(
                'SELECT id, name, species, birth_date
                 FROM animals WHERE customer_id = ? ORDER BY name ASC',
                [(int) $customer['id']]
            );
            foreach ($animalRows as $animalRow) {
                $animal = $this->rowData($animalRow);
                $animal['age_years'] = $this->ageYears(
                    $animal['birth_date'] !== null ? (string) $animal['birth_date'] : null
                );
                $animals[] = $animal;
            }
        }

        $fields = [];
        if ($service !== null) {
            $fields = $this->serviceFields($this->serviceType((string) $service->name));
            foreach ($fields as &$field) {
                $field['value'] = $values[$field['name']] ?? '';
                $field['error'] = $errors['details_' . $field['name']] ?? '';
            }
            unset($field);
        }

        $minimumTime = (new DateTimeImmutable('+1 hour'))->format('Y-m-d\\TH:i');
        $this->app->render('appointments/new', [
            'services' => $services,
            'service' => $service,
            'fields' => $fields,
            'errors' => $errors,
            'values' => $values,
            'customer' => $customer,
            'animals' => $animals,
            'animal_species_options' => $this->animalSpeciesOptions(),
            'user' => $user,
            'csrf_token' => $this->csrfToken(),
            'minimum_time' => $minimumTime,
        ]);
    }

    /** @return array<string,mixed>|null */
    private function authenticatedUser(string $redirectAfterLogin = ''): ?array
    {
        $authUser = $this->session->get('auth.user');
        $userId = is_array($authUser) ? ($authUser['id'] ?? null) : null;
        if (!is_int($userId) || $userId < 1) {
            $this->session->set('auth.flash', 'Connecte-toi pour prendre et suivre un rendez-vous.');
            if ($redirectAfterLogin !== '') {
                $this->session->set('auth.redirect_after_login', $redirectAfterLogin);
            }
            $this->app->redirect($this->config->baseUrl() . 'login');
            return null;
        }

        $users = $this->db->fetchAll(
            'SELECT id, full_name, email FROM users WHERE id = ? AND is_active = 1',
            [$userId]
        );
        if ($users === []) {
            $this->session->clear();
            $this->session->regenerate(true);
            $this->app->redirect($this->config->baseUrl() . 'login');
            return null;
        }

        $row = $this->rowData($users[0]);
        return [
            'id' => (int) $row['id'],
            'full_name' => (string) $row['full_name'],
            'email' => (string) $row['email'],
        ];
    }

    private function findActiveService(int $serviceId): ?Product
    {
        $service = new Product($this->db);
        $service->activeServices()->eq('id', $serviceId)->find();

        return $service->isHydrated() ? $service : null;
    }

    private function linkedCustomerId(int $userId): ?int
    {
        $customerId = $this->db->fetchField(
            'SELECT customer_id FROM customer_accounts WHERE user_id = ?',
            [$userId]
        );

        return $customerId === false ? null : (int) $customerId;
    }

    /**
     * @param array<int,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    private function appointmentRows(string $where, array $params, bool $pendingFirst = false): array
    {
        $order = $pendingFirst
            ? ' ORDER BY CASE
                    WHEN ac.appointment_id IS NULL AND a.status = \'pending\' THEN 0
                    WHEN ac.appointment_id IS NOT NULL THEN 2
                    ELSE 1
                END, a.requested_at ASC, a.id ASC'
            : ' ORDER BY a.requested_at DESC, a.id DESC';
        $rows = $this->db->fetchAll(
            'SELECT a.id, a.animal_name, a.animal_species, a.requested_at, a.request_details,
                    CASE WHEN ac.appointment_id IS NOT NULL THEN \'cancelled\' ELSE a.status END AS status,
                    ac.cancelled_at, a.decision_reason, a.created_at, c.full_name AS customer_name,
                    c.phone AS customer_phone, c.email AS customer_email, p.name AS service_name
             FROM appointments a
             JOIN customers c ON c.id = a.customer_id
             JOIN products p ON p.id = a.service_id '
                . 'LEFT JOIN appointment_cancellations ac ON ac.appointment_id = a.id '
                . $where
                . $order,
            $params
        );

        $appointments = [];
        foreach ($rows as $row) {
            $row = $this->rowData($row);
            $decoded = json_decode((string) $row['request_details'], true);
            $values = is_array($decoded) && isset($decoded['fields']) && is_array($decoded['fields'])
                ? $decoded['fields']
                : [];
            $fieldLabels = [];
            foreach ($this->serviceFields($this->serviceType((string) $row['service_name'])) as $field) {
                $fieldLabels[$field['name']] = $field['label'];
            }

            $details = [];
            foreach ($values as $key => $value) {
                if (is_string($value) && trim($value) !== '') {
                    $details[] = [
                        'label' => $fieldLabels[$key] ?? 'Précision',
                        'value' => $value,
                    ];
                }
            }
            if (is_array($decoded) && isset($decoded['message']) && is_string($decoded['message'])
                && trim($decoded['message']) !== '') {
                $details[] = ['label' => 'Message', 'value' => $decoded['message']];
            }

            $appointments[] = [
                'id' => (int) $row['id'],
                'animal_name' => (string) $row['animal_name'],
                'animal_species' => (string) $row['animal_species'],
                'requested_at' => (string) $row['requested_at'],
                'status' => (string) $row['status'],
                'cancelled_at' => $row['cancelled_at'] !== null ? (string) $row['cancelled_at'] : '',
                'decision_reason' => $row['decision_reason'] !== null ? (string) $row['decision_reason'] : '',
                'created_at' => (string) $row['created_at'],
                'customer_name' => (string) $row['customer_name'],
                'customer_phone' => $row['customer_phone'] !== null ? (string) $row['customer_phone'] : '',
                'customer_email' => $row['customer_email'] !== null ? (string) $row['customer_email'] : '',
                'service_name' => (string) $row['service_name'],
                'details' => $details,
            ];
        }

        return $appointments;
    }

    /**
     * @return array<int,array{name:string,label:string,type:string,required:bool}>
     */
    private function serviceFields(string $type): array
    {
        switch ($type) {
            case 'vaccination':
                return [
                    ['name' => 'vaccine_requested', 'label' => 'Vaccin souhaité', 'type' => 'text', 'required' => true],
                    ['name' => 'last_vaccination_date', 'label' => 'Date du dernier vaccin, si connue', 'type' => 'date', 'required' => false],
                ];
            case 'grooming':
                return [
                    ['name' => 'coat_size', 'label' => 'Taille et type de pelage', 'type' => 'textarea', 'required' => true],
                    ['name' => 'special_needs', 'label' => 'Besoins particuliers', 'type' => 'textarea', 'required' => false],
                ];
            case 'nutrition':
                return [
                    ['name' => 'current_diet', 'label' => 'Alimentation actuelle', 'type' => 'textarea', 'required' => true],
                    ['name' => 'nutrition_concern', 'label' => 'Votre préoccupation', 'type' => 'textarea', 'required' => true],
                ];
            case 'consultation':
                return [
                    ['name' => 'reason', 'label' => 'Motif de la consultation', 'type' => 'textarea', 'required' => true],
                    ['name' => 'symptoms', 'label' => 'Symptômes observés', 'type' => 'textarea', 'required' => false],
                    ['name' => 'since_when', 'label' => 'Depuis quand ?', 'type' => 'text', 'required' => false],
                ];
            default:
                return [
                    ['name' => 'reason', 'label' => 'Décrivez votre besoin', 'type' => 'textarea', 'required' => true],
                ];
        }
    }

    private function serviceType(string $serviceName): string
    {
        $name = strtolower($serviceName);
        if (strpos($name, 'vaccin') !== false) {
            return 'vaccination';
        }
        if (strpos($name, 'toilettage') !== false || strpos($name, 'hygiene') !== false) {
            return 'grooming';
        }
        if (strpos($name, 'nutrition') !== false || strpos($name, 'aliment') !== false) {
            return 'nutrition';
        }
        if (strpos($name, 'consult') !== false) {
            return 'consultation';
        }

        return 'other';
    }

    /**
     * @return array<int,string>
     */
    private function animalSpeciesOptions(): array
    {
        return ['Chien', 'Chat', 'Lapin', 'Oiseau', 'Rongeur', 'Reptile', 'Autre'];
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

    private function isValidDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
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

    /**
     * @param Collection|array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function rowData($row): array
    {
        return $row instanceof Collection ? $row->getData() : $row;
    }

    private function setAdminFlash(string $message): void
    {
        $this->session->set('admin.appointments.flash', $message);
    }

    private function setAppointmentFlash(string $message, bool $isError = false): void
    {
        $this->session->set('appointments.flash', $message);
        $this->session->set('appointments.flash_error', $isError);
    }
}
