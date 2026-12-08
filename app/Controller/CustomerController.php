<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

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
}