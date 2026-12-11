<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Dashboard for gestionnaires and administrateurs.
 *
 * All figures are computed from the same tables the list pages read, so the
 * dashboard can be checked against the reservations and trips lists.
 */
class DashboardController extends BaseController
{
    private SimplePdo $db;

    /** @param Engine $app */
    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        parent::__construct($app, $session);
        $this->db = $db;
    }

    public function index(): void
    {
        $today = date('Y-m-d');
        $chartDays = 7;

        $reservationsToday = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM reservations WHERE deleted_at IS NULL AND substr(cree_le, 1, 10) = ?',
            [$today]
        );

        // Recettes = montants encaissés, c'est-à-dire les réservations payées.
        $revenueCents = (int) $this->db->fetchField(
            "SELECT COALESCE(SUM(montant_total_centimes), 0)
             FROM reservations
             WHERE deleted_at IS NULL AND statut = 'payee'"
        );

        $capacity = $this->rowToArray($this->db->fetchRow(
            'SELECT COALESCE(SUM(places_total), 0) AS places_total,
                    COALESCE(SUM(places_disponibles), 0) AS places_disponibles
             FROM trajets'
        ));
        $totalSeats = max(0, (int) ($capacity['places_total'] ?? 0));
        $availableSeats = max(0, (int) ($capacity['places_disponibles'] ?? 0));
        $filledSeats = max(0, $totalSeats - $availableSeats);
        $fillRate = $totalSeats > 0 ? round($filledSeats * 100 / $totalSeats, 1) : 0.0;

        $firstDayTimestamp = strtotime($today . ' -' . ($chartDays - 1) . ' days');
        $firstDay = date('Y-m-d', $firstDayTimestamp === false ? time() : $firstDayTimestamp);
        $chartRows = $this->db->fetchAll(
            'SELECT substr(cree_le, 1, 10) AS jour, COUNT(*) AS total
             FROM reservations
             WHERE deleted_at IS NULL AND substr(cree_le, 1, 10) >= ? AND substr(cree_le, 1, 10) <= ?
             GROUP BY jour',
            [$firstDay, $today]
        );
        $countsByDay = [];
        foreach ($chartRows as $row) {
            $data = $this->rowToArray($row);
            $countsByDay[(string) ($data['jour'] ?? '')] = (int) ($data['total'] ?? 0);
        }

        $dayNames = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
        $chartLabels = [];
        $chartValues = [];
        for ($offset = $chartDays - 1; $offset >= 0; $offset--) {
            $timestamp = strtotime($today . ' -' . $offset . ' days');
            if ($timestamp === false) {
                $timestamp = time();
            }
            $day = date('Y-m-d', $timestamp);
            $chartLabels[] = $dayNames[(int) date('w', $timestamp)] . ' ' . date('d/m', $timestamp);
            $chartValues[] = $countsByDay[$day] ?? 0;
        }

        $this->renderPage('dashboard/index', [
            'title' => "Tableau de bord — RideM'lamina",
            'today' => $today,
            'todayLabel' => date('d/m/Y', (int) strtotime($today)),
            'computedAt' => date('d/m/Y à H:i'),
            'reservationsToday' => $reservationsToday,
            'revenueCents' => $revenueCents,
            'totalSeats' => $totalSeats,
            'availableSeats' => $availableSeats,
            'filledSeats' => $filledSeats,
            'fillRate' => $fillRate,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
        ]);
    }
}
