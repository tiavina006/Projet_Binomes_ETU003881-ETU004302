<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ReservationController;
use Tests\Support\AppTestCase;

class ReservationControllerTest extends AppTestCase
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
            );
            CREATE TABLE trajets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                origine TEXT NOT NULL,
                destination TEXT NOT NULL,
                date_depart TEXT NOT NULL,
                prix_centimes INTEGER NOT NULL DEFAULT 0 CHECK (prix_centimes >= 0),
                places_total INTEGER NOT NULL DEFAULT 0 CHECK (places_total >= 0),
                places_disponibles INTEGER NOT NULL DEFAULT 0 CHECK (places_disponibles >= 0),
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL REFERENCES clients(id),
                utilisateur_id INTEGER,
                statut TEXT NOT NULL DEFAULT 'en_attente',
                montant_total_centimes INTEGER NOT NULL DEFAULT 0 CHECK (montant_total_centimes >= 0),
                notes TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
                deleted_at TEXT
            );
            CREATE TABLE lignes_reservation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reservation_id INTEGER NOT NULL REFERENCES reservations(id) ON DELETE CASCADE,
                trajet_id INTEGER,
                quantite INTEGER NOT NULL CHECK (quantite > 0),
                prix_unitaire_centimes INTEGER NOT NULL DEFAULT 0,
                total_ligne_centimes INTEGER NOT NULL DEFAULT 0,
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE utilisateurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL
            );
            CREATE TABLE historique_reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reservation_id INTEGER NOT NULL REFERENCES reservations(id) ON DELETE CASCADE,
                ancien_statut TEXT,
                nouveau_statut TEXT NOT NULL,
                utilisateur_id INTEGER,
                commentaire TEXT,
                cree_le TEXT NOT NULL DEFAULT (datetime('now'))
            );"
        );
    }

    private function seedClient(string $prenom, string $nom, string $telephone): int
    {
        $this->db->runQuery(
            'INSERT INTO clients (prenom, nom, telephone) VALUES (?, ?, ?)',
            [$prenom, $nom, $telephone]
        );

        return (int) $this->db->lastInsertId();
    }

    private function seedTrip(
        string $origine,
        string $destination,
        int $price,
        int $total,
        int $available,
        string $date = '2026-12-20 07:30:00'
    ): int {
        $this->db->runQuery(
            'INSERT INTO trajets
                (origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$origine, $destination, $date, $price, $total, $available]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<int,array{0:int,1:int}> $lines [trajet_id, quantite]
     */
    private function seedReservation(
        int $clientId,
        array $lines,
        string $statut = 'en_attente',
        string $createdAt = '2026-12-01 10:00:00'
    ): int {
        $total = 0;
        $prepared = [];
        foreach ($lines as $line) {
            $tripId = $line[0];
            $quantity = $line[1];
            $price = (int) $this->db->fetchField('SELECT prix_centimes FROM trajets WHERE id = ?', [$tripId]);
            $lineTotal = $price * $quantity;
            $total += $lineTotal;
            $prepared[] = [$tripId, $quantity, $price, $lineTotal];

            $this->db->runQuery(
                'UPDATE trajets SET places_disponibles = places_disponibles - ? WHERE id = ?',
                [$quantity, $tripId]
            );
        }

        $this->db->runQuery(
            'INSERT INTO reservations (client_id, statut, montant_total_centimes, cree_le, modifie_le)
             VALUES (?, ?, ?, ?, ?)',
            [$clientId, $statut, $total, $createdAt, $createdAt]
        );
        $reservationId = (int) $this->db->lastInsertId();

        foreach ($prepared as $line) {
            $this->db->runQuery(
                'INSERT INTO lignes_reservation
                    (reservation_id, trajet_id, quantite, prix_unitaire_centimes, total_ligne_centimes)
                 VALUES (?, ?, ?, ?, ?)',
                [$reservationId, $line[0], $line[1], $line[2], $line[3]]
            );
        }

        return $reservationId;
    }

    public function testCreateFormExposesClientsAndTripsAsPlainArrays(): void
    {
        $this->seedClient('Alice', 'Martin', '0341111111');
        $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 18, 18);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->createForm();

        $data = $this->lastRenderedData();
        $this->assertSame('reservations/form', $this->lastRenderedTemplate());
        $this->assertNotEmpty($data['formToken']);
        $this->assertIsArray($data['clients'][0]);
        $this->assertIsArray($data['trips'][0]);
        $this->assertSame('Antananarivo', $data['trips'][0]['origine']);
    }

    public function testStoreCreatesAReservationWithMultipleLinesAndUpdatesStock(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripA = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 18, 18);
        $tripB = $this->seedTrip('Antsirabe', 'Fianarantsoa', 1000000, 10, 10);

        $this->withSession(['csrf_token' => 'csrf', 'form_tokens' => ['reservation_create' => 'token']]);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'form_token' => 'token',
            'client_id' => (string) $clientId,
            'notes' => 'Voyage en famille',
            'lignes' => [
                ['trajet_id' => (string) $tripA, 'quantite' => '2'],
                ['trajet_id' => (string) $tripB, 'quantite' => '1'],
            ],
        ]);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->store();

        $this->assertSame(['/reservations/1'], $this->redirects);
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM reservations'));
        $this->assertSame(2, (int) $this->db->fetchField('SELECT COUNT(*) FROM lignes_reservation'));
        $this->assertSame(
            6000000,
            (int) $this->db->fetchField('SELECT montant_total_centimes FROM reservations WHERE id = 1')
        );
        $this->assertSame(
            'en_attente',
            (string) $this->db->fetchField('SELECT statut FROM reservations WHERE id = 1')
        );
        $this->assertSame(
            16,
            (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripA])
        );
        $this->assertSame(
            9,
            (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripB])
        );
    }

    public function testStoreRejectsQuantityAboveAvailabilityWithoutChangingStock(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 2, 2);

        $this->withSession(['csrf_token' => 'csrf', 'form_tokens' => ['reservation_create' => 'token']]);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'form_token' => 'token',
            'client_id' => (string) $clientId,
            'lignes' => [
                ['trajet_id' => (string) $tripId, 'quantite' => '3'],
            ],
        ]);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->store();

        $data = $this->lastRenderedData();
        $this->assertSame('reservations/form', $this->lastRenderedTemplate());
        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM reservations'));
        $this->assertSame(
            2,
            (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripId])
        );
        $this->assertArrayHasKey('ligne_0_quantite', $data['errors']);
    }

    public function testStoreDoesNotPartiallyDecrementStockWhenOneLineIsUnavailable(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripA = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 5, 5);
        $tripB = $this->seedTrip('Antsirabe', 'Fianarantsoa', 1000000, 1, 1);

        $this->withSession(['csrf_token' => 'csrf', 'form_tokens' => ['reservation_create' => 'token']]);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'form_token' => 'token',
            'client_id' => (string) $clientId,
            'lignes' => [
                ['trajet_id' => (string) $tripA, 'quantite' => '2'],
                ['trajet_id' => (string) $tripB, 'quantite' => '2'],
            ],
        ]);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->store();

        $this->assertSame(0, (int) $this->db->fetchField('SELECT COUNT(*) FROM reservations'));
        $this->assertSame(
            5,
            (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripA])
        );
        $this->assertSame(
            1,
            (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripB])
        );
    }

    public function testStoreRejectsADoubleSubmit(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 18, 18);

        $this->withSession(['csrf_token' => 'csrf', 'form_tokens' => ['reservation_create' => 'token']]);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'form_token' => 'token',
            'client_id' => (string) $clientId,
            'lignes' => [
                ['trajet_id' => (string) $tripId, 'quantite' => '1'],
            ],
        ]);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->store();
        $controller->store();

        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM reservations'));
        $this->assertSame(
            'Ce formulaire a déjà été envoyé. Vérifiez la liste avant de recommencer.',
            (string) $this->session->get('flash')['message']
        );
    }

    public function testIndexPaginatesSearchesSortsAndFilters(): void
    {
        $alice = $this->seedClient('Alice', 'Martin', '0341111111');
        $bob = $this->seedClient('Bob', 'Durand', '0342222222');
        $chloe = $this->seedClient('Chloe', 'Petit', '0343333333');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 100, 100);

        $this->seedReservation($alice, [[$tripId, 1]], 'confirmee', '2026-12-01 09:00:00');
        $this->seedReservation($bob, [[$tripId, 2]], 'annulee', '2026-12-01 10:00:00');
        $this->seedReservation($chloe, [[$tripId, 3]], 'confirmee', '2026-12-02 11:00:00');

        $this->withRequest([
            'q' => 'Martin',
            'statut' => 'confirmee',
            'date' => '2026-12-01',
            'sort' => 'montant',
            'dir' => 'desc',
        ]);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame('reservations/index', $this->lastRenderedTemplate());
        $this->assertCount(1, $data['reservations']);
        $this->assertIsArray($data['reservations'][0]);
        $this->assertSame(1, $data['pagination']['total']);
        $this->assertSame('montant', $data['sort']);
        $this->assertSame('desc', $data['dir']);
        $this->assertSame('Martin', $data['filters']['q']);
        $this->assertSame('confirmee', $data['filters']['statut']);
    }

    public function testIndexPaginatesResultsAndKeepsListContext(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 100, 100);

        for ($i = 0; $i < 15; $i++) {
            $this->seedReservation($clientId, [[$tripId, 1]], 'en_attente');
        }

        $this->withRequest(['page' => '2', 'sort' => 'id', 'dir' => 'asc']);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertCount(5, $data['reservations']);
        $this->assertSame(2, $data['pagination']['page']);
        $this->assertSame(15, $data['pagination']['total']);
        $this->assertSame(2, $data['pagination']['totalPages']);
        $this->assertSame(11, $data['pagination']['from']);
        $this->assertSame(15, $data['pagination']['to']);
        $this->assertStringContainsString('page=2', (string) $data['returnTo']);
        $this->assertSame('reservations', basename((string) $data['paginationBase']));
    }

    public function testIndexFallsBackToSafeValuesForInvalidFilters(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 10, 10);
        $this->seedReservation($clientId, [[$tripId, 1]]);

        $this->withRequest([
            'sort' => 'montant; DROP TABLE reservations',
            'dir' => 'sideways',
            'statut' => 'inconnu',
            'date' => 'not-a-date',
        ]);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame('date', $data['sort']);
        $this->assertSame('desc', $data['dir']);
        $this->assertSame('', $data['filters']['statut']);
        $this->assertSame('', $data['filters']['date']);
        $this->assertCount(1, $data['reservations']);
    }

    public function testShowDisplaysLinesAndAggregates(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripA = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 18, 18);
        $tripB = $this->seedTrip('Antsirabe', 'Fianarantsoa', 1000000, 10, 10);
        $reservationId = $this->seedReservation($clientId, [[$tripA, 2], [$tripB, 1]]);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->show($reservationId);

        $data = $this->lastRenderedData();
        $this->assertSame('reservations/show', $this->lastRenderedTemplate());
        $this->assertSame(3, $data['seats']);
        $this->assertSame(6000000, $data['computedTotal']);
        $this->assertCount(2, $data['lines']);
    }

    public function testShowUnknownReservationRenders404(): void
    {
        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->show(9999);

        $this->assertSame(404, $this->response->status());
        $this->assertSame('auth/not_found', $this->lastRenderedTemplate());
    }

    public function testCancelRestoresSeatsAndMarksReservationCancelled(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 10, 10);
        $reservationId = $this->seedReservation($clientId, [[$tripId, 2]]);

        $this->withSession([
            'csrf_token' => 'csrf',
            'form_tokens' => ['reservation_cancel_' . $reservationId => 'token'],
        ]);
        $this->withRequest([], ['csrf_token' => 'csrf', 'form_token' => 'token']);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->cancel($reservationId);

        $this->assertSame(['/reservations/' . $reservationId], $this->redirects);
        $this->assertSame(
            'annulee',
            (string) $this->db->fetchField('SELECT statut FROM reservations WHERE id = ?', [$reservationId])
        );
        $this->assertSame(
            10,
            (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripId])
        );
    }

    public function testCancelIsRejectedTwice(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 10, 10);
        $reservationId = $this->seedReservation($clientId, [[$tripId, 2]], 'annulee');
        $this->db->runQuery('UPDATE trajets SET places_disponibles = 10 WHERE id = ?', [$tripId]);

        $this->withSession([
            'csrf_token' => 'csrf',
            'form_tokens' => ['reservation_cancel_' . $reservationId => 'token'],
        ]);
        $this->withRequest([], ['csrf_token' => 'csrf', 'form_token' => 'token']);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->cancel($reservationId);

        $this->assertSame(['/reservations/' . $reservationId], $this->redirects);
        $this->assertSame(
            10,
            (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripId])
        );
    }

    public function testDestroyMovesReservationToTrashAndRestoresSeats(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 10, 10);
        $reservationId = $this->seedReservation($clientId, [[$tripId, 3]]);

        $this->withSession([
            'csrf_token' => 'csrf',
            'form_tokens' => ['reservation_delete_' . $reservationId => 'token'],
            'auth.user_id' => 7,
        ]);
        $this->withRequest([], ['csrf_token' => 'csrf', 'form_token' => 'token']);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->destroy($reservationId);

        $this->assertSame(['/reservations'], $this->redirects);
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM reservations'));
        $this->assertNotSame('', (string) $this->db->fetchField('SELECT deleted_at FROM reservations WHERE id = ?', [$reservationId]));
        $this->assertSame('annulee', (string) $this->db->fetchField('SELECT statut FROM reservations WHERE id = ?', [$reservationId]));
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM lignes_reservation WHERE reservation_id = ?', [$reservationId]));
        $this->assertSame(10, (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripId]));

        $history = $this->db->fetchAll(
            'SELECT ancien_statut, nouveau_statut, commentaire FROM historique_reservations WHERE reservation_id = ? ORDER BY id ASC',
            [$reservationId]
        );
        $this->assertCount(1, $history);
        $this->assertSame('en_attente', (string) $history[0]['ancien_statut']);
        $this->assertSame('annulee', (string) $history[0]['nouveau_statut']);
    }

    public function testDestroyOfCancelledReservationDoesNotRestoreSeatsTwice(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 10, 10);
        $reservationId = $this->seedReservation($clientId, [[$tripId, 3]], 'annulee');
        $this->db->runQuery('UPDATE trajets SET places_disponibles = 10 WHERE id = ?', [$tripId]);

        $this->withSession([
            'csrf_token' => 'csrf',
            'form_tokens' => ['reservation_delete_' . $reservationId => 'token'],
        ]);
        $this->withRequest([], ['csrf_token' => 'csrf', 'form_token' => 'token']);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->destroy($reservationId);

        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM reservations'));
        $this->assertNotSame('', (string) $this->db->fetchField('SELECT deleted_at FROM reservations WHERE id = ?', [$reservationId]));
        $this->assertSame(10, (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripId]));
    }

    public function testReturnToCannotRedirectSomewhereElse(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 10, 10);
        $reservationId = $this->seedReservation($clientId, [[$tripId, 1]]);

        $this->withSession([
            'csrf_token' => 'csrf',
            'form_tokens' => ['reservation_delete_' . $reservationId => 'token'],
        ]);
        $this->withRequest([], [
            'csrf_token' => 'csrf',
            'form_token' => 'token',
            'return_to' => 'next=https://evil.test/&utm=spam',
        ]);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->destroy($reservationId);

        $this->assertSame(['/reservations'], $this->redirects);
    }

    public function testRestoreMovesReservationOutOfTrashAndConsumesSeats(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 10, 10);
        $reservationId = $this->seedReservation($clientId, [[$tripId, 2]]);
        $this->db->runQuery("UPDATE reservations SET statut = 'annulee', deleted_at = datetime('now') WHERE id = ?", [$reservationId]);
        $this->db->runQuery('UPDATE trajets SET places_disponibles = 10 WHERE id = ?', [$tripId]);

        $this->withSession(['csrf_token' => 'csrf', 'auth.user_id' => 3]);
        $this->withRequest([], ['csrf_token' => 'csrf']);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->restore($reservationId);

        $this->assertSame(['/reservations/' . $reservationId], $this->redirects);
        $this->assertSame('', (string) ($this->db->fetchField('SELECT deleted_at FROM reservations WHERE id = ?', [$reservationId]) ?? ''));
        $this->assertSame('en_attente', (string) $this->db->fetchField('SELECT statut FROM reservations WHERE id = ?', [$reservationId]));
        $this->assertSame(8, (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripId]));

        $history = $this->db->fetchAll('SELECT ancien_statut, nouveau_statut, commentaire FROM historique_reservations WHERE reservation_id = ? ORDER BY id DESC LIMIT 1', [$reservationId]);
        $this->assertSame('annulee', (string) $history[0]['ancien_statut']);
        $this->assertSame('en_attente', (string) $history[0]['nouveau_statut']);
    }

    public function testRestoreFailsWhenSeatsAreNoLongerAvailable(): void
    {
        $clientId = $this->seedClient('Alice', 'Martin', '0341111111');
        $tripId = $this->seedTrip('Antananarivo', 'Antsirabe', 2500000, 10, 10);
        $reservationId = $this->seedReservation($clientId, [[$tripId, 2]], 'annulee');
        $this->db->runQuery("UPDATE reservations SET deleted_at = datetime('now') WHERE id = ?", [$reservationId]);
        $this->db->runQuery("UPDATE trajets SET places_disponibles = 1 WHERE id = ?", [$tripId]);

        $this->withSession(['csrf_token' => 'csrf']);
        $this->withRequest([], ['csrf_token' => 'csrf']);

        $controller = new ReservationController($this->app, $this->db, $this->session);
        $controller->restore($reservationId);

        $this->assertSame(['/reservations/corbeille'], $this->redirects);
        $this->assertNotSame('', (string) $this->db->fetchField('SELECT deleted_at FROM reservations WHERE id = ?', [$reservationId]));
        $this->assertSame(1, (int) $this->db->fetchField('SELECT places_disponibles FROM trajets WHERE id = ?', [$tripId]));
        $this->assertStringContainsString('Restauration impossible', (string) $this->session->get('flash')['message']);
    }
}
