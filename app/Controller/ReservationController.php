<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ReservationController extends BaseController
{
    /** @var array<int,string> */
    private const STATUSES = ['en_attente', 'confirmee', 'annulee', 'payee'];

    /** Query parameters kept when returning to the filtered list. */
    private const LIST_PARAMS = ['q', 'statut', 'date', 'sort', 'dir', 'page'];

    /** Whitelisted sort keys mapped to safe SQL expressions. */
    private const SORTS = [
        'id' => 'r.id',
        'client' => 'cl.nom',
        'statut' => 'r.statut',
        'date' => 'r.cree_le',
        'montant' => 'r.montant_total_centimes',
        'places' => 'places',
    ];

    private const DEFAULT_SORT = 'date';
    private const DEFAULT_DIR = 'desc';

    private SimplePdo $db;
    private ?AuditLog $auditLog;

    /** @param Engine $app */
    public function __construct(Engine $app, SimplePdo $db, Session $session, ?AuditLog $auditLog = null)
    {
        parent::__construct($app, $session);
        $this->db = $db;
        $this->auditLog = $auditLog;
    }

    public function index(): void
    {
        $search = $this->queryParam('q');
        $statut = $this->queryParam('statut');
        if (!in_array($statut, self::STATUSES, true)) {
            $statut = '';
        }
        $date = $this->queryParam('date');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = '';
        }

        $sort = $this->queryParam('sort', self::DEFAULT_SORT);
        if (!array_key_exists($sort, self::SORTS)) {
            $sort = self::DEFAULT_SORT;
        }
        $dir = strtolower($this->queryParam('dir', self::DEFAULT_DIR)) === 'asc' ? 'ASC' : 'DESC';
        $page = max(1, (int) $this->queryParam('page', '1'));
        $perPage = 10;

        $clauses = ['r.deleted_at IS NULL'];
        $params = [];
        if ($search !== '') {
            $like = '%' . $search . '%';
            $clauses[] = '(cl.prenom LIKE ? OR cl.nom LIKE ? OR cl.telephone LIKE ? OR r.notes LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($statut !== '') {
            $clauses[] = 'r.statut = ?';
            $params[] = $statut;
        }
        if ($date !== '') {
            $clauses[] = 'substr(r.cree_le, 1, 10) = ?';
            $params[] = $date;
        }
        $where = 'WHERE ' . implode(' AND ', $clauses);

        $total = (int) $this->db->fetchField(
            'SELECT COUNT(*)
             FROM reservations r
             JOIN clients cl ON cl.id = r.client_id
             ' . $where,
            $params
        );
        $pagination = $this->paginationData($total, $page, $perPage);

        $sortSql = self::SORTS[$sort];
        $rows = $this->db->fetchAll(
            'SELECT r.id, r.client_id, r.statut, r.montant_total_centimes, r.notes, r.cree_le,
                    cl.prenom AS client_prenom, cl.nom AS client_nom, cl.telephone AS client_telephone,
                    COALESCE(SUM(lr.quantite), 0) AS places,
                    COUNT(lr.id) AS nb_lignes
             FROM reservations r
             JOIN clients cl ON cl.id = r.client_id
             LEFT JOIN lignes_reservation lr ON lr.reservation_id = r.id
             ' . $where . '
             GROUP BY r.id, r.client_id, r.statut, r.montant_total_centimes, r.notes, r.cree_le,
                      cl.prenom, cl.nom, cl.telephone
             ORDER BY ' . $sortSql . ' ' . $dir . ', r.id DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [$pagination['perPage'], ($pagination['page'] - 1) * $pagination['perPage']])
        );
        $reservations = array_map(fn ($row): array => $this->rowToArray($row), $rows);

        $listParams = $this->listParams($search, $statut, $date, $sort, strtolower($dir));
        $returnTo = http_build_query(array_merge(
            $listParams,
            $pagination['page'] > 1 ? ['page' => $pagination['page']] : []
        ));

        $this->renderPage('reservations/index', [
            'title' => "Réservations — RideM'lamina",
            'reservations' => $reservations,
            'filters' => ['q' => $search, 'statut' => $statut, 'date' => $date],
            'sort' => $sort,
            'dir' => strtolower($dir),
            'pagination' => $pagination,
            'paginationBase' => $this->baseUrl() . 'reservations',
            'paginationQuery' => $listParams,
            'returnTo' => $returnTo,
            'trashCount' => $this->trashCount(),
        ]);
    }

    public function show(int|string $id): void
    {
        $id = (int) $id;
        $reservation = $this->findReservationOr404($id);
        if ($reservation === null) {
            return;
        }

        $lines = $this->reservationLines($id);
        $seats = 0;
        $total = 0;
        foreach ($lines as $line) {
            $seats += (int) ($line['quantite'] ?? 0);
            $total += (int) ($line['total_ligne_centimes'] ?? 0);
        }

        $this->renderPage('reservations/show', [
            'title' => 'Réservation #' . $id . " — RideM'lamina",
            'reservation' => $reservation,
            'lines' => $lines,
            'seats' => $seats,
            'computedTotal' => $total,
            'history' => $this->reservationHistory($id),
            'returnTo' => $this->returnQuery(),
        ]);
    }

    public function createForm(): void
    {
        $clientId = (int) $this->queryParam('client_id', '0');
        $reservation = $this->emptyReservation();
        $reservation['client_id'] = $clientId > 0 ? (string) $clientId : '';

        $this->renderForm($reservation, $this->emptyLines(3), [], 200);
    }

    public function store(): void
    {
        $returnTo = $this->returnQuery();

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo($this->newPath($returnTo));
            return;
        }

        $reservation = $this->reservationFromRequest();
        $lines = $this->linesFromRequest();
        $errors = $this->validate($reservation, $lines);
        if ($errors !== []) {
            $this->renderForm($reservation, $lines === [] ? $this->emptyLines(3) : $lines, $errors, 422);
            return;
        }

        if (!$this->consumeFormToken('reservation_create')) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé. Vérifiez la liste avant de recommencer.');
            $this->redirectTo($this->listPath($returnTo));
            return;
        }

        try {
            $reservationId = (int) $this->db->transaction(function (SimplePdo $db) use ($reservation, $lines): int {
                $total = 0;
                $prepared = [];
                foreach ($lines as $line) {
                    $trajetId = (int) $line['trajet_id'];
                    $quantity = (int) $line['quantite'];

                    $trip = $db->fetchRow(
                        'SELECT id, origine, destination, prix_centimes, places_disponibles FROM trajets WHERE id = ?',
                        [$trajetId]
                    );
                    if ($trip === null) {
                        throw new \DomainException("Un des trajets sélectionnés n'existe plus.");
                    }

                    $price = (int) ($trip['prix_centimes'] ?? 0);
                    $label = trim((string) ($trip['origine'] ?? '') . ' → ' . (string) ($trip['destination'] ?? ''));

                    $statement = $db->runQuery(
                        "UPDATE trajets
                         SET places_disponibles = places_disponibles - ?, modifie_le = datetime('now')
                         WHERE id = ? AND places_disponibles >= ?",
                        [$quantity, $trajetId, $quantity]
                    );
                    if ($statement->rowCount() < 1) {
                        throw new \DomainException(
                            'Places insuffisantes pour le trajet ' . $label
                            . ' (demandé : ' . $quantity . ').'
                        );
                    }

                    $lineTotal = $price * $quantity;
                    $total += $lineTotal;
                    $prepared[] = [
                        'trajet_id' => $trajetId,
                        'quantite' => $quantity,
                        'prix' => $price,
                        'total' => $lineTotal,
                    ];
                }

                $userId = $this->session->get('auth.user_id');
                $db->runQuery(
                    "INSERT INTO reservations
                        (client_id, utilisateur_id, statut, montant_total_centimes, notes, cree_le, modifie_le)
                     VALUES (?, ?, 'en_attente', ?, ?, datetime('now'), datetime('now'))",
                    [
                        (int) $reservation['client_id'],
                        is_numeric($userId) ? (int) $userId : null,
                        $total,
                        $reservation['notes'] !== '' ? $reservation['notes'] : null,
                    ]
                );

                $reservationId = (int) $db->lastInsertId();

                foreach ($prepared as $line) {
                    $db->runQuery(
                        "INSERT INTO lignes_reservation
                            (reservation_id, trajet_id, quantite, prix_unitaire_centimes,
                             total_ligne_centimes, cree_le, modifie_le)
                         VALUES (?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
                        [
                            $reservationId,
                            $line['trajet_id'],
                            $line['quantite'],
                            $line['prix'],
                            $line['total'],
                        ]
                    );
                }

                $this->recordStatusChange($db, $reservationId, null, 'en_attente', 'Création de la réservation');

                return $reservationId;
            });
        } catch (\DomainException $e) {
            $this->renderForm($reservation, $lines, ['lignes' => $e->getMessage()], 422);
            return;
        } catch (\Throwable $e) {
            $this->flash('error', "La réservation n'a pas pu être enregistrée. Veuillez réessayer.");
            $this->redirectTo($this->newPath($returnTo));
            return;
        }

        $this->flash('success', 'Réservation créée avec succès.');
        $this->redirectTo($this->showPath($reservationId, $returnTo));
    }

    public function confirmCancel(int|string $id): void
    {
        $id = (int) $id;
        $reservation = $this->findReservationOr404($id);
        if ($reservation === null) {
            return;
        }

        $returnTo = $this->returnQuery();
        if (($reservation['statut'] ?? '') === 'annulee') {
            $this->flash('error', 'Cette réservation est déjà annulée.');
            $this->redirectTo($this->showPath($id, $returnTo));
            return;
        }

        $this->renderPage('reservations/cancel', [
            'title' => 'Annuler la réservation #' . $id . " — RideM'lamina",
            'reservation' => $reservation,
            'lines' => $this->reservationLines($id),
            'formToken' => $this->issueFormToken('reservation_cancel_' . $id),
            'returnTo' => $returnTo,
        ]);
    }

    public function cancel(int|string $id): void
    {
        $id = (int) $id;
        $reservation = $this->findReservationOr404($id);
        if ($reservation === null) {
            return;
        }

        $returnTo = $this->returnQuery();

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo($this->cancelPath($id, $returnTo));
            return;
        }

        if (($reservation['statut'] ?? '') === 'annulee') {
            $this->flash('error', 'Cette réservation est déjà annulée.');
            $this->redirectTo($this->showPath($id, $returnTo));
            return;
        }

        if (!$this->consumeFormToken('reservation_cancel_' . $id)) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo($this->showPath($id, $returnTo));
            return;
        }

        try {
            $this->db->transaction(function (SimplePdo $db) use ($id, $reservation): void {
                $oldStatus = (string) ($reservation['statut'] ?? '');
                $updated = $db->runQuery(
                    "UPDATE reservations
                     SET statut = 'annulee', modifie_le = datetime('now')
                     WHERE id = ? AND statut <> 'annulee' AND deleted_at IS NULL",
                    [$id]
                );
                if ($updated->rowCount() < 1) {
                    throw new \DomainException('Cette réservation est déjà annulée.');
                }

                $lines = $db->fetchAll('SELECT trajet_id, quantite FROM lignes_reservation WHERE reservation_id = ?', [$id]);
                foreach ($lines as $line) {
                    $this->restoreSeats(
                        $db,
                        (int) ($line['trajet_id'] ?? 0),
                        (int) ($line['quantite'] ?? 0)
                    );
                }

                $this->recordStatusChange($db, $id, $oldStatus, 'annulee', 'Annulation de la réservation');
            });
        } catch (\DomainException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirectTo($this->showPath($id, $returnTo));
            return;
        } catch (\Throwable $e) {
            $this->flash('error', "L'annulation a échoué. Veuillez réessayer.");
            $this->redirectTo($this->showPath($id, $returnTo));
            return;
        }

        $this->flash('success', 'Réservation annulée. Les places ont été remises à disposition.');
        $this->redirectTo($this->showPath($id, $returnTo));
    }

    public function confirmDelete(int|string $id): void
    {
        $id = (int) $id;
        $reservation = $this->findReservationOr404($id);
        if ($reservation === null) {
            return;
        }

        $this->renderPage('reservations/delete', [
            'title' => 'Supprimer la réservation #' . $id . " — RideM'lamina",
            'reservation' => $reservation,
            'lines' => $this->reservationLines($id),
            'formToken' => $this->issueFormToken('reservation_delete_' . $id),
            'returnTo' => $this->returnQuery(),
        ]);
    }

    public function destroy(int|string $id): void
    {
        $id = (int) $id;
        $reservation = $this->findReservationOr404($id);
        if ($reservation === null) {
            return;
        }

        $returnTo = $this->returnQuery();

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo($this->deletePath($id, $returnTo));
            return;
        }

        if (!$this->consumeFormToken('reservation_delete_' . $id)) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo($this->showPath($id, $returnTo));
            return;
        }

        try {
            $this->db->transaction(function (SimplePdo $db) use ($id): void {
                $row = $db->fetchRow('SELECT statut, deleted_at FROM reservations WHERE id = ?', [$id]);
                if ($row === null) {
                    throw new \DomainException("La réservation demandée n'existe plus.");
                }
                if ((string) ($row['deleted_at'] ?? '') !== '') {
                    throw new \DomainException('Cette réservation est déjà dans la corbeille.');
                }

                $oldStatus = (string) ($row['statut'] ?? '');
                $newStatus = $oldStatus === 'annulee' ? $oldStatus : 'annulee';

                if ($oldStatus !== 'annulee') {
                    $lines = $db->fetchAll(
                        'SELECT trajet_id, quantite FROM lignes_reservation WHERE reservation_id = ?',
                        [$id]
                    );
                    foreach ($lines as $line) {
                        $this->restoreSeats(
                            $db,
                            (int) ($line['trajet_id'] ?? 0),
                            (int) ($line['quantite'] ?? 0)
                        );
                    }
                }

                $db->runQuery(
                    "UPDATE reservations
                     SET statut = ?, deleted_at = datetime('now'), modifie_le = datetime('now')
                     WHERE id = ? AND deleted_at IS NULL",
                    [$newStatus, $id]
                );

                $this->recordStatusChange(
                    $db,
                    $id,
                    $oldStatus,
                    $newStatus,
                    $oldStatus === 'annulee'
                        ? 'Mise en corbeille de la réservation'
                        : 'Annulation et mise en corbeille de la réservation'
                );
            });
        } catch (\DomainException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirectTo($this->listPath($returnTo));
            return;
        } catch (\Throwable $e) {
            $this->flash('error', 'La suppression a échoué. Veuillez réessayer.');
            $this->redirectTo($this->deletePath($id, $returnTo));
            return;
        }

        $this->audit('reservation.soft_deleted', $id);
        $this->flash('success', 'Réservation déplacée dans la corbeille.');
        $this->redirectTo($this->listPath($returnTo));
    }

    /**
     * @param array<string,string> $reservation
     * @param array<int,array{trajet_id:string,quantite:string}> $lines
     * @param array<string,string> $errors
     */
    private function renderForm(array $reservation, array $lines, array $errors, int $status): void
    {
        $clientRows = $this->db->fetchAll(
            'SELECT id, prenom, nom, telephone FROM clients WHERE deleted_at IS NULL ORDER BY nom ASC, prenom ASC'
        );
        $tripRows = $this->db->fetchAll(
            'SELECT id, origine, destination, date_depart, prix_centimes, places_total, places_disponibles
             FROM trajets
             ORDER BY date_depart ASC, id ASC'
        );
        $clients = array_map(fn ($row): array => $this->rowToArray($row), $clientRows);
        $trips = array_map(fn ($row): array => $this->rowToArray($row), $tripRows);

        $this->renderPage('reservations/form', [
            'title' => "Nouvelle réservation — RideM'lamina",
            'reservation' => $reservation,
            'lines' => $lines,
            'clients' => $clients,
            'trips' => $trips,
            'errors' => $errors,
            'formAction' => $this->baseUrl() . 'reservations',
            'formToken' => $this->issueFormToken('reservation_create'),
            'returnTo' => $this->returnQuery(),
        ], $status);
    }

    /**
     * Give reserved seats back without ever exceeding the trip total.
     */
    private function restoreSeats(SimplePdo $db, int $trajetId, int $quantity): void
    {
        if ($trajetId <= 0 || $quantity <= 0) {
            return;
        }

        $db->runQuery(
            "UPDATE trajets
             SET places_disponibles = CASE
                    WHEN places_disponibles + ? > places_total THEN places_total
                    ELSE places_disponibles + ?
                 END,
                 modifie_le = datetime('now')
             WHERE id = ?",
            [$quantity, $quantity, $trajetId]
        );
    }

    public function trash(): void
    {
        $page = max(1, (int) $this->queryParam('page', '1'));
        $perPage = 10;
        $total = (int) $this->db->fetchField('SELECT COUNT(*) FROM reservations WHERE deleted_at IS NOT NULL');
        $pagination = $this->paginationData($total, $page, $perPage);

        $rows = $this->db->fetchAll(
            'SELECT r.id, r.client_id, r.statut, r.montant_total_centimes, r.deleted_at, r.cree_le,
                    cl.prenom AS client_prenom, cl.nom AS client_nom, cl.telephone AS client_telephone,
                    COALESCE(SUM(lr.quantite), 0) AS places
             FROM reservations r
             LEFT JOIN clients cl ON cl.id = r.client_id
             LEFT JOIN lignes_reservation lr ON lr.reservation_id = r.id
             WHERE r.deleted_at IS NOT NULL
             GROUP BY r.id, r.client_id, r.statut, r.montant_total_centimes, r.deleted_at, r.cree_le,
                      cl.prenom, cl.nom, cl.telephone
             ORDER BY r.deleted_at DESC, r.id DESC
             LIMIT ? OFFSET ?',
            [$pagination['perPage'], ($pagination['page'] - 1) * $pagination['perPage']]
        );
        $reservations = array_map(fn ($row): array => $this->rowToArray($row), $rows);

        $this->renderPage('reservations/trash', [
            'title' => "Corbeille réservations — RideM'lamina",
            'reservations' => $reservations,
            'pagination' => $pagination,
            'paginationBase' => $this->baseUrl() . 'reservations/corbeille',
            'paginationQuery' => [],
        ]);
    }

    public function restore(int|string $id): void
    {
        $id = (int) $id;
        $reservation = $this->findReservationRow($id, true);
        if ($reservation === null) {
            $this->notFoundPage("La réservation demandée n'existe pas ou a été supprimée.");
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('reservations/corbeille');
            return;
        }

        if ((string) ($reservation['deleted_at'] ?? '') === '') {
            $this->flash('error', "Cette réservation n'est pas dans la corbeille.");
            $this->redirectTo('reservations/' . $id);
            return;
        }

        try {
            $this->db->transaction(function (SimplePdo $db) use ($id, $reservation): void {
                $row = $db->fetchRow(
                    'SELECT id, statut, deleted_at FROM reservations WHERE id = ?',
                    [$id]
                );
                if ($row === null || (string) ($row['deleted_at'] ?? '') === '') {
                    throw new \DomainException("Cette réservation n'est pas dans la corbeille.");
                }

                $lines = $db->fetchAll('SELECT trajet_id, quantite FROM lignes_reservation WHERE reservation_id = ?', [$id]);
                foreach ($lines as $line) {
                    $trajetId = (int) ($line['trajet_id'] ?? 0);
                    $quantity = (int) ($line['quantite'] ?? 0);
                    if ($trajetId <= 0 || $quantity <= 0) {
                        continue;
                    }
                    $updated = $db->runQuery(
                        "UPDATE trajets
                         SET places_disponibles = places_disponibles - ?, modifie_le = datetime('now')
                         WHERE id = ? AND places_disponibles >= ?",
                        [$quantity, $trajetId, $quantity]
                    );
                    if ($updated->rowCount() < 1) {
                        $trip = $db->fetchRow('SELECT origine, destination, places_disponibles FROM trajets WHERE id = ?', [$trajetId]);
                        $label = trim((string) ($trip['origine'] ?? '') . ' → ' . (string) ($trip['destination'] ?? ''));
                        $available = (int) ($trip['places_disponibles'] ?? 0);
                        throw new \DomainException(
                            'Restauration impossible : places insuffisantes pour le trajet '
                            . ($label !== '' ? $label : '#' . $trajetId)
                            . ' (' . $available . ' disponible(s), ' . $quantity . ' demandé(s)).'
                        );
                    }
                }

                $oldStatus = (string) ($reservation['statut'] ?? 'en_attente');
                $newStatus = $oldStatus === 'annulee' ? 'en_attente' : $oldStatus;

                $db->runQuery(
                    "UPDATE reservations
                     SET deleted_at = NULL, statut = ?, modifie_le = datetime('now')
                     WHERE id = ? AND deleted_at IS NOT NULL",
                    [$newStatus, $id]
                );

                $this->recordStatusChange(
                    $db,
                    $id,
                    $oldStatus,
                    $newStatus,
                    $oldStatus === 'annulee'
                        ? 'Restauration depuis la corbeille (réouverture en attente)'
                        : 'Restauration depuis la corbeille'
                );
            });
        } catch (\DomainException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirectTo('reservations/corbeille');
            return;
        } catch (\Throwable $e) {
            $this->flash('error', 'La restauration a échoué. Veuillez réessayer.');
            $this->redirectTo('reservations/corbeille');
            return;
        }

        $this->audit('reservation.restored', $id);
        $this->flash('success', 'Réservation restaurée avec succès.');
        $this->redirectTo('reservations/' . $id);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findReservationOr404(int $id): ?array
    {
        $row = $this->findReservationRow($id, false);

        if ($row === null) {
            $this->notFoundPage("La réservation demandée n'existe pas ou a été supprimée.");
            return null;
        }

        return $row;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findReservationRow(int $id, bool $includeDeleted): ?array
    {
        $where = $includeDeleted ? 'WHERE r.id = ?' : 'WHERE r.id = ? AND r.deleted_at IS NULL';
        $row = $this->db->fetchRow(
            'SELECT r.id, r.client_id, r.utilisateur_id, r.statut, r.montant_total_centimes,
                    r.notes, r.cree_le, r.modifie_le, r.deleted_at,
                    cl.prenom AS client_prenom, cl.nom AS client_nom,
                    cl.telephone AS client_telephone, cl.courriel AS client_courriel
             FROM reservations r
             LEFT JOIN clients cl ON cl.id = r.client_id
             ' . $where,
            [$id]
        );

        return $row === null ? null : $this->rowToArray($row);
    }

    private function trashCount(): int
    {
        $count = $this->db->fetchField('SELECT COUNT(*) FROM reservations WHERE deleted_at IS NOT NULL');
        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function reservationHistory(int $reservationId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT h.id, h.ancien_statut, h.nouveau_statut, h.utilisateur_id, h.commentaire, h.cree_le,
                    u.nom AS utilisateur_nom
             FROM historique_reservations h
             LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id
             WHERE h.reservation_id = ?
             ORDER BY h.cree_le DESC, h.id DESC',
            [$reservationId]
        );

        return array_map(fn ($row): array => $this->rowToArray($row), $rows);
    }

    private function recordStatusChange(
        SimplePdo $db,
        int $reservationId,
        ?string $oldStatus,
        string $newStatus,
        string $comment
    ): void {
        $userId = $this->session->get('auth.user_id');
        $db->runQuery(
            "INSERT INTO historique_reservations
                (reservation_id, ancien_statut, nouveau_statut, utilisateur_id, commentaire, cree_le)
             VALUES (?, ?, ?, ?, ?, datetime('now'))",
            [
                $reservationId,
                $oldStatus,
                $newStatus,
                is_numeric($userId) ? (int) $userId : null,
                $comment,
            ]
        );

        if ($this->auditLog !== null) {
            $this->auditLog->record('reservation.status_changed', 'reservation', $reservationId, [
                'ancien_statut' => $oldStatus,
                'nouveau_statut' => $newStatus,
                'commentaire' => $comment,
            ]);
        }
    }

    /**
     * @param array<string,mixed> $details
     */
    private function audit(string $action, int $entityId, array $details = []): void
    {
        if ($this->auditLog === null) {
            return;
        }
        $this->auditLog->record($action, 'reservation', $entityId, $details);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function reservationLines(int $id): array
    {
        $rows = $this->db->fetchAll(
            'SELECT lr.id, lr.trajet_id, lr.quantite, lr.prix_unitaire_centimes,
                    lr.total_ligne_centimes,
                    t.origine, t.destination, t.date_depart, t.places_disponibles
             FROM lignes_reservation lr
             LEFT JOIN trajets t ON t.id = lr.trajet_id
             WHERE lr.reservation_id = ?
             ORDER BY lr.id ASC',
            [$id]
        );

        return array_map(fn ($row): array => $this->rowToArray($row), $rows);
    }

    /**
     * @return array<string,string>
     */
    private function reservationFromRequest(): array
    {
        return [
            'client_id' => $this->postParam('client_id'),
            'notes' => $this->postParam('notes'),
        ];
    }

    /**
     * @return array<int,array{trajet_id:string,quantite:string}>
     */
    private function linesFromRequest(): array
    {
        $data = $this->app->request()->data;
        $raw = $data['lignes'] ?? [];
        if (!is_array($raw)) {
            $raw = [];
        }

        $lines = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }

            $trajetId = isset($row['trajet_id']) && is_scalar($row['trajet_id'])
                ? trim((string) $row['trajet_id'])
                : '';
            $quantity = isset($row['quantite']) && is_scalar($row['quantite'])
                ? trim((string) $row['quantite'])
                : '';

            if ($trajetId === '' && $quantity === '') {
                continue;
            }

            $lines[] = ['trajet_id' => $trajetId, 'quantite' => $quantity];
        }

        return $lines;
    }

    /**
     * @param array<string,string> $reservation
     * @param array<int,array{trajet_id:string,quantite:string}> $lines
     * @return array<string,string>
     */
    private function validate(array $reservation, array $lines): array
    {
        $errors = [];

        $clientId = (int) ($reservation['client_id'] ?? 0);
        if ($clientId <= 0) {
            $errors['client_id'] = 'Sélectionnez un voyageur.';
        } elseif ($this->db->fetchField('SELECT id FROM clients WHERE id = ? AND deleted_at IS NULL', [$clientId]) === false) {
            $errors['client_id'] = "Le voyageur sélectionné n'existe pas.";
        }

        $notes = (string) ($reservation['notes'] ?? '');
        if (mb_strlen($notes) > 1000) {
            $errors['notes'] = 'Les notes ne doivent pas dépasser 1000 caractères.';
        }

        if ($lines === []) {
            $errors['lignes'] = 'Ajoutez au moins une ligne de réservation.';
        }

        foreach ($lines as $index => $line) {
            $trajetId = (int) ($line['trajet_id'] ?? 0);
            if ($trajetId <= 0) {
                $errors['ligne_' . $index . '_trajet_id'] = 'Sélectionnez un trajet.';
                continue;
            }

            $quantity = $this->parseQuantity((string) ($line['quantite'] ?? ''));
            if ($quantity === null) {
                $errors['ligne_' . $index . '_quantite'] = 'Indiquez une quantité entière supérieure à 0.';
                continue;
            }

            $trip = $this->db->fetchRow(
                'SELECT id, origine, destination, places_disponibles FROM trajets WHERE id = ?',
                [$trajetId]
            );
            if ($trip === null) {
                $errors['ligne_' . $index . '_trajet_id'] = "Ce trajet n'existe plus.";
                continue;
            }

            $available = (int) ($trip['places_disponibles'] ?? 0);
            if ($quantity > $available) {
                $errors['ligne_' . $index . '_quantite'] =
                    'Il ne reste que ' . $available . ' place(s) disponible(s) pour ce trajet.';
            }
        }

        return $errors;
    }

    private function parseQuantity(string $value): ?int
    {
        if (!preg_match('/^\d{1,4}$/', $value)) {
            return null;
        }

        $quantity = (int) $value;
        return $quantity > 0 ? $quantity : null;
    }

    /**
     * @return array<string,string>
     */
    private function emptyReservation(): array
    {
        return [
            'client_id' => '',
            'notes' => '',
        ];
    }

    /**
     * @return array<int,array{trajet_id:string,quantite:string}>
     */
    private function emptyLines(int $count): array
    {
        $lines = [];
        for ($i = 0; $i < max(1, $count); $i++) {
            $lines[] = ['trajet_id' => '', 'quantite' => ''];
        }

        return $lines;
    }

    /**
     * @return array<string,string>
     */
    private function listParams(string $search, string $statut, string $date, string $sort, string $dir): array
    {
        $params = array_filter(
            ['q' => $search, 'statut' => $statut, 'date' => $date, 'sort' => $sort, 'dir' => $dir],
            static function (string $value): bool {
                return $value !== '';
            }
        );

        return $params;
    }

    private function listPath(string $returnTo): string
    {
        return 'reservations' . ($returnTo !== '' ? '?' . $returnTo : '');
    }

    private function newPath(string $returnTo): string
    {
        return 'reservations/nouveau' . ($returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '');
    }

    private function showPath(int $id, string $returnTo): string
    {
        return 'reservations/' . $id . ($returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '');
    }

    private function cancelPath(int $id, string $returnTo): string
    {
        return 'reservations/' . $id . '/annuler'
            . ($returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '');
    }

    private function deletePath(int $id, string $returnTo): string
    {
        return 'reservations/' . $id . '/supprimer'
            . ($returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '');
    }

    /**
     * Sanitised list query string supplied by a link or a form.
     *
     * Only whitelisted keys survive, so the value can never turn a redirect
     * into an open redirect or inject arbitrary query parameters.
     */
    private function returnQuery(): string
    {
        $raw = $this->postParam('return_to');
        if ($raw === '') {
            $raw = $this->queryParam('return_to');
        }
        if ($raw === '') {
            return '';
        }

        parse_str($raw, $params);
        $clean = [];
        foreach (self::LIST_PARAMS as $key) {
            $value = $params[$key] ?? null;
            if (!is_scalar($value)) {
                continue;
            }
            $value = (string) $value;

            if ($key === 'dir') {
                $value = strtolower($value) === 'asc' ? 'asc' : 'desc';
            } elseif ($key === 'sort') {
                $value = array_key_exists($value, self::SORTS) ? $value : self::DEFAULT_SORT;
            } elseif ($key === 'statut') {
                $value = in_array($value, self::STATUSES, true) ? $value : '';
            } elseif ($key === 'date') {
                $value = preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
            } elseif ($key === 'page') {
                $value = (string) max(1, (int) $value);
            } elseif ($key === 'q') {
                $value = mb_substr($value, 0, 100);
            }

            if ($value !== '') {
                $clean[$key] = $value;
            }
        }

        return http_build_query($clean);
    }
}
