<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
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

    public function loginForm(): void
    {
        $this->renderLogin();
    }

    public function registerForm(): void
    {
        $this->renderRegister();
    }

    public function login(): void
    {
        $data = $this->app->request()->data;
        $email = strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');

        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->renderLogin('La session du formulaire a expiré. Réessaie. ', $email);
            return;
        }

        $user = null;
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $user = $this->db->fetchRow(
                'SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? AND is_active = 1',
                [$email]
            );
        }

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $this->renderLogin('Adresse e-mail ou mot de passe incorrect.', $email);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('auth.user', [
            'id' => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'role' => (string) $user['role'],
        ]);
        $this->session->set('auth.csrf_token', bin2hex(random_bytes(32)));

        $redirectAfterLogin = $this->session->get('auth.redirect_after_login');
        $this->session->delete('auth.redirect_after_login');
        if (
            is_string($redirectAfterLogin)
            && preg_match('/\Aappointments\/new(?:\?service_id=[1-9][0-9]*)?\z/', $redirectAfterLogin) === 1
        ) {
            $this->app->redirect($this->config->baseUrl() . $redirectAfterLogin);
            return;
        }

        $this->app->redirect($this->config->baseUrl());
    }

    public function logout(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $this->session->clear();
        $this->session->regenerate(true);

        $this->app->redirect($this->config->baseUrl());
    }

    public function register(): void
    {
        $data = $this->app->request()->data;
        $fullName = trim((string) ($data->full_name ?? ''));
        $email = strtolower(trim((string) ($data->email ?? '')));
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirmation ?? '');

        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->renderRegister(
                ['form' => 'La session du formulaire a expiré. Réessaie.'],
                $fullName,
                $email
            );
            return;
        }

        $errors = [];
        if ($fullName === '' || strlen($fullName) > 160) {
            $errors['full_name'] = 'Saisis ton nom (160 caractères maximum).';
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisis une adresse e-mail valide.';
        }
        if (strlen($password) < 12) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 12 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->renderRegister($errors, $fullName, $email);
            return;
        }

        $existingUser = $this->db->fetchRow('SELECT id FROM users WHERE email = ?', [$email]);
        if ($existingUser !== null) {
            $this->renderRegister(
                ['email' => 'Cette adresse e-mail ne peut pas être utilisée.'],
                $fullName,
                $email
            );
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $this->db->runQuery(
            'INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)',
            [$fullName, $email, $passwordHash, 'user']
        );

        $this->session->set('auth.flash', 'Ton compte a été créé. Tu peux maintenant te connecter.');
        $this->app->redirect($this->config->baseUrl() . 'login');
    }

    private function renderLogin(string $error = '', string $email = ''): void
    {
        $success = (string) $this->session->get('auth.flash', '');
        $this->session->delete('auth.flash');

        $this->app->render('auth/login', [
            'csrf_token' => $this->csrfToken(),
            'error' => $error,
            'success' => $success,
            'email' => $email,
        ]);
    }

    /**
     * @param array<string,string> $errors
     */
    private function renderRegister(array $errors = [], string $fullName = '', string $email = ''): void
    {
        $this->app->render('auth/register', [
            'csrf_token' => $this->csrfToken(),
            'errors' => $errors,
            'full_name' => $fullName,
            'email' => $email,
        ]);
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
}