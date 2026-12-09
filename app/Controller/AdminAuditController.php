<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class AdminAuditController
{
    /** @var Engine */
    private $app;

    /** @var AuditLog */
    private $auditLog;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->auditLog = new AuditLog($db);
        $this->session = $session;
    }

    public function index(): void
    {
        $actions = [
            'auth.registration' => 'Création de compte',
            'auth.login.succeeded' => 'Connexion réussie',
            'auth.login.failed' => 'Échec de connexion',
            'auth.login.unverified_rejected' => 'Connexion refusée : adresse non vérifiée',
            'auth.logout' => 'Déconnexion',
            'auth.password_reset.requested' => 'Demande de réinitialisation du mot de passe',
            'auth.password_reset.completed' => 'Mot de passe modifié',
            'auth.email_verification.completed' => 'Adresse e-mail vérifiée',
            'admin.customers.list.viewed' => 'Consultation de la liste des clients',
            'admin.customers.profile.viewed' => 'Consultation d’un dossier client',
            'admin.customers.account.linked' => 'Association d’un compte client',
            'admin.animals.list.viewed' => 'Consultation de la liste des animaux',
            'admin.appointments.list.viewed' => 'Consultation des rendez-vous',
            'admin.appointment.decided' => 'Décision sur un rendez-vous',
            'customer.appointment.cancelled' => 'Annulation d’un rendez-vous',
            'customer.appointment.created' => 'Création d’une demande de rendez-vous',
            'admin.audit_log.viewed' => 'Consultation du journal des actions',
        ];
        $entries = [];
        foreach ($this->auditLog->recent() as $row) {
            $entry = $row instanceof Collection ? $row->getData() : $row;
            $entry['action_label'] = $actions[(string) $entry['action']] ?? (string) $entry['action'];
            $entries[] = $entry;
        }

        $authUser = $this->session->get('auth.user');
        $this->auditLog->record(
            is_array($authUser) && is_int($authUser['id'] ?? null) ? $authUser['id'] : null,
            'admin.audit_log.viewed',
            'audit_log'
        );

        $this->app->render('admin/audit/index', [
            'entries' => $entries,
        ]);
    }
}
