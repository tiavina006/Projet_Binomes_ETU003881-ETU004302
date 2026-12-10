<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class TripController extends BaseController
{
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
        $destination = $this->queryParam('destination');
        $date = $this->queryParam('date');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = '';
        }
        $categoryId = (int) $this->queryParam('categorie_id', '0');

        $sort = $this->queryParam('sort', 'date_depart');
        $dir = strtolower($this->queryParam('dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $page = max(1, (int) $this->queryParam('page', '1'));
        $perPage = 10;

        $allowedSorts = [
            'id' => 't.id',
            'origine' => 't.origine',
            'destination' => 't.destination',
            'date_depart' => 't.date_depart',
            'prix' => 't.prix_centimes',
            'places_total' => 't.places_total',
            'places_disponibles' => 't.places_disponibles',
            'categorie' => 'c.nom',
        ];
        $sortSql = $allowedSorts[$sort] ?? $allowedSorts['date_depart'];

        $clauses = [];
        $params = [];
        if ($search !== '') {
            $clauses[] = '(t.origine LIKE ? OR t.destination LIKE ? OR c.nom LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($destination !== '') {
            $clauses[] = 't.destination LIKE ?';
            $params[] = '%' . $destination . '%';
        }
        if ($date !== '') {
            $clauses[] = 'substr(t.date_depart, 1, 10) = ?';
            $params[] = $date;
        }
        if ($categoryId > 0) {
            $clauses[] = 't.categorie_id = ?';
            $params[] = $categoryId;
        }
        $where = $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses);

        $total = (int) $this->db->fetchField(
            'SELECT COUNT(*)
             FROM trajets t
             JOIN categories c ON c.id = t.categorie_id
             ' . $where,
            $params
        );
        $pagination = $this->paginationData($total, $page, $perPage);

        $trips = $this->db->fetchAll(
            'SELECT t.id, t.categorie_id, t.origine, t.destination, t.date_depart,
                    t.prix_centimes, t.places_total, t.places_disponibles,
                    c.nom AS categorie_nom
             FROM trajets t
             JOIN categories c ON c.id = t.categorie_id
             ' . $where . '
             ORDER BY ' . $sortSql . ' ' . $dir . ', t.id ASC
             LIMIT ? OFFSET ?',
            array_merge($params, [$pagination['perPage'], ($pagination['page'] - 1) * $pagination['perPage']])
        );

        $categories = $this->db->fetchAll('SELECT id, nom FROM categories ORDER BY nom ASC');

        $this->renderPage('trips/index', [
            'title' => "Trajets — RideM'lamina",
            'trips' => $trips,
            'categories' => $categories,
            'filters' => [
                'q' => $search,
                'destination' => $destination,
                'date' => $date,
                'categorie_id' => $categoryId > 0 ? (string) $categoryId : '',
            ],
            'sort' => $sort,
            'dir' => strtolower($dir),
            'pagination' => $pagination,
        ]);
    }

    public function show(int|string $id): void
    {
        $id = (int) $id;
        $trip = $this->findTripOr404($id);
        if ($trip === []) {
            return;
        }

        // One join query for the whole page: no per-reservation queries (N+1).
        $lines = $this->db->fetchAll(
            'SELECT r.id AS reservation_id, r.statut, r.montant_total_centimes,
                    r.notes AS reservation_notes, r.cree_le AS reservation_cree_le,
                    lr.quantite, lr.prix_unitaire_centimes, lr.total_ligne_centimes,
                    cl.id AS client_id, cl.prenom AS client_prenom, cl.nom AS client_nom,
                    cl.telephone AS client_telephone
             FROM lignes_reservation lr
             JOIN reservations r ON r.id = lr.reservation_id
             JOIN clients cl ON cl.id = r.client_id
             WHERE lr.trajet_id = ?
             ORDER BY r.cree_le DESC, r.id DESC',
            [$id]
        );

        $reservationIds = [];
        $seatsBooked = 0;
        $revenue = 0;
        foreach ($lines as $line) {
            $reservationIds[(int) ($line['reservation_id'] ?? 0)] = true;
            $seatsBooked += (int) ($line['quantite'] ?? 0);
            $revenue += (int) ($line['total_ligne_centimes'] ?? 0);
        }

        $this->renderPage('trips/show', [
            'title' => $trip['origine'] . ' → ' . $trip['destination'] . " — Trajet",
            'trip' => $trip,
            'reservationLines' => $lines,
            'reservationCount' => count($reservationIds),
            'seatsBooked' => $seatsBooked,
            'revenue' => $revenue,
        ]);
    }

    public function createForm(): void
    {
        $this->renderForm('create', $this->emptyTrip(), [], 'trip_create');
    }

    public function store(): void
    {
        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('trajets/nouveau');
            return;
        }

        $trip = $this->tripFromRequest();
        $trip = $this->applyAvailableDefault($trip);
        $errors = $this->validate($trip, null);
        if ($errors !== []) {
            $this->renderForm('create', $trip, $errors, 'trip_create');
            return;
        }

        if (!$this->consumeFormToken('trip_create')) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé. Vérifiez la liste avant de recommencer.');
            $this->redirectTo('trajets');
            return;
        }

        $values = $this->databaseValues($trip);
        $this->db->runQuery(
            "INSERT INTO trajets
                (categorie_id, origine, destination, date_depart, prix_centimes,
                 places_total, places_disponibles, cree_le, modifie_le)
             VALUES (?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
            [
                $values['categorie_id'],
                $values['origine'],
                $values['destination'],
                $values['date_depart'],
                $values['prix_centimes'],
                $values['places_total'],
                $values['places_disponibles'],
            ]
        );

        $this->flash('success', 'Trajet créé avec succès.');
        $this->redirectTo('trajets');
    }

    public function editForm(int|string $id): void
    {
        $id = (int) $id;
        $trip = $this->findTripOr404($id);
        if ($trip === []) {
            return;
        }

        $this->renderForm('edit', $this->tripFormData($trip), [], 'trip_edit_' . $id);
    }

    public function update(int|string $id): void
    {
        $id = (int) $id;
        if ($this->findTripOr404($id) === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('trajets/' . $id . '/modifier');
            return;
        }

        $trip = $this->tripFromRequest();
        $trip['id'] = $id;
        $trip = $this->applyAvailableDefault($trip);
        $errors = $this->validate($trip, $id);
        if ($errors !== []) {
            $this->renderForm('edit', $trip, $errors, 'trip_edit_' . $id);
            return;
        }

        if (!$this->consumeFormToken('trip_edit_' . $id)) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé. Vérifiez la liste avant de recommencer.');
            $this->redirectTo('trajets');
            return;
        }

        $values = $this->databaseValues($trip);
        $this->db->runQuery(
            "UPDATE trajets
             SET categorie_id = ?, origine = ?, destination = ?, date_depart = ?,
                 prix_centimes = ?, places_total = ?, places_disponibles = ?,
                 modifie_le = datetime('now')
             WHERE id = ?",
            [
                $values['categorie_id'],
                $values['origine'],
                $values['destination'],
                $values['date_depart'],
                $values['prix_centimes'],
                $values['places_total'],
                $values['places_disponibles'],
                $id,
            ]
        );

        $this->flash('success', 'Trajet modifié avec succès.');
        $this->redirectTo('trajets/' . $id);
    }

    public function confirmDelete(int|string $id): void
    {
        $id = (int) $id;
        $trip = $this->findTripOr404($id);
        if ($trip === []) {
            return;
        }

        $lineCount = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM lignes_reservation WHERE trajet_id = ?',
            [$id]
        );

        $this->renderPage('trips/delete', [
            'title' => "Supprimer le trajet — RideM'lamina",
            'trip' => $trip,
            'lineCount' => $lineCount,
            'formToken' => $this->issueFormToken('trip_delete_' . $id),
        ]);
    }

    public function destroy(int|string $id): void
    {
        $id = (int) $id;
        $trip = $this->findTripOr404($id);
        if ($trip === []) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('trajets/' . $id . '/supprimer');
            return;
        }

        $lineCount = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM lignes_reservation WHERE trajet_id = ?',
            [$id]
        );
        if ($lineCount > 0) {
            $this->flash('error', 'Suppression impossible : ce trajet possède des réservations. Annulez ou réaffectez ces réservations avant de recommencer.');
            $this->redirectTo('trajets/' . $id . '/supprimer');
            return;
        }

        if (!$this->consumeFormToken('trip_delete_' . $id)) {
            $this->flash('error', 'Ce formulaire a déjà été envoyé.');
            $this->redirectTo('trajets');
            return;
        }

        try {
            $this->db->runQuery('DELETE FROM trajets WHERE id = ?', [$id]);
        } catch (\Throwable $e) {
            $this->flash('error', 'La suppression a échoué. Veuillez réessayer.');
            $this->redirectTo('trajets/' . $id . '/supprimer');
            return;
        }

        $this->audit('trip.deleted', $id, [
            'origine' => (string) ($trip['origine'] ?? ''),
            'destination' => (string) ($trip['destination'] ?? ''),
            'date_depart' => (string) ($trip['date_depart'] ?? ''),
        ]);

        $this->flash('success', 'Trajet supprimé avec succès.');
        $this->redirectTo('trajets');
    }

    /**
     * @param array<string,mixed> $details
     */
    private function audit(string $action, int $entityId, array $details = []): void
    {
        if ($this->auditLog === null) {
            return;
        }
        $this->auditLog->record($action, 'trajet', $entityId, $details);
    }

    /**
     * @param array<string,mixed> $trip
     * @param array<string,string> $errors
     */
    private function renderForm(string $mode, array $trip, array $errors, string $tokenForm): void
    {
        $isEdit = $mode === 'edit';
        $id = (int) ($trip['id'] ?? 0);
        $categories = $this->db->fetchAll('SELECT id, nom FROM categories ORDER BY nom ASC');

        $this->renderPage('trips/form', [
            'title' => $isEdit ? "Modifier le trajet — RideM'lamina" : "Nouveau trajet — RideM'lamina",
            'mode' => $mode,
            'trip' => $trip,
            'categories' => $categories,
            'errors' => $errors,
            'formAction' => $isEdit ? $this->baseUrl() . 'trajets/' . $id : $this->baseUrl() . 'trajets',
            'formToken' => $this->issueFormToken($tokenForm),
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    private function findTripOr404(int $id): array
    {
        $row = $this->db->fetchRow(
            'SELECT t.id, t.categorie_id, t.origine, t.destination, t.date_depart,
                    t.prix_centimes, t.places_total, t.places_disponibles,
                    t.cree_le, t.modifie_le, c.nom AS categorie_nom, c.description AS categorie_description
             FROM trajets t
             JOIN categories c ON c.id = t.categorie_id
             WHERE t.id = ?',
            [$id]
        );

        return $this->rowOr404($row, "Le trajet demandé n'existe pas ou a été supprimé.");
    }

    /**
     * @return array<string,string>
     */
    private function tripFromRequest(): array
    {
        return [
            'categorie_id' => $this->postParam('categorie_id'),
            'origine' => $this->postParam('origine'),
            'destination' => $this->postParam('destination'),
            'date_depart' => $this->postParam('date_depart'),
            'prix_ariary' => str_replace(',', '.', $this->postParam('prix_ariary')),
            'places_total' => $this->postParam('places_total'),
            'places_disponibles' => $this->postParam('places_disponibles'),
        ];
    }

    /**
     * @param array<string,mixed> $trip
     * @return array<string,mixed>
     */
    private function applyAvailableDefault(array $trip): array
    {
        if (($trip['places_disponibles'] ?? '') === '' && ($trip['places_total'] ?? '') !== '') {
            $trip['places_disponibles'] = $trip['places_total'];
        }
        return $trip;
    }

    /**
     * @param array<string,mixed> $trip
     * @return array<string,string>
     */
    private function validate(array $trip, ?int $ignoreId): array
    {
        $errors = [];

        $categoryId = (int) ($trip['categorie_id'] ?? 0);
        if ($categoryId <= 0) {
            $errors['categorie_id'] = 'La catégorie est obligatoire.';
        } else {
            $exists = $this->db->fetchField('SELECT id FROM categories WHERE id = ?', [$categoryId]);
            if ($exists === false) {
                $errors['categorie_id'] = "La catégorie sélectionnée n'existe pas.";
            }
        }

        $origine = trim((string) ($trip['origine'] ?? ''));
        $destination = trim((string) ($trip['destination'] ?? ''));
        if ($origine === '') {
            $errors['origine'] = "L'origine est obligatoire.";
        } elseif (mb_strlen($origine) > 100) {
            $errors['origine'] = "L'origine ne doit pas dépasser 100 caractères.";
        }
        if ($destination === '') {
            $errors['destination'] = 'La destination est obligatoire.';
        } elseif (mb_strlen($destination) > 100) {
            $errors['destination'] = 'La destination ne doit pas dépasser 100 caractères.';
        } elseif (mb_strtolower($destination) === mb_strtolower($origine)) {
            $errors['destination'] = "La destination doit être différente de l'origine.";
        }

        if ($this->normalizeDate((string) ($trip['date_depart'] ?? '')) === null) {
            $errors['date_depart'] = 'Saisissez une date et une heure valides.';
        }

        $price = (string) ($trip['prix_ariary'] ?? '');
        if ($price === '' || !preg_match('/^\d+(?:\.\d{1,2})?$/', $price)) {
            $errors['prix_ariary'] = 'Saisissez un prix valide en Ariary (nombre positif).';
        }

        $placesTotal = $this->parsePositiveInt((string) ($trip['places_total'] ?? ''));
        if ($placesTotal === null) {
            $errors['places_total'] = 'Le nombre total de places doit être un entier supérieur ou égal à 0.';
        }

        $placesAvailable = $this->parsePositiveInt((string) ($trip['places_disponibles'] ?? ''));
        if ($placesAvailable === null) {
            $errors['places_disponibles'] = 'Le nombre de places disponibles doit être un entier positif ou nul.';
        } elseif ($placesTotal !== null && $placesAvailable > $placesTotal) {
            $errors['places_disponibles'] = 'Les places disponibles ne peuvent pas dépasser le nombre total de places.';
        }

        if ($ignoreId !== null && $placesTotal !== null) {
            $booked = (int) $this->db->fetchField(
                'SELECT COALESCE(SUM(quantite), 0) FROM lignes_reservation WHERE trajet_id = ?',
                [$ignoreId]
            );
            if ($placesTotal < $booked) {
                $errors['places_total'] = 'Le total ne peut pas être inférieur aux ' . $booked . ' place(s) déjà réservée(s).';
            }
        }

        return $errors;
    }

    /**
     * @param array<string,mixed> $trip
     * @return array{categorie_id:int,origine:string,destination:string,date_depart:string,prix_centimes:int,places_total:int,places_disponibles:int}
     */
    private function databaseValues(array $trip): array
    {
        $date = $this->normalizeDate((string) ($trip['date_depart'] ?? ''));
        $price = (float) str_replace(',', '.', (string) ($trip['prix_ariary'] ?? '0'));

        return [
            'categorie_id' => (int) ($trip['categorie_id'] ?? 0),
            'origine' => trim((string) ($trip['origine'] ?? '')),
            'destination' => trim((string) ($trip['destination'] ?? '')),
            'date_depart' => $date ?? '',
            'prix_centimes' => (int) round($price * 100),
            'places_total' => (int) ($this->parsePositiveInt((string) ($trip['places_total'] ?? '')) ?? 0),
            'places_disponibles' => (int) ($this->parsePositiveInt((string) ($trip['places_disponibles'] ?? '')) ?? 0),
        ];
    }

    private function normalizeDate(string $value): ?string
    {
        $value = trim(str_replace('T', ' ', $value));
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})(?::(\d{2}))?$/', $value, $matches)) {
            return null;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];
        $hour = (int) $matches[4];
        $minute = (int) $matches[5];
        $second = isset($matches[6]) && $matches[6] !== '' ? (int) $matches[6] : 0;

        if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);
    }

    private function parsePositiveInt(string $value): ?int
    {
        if (!preg_match('/^\d{1,6}$/', $value)) {
            return null;
        }

        return (int) $value;
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function tripFormData(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'categorie_id' => (string) ($row['categorie_id'] ?? ''),
            'origine' => (string) ($row['origine'] ?? ''),
            'destination' => (string) ($row['destination'] ?? ''),
            'date_depart' => $this->toDateTimeLocal((string) ($row['date_depart'] ?? '')),
            'prix_ariary' => $this->centsToAriaryInput((int) ($row['prix_centimes'] ?? 0)),
            'places_total' => (string) ($row['places_total'] ?? ''),
            'places_disponibles' => (string) ($row['places_disponibles'] ?? ''),
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function emptyTrip(): array
    {
        return [
            'id' => 0,
            'categorie_id' => '',
            'origine' => '',
            'destination' => '',
            'date_depart' => '',
            'prix_ariary' => '',
            'places_total' => '',
            'places_disponibles' => '',
        ];
    }
}
