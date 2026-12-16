<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class CustomerController extends BaseController
{
    /** Query parameters kept when returning to the filtered list. */
    private const LIST_PARAMS = ['q', 'contact', 'adresse', 'sort', 'dir', 'page'];

    /** @var array<int,string> */
    private const SORTS = ['nom', 'prenom', 'telephone', 'courriel', 'adresse', 'cree_le'];

    private SimplePdo $db;
    private ?AuditLog $auditLog;

    /** @param Engine $app */
    public function __construct(Engine $app, SimplePdo $db, Session $session, ?AuditLog $auditLog = null)
    {
        parent::__construct($app, $session);
        $this->db = $db;
        $this->auditLog = $auditLog;
    }

    private function clients(): Client
    {
        return new Client($this->db);
    }

    public function index(): void
    {
        $search = $this->queryParam('q');
        $contact = $this->queryParam('contact');
        if (!in_array($contact, ['avec', 'sans'], true)) {
            $contact = '';
        }
        $adresse = $this->queryParam('adresse');
        if (!in_array($adresse, ['avec', 'sans'], true)) {
            $adresse = '';
        }

        $sort = $this->queryParam('sort', 'nom');
        if (!in_array($sort, self::SORTS, true)) {
            $sort = 'nom';
        }
        $dir = strtolower($this->queryParam('dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $page = max(1, (int) $this->queryParam('page', '1'));
        $perPage = 10;

        $clients = $this->clients();
        $total = $clients->compter($search, $contact, $adresse);
        $pagination = $this->paginationData($total, $page, $perPage);
        $customers = $clients->lister($search, $contact, $adresse, $sort, $dir, $pagination['perPage'], ($pagination['page'] - 1) * $pagination['perPage']);

        $listParams = $this->listParams($search, $contact, $adresse, $sort, strtolower($dir));
        $returnTo = http_build_query(array_merge(
            $listParams,
            $pagination['page'] > 1 ? ['page' => $pagination['page']] : []
        ));

        $this->renderPage('customers/index', [
            'title' => "Voyageurs — RideM'lamina",
            'customers' => $customers,
            'filters' => ['q' => $search, 'contact' => $contact, 'adresse' => $adresse],
            'sort' => $sort,
            'dir' => strtolower($dir),
            'pagination' => $pagination,
            'paginationBase' => $this->baseUrl() . 'voyageurs',
            'paginationQuery' => $listParams,
            'returnTo' => $returnTo,
            'trashCount' => $this->trashCount(),
        ]);
    }

    public function show(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $reservations = $this->clients()->reservationsPourClient($id);

        $this->renderPage('customers/show', [
            'title' => $customer['prenom'] . ' ' . $customer['nom'] . " — Voyageur",
            'customer' => $customer,
            'reservations' => $reservations,
            'returnTo' => $this->returnQuery(),
        ]);
    }

    public function createForm(): void
    {
        $this->renderPage('customers/form', [
            'title' => "Nouveau voyageur — RideM'lamina",
            'mode' => 'create',
            'customer' => $this->emptyCustomer(),
            'errors' => [],
            'formAction' => $this->baseUrl() . 'voyageurs',
            'returnTo' => $this->returnQuery(),
        ]);
    }

    public function store(): void
    {
        $returnTo = $this->returnQuery();

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo($this->newPath($returnTo));
            return;
        }

        $customer = $this->customerFromRequest();
        $errors = $this->validate($customer, null);
        if ($errors !== []) {
            $this->renderPage('customers/form', [
                'title' => "Nouveau voyageur — RideM'lamina",
                'mode' => 'create',
                'customer' => $customer,
                'errors' => $errors,
                'formAction' => $this->baseUrl() . 'voyageurs',
                'returnTo' => $returnTo,
            ], 422);
            return;
        }

        $this->clients()->creer($customer);

        $this->flash('success', 'Voyageur créé avec succès.');
        $this->redirectTo($this->listPath($returnTo));
    }

    public function editForm(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $this->renderPage('customers/form', [
            'title' => 'Modifier le voyageur — RideM\'lamina',
            'mode' => 'edit',
            'customer' => $customer,
            'errors' => [],
            'formAction' => $this->baseUrl() . 'voyageurs/' . $id,
            'returnTo' => $this->returnQuery(),
        ]);
    }

    public function update(int|string $id): void
    {
        $id = (int) $id;
        $existing = $this->findCustomerOr404($id);
        if ($existing === null) {
            return;
        }

        $returnTo = $this->returnQuery();

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo($this->editPath($id, $returnTo));
            return;
        }

        $customer = $this->customerFromRequest();
        $customer['id'] = $id;
        $errors = $this->validate($customer, $id);
        if ($errors !== []) {
            $this->renderPage('customers/form', [
                'title' => 'Modifier le voyageur — RideM\'lamina',
                'mode' => 'edit',
                'customer' => $customer,
                'errors' => $errors,
                'formAction' => $this->baseUrl() . 'voyageurs/' . $id,
                'returnTo' => $returnTo,
            ], 422);
            return;
        }

        $this->clients()->modifier($id, [
            'prenom' => (string) $customer['prenom'],
            'nom' => (string) $customer['nom'],
            'telephone' => (string) $customer['telephone'],
            'courriel' => (string) $customer['courriel'],
            'adresse' => (string) $customer['adresse'],
        ]);

        $this->flash('success', 'Voyageur modifié avec succès.');
        $this->redirectTo($this->showPath($id, $returnTo));
    }

    public function confirmDelete(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $reservationCount = $this->countActiveReservations($id);

        $this->renderPage('customers/delete', [
            'title' => 'Supprimer le voyageur — RideM\'lamina',
            'customer' => $customer,
            'reservationCount' => $reservationCount,
            'returnTo' => $this->returnQuery(),
        ]);
    }

    public function destroy(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerOr404($id);
        if ($customer === null) {
            return;
        }

        $returnTo = $this->returnQuery();

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo($this->deletePath($id, $returnTo));
            return;
        }

        $activeReservationCount = $this->countActiveReservations($id);
        if ($activeReservationCount > 0) {
            $this->flash('error', 'Suppression impossible : ce voyageur possède des réservations actives. Annulez ou placez ses réservations en corbeille avant de le supprimer.');
            $this->redirectTo($this->deletePath($id, $returnTo));
            return;
        }

        try {
            $this->clients()->supprimer($id);
        } catch (\Throwable $e) {
            $this->flash('error', 'La suppression a échoué. Veuillez réessayer.');
            $this->redirectTo($this->deletePath($id, $returnTo));
            return;
        }

        $this->audit('customer.soft_deleted', $id, [
            'prenom' => (string) ($customer['prenom'] ?? ''),
            'nom' => (string) ($customer['nom'] ?? ''),
            'telephone' => (string) ($customer['telephone'] ?? ''),
        ]);

        $this->flash('success', 'Voyageur déplacé dans la corbeille.');
        $this->redirectTo($this->listPath($returnTo));
    }

    public function trash(): void
    {
        $page = max(1, (int) $this->queryParam('page', '1'));
        $perPage = 10;
        $clients = $this->clients();
        $total = $clients->compterCorbeille();
        $pagination = $this->paginationData($total, $page, $perPage);
        $customers = $clients->corbeille($pagination['perPage'], ($pagination['page'] - 1) * $pagination['perPage']);

        $this->renderPage('customers/trash', [
            'title' => "Corbeille voyageurs — RideM'lamina",
            'customers' => $customers,
            'pagination' => $pagination,
            'paginationBase' => $this->baseUrl() . 'voyageurs/corbeille',
            'paginationQuery' => [],
        ]);
    }

    public function restore(int|string $id): void
    {
        $id = (int) $id;
        $customer = $this->findCustomerRow($id, true);
        if ($customer === null) {
            $this->notFoundPage("Le voyageur demandé n'existe pas ou a été supprimé.");
            return;
        }

        if (!$this->validCsrf()) {
            $this->flash('error', 'Votre session a expiré. Veuillez réessayer.');
            $this->redirectTo('voyageurs/corbeille');
            return;
        }

        if ((string) ($customer['deleted_at'] ?? '') === '') {
            $this->flash('error', "Ce voyageur n'est pas dans la corbeille.");
            $this->redirectTo('voyageurs/' . $id);
            return;
        }

        $phoneOwner = $this->clients()->trouverParTelephone((string) ($customer['telephone'] ?? ''));
        if ($phoneOwner !== null && (int) ($phoneOwner['id'] ?? 0) !== $id) {
            $this->flash('error', 'Restauration impossible : ce numéro de téléphone est déjà utilisé par un autre voyageur actif.');
            $this->redirectTo('voyageurs/corbeille');
            return;
        }

        $this->clients()->restaurer($id);

        $this->audit('customer.restored', $id, [
            'prenom' => (string) ($customer['prenom'] ?? ''),
            'nom' => (string) ($customer['nom'] ?? ''),
        ]);
        $this->flash('success', 'Voyageur restauré avec succès.');
        $this->redirectTo('voyageurs/' . $id);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findCustomerOr404(int $id): ?array
    {
        $row = $this->findCustomerRow($id, false);
        if ($row === null) {
            $this->app->response()->status(404);
            $this->renderPage('auth/not_found', [
                'title' => 'Voyageur introuvable',
                'message' => "Le voyageur demandé n'existe pas ou a été supprimé.",
            ], 404);
            return null;
        }

        return $row;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function findCustomerRow(int $id, bool $includeDeleted): ?array
    {
        return $this->clients()->trouver($id, $includeDeleted);
    }

    private function countActiveReservations(int $customerId): int
    {
        return $this->clients()->compterReservationsActives($customerId);
    }

    private function trashCount(): int
    {
        return $this->clients()->compterCorbeille();
    }

    /**
     * @return array<string,string>
     */
    private function customerFromRequest(): array
    {
        $data = $this->app->request()->data;
        return [
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'nom' => trim((string) ($data['nom'] ?? '')),
            'telephone' => trim((string) ($data['telephone'] ?? '')),
            'courriel' => trim((string) ($data['courriel'] ?? '')),
            'adresse' => trim((string) ($data['adresse'] ?? '')),
        ];
    }

    /**
     * @param array<string,string|int|null> $customer
     * @return array<string,string>
     */
    private function validate(array $customer, ?int $ignoreId): array
    {
        $errors = [];

        $prenom = (string) ($customer['prenom'] ?? '');
        $nom = (string) ($customer['nom'] ?? '');
        $telephone = (string) ($customer['telephone'] ?? '');
        $courriel = (string) ($customer['courriel'] ?? '');

        if ($prenom === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        } elseif (mb_strlen($prenom) > 100) {
            $errors['prenom'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($telephone === '') {
            $errors['telephone'] = 'Le téléphone est obligatoire.';
        } elseif (mb_strlen($telephone) > 30) {
            $errors['telephone'] = 'Le téléphone ne doit pas dépasser 30 caractères.';
        } elseif (!preg_match('/^[0-9+() .-]{6,30}$/', $telephone)) {
            $errors['telephone'] = 'Le format du téléphone est invalide.';
        } else {
            $existing = $this->clients()->trouverParTelephone($telephone);
            if ($existing !== null) {
                $existingId = isset($existing['id']) ? (int) $existing['id'] : 0;
                if ($ignoreId === null || $existingId !== $ignoreId) {
                    $errors['telephone'] = 'Ce numéro de téléphone est déjà utilisé par un autre voyageur.';
                }
            }
        }

        if ($courriel !== '') {
            if (mb_strlen($courriel) > 150) {
                $errors['courriel'] = "L'adresse e-mail ne doit pas dépasser 150 caractères.";
            } elseif (!filter_var($courriel, FILTER_VALIDATE_EMAIL)) {
                $errors['courriel'] = "L'adresse e-mail n'est pas valide.";
            }
        }

        $adresse = (string) ($customer['adresse'] ?? '');
        if (mb_strlen($adresse) > 255) {
            $errors['adresse'] = "L'adresse ne doit pas dépasser 255 caractères.";
        }

        return $errors;
    }

    /**
     * @return array<string,mixed>
     */
    private function emptyCustomer(): array
    {
        return [
            'prenom' => '',
            'nom' => '',
            'telephone' => '',
            'courriel' => '',
            'adresse' => '',
        ];
    }

    /**
     * @return array<string,string>
     */
    private function listParams(string $search, string $contact, string $adresse, string $sort, string $dir): array
    {
        $params = array_filter(
            ['q' => $search, 'contact' => $contact, 'adresse' => $adresse, 'sort' => $sort, 'dir' => $dir],
            static function (string $value): bool {
                return $value !== '';
            }
        );

        return $params;
    }

    private function listPath(string $returnTo): string
    {
        return 'voyageurs' . ($returnTo !== '' ? '?' . $returnTo : '');
    }

    private function newPath(string $returnTo): string
    {
        return 'voyageurs/nouveau' . ($returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '');
    }

    private function editPath(int $id, string $returnTo): string
    {
        return 'voyageurs/' . $id . '/modifier' . ($returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '');
    }

    private function showPath(int $id, string $returnTo): string
    {
        return 'voyageurs/' . $id . ($returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '');
    }

    private function deletePath(int $id, string $returnTo): string
    {
        return 'voyageurs/' . $id . '/supprimer' . ($returnTo !== '' ? '?' . http_build_query(['return_to' => $returnTo]) : '');
    }

    /**
     * Sanitised list query string supplied by a link or a form.
     *
     * Only whitelisted keys survive, so the value can never turn the redirect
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
                $value = strtolower($value) === 'desc' ? 'desc' : 'asc';
            } elseif ($key === 'sort') {
                $value = in_array($value, self::SORTS, true) ? $value : 'nom';
            } elseif ($key === 'contact' || $key === 'adresse') {
                $value = in_array($value, ['avec', 'sans'], true) ? $value : '';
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

    /**
     * @param array<string,mixed> $details
     */
    private function audit(string $action, int $entityId, array $details = []): void
    {
        if ($this->auditLog === null) {
            return;
        }
        $this->auditLog->record($action, 'client', $entityId, $details);
    }
}
