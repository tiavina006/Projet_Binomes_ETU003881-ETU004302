<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\AuditLog;
use Tests\Support\AppTestCase;

class AuditLogTest extends AppTestCase
{
    protected function setUp(): void
    {
        $this->boot([
            'auth.user_id' => 7,
            'auth.name' => 'Ismael',
            'auth.role' => 'administrateur',
        ]);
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
    }

    public function testRecordPersistsActorActionAndJsonDetails(): void
    {
        $audit = new AuditLog($this->app, $this->db, $this->session);
        $audit->record('account.role_changed', 'utilisateur', 42, [
            'ancien_role' => 'guichetier',
            'nouveau_role' => 'gestionnaire',
        ]);

        $row = $this->db->fetchRow('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 1');

        $this->assertNotNull($row);
        $this->assertSame(7, (int) $row['utilisateur_id']);
        $this->assertSame('Ismael', (string) $row['utilisateur_nom']);
        $this->assertSame('administrateur', (string) $row['utilisateur_role']);
        $this->assertSame('account.role_changed', (string) $row['action']);
        $this->assertSame('utilisateur', (string) $row['entite']);
        $this->assertSame(42, (int) $row['entite_id']);
        $this->assertSame(
            ['ancien_role' => 'guichetier', 'nouveau_role' => 'gestionnaire'],
            json_decode((string) $row['details'], true)
        );
    }

    public function testRecordIsBestEffortWhenTableIsMissing(): void
    {
        $this->createSchema('DROP TABLE audit_logs');

        $audit = new AuditLog($this->app, $this->db, $this->session);
        $audit->record('auth.login', 'utilisateur', 7);

        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM sqlite_master WHERE name = ?', ['audit_logs']));
    }
}
