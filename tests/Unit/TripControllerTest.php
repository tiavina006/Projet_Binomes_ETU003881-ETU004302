<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\TripController;
use App\Utils\AuditLog;
use Tests\Support\AppTestCase;

class TripControllerTest extends AppTestCase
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
            CREATE TABLE clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                prenom TEXT NOT NULL,
                nom TEXT NOT NULL,
                telephone TEXT NOT NULL
            );
            CREATE TABLE trajets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                categorie_id INTEGER NOT NULL REFERENCES categories(id),
                origine TEXT NOT NULL,
                destination TEXT NOT NULL,
                date_depart TEXT NOT NULL,
                prix_centimes INTEGER NOT NULL DEFAULT 0 CHECK (prix_centimes >= 0),
                places_total INTEGER NOT NULL DEFAULT 0 CHECK (places_total >= 0),
                places_disponibles INTEGER NOT NULL DEFAULT 0,
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL REFERENCES clients(id),
                utilisateur_id INTEGER,
                statut TEXT NOT NULL DEFAULT 'en_attente',
                montant_total_centimes INTEGER NOT NULL DEFAULT 0,
                notes TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE lignes_reservation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reservation_id INTEGER NOT NULL REFERENCES reservations(id),
                trajet_id INTEGER,
                quantite INTEGER NOT NULL,
                prix_unitaire_centimes INTEGER NOT NULL DEFAULT 0,
                total_ligne_centimes INTEGER NOT NULL DEFAULT 0,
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

        $this->db->runQuery("INSERT INTO categories (id, nom) VALUES (1, 'RN7')");
        for ($i = 1; $i <= 15; $i++) {
            $this->db->runQuery(
                "INSERT INTO trajets
                    (categorie_id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
                 VALUES (1, 'Antananarivo', 'Mahajanga', ?, ?, 18, 18)",
                ['2026-12-12 0' . ($i % 9) . ':00:00', $i * 100000]
            );
        }
    }

    public function testIndexAppliesFiltersSortingAndPagination(): void
    {
        $this->withRequest([
            'destination' => 'Mahajanga',
            'date' => '2026-12-12',
            'sort' => 'prix',
            'dir' => 'desc',
            'page' => '2',
        ]);

        $controller = new TripController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame('trips/index', $this->lastRenderedTemplate());
        $this->assertCount(5, $data['trips']);
        $this->assertSame(15, $data['pagination']['total']);
        $this->assertSame(2, $data['pagination']['page']);
        $this->assertSame(11, $data['pagination']['from']);
        $this->assertSame(15, $data['pagination']['to']);
        $this->assertSame('prix', $data['sort']);
        $this->assertSame('desc', $data['dir']);
    }

    public function testIndexDateFilterExcludesOtherDays(): void
    {
        $this->withRequest(['date' => '2030-01-01']);

        $controller = new TripController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame(0, $data['pagination']['total']);
        $this->assertCount(0, $data['trips']);
    }

    public function testShowAggregatesReservationsWithJoin(): void
    {
        $tripId = (int) $this->db->fetchField('SELECT MIN(id) FROM trajets');
        $this->db->runQuery("INSERT INTO clients (id, prenom, nom, telephone) VALUES (1, 'Soa', 'Rakoto', '0340000001')");
        $this->db->runQuery(
            "INSERT INTO reservations (id, client_id, statut, montant_total_centimes, cree_le)
             VALUES (1, 1, 'confirmee', 5000000, '2026-12-01 10:00:00')"
        );
        $this->db->runQuery(
            "INSERT INTO lignes_reservation
                (reservation_id, trajet_id, quantite, prix_unitaire_centimes, total_ligne_centimes)
             VALUES (1, ?, 2, 2500000, 5000000)",
            [$tripId]
        );

        $controller = new TripController($this->app, $this->db, $this->session);
        $controller->show($tripId);

        $data = $this->lastRenderedData();
        $this->assertSame('trips/show', $this->lastRenderedTemplate());
        $this->assertSame(1, $data['reservationCount']);
        $this->assertSame(2, $data['seatsBooked']);
        $this->assertSame(5000000, $data['revenue']);
        $this->assertCount(1, $data['reservationLines']);
    }

    public function testShowUnknownTripRenders404(): void
    {
        $controller = new TripController($this->app, $this->db, $this->session);
        $controller->show(9999);

        $this->assertSame(404, $this->response->status());
        $this->assertSame('auth/not_found', $this->lastRenderedTemplate());
    }

    public function testStoreCreatesTripAndRedirects(): void
    {
        $this->withSession(['csrf_token' => 'csrf', 'form_tokens' => ['trip_create' => 'token']]);
        $this->withRequest([], [
            'categorie_id' => '1',
            'origine' => 'Antananarivo',
            'destination' => 'Toamasina',
            'date_depart' => '2026-12-20T07:30',
            'prix_ariary' => '25000',
            'places_total' => '30',
            'places_disponibles' => '',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new TripController($this->app, $this->db, $this->session);
        $controller->store();

        $this->assertSame(['/trajets'], $this->redirects);
        $this->assertSame(16, (int) $this->db->fetchField('SELECT COUNT(*) FROM trajets'));
        $this->assertSame(
            2500000,
            (int) $this->db->fetchField('SELECT prix_centimes FROM trajets WHERE destination = ?', ['Toamasina'])
        );
        $this->assertSame(
            30,
            (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE destination = ?', ['Toamasina'])
        );
    }

    public function testStoreRejectsNegativeSeatCount(): void
    {
        $this->withSession(['csrf_token' => 'csrf', 'form_tokens' => ['trip_create' => 'token']]);
        $this->withRequest([], [
            'categorie_id' => '1',
            'origine' => 'Antananarivo',
            'destination' => 'Toamasina',
            'date_depart' => '2026-12-20T07:30',
            'prix_ariary' => '25000',
            'places_total' => '-1',
            'places_disponibles' => '0',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new TripController($this->app, $this->db, $this->session);
        $controller->store();

        $this->assertSame([], $this->redirects);
        $data = $this->lastRenderedData();
        $this->assertSame('trips/form', $this->lastRenderedTemplate());
        $this->assertArrayHasKey('places_total', $data['errors']);
        $this->assertSame(15, (int) $this->db->fetchField('SELECT COUNT(*) FROM trajets'));
    }

    public function testUpdateRejectsTotalBelowAlreadyBookedSeats(): void
    {
        $tripId = (int) $this->db->fetchField('SELECT MIN(id) FROM trajets');
        $this->db->runQuery("INSERT INTO clients (id, prenom, nom, telephone) VALUES (1, 'Soa', 'Rakoto', '0340000001')");
        $this->db->runQuery("INSERT INTO reservations (id, client_id) VALUES (1, 1)");
        $this->db->runQuery(
            "INSERT INTO lignes_reservation
                (reservation_id, trajet_id, quantite, prix_unitaire_centimes, total_ligne_centimes)
             VALUES (1, ?, 3, 100000, 300000)",
            [$tripId]
        );

        $this->withSession(['csrf_token' => 'csrf', 'form_tokens' => ['trip_edit_' . $tripId => 'token']]);
        $this->withRequest([], [
            'categorie_id' => '1',
            'origine' => 'Antananarivo',
            'destination' => 'Mahajanga',
            'date_depart' => '2026-12-12T06:00',
            'prix_ariary' => '1000',
            'places_total' => '2',
            'places_disponibles' => '2',
            'csrf_token' => 'csrf',
            'form_token' => 'token',
        ]);

        $controller = new TripController($this->app, $this->db, $this->session);
        $controller->update($tripId);

        $this->assertSame([], $this->redirects);
        $data = $this->lastRenderedData();
        $this->assertArrayHasKey('places_total', $data['errors']);
        $this->assertStringContainsString('3 place', (string) $data['errors']['places_total']);
    }

    public function testDestroyDeletesTripAndAudits(): void
    {
        $tripId = (int) $this->db->fetchField('SELECT MIN(id) FROM trajets');

        $this->withSession(['csrf_token' => 'csrf', 'form_tokens' => ['trip_delete_' . $tripId => 'token']]);
        $this->withRequest([], ['csrf_token' => 'csrf', 'form_token' => 'token']);

        $controller = new TripController(
            $this->app,
            $this->db,
            $this->session,
            new AuditLog($this->app, $this->db, $this->session)
        );
        $controller->destroy($tripId);

        $this->assertSame(['/trajets'], $this->redirects);
        $this->assertSame(14, (int) $this->db->fetchField('SELECT COUNT(*) FROM trajets'));

        $audit = $this->db->fetchRow(
            "SELECT action, entite, entite_id, details FROM audit_logs WHERE action = 'trip.deleted'"
        );
        $this->assertNotNull($audit);
        $this->assertSame('trajet', (string) $audit['entite']);
        $this->assertSame($tripId, (int) $audit['entite_id']);
        $details = json_decode((string) $audit['details'], true);
        $this->assertIsArray($details);
        $this->assertSame('Antananarivo', $details['origine']);
        $this->assertSame('Mahajanga', $details['destination']);
    }
}
