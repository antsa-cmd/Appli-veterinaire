<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AdminMiddleware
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

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        $authUser = $this->session->get('auth.user');
        $userId = is_array($authUser) ? ($authUser['id'] ?? null) : null;

        if (!is_int($userId) || $userId < 1) {
            $this->app->redirect($this->config->baseUrl() . 'login');
            return;
        }

        $user = $this->db->fetchRow(
            'SELECT role, is_active FROM users WHERE id = ?',
            [$userId]
        );

        if ($user === null || (int) $user['is_active'] !== 1) {
            $this->session->clear();
            $this->session->regenerate(true);
            $this->app->redirect($this->config->baseUrl() . 'login');
            return;
        }

        if ((string) $user['role'] !== 'admin') {
            $this->app->halt(403, 'Accès réservé aux administrateurs.');
        }
    }
}
