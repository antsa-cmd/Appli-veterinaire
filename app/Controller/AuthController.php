<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\AuthToken;
use App\Model\User;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
{
    /** @var Engine */
    private $app;

    /** @var User */
    private $users;

    /** @var AuditLog */
    private $auditLog;

    /** @var AuthToken */
    private $tokens;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->users = new User($db);
        $this->auditLog = new AuditLog($db);
        $this->tokens = new AuthToken($db);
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
            $user = $this->users->findActiveByEmail($email);
        }

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $this->auditLog->record(
                $user !== null ? (int) $user['id'] : null,
                'auth.login.failed',
                $user !== null ? 'user' : null,
                $user !== null ? (int) $user['id'] : null
            );
            $this->renderLogin('Adresse e-mail ou mot de passe incorrect.', $email);
            return;
        }

        if (
            $this->config->get('auth.require_email_verification', false) === true
            && $user['email_verified_at'] === null
        ) {
            $this->auditLog->record((int) $user['id'], 'auth.login.unverified_rejected', 'user', (int) $user['id']);
            $this->renderLogin('Vérifie ton adresse e-mail avant de te connecter.', $email);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('auth.user', [
            'id' => (int) $user['id'],
            'full_name' => (string) $user['full_name'],
            'role' => (string) $user['role'],
        ]);
        $this->session->set('auth.csrf_token', bin2hex(random_bytes(32)));
        $this->auditLog->record((int) $user['id'], 'auth.login.succeeded', 'user', (int) $user['id']);

        $redirectAfterLogin = $this->session->get('auth.redirect_after_login');
        $this->session->delete('auth.redirect_after_login');
        if (
            is_string($redirectAfterLogin)
            && preg_match(
                '/\A(?:appointments\/new(?:\?service_id=[1-9][0-9]*)?|products\/[1-9][0-9]*|cart)\z/',
                $redirectAfterLogin
            ) === 1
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

        $authUser = $this->session->get('auth.user');
        $this->auditLog->record(
            is_array($authUser) && is_int($authUser['id'] ?? null) ? $authUser['id'] : null,
            'auth.logout',
            'user',
            is_array($authUser) && is_int($authUser['id'] ?? null) ? $authUser['id'] : null
        );
        $this->session->clear();
        $this->session->regenerate(true);
        $this->session->set('auth.flash', 'Vous continuez maintenant en tant que visiteur.');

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

        if ($this->users->emailExists($email)) {
            $this->renderRegister(
                ['email' => 'Cette adresse e-mail ne peut pas être utilisée.'],
                $fullName,
                $email
            );
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $userId = $this->users->createAccount($fullName, $email, $passwordHash);
        $this->tokens->issue($userId, 'email_verification', 24);
        $this->auditLog->record($userId, 'auth.registration', 'user', $userId);

        $this->session->set(
            'auth.flash',
            'Ton compte a été créé. L’envoi des liens de vérification par e-mail n’est pas encore activé.'
        );
        $this->app->redirect($this->config->baseUrl() . 'login');
    }

    public function forgotPasswordForm(): void
    {
        $this->app->render('auth/forgot-password', [
            'csrf_token' => $this->csrfToken(),
            'error' => '',
            'success' => '',
            'email' => '',
            'reset_url' => '',
        ]);
    }

    public function forgotPassword(): void
    {
        $data = $this->app->request()->data;
        $email = strtolower(trim((string) ($data->email ?? '')));
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->render('auth/forgot-password', [
                'csrf_token' => $this->csrfToken(),
                'error' => 'La session du formulaire a expiré. Réessaie.',
                'success' => '',
                'email' => $email,
                'reset_url' => '',
            ]);
            return;
        }

        $resetUrl = '';
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $user = $this->users->findActiveByEmail($email);
            if ($user !== null) {
                $token = $this->tokens->issue((int) $user['id'], 'password_reset', 1);
                if (strtolower($this->config->env()) === 'development') {
                    $resetUrl = $this->config->baseUrl()
                        . 'reset-password?token=' . rawurlencode($token);
                }
                $this->auditLog->record(
                    (int) $user['id'],
                    'auth.password_reset.requested',
                    'user',
                    (int) $user['id']
                );
            }
        }

        $isDevelopment = strtolower($this->config->env()) === 'development';
        $this->app->render('auth/forgot-password', [
            'csrf_token' => $this->csrfToken(),
            'error' => '',
            'success' => $isDevelopment
                ? 'Aucun e-mail n’a été envoyé. Pour un compte existant, le lien simulé apparaît ci-dessous.'
                : 'Si le compte existe, la demande a été enregistrée. L’envoi du lien par e-mail n’est pas encore activé; contacte la clinique pour obtenir de l’aide.',
            'email' => '',
            'reset_url' => $resetUrl,
        ]);
    }

    public function resetPasswordForm(): void
    {
        $query = $this->app->request()->query;
        $token = is_scalar($query->token ?? null) ? (string) $query->token : '';
        $valid = $this->tokens->findValid($token, 'password_reset') !== null;
        $this->app->render('auth/reset-password', [
            'csrf_token' => $this->csrfToken(),
            'token' => $token,
            'valid_token' => $valid,
            'errors' => [],
        ]);
    }

    public function resetPassword(): void
    {
        $data = $this->app->request()->data;
        $token = is_scalar($data->token ?? null) ? (string) $data->token : '';
        $tokenRow = $this->tokens->findValid($token, 'password_reset');
        $errors = [];
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->password_confirmation ?? '');

        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $errors['form'] = 'La session du formulaire a expiré. Réessaie.';
        } elseif ($tokenRow === null) {
            $errors['form'] = 'Ce lien est invalide ou a expiré. Recommence la demande.';
        } else {
            if (strlen($password) < 12) {
                $errors['password'] = 'Le mot de passe doit contenir au moins 12 caractères.';
            }
            if ($password !== $confirmation) {
                $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
            }
        }

        if ($errors !== [] || $tokenRow === null) {
            $this->app->render('auth/reset-password', [
                'csrf_token' => $this->csrfToken(),
                'token' => $token,
                'valid_token' => $tokenRow !== null,
                'errors' => $errors,
            ]);
            return;
        }

        $userId = $this->tokens->completePasswordReset(
            $token,
            password_hash($password, PASSWORD_DEFAULT)
        );
        if ($userId === null) {
            $this->app->render('auth/reset-password', [
                'csrf_token' => $this->csrfToken(),
                'token' => $token,
                'valid_token' => false,
                'errors' => ['form' => 'Ce lien est invalide ou a expiré. Recommence la demande.'],
            ]);
            return;
        }
        $this->auditLog->record($userId, 'auth.password_reset.completed', 'user', $userId);
        $this->session->set('auth.flash', 'Ton mot de passe a été modifié. Tu peux te connecter.');
        $this->app->redirect($this->config->baseUrl() . 'login');
    }

    public function verifyEmailForm(): void
    {
        $query = $this->app->request()->query;
        $token = is_scalar($query->token ?? null) ? (string) $query->token : '';
        $this->app->render('auth/verify-email', [
            'csrf_token' => $this->csrfToken(),
            'token' => $token,
            'valid_token' => $this->tokens->findValid($token, 'email_verification') !== null,
        ]);
    }

    public function verifyEmail(): void
    {
        $data = $this->app->request()->data;
        $token = is_scalar($data->token ?? null) ? (string) $data->token : '';
        $tokenRow = $this->tokens->findValid($token, 'email_verification');
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? '')) || $tokenRow === null) {
            $this->app->render('auth/verify-email', [
                'csrf_token' => $this->csrfToken(),
                'token' => $token,
                'valid_token' => false,
            ]);
            return;
        }

        $userId = $this->tokens->completeEmailVerification($token);
        if ($userId === null) {
            $this->app->render('auth/verify-email', [
                'csrf_token' => $this->csrfToken(),
                'token' => $token,
                'valid_token' => false,
            ]);
            return;
        }
        $this->auditLog->record($userId, 'auth.email_verification.completed', 'user', $userId);
        $this->session->set('auth.flash', 'Ton adresse e-mail a été vérifiée.');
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
