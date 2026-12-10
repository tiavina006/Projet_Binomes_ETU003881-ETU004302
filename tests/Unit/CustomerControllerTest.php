<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CustomerController;
use Tests\Support\AppTestCase;

class CustomerControllerTest extends AppTestCase
{
    protected function setUp(): void
    {
        $this->boot();
        $this->createSchema(
            "CREATE TABLE clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                prenom TEXT NOT NULL,
                nom TEXT NOT NULL,
                telephone TEXT NOT NULL UNIQUE,
                courriel TEXT,
                adresse TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
                deleted_at TEXT
            )"
        );
        $this->createSchema(
            'CREATE TABLE reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                statut TEXT NOT NULL DEFAULT \'en_attente\',
                deleted_at TEXT
            )'
        );
    }

    private function seedCustomer(
        string $prenom,
        string $nom,
        string $telephone,
        ?string $courriel = null,
        ?string $adresse = null
    ): int {
        $this->db->runQuery(
            'INSERT INTO clients (prenom, nom, telephone, courriel, adresse)
             VALUES (?, ?, ?, ?, ?)',
            [$prenom, $nom, $telephone, $courriel, $adresse]
        );

        return (int) $this->db->lastInsertId();
    }

    public function testIndexPaginatesTenCustomersPerPage(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->seedCustomer(
                'Prenom' . sprintf('%02d', $i),
                'Nom' . sprintf('%02d', $i),
                '03400000' . sprintf('%02d', $i)
            );
        }

        $this->withRequest(['page' => '2', 'sort' => 'nom', 'dir' => 'asc']);

        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame('customers/index', $this->lastRenderedTemplate());
        $this->assertCount(5, $data['customers']);
        $this->assertSame(2, $data['pagination']['page']);
        $this->assertSame(15, $data['pagination']['total']);
        $this->assertSame(2, $data['pagination']['totalPages']);
        $this->assertSame(11, $data['pagination']['from']);
        $this->assertSame(15, $data['pagination']['to']);
        $this->assertStringContainsString('page=2', (string) $data['returnTo']);
        $this->assertSame('voyageurs', basename((string) $data['paginationBase']));
    }

    public function testSearchMatchesNamePhoneAndEmail(): void
    {
        $this->seedCustomer('Alice', 'Martin', '0341111111', 'alice@example.test');
        $this->seedCustomer('Bob', 'Durand', '0332222222');

        $this->withRequest(['q' => 'Durand']);
        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertCount(1, $data['customers']);
        $this->assertSame('Durand', (string) $data['customers'][0]['nom']);

        $this->withRequest(['q' => 'alice@example.test']);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertCount(1, $data['customers']);
        $this->assertSame('Alice', (string) $data['customers'][0]['prenom']);
    }

    public function testSortAppliesWhitelistedColumnAndDirection(): void
    {
        $this->seedCustomer('Alice', 'Martin', '0341111111');
        $this->seedCustomer('Chloe', 'Petit', '0342222222');
        $this->seedCustomer('Bob', 'Durand', '0343333333');

        $this->withRequest(['sort' => 'nom', 'dir' => 'desc']);
        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame('desc', $data['dir']);
        $this->assertSame('Petit', (string) $data['customers'][0]['nom']);
        $this->assertSame('Durand', (string) $data['customers'][2]['nom']);
    }

    public function testFiltersOnEmailAndAddressPresence(): void
    {
        $this->seedCustomer('Alice', 'Martin', '0341111111', 'alice@example.test', 'Rue A');
        $this->seedCustomer('Bob', 'Durand', '0342222222');

        $this->withRequest(['contact' => 'sans', 'adresse' => 'sans']);
        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertCount(1, $data['customers']);
        $this->assertSame('Durand', (string) $data['customers'][0]['nom']);
        $this->assertSame('sans', $data['filters']['contact']);
        $this->assertSame('sans', $data['filters']['adresse']);
    }

    public function testInvalidSortAndFiltersFallBackToSafeDefaults(): void
    {
        $this->seedCustomer('Alice', 'Martin', '0341111111');

        $this->withRequest(['sort' => 'nom; DROP TABLE clients', 'dir' => 'sideways', 'contact' => 'evil']);
        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame('nom', $data['sort']);
        $this->assertSame('asc', $data['dir']);
        $this->assertSame('', $data['filters']['contact']);
        $this->assertCount(1, $data['customers']);
    }

    public function testDeleteReturnsToTheFilteredList(): void
    {
        $id = $this->seedCustomer('Alice', 'Martin', '0341111111');

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'return_to' => 'q=Ali&contact=avec&sort=nom&dir=desc&page=2',
        ]);

        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->destroy($id);

        $this->assertSame(['/voyageurs?q=Ali&contact=avec&sort=nom&dir=desc&page=2'], $this->redirects);
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM clients'));
        $this->assertNotSame('', (string) $this->db->fetchField('SELECT deleted_at FROM clients WHERE id = ?', [$id]));
    }

    public function testReturnToCannotRedirectSomewhereElse(): void
    {
        $id = $this->seedCustomer('Alice', 'Martin', '0341111111');

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'return_to' => 'next=https://evil.test/&utm=spam',
        ]);

        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->destroy($id);

        $this->assertSame(['/voyageurs'], $this->redirects);
    }

    public function testStoreValidationErrorKeepsReturnContext(): void
    {
        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'prenom' => '',
            'nom' => '',
            'telephone' => '',
            'return_to' => 'q=Ali&page=2',
        ]);

        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->store();

        $data = $this->lastRenderedData();
        $this->assertSame('customers/form', $this->lastRenderedTemplate());
        $this->assertSame('q=Ali&page=2', $data['returnTo']);
        $this->assertSame([], $this->redirects);
    }

    public function testUpdateRedirectsToShowPageWithReturnContext(): void
    {
        $id = $this->seedCustomer('Alice', 'Martin', '0341111111');

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'prenom' => 'Alicia',
            'nom' => 'Martin',
            'telephone' => '0341111111',
            'courriel' => '',
            'adresse' => '',
            'return_to' => 'q=Ali&sort=nom',
        ]);

        $controller = new CustomerController($this->app, $this->db, $this->session);
        $controller->update($id);

        $this->assertSame(
            ['/voyageurs/' . $id . '?return_to=q%3DAli%26sort%3Dnom'],
            $this->redirects
        );
        $this->assertSame(
            'Alicia',
            (string) $this->db->fetchField('SELECT prenom FROM clients WHERE id = ?', [$id])
        );
    }
}
