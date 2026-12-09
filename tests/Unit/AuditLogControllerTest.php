<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuditLogController;
use Tests\Support\AppTestCase;

class AuditLogControllerTest extends AppTestCase
{
    protected function setUp(): void
    {
        $this->boot();
        $this->createSchema(
            "CREATE TABLE audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER,
                utilisateur_nom TEXT,
                utilisateur_role TEXT,
                action TEXT NOT NULL,
                entite TEXT,
                entite_id INTEGER,
                details TEXT,
                ip TEXT,
                user_agent TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now'))
            )"
        );

        $this->db->runQuery(
            "INSERT INTO audit_logs (utilisateur_id, utilisateur_nom, utilisateur_role, action, entite, entite_id, details, ip)
             VALUES (1, 'Ismael', 'administrateur', 'auth.login', 'utilisateur', 1, ?, '127.0.0.1')",
            [json_encode(['email' => 'ismael@example.test'])]
        );
        $this->db->runQuery(
            "INSERT INTO audit_logs (utilisateur_id, utilisateur_nom, utilisateur_role, action, entite, entite_id, details, ip)
             VALUES (1, 'Ismael', 'administrateur', 'trip.deleted', 'trajet', 9, ?, '127.0.0.1')",
            [json_encode(['origine' => 'Tana', 'destination' => 'Mahajanga'])]
        );
    }

    public function testIndexListsAuditEntriesNewestFirst(): void
    {
        $controller = new AuditLogController($this->app, $this->db, $this->session);
        $controller->index();

        $this->assertSame('audit/index', $this->lastRenderedTemplate());
        $data = $this->lastRenderedData();
        $logs = $data['logs'];

        $this->assertCount(2, $logs);
        $this->assertSame('trip.deleted', (string) $logs[0]['action']);
        $this->assertSame(['origine' => 'Tana', 'destination' => 'Mahajanga'], $logs[0]['detailsDecoded']);
        $this->assertSame('auth.login', (string) $logs[1]['action']);
        $this->assertSame(2, $data['pagination']['total']);
        $this->assertSame(['auth.login', 'trip.deleted'], $data['actions']);
    }

    public function testIndexFiltersBySearchAndAction(): void
    {
        $this->withRequest(['q' => 'Mahajanga', 'action' => 'trip.deleted']);
        $controller = new AuditLogController($this->app, $this->db, $this->session);
        $controller->index();

        $logs = $this->lastRenderedData()['logs'];

        $this->assertCount(1, $logs);
        $this->assertSame('trip.deleted', (string) $logs[0]['action']);
        $this->assertSame(['q' => 'Mahajanga', 'action' => 'trip.deleted'], $this->lastRenderedData()['filters']);
    }

    public function testIndexHandlesMissingDetailsGracefully(): void
    {
        $this->db->runQuery(
            "INSERT INTO audit_logs (action, details) VALUES ('auth.logout', 'not-json')"
        );

        $this->withRequest(['action' => 'auth.logout']);
        $controller = new AuditLogController($this->app, $this->db, $this->session);
        $controller->index();

        $this->assertNull($this->lastRenderedData()['logs'][0]['detailsDecoded']);
    }
}
