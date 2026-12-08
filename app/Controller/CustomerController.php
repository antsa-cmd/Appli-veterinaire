<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class CustomerController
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

    public function index(): void
    {
        $customers = $this->db->fetchAll(
            'SELECT c.id, c.full_name, c.phone, c.email, c.address, u.email AS account_email
             FROM customers c
             LEFT JOIN customer_accounts ca ON ca.customer_id = c.id
             LEFT JOIN users u ON u.id = ca.user_id
             ORDER BY c.full_name ASC'
        );
        $unlinkedUsers = $this->db->fetchAll(
            'SELECT u.id, u.full_name, u.email
             FROM users u
             LEFT JOIN customer_accounts ca ON ca.user_id = u.id
             WHERE u.role = \'user\' AND u.is_active = 1 AND ca.user_id IS NULL
             ORDER BY u.full_name ASC'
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
        $customerRows = $this->db->fetchAll(
            'SELECT c.id, c.full_name, c.phone, c.email, c.address, c.notes,
                    c.created_at, c.updated_at, u.full_name AS account_name,
                    u.email AS account_email, u.is_active AS account_is_active
             FROM customers c
             LEFT JOIN customer_accounts ca ON ca.customer_id = c.id
             LEFT JOIN users u ON u.id = ca.user_id
             WHERE c.id = ?',
            [(int) $id]
        );
        if ($customerRows === []) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $customer = $this->rowData($customerRows[0]);
        $animalRows = $this->db->fetchAll(
            'SELECT id, name, species, breed, sex, birth_date, notes, created_at
             FROM animals WHERE customer_id = ? ORDER BY name ASC',
            [(int) $customer['id']]
        );
        $animals = [];
        foreach ($animalRows as $animalRow) {
            $animal = $this->rowData($animalRow);
            $animal['age_years'] = $this->ageYears(
                $animal['birth_date'] !== null ? (string) $animal['birth_date'] : null
            );
            $animals[] = $animal;
        }
        $appointmentRows = $this->db->fetchAll(
            'SELECT a.id,
                    COALESCE(animal.name, a.animal_name) AS animal_name,
                    COALESCE(animal.species, a.animal_species) AS animal_species,
                    a.requested_at,
                    CASE WHEN ac.appointment_id IS NOT NULL THEN \'cancelled\' ELSE a.status END AS status,
                    ac.cancelled_at, a.decision_reason, a.request_details, p.name AS service_name
             FROM appointments a
             JOIN products p ON p.id = a.service_id
             LEFT JOIN appointment_animals aa ON aa.appointment_id = a.id
             LEFT JOIN animals animal ON animal.id = aa.animal_id
             LEFT JOIN appointment_cancellations ac ON ac.appointment_id = a.id
             WHERE a.customer_id = ?
             ORDER BY a.requested_at DESC, a.id DESC',
            [(int) $customer['id']]
        );
        $appointments = [];
        foreach ($appointmentRows as $appointmentRow) {
            $appointment = $this->rowData($appointmentRow);
            $appointment['details'] = $this->appointmentDetails((string) $appointment['request_details']);
            $appointments[] = $appointment;
        }
        $orders = $this->db->fetchAll(
            'SELECT id, order_number, order_date, status, payment_status, total_amount
             FROM orders WHERE customer_id = ? ORDER BY order_date DESC, id DESC',
            [(int) $customer['id']]
        );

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

        $customer = $this->db->fetchAll(
            'SELECT id FROM customers WHERE id = ?',
            [$customerId]
        );
        $user = $this->db->fetchAll(
            'SELECT id FROM users WHERE id = ? AND role = \'user\' AND is_active = 1',
            [$userId]
        );
        $existingCustomerLink = $this->db->fetchField(
            'SELECT user_id FROM customer_accounts WHERE customer_id = ?',
            [$customerId]
        );
        $existingUserLink = $this->db->fetchField(
            'SELECT customer_id FROM customer_accounts WHERE user_id = ?',
            [$userId]
        );

        if ($customer === [] || $user === []) {
            $this->setFlash('Le client ou le compte choisi n’existe pas ou n’est pas actif.');
        } elseif ($existingCustomerLink !== false || $existingUserLink !== false) {
            $this->setFlash('Ce client ou ce compte est déjà lié à un autre compte client.');
        } else {
            $this->db->runQuery(
                'INSERT INTO customer_accounts (customer_id, user_id) VALUES (?, ?)',
                [$customerId, $userId]
            );
            $this->setFlash('Le compte utilisateur est maintenant lié au dossier client.');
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