<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Controller\ReservationController;
use Tests\Support\AppTestCase;

class DashboardControllerTest extends AppTestCase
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
                modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE trajets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                origine TEXT NOT NULL,
                destination TEXT NOT NULL,
                date_depart TEXT NOT NULL,
                prix_centimes INTEGER NOT NULL DEFAULT 0,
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
            );"
        );
    }

    private function seedClient(): int
    {
        $this->db->runQuery(
            'INSERT INTO clients (prenom, nom, telephone) VALUES (?, ?, ?)',
            ['Alice', 'Martin', '0341111111']
        );

        return (int) $this->db->lastInsertId();
    }

    private function seedTrip(int $total, int $available): int
    {
        $this->db->runQuery(
            'INSERT INTO trajets
                (origine, destination, date_depart, prix_centimes, places_total, places_disponibles)
             VALUES (?, ?, ?, ?, ?, ?)',
            ['Antananarivo', 'Antsirabe', '2026-12-20 07:30:00', 2500000, $total, $available]
        );

        return (int) $this->db->lastInsertId();
    }

    private function seedReservation(
        int $clientId,
        string $statut,
        int $amount,
        string $createdAt
    ): int {
        $this->db->runQuery(
            'INSERT INTO reservations (client_id, statut, montant_total_centimes, cree_le, modifie_le)
             VALUES (?, ?, ?, ?, ?)',
            [$clientId, $statut, $amount, $createdAt, $createdAt]
        );

        return (int) $this->db->lastInsertId();
    }

    public function testIndexComputesDailyReservationsRevenueAndFillRate(): void
    {
        $clientId = $this->seedClient();
        $this->seedTrip(20, 15);
        $this->seedTrip(10, 10);

        $today = date('Y-m-d');
        $todayAt = $today . ' 10:00:00';
        $this->seedReservation($clientId, 'payee', 5000000, $todayAt);
        $this->seedReservation($clientId, 'annulee', 1000000, $todayAt);
        $this->seedReservation($clientId, 'en_attente', 4000000, $todayAt);
        $this->seedReservation(
            $clientId,
            'payee',
            2000000,
            date('Y-m-d', strtotime('-3 days')) . ' 09:00:00'
        );

        $controller = new DashboardController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame('dashboard/index', $this->lastRenderedTemplate());
        $this->assertSame($today, $data['today']);
        $this->assertSame(3, $data['reservationsToday']);
        $this->assertSame(7000000, $data['revenueCents']);
        $this->assertSame(30, $data['totalSeats']);
        $this->assertSame(5, $data['filledSeats']);
        $this->assertSame(16.7, $data['fillRate']);
        $this->assertNotEmpty($data['computedAt']);
        $this->assertCount(7, $data['chartLabels']);
        $this->assertSame(3, $data['chartValues'][6]);
        $this->assertSame(4, array_sum($data['chartValues']));
    }

    public function testDashboardTotalsMatchListPages(): void
    {
        $clientId = $this->seedClient();
        $tripA = $this->seedTrip(20, 15);
        $this->seedTrip(10, 10);

        $today = date('Y-m-d');
        $todayAt = $today . ' 11:00:00';
        $this->seedReservation($clientId, 'payee', 5000000, $todayAt);
        $this->seedReservation($clientId, 'payee', 2500000, $todayAt);
        $this->seedReservation($clientId, 'annulee', 900000, $todayAt);
        $this->db->runQuery(
            'INSERT INTO lignes_reservation
                (reservation_id, trajet_id, quantite, prix_unitaire_centimes, total_ligne_centimes)
             VALUES (1, ?, 3, 2500000, 7500000)',
            [$tripA]
        );

        $dashboard = new DashboardController($this->app, $this->db, $this->session);
        $dashboard->index();
        $data = $this->lastRenderedData();

        $this->withRequest(['date' => $today]);
        $lists = new ReservationController($this->app, $this->db, $this->session);
        $lists->index();
        $listData = $this->lastRenderedData();
        $this->assertSame($data['reservationsToday'], $listData['pagination']['total']);

        $this->withRequest(['statut' => 'payee']);
        $lists->index();
        $paidData = $this->lastRenderedData();
        $paidSum = 0;
        foreach ($paidData['reservations'] as $reservation) {
            $paidSum += (int) $reservation['montant_total_centimes'];
        }
        $this->assertSame($data['revenueCents'], $paidSum);

        $filledSeats = (int) $this->db->fetchField(
            'SELECT COALESCE(SUM(places_total - places_disponibles), 0) FROM trajets'
        );
        $this->assertSame($data['filledSeats'], $filledSeats);
    }

    public function testIndexHandlesWithoutTripsOrReservations(): void
    {
        $controller = new DashboardController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame(0, $data['reservationsToday']);
        $this->assertSame(0, $data['revenueCents']);
        $this->assertSame(0, $data['totalSeats']);
        $this->assertSame(0, $data['filledSeats']);
        $this->assertSame(0.0, $data['fillRate']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 0], $data['chartValues']);
    }

    public function testChartIgnoresReservationsOlderThanSevenDays(): void
    {
        $clientId = $this->seedClient();
        $old = date('Y-m-d', strtotime('-8 days')) . ' 10:00:00';
        $recent = date('Y-m-d', strtotime('-1 day')) . ' 10:00:00';
        $this->seedReservation($clientId, 'en_attente', 1000000, $old);
        $this->seedReservation($clientId, 'en_attente', 1000000, $recent);

        $controller = new DashboardController($this->app, $this->db, $this->session);
        $controller->index();

        $data = $this->lastRenderedData();
        $this->assertSame(1, array_sum($data['chartValues']));
        $this->assertSame(1, $data['chartValues'][5]);
    }
}
