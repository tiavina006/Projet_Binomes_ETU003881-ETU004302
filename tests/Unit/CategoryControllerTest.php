<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CategoryController;
use App\Utils\AuditLog;
use Tests\Support\AppTestCase;

class CategoryControllerTest extends AppTestCase
{
    protected function setUp(): void
    {
        $this->boot();
        $this->createSchema(
            "CREATE TABLE categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL UNIQUE,
                description TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE trajets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                categorie_id INTEGER NOT NULL,
                origine TEXT NOT NULL,
                destination TEXT NOT NULL,
                date_depart TEXT NOT NULL,
                prix_centimes INTEGER NOT NULL DEFAULT 0,
                places_total INTEGER NOT NULL DEFAULT 0,
                places_disponibles INTEGER NOT NULL DEFAULT 0,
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
            );"
        );
    }

    public function testStoreCreatesCategoryAndRedirects(): void
    {
        $this->withSession(
            ['csrf_token' => 'csrf', 'form_tokens' => ['category_create' => 'token']]
        );
        $this->withRequest([], [
            'nom' => 'RN7',
            'description' => 'Axe Antananarivo – Toliara',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new CategoryController($this->app, $this->db, $this->session);
        $controller->store();

        $this->assertSame(['/categories'], $this->redirects);
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM categories'));
        $this->assertSame('RN7', (string) $this->db->fetchField('SELECT nom FROM categories'));
    }

    public function testStoreRejectsDuplicateCategoryName(): void
    {
        $this->db->runQuery("INSERT INTO categories (nom) VALUES ('RN7')");

        $this->withSession(
            ['csrf_token' => 'csrf', 'form_tokens' => ['category_create' => 'token']]
        );
        $this->withRequest([], [
            'nom' => 'rn7',
            'description' => '',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new CategoryController($this->app, $this->db, $this->session);
        $controller->store();

        $this->assertSame([], $this->redirects);
        $this->assertSame('categories/form', $this->lastRenderedTemplate());
        $data = $this->lastRenderedData();
        $this->assertArrayHasKey('nom', $data['errors']);
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM categories'));
    }

    public function testEditUnknownCategoryRenders404(): void
    {
        $controller = new CategoryController($this->app, $this->db, $this->session);
        $controller->editForm(999);

        $this->assertSame(404, $this->response->status());
        $this->assertSame('auth/not_found', $this->lastRenderedTemplate());
    }

    public function testDestroyRefusesCategoryWithTrips(): void
    {
        $this->db->runQuery("INSERT INTO categories (id, nom) VALUES (1, 'RN7')");
        $this->db->runQuery(
            "INSERT INTO trajets (categorie_id, origine, destination, date_depart)
             VALUES (1, 'Antananarivo', 'Toliara', '2026-12-12 06:00:00')"
        );

        $this->withSession(
            ['csrf_token' => 'csrf', 'form_tokens' => ['category_delete_1' => 'token']]
        );
        $this->withRequest([], ['csrf_token' => 'csrf', 'form_token' => 'token']);

        $controller = new CategoryController($this->app, $this->db, $this->session);
        $controller->destroy(1);

        $this->assertSame(['/categories/1/supprimer'], $this->redirects);
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM categories'));
    }

    public function testDestroyDeletesCategoryAndAudits(): void
    {
        $this->db->runQuery("INSERT INTO categories (id, nom) VALUES (1, 'RN7')");

        $this->withSession(
            ['csrf_token' => 'csrf', 'form_tokens' => ['category_delete_1' => 'token']]
        );
        $this->withRequest([], ['csrf_token' => 'csrf', 'form_token' => 'token']);

        $controller = new CategoryController(
            $this->app,
            $this->db,
            $this->session,
            new AuditLog($this->app, $this->db, $this->session)
        );
        $controller->destroy(1);

        $this->assertSame(['/categories'], $this->redirects);
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM categories'));

        $audit = $this->db->fetchRow(
            "SELECT action, entite, entite_id, details FROM audit_logs WHERE action = 'category.deleted'"
        );
        $this->assertNotNull($audit);
        $this->assertSame('categorie', (string) $audit['entite']);
        $this->assertSame(1, (int) $audit['entite_id']);
        $this->assertSame(['nom' => 'RN7'], json_decode((string) $audit['details'], true));
    }
}
