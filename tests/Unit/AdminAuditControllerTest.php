<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminAuditController;
use App\Model\AuditLog;
use App\Utils\SqliteDatabaseInitializer;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AdminAuditControllerTest extends TestCase
{
    public function testAuditPageShowsRecentEventsAndRecordsItsConsultation(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        SqliteDatabaseInitializer::initialize($db, dirname(__DIR__, 2), true);
        (new AuditLog($db))->record(1, 'auth.logout', 'user', 1);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $app->expects($this->once())
            ->method('render')
            ->with('admin/audit/index', $this->callback(static function (array $data): bool {
                return $data['entries'][0]['action'] === 'auth.logout'
                    && $data['entries'][0]['action_label'] === 'Déconnexion';
            }));

        $session = new Session(['test_mode' => true]);
        $session->set('auth.user', ['id' => 1, 'role' => 'admin']);
        (new AdminAuditController($app, $db, $session))->index();

        self::assertSame(
            1,
            (int) $db->fetchField(
                'SELECT COUNT(*) FROM audit_logs WHERE action = ? AND actor_user_id = ?',
                ['admin.audit_log.viewed', 1]
            )
        );
    }
}
