<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AccountController;
use App\Utils\AuditLog;
use Tests\Support\AppTestCase;

class AccountControllerTest extends AppTestCase
{
    /** @var int */
    private $adminId;

    /** @var int */
    private $otherId;

    protected function setUp(): void
    {
        $this->boot();
        $this->createSchema(
            "CREATE TABLE utilisateurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'guichetier',
                actif INTEGER NOT NULL DEFAULT 1,
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE audit_logs (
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
            "INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif)
             VALUES ('Admin', 'admin@example.test', 'hash', 'administrateur', 1)"
        );
        $this->db->runQuery(
            "INSERT INTO utilisateurs (nom, email, mot_de_passe, role, actif)
             VALUES ('Guichet', 'guichet@example.test', 'hash', 'guichetier', 1)"
        );
        $this->adminId = (int) $this->db->fetchField('SELECT MIN(id) FROM utilisateurs');
        $this->otherId = (int) $this->db->fetchField('SELECT MAX(id) FROM utilisateurs');
    }

    public function testIndexListsAccounts(): void
    {
        $this->withSession(['auth.user_id' => $this->adminId, 'auth.role' => 'administrateur']);
        $this->withRequest(['sort' => 'nom', 'dir' => 'asc']);

        $controller = new AccountController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame('accounts/index', $this->lastRenderedTemplate());
        $this->assertCount(2, $data['users']);
        $this->assertSame($this->adminId, $data['currentUserId']);
        $this->assertArrayHasKey('roleFormToken', $data['users'][0]);
    }

    public function testRoleChangeUpdatesAnotherAccount(): void
    {
        $this->withSession([
            'auth.user_id' => $this->adminId,
            'auth.role' => 'administrateur',
            'csrf_token' => 'csrf',
            'form_tokens' => ['account_role_' . $this->otherId => 'token'],
        ]);
        $this->withRequest([], [
            'role' => 'gestionnaire',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new AccountController(
            $this->app,
            $this->db,
            $this->session,
            new AuditLog($this->app, $this->db, $this->session)
        );
        $controller->updateRole($this->otherId);

        $this->assertSame(['/comptes'], $this->redirects);
        $this->assertSame(
            'gestionnaire',
            (string) $this->db->fetchField('SELECT role FROM utilisateurs WHERE id = ?', [$this->otherId])
        );

        $audit = $this->db->fetchRow(
            "SELECT action, entite_id, details FROM audit_logs WHERE action = 'account.role_changed'"
        );
        $this->assertNotNull($audit);
        $this->assertSame($this->otherId, (int) $audit['entite_id']);
        $this->assertSame(
            ['email' => 'guichet@example.test', 'ancien_role' => 'guichetier', 'nouveau_role' => 'gestionnaire'],
            json_decode((string) $audit['details'], true)
        );
    }

    public function testCannotChangeOwnRole(): void
    {
        $this->withSession(['auth.user_id' => $this->adminId, 'auth.role' => 'administrateur']);
        $this->withRequest([], ['role' => 'guichetier', 'csrf_token' => 'csrf']);

        $controller = new AccountController($this->app, $this->db, $this->session);
        $controller->updateRole($this->adminId);

        $this->assertSame(['/comptes'], $this->redirects);
        $this->assertSame(
            'administrateur',
            (string) $this->db->fetchField('SELECT role FROM utilisateurs WHERE id = ?', [$this->adminId])
        );
    }

    public function testToggleStatusDeactivatesAccount(): void
    {
        $this->withSession([
            'auth.user_id' => $this->adminId,
            'auth.role' => 'administrateur',
            'csrf_token' => 'csrf',
            'form_tokens' => ['account_status_' . $this->otherId => 'token'],
        ]);
        $this->withRequest([], ['csrf_token' => 'csrf', 'form_token' => 'token']);

        $controller = new AccountController($this->app, $this->db, $this->session);
        $controller->toggleStatus($this->otherId);

        $this->assertSame(0, (int) $this->db->fetchField('SELECT actif FROM utilisateurs WHERE id = ?', [$this->otherId]));
    }

    public function testCannotDeactivateOwnAccount(): void
    {
        $this->withSession(['auth.user_id' => $this->adminId, 'auth.role' => 'administrateur']);
        $this->withRequest([], ['csrf_token' => 'csrf']);

        $controller = new AccountController($this->app, $this->db, $this->session);
        $controller->toggleStatus($this->adminId);

        $this->assertSame(1, (int) $this->db->fetchField('SELECT actif FROM utilisateurs WHERE id = ?', [$this->adminId]));
    }

    public function testUnknownAccountRenders404(): void
    {
        $this->withSession(['auth.user_id' => $this->adminId, 'auth.role' => 'administrateur']);

        $controller = new AccountController($this->app, $this->db, $this->session);
        $controller->updateRole(9999);

        $this->assertSame(404, $this->response->status());
        $this->assertSame('auth/not_found', $this->lastRenderedTemplate());
    }
}
